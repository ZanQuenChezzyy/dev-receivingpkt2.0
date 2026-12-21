<?php

namespace App\Services;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class InternalChatService
{
    public const ATTACHMENT_TTL_MINUTES = 30;

    public const TYPING_TTL_SECONDS = 6;

    public const ATTACHMENT_DISK = 'local';

    public const ATTACHMENT_MAX_KB = 10240;

    /**
     * @var list<string>
     */
    public const ALLOWED_ATTACHMENT_MIMES = [
        'jpg',
        'jpeg',
        'png',
        'webp',
        'pdf',
        'xlsx',
        'xls',
        'docx',
        'csv',
    ];

    public function findOrCreateDirectConversation(User $actor, User $recipient): ChatConversation
    {
        if ((int) $actor->id === (int) $recipient->id) {
            throw new InvalidArgumentException('Tidak dapat memulai percakapan dengan akun sendiri.');
        }

        if (! $recipient->is_active) {
            throw new InvalidArgumentException('Pengguna tujuan sedang tidak aktif.');
        }

        $userOneId = min((int) $actor->id, (int) $recipient->id);
        $userTwoId = max((int) $actor->id, (int) $recipient->id);

        try {
            return ChatConversation::query()->firstOrCreate([
                'user_one_id' => $userOneId,
                'user_two_id' => $userTwoId,
            ]);
        } catch (QueryException) {
            return ChatConversation::query()
                ->where('user_one_id', $userOneId)
                ->where('user_two_id', $userTwoId)
                ->firstOrFail();
        }
    }

    public function sendMessage(
        ChatConversation $conversation,
        User $sender,
        ?string $body = null,
        ?UploadedFile $attachment = null,
        ?int $replyToId = null,
    ): ChatMessage {
        if (! $conversation->hasParticipant((int) $sender->id)) {
            throw new AuthorizationException('Anda bukan peserta dalam percakapan ini.');
        }

        $cleanBody = trim((string) ($body ?? ''));
        if ($cleanBody === '' && $attachment === null) {
            throw new InvalidArgumentException('Isi pesan atau lampiran wajib diisi.');
        }

        $validReplyToId = null;
        if ($replyToId !== null) {
            $existsInConversation = ChatMessage::query()
                ->where('conversation_id', $conversation->id)
                ->whereKey($replyToId)
                ->exists();

            if ($existsInConversation) {
                $validReplyToId = $replyToId;
            }
        }

        $attachmentPath = null;
        $attachmentName = null;
        $attachmentMime = null;
        $attachmentSize = null;
        $attachmentExpiresAt = null;

        if ($attachment instanceof UploadedFile) {
            $extension = strtolower($attachment->getClientOriginalExtension() ?: $attachment->guessExtension() ?: 'bin');
            $storedName = Str::uuid()->toString().'.'.$extension;
            $attachmentName = Str::limit(basename($attachment->getClientOriginalName()), 240, '');

            try {
                $attachmentMime = $attachment->getMimeType() ?: $attachment->getClientMimeType();
            } catch (\Throwable) {
                $attachmentMime = $attachment->getClientMimeType();
            }

            try {
                $attachmentSize = (int) ($attachment->getSize() ?? 0);
            } catch (\Throwable) {
                $attachmentSize = 0;
            }

            $attachmentPath = $attachment->storeAs(
                "internal-chat/{$conversation->id}",
                $storedName,
                self::ATTACHMENT_DISK,
            );

            if ($attachmentPath !== false && $attachmentPath !== '') {
                $disk = Storage::disk(self::ATTACHMENT_DISK);

                if ($attachmentSize <= 0 && $disk->exists($attachmentPath)) {
                    try {
                        $attachmentSize = (int) $disk->size($attachmentPath);
                    } catch (\Throwable) {
                        $attachmentSize = 0;
                    }
                }

                if (blank($attachmentMime) && $disk->exists($attachmentPath)) {
                    try {
                        $attachmentMime = $disk->mimeType($attachmentPath) ?: null;
                    } catch (\Throwable) {
                        $attachmentMime = null;
                    }
                }
            }

            $attachmentExpiresAt = now()->addMinutes(self::ATTACHMENT_TTL_MINUTES);
        }

        $message = DB::transaction(function () use (
            $conversation,
            $sender,
            $validReplyToId,
            $cleanBody,
            $attachmentPath,
            $attachmentName,
            $attachmentMime,
            $attachmentSize,
            $attachmentExpiresAt,
        ): ChatMessage {
            $message = ChatMessage::query()->create([
                'conversation_id' => $conversation->id,
                'sender_id' => $sender->id,
                'reply_to_id' => $validReplyToId,
                'body' => $cleanBody !== '' ? $cleanBody : null,
                'attachment_path' => $attachmentPath,
                'attachment_name' => $attachmentName,
                'attachment_mime' => $attachmentMime,
                'attachment_size' => $attachmentSize,
                'attachment_expires_at' => $attachmentExpiresAt,
            ]);

            $readColumn = (int) $conversation->user_one_id === (int) $sender->id
                ? 'user_one_last_read_message_id'
                : 'user_two_last_read_message_id';

            $conversation->forceFill([
                'last_message_id' => $message->id,
                'last_message_at' => $message->created_at ?? now(),
                $readColumn => $message->id,
            ])->save();

            return $message;
        });

        $this->clearTyping($conversation, $sender);
        $this->touchOnlinePresence($sender);

        return $message->load(['sender', 'replyTo.sender']);
    }

