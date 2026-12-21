@php
    $e2eeUserId = $currentUser ? (int) $currentUser->id : 0;
    $buildE2eePayload = static function ($msg, $conv, string $prefix = '', int $limit = 0) use ($e2eeUserId): ?string {
        if (! $msg || ! $conv || ! $msg->is_encrypted || blank($msg->body) || blank($msg->encryption_iv)) {
            return null;
        }
        $other = $conv->otherParticipant($e2eeUserId);
        $otherPubJwk = $other?->chatKey?->public_key_jwk;
        if (blank($otherPubJwk)) {
            return null;
        }
        $senderIsOne = (int) $msg->sender_id === (int) $conv->user_one_id;
        $u1v = (int) ($senderIsOne ? ($msg->sender_key_version ?? 1) : ($msg->recipient_key_version ?? 1));
        $u2v = (int) ($senderIsOne ? ($msg->recipient_key_version ?? 1) : ($msg->sender_key_version ?? 1));

        return json_encode([
            'c' => (string) $msg->body,
            'iv' => (string) $msg->encryption_iv,
            'cid' => (int) $conv->id,
            'u1' => (int) $conv->user_one_id,
            'u2' => (int) $conv->user_two_id,
            'u1v' => $u1v,
            'u2v' => $u2v,
            'opk' => (string) $otherPubJwk,
            'prefix' => $prefix,
            'limit' => $limit,
            'key' => 'm:'.$msg->id.':'.$u1v.':'.$u2v,
        ]);
    };
@endphp

<div
    x-data="{
        lastTypingPingAt: 0,
        closingDrawer: false,
        sending: false,
        justSentPlane: false,
        pendingMessage: null,
        draftBody: '',
        hasDraftText: false,
        showScrollFab: false,
        dragDepth: 0,
        deleteConfirm: {
            open: false,
            mode: 'message',
            messageId: null,
            conversationId: null,
            targetName: '',
            snippet: '',
            hasAttachment: false,
            busy: false
        },
        e2ee: {
            supported: true,
            status: 'checking',
            pin: '',
            pinConfirm: '',
            showPin: false,
            busy: false,
            error: '',
            resetMode: false,
            myKeyVersion: null,
            myFingerprint: '',
            userId: {{ $e2eeUserId }}
        },
        _privateKey: null,
        _loadedKeySig: '',
        _morphHookRegistered: false,
        init() {
            if (window.Livewire && typeof window.Livewire.hook === 'function' && !this._morphHookRegistered) {
                this._morphHookRegistered = true;
                window.Livewire.hook('morphed', ({ el }) => {
                    if (this.$root && (el === this.$root || this.$root.contains(el))) {
                        this.$nextTick(() => this.decryptAll());
                    }
                });
            }
        },
        upload: {
            active: false,
            progress: 0,
            fileName: ''
        },
        preview: {
            open: false,
            type: '',
            name: '',
            size: '',
            ext: '',
            url: '',
            downloadUrl: '',
            previewUrl: '',
            loading: false,
            imgLoaded: false,
            imgZoomed: false,
            pdfLoaded: false,
            error: '',
            sheets: [],
            activeSheet: 0,
            maxRows: 200,
            docxBlocks: [],
            docxHtml: '',
            docxHasContent: false,
            docxZoom: 100,
            docxTruncated: false,
            docxMaxBlocks: 300
        },
        scrollToBottom(smooth = true) {
            this.$nextTick(() => {
                const container = this.$refs.messagesContainer;
                if (!container) {
                    return;
                }
                if (smooth && typeof container.scrollTo === 'function') {
                    container.scrollTo({ top: container.scrollHeight, behavior: 'smooth' });
                } else {
                    container.scrollTop = container.scrollHeight;
                }
                this.showScrollFab = false;
            });
        },
        checkScrollPosition() {
            const container = this.$refs.messagesContainer;
            if (!container) {
                this.showScrollFab = false;
                return;
            }
            const distanceFromBottom = container.scrollHeight - container.scrollTop - container.clientHeight;
            this.showScrollFab = distanceFromBottom > 160;
        },
        closeChatAnimated() {
            if (this.closingDrawer) {
                return;
            }
            this.closingDrawer = true;
            setTimeout(() => {
                $wire.closeChat().finally(() => {
                    this.closingDrawer = false;
                    this.dragDepth = 0;
                    this.showScrollFab = false;
                    this.deleteConfirm = { open: false, mode: 'message', messageId: null, conversationId: null, targetName: '', snippet: '', hasAttachment: false, busy: false };
                });
            }, 170);
        },
        openDeleteConfirm(messageId, hasAttachment = false, triggerEl = null) {
            if (!messageId) {
                return;
            }
            const rawText = triggerEl?.closest('[data-msg-id]')?.querySelector('[data-e2ee-msg], [data-msg-body]')?.textContent?.trim() || '';
            const snippet = rawText.length > 90 ? rawText.slice(0, 90) + '...' : rawText;
            this.deleteConfirm = {
                open: true,
                mode: 'message',
                messageId: Number(messageId),
                conversationId: null,
                targetName: '',
                snippet: snippet,
                hasAttachment: Boolean(hasAttachment),
                busy: false
            };
        },
        openDeleteConversationConfirm(conversationId, targetName = '') {
            if (!conversationId) {
                return;
            }
            this.deleteConfirm = {
                open: true,
                mode: 'conversation',
                messageId: null,
                conversationId: Number(conversationId),
                targetName: String(targetName || ''),
                snippet: '',
                hasAttachment: false,
                busy: false
            };
        },
        closeDeleteConfirm() {
            if (this.deleteConfirm.busy) {
                return;
            }
            this.deleteConfirm = {
                open: false,
                mode: 'message',
                messageId: null,
                conversationId: null,
                targetName: '',
                snippet: '',
                hasAttachment: false,
                busy: false
            };
        },
        confirmDeleteMessage() {
            if (this.deleteConfirm.busy) {
                return;
            }
            if (this.deleteConfirm.mode === 'conversation') {
                if (!this.deleteConfirm.conversationId) {
                    return;
                }
                const targetConvId = this.deleteConfirm.conversationId;
                this.deleteConfirm.busy = true;
                $wire.deleteConversation(targetConvId).finally(() => {
                    this.deleteConfirm = {
                        open: false,
                        mode: 'message',
                        messageId: null,
                        conversationId: null,
                        targetName: '',
                        snippet: '',
                        hasAttachment: false,
                        busy: false
                    };
                    this.draftBody = '';
                    this.hasDraftText = false;
                });
                return;
            }
            if (!this.deleteConfirm.messageId) {
                return;
            }
            const targetId = this.deleteConfirm.messageId;
            this.deleteConfirm.busy = true;
            $wire.deleteMessage(targetId).finally(() => {
                this.deleteConfirm = {
                    open: false,
                    mode: 'message',
                    messageId: null,
                    conversationId: null,
                    targetName: '',
                    snippet: '',
                    hasAttachment: false,
                    busy: false
                };
                this.$nextTick(() => this.decryptAll());
            });
        },
        autoResizeTextarea() {
            const el = this.$refs.messageInput;
            if (!el) {
                return;
            }
            el.style.height = 'auto';
            el.style.height = Math.min(el.scrollHeight, 128) + 'px';
        },
        async syncE2eeState(userId, myKeyMeta, myKeyUrl) {
            this.e2ee.userId = userId;
            if (!window.PktChatE2ee || !window.PktChatE2ee.isSupported()) {
                this.e2ee.supported = false;
                this.e2ee.status = 'unsupported';
                return;
            }
            this.e2ee.supported = true;
            if (!myKeyMeta || !myKeyMeta.public_key_jwk || !myKeyUrl) {
                this.e2ee.status = 'error';
                this.e2ee.error = 'Kunci enkripsi belum tersedia.';
                return;
            }
            this.e2ee.myKeyVersion = Number(myKeyMeta.key_version || 1);
            this.e2ee.myFingerprint = String(myKeyMeta.fingerprint || '');
            const expectedSig = String(userId) + ':' + String(this.e2ee.myKeyVersion) + ':' + String(this.e2ee.myFingerprint);

            if (this._loadedKeySig && this._loadedKeySig !== expectedSig) {
                this._privateKey = null;
                this._loadedKeySig = '';
                window.PktChatE2ee.clearMemoryCaches();
            }

            if (this._privateKey && this.e2ee.status === 'unlocked' && this._loadedKeySig === expectedSig) {
                this.$nextTick(() => this.decryptAll());
                return;
            }

            let cached = null;
            try {
                cached = await window.PktChatE2ee.loadLocalPrivateKey(userId, this.e2ee.myKeyVersion, this.e2ee.myFingerprint);
            } catch (e) {
                cached = null;
            }
            if (cached) {
                this._privateKey = cached;
                this._loadedKeySig = expectedSig;
                this.e2ee.status = 'unlocked';
                this.e2ee.error = '';
                this.$nextTick(() => this.decryptAll());
                return;
            }

            this.e2ee.status = 'checking';
            this.e2ee.error = '';
            try {
                const response = await fetch(myKeyUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });
                const data = await response.json().catch(() => null);
                if (!response.ok || !data || !data.private_key_jwk) {
                    this.e2ee.status = 'error';
                    this.e2ee.error = (data && data.message) ? data.message : 'Gagal menyiapkan kunci enkripsi otomatis.';
                    return;
                }
                const keyVer = Number(data.key_version || this.e2ee.myKeyVersion || 1);
                const fp = String(data.fingerprint || this.e2ee.myFingerprint || '');
                const priv = await window.PktChatE2ee.importAndStorePrivateJwk(userId, keyVer, fp, data.private_key_jwk);
                this._privateKey = priv;
                this.e2ee.myKeyVersion = keyVer;
                this.e2ee.myFingerprint = fp;
                this._loadedKeySig = String(userId) + ':' + String(keyVer) + ':' + String(fp);
                this.e2ee.status = 'unlocked';
                this.e2ee.error = '';
                this.$nextTick(() => this.decryptAll());
            } catch (e) {
                this.e2ee.status = 'error';
                this.e2ee.error = 'Koneksi bermasalah saat menyiapkan enkripsi chat. Silakan coba lagi.';
            }
        },
        async decryptEl(el) {
            if (!el || !el.dataset || !el.dataset.e2eeMsg) {
                return;
            }
            let payload = null;
            try {
                payload = JSON.parse(el.dataset.e2eeMsg);
            } catch (e) {
                delete el.dataset.e2eeDone;
                el.textContent = 'Pesan terenkripsi';
                return;
            }
            const prefix = payload.prefix || '';
            const doneKey = (payload.key || '') + '|' + prefix + '|' + (payload.limit || 0);
            if (el.dataset.e2eeDone === doneKey && el.textContent && !el.textContent.includes('Pesan terenkripsi end-to-end')) {
                return;
            }
            if (!this._privateKey || this.e2ee.status !== 'unlocked' || !window.PktChatE2ee) {
                delete el.dataset.e2eeDone;
                el.textContent = prefix + 'Pesan terenkripsi end-to-end';
                return;
            }
            try {
                let text = await window.PktChatE2ee.decryptText(
                    payload.c,
                    payload.iv,
                    this._privateKey,
                    payload.opk,
                    payload.cid,
                    payload.u1,
                    payload.u2,
                    payload.u1v,
                    payload.u2v,
                    payload.key
                );
                if (payload.limit && payload.limit > 0 && text.length > payload.limit) {
                    text = text.slice(0, payload.limit) + '...';
                }
                el.textContent = prefix + text;
                el.dataset.e2eeDone = doneKey;
            } catch (e) {
                delete el.dataset.e2eeDone;
                el.textContent = prefix + 'Pesan dienkripsi dengan kunci sebelumnya';
            }
        },
        decryptAll() {
            const nodes = this.$root.querySelectorAll('[data-e2ee-msg]');
            nodes.forEach((node) => this.decryptEl(node));
        },
        async submitMessage() {
            if (this.sending || this.upload.active) {
                return;
            }
            const text = String(this.draftBody || '').trim();
            const fileName = String(this.upload.fileName || '').trim();
            if (text === '' && fileName === '') {
                return;
            }

            let enc = null;
            let senderKeyVer = null;
            let recipientKeyVer = null;

            if (text !== '') {
                const roomEl = this.$refs.chatRoom;
                let roomCtx = null;
                try {
                    roomCtx = roomEl?.dataset?.e2eeRoom ? JSON.parse(roomEl.dataset.e2eeRoom) : null;
                } catch (e) {
                    roomCtx = null;
                }
                if (!this._privateKey || this.e2ee.status !== 'unlocked' || !roomCtx || !roomCtx.otherPubJwk) {
                    this.e2ee.error = 'Kunci enkripsi belum siap untuk mengirim pesan terenkripsi.';
                    return;
                }
                senderKeyVer = Number(roomCtx.myKeyVer || 1);
                recipientKeyVer = Number(roomCtx.otherKeyVer || 1);
                const u1v = Number(roomCtx.myId) === Number(roomCtx.u1) ? senderKeyVer : recipientKeyVer;
                const u2v = Number(roomCtx.myId) === Number(roomCtx.u1) ? recipientKeyVer : senderKeyVer;
                try {
                    enc = await window.PktChatE2ee.encryptText(
                        text,
                        this._privateKey,
                        roomCtx.otherPubJwk,
                        roomCtx.cid,
                        roomCtx.u1,
                        roomCtx.u2,
                        u1v,
                        u2v
                    );
                } catch (e) {
                    this.e2ee.error = 'Gagal mengenkripsi pesan. Muat ulang halaman lalu coba lagi.';
                    return;
                }
            }

            this.sending = true;
            this.justSentPlane = false;
            this.$nextTick(() => {
                this.justSentPlane = true;
                setTimeout(() => { this.justSentPlane = false; }, 380);
            });
            const now = new Date();
            const hh = String(now.getHours()).padStart(2, '0');
            const mm = String(now.getMinutes()).padStart(2, '0');
            this.pendingMessage = {
                body: text,
                fileName: fileName,
                time: hh + ':' + mm
            };
            this.draftBody = '';
            this.hasDraftText = false;
            this.autoResizeTextarea();
            this.scrollToBottom(true);

            const sendPromise = enc
                ? $wire.sendMessage(enc.ciphertext, enc.iv, enc.version, senderKeyVer, recipientKeyVer)
                : $wire.sendMessage(null, null, null, null, null);

            sendPromise.finally(() => {
                this.sending = false;
                this.pendingMessage = null;
                this.hasDraftText = String(this.draftBody || '').trim().length > 0;
                this.autoResizeTextarea();
                this.$nextTick(() => {
                    this.checkScrollPosition();
                    this.decryptAll();
                });
            });
        },
        handleFileDrop(event) {
            this.dragDepth = 0;
            const files = event.dataTransfer?.files;
            const input = this.$refs.attachmentInput;
            if (!files || files.length === 0 || !input || typeof DataTransfer === 'undefined') {
                return;
            }
            const dt = new DataTransfer();
            dt.items.add(files[0]);
            input.files = dt.files;
            this.upload.fileName = files[0].name || '';
            input.dispatchEvent(new Event('change', { bubbles: true }));
        },
        jumpToMessage(messageId) {
            const container = this.$refs.messagesContainer;
            if (!container) {
                return;
            }
            const target = container.querySelector('[data-msg-id=&quot;' + messageId + '&quot;]');
            if (!target) {
                return;
            }
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            target.classList.remove('pkt-chat-msg-highlight');
            void target.offsetWidth;
            target.classList.add('pkt-chat-msg-highlight');
            setTimeout(() => {
                target.classList.remove('pkt-chat-msg-highlight');
            }, 1350);
        },
        handleTypingInput(val) {
            const trimmed = String(val || '').trim();
            if (trimmed === '') {
                this.lastTypingPingAt = 0;
                $wire.stopTyping();
                return;
            }
            const now = Date.now();
            if (now - this.lastTypingPingAt >= 2500) {
                this.lastTypingPingAt = now;
                $wire.notifyTyping();
            }
        },
        openPreview(payload) {
            if (!payload || !payload.type) {
                return;
            }
            this.preview = {
                open: true,
                type: payload.type,
                name: payload.name || '',
                size: payload.size || '',
                ext: (payload.ext || '').toUpperCase(),
                url: payload.url || '',
                downloadUrl: payload.downloadUrl || '',
                previewUrl: payload.previewUrl || '',
                loading: payload.type === 'spreadsheet' || payload.type === 'docx',
                imgLoaded: false,
                imgZoomed: false,
                pdfLoaded: false,
                error: '',
                sheets: [],
                activeSheet: 0,
                maxRows: 200,
                docxBlocks: [],
                docxHtml: '',
                docxHasContent: false,
                docxZoom: 100,
                docxTruncated: false,
                docxMaxBlocks: 300
            };
            if (payload.type === 'spreadsheet' && payload.previewUrl) {
                this.loadSpreadsheetPreview(payload.previewUrl);
            } else if (payload.type === 'docx' && payload.previewUrl) {
                this.loadDocxPreview(payload.previewUrl);
            }
        },
        async loadDocxPreview(url) {
            this.preview.loading = true;
            this.preview.error = '';
            try {
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });
                const data = await response.json().catch(() => null);
                if (!response.ok) {
                    this.preview.error = (data && data.message)
                        ? data.message
                        : (response.status === 410
                            ? 'Lampiran sudah kedaluwarsa dan dihapus otomatis setelah 30 menit.'
                            : 'File Word (.docx) tidak dapat dipratinjau. Silakan unduh file untuk membukanya.');
                    return;
                }
                if (!this.preview.open || this.preview.previewUrl !== url) {
                    return;
                }
                this.preview.docxBlocks = Array.isArray(data?.blocks) ? data.blocks : [];
                this.preview.docxHtml = String(data?.html || '');
                this.preview.docxHasContent = Boolean(data?.has_content || this.preview.docxBlocks.length > 0);
                this.preview.docxTruncated = Boolean(data?.truncated);
                this.preview.docxMaxBlocks = Number(data?.max_blocks || 300);
            } catch (e) {
                this.preview.error = 'Gagal memuat pratinjau dokumen Word. Silakan coba lagi atau unduh file.';
            } finally {
                this.preview.loading = false;
            }
        },
        async loadSpreadsheetPreview(url) {
            this.preview.loading = true;
            this.preview.error = '';
            try {
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });
                const data = await response.json().catch(() => null);
                if (!response.ok) {
                    this.preview.error = (data && data.message)
                        ? data.message
                        : (response.status === 410
                            ? 'Lampiran sudah kedaluwarsa dan dihapus otomatis setelah 30 menit.'
                            : 'File tidak dapat dipratinjau. Silakan unduh file untuk membukanya.');
                    return;
                }
                if (!this.preview.open || this.preview.previewUrl !== url) {
                    return;
                }
                this.preview.sheets = Array.isArray(data?.sheets) ? data.sheets : [];
                this.preview.maxRows = Number(data?.max_rows || 200);
                this.preview.activeSheet = 0;
            } catch (e) {
                this.preview.error = 'Gagal memuat pratinjau file. Silakan coba lagi atau unduh file.';
            } finally {
                this.preview.loading = false;
            }
        },
        closePreview() {
            this.preview.open = false;
            this.preview.url = '';
            this.preview.previewUrl = '';
            this.preview.sheets = [];
            this.preview.docxBlocks = [];
            this.preview.docxHtml = '';
            this.preview.docxHasContent = false;
            this.preview.docxZoom = 100;
            this.preview.docxTruncated = false;
            this.preview.error = '';
            this.preview.loading = false;
            this.preview.imgLoaded = false;
            this.preview.imgZoomed = false;
            this.preview.pdfLoaded = false;
            this.preview.activeSheet = 0;
        },
        colLabel(index) {
            let label = '';
            let n = index;
            while (n >= 0) {
                label = String.fromCharCode((n % 26) + 65) + label;
                n = Math.floor(n / 26) - 1;
            }
            return label;
        }
    }"
    x-on:internal-chat-scroll-bottom.window="scrollToBottom(true); $nextTick(() => decryptAll())"
    x-on:internal-chat-message-sent.window="lastTypingPingAt = 0; upload.active = false; upload.progress = 0; upload.fileName = ''; pendingMessage = null; draftBody = ''; hasDraftText = false; scrollToBottom(true); $nextTick(() => { autoResizeTextarea(); decryptAll(); $refs.messageInput?.focus(); })"
    x-on:keydown.escape.window="if (deleteConfirm.open) { closeDeleteConfirm(); } else if (preview.open) { closePreview(); } else if ($wire.isOpen) { closeChatAnimated(); }"
