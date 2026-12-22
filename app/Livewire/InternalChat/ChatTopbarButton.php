<?php

namespace App\Livewire\InternalChat;

use App\Models\User;
use App\Services\InternalChatService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class ChatTopbarButton extends Component
{
    public int $unreadCount = 0;

    public bool $initialized = false;

    public function mount(): void
    {
        $this->refreshUnreadCount();
        $this->initialized = true;
    }

    #[On('internal-chat-unread-updated')]
    public function refreshUnreadCount(): void
    {
        $user = Auth::user();
        $nextCount = $user instanceof User
            ? app(InternalChatService::class)->getTotalUnreadCount($user)
            : 0;

        if ($this->initialized && $nextCount === $this->unreadCount) {
            $this->skipRender();

            return;
        }

        $this->unreadCount = $nextCount;
    }

    public function render(): View
    {
        return view('livewire.internal-chat.chat-topbar-button');
    }
}