    public function markAsRead(ChatConversation $conversation, User $user): void
    {
        if (! $conversation->hasParticipant((int) $user->id)) {
            throw new AuthorizationException('Anda bukan peserta dalam percakapan ini.');
        }

        $latestMessageId = (int) (ChatMessage::query()
            ->where('conversation_id', $conversation->id)
            ->max('id') ?? 0);

        if ($latestMessageId <= 0) {
            return;
        }

        $currentReadId = (int) ($conversation->lastReadMessageIdFor((int) $user->id) ?? 0);
        if ($latestMessageId <= $currentReadId) {
            return;
        }

        $readColumn = (int) $conversation->user_one_id === (int) $user->id
            ? 'user_one_last_read_message_id'
            : 'user_two_last_read_message_id';

        $conversation->forceFill([
            $readColumn => $latestMessageId,
        ])->save();
    }

    public function deleteMessage(ChatMessage $message, User $actor): void
    {
        if ((int) $message->sender_id !== (int) $actor->id) {
            throw new AuthorizationException('Anda hanya dapat menghapus pesan milik sendiri.');
        }

        if (filled($message->attachment_path)) {
            Storage::disk(self::ATTACHMENT_DISK)->delete($message->attachment_path);

            $message->forceFill([
                'attachment_path' => null,
                'attachment_expired_at' => now(),
            ])->save();
        }

        $message->delete();
    }

    public function getTotalUnreadCount(User $user): int
    {
        if (! Schema::hasTable('chat_conversations') || ! Schema::hasTable('chat_messages')) {
            return 0;
        }

        $userId = (int) $user->id;

        return (int) DB::table('chat_messages as m')
            ->join('chat_conversations as c', 'c.id', '=', 'm.conversation_id')
            ->whereNull('m.deleted_at')
            ->where(function ($query) use ($userId): void {
                $query->where('c.user_one_id', $userId)
                    ->orWhere('c.user_two_id', $userId);
            })
            ->where(function ($query) use ($userId): void {
                $query->whereNull('m.sender_id')
                    ->orWhere('m.sender_id', '!=', $userId);
            })
            ->whereRaw(
                'm.id > CASE WHEN c.user_one_id = ? THEN COALESCE(c.user_one_last_read_message_id, 0) ELSE COALESCE(c.user_two_last_read_message_id, 0) END',
                [$userId],
            )
            ->count();
    }

    /**
     * @return Collection<int, ChatConversation>
     */
    public function listConversationsForUser(User $user, string $search = ''): Collection
    {
        if (! Schema::hasTable('chat_conversations') || ! Schema::hasTable('chat_messages')) {
            return collect();
        }

        $userId = (int) $user->id;
        $trimmedSearch = trim(strtolower($search));

        $conversations = ChatConversation::query()
            ->forUser($userId)
            ->whereNotNull('last_message_id')
            ->with([
                'userOne.roles',
                'userTwo.roles',
                'lastMessage.sender',
            ])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->get();

        if ($conversations->isEmpty()) {
            return collect();
        }

        $unreadByConversation = DB::table('chat_messages as m')
            ->join('chat_conversations as c', 'c.id', '=', 'm.conversation_id')
            ->select('m.conversation_id', DB::raw('COUNT(*) as total'))
            ->whereIn('m.conversation_id', $conversations->pluck('id'))
            ->whereNull('m.deleted_at')
            ->where(function ($query) use ($userId): void {
                $query->whereNull('m.sender_id')
                    ->orWhere('m.sender_id', '!=', $userId);
            })
            ->whereRaw(
                'm.id > CASE WHEN c.user_one_id = ? THEN COALESCE(c.user_one_last_read_message_id, 0) ELSE COALESCE(c.user_two_last_read_message_id, 0) END',
                [$userId],
            )
            ->groupBy('m.conversation_id')
            ->pluck('total', 'm.conversation_id');

        return $conversations
            ->map(function (ChatConversation $conversation) use ($unreadByConversation): ChatConversation {
                $conversation->setAttribute('unread_count', (int) ($unreadByConversation[$conversation->id] ?? 0));

                return $conversation;
            })
            ->filter(function (ChatConversation $conversation) use ($userId, $trimmedSearch): bool {
                if ($trimmedSearch === '') {
                    return true;
                }

                $other = $conversation->otherParticipant($userId);
                if (! $other instanceof User) {
                    return false;
                }

                $haystack = strtolower(trim($other->name.' '.($other->npk ?? '').' '.($other->roles->first()?->name ?? '')));

                return str_contains($haystack, $trimmedSearch);
            })
            ->values();
    }

