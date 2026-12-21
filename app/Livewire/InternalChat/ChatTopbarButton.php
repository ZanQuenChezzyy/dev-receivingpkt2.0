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

    public function mount(): void
    {
        $this->refreshUnreadCount();
    }

    #[On('internal-chat-unread-updated')]
    public function refreshUnreadCount(): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            $this->unreadCount = 0;

            return;
        }

        $this->unreadCount = app(InternalChatService::class)->getTotalUnreadCount($user);
    }

    public function render(): View
    {
        return view('livewire.internal-chat.chat-topbar-button');
    }
}
