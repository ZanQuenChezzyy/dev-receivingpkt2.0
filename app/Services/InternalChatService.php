<?php

namespace App\Services;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use App\Models\UserChatKey;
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
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

class InternalChatService
{
    public const ATTACHMENT_TTL_MINUTES = 30;

    public const TYPING_TTL_SECONDS = 6;

    public const ATTACHMENT_DISK = 'local';

    public const ATTACHMENT_MAX_KB = 10240;

    public const ENCRYPTION_VERSION = 1;

    public const ATTACHMENT_ENVELOPE_MAGIC = 'PKTE1';

    public const AUTO_KEY_PREFIX = 'PKTK2:';

    public const AUTO_KEY_SALT = 'auto-v2';

    /**
     * Request-level cache for confirmed existing tables (only caches true values).
     *
     * @var array<string, bool>
     */
    protected static array $tableExistsCache = [];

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

    public function getUserKey(int $userId): ?UserChatKey
    {
        if (! Schema::hasTable('user_chat_keys')) {
            return null;
        }

        return UserChatKey::query()->where('user_id', $userId)->first();
    }

    public function upsertUserKey(
        User $user,
        string $publicKeyJwk,
        string $encryptedPrivateKey,
        string $keySalt,
        string $keyIv,
        string $fingerprint,
    ): UserChatKey {
        $existing = UserChatKey::query()->where('user_id', $user->id)->first();

        if ($existing instanceof UserChatKey) {
            $existing->forceFill([
                'public_key_jwk' => $publicKeyJwk,
                'encrypted_private_key' => $encryptedPrivateKey,
                'key_salt' => $keySalt,
                'key_iv' => $keyIv,
                'key_version' => ((int) $existing->key_version) + 1,
                'fingerprint' => $fingerprint,
            ])->save();

            return $existing->fresh();
        }

        return UserChatKey::query()->create([
            'user_id' => $user->id,
            'public_key_jwk' => $publicKeyJwk,
            'encrypted_private_key' => $encryptedPrivateKey,
            'key_salt' => $keySalt,
            'key_iv' => $keyIv,
            'key_version' => 1,
            'fingerprint' => $fingerprint,
        ]);
    }

