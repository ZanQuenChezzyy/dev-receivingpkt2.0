<?php

namespace App\Livewire\Frontend;

use App\Models\PlanningClarification;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class DepartmentClarificationPortal extends Component
{
    public ?int $selectedClarificationId = null;

    public string $responseText = '';

    public function submitResponse(int $clarificationId): void
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            abort(403);
        }

        if (! class_exists(PlanningClarification::class) || ! Schema::hasTable('planning_clarifications')) {
            return;
        }

        $clarification = PlanningClarification::query()
            ->visibleToDepartmentUser($user)
            ->findOrFail($clarificationId);

        $cleanResponse = trim($this->responseText);
        if ($cleanResponse === '') {
            $this->addError('responseText', 'Jawaban aspek teknis atau biaya wajib diisi.');

            return;
        }

        $clarification->recordDepartmentResponse($user, $cleanResponse);
        $this->responseText = '';
        $this->selectedClarificationId = null;

        Notification::make()
            ->title('Jawaban Klarifikasi Terkirim')
            ->body('Jawaban Anda telah tercatat dan diteruskan ke Reviewer Perencanaan PP&P.')
            ->success()
            ->send();

        session()->flash('clarification_saved', 'Jawaban klarifikasi berhasil disimpan dan diteruskan ke Reviewer Perencanaan PP&P.');
    }

    public function render(): View
    {
        $user = Auth::user();
        $currentUser = $user instanceof User ? $user : null;
        $clarifications = collect();

        if (
            $currentUser !== null
            && class_exists(PlanningClarification::class)
            && Schema::hasTable('planning_clarifications')
        ) {
            $clarifications = PlanningClarification::query()
                ->visibleToDepartmentUser($currentUser)
                ->latest('id')
                ->get();
        }

        return view('livewire.frontend.department-clarification-portal', [
            'currentUser' => $currentUser,
            'unitName' => $currentUser?->requestingUnit?->name ?? 'Unit Belum Dipetakan',
            'clarifications' => $clarifications,
        ])->layout('components.layouts.frontend')->title('Klarifikasi User Departemen • PP&P PKT');
    }
}
