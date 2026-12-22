<?php

namespace App\Livewire\InternalChat;

use App\Filament\Pages\MemberProfile;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use App\Services\InternalChatService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class ChatDrawer extends Component
{
    use WithFileUploads;

    public bool $isOpen = false;

    public bool $isExpanded = false;

    public ?int $activeConversationId = null;

    public string $search = '';

    public string $messageBody = '';

    /** @var UploadedFile|null */
    public $attachment = null;

    public ?int $replyToMessageId = null;

    public int $messagesLimit = 30;

    public int $lastSeenMessageId = 0;

    public int $lastOtherReadMessageId = 0;

    public int $lastTrashedMessageCount = 0;

    public string $lastPollSignature = '';

    public bool $wasOtherTyping = false;

    public string $feedbackError = '';

    public ?string $confirmDeleteType = null;

    public ?int $confirmDeleteId = null;

    public string $confirmDeleteName = '';

    public bool $confirmDeleteHasAttachment = false;

    #[On('open-internal-chat')]
    public function openChat(?int $userId = null): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $chatService = app(InternalChatService::class);
        $chatService->touchOnlinePresence($user);
        $chatService->pruneExpiredAttachmentsIfDue();
        $this->sanitizePendingAttachment();

        $this->feedbackError = '';
        $this->lastPollSignature = '';

        if ($userId !== null && $userId !== (int) $user->id) {
            $this->isOpen = true;
            $this->startChatWith($userId);

            return;
        }

        if ($this->isOpen && $userId === null) {
            $this->isOpen = false;

            return;
        }

        $this->isOpen = true;

        if ($this->activeConversationId !== null) {
            $conversation = ChatConversation::query()->find($this->activeConversationId);
            if ($conversation instanceof ChatConversation && $conversation->hasParticipant((int) $user->id)) {
                $chatService->markAsRead($conversation, $user);
                $this->lastSeenMessageId = (int) ($conversation->last_message_id ?? 0);
                $this->dispatch('internal-chat-unread-updated');
                $this->dispatch('internal-chat-scroll-bottom');
            }
        }
    }

    #[On('close-internal-chat')]
    public function closeChat(): void
    {
        $this->clearMyTypingState();
        $this->wasOtherTyping = false;
        $this->isOpen = false;
        $this->cancelDeleteConfirm();
        $this->feedbackError = '';
    }

    public function toggleExpand(): void
    {
        $this->isExpanded = ! $this->isExpanded;
        $this->lastPollSignature = '';
    }

    public function backToList(): void
    {
        $this->clearMyTypingState();
        $this->wasOtherTyping = false;
        $this->activeConversationId = null;
        $this->replyToMessageId = null;
        $this->lastOtherReadMessageId = 0;
        $this->lastTrashedMessageCount = 0;
        $this->lastPollSignature = '';
        $this->cancelDeleteConfirm();
        $this->clearAttachment();
        $this->feedbackError = '';
    }

    #[Renderless]
    public function notifyTyping(): void
    {
        if (! $this->isOpen || $this->activeConversationId === null) {
            return;
        }

        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $conversation = ChatConversation::query()->find($this->activeConversationId);
        if ($conversation instanceof ChatConversation) {
            app(InternalChatService::class)->setTyping($conversation, $user);
        }
    }

    #[Renderless]
    public function stopTyping(): void
    {
        $this->clearMyTypingState();
    }

    protected function clearMyTypingState(): void
    {
        if ($this->activeConversationId === null) {
            return;
        }

        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $conversation = ChatConversation::query()->find($this->activeConversationId);
        if ($conversation instanceof ChatConversation) {
            app(InternalChatService::class)->clearTyping($conversation, $user);
        }
    }

    public function startChatWith(int $userId): void
    {
        $actor = Auth::user();
        if (! $actor instanceof User) {
            return;
        }

        $recipient = User::query()->find($userId);
        if (! $recipient instanceof User) {
            $this->feedbackError = 'Pengguna tujuan tidak ditemukan.';

            return;
        }

        try {
            $conversation = app(InternalChatService::class)->findOrCreateDirectConversation($actor, $recipient);
        } catch (InvalidArgumentException $e) {
            $this->feedbackError = $e->getMessage();

            return;
        }

        $this->search = '';
        $this->selectConversation((int) $conversation->id);
    }

    public function selectConversation(int $conversationId): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $conversation = ChatConversation::query()->find($conversationId);
        if (! $conversation instanceof ChatConversation || ! $conversation->hasParticipant((int) $user->id)) {
            $this->feedbackError = 'Anda tidak memiliki akses ke percakapan ini.';

            return;
        }

        if ($this->activeConversationId !== null && $this->activeConversationId !== (int) $conversation->id) {
            $this->clearMyTypingState();
        }

        $this->activeConversationId = (int) $conversation->id;
        $this->wasOtherTyping = false;
        $this->lastOtherReadMessageId = 0;
        $this->lastTrashedMessageCount = 0;
        $this->lastPollSignature = '';
        $this->messagesLimit = 30;
        $this->replyToMessageId = null;
        $this->cancelDeleteConfirm();
        $this->messageBody = '';
        $this->clearAttachment();
        $this->feedbackError = '';
        $this->resetValidation();

        app(InternalChatService::class)->markAsRead($conversation, $user);
        $this->lastSeenMessageId = (int) ($conversation->last_message_id ?? 0);

        $this->dispatch('internal-chat-unread-updated');
        $this->dispatch('internal-chat-scroll-bottom');
    }

    public function loadOlderMessages(): void
    {
        $this->messagesLimit += 30;
        $this->lastPollSignature = '';
    }

    public function setReplyTo(int $messageId): void
    {
        if ($this->activeConversationId === null) {
            return;
        }

        $exists = ChatMessage::query()
            ->where('conversation_id', $this->activeConversationId)
            ->whereKey($messageId)
            ->exists();

        if ($exists) {
            $this->replyToMessageId = $messageId;
            $this->lastPollSignature = '';
        }
    }

    public function cancelReply(): void
    {
        $this->replyToMessageId = null;
        $this->lastPollSignature = '';
    }

    public function clearAttachment(): void
    {
        $this->attachment = null;
        $this->lastPollSignature = '';
        $this->resetValidation(['attachment']);
    }

    protected function sanitizePendingAttachment(): bool
    {
        if ($this->attachment === null) {
            return false;
        }

        if ($this->attachment instanceof TemporaryUploadedFile) {
            try {
                if (! $this->attachment->exists()) {
                    $this->attachment = null;

                    return true;
                }
            } catch (\Throwable) {
                $this->attachment = null;

                return true;
            }
        }

        return false;
    }

    public function sendMessage(?string $body = null): void
    {
        $user = Auth::user();
        if (! $user instanceof User || $this->activeConversationId === null) {
            return;
        }

        $this->feedbackError = '';
        $this->lastPollSignature = '';

        $hadMissingAttachment = $this->sanitizePendingAttachment();
        $bodyToSend = $body !== null ? trim($body) : trim($this->messageBody);
        $this->messageBody = $bodyToSend;

        if ($hadMissingAttachment && $bodyToSend === '') {
            $this->feedbackError = 'Lampiran sementara sudah tidak tersedia. Silakan pilih file kembali.';

            return;
        }

        $allowedMimes = implode(',', InternalChatService::ALLOWED_ATTACHMENT_MIMES);
        $this->validate([
            'messageBody' => ['nullable', 'string', 'max:4000'],
            'attachment' => ['nullable', 'file', 'max:'.InternalChatService::ATTACHMENT_MAX_KB, 'mimes:'.$allowedMimes],
        ], [
            'messageBody.max' => 'Pesan maksimal 4.000 karakter.',
            'attachment.max' => 'Ukuran lampiran maksimal 10 MB.',
            'attachment.mimes' => 'Format lampiran harus berupa JPG, PNG, WEBP, PDF, Excel, Word, atau CSV.',
        ]);

        if ($bodyToSend === '' && $this->attachment === null) {
            $this->feedbackError = 'Tulis pesan atau pilih lampiran terlebih dahulu.';

            return;
        }

        $conversation = ChatConversation::query()->find($this->activeConversationId);
        if (! $conversation instanceof ChatConversation) {
            $this->feedbackError = 'Percakapan tidak ditemukan.';

            return;
        }

        try {
            $message = app(InternalChatService::class)->sendMessage(
                conversation: $conversation,
                sender: $user,
                body: $bodyToSend,
                attachment: $this->attachment instanceof UploadedFile ? $this->attachment : null,
                replyToId: $this->replyToMessageId,
                encryption: null,
            );
        } catch (AuthorizationException|InvalidArgumentException $e) {
            $this->feedbackError = $e->getMessage();

            return;
        }

        $this->messageBody = '';
        $this->attachment = null;
        $this->replyToMessageId = null;
        $this->lastSeenMessageId = (int) $message->id;
        $this->lastPollSignature = '';

        $this->dispatch('internal-chat-unread-updated');
        $this->dispatch('internal-chat-scroll-bottom');
        $this->dispatch('internal-chat-message-sent');
    }

    /**
     * @return array{ok: bool, keyVersion?: int, fingerprint?: string, error?: string}
     */
    public function registerEncryptionKey(
        string $publicKeyJwk,
        string $encryptedPrivateKey,
        string $keySalt,
        string $keyIv,
        string $fingerprint,
    ): array {
        $user = Auth::user();
        if (! $user instanceof User) {
            return ['ok' => false, 'error' => 'Sesi pengguna tidak valid.'];
        }

        if (! Schema::hasTable('user_chat_keys')) {
            return ['ok' => false, 'error' => 'Tabel kunci enkripsi belum tersedia. Silakan jalankan migrasi database.'];
        }

        $decodedJwk = json_decode($publicKeyJwk, true);
        if (! is_array($decodedJwk)
            || ($decodedJwk['kty'] ?? null) !== 'EC'
            || ($decodedJwk['crv'] ?? null) !== 'P-256'
            || blank($decodedJwk['x'] ?? null)
            || blank($decodedJwk['y'] ?? null)
        ) {
            return ['ok' => false, 'error' => 'Format kunci publik enkripsi tidak valid.'];
        }

        if (blank($encryptedPrivateKey) || blank($keySalt) || blank($keyIv) || blank($fingerprint)) {
            return ['ok' => false, 'error' => 'Data kunci enkripsi tidak lengkap.'];
        }

        $saved = app(InternalChatService::class)->upsertUserKey(
            user: $user,
            publicKeyJwk: $publicKeyJwk,
            encryptedPrivateKey: $encryptedPrivateKey,
            keySalt: $keySalt,
            keyIv: $keyIv,
            fingerprint: $fingerprint,
        );

        return [
            'ok' => true,
            'keyVersion' => (int) $saved->key_version,
            'fingerprint' => (string) $saved->fingerprint,
        ];
    }

    public function deleteMessage(int $messageId): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $message = ChatMessage::query()->find($messageId);
        if (! $message instanceof ChatMessage) {
            return;
        }

        try {
            app(InternalChatService::class)->deleteMessage($message, $user);
        } catch (AuthorizationException $e) {
            $this->feedbackError = $e->getMessage();

            return;
        }

        if ($this->replyToMessageId === $messageId) {
            $this->replyToMessageId = null;
        }

        $this->lastPollSignature = '';
        $this->dispatch('internal-chat-unread-updated');
    }

    public function promptDeleteMessage(int $messageId): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $message = ChatMessage::query()->find($messageId);
        if (! $message instanceof ChatMessage || (int) $message->sender_id !== (int) $user->id) {
            return;
        }

        $this->confirmDeleteType = 'message';
        $this->confirmDeleteId = (int) $message->id;
        $this->confirmDeleteName = '';
        $this->confirmDeleteHasAttachment = filled($message->attachment_name);
        $this->lastPollSignature = '';
    }

    public function promptDeleteConversation(?int $conversationId = null): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $targetId = $conversationId ?? $this->activeConversationId;
        if ($targetId === null) {
            return;
        }

        $conversation = ChatConversation::query()->with(['userOne', 'userTwo'])->find($targetId);
        if (! $conversation instanceof ChatConversation || ! $conversation->hasParticipant((int) $user->id)) {
            return;
        }

        $other = $conversation->otherParticipant((int) $user->id);

        $this->confirmDeleteType = 'conversation';
        $this->confirmDeleteId = (int) $conversation->id;
        $this->confirmDeleteName = (string) ($other?->name ?? 'pengguna ini');
        $this->confirmDeleteHasAttachment = false;
        $this->lastPollSignature = '';
    }

    public function cancelDeleteConfirm(): void
    {
        $this->confirmDeleteType = null;
        $this->confirmDeleteId = null;
        $this->confirmDeleteName = '';
        $this->confirmDeleteHasAttachment = false;
        $this->lastPollSignature = '';
    }

    public function confirmPendingDelete(): void
    {
        $type = $this->confirmDeleteType;
        $targetId = $this->confirmDeleteId;
        $this->cancelDeleteConfirm();

        if ($targetId === null) {
            return;
        }

        if ($type === 'message') {
            $this->deleteMessage($targetId);
        } elseif ($type === 'conversation') {
            $this->deleteConversation($targetId);
        }
    }

    public function deleteConversation(?int $conversationId = null): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $targetId = $conversationId ?? $this->activeConversationId;
        if ($targetId === null) {
            return;
        }

        $conversation = ChatConversation::query()->find($targetId);
        if (! $conversation instanceof ChatConversation) {
            if ($this->activeConversationId === $targetId) {
                $this->activeConversationId = null;
                $this->replyToMessageId = null;
                $this->lastSeenMessageId = 0;
                $this->wasOtherTyping = false;
                $this->messageBody = '';
                $this->clearAttachment();
            }

            return;
        }

        try {
            app(InternalChatService::class)->deleteConversation($conversation, $user);
        } catch (AuthorizationException $e) {
            $this->feedbackError = $e->getMessage();

            return;
        }

        if ($this->activeConversationId === (int) $conversation->id) {
            $this->activeConversationId = null;
            $this->replyToMessageId = null;
            $this->lastSeenMessageId = 0;
            $this->lastOtherReadMessageId = 0;
            $this->lastTrashedMessageCount = 0;
            $this->wasOtherTyping = false;
            $this->messageBody = '';
            $this->clearAttachment();
            $this->feedbackError = '';
        }

        $this->lastPollSignature = '';
        $this->dispatch('internal-chat-unread-updated');
    }

    public function pollActive(): void
    {
        if (! $this->isOpen) {
            return;
        }

        $user = Auth::user();
        if (! $user instanceof User) {
            return;
        }

        $chatService = app(InternalChatService::class);
        $chatService->touchOnlinePresence($user);
        $chatService->pruneExpiredAttachmentsIfDue();
        $hadStaleAttachment = $this->sanitizePendingAttachment();

        if (! $chatService->hasChatTables()) {
            $this->skipRender();

            return;
        }

        $latestGlobalMsgId = (int) (ChatConversation::query()
            ->forUser((int) $user->id)
            ->max('last_message_id') ?? 0);
        $totalUnread = $chatService->getTotalUnreadCount($user);

        $latestId = 0;
        $otherReadId = 0;
        $isNowTyping = false;
        $trashedCount = 0;

        if ($this->activeConversationId !== null) {
            $conversation = ChatConversation::query()->find($this->activeConversationId);
            if (! $conversation instanceof ChatConversation || ! $conversation->hasParticipant((int) $user->id)) {
                $this->activeConversationId = null;
                $this->replyToMessageId = null;
                $this->lastSeenMessageId = 0;
                $this->lastOtherReadMessageId = 0;
                $this->lastTrashedMessageCount = 0;
                $this->wasOtherTyping = false;
                $this->lastPollSignature = '';
                $this->cancelDeleteConfirm();
                $this->dispatch('internal-chat-unread-updated');

                return;
            }

            $latestId = (int) ($conversation->last_message_id ?? 0);
            if ($latestId > $this->lastSeenMessageId) {
                $chatService->markAsRead($conversation, $user);
                $this->lastSeenMessageId = $latestId;
                $totalUnread = $chatService->getTotalUnreadCount($user);
                $this->dispatch('internal-chat-unread-updated');
                $this->dispatch('internal-chat-scroll-bottom');
            }

            $otherUserId = (int) $conversation->user_one_id === (int) $user->id
                ? (int) $conversation->user_two_id
                : (int) $conversation->user_one_id;
            $otherReadId = (int) ($conversation->otherLastReadMessageIdFor((int) $user->id) ?? 0);
            $isNowTyping = $chatService->isTyping($conversation, $otherUserId);
            $trashedCount = (int) ChatMessage::onlyTrashed()
                ->where('conversation_id', $conversation->id)
                ->count();

            if ($isNowTyping && ! $this->wasOtherTyping) {
                $this->dispatch('internal-chat-scroll-bottom');
            }

            $this->wasOtherTyping = $isNowTyping;
            $this->lastOtherReadMessageId = $otherReadId;
            $this->lastTrashedMessageCount = $trashedCount;
        }

        $signature = $this->computePollSignature(
            $this->activeConversationId,
            $latestId,
            $otherReadId,
            $isNowTyping,
            $trashedCount,
            $latestGlobalMsgId,
            $totalUnread,
        );

        if (! $hadStaleAttachment && $this->lastPollSignature !== '' && $this->lastPollSignature === $signature) {
            $this->skipRender();

            return;
        }

        $this->lastPollSignature = $signature;
    }

    protected function computePollSignature(
        ?int $activeConversationId,
        int $latestId,
        int $otherReadId,
        bool $isNowTyping,
        int $trashedCount,
        int $latestGlobalMsgId,
        int $totalUnread,
    ): string {
        return implode('|', [
            $activeConversationId ?? 0,
            $latestId,
            $otherReadId,
            $isNowTyping ? 1 : 0,
            $trashedCount,
            $latestGlobalMsgId,
            $totalUnread,
            $this->confirmDeleteType ?? '',
            $this->confirmDeleteId ?? 0,
        ]);
    }

    protected function resolveMemberProfileUrl(User $user): ?string
    {
        try {
            return MemberProfile::getUrl(['user' => $user->id]);
        } catch (\Throwable) {
            return null;
        }
    }

    public function render(): View
    {
        $user = Auth::user();
        $chatService = app(InternalChatService::class);
        $hasTables = $chatService->hasChatTables();

        /** @var Collection<int, ChatConversation> $conversations */
        $conversations = collect();
        /** @var Collection<int, User> $availableUsers */
        $availableUsers = collect();
        $activeConversation = null;
        $otherUser = null;
        $otherUserProfileUrl = null;
        /** @var Collection<int, ChatMessage> $messages */
        $messages = collect();
        $hasOlderMessages = false;
        $otherLastReadMessageId = 0;
        $replyToMessage = null;
        $totalUnread = 0;
        $isOtherTyping = false;
        $pendingAttachment = null;
        $onlineUserMap = [];

        $this->sanitizePendingAttachment();
        if ($this->attachment instanceof UploadedFile) {
            try {
                $pendingName = (string) $this->attachment->getClientOriginalName();
                $pendingSizeBytes = (int) ($this->attachment->getSize() ?? 0);
                $pendingSizeLabel = $pendingSizeBytes < 1024
                    ? $pendingSizeBytes.' B'
                    : ($pendingSizeBytes < 1048576
                        ? number_format($pendingSizeBytes / 1024, 1, ',', '.').' KB'
                        : number_format($pendingSizeBytes / 1048576, 2, ',', '.').' MB');

                $pendingAttachment = [
                    'name' => $pendingName,
                    'ext' => strtolower(pathinfo($pendingName, PATHINFO_EXTENSION)),
                    'sizeLabel' => $pendingSizeLabel,
                    'key' => md5((string) $this->attachment->getFilename()),
                ];
            } catch (\Throwable) {
                $this->attachment = null;
                $pendingAttachment = null;
            }
        }

        if ($this->isOpen && $user instanceof User && $hasTables) {
            $conversations = $chatService->listConversationsForUser($user, $this->search);
            $totalUnread = $chatService->getTotalUnreadCount($user);

            $existingOtherUserIds = $conversations
                ->map(fn (ChatConversation $conversation): ?int => $conversation->otherParticipant((int) $user->id)?->id)
                ->filter()
                ->values()
                ->all();

            $availableUsers = $chatService->listAvailableUsers($user, $this->search, $existingOtherUserIds);

            $allOnlineCheckIds = array_merge(
                $existingOtherUserIds,
                $availableUsers->pluck('id')->map(fn ($id): int => (int) $id)->all(),
            );

            if ($this->activeConversationId !== null) {
                $candidate = ChatConversation::query()
                    ->with(['userOne.roles', 'userTwo.roles'])
                    ->find($this->activeConversationId);

                if ($candidate instanceof ChatConversation && $candidate->hasParticipant((int) $user->id)) {
                    $activeConversation = $candidate;
                    $otherUser = $candidate->otherParticipant((int) $user->id);
                    if ($otherUser instanceof User) {
                        $allOnlineCheckIds[] = (int) $otherUser->id;
                    }
                    $isOtherTyping = $otherUser instanceof User
                        ? $chatService->isTyping($candidate, (int) $otherUser->id)
                        : false;
                    $otherUserProfileUrl = $otherUser instanceof User ? $this->resolveMemberProfileUrl($otherUser) : null;
                    $otherLastReadMessageId = (int) ($candidate->otherLastReadMessageIdFor((int) $user->id) ?? 0);

                    $totalMessages = ChatMessage::withTrashed()
                        ->where('conversation_id', $candidate->id)
                        ->count();

                    $messages = ChatMessage::withTrashed()
                        ->where('conversation_id', $candidate->id)
                        ->with(['sender', 'replyTo.sender'])
                        ->orderByDesc('id')
                        ->limit($this->messagesLimit)
                        ->get()
                        ->reverse()
                        ->values();

                    $hasOlderMessages = $totalMessages > $this->messagesLimit;

                    if ($this->replyToMessageId !== null) {
                        $replyToMessage = ChatMessage::query()
                            ->where('conversation_id', $candidate->id)
                            ->with('sender')
                            ->find($this->replyToMessageId);
                    }
                } else {
                    $this->activeConversationId = null;
                }
            }

            $onlineUserMap = $chatService->resolveOnlineUserMap($allOnlineCheckIds, (int) $user->id);

            $activeLatestId = (int) ($activeConversation?->last_message_id ?? 0);
            $activeTrashedCount = $activeConversation instanceof ChatConversation
                ? (int) ChatMessage::onlyTrashed()->where('conversation_id', $activeConversation->id)->count()
                : 0;
            $latestGlobalMsgId = (int) ($conversations->max('last_message_id') ?? 0);

            $this->lastSeenMessageId = $activeLatestId;
            $this->lastOtherReadMessageId = $otherLastReadMessageId;
            $this->lastTrashedMessageCount = $activeTrashedCount;
            $this->wasOtherTyping = $isOtherTyping;
            $this->lastPollSignature = $this->computePollSignature(
                $activeConversation?->id,
                $activeLatestId,
                $otherLastReadMessageId,
                $isOtherTyping,
                $activeTrashedCount,
                $latestGlobalMsgId,
                $totalUnread,
            );
        }

        $confirmDeleteMessage = null;
        if ($this->confirmDeleteType === 'message' && $this->confirmDeleteId !== null && $activeConversation instanceof ChatConversation) {
            $confirmDeleteMessage = ChatMessage::query()
                ->where('conversation_id', $activeConversation->id)
                ->find($this->confirmDeleteId);
        }

        return view('livewire.internal-chat.chat-drawer', [
            'currentUser' => $user,
            'hasTables' => $hasTables,
            'conversations' => $conversations,
            'availableUsers' => $availableUsers,
            'activeConversation' => $activeConversation,
            'otherUser' => $otherUser,
            'otherUserProfileUrl' => $otherUserProfileUrl,
            'messages' => $messages,
            'hasOlderMessages' => $hasOlderMessages,
            'otherLastReadMessageId' => $otherLastReadMessageId,
            'replyToMessage' => $replyToMessage,
            'totalUnread' => $totalUnread,
            'isOtherTyping' => $isOtherTyping,
            'pendingAttachment' => $pendingAttachment,
            'onlineUserMap' => $onlineUserMap,
            'confirmDeleteMessage' => $confirmDeleteMessage,
        ]);
    }
}