>
    <div wire:ignore class="hidden">@include('livewire.internal-chat.e2ee-script')</div>

    @if ($isOpen && $currentUser)
        @php
            $myKeyJson = json_encode($myChatKey);
            $myKeyUrl = route('internal-chat.e2ee.my-key');
        @endphp
        <div
            wire:poll.visible.2500ms="pollActive"
            x-init="syncE2eeState({{ $e2eeUserId }}, JSON.parse($el.dataset.myKey || 'null'), $el.dataset.myKeyUrl)"
            data-my-key="{{ $myKeyJson }}"
            data-my-key-url="{{ $myKeyUrl }}"
            class="fixed inset-0 z-[65] flex {{ $isExpanded ? 'items-center justify-center p-2 sm:p-4' : 'justify-end' }}"
            role="dialog"
            aria-modal="true"
            aria-label="Chat Internal"
        >
            {{-- Backdrop --}}
            <div
                :class="closingDrawer ? 'pkt-chat-backdrop-out' : 'pkt-chat-backdrop-in'"
                class="fixed inset-0 bg-slate-950/45 backdrop-blur-[2px]"
                x-on:click="closeChatAnimated()"
            ></div>

            {{-- Panel Chat --}}
            <div
                :class="closingDrawer ? ({{ $isExpanded ? 'true' : 'false' }} ? 'pkt-chat-panel-expanded-out' : 'pkt-chat-panel-slide-out') : ({{ $isExpanded ? 'true' : 'false' }} ? 'pkt-chat-panel-expanded' : 'pkt-chat-panel-slide')"
                class="pkt-chat-panel-in relative z-10 flex flex-col bg-white dark:bg-[#151B24] border border-black/[0.08] dark:border-white/[0.1] shadow-2xl overflow-hidden transition-all duration-300 ease-out {{ $isExpanded ? 'w-full max-w-6xl h-[94vh] sm:h-[88vh] rounded-2xl' : 'w-full max-w-full sm:max-w-[780px] h-full sm:h-[100dvh]' }}"
            >
                {{-- Top Header Bar --}}
                <div class="shrink-0 px-4 py-3 border-b border-black/[0.06] dark:border-white/[0.08] bg-slate-50/90 dark:bg-[#10151D] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-8 h-8 rounded-xl bg-[#0054A6]/12 dark:bg-[#0054A6]/25 text-[#0054A6] dark:text-sky-300 flex items-center justify-center shrink-0">
                            <x-heroicon-o-chat-bubble-left-right class="w-4 h-4" />
                        </span>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h2 class="text-sm font-bold text-[#10141A] dark:text-white truncate">Chat Internal</h2>
                                <span
                                    x-show="e2ee.status === 'unlocked'"
                                    x-cloak
                                    :title="e2ee.myFingerprint ? 'Enkripsi end-to-end aktif • Kunci: ' + e2ee.myFingerprint : 'Enkripsi end-to-end aktif'"
                                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-500/25 text-[10px] font-bold leading-none"
                                >
                                    <x-heroicon-s-lock-closed class="w-2.5 h-2.5" />
                                    <span>E2EE</span>
                                </span>
                                @if ($totalUnread > 0)
                                    <span class="px-1.5 py-0.5 rounded-full bg-[#F47920] text-white text-[10px] font-bold leading-none tabular-nums">
                                        {{ $totalUnread > 99 ? '99+' : $totalUnread }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                Pesan pribadi antar pengguna lintas portal
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1 shrink-0">
                        <button
                            type="button"
                            wire:click="toggleExpand"
                            title="{{ $isExpanded ? 'Kecilkan jendela' : 'Perbesar jendela' }}"
                            aria-label="{{ $isExpanded ? 'Kecilkan jendela chat' : 'Perbesar jendela chat' }}"
                            class="hidden sm:inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 dark:text-slate-400 hover:text-[#10141A] dark:hover:text-white hover:bg-slate-200/70 dark:hover:bg-white/[0.08] transition-all duration-150 hover:scale-105 active:scale-90 cursor-pointer"
                        >
                            @if ($isExpanded)
                                <x-heroicon-o-arrows-pointing-in class="w-4 h-4" />
                            @else
                                <x-heroicon-o-arrows-pointing-out class="w-4 h-4" />
                            @endif
                        </button>

                        <button
                            type="button"
                            x-on:click="closeChatAnimated()"
                            title="Tutup chat"
                            aria-label="Tutup chat"
                            class="group inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 dark:text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition-colors cursor-pointer"
                        >
                            <x-heroicon-m-x-mark class="w-5 h-5 group-hover:rotate-90 transition-transform duration-200" />
                        </button>
                    </div>
                </div>

                @if (! $hasTables)
                    <div class="flex-1 flex items-center justify-center p-6 text-center">
                        <p class="text-sm text-slate-600 dark:text-slate-300">
                            Tabel chat internal belum tersedia. Silakan jalankan migrasi database terlebih dahulu.
                        </p>
                    </div>
                @elseif (! $hasE2eeTables)
                    <div class="flex-1 flex items-center justify-center p-6 text-center">
                        <p class="text-sm text-slate-600 dark:text-slate-300">
                            Tabel kunci enkripsi end-to-end belum tersedia. Silakan jalankan migrasi database terlebih dahulu.
                        </p>
                    </div>
                @else
                    {{-- E2EE Auto-Sync Gate: Checking / Unsupported / Transient Retry --}}
                    <div
                        x-show="e2ee.status !== 'unlocked'"
                        x-cloak
                        class="flex-1 flex items-center justify-center p-6 bg-slate-50/70 dark:bg-[#0F141C]"
                    >
                        {{-- Checking / Auto-syncing key --}}
                        <div x-show="e2ee.status === 'checking'" class="flex flex-col items-center gap-3 text-slate-500 dark:text-slate-400">
                            <svg class="animate-spin w-6 h-6 text-[#0054A6] dark:text-sky-400" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <span class="text-xs font-medium">Menyiapkan enkripsi otomatis...</span>
                        </div>

                        {{-- Unsupported (non-HTTPS) --}}
                        <div x-show="e2ee.status === 'unsupported'" class="max-w-md w-full rounded-2xl bg-white dark:bg-[#151B24] border border-amber-200 dark:border-amber-500/30 p-6 text-center space-y-3 shadow-sm">
                            <div class="w-12 h-12 mx-auto rounded-2xl bg-amber-100 dark:bg-amber-500/20 text-amber-600 dark:text-amber-300 flex items-center justify-center">
                                <x-heroicon-o-shield-exclamation class="w-6 h-6" />
                            </div>
                            <h3 class="text-base font-bold text-[#10141A] dark:text-white">Koneksi HTTPS Diperlukan</h3>
                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                Enkripsi end-to-end otomatis membutuhkan fitur Web Crypto browser yang hanya aktif di alamat HTTPS. Silakan akses portal melalui HTTPS.
                            </p>
                        </div>

                        {{-- Transient error retry --}}
                        <div x-show="e2ee.status === 'error'" class="max-w-md w-full rounded-2xl bg-white dark:bg-[#151B24] border border-rose-200 dark:border-rose-500/30 p-6 text-center space-y-3 shadow-sm">
                            <div class="w-12 h-12 mx-auto rounded-2xl bg-rose-100 dark:bg-rose-500/20 text-rose-600 dark:text-rose-300 flex items-center justify-center">
                                <x-heroicon-o-exclamation-triangle class="w-6 h-6" />
                            </div>
                            <h3 class="text-base font-bold text-[#10141A] dark:text-white">Gagal Menyiapkan Enkripsi</h3>
                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed" x-text="e2ee.error || 'Terjadi gangguan jaringan. Silakan coba lagi.'"></p>
                            <button
                                type="button"
                                x-on:click="syncE2eeState({{ $e2eeUserId }}, JSON.parse($el.closest('[data-my-key]')?.dataset.myKey || 'null'), $el.closest('[data-my-key-url]')?.dataset.myKeyUrl)"
                                class="inline-flex items-center justify-center px-4 py-2 rounded-xl text-xs font-bold bg-[#0054A6] hover:bg-[#004488] text-white transition-colors cursor-pointer"
                            >
                                Coba Lagi
                            </button>
                        </div>
                    </div>

                    {{-- Split Workspace: Sidebar Daftar Chat & Ruang Percakapan --}}
                    <div x-show="e2ee.status === 'unlocked'" x-cloak class="flex-1 flex min-h-0 overflow-hidden">
                        {{-- Panel Kiri: Daftar Percakapan + Pengguna Aktif --}}
                        <aside class="{{ $activeConversation ? 'hidden sm:flex' : 'flex' }} w-full sm:w-72 md:w-80 shrink-0 flex-col border-r border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24]">
                            <div class="p-3 border-b border-black/[0.05] dark:border-white/[0.06]">
                                <div class="relative">
                                    <x-heroicon-o-magnifying-glass class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                    <input
                                        type="text"
                                        wire:model.live.debounce.300ms="search"
                                        placeholder="Cari nama, NPK, atau role..."
                                        class="w-full pl-9 pr-8 py-2 text-xs rounded-xl bg-slate-100/90 dark:bg-white/[0.06] border border-transparent focus:border-[#0054A6] dark:focus:border-sky-400 focus:bg-white dark:focus:bg-[#10151D] text-[#10141A] dark:text-white placeholder:text-slate-400 focus:outline-none transition-colors"
                                    />
                                    <svg wire:loading wire:target="search" class="animate-spin w-3.5 h-3.5 text-[#0054A6] dark:text-sky-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                    </svg>
                                </div>
                            </div>

                            <div class="flex-1 overflow-y-auto divide-y divide-black/[0.04] dark:divide-white/[0.05]">
                                {{-- Percakapan Terbaru --}}
                                @if ($conversations->isNotEmpty())
                                    <div class="py-1.5">
                                        <div class="px-3.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                            Percakapan Terbaru
                                        </div>

                                        @foreach ($conversations as $conv)
                                            @php
                                                $participant = $conv->otherParticipant((int) $currentUser->id);
                                                if (! $participant) {
                                                    continue;
                                                }
                                                $isSelected = $activeConversation && $activeConversation->id === $conv->id;
                                                $convUnread = (int) ($conv->unread_count ?? 0);
                                                $isOnline = $participant->isOnline();
                                                $lastMsg = $conv->lastMessage;
                                                $previewText = 'Belum ada pesan';
                                                $previewE2eePayload = null;
                                                if ($lastMsg) {
                                                    $senderPrefix = ((int) $lastMsg->sender_id === (int) $currentUser->id && ! $lastMsg->trashed()) ? 'Anda: ' : '';
                                                    if ($lastMsg->trashed()) {
                                                        $previewText = 'Pesan ini telah dihapus';
                                                    } elseif ($lastMsg->is_encrypted && filled($lastMsg->body)) {
                                                        $previewE2eePayload = $buildE2eePayload($lastMsg, $conv, $senderPrefix, 70);
                                                        $previewText = $senderPrefix.'Pesan terenkripsi end-to-end';
                                                    } elseif (filled($lastMsg->body)) {
                                                        $previewText = $senderPrefix.$lastMsg->body;
                                                    } elseif (filled($lastMsg->attachment_name)) {
                                                        $previewText = $senderPrefix.($lastMsg->hasExpiredAttachment()
                                                            ? 'Lampiran telah dihapus otomatis'
                                                            : 'Lampiran: '.$lastMsg->attachment_name);
                                                    }
                                                }
                                                $avatar = $participant->getFilamentAvatarUrl();
                                                $initials = strtoupper(substr(trim($participant->name), 0, 1));
                                                $participantBadgeStyle = $participant->resolvedDeveloperBadgeStyle();
                                                $participantFallbackRing = \App\Support\DeveloperBadgeRenderer::classicAvatarRingClasses($participantBadgeStyle);
                                            @endphp
                                            <button
                                                type="button"
                                                wire:key="conv-{{ $conv->id }}"
                                                wire:click="selectConversation({{ $conv->id }})"
                                                style="--pkt-i: {{ min($loop->index, 10) }}"
                                                class="group relative pkt-chat-list-item-in w-full px-3.5 py-2.5 flex items-center gap-3 text-left transition-all duration-150 active:scale-[0.99] cursor-pointer {{ $isSelected ? 'bg-[#0054A6]/10 dark:bg-[#0054A6]/20' : 'hover:bg-slate-50 dark:hover:bg-white/[0.04]' }}"
                                            >
                                                @if ($isSelected)
                                                    <span class="pkt-chat-active-bar-in absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#0054A6] dark:bg-sky-400"></span>
                                                @endif
                                                <div class="pkt-chat-avatar-slot relative shrink-0 w-11 h-11 inline-flex items-center justify-center">
                                                    {!! \App\Support\DeveloperBadgeRenderer::renderAvatar(
                                                        avatarUrl: $avatar,
                                                        alt: (string) $participant->name,
                                                        style: $participantBadgeStyle,
                                                        imgClasses: 'w-10 h-10 group-hover:scale-105 transition-transform duration-200',
                                                        size: 'sm',
                                                        fallbackRingClasses: $participantFallbackRing,
                                                        initials: $initials,
                                                        initialClasses: 'bg-[#0054A6]/12 dark:bg-sky-500/20 text-[#0054A6] dark:text-sky-300 font-bold text-sm',
                                                    ) !!}
                                                    @if ($isOnline)
                                                        <span class="pkt-chat-online-breathe absolute bottom-0.5 right-0.5 z-20 w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-white dark:ring-[#151B24]" title="Online"></span>
                                                    @endif
                                                </div>

                                                <div class="flex-1 min-w-0">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <span class="text-xs font-semibold text-[#10141A] dark:text-white truncate">
                                                            {{ $participant->name }}
                                                        </span>
                                                        @if ($conv->last_message_at)
                                                            <span class="text-[10px] text-slate-400 shrink-0 tabular-nums">
                                                                {{ $conv->last_message_at->timezone('Asia/Makassar')->isToday() ? $conv->last_message_at->timezone('Asia/Makassar')->format('H:i') : $conv->last_message_at->timezone('Asia/Makassar')->format('d/m') }}
                                                            </span>
                                                        @endif
                                                    </div>

                                                    <div class="flex items-center justify-between gap-2 mt-0.5">
                                                        @if ($previewE2eePayload)
                                                            <p class="text-[11px] truncate {{ $convUnread > 0 ? 'font-semibold text-[#10141A] dark:text-slate-100' : 'text-slate-500 dark:text-slate-400' }}">
                                                                <span
                                                                    wire:key="conv-prev-{{ $conv->id }}-{{ $lastMsg->id }}"
                                                                    wire:ignore
                                                                    data-e2ee-msg="{{ $previewE2eePayload }}"
                                                                    x-init="decryptEl($el)"
                                                                >Pesan terenkripsi end-to-end</span>
                                                            </p>
                                                        @else
                                                            <p class="text-[11px] truncate {{ $convUnread > 0 ? 'font-semibold text-[#10141A] dark:text-slate-100' : 'text-slate-500 dark:text-slate-400' }}">
                                                                {{ $previewText }}
                                                            </p>
                                                        @endif
                                                        @if ($convUnread > 0)
                                                            <span
                                                                wire:key="conv-unread-{{ $conv->id }}-{{ $convUnread }}"
                                                                class="pkt-chat-badge-pop min-w-[1.125rem] h-[1.125rem] px-1 rounded-full bg-[#F47920] text-white text-[10px] font-bold flex items-center justify-center shrink-0 tabular-nums"
                                                            >
                                                                {{ $convUnread > 99 ? '99+' : $convUnread }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- Daftar Pengguna Aktif untuk Mulai Chat Baru --}}
                                <div class="py-1.5">
                                    <div class="px-3.5 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                        Mulai Chat Baru
                                    </div>

                                    @forelse ($availableUsers as $member)
                                        @php
                                            $memberAvatar = $member->getFilamentAvatarUrl();
                                            $memberInitial = strtoupper(substr(trim($member->name), 0, 1));
                                            $memberRole = $member->roles->first()?->name;
                                            $memberOnline = $member->isOnline();
                                            $memberBadgeStyle = $member->resolvedDeveloperBadgeStyle();
                                            $memberFallbackRing = \App\Support\DeveloperBadgeRenderer::classicAvatarRingClasses($memberBadgeStyle);
                                        @endphp
                                        <button
                                            type="button"
                                            wire:key="user-{{ $member->id }}"
                                            wire:click="startChatWith({{ $member->id }})"
                                            style="--pkt-i: {{ min($loop->index, 10) }}"
                                            class="group pkt-chat-list-item-in w-full px-3.5 py-2 flex items-center gap-3 text-left hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-all duration-150 active:scale-[0.99] cursor-pointer"
                                        >
                                            <div class="pkt-chat-avatar-slot relative shrink-0 w-10 h-10 inline-flex items-center justify-center">
                                                {!! \App\Support\DeveloperBadgeRenderer::renderAvatar(
                                                    avatarUrl: $memberAvatar,
                                                    alt: (string) $member->name,
                                                    style: $memberBadgeStyle,
                                                    imgClasses: 'w-9 h-9 group-hover:scale-105 transition-transform duration-200',
                                                    size: 'sm',
                                                    fallbackRingClasses: $memberFallbackRing,
                                                    initials: $memberInitial,
                                                    initialClasses: 'bg-slate-200/80 dark:bg-white/[0.1] text-slate-600 dark:text-slate-300 font-bold text-xs',
                                                ) !!}
                                                @if ($memberOnline)
                                                    <span class="pkt-chat-online-breathe absolute bottom-0.5 right-0.5 z-20 w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-white dark:ring-[#151B24]" title="Online"></span>
                                                @endif
                                            </div>

                                            <div class="flex-1 min-w-0">
                                                <div class="text-xs font-semibold text-[#10141A] dark:text-white truncate">
                                                    {{ $member->name }}
                                                </div>
                                                <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                                    {{ $memberRole ?? 'Pengguna' }}{{ $member->npk ? ' • '.$member->npk : '' }}
                                                </div>
                                            </div>
                                        </button>
                                    @empty
                                        <div class="px-4 py-6 text-center text-xs text-slate-500 dark:text-slate-400">
                                            {{ $search !== '' ? 'Pengguna tidak ditemukan.' : 'Semua pengguna aktif sudah ada di daftar percakapan.' }}
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </aside>

                        {{-- Panel Kanan: Ruang Percakapan Aktif --}}
                        <section class="{{ $activeConversation ? 'flex' : 'hidden sm:flex' }} flex-1 flex-col min-w-0 min-h-0 bg-slate-50/50 dark:bg-[#0F141C]">
                            @if ($activeConversation && $otherUser)
                                @php
                                    $otherAvatar = $otherUser->getFilamentAvatarUrl();
                                    $otherInitial = strtoupper(substr(trim($otherUser->name), 0, 1));
                                    $otherRole = $otherUser->roles->first()?->name;
                                    $otherOnline = $otherUser->isOnline();
                                    $otherBadgeStyle = $otherUser->resolvedDeveloperBadgeStyle();
                                    $otherFallbackRing = \App\Support\DeveloperBadgeRenderer::classicAvatarRingClasses($otherBadgeStyle);
                                    $roomE2eeReady = $myChatKey !== null && $otherChatKey !== null;
                                    $roomE2eeJson = $roomE2eeReady ? json_encode([
                                        'cid' => (int) $activeConversation->id,
                                        'u1' => (int) $activeConversation->user_one_id,
                                        'u2' => (int) $activeConversation->user_two_id,
                                        'myId' => $e2eeUserId,
                                        'myKeyVer' => (int) $myChatKey['key_version'],
                                        'otherKeyVer' => (int) $otherChatKey['key_version'],
                                        'otherPubJwk' => (string) $otherChatKey['public_key_jwk'],
                                    ]) : null;
                                @endphp

                                <div
                                    wire:key="chat-room-{{ $activeConversation->id }}"
                                    x-ref="chatRoom"
                                    @if ($roomE2eeJson)
                                        data-e2ee-room="{{ $roomE2eeJson }}"
                                    @endif
                                    class="pkt-chat-room-enter relative flex-1 flex flex-col min-w-0 min-h-0"
                                    x-on:dragenter.prevent="dragDepth++"
                                    x-on:dragover.prevent
                                    x-on:dragleave.prevent="dragDepth = Math.max(0, dragDepth - 1)"
                                    x-on:drop.prevent="handleFileDrop($event)"
                                >
                                    {{-- Drag & Drop Upload Overlay --}}
                                    <div
                                        x-show="dragDepth > 0"
                                        x-cloak
                                        class="pkt-chat-dropzone-in pointer-events-none absolute inset-3 z-30 rounded-2xl border-2 border-dashed border-[#0054A6] dark:border-sky-400 bg-sky-50/90 dark:bg-[#0F1B2D]/90 backdrop-blur-xs flex flex-col items-center justify-center gap-3 text-center p-6"
                                    >
                                        <span class="w-14 h-14 rounded-2xl bg-[#0054A6]/12 dark:bg-sky-500/20 text-[#0054A6] dark:text-sky-300 flex items-center justify-center">
                                            <x-heroicon-o-arrow-up-tray class="pkt-chat-upload-arrow-bob w-7 h-7" />
                                        </span>
                                        <div>
                                            <p class="text-sm font-bold text-[#0054A6] dark:text-sky-200">Lepaskan file di sini untuk melampirkan</p>
                                            <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5">JPG, PNG, WEBP, PDF, Excel, Word, atau CSV (maks. 10 MB)</p>
                                        </div>
                                    </div>

                                {{-- Header Lawan Bicara --}}
                                <div class="shrink-0 px-3.5 py-2.5 bg-white dark:bg-[#151B24] border-b border-black/[0.06] dark:border-white/[0.08] flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <button
                                            type="button"
                                            wire:click="backToList"
                                            aria-label="Kembali ke daftar chat"
                                            class="sm:hidden inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-white/[0.08] cursor-pointer"
                                        >
                                            <x-heroicon-m-arrow-left class="w-4 h-4" />
                                        </button>

                                        <div class="pkt-chat-avatar-slot pkt-chat-avatar-slot--header relative shrink-0 w-10 h-10 inline-flex items-center justify-center">
                                            {!! \App\Support\DeveloperBadgeRenderer::renderAvatar(
                                                avatarUrl: $otherAvatar,
                                                alt: (string) $otherUser->name,
                                                style: $otherBadgeStyle,
                                                imgClasses: 'w-9 h-9',
                                                size: 'sm',
                                                fallbackRingClasses: $otherFallbackRing,
                                                initials: $otherInitial,
                                                initialClasses: 'bg-[#0054A6]/12 dark:bg-sky-500/20 text-[#0054A6] dark:text-sky-300 font-bold text-xs',
                                            ) !!}
                                            @if ($otherOnline)
                                                <span class="absolute bottom-0.5 right-0.5 z-20 flex h-2.5 w-2.5">
                                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500 ring-2 ring-white dark:ring-[#151B24]"></span>
                                                </span>
                                            @endif
                                        </div>

                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <div class="text-xs sm:text-sm font-bold text-[#10141A] dark:text-white truncate">
                                                    {{ $otherUser->name }}
                                                </div>
                                                @if ($otherRole)
                                                    <span class="pkt-chat-header-role hidden sm:inline-flex items-center shrink-0">
                                                        {!! \App\Support\DeveloperBadgeRenderer::renderPrimaryUserRole($otherUser, 'sm') !!}
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                                @if ($isOtherTyping)
                                                    <span
                                                        wire:key="status-{{ $activeConversation->id }}-typing"
                                                        class="pkt-chat-status-swap inline-flex items-center gap-1 text-[#0054A6] dark:text-sky-400 font-semibold"
                                                    >
                                                        Sedang mengetik
                                                        <span class="pkt-typing-dots-inline" aria-hidden="true"><span></span><span></span><span></span></span>
                                                    </span>
                                                @else
                                                    <span
                                                        wire:key="status-{{ $activeConversation->id }}-{{ $otherOnline ? 'online' : 'offline' }}"
                                                        class="pkt-chat-status-swap inline-flex items-center gap-1.5 truncate"
                                                    >
                                                        <span class="{{ $otherOnline ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : '' }}">
                                                            {{ $otherOnline ? 'Online' : 'Offline' }}
                                                        </span>
                                                        @if ($otherRole)
                                                            <span class="inline-flex sm:hidden items-center gap-1.5 min-w-0">
                                                                <span>•</span>
                                                                <span class="truncate">{{ $otherRole }}</span>
                                                            </span>
                                                        @endif
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if ($roomE2eeReady)
                                            <span
                                                title="Pesan terenkripsi end-to-end • Kode verifikasi: {{ $otherChatKey['fingerprint'] }}"
                                                class="hidden md:inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[10px] font-bold bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-500/25"
                                            >
                                                <x-heroicon-s-lock-closed class="w-3 h-3" />
                                                <span>Terenkripsi E2E</span>
                                            </span>
                                        @endif

                                        @if ($otherUserProfileUrl)
                                            <a
                                                href="{{ $otherUserProfileUrl }}"
                                                wire:navigate
                                                x-on:click="$wire.closeChat()"
                                                class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold text-slate-600 dark:text-slate-300 hover:text-[#0054A6] dark:hover:text-white bg-slate-100 dark:bg-white/[0.06] hover:bg-slate-200/80 dark:hover:bg-white/[0.1] transition-colors"
                                            >
                                                <x-heroicon-o-user class="w-3.5 h-3.5" />
                                                <span>Profil</span>
                                            </a>
                                        @endif

                                        <button
                                            type="button"
                                            data-conv-id="{{ $activeConversation->id }}"
                                            data-conv-name="{{ $otherUser->name }}"
                                            x-on:click="openDeleteConversationConfirm(Number($el.dataset.convId), $el.dataset.convName)"
                                            title="Hapus seluruh percakapan (dua sisi)"
                                            aria-label="Hapus seluruh percakapan"
                                            class="shrink-0 inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 dark:text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 bg-slate-100 dark:bg-white/[0.06] hover:bg-rose-50 dark:hover:bg-rose-500/15 transition-colors cursor-pointer"
                                        >
                                            <x-heroicon-o-trash class="w-4 h-4" />
                                        </button>
                                    </div>
                                </div>

                                {{-- Area Pesan --}}
                                <div class="relative flex-1 flex flex-col min-h-0">
                                <div
                                    x-ref="messagesContainer"
                                    x-on:scroll.passive="checkScrollPosition()"
                                    class="flex-1 overflow-y-auto px-3.5 py-4 space-y-2.5 min-h-0"
                                >
                                    @if ($hasOlderMessages)
                                        <div class="flex justify-center pb-2">
                                            <button
                                                type="button"
                                                wire:click="loadOlderMessages"
                                                class="px-3 py-1 rounded-full text-[11px] font-semibold bg-white dark:bg-[#151B24] border border-black/[0.08] dark:border-white/[0.1] text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/[0.08] transition-colors cursor-pointer"
                                            >
                                                Muat pesan sebelumnya
                                            </button>
                                        </div>
                                    @endif

                                    @php
                                        $lastDateKey = null;
                                    @endphp

                                    @forelse ($messages as $message)
                                        @php
                                            $localCreatedAt = $message->created_at?->timezone('Asia/Makassar');
                                            $dateKey = $localCreatedAt?->toDateString();
                                            $isMine = (int) $message->sender_id === (int) $currentUser->id;
                                            $isReadByOther = $isMine && $message->id <= $otherLastReadMessageId;
                                            $hasActiveAttachment = $message->hasActiveAttachment();
                                            $hasExpiredAttachment = $message->hasExpiredAttachment();
                                            $replyTarget = $message->replyTo;
                                            $dateLabel = '';
                                            if ($localCreatedAt) {
                                                if ($localCreatedAt->isToday()) {
                                                    $dateLabel = 'Hari ini';
                                                } elseif ($localCreatedAt->isYesterday()) {
                                                    $dateLabel = 'Kemarin';
                                                } else {
                                                    $dateLabel = $localCreatedAt->translatedFormat('d M Y');
                                                }
                                            }
                                        @endphp

                                        @if ($dateKey && $dateKey !== $lastDateKey)
                                            @php $lastDateKey = $dateKey; @endphp
                                            <div class="flex justify-center my-2">
                                                <span class="pkt-chat-date-pill-in px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-200/75 dark:bg-white/[0.08] backdrop-blur-xs text-slate-600 dark:text-slate-300">
                                                    {{ $dateLabel }}
                                                </span>
                                            </div>
                                        @endif

                                        <div
                                            wire:key="chat-msg-{{ $message->id }}"
                                            data-msg-id="{{ $message->id }}"
                                            class="group flex items-end gap-1.5 {{ $isMine ? 'justify-end pkt-chat-msg-mine' : 'justify-start pkt-chat-msg-other' }}"
                                        >
                                            @if ($isMine && ! $message->trashed())
                                                <div class="opacity-0 translate-x-1.5 scale-90 group-hover:opacity-100 group-hover:translate-x-0 group-hover:scale-100 focus-within:opacity-100 focus-within:translate-x-0 focus-within:scale-100 transition-all duration-150 flex items-center gap-0.5 mb-1">
                                                    <button
                                                        type="button"
                                                        wire:click="setReplyTo({{ $message->id }})"
                                                        title="Balas pesan"
                                                        class="p-1 rounded-md text-slate-400 hover:text-[#0054A6] dark:hover:text-sky-300 hover:bg-slate-200/70 dark:hover:bg-white/[0.08] cursor-pointer"
                                                    >
                                                        <x-heroicon-o-arrow-uturn-left class="w-3.5 h-3.5" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        x-on:click="openDeleteConfirm({{ $message->id }}, {{ filled($message->attachment_name) ? 'true' : 'false' }}, $el)"
                                                        title="Hapus pesan"
                                                        aria-label="Hapus pesan"
                                                        class="p-1 rounded-md text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 cursor-pointer"
                                                    >
                                                        <x-heroicon-o-trash class="w-3.5 h-3.5" />
                                                    </button>
                                                </div>
                                            @endif

                                            <div class="max-w-[82%] sm:max-w-[74%] rounded-2xl px-3.5 py-2 shadow-2xs {{ $isMine ? 'bg-[#0054A6] text-white rounded-br-md' : 'bg-white dark:bg-[#1B222D] text-[#10141A] dark:text-slate-100 border border-black/[0.05] dark:border-white/[0.06] rounded-bl-md' }}">
                                                @if ($message->trashed())
                                                    <p class="text-xs italic {{ $isMine ? 'text-white/75' : 'text-slate-400 dark:text-slate-500' }}">
                                                        Pesan ini telah dihapus
                                                    </p>
                                                @else
                                                    {{-- Quote Reply --}}
                                                    @if ($replyTarget)
                                                        <div
                                                            @if (! $replyTarget->trashed())
                                                                x-on:click="jumpToMessage({{ $replyTarget->id }})"
                                                                role="button"
                                                                tabindex="0"
                                                                x-on:keydown.enter="jumpToMessage({{ $replyTarget->id }})"
                                                                title="Loncat ke pesan yang dibalas"
                                                            @endif
                                                            class="mb-1.5 px-2.5 py-1.5 rounded-lg border-l-2 text-[11px] transition-colors {{ ! $replyTarget->trashed() ? 'cursor-pointer' : '' }} {{ $isMine ? 'bg-white/15 border-white/70 text-white/90 hover:bg-white/25' : 'bg-slate-100 dark:bg-white/[0.06] border-[#0054A6] text-slate-600 dark:text-slate-300 hover:bg-slate-200/80 dark:hover:bg-white/[0.1]' }}"
                                                        >
                                                            <div class="font-bold truncate">
                                                                {{ (int) $replyTarget->sender_id === (int) $currentUser->id ? 'Anda' : ($replyTarget->sender?->name ?? 'Pengguna') }}
                                                            </div>
                                                            <div class="truncate">
                                                                @if ($replyTarget->trashed())
                                                                    Pesan ini telah dihapus
                                                                @elseif ($replyTarget->is_encrypted && filled($replyTarget->body))
                                                                    @php
                                                                        $replyE2eePayload = $buildE2eePayload($replyTarget, $activeConversation, '', 90);
                                                                    @endphp
                                                                    @if ($replyE2eePayload)
                                                                        <span
                                                                            wire:key="reply-e2ee-{{ $message->id }}-{{ $replyTarget->id }}"
                                                                            wire:ignore
                                                                            data-e2ee-msg="{{ $replyE2eePayload }}"
                                                                            x-init="decryptEl($el)"
                                                                        >Pesan terenkripsi end-to-end</span>
                                                                    @else
                                                                        Pesan terenkripsi end-to-end
                                                                    @endif
                                                                @elseif (filled($replyTarget->body))
                                                                    {{ \Illuminate\Support\Str::limit($replyTarget->body, 90) }}
                                                                @elseif (filled($replyTarget->attachment_name))
                                                                    Lampiran: {{ $replyTarget->attachment_name }}
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endif

                                                    {{-- Lampiran Aktif --}}
                                                    @if ($hasActiveAttachment)
                                                        @php
                                                            $attachmentUrl = route('internal-chat.attachments.show', ['message' => $message->id]);
                                                            $downloadUrl = route('internal-chat.attachments.show', ['message' => $message->id, 'download' => 1]);
                                                            $previewUrl = route('internal-chat.attachments.preview', ['message' => $message->id]);
                                                            $previewKind = $message->attachmentPreviewKind();
                                                            $attachmentExt = $message->attachmentExtension();
                                                            $attachmentSize = $message->formattedAttachmentSize();
                                                            $expiresAtLocal = $message->attachment_expires_at?->timezone('Asia/Makassar');
                                                            $remainingMinutes = $expiresAtLocal ? max(1, (int) ceil(now()->diffInSeconds($message->attachment_expires_at, false) / 60)) : null;
                                                            $previewPayload = json_encode([
                                                                'type' => $previewKind,
                                                                'name' => (string) $message->attachment_name,
                                                                'size' => $attachmentSize,
                                                                'ext' => $attachmentExt,
                                                                'url' => $attachmentUrl,
                                                                'downloadUrl' => $downloadUrl,
                                                                'previewUrl' => $previewUrl,
                                                            ]);
                                                        @endphp
                                                        <div class="mb-1.5 space-y-1">
                                                            @if ($previewKind === 'image')
                                                                <button
                                                                    type="button"
                                                                    data-preview="{{ $previewPayload }}"
                                                                    x-on:click="openPreview(JSON.parse($el.dataset.preview))"
                                                                    title="Lihat foto {{ $message->attachment_name }}"
                                                                    class="group/img relative block overflow-hidden rounded-xl border cursor-pointer text-left focus:outline-none focus:ring-2 focus:ring-[#F47920] {{ $isMine ? 'border-white/20' : 'border-black/[0.08] dark:border-white/[0.1]' }}"
                                                                >
                                                                    <img src="{{ $attachmentUrl }}" alt="{{ $message->attachment_name }}" class="max-h-56 w-auto object-cover transition-transform duration-200 group-hover/img:scale-[1.02]" loading="lazy" />
                                                                    <span class="pointer-events-none absolute inset-0 bg-slate-950/0 group-hover/img:bg-slate-950/25 transition-colors flex items-center justify-center">
                                                                        <span class="opacity-0 group-hover/img:opacity-100 transition-opacity inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-900/75 text-white text-[11px] font-medium backdrop-blur-xs">
                                                                            <x-heroicon-o-eye class="w-3.5 h-3.5" />
                                                                            <span>Lihat</span>
                                                                        </span>
                                                                    </span>
                                                                </button>
                                                            @elseif (in_array($previewKind, ['pdf', 'spreadsheet', 'docx'], true))
                                                                @php
                                                                    $isPdfCard = $previewKind === 'pdf';
                                                                    $isDocxCard = $previewKind === 'docx';
                                                                    $cardSubtitle = match ($previewKind) {
                                                                        'pdf' => 'Klik untuk lihat PDF',
                                                                        'docx' => 'Klik untuk lihat dokumen',
                                                                        default => 'Klik untuk pratinjau tabel',
                                                                    };
                                                                    $badgeClass = match ($previewKind) {
                                                                        'pdf' => $isMine ? 'bg-rose-500/30 text-white' : 'bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-400',
                                                                        'docx' => $isMine ? 'bg-blue-400/30 text-white' : 'bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400',
                                                                        default => $isMine ? 'bg-emerald-500/30 text-white' : 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                                                                    };
                                                                @endphp
                                                                <div class="flex items-stretch gap-1 rounded-xl border transition-colors overflow-hidden {{ $isMine ? 'bg-white/15 border-white/20 text-white' : 'bg-slate-50 dark:bg-white/[0.05] border-black/[0.07] dark:border-white/[0.08] text-[#10141A] dark:text-slate-100' }}">
                                                                    <button
                                                                        type="button"
                                                                        data-preview="{{ $previewPayload }}"
                                                                        x-on:click="openPreview(JSON.parse($el.dataset.preview))"
                                                                        class="flex-1 min-w-0 flex items-center gap-2.5 px-3 py-2 text-left cursor-pointer transition-colors {{ $isMine ? 'hover:bg-white/10' : 'hover:bg-slate-100 dark:hover:bg-white/[0.08]' }}"
                                                                    >
                                                                        <span class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 {{ $badgeClass }}">
                                                                            @if ($isPdfCard || $isDocxCard)
                                                                                <x-heroicon-o-document-text class="w-5 h-5" />
                                                                            @else
                                                                                <x-heroicon-o-table-cells class="w-5 h-5" />
                                                                            @endif
                                                                        </span>
                                                                        <div class="min-w-0 flex-1">
                                                                            <div class="text-xs font-semibold truncate">{{ $message->attachment_name }}</div>
                                                                            <div class="text-[10px] {{ $isMine ? 'text-white/75' : 'text-slate-500 dark:text-slate-400' }}">
                                                                                {{ $attachmentSize }} • {{ $cardSubtitle }}
                                                                            </div>
                                                                        </div>
                                                                    </button>
                                                                    <a
                                                                        href="{{ $downloadUrl }}"
                                                                        x-on:click.stop
                                                                        title="Unduh {{ $message->attachment_name }}"
                                                                        aria-label="Unduh {{ $message->attachment_name }}"
                                                                        class="shrink-0 px-2.5 flex items-center justify-center border-l transition-colors {{ $isMine ? 'border-white/15 hover:bg-white/15 text-white/90' : 'border-black/[0.07] dark:border-white/[0.08] hover:bg-slate-100 dark:hover:bg-white/[0.1] text-slate-500 dark:text-slate-300' }}"
                                                                    >
                                                                        <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                                                                    </a>
                                                                </div>
                                                            @else
                                                                <a
                                                                    href="{{ $downloadUrl }}"
                                                                    class="flex items-center gap-2.5 px-3 py-2 rounded-xl border transition-colors {{ $isMine ? 'bg-white/15 border-white/20 hover:bg-white/20 text-white' : 'bg-slate-50 dark:bg-white/[0.05] border-black/[0.07] dark:border-white/[0.08] hover:bg-slate-100 dark:hover:bg-white/[0.1] text-[#10141A] dark:text-slate-100' }}"
                                                                >
                                                                    <x-heroicon-o-document-arrow-down class="w-5 h-5 shrink-0" />
                                                                    <div class="min-w-0 flex-1">
                                                                        <div class="text-xs font-semibold truncate">{{ $message->attachment_name }}</div>
                                                                        <div class="text-[10px] {{ $isMine ? 'text-white/75' : 'text-slate-500 dark:text-slate-400' }}">{{ $attachmentSize }} • Klik untuk unduh</div>
                                                                    </div>
                                                                </a>
                                                            @endif

                                                            @if ($expiresAtLocal && $remainingMinutes !== null)
                                                                <div class="text-[10px] {{ $isMine ? 'text-white/75' : 'text-slate-500 dark:text-slate-400' }}">
                                                                    Tersedia s/d {{ $expiresAtLocal->format('H:i') }} ({{ $remainingMinutes }} menit lagi, terhapus otomatis)
                                                                </div>
                                                            @endif
                                                        </div>
                                                    @elseif ($hasExpiredAttachment)
                                                        <div class="mb-1.5 px-2.5 py-1.5 rounded-lg text-[11px] flex items-center gap-1.5 {{ $isMine ? 'bg-white/10 text-white/80' : 'bg-slate-100 dark:bg-white/[0.06] text-slate-500 dark:text-slate-400' }}">
                                                            <x-heroicon-o-clock class="w-3.5 h-3.5 shrink-0" />
                                                            <span>Lampiran {{ $message->attachment_name }} telah dihapus otomatis setelah 30 menit</span>
                                                        </div>
                                                    @endif

                                                    {{-- Isi Teks --}}
                                                    @if (filled($message->body))
                                                        @if ($message->is_encrypted)
                                                            @php
                                                                $msgE2eePayload = $buildE2eePayload($message, $activeConversation, '', 0);
                                                            @endphp
                                                            @if ($msgE2eePayload)
                                                                <p
                                                                    wire:key="msg-e2ee-{{ $message->id }}"
                                                                    wire:ignore
                                                                    data-e2ee-msg="{{ $msgE2eePayload }}"
                                                                    x-init="decryptEl($el)"
                                                                    class="text-[13px] leading-relaxed whitespace-pre-wrap break-words"
                                                                >Pesan terenkripsi end-to-end</p>
                                                            @else
                                                                <p class="text-[12px] italic opacity-80">Pesan terenkripsi (kunci tidak tersedia)</p>
                                                            @endif
                                                        @else
                                                            <p data-msg-body class="text-[13px] leading-relaxed whitespace-pre-wrap break-words">{{ $message->body }}</p>
                                                        @endif
                                                    @endif
                                                @endif

                                                {{-- Waktu & Status Baca --}}
                                                <div class="mt-1 flex items-center justify-end gap-1 text-[10px] {{ $isMine ? 'text-white/75' : 'text-slate-400' }} tabular-nums">
                                                    <span>{{ $localCreatedAt?->format('H:i') }}</span>
                                                    @if ($isMine && ! $message->trashed())
                                                        @if ($isReadByOther)
                                                            <span
                                                                wire:key="receipt-{{ $message->id }}-read"
                                                                title="Dibaca"
                                                                class="pkt-chat-check-read inline-block text-sky-200 font-bold tracking-tighter"
                                                            >✓✓</span>
                                                        @else
                                                            <span
                                                                wire:key="receipt-{{ $message->id }}-sent"
                                                                title="Terkirim"
                                                                class="pkt-chat-check-sent inline-block font-bold"
                                                            >✓</span>
                                                        @endif
                                                    @endif
                                                </div>
                                            </div>

                                            @if (! $isMine && ! $message->trashed())
                                                <div class="opacity-0 -translate-x-1.5 scale-90 group-hover:opacity-100 group-hover:translate-x-0 group-hover:scale-100 focus-within:opacity-100 focus-within:translate-x-0 focus-within:scale-100 transition-all duration-150 flex items-center mb-1">
                                                    <button
                                                        type="button"
                                                        wire:click="setReplyTo({{ $message->id }})"
                                                        title="Balas pesan"
                                                        class="p-1 rounded-md text-slate-400 hover:text-[#0054A6] dark:hover:text-sky-300 hover:bg-slate-200/70 dark:hover:bg-white/[0.08] cursor-pointer"
                                                    >
                                                        <x-heroicon-o-arrow-uturn-left class="w-3.5 h-3.5" />
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    @empty
                                        <div class="h-full flex flex-col items-center justify-center text-center py-10 px-4">
                                            <div class="pkt-chat-float-gentle w-12 h-12 rounded-2xl bg-[#0054A6]/10 dark:bg-sky-500/15 text-[#0054A6] dark:text-sky-300 flex items-center justify-center mb-3">
                                                <x-heroicon-o-chat-bubble-oval-left-ellipsis class="w-6 h-6" />
                                            </div>
                                            <p class="text-sm font-semibold text-[#10141A] dark:text-white">
                                                Mulai percakapan dengan {{ $otherUser->name }}
                                            </p>
                                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-xs">
                                                Kirim pesan teks atau lampiran dokumen untuk koordinasi kerja.
                                            </p>
                                        </div>
                                    @endforelse

                                    {{-- Indikator Lawan Bicara Sedang Mengetik --}}
                                    @if ($isOtherTyping)
                                        <div wire:key="typing-indicator-{{ $activeConversation->id }}" class="flex items-end gap-1.5 justify-start pkt-chat-msg-other">
                                            <div class="px-3.5 py-2.5 rounded-2xl rounded-bl-md bg-white dark:bg-[#1B222D] border border-black/[0.05] dark:border-white/[0.06] shadow-2xs inline-flex items-center gap-2">
                                                <span class="pkt-typing-wave" aria-label="{{ $otherUser->name }} sedang mengetik">
                                                    <span></span><span></span><span></span>
                                                </span>
                                                <span class="text-[11px] text-slate-400 dark:text-slate-400 font-medium">mengetik...</span>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Optimistic Pending Message Bubble --}}
                                    <div
                                        x-show="pendingMessage !== null"
                                        x-cloak
                                        class="flex items-end gap-1.5 justify-end pkt-chat-msg-mine"
                                    >
                                        <div class="pkt-chat-pending-pulse max-w-[82%] sm:max-w-[74%] rounded-2xl rounded-br-md px-3.5 py-2 bg-[#0054A6]/90 text-white shadow-2xs">
                                            <div
                                                x-show="pendingMessage && pendingMessage.fileName"
                                                class="mb-1 flex items-center gap-1.5 text-[11px] text-white/90 font-medium"
                                            >
                                                <x-heroicon-o-paper-clip class="w-3.5 h-3.5 shrink-0" />
                                                <span class="truncate" x-text="pendingMessage ? pendingMessage.fileName : ''"></span>
                                            </div>
                                            <p
                                                x-show="pendingMessage && pendingMessage.body"
                                                class="text-[13px] leading-relaxed whitespace-pre-wrap break-words"
                                                x-text="pendingMessage ? pendingMessage.body : ''"
                                            ></p>
                                            <div class="mt-1 flex items-center justify-end gap-1 text-[10px] text-white/75 tabular-nums">
                                                <span x-text="pendingMessage ? pendingMessage.time : ''"></span>
                                                <svg class="animate-spin w-3 h-3 text-white/85" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                                </svg>
                                                <span>Mengirim...</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Floating Scroll-to-Bottom Button --}}
                                <button
                                    type="button"
                                    x-show="showScrollFab"
                                    x-cloak
                                    x-transition:enter="transition ease-out duration-200"
                                    x-transition:enter-start="opacity-0 translate-y-2 scale-75"
                                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave="transition ease-in duration-150"
                                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave-end="opacity-0 translate-y-2 scale-75"
                                    x-on:click="scrollToBottom(true)"
                                    title="Gulir ke pesan terbaru"
                                    aria-label="Gulir ke pesan terbaru"
                                    class="absolute bottom-3 right-4 z-20 inline-flex items-center justify-center w-9 h-9 rounded-full bg-white dark:bg-[#1B222D] text-[#0054A6] dark:text-sky-300 border border-black/10 dark:border-white/15 shadow-lg hover:bg-slate-50 dark:hover:bg-[#232B38] hover:scale-110 active:scale-95 transition-all cursor-pointer"
                                >
                                    <x-heroicon-m-chevron-down class="w-5 h-5" />
                                </button>
                                </div>

                                {{-- Composer Input --}}
                                <div
                                    class="shrink-0 bg-white dark:bg-[#151B24] border-t border-black/[0.06] dark:border-white/[0.08] p-3 space-y-2"
                                    x-on:livewire-upload-start="upload.active = true; upload.progress = 10"
                                    x-on:livewire-upload-progress="upload.progress = Math.max(10, Math.min(100, Number($event.detail.progress || 0)))"
                                    x-on:livewire-upload-finish="upload.progress = 100; setTimeout(() => { upload.active = false; upload.progress = 0; }, 220)"
                                    x-on:livewire-upload-cancel="upload.active = false; upload.progress = 0; upload.fileName = ''"
                                    x-on:livewire-upload-error="upload.active = false; upload.progress = 0; upload.fileName = ''"
                                >
                                    <div
                                        x-show="e2ee.error !== ''"
                                        x-cloak
                                        class="pkt-chat-error-shake px-3 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-500/15 border border-rose-200 dark:border-rose-500/30 text-xs text-rose-700 dark:text-rose-300"
                                        x-text="e2ee.error"
                                    ></div>

                                    @if ($feedbackError !== '')
                                        <div class="pkt-chat-error-shake px-3 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-500/15 border border-rose-200 dark:border-rose-500/30 text-xs text-rose-700 dark:text-rose-300">
                                            {{ $feedbackError }}
                                        </div>
                                    @endif

                                    @error('messageBody')
                                        <div class="pkt-chat-error-shake px-3 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-500/15 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</div>
                                    @enderror

                                    @error('attachment')
                                        <div class="pkt-chat-error-shake px-3 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-500/15 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</div>
                                    @enderror

                                    @if ($replyToMessage)
                                        <div class="pkt-chat-composer-pill-in px-3 py-2 rounded-xl bg-slate-100 dark:bg-white/[0.06] border-l-2 border-[#0054A6] flex items-center justify-between gap-2 text-xs">
                                            <div class="min-w-0">
                                                <div class="font-bold text-[#0054A6] dark:text-sky-300 truncate">
                                                    Membalas {{ (int) $replyToMessage->sender_id === (int) $currentUser->id ? 'Anda sendiri' : ($replyToMessage->sender?->name ?? 'Pengguna') }}
                                                </div>
                                                <div class="text-slate-600 dark:text-slate-300 truncate">
                                                    @if ($replyToMessage->is_encrypted && filled($replyToMessage->body))
                                                        @php
                                                            $composerReplyE2ee = $buildE2eePayload($replyToMessage, $activeConversation, '', 100);
                                                        @endphp
                                                        @if ($composerReplyE2ee)
                                                            <span
                                                                wire:key="composer-reply-e2ee-{{ $replyToMessage->id }}"
                                                                wire:ignore
                                                                data-e2ee-msg="{{ $composerReplyE2ee }}"
                                                                x-init="decryptEl($el)"
                                                            >Pesan terenkripsi end-to-end</span>
                                                        @else
                                                            Pesan terenkripsi end-to-end
                                                        @endif
                                                    @elseif (filled($replyToMessage->body))
                                                        {{ \Illuminate\Support\Str::limit($replyToMessage->body, 100) }}
                                                    @else
                                                        Lampiran: {{ $replyToMessage->attachment_name }}
                                                    @endif
                                                </div>
                                            </div>
                                            <button type="button" wire:click="cancelReply" class="p-1 rounded-md text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer">
                                                <x-heroicon-m-x-mark class="w-4 h-4" />
                                            </button>
                                        </div>
                                    @endif

                                    @if ($pendingAttachment)
                                        @php
                                            $pendingExt = $pendingAttachment['ext'];
                                            $pendingSizeLabel = $pendingAttachment['sizeLabel'];
                                            $pendingBadgeClass = match (true) {
                                                in_array($pendingExt, ['jpg', 'jpeg', 'png', 'webp'], true) => 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300',
                                                $pendingExt === 'pdf' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
                                                in_array($pendingExt, ['xlsx', 'xls', 'csv'], true) => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
                                                default => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
                                            };
                                        @endphp
                                        <div
                                            wire:key="composer-attachment-{{ $pendingAttachment['key'] }}"
                                            class="pkt-chat-attachment-ready-pop px-3 py-2 rounded-xl bg-emerald-50/75 dark:bg-emerald-500/10 border border-emerald-200/80 dark:border-emerald-500/25 flex items-center justify-between gap-2.5 text-xs"
                                        >
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 {{ $pendingBadgeClass }}">
                                                    @if (in_array($pendingExt, ['jpg', 'jpeg', 'png', 'webp'], true))
                                                        <x-heroicon-o-photo class="w-4 h-4" />
                                                    @elseif ($pendingExt === 'pdf')
                                                        <x-heroicon-o-document-text class="w-4 h-4" />
                                                    @elseif (in_array($pendingExt, ['xlsx', 'xls', 'csv'], true))
                                                        <x-heroicon-o-table-cells class="w-4 h-4" />
                                                    @else
                                                        <x-heroicon-o-paper-clip class="w-4 h-4" />
                                                    @endif
                                                </span>
                                                <div class="min-w-0">
                                                    <div class="font-semibold text-[#10141A] dark:text-white truncate">{{ $pendingAttachment['name'] }}</div>
                                                    <div class="flex items-center gap-1.5 text-[10px] text-emerald-700 dark:text-emerald-300 font-medium">
                                                        <span class="pkt-chat-check-sent inline-flex items-center justify-center w-3.5 h-3.5 rounded-full bg-emerald-500 text-white text-[8px] font-bold leading-none">✓</span>
                                                        <span>{{ $pendingSizeLabel }} • Siap dikirim</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <button
                                                type="button"
                                                wire:click="clearAttachment"
                                                x-on:click="upload.fileName = ''"
                                                title="Hapus lampiran"
                                                aria-label="Hapus lampiran"
                                                class="p-1 rounded-md text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition-colors cursor-pointer"
                                            >
                                                <x-heroicon-m-x-mark class="w-4 h-4" />
                                            </button>
                                        </div>
                                    @endif

                                    <div
                                        x-show="upload.active"
                                        x-cloak
                                        class="pkt-chat-upload-pill-in px-3 py-2.5 rounded-xl bg-sky-50/90 dark:bg-sky-500/10 border border-sky-200 dark:border-sky-500/25 space-y-2"
                                    >
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="relative flex items-center justify-center w-8 h-8 rounded-full bg-[#0054A6]/12 dark:bg-sky-500/20 text-[#0054A6] dark:text-sky-300 shrink-0">
                                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#0054A6]/25 dark:bg-sky-400/25"></span>
                                                <x-heroicon-o-arrow-up-tray class="pkt-chat-upload-arrow-bob relative w-4 h-4" />
                                            </span>
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-center justify-between gap-2 text-xs">
                                                    <span class="font-semibold text-[#10141A] dark:text-white truncate" x-text="upload.fileName || 'Lampiran'"></span>
                                                    <span class="shrink-0 font-bold text-[#0054A6] dark:text-sky-300 tabular-nums" x-text="upload.progress + '%'"></span>
                                                </div>
                                                <div class="text-[10px] text-slate-500 dark:text-slate-400">Mengunggah lampiran...</div>
                                            </div>
                                        </div>
                                        <div class="h-1.5 w-full rounded-full bg-slate-200/80 dark:bg-white/[0.1] overflow-hidden">
                                            <div
                                                class="pkt-chat-upload-bar-shimmer h-full rounded-full bg-gradient-to-r from-[#0054A6] via-sky-500 to-[#F47920] transition-all duration-200 ease-out"
                                                :style="'width: ' + upload.progress + '%'"
                                            ></div>
                                        </div>
                                    </div>

                                    <form x-on:submit.prevent="submitMessage()" class="flex items-end gap-2">
                                        <label
                                            title="Lampirkan file (maks. 10 MB, terhapus otomatis setelah 30 menit)"
                                            :class="upload.active
                                                ? 'bg-[#0054A6]/12 dark:bg-sky-500/20 text-[#0054A6] dark:text-sky-300 ring-2 ring-[#0054A6]/40 dark:ring-sky-400/40 pointer-events-none'
                                                : 'bg-slate-100 dark:bg-white/[0.06] hover:bg-slate-200/80 dark:hover:bg-white/[0.1] text-slate-600 dark:text-slate-300 cursor-pointer'"
                                            class="shrink-0 inline-flex items-center justify-center w-10 h-10 rounded-xl transition-all duration-150"
                                        >
                                            <svg x-show="upload.active" x-cloak class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                            </svg>
                                            <x-heroicon-o-paper-clip x-show="!upload.active" class="w-5 h-5" />
                                            <input
                                                type="file"
                                                x-ref="attachmentInput"
                                                wire:model="attachment"
                                                x-on:change="upload.fileName = $event.target.files?.[0]?.name || ''"
                                                accept=".jpg,.jpeg,.png,.webp,.pdf,.xlsx,.xls,.docx,.csv"
                                                class="hidden"
                                            />
                                        </label>

                                        <textarea
                                            x-ref="messageInput"
                                            x-model="draftBody"
                                            rows="1"
                                            placeholder="Tulis pesan terenkripsi..."
                                            x-on:input="hasDraftText = $event.target.value.trim().length > 0; autoResizeTextarea(); handleTypingInput($event.target.value)"
                                            x-on:blur="$wire.stopTyping()"
                                            x-on:keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); submitMessage(); }"
                                            class="flex-1 resize-none max-h-32 px-3.5 py-2.5 text-sm rounded-xl bg-slate-100/90 dark:bg-white/[0.06] border border-transparent focus:border-[#0054A6] dark:focus:border-sky-400 focus:bg-white dark:focus:bg-[#10151D] text-[#10141A] dark:text-white placeholder:text-slate-400 focus:outline-none transition-colors"
                                        ></textarea>

                                        <button
                                            type="submit"
                                            wire:loading.attr="disabled"
                                            wire:target="sendMessage,attachment"
                                            aria-label="Kirim pesan"
                                            :class="(hasDraftText || Boolean(upload.fileName) || {{ $pendingAttachment ? 'true' : 'false' }})
                                                ? 'bg-[#F47920] hover:bg-[#e06512] scale-100 shadow-md'
                                                : 'bg-[#F47920]/70 hover:bg-[#F47920] scale-95 shadow-xs'"
                                            class="pkt-chat-send-btn group shrink-0 inline-flex items-center justify-center w-10 h-10 rounded-xl disabled:opacity-60 disabled:cursor-not-allowed active:scale-90 text-white transition-all duration-150 cursor-pointer"
                                        >
                                            <svg wire:loading wire:target="sendMessage" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                            </svg>
                                            <span
                                                wire:loading.remove
                                                wire:target="sendMessage"
                                                x-bind:class="{ 'pkt-chat-plane-fly': justSentPlane }"
                                                class="inline-flex"
                                            >
                                                <x-heroicon-m-paper-airplane
                                                    class="w-4 h-4 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition-transform duration-150"
                                                />
                                            </span>
                                        </button>
                                    </form>
                                </div>
                                </div>
                            @else
                                {{-- Empty State (Belum Memilih Percakapan) --}}
                                <div class="flex-1 flex flex-col items-center justify-center p-8 text-center">
                                    <div class="pkt-chat-float-gentle w-14 h-14 rounded-2xl bg-[#0054A6]/10 dark:bg-sky-500/15 text-[#0054A6] dark:text-sky-300 flex items-center justify-center mb-4">
                                        <x-heroicon-o-chat-bubble-left-right class="w-7 h-7" />
                                    </div>
                                    <h3 class="text-base font-bold text-[#10141A] dark:text-white">Pilih Percakapan</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 max-w-sm leading-relaxed">
                                        Pilih pengguna di panel sebelah kiri untuk memulai chat pribadi satu per satu. File lampiran yang dikirim akan terhapus otomatis setelah 30 menit.
                                    </p>
                                </div>
                            @endif
                        </section>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Modal Pratinjau Lampiran (Foto, PDF, XLSX, CSV) - wire:ignore agar polling tidak me-reload iframe/tabel --}}
    <div
        wire:ignore
        x-show="preview.open"
        x-cloak
        role="dialog"
        aria-modal="true"
        :aria-label="'Pratinjau ' + preview.name"
        class="fixed inset-0 z-[80] flex items-center justify-center p-3 sm:p-6"
    >
        {{-- Backdrop --}}
        <div
            x-show="preview.open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-slate-950/75 backdrop-blur-sm"
            x-on:click="closePreview()"
        ></div>

        {{-- Kotak Modal --}}
        <div
            x-show="preview.open"
            x-transition:enter="transition ease-out duration-220"
            x-transition:enter-start="opacity-0 translate-y-3 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-160"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-2 scale-95"
            class="relative z-10 flex flex-col w-full max-w-5xl max-h-[92vh] rounded-2xl bg-white dark:bg-[#151B24] border border-black/10 dark:border-white/10 shadow-2xl overflow-hidden"
            x-on:click.stop
        >
            {{-- Header Modal --}}
            <div class="shrink-0 px-4 py-3 border-b border-black/[0.06] dark:border-white/[0.08] bg-slate-50 dark:bg-[#10151D] flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span
                        class="shrink-0 px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider"
                        :class="{
                            'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300': preview.type === 'image',
                            'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300': preview.type === 'pdf',
                            'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300': preview.type === 'docx',
                            'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300': preview.type === 'spreadsheet'
                        }"
                        x-text="preview.type === 'image' ? 'FOTO' : (preview.type === 'pdf' ? 'PDF' : (preview.type === 'docx' ? 'WORD' : (preview.ext === 'CSV' ? 'CSV' : 'EXCEL')))"
                    ></span>
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-[#10141A] dark:text-white truncate" x-text="preview.name"></div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400" x-text="preview.size"></div>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 shrink-0">
                    <a
                        :href="preview.downloadUrl || '#'"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-[#0054A6] hover:bg-[#004488] text-white transition-colors"
                    >
                        <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                        <span>Unduh</span>
                    </a>
                    <button
                        type="button"
                        x-on:click="closePreview()"
                        title="Tutup pratinjau"
                        aria-label="Tutup pratinjau"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 dark:text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition-colors cursor-pointer"
                    >
                        <x-heroicon-m-x-mark class="w-5 h-5" />
                    </button>
                </div>
            </div>

            {{-- Body Modal --}}
            <div class="flex-1 min-h-0 overflow-auto bg-slate-100/80 dark:bg-[#0F141C] p-3 sm:p-4">
                {{-- Preview Foto --}}
                <template x-if="preview.open && preview.type === 'image'">
                    <div class="relative flex items-center justify-center min-h-[260px] overflow-auto">
                        <div
                            x-show="!preview.imgLoaded"
                            class="pkt-chat-skeleton-shimmer w-full max-w-xl h-72 rounded-xl"
                        ></div>
                        <img
                            :src="preview.url"
                            :alt="preview.name"
                            x-on:load="preview.imgLoaded = true"
                            x-on:click="preview.imgZoomed = !preview.imgZoomed"
                            :class="[
                                preview.imgLoaded ? 'opacity-100' : 'opacity-0 absolute',
                                preview.imgZoomed ? 'scale-150 cursor-zoom-out' : 'scale-100 cursor-zoom-in'
                            ]"
                            class="max-h-[78vh] max-w-full object-contain rounded-xl shadow-lg transition-all duration-300 ease-out origin-center"
                        />
                    </div>
                </template>

                {{-- Preview PDF --}}
                <template x-if="preview.open && preview.type === 'pdf'">
                    <div class="relative w-full h-[78vh]">
                        <div
                            x-show="!preview.pdfLoaded"
                            class="pkt-chat-skeleton-shimmer absolute inset-0 rounded-xl flex items-center justify-center"
                        >
                            <span class="text-xs font-medium text-slate-600 dark:text-slate-300">Memuat dokumen PDF...</span>
                        </div>
                        <iframe
                            :src="preview.url"
                            x-on:load="preview.pdfLoaded = true"
                            title="Pratinjau PDF"
                            :class="preview.pdfLoaded ? 'opacity-100' : 'opacity-0'"
                            class="w-full h-full rounded-xl bg-white border border-black/10 dark:border-white/10 transition-opacity duration-200"
                        ></iframe>
                    </div>
                </template>

                {{-- Preview Word (.docx) --}}
                <template x-if="preview.open && preview.type === 'docx'">
                    <div class="space-y-3">
                        <div x-show="preview.loading" class="flex flex-col items-center justify-center py-16 gap-3 text-slate-600 dark:text-slate-300">
                            <svg class="animate-spin w-6 h-6 text-[#0054A6] dark:text-sky-400" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <span class="text-xs font-medium">Memuat pratinjau dokumen Word...</span>
                        </div>

                        <div x-show="!preview.loading && preview.error !== ''" class="flex flex-col items-center justify-center py-12 px-4 text-center gap-3 rounded-xl bg-white dark:bg-[#151B24] border border-rose-200 dark:border-rose-500/30">
                            <x-heroicon-o-exclamation-triangle class="w-8 h-8 text-rose-500" />
                            <p class="text-sm text-slate-700 dark:text-slate-200 max-w-md" x-text="preview.error"></p>
                            <a
                                :href="preview.downloadUrl || '#'"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-[#0054A6] hover:bg-[#004488] text-white transition-colors"
                            >
                                <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                                <span>Unduh File</span>
                            </a>
                        </div>

                        <div x-show="!preview.loading && preview.error === ''" class="pkt-chat-sheet-in space-y-2">
                            {{-- Compact DOCX Viewer Toolbar --}}
                            <div
                                x-show="preview.docxHasContent && preview.docxHtml !== ''"
                                class="flex flex-wrap items-center justify-between gap-2 px-3 py-1.5 rounded-lg bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] text-[11px] text-slate-600 dark:text-slate-300"
                            >
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-blue-700 dark:text-blue-300">Tampilan Dokumen (A4)</span>
                                    <span
                                        x-show="preview.docxTruncated"
                                        class="px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-500/15 border border-amber-200 dark:border-amber-500/25 text-amber-800 dark:text-amber-300 font-medium"
                                    >
                                        Menampilkan <span x-text="preview.docxMaxBlocks"></span> bagian pertama. Unduh file untuk isi lengkap.
                                    </span>
                                </div>

                                <div class="inline-flex items-center gap-1 rounded-lg bg-slate-100 dark:bg-white/[0.06] p-0.5">
                                    <button
                                        type="button"
                                        x-on:click="preview.docxZoom = Math.max(75, preview.docxZoom - 10)"
                                        :disabled="preview.docxZoom <= 75"
                                        title="Perkecil"
                                        aria-label="Perkecil dokumen"
                                        class="w-6 h-6 inline-flex items-center justify-center rounded-md font-bold text-slate-600 dark:text-slate-200 hover:bg-white dark:hover:bg-white/[0.12] disabled:opacity-40 cursor-pointer transition-colors"
                                    >−</button>
                                    <button
                                        type="button"
                                        x-on:click="preview.docxZoom = 100"
                                        title="Reset zoom 100%"
                                        class="px-1.5 h-6 rounded-md font-semibold tabular-nums hover:bg-white dark:hover:bg-white/[0.12] cursor-pointer transition-colors"
                                        x-text="preview.docxZoom + '%'"
                                    ></button>
                                    <button
                                        type="button"
                                        x-on:click="preview.docxZoom = Math.min(150, preview.docxZoom + 10)"
                                        :disabled="preview.docxZoom >= 150"
                                        title="Perbesar"
                                        aria-label="Perbesar dokumen"
                                        class="w-6 h-6 inline-flex items-center justify-center rounded-md font-bold text-slate-600 dark:text-slate-200 hover:bg-white dark:hover:bg-white/[0.12] disabled:opacity-40 cursor-pointer transition-colors"
                                    >+</button>
                                </div>
                            </div>

                            {{-- Empty Fallback --}}
                            <div
                                x-show="!preview.docxHasContent || preview.docxHtml === ''"
                                class="max-w-3xl mx-auto rounded-xl bg-white dark:bg-[#151B24] border border-black/10 dark:border-white/10 shadow-sm p-10 text-center space-y-3"
                            >
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Dokumen tidak memiliki teks atau gambar yang dapat ditampilkan. Silakan unduh file untuk membukanya.
                                </p>
                                <a
                                    :href="preview.downloadUrl || '#'"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-[#0054A6] hover:bg-[#004488] text-white transition-colors"
                                >
                                    <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                                    <span>Unduh File</span>
                                </a>
                            </div>

                            {{-- Sandboxed A4 Document Viewer --}}
                            <div
                                x-show="preview.docxHasContent && preview.docxHtml !== ''"
                                class="w-full h-[72vh] overflow-auto rounded-xl bg-slate-200/80 dark:bg-slate-900 border border-black/10 dark:border-white/10"
                            >
                                <iframe
                                    sandbox=""
                                    :srcdoc="preview.docxHtml"
                                    title="Pratinjau Dokumen Word"
                                    :style="preview.docxZoom === 100
                                        ? 'width: 100%; height: 100%;'
                                        : 'width: ' + (10000 / preview.docxZoom) + '%; height: ' + (10000 / preview.docxZoom) + '%; transform: scale(' + (preview.docxZoom / 100) + '); transform-origin: top left;'"
                                    class="block border-0 bg-slate-200"
                                ></iframe>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Preview Spreadsheet (XLSX / CSV) --}}
                <template x-if="preview.open && preview.type === 'spreadsheet'">
                    <div class="space-y-3">
                        {{-- Loading --}}
                        <div x-show="preview.loading" class="flex flex-col items-center justify-center py-16 gap-3 text-slate-600 dark:text-slate-300">
                            <svg class="animate-spin w-6 h-6 text-[#0054A6] dark:text-sky-400" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <span class="text-xs font-medium">Memuat pratinjau tabel...</span>
                        </div>

                        {{-- Error --}}
                        <div x-show="!preview.loading && preview.error !== ''" class="flex flex-col items-center justify-center py-12 px-4 text-center gap-3 rounded-xl bg-white dark:bg-[#151B24] border border-rose-200 dark:border-rose-500/30">
                            <x-heroicon-o-exclamation-triangle class="w-8 h-8 text-rose-500" />
                            <p class="text-sm text-slate-700 dark:text-slate-200 max-w-md" x-text="preview.error"></p>
                            <a
                                :href="preview.downloadUrl || '#'"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-[#0054A6] hover:bg-[#004488] text-white transition-colors"
                            >
                                <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                                <span>Unduh File</span>
                            </a>
                        </div>

                        {{-- Content --}}
                        <div x-show="!preview.loading && preview.error === ''" class="space-y-2.5">
                            {{-- Multi-sheet Tabs --}}
                            <div x-show="preview.sheets.length > 1" class="flex items-center gap-1.5 overflow-x-auto pb-1">
                                <template x-for="(sheet, sIdx) in preview.sheets" :key="sIdx">
                                    <button
                                        type="button"
                                        x-on:click="preview.activeSheet = sIdx"
                                        class="shrink-0 px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer border"
                                        :class="preview.activeSheet === sIdx
                                            ? 'bg-[#0054A6] text-white border-[#0054A6]'
                                            : 'bg-white dark:bg-[#151B24] text-slate-600 dark:text-slate-300 border-black/10 dark:border-white/10 hover:bg-slate-50 dark:hover:bg-white/[0.06]'"
                                        x-text="sheet.name"
                                    ></button>
                                </template>
                            </div>

                            {{-- Truncation / Info Banner --}}
                            <template x-if="preview.sheets[preview.activeSheet]">
                                <div :key="'sheet-view-' + preview.activeSheet" class="pkt-chat-sheet-in space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-1.5 rounded-lg bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08] text-[11px] text-slate-600 dark:text-slate-300">
                                        <span>
                                            Sheet: <strong x-text="preview.sheets[preview.activeSheet].name"></strong>
                                            • <span x-text="preview.sheets[preview.activeSheet].row_count"></span> baris ditampilkan
                                            • <span x-text="preview.sheets[preview.activeSheet].col_count"></span> kolom
                                        </span>
                                        <span
                                            x-show="preview.sheets[preview.activeSheet].truncated"
                                            class="text-amber-700 dark:text-amber-300 font-medium"
                                        >
                                            Menampilkan <span x-text="preview.maxRows"></span> baris pertama. Unduh file untuk melihat seluruh data.
                                        </span>
                                    </div>

                                    {{-- Empty sheet --}}
                                    <div
                                        x-show="preview.sheets[preview.activeSheet].rows.length === 0"
                                        class="py-12 text-center text-xs text-slate-500 dark:text-slate-400 rounded-xl bg-white dark:bg-[#151B24] border border-black/[0.06] dark:border-white/[0.08]"
                                    >
                                        Sheet ini kosong.
                                    </div>

                                    {{-- Table --}}
                                    <div
                                        x-show="preview.sheets[preview.activeSheet].rows.length > 0"
                                        class="max-h-[64vh] overflow-auto rounded-xl border border-black/10 dark:border-white/10 bg-white dark:bg-[#151B24]"
                                    >
                                        <table class="min-w-full border-collapse text-xs text-left">
                                            <thead class="sticky top-0 z-10 bg-slate-100 dark:bg-[#1B222D]">
                                                <tr>
                                                    <th class="sticky left-0 z-20 bg-slate-200 dark:bg-[#232B38] border-b border-r border-black/10 dark:border-white/10 px-2 py-1.5 text-center text-[10px] font-bold text-slate-500 dark:text-slate-400 w-10">#</th>
                                                    <template x-for="cIdx in preview.sheets[preview.activeSheet].col_count" :key="'h-' + cIdx">
                                                        <th
                                                            class="border-b border-r border-black/10 dark:border-white/10 px-2.5 py-1.5 text-[10px] font-bold text-slate-600 dark:text-slate-300 text-center whitespace-nowrap"
                                                            x-text="colLabel(cIdx - 1)"
                                                        ></th>
                                                    </template>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <template x-for="(row, rIdx) in preview.sheets[preview.activeSheet].rows" :key="'r-' + rIdx">
                                                    <tr :class="rIdx === 0 ? 'bg-slate-50/90 dark:bg-white/[0.04] font-semibold' : 'hover:bg-sky-50/50 dark:hover:bg-white/[0.03]'">
                                                        <td
                                                            class="sticky left-0 bg-slate-100 dark:bg-[#1B222D] border-b border-r border-black/[0.08] dark:border-white/[0.08] px-2 py-1.5 text-center text-[10px] text-slate-400 tabular-nums"
                                                            x-text="rIdx + 1"
                                                        ></td>
                                                        <template x-for="(cell, cIdx) in row" :key="'c-' + rIdx + '-' + cIdx">
                                                            <td
                                                                class="border-b border-r border-black/[0.07] dark:border-white/[0.07] px-2.5 py-1.5 text-slate-800 dark:text-slate-100 whitespace-nowrap max-w-[280px] truncate"
                                                                :title="cell"
                                                                x-text="cell"
                                                            ></td>
                                                        </template>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Pesan (wire:ignore agar stabil saat polling 2,5 detik) --}}
    <div wire:ignore>
        <div
            x-show="deleteConfirm.open"
            x-cloak
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="pkt-chat-delete-title"
            class="fixed inset-0 z-[80] flex items-center justify-center p-4"
        >
            <div
                x-show="deleteConfirm.open"
                x-transition.opacity.duration.150ms
                class="fixed inset-0 bg-slate-950/55 backdrop-blur-[2px]"
                x-on:click="closeDeleteConfirm()"
            ></div>

            <div
                x-show="deleteConfirm.open"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                class="relative z-10 max-w-sm w-full rounded-2xl bg-white dark:bg-[#151B24] border border-black/[0.08] dark:border-white/[0.1] shadow-2xl p-5"
            >
                <div class="flex items-start gap-3.5">
                    <span class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                        <x-heroicon-o-trash class="w-5 h-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3
                            id="pkt-chat-delete-title"
                            class="text-sm font-bold text-[#10141A] dark:text-white"
                            x-text="deleteConfirm.mode === 'conversation' ? 'Hapus seluruh percakapan?' : 'Hapus pesan ini?'"
                        >
                            Hapus pesan ini?
                        </h3>
                        <p
                            x-show="deleteConfirm.mode !== 'conversation'"
                            class="mt-1 text-xs text-slate-600 dark:text-slate-300 leading-relaxed"
                        >
                            Pesan yang dihapus tidak dapat dikembalikan.
                        </p>
                        <p
                            x-show="deleteConfirm.mode === 'conversation'"
                            x-cloak
                            class="mt-1 text-xs text-slate-600 dark:text-slate-300 leading-relaxed"
                        >
                            Seluruh pesan dan lampiran dengan <strong class="text-[#10141A] dark:text-white" x-text="deleteConfirm.targetName || 'pengguna ini'"></strong> akan dihapus permanen untuk kedua sisi pengguna. Tindakan ini tidak dapat dibatalkan.
                        </p>
                        <p
                            x-show="deleteConfirm.mode !== 'conversation' && deleteConfirm.hasAttachment"
                            x-cloak
                            class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400"
                        >
                            Lampiran pada pesan ini juga akan ikut dihapus.
                        </p>
                    </div>
                </div>

                <div
                    x-show="deleteConfirm.mode !== 'conversation' && deleteConfirm.snippet !== ''"
                    x-cloak
                    class="mt-3.5 px-3 py-2 rounded-xl bg-slate-100/90 dark:bg-white/[0.06] border-l-2 border-rose-500/70 text-xs text-slate-700 dark:text-slate-200 break-words"
                >
                    <span class="line-clamp-2" x-text="deleteConfirm.snippet"></span>
                </div>

                <div class="mt-5 flex items-center justify-end gap-2">
                    <button
                        type="button"
                        x-on:click="closeDeleteConfirm()"
                        :disabled="deleteConfirm.busy"
                        class="inline-flex items-center justify-center px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-white/[0.08] hover:bg-slate-200/80 dark:hover:bg-white/[0.12] disabled:opacity-50 transition-colors cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        x-on:click="confirmDeleteMessage()"
                        :disabled="deleteConfirm.busy"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-60 transition-colors cursor-pointer"
                    >
                        <svg x-show="deleteConfirm.busy" x-cloak class="animate-spin w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span x-text="deleteConfirm.busy ? 'Menghapus...' : (deleteConfirm.mode === 'conversation' ? 'Hapus Semua' : 'Hapus Pesan')">Hapus Pesan</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
