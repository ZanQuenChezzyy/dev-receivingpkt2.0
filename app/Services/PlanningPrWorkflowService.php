<?php

namespace App\Services;

use App\Models\PlanningMrSrRequest;
use App\Models\PlanningPrDocument;
use App\Models\PlanningPrHistory;
use App\Models\PlanningPurchaseRequisition;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PlanningPrWorkflowService
{
    /**
     * Memperbarui draft PR (termasuk kolaborasi antar-Drafter saat rekan PIC sedang berhalangan/cuti).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function assistUpdateDraft(
        PlanningPurchaseRequisition $pr,
        User $actor,
        array $attributes,
        ?string $notes = null,
    ): PlanningPurchaseRequisition {
        if (! $actor->can('Draft Planning Pr')) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk mengubah draft PR.');
        }

        if (! $pr->isEditableByDrafter()) {
            throw ValidationException::withMessages([
                'current_stage' => 'Draft PR sedang dikunci karena berada pada tahap review/persetujuan atau berstatus Hold.',
            ]);
        }

        $allowedKeys = [
            'pr_number',
            'title',
            'source_type',
            'procurement_channel',
            'commodity_group',
            'material_group',
            'purchasing_group',
            'oe_format',
            'target_eta_date',
            'pr_date',
            'specification_text',
            'pr_sap_text',
            'sap_pr_print_path',
            'notes',
        ];

        $payload = array_intersect_key($attributes, array_flip($allowedKeys));
        $payload['updated_by'] = $actor->id;

        $pr->fill($payload)->save();

        if (! empty($payload['sap_pr_print_path'])) {
            $printPath = (string) $payload['sap_pr_print_path'];
            PlanningPrDocument::query()->updateOrCreate(
                [
                    'planning_purchase_requisition_id' => $pr->id,
                    'doc_type' => 'PRINT_PR_SAP',
                ],
                [
                    'file_name' => basename($printPath),
                    'file_path' => $printPath,
                    'disk' => 'local',
                    'is_auto_generated' => false,
                    'generated_by' => $actor->id,
                ],
            );
        }

        $defaultNote = ($pr->pic_user_id !== null && (int) $pr->pic_user_id !== (int) $actor->id)
            ? "Bantuan penyelesaian draft PR oleh {$actor->name}."
            : "Pembaruan draft PR oleh {$actor->name}.";

        $this->recordHistory($pr, $actor, 'assist_update_draft', $pr->current_stage, $pr->current_stage, $notes ?? $defaultNote);

        return $pr;
    }

    /**
     * Mengajukan Draft PR (Tahap 2) ke Reviewer (Tahap 3) setelah memeriksa kelengkapan Folder PR & tag [ISI].
     */
    public function submitForReview(
        PlanningPurchaseRequisition $pr,
        User $actor,
        ?string $notes = null,
    ): PlanningPurchaseRequisition {
        if (! $actor->can('Draft Planning Pr')) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk mengajukan PR ke tahap Review.');
        }

        if (! $pr->isEditableByDrafter()) {
            throw ValidationException::withMessages([
                'current_stage' => 'PR tidak dapat diajukan karena sedang tidak berada pada tahap Draft.',
            ]);
        }

        $pr->recalculateTotals();
        $errors = [];

        if (trim((string) $pr->pr_number) === '') {
            $errors['pr_number'] = 'Nomor PR SAP wajib diisi sebelum diajukan ke Reviewer.';
        }

        if ($pr->hasUnfilledSapPlaceholders()) {
            $errors['pr_sap_text'] = 'Teks PR SAP masih memiliki penanda [ISI] yang wajib dilengkapi terlebih dahulu.';
        }

        if (trim((string) $pr->sap_pr_print_path) === '') {
            $errors['sap_pr_print_path'] = 'Berkas cetak PR dari SAP (PRINT_PR_SAP) wajib dilampirkan pada Folder PR.';
        }

        $existingDocs = $pr->documents()->pluck('doc_type')->all();
        $requiredDocs = ['OE', 'SPEK', 'TEKS_PR'];
        if ($pr->requires_tkdn) {
            $requiredDocs[] = 'FORM_TKDN';
        }

        $missingDocs = array_values(array_diff($requiredDocs, $existingDocs));
        if ($missingDocs !== []) {
            $errors['folder_pr'] = 'Dokumen Folder PR belum lengkap: '.implode(', ', $missingDocs).'.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $fromStage = (int) $pr->current_stage;

        $pr->forceFill([
            'current_stage' => 3,
            'status' => 'Menunggu Review',
            'is_on_hold' => false,
            'hold_reason' => null,
            'updated_by' => $actor->id,
        ])->save();

        $this->recordHistory($pr, $actor, 'submit_review', $fromStage, 3, $notes ?? 'Draft PR diajukan ke Reviewer.');

        return $pr;
    }

    /**
     * Persetujuan Reviewer (Tahap 3 -> Tahap 4 Persetujuan AVP).
     */
    public function approveReview(
        PlanningPurchaseRequisition $pr,
        User $actor,
        ?string $notes = null,
    ): PlanningPurchaseRequisition {
        if (! $actor->can('Review Planning Pr')) {
            throw new AuthorizationException('Hanya Reviewer yang berhak menyetujui tahap Review PR.');
        }

        if ((int) $pr->current_stage !== 3 || $pr->is_on_hold) {
            throw ValidationException::withMessages([
                'current_stage' => 'PR harus berada pada Tahap 3 (Review) dan tidak berstatus Hold.',
            ]);
        }

        $pr->forceFill([
            'current_stage' => 4,
            'status' => 'Menunggu Persetujuan AVP',
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
            'updated_by' => $actor->id,
        ])->save();

        $this->recordHistory($pr, $actor, 'approve_review', 3, 4, $notes ?? 'Pemeriksaan Reviewer selesai, diteruskan ke AVP.');

        return $pr;
    }

    /**
     * Persetujuan AVP (Tahap 4 -> Tahap 5 VP untuk PR Stok/PI, atau selesai OK ke Tahap 7 untuk MR/SR internal).
     */
    public function approveAvp(
        PlanningPurchaseRequisition $pr,
        User $actor,
        ?string $notes = null,
    ): PlanningPurchaseRequisition {
        if (! $actor->can('Approve Avp Planning Pr')) {
            throw new AuthorizationException('Hanya AVP Perencanaan yang berhak menyetujui tahap AVP.');
        }

        if ((int) $pr->current_stage !== 4 || $pr->is_on_hold) {
            throw ValidationException::withMessages([
                'current_stage' => 'PR harus berada pada Tahap 4 (Persetujuan AVP) dan tidak berstatus Hold.',
            ]);
        }

        $terminatesAtAvp = $pr->source_type === 'mr_sr' && $pr->procurement_channel !== 'PI';
        $nextStage = $terminatesAtAvp ? 7 : 5;
        $nextStatus = $terminatesAtAvp ? 'OK' : 'Menunggu Approval VP';

        $pr->forceFill([
            'current_stage' => $nextStage,
            'status' => $nextStatus,
            'approved_avp_by' => $actor->id,
            'approved_avp_at' => now(),
            'updated_by' => $actor->id,
        ])->save();

        if ($terminatesAtAvp && class_exists(PlanningMrSrRequest::class) && Schema::hasTable('planning_mr_sr_requests')) {
            PlanningMrSrRequest::query()
                ->where('planning_purchase_requisition_id', $pr->id)
                ->update(['status' => 'OK']);
        }

        $this->recordHistory($pr, $actor, 'approve_avp', 4, $nextStage, $notes ?? 'Disetujui oleh AVP Perencanaan.');

        return $pr;
    }

    /**
     * Persetujuan akhir & rilis PR oleh VP PP&P (Tahap 5 -> Tahap 7 Pengadaan PKT atau Sentralisasi PI).
     */
    public function releaseVp(
        PlanningPurchaseRequisition $pr,
        User $actor,
        ?string $notes = null,
    ): PlanningPurchaseRequisition {
        if (! $actor->can('Release Vp Planning Pr')) {
            throw new AuthorizationException('Hanya VP PP&P yang berhak merilis PR pada Tahap 5.');
        }

        if ((int) $pr->current_stage !== 5 || $pr->is_on_hold) {
            throw ValidationException::withMessages([
                'current_stage' => 'PR harus berada pada Tahap 5 (VP, PR Rilis) dan tidak berstatus Hold.',
            ]);
        }

        $nextStatus = $pr->procurement_channel === 'PI' ? 'Proses di PI' : 'Rilis / Pengadaan';

        $pr->forceFill([
            'current_stage' => 7,
            'status' => $nextStatus,
            'released_vp_by' => $actor->id,
            'released_vp_at' => now(),
            'updated_by' => $actor->id,
        ])->save();

        if (class_exists(PlanningMrSrRequest::class) && Schema::hasTable('planning_mr_sr_requests')) {
            PlanningMrSrRequest::query()
                ->where('planning_purchase_requisition_id', $pr->id)
                ->update([
                    'status' => $pr->procurement_channel === 'PI' ? 'PR-U' : 'OK',
                ]);
        }

        $this->recordHistory($pr, $actor, 'release_vp', 5, 7, $notes ?? 'PR resmi dirilis oleh VP PP&P.');

        return $pr;
    }

    /**
     * Menahan sementara proses PR (Hold) dari tahap mana saja beserta alasan.
     */
    public function hold(
        PlanningPurchaseRequisition $pr,
        User $actor,
        string $reason,
    ): PlanningPurchaseRequisition {
        if (! $actor->can('Hold Planning Pr')) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk menahan (Hold) PR.');
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'hold_reason' => 'Alasan penahanan (Hold) PR wajib diisi.',
            ]);
        }

        $stage = (int) $pr->current_stage;

        $pr->forceFill([
            'is_on_hold' => true,
            'hold_reason' => $cleanReason,
            'status' => 'Hold',
            'updated_by' => $actor->id,
        ])->save();

        $this->recordHistory($pr, $actor, 'hold', $stage, $stage, $cleanReason);

        return $pr;
    }

    /**
     * Melanjutkan kembali PR yang sedang berstatus Hold pada tahapnya saat ini.
     */
    public function resumeFromHold(
        PlanningPurchaseRequisition $pr,
        User $actor,
        ?string $notes = null,
    ): PlanningPurchaseRequisition {
        if (! $actor->can('Hold Planning Pr')) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk membuka status Hold PR.');
        }

        $stage = (int) $pr->current_stage;
        $restoredStatus = match ($stage) {
            1, 2 => 'Draft',
            3 => 'Menunggu Review',
            4 => 'Menunggu Persetujuan AVP',
            5 => 'Menunggu Approval VP',
            6 => 'Klarifikasi',
            7 => $pr->procurement_channel === 'PI' ? 'Proses di PI' : 'Rilis / Pengadaan',
            8 => 'Sudah PO',
            default => 'Draft',
        };

        $pr->forceFill([
            'is_on_hold' => false,
            'hold_reason' => null,
            'status' => $restoredStatus,
            'updated_by' => $actor->id,
        ])->save();

        $this->recordHistory($pr, $actor, 'resume_hold', $stage, $stage, $notes ?? 'Status Hold dibuka kembali.');

        return $pr;
    }

    /**
     * Mengembalikan PR ke Drafter (Tahap 2) untuk revisi beserta catatan dan membuka kunci edit Drafter.
     */
    public function returnToDrafter(
        PlanningPurchaseRequisition $pr,
        User $actor,
        string $reason,
    ): PlanningPurchaseRequisition {
        if (! $actor->can('Return Planning Pr')) {
            throw new AuthorizationException('Anda tidak memiliki izin untuk mengembalikan PR ke Drafter.');
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'notes' => 'Alasan pengembalian ke Drafter wajib diisi.',
            ]);
        }

        $fromStage = (int) $pr->current_stage;

        $pr->forceFill([
            'current_stage' => 2,
            'is_on_hold' => false,
            'hold_reason' => null,
            'status' => 'Draft',
            'updated_by' => $actor->id,
        ])->save();

        $this->recordHistory($pr, $actor, 'return_to_drafter', $fromStage, 2, $cleanReason);

        return $pr;
    }

    protected function recordHistory(
        PlanningPurchaseRequisition $pr,
        User $actor,
        string $action,
        int $fromStage,
        int $toStage,
        ?string $notes,
    ): PlanningPrHistory {
        return PlanningPrHistory::query()->create([
            'planning_purchase_requisition_id' => $pr->id,
            'actor_id' => $actor->id,
            'action' => $action,
            'from_stage' => $fromStage,
            'to_stage' => $toStage,
            'notes' => $notes,
        ]);
    }
}
