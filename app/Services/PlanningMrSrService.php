<?php

namespace App\Services;

use App\Models\PlanningMrSrRequest;
use App\Models\PlanningPurchaseRequisition;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PlanningMrSrService
{
    /**
     * Menentukan giliran PIC Drafter berikutnya untuk permohonan SR Jasa Rutin secara bergilir (round-robin).
     */
    public function resolveNextRoutineSrDrafter(): ?User
    {
        $drafters = User::query()
            ->where('is_active', true)
            ->role(PortalAccessService::ROLE_DRAFTER_NON_SP)
            ->orderBy('id')
            ->get()
            ->values();

        if ($drafters->isEmpty()) {
            return null;
        }

        if (! Schema::hasTable('planning_mr_sr_requests')) {
            return $drafters->first();
        }

        $lastRoutineSr = PlanningMrSrRequest::query()
            ->where('request_type', 'SR')
            ->where('is_routine_service', true)
            ->whereNotNull('pic_user_id')
            ->latest('id')
            ->first();

        if (! $lastRoutineSr instanceof PlanningMrSrRequest) {
            return $drafters->first();
        }

        $lastIndex = $drafters->search(fn (User $u): bool => (int) $u->id === (int) $lastRoutineSr->pic_user_id);
        if ($lastIndex === false) {
            return $drafters->first();
        }

        $nextIndex = ((int) $lastIndex + 1) % $drafters->count();

        return $drafters->get($nextIndex);
    }

    /**
     * Mencatat permohonan MR/SR dari PPBJ dan membagi otomatis ke PIC Drafter bila SR Jasa Rutin belum memiliki PIC.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function registerIntake(User $actor, array $attributes): PlanningMrSrRequest
    {
        if (! $actor->can('Intake Planning Mr Sr') && ! $actor->can('Create Planning Mr Sr')) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk mendaftarkan MR/SR.');
        }

        $requestType = strtoupper((string) ($attributes['request_type'] ?? 'MR'));
        $isRoutine = (bool) ($attributes['is_routine_service'] ?? false);
        $picId = $attributes['pic_user_id'] ?? null;

        if ($requestType === 'SR' && $isRoutine && empty($picId)) {
            $picId = $this->resolveNextRoutineSrDrafter()?->id;
        }

        return PlanningMrSrRequest::query()->create([
            'no_mr_sr' => trim((string) $attributes['no_mr_sr']),
            'title' => trim((string) $attributes['title']),
            'request_type' => $requestType,
            'is_routine_service' => $isRoutine,
            'is_pi_centralized' => (bool) ($attributes['is_pi_centralized'] ?? false),
            'commodity_group' => (string) ($attributes['commodity_group'] ?? 'chemical_methanol'),
            'status' => (string) ($attributes['status'] ?? 'IN PROGRESS'),
            'requesting_unit_id' => $attributes['requesting_unit_id'] ?? null,
            'received_at_ppbj' => $attributes['received_at_ppbj'] ?? now()->toDateString(),
            'estimated_value_idr' => (float) ($attributes['estimated_value_idr'] ?? 0),
            'pic_user_id' => $picId,
            'registered_by' => $actor->id,
            'folder_attachment_path' => $attributes['folder_attachment_path'] ?? null,
            'notes' => $attributes['notes'] ?? null,
        ]);
    }

    /**
     * Membuat Draft PR di Pusat PR dari permohonan MR/SR (jalur Internal PKT atau PR-U Sentralisasi PI).
     */
    public function createLinkedDraftPr(PlanningMrSrRequest $mrSr, User $actor): PlanningPurchaseRequisition
    {
        if (! $actor->can('Draft Planning Pr')) {
            throw new AuthorizationException('Hanya Drafter yang berhak membuat Draft PR dari permohonan MR/SR.');
        }

        if ($mrSr->planning_purchase_requisition_id !== null) {
            $existing = PlanningPurchaseRequisition::query()->find($mrSr->planning_purchase_requisition_id);
            if ($existing instanceof PlanningPurchaseRequisition) {
                return $existing;
            }
        }

        $estimatedValue = round((float) $mrSr->estimated_value_idr, 2);

        $pr = PlanningPurchaseRequisition::query()->create([
            'pr_number' => null,
            'title' => $mrSr->title,
            'source_type' => 'mr_sr',
            'procurement_channel' => $mrSr->is_pi_centralized ? 'PI' : 'PKT',
            'commodity_group' => $mrSr->commodity_group ?: 'chemical_methanol',
            'current_stage' => 2,
            'status' => 'Draft',
            'oe_format' => 'cif_pv',
            'total_oe_idr' => $estimatedValue,
            'requires_tkdn' => $estimatedValue > OwnerEstimateCalculatorService::TKDN_THRESHOLD_IDR,
            'pic_user_id' => $mrSr->pic_user_id ?? $actor->id,
            'updated_by' => $actor->id,
            'notes' => "Dibuat dari {$mrSr->request_type} {$mrSr->no_mr_sr}",
        ]);

        $pr->items()->create([
            'material_name' => $mrSr->title,
            'quantity' => 1,
            'uom' => $mrSr->request_type === 'SR' ? 'AU' : 'LOT',
            'unit_price_idr' => $estimatedValue,
            'subtotal_idr' => $estimatedValue,
        ]);

        $mrSr->forceFill([
            'planning_purchase_requisition_id' => $pr->id,
            'status' => $mrSr->is_pi_centralized ? 'PR-U' : 'IN PROGRESS',
        ])->save();

        return $pr;
    }

    public function updateStatus(
        PlanningMrSrRequest $mrSr,
        User $actor,
        string $status,
        ?string $reason = null,
    ): PlanningMrSrRequest {
        if (! $actor->can('Update Planning Mr Sr') && ! $actor->can('Approve Avp Planning Pr')) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk mengubah status MR/SR.');
        }

        if (! array_key_exists($status, PlanningMrSrRequest::STATUS_OPTIONS)) {
            throw ValidationException::withMessages([
                'status' => "Status MR/SR tidak valid: {$status}",
            ]);
        }

        $mrSr->forceFill([
            'status' => $status,
            'rejection_reason' => $status === 'REJECT / BATAL' ? $reason : $mrSr->rejection_reason,
        ])->save();

        return $mrSr;
    }
}