    /**
     * @param  array{iv: string, version?: int, sender_key_version?: int|null, recipient_key_version?: int|null}|null  $encryption
     */
    public function sendMessage(
        ChatConversation $conversation,
        User $sender,
        ?string $body = null,
        ?UploadedFile $attachment = null,
        ?int $replyToId = null,
        ?array $encryption = null,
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
        $attachmentEncrypted = false;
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

            $attachmentPath = "internal-chat/{$conversation->id}/{$storedName}";
            $rawBytes = $this->readUploadedFileBytes($attachment);

            if ($rawBytes !== null) {
                if ($attachmentSize <= 0) {
                    $attachmentSize = strlen($rawBytes);
                }

                $envelope = $this->encryptAttachmentBytes($rawBytes);
                Storage::disk(self::ATTACHMENT_DISK)->put($attachmentPath, $envelope);
                $attachmentEncrypted = true;

                try {
                    if ($attachment instanceof TemporaryUploadedFile && $attachment->exists()) {
                        $attachment->delete();
                    }
                } catch (\Throwable) {
                    // Abaikan jika file sementara sudah dibersihkan.
                }
            } else {
                $attachmentPath = $attachment->storeAs(
                    "internal-chat/{$conversation->id}",
                    $storedName,
                    self::ATTACHMENT_DISK,
                );
            }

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

        $isEncrypted = $cleanBody !== '' && is_array($encryption) && filled($encryption['iv'] ?? null);

        $message = DB::transaction(function () use (
            $conversation,
            $sender,
            $validReplyToId,
            $cleanBody,
            $isEncrypted,
            $encryption,
            $attachmentPath,
            $attachmentName,
            $attachmentMime,
            $attachmentSize,
            $attachmentEncrypted,
            $attachmentExpiresAt,
        ): ChatMessage {
            $payload = [
                'conversation_id' => $conversation->id,
                'sender_id' => $sender->id,
                'reply_to_id' => $validReplyToId,
                'body' => $cleanBody !== '' ? $cleanBody : null,
                'attachment_path' => $attachmentPath,
                'attachment_name' => $attachmentName,
                'attachment_mime' => $attachmentMime,
                'attachment_size' => $attachmentSize,
                'attachment_expires_at' => $attachmentExpiresAt,
            ];

            if (Schema::hasColumn('chat_messages', 'is_encrypted')) {
                $payload['is_encrypted'] = $isEncrypted;
                $payload['encryption_iv'] = $isEncrypted ? (string) $encryption['iv'] : null;
                $payload['encryption_version'] = $isEncrypted ? (int) ($encryption['version'] ?? self::ENCRYPTION_VERSION) : null;
                $payload['sender_key_version'] = $isEncrypted ? (isset($encryption['sender_key_version']) ? (int) $encryption['sender_key_version'] : null) : null;
                $payload['recipient_key_version'] = $isEncrypted ? (isset($encryption['recipient_key_version']) ? (int) $encryption['recipient_key_version'] : null) : null;
            }

            if (Schema::hasColumn('chat_messages', 'attachment_encrypted')) {
                $payload['attachment_encrypted'] = $attachmentEncrypted;
            }

            $message = ChatMessage::query()->create($payload);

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

    /**
     * Menghapus seluruh percakapan beserta seluruh pesan (termasuk soft-deleted & balasan)
     * dan lampiran fisik dari kedua sisi pengguna.
     */
    public function deleteConversation(ChatConversation $conversation, User $actor): int
    {
        if (! $conversation->hasParticipant((int) $actor->id)) {
            throw new AuthorizationException('Anda bukan peserta dalam percakapan ini.');
        }

        $conversationId = (int) $conversation->id;
        $userOneId = (int) $conversation->user_one_id;
        $userTwoId = (int) $conversation->user_two_id;

        /** @var list<string> $attachmentPaths */
        $attachmentPaths = ChatMessage::withTrashed()
            ->where('conversation_id', $conversationId)
            ->whereNotNull('attachment_path')
            ->pluck('attachment_path')
            ->filter(fn (mixed $path): bool => is_string($path) && trim($path) !== '')
            ->values()
            ->all();

        $deletedMessages = DB::transaction(function () use ($conversation, $conversationId): int {
            ChatMessage::withTrashed()
                ->where('conversation_id', $conversationId)
                ->whereNotNull('reply_to_id')
                ->update(['reply_to_id' => null]);

            $count = (int) ChatMessage::withTrashed()
                ->where('conversation_id', $conversationId)
                ->forceDelete();

            $conversation->forceFill([
                'last_message_id' => null,
                'last_message_at' => null,
            ])->save();

            $conversation->delete();

            return $count;
        });

        $disk = Storage::disk(self::ATTACHMENT_DISK);
        foreach ($attachmentPaths as $path) {
            $disk->delete($path);
        }

        Cache::forget($this->typingCacheKey($conversationId, $userOneId));
        Cache::forget($this->typingCacheKey($conversationId, $userTwoId));

        return $deletedMessages;
    }

    public function hasChatTables(): bool
    {
        return $this->tableExists('chat_conversations') && $this->tableExists('chat_messages');
    }

    protected function tableExists(string $table): bool
    {
        if (self::$tableExistsCache[$table] ?? false) {
            return true;
        }

        if (Schema::hasTable($table)) {
            self::$tableExistsCache[$table] = true;

            return true;
        }

        return false;
    }

    /**
     * Resolves online presence for a batch of user IDs with at most 2 cache/DB lookups.
     *
     * @param  list<int>  $userIds
     * @return array<int, true>
     */
    public function resolveOnlineUserMap(array $userIds, int $currentUserId = 0, int $minutes = 5): array
    {
        $online = [];

        if ($currentUserId > 0) {
            $online[$currentUserId] = true;
        }

        $uniqueIds = array_values(array_unique(array_filter(
            array_map('intval', $userIds),
            fn (int $id): bool => $id > 0 && $id !== $currentUserId,
        )));

        if ($uniqueIds === []) {
            return $online;
        }

        $cacheKeys = [];
        foreach ($uniqueIds as $id) {
            $cacheKeys[$id] = 'user-is-online-'.$id;
        }

        $cachedValues = Cache::many(array_values($cacheKeys));
        $remainingIds = [];

        foreach ($cacheKeys as $id => $cacheKey) {
            if (! empty($cachedValues[$cacheKey])) {
                $online[$id] = true;
            } else {
                $remainingIds[] = $id;
            }
        }

        if ($remainingIds !== [] && config('session.driver') === 'database') {
            try {
                $sessionOnlineIds = Cache::remember('online_user_ids', 30, function () use ($minutes): array {
                    return DB::table('sessions')
                        ->whereNotNull('user_id')
                        ->where('last_activity', '>=', now()->subMinutes($minutes)->timestamp)
                        ->pluck('user_id')
                        ->map(fn ($id): int => (int) $id)
                        ->all();
                });

                $sessionOnlineLookup = array_fill_keys($sessionOnlineIds, true);
                foreach ($remainingIds as $id) {
                    if (isset($sessionOnlineLookup[$id])) {
                        $online[$id] = true;
                    }
                }
            } catch (\Throwable) {
                // Abaikan bila tabel sessions tidak tersedia.
            }
        }

        return $online;
    }

    public function getTotalUnreadCount(User $user): int
    {
        if (! $this->hasChatTables()) {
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
        if (! $this->hasChatTables()) {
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

    public function decryptAttachmentContents(ChatMessage $message): string
    {
        $path = (string) ($message->attachment_path ?? '');
        $disk = Storage::disk(self::ATTACHMENT_DISK);

        if ($path === '' || ! $disk->exists($path)) {
            throw new RuntimeException('File lampiran tidak ditemukan.');
        }

        $stored = (string) $disk->get($path);

        if (! $message->attachment_encrypted) {
            return $stored;
        }

        return $this->decryptAttachmentBytes($stored);
    }

    public function decryptAttachmentToTempFile(ChatMessage $message): string
    {
        $contents = $this->decryptAttachmentContents($message);
        $baseTemp = tempnam(sys_get_temp_dir(), 'pkt-chat-dec-');
        if ($baseTemp === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk pratinjau lampiran.');
        }

        $extension = $message->attachmentExtension();
        $tempPath = $extension !== '' ? $baseTemp.'.'.$extension : $baseTemp;
        if ($tempPath !== $baseTemp) {
            @rename($baseTemp, $tempPath);
        }

        file_put_contents($tempPath, $contents);

        return $tempPath;
    }

    protected function readUploadedFileBytes(UploadedFile $attachment): ?string
    {
        try {
            $bytes = $attachment->get();

            return is_string($bytes) ? $bytes : null;
        } catch (\Throwable) {
            $realPath = $attachment->getRealPath();
            if (is_string($realPath) && $realPath !== '' && is_file($realPath)) {
                $bytes = @file_get_contents($realPath);

                return is_string($bytes) ? $bytes : null;
            }

            return null;
        }
    }

    protected function encryptAttachmentBytes(string $plaintext): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext,
            'aes-256-gcm',
            $this->deriveAttachmentKey(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            16,
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Gagal mengenkripsi file lampiran.');
        }

        return self::ATTACHMENT_ENVELOPE_MAGIC.$iv.$tag.$ciphertext;
    }

    protected function decryptAttachmentBytes(string $envelope): string
    {
        $magicLen = strlen(self::ATTACHMENT_ENVELOPE_MAGIC);
        if (strlen($envelope) < $magicLen + 28 || substr($envelope, 0, $magicLen) !== self::ATTACHMENT_ENVELOPE_MAGIC) {
            throw new RuntimeException('Format enkripsi lampiran tidak valid.');
        }

        $iv = substr($envelope, $magicLen, 12);
        $tag = substr($envelope, $magicLen + 12, 16);
        $ciphertext = substr($envelope, $magicLen + 28);

        $plaintext = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $this->deriveAttachmentKey(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
        );

        if ($plaintext === false) {
            throw new RuntimeException('Gagal mendekripsi file lampiran.');
        }

        return $plaintext;
    }

    public function ensureAutoManagedUserKey(User $user): UserChatKey
    {
        $existing = UserChatKey::query()->where('user_id', $user->id)->first();
        if ($existing instanceof UserChatKey && str_starts_with((string) $existing->encrypted_private_key, self::AUTO_KEY_PREFIX)) {
            return $existing;
        }

        $pair = $this->generateP256KeyPair();
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $pair['private_key_jwk'],
            'aes-256-gcm',
            $this->deriveAutoUserKey((int) $user->id),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            16,
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Gagal mengenkripsi kunci privat pengguna.');
        }

        $wrapped = self::AUTO_KEY_PREFIX.base64_encode($iv.$tag.$ciphertext);
        $ivB64 = base64_encode($iv);

        try {
            return $this->upsertUserKey(
                user: $user,
                publicKeyJwk: $pair['public_key_jwk'],
                encryptedPrivateKey: $wrapped,
                keySalt: self::AUTO_KEY_SALT,
                keyIv: $ivB64,
                fingerprint: $pair['fingerprint'],
            );
        } catch (QueryException) {
            return UserChatKey::query()->where('user_id', $user->id)->firstOrFail();
        }
    }

    /**
     * @return array{key_version: int, fingerprint: string, public_key_jwk: string, private_key_jwk: string}
     */
    public function decryptAutoManagedPrivateKeyJwk(User $user): array
    {
        $key = $this->ensureAutoManagedUserKey($user);
        $stored = (string) $key->encrypted_private_key;

        if (! str_starts_with($stored, self::AUTO_KEY_PREFIX)) {
            throw new RuntimeException('Format kunci privat otomatis tidak valid.');
        }

        $raw = base64_decode(substr($stored, strlen(self::AUTO_KEY_PREFIX)), true);
        if (! is_string($raw) || strlen($raw) < 28) {
            throw new RuntimeException('Data kunci privat otomatis rusak.');
        }

        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ciphertext = substr($raw, 28);

        $privateJwk = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $this->deriveAutoUserKey((int) $user->id),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
        );

        if ($privateJwk === false || $privateJwk === '') {
            throw new RuntimeException('Gagal membuka kunci privat otomatis.');
        }

        return [
            'key_version' => (int) $key->key_version,
            'fingerprint' => (string) $key->fingerprint,
            'public_key_jwk' => (string) $key->public_key_jwk,
            'private_key_jwk' => $privateJwk,
        ];
    }

    /**
     * @return array{public_key_jwk: string, private_key_jwk: string, fingerprint: string}
     */
    protected function generateP256KeyPair(): array
    {
        $config = [
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name' => 'prime256v1',
        ];

        $tmpConfig = null;
        $resource = @openssl_pkey_new($config);

        if ($resource === false) {
            $tmpConfig = tempnam(sys_get_temp_dir(), 'pkt-ossl-');
            if ($tmpConfig !== false) {
                file_put_contents($tmpConfig, "[req]\ndistinguished_name=dn\n[dn]\n");
                $config['config'] = $tmpConfig;
                $resource = @openssl_pkey_new($config);
            }
        }

        try {
            if ($resource === false) {
                throw new RuntimeException('Gagal membuat pasangan kunci ECDH P-256.');
            }

            $details = openssl_pkey_get_details($resource);
            if (! is_array($details) || ! isset($details['ec']['x'], $details['ec']['y'], $details['ec']['d'])) {
                throw new RuntimeException('Detail kunci ECDH P-256 tidak lengkap.');
            }

            $b64u = static fn (string $bin): string => rtrim(strtr(base64_encode(str_pad($bin, 32, "\0", STR_PAD_LEFT)), '+/', '-_'), '=');
            $x = $b64u((string) $details['ec']['x']);
            $y = $b64u((string) $details['ec']['y']);
            $d = $b64u((string) $details['ec']['d']);

            $publicJwk = json_encode(['kty' => 'EC', 'crv' => 'P-256', 'x' => $x, 'y' => $y], JSON_THROW_ON_ERROR);
            $privateJwk = json_encode(['kty' => 'EC', 'crv' => 'P-256', 'x' => $x, 'y' => $y, 'd' => $d], JSON_THROW_ON_ERROR);

            $canonical = json_encode(['crv' => 'P-256', 'kty' => 'EC', 'x' => $x, 'y' => $y], JSON_THROW_ON_ERROR);
            $hex = strtoupper(substr(hash('sha256', $canonical), 0, 16));
            $fingerprint = implode('-', str_split($hex, 4));

            return [
                'public_key_jwk' => $publicJwk,
                'private_key_jwk' => $privateJwk,
                'fingerprint' => $fingerprint,
            ];
        } finally {
            if (is_string($tmpConfig) && $tmpConfig !== '') {
                @unlink($tmpConfig);
            }
        }
    }

    protected function resolveMasterKey(): string
    {
        $appKey = (string) config('app.key', '');
        if (str_starts_with($appKey, 'base64:')) {
            $decoded = base64_decode(substr($appKey, 7), true);

            return is_string($decoded) && $decoded !== '' ? $decoded : $appKey;
        }

        return $appKey;
    }

    protected function deriveAutoUserKey(int $userId): string
    {
        return hash_hkdf('sha256', $this->resolveMasterKey(), 32, 'pkt-chat-user-key-v2:'.$userId);
    }

    protected function deriveAttachmentKey(): string
    {
        return hash_hkdf('sha256', $this->resolveMasterKey(), 32, 'pkt-internal-chat-attachment-v1');
    }

    protected function typingCacheKey(int $conversationId, int $userId): string
    {
        return "internal-chat:typing:{$conversationId}:{$userId}";
    }
}