    /**
     * @param  array<int, int>  $excludeIds
     * @return Collection<int, User>
     */
    public function listAvailableUsers(User $actor, string $search = '', array $excludeIds = []): Collection
    {
        $excluded = array_values(array_unique(array_merge([(int) $actor->id], array_map('intval', $excludeIds))));
        $trimmedSearch = trim($search);

        return User::query()
            ->where('is_active', true)
            ->whereNotIn('id', $excluded)
            ->with('roles')
            ->when($trimmedSearch !== '', function ($query) use ($trimmedSearch): void {
                $query->where(function ($sub) use ($trimmedSearch): void {
                    $sub->where('name', 'like', "%{$trimmedSearch}%")
                        ->orWhere('npk', 'like', "%{$trimmedSearch}%")
                        ->orWhereHas('roles', function ($roleQuery) use ($trimmedSearch): void {
                            $roleQuery->where('name', 'like', "%{$trimmedSearch}%");
                        });
                });
            })
            ->orderBy('name')
            ->limit(40)
            ->get();
    }

    public function pruneExpiredAttachments(): int
    {
        if (! Schema::hasTable('chat_messages')) {
            return 0;
        }

        $pruned = 0;

        ChatMessage::withTrashed()
            ->whereNotNull('attachment_path')
            ->whereNotNull('attachment_expires_at')
            ->where('attachment_expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function (Collection $messages) use (&$pruned): void {
                foreach ($messages as $message) {
                    /** @var ChatMessage $message */
                    if (filled($message->attachment_path)) {
                        Storage::disk(self::ATTACHMENT_DISK)->delete($message->attachment_path);
                    }

                    $message->forceFill([
                        'attachment_path' => null,
                        'attachment_expired_at' => now(),
                    ])->save();

                    $pruned++;
                }
            });

        return $pruned;
    }

    public function pruneExpiredAttachmentsIfDue(): int
    {
        if (! Cache::add('internal-chat:prune-lock', true, now()->addMinutes(5))) {
            return 0;
        }

        return $this->pruneExpiredAttachments();
    }

    public function expireAttachmentIfPastDue(ChatMessage $message): bool
    {
        if ($message->attachment_expired_at !== null && blank($message->attachment_path)) {
            return true;
        }

        if ($message->attachment_expires_at !== null && $message->attachment_expires_at->isPast()) {
            if (filled($message->attachment_path)) {
                Storage::disk(self::ATTACHMENT_DISK)->delete($message->attachment_path);
            }

            $message->forceFill([
                'attachment_path' => null,
                'attachment_expired_at' => $message->attachment_expired_at ?? now(),
            ])->save();

            return true;
        }

        return false;
    }

    public function touchOnlinePresence(User $user): void
    {
        Cache::put('user-is-online-'.$user->id, true, now()->addMinutes(5));
    }

    public function setTyping(ChatConversation $conversation, User $user): void
    {
        if (! $conversation->hasParticipant((int) $user->id)) {
            return;
        }

        Cache::put($this->typingCacheKey((int) $conversation->id, (int) $user->id), true, now()->addSeconds(self::TYPING_TTL_SECONDS));
        $this->touchOnlinePresence($user);
    }

    public function clearTyping(ChatConversation $conversation, User $user): void
    {
        Cache::forget($this->typingCacheKey((int) $conversation->id, (int) $user->id));
    }

    public function isTyping(ChatConversation $conversation, int $userId): bool
    {
        return (bool) Cache::get($this->typingCacheKey((int) $conversation->id, $userId), false);
    }

    protected function typingCacheKey(int $conversationId, int $userId): string
    {
        return "internal-chat:typing:{$conversationId}:{$userId}";
    }
}
