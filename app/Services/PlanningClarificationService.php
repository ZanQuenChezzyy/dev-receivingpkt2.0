<?php

namespace App\Services;

use App\Models\PlanningClarification;
use App\Models\PlanningPurchaseRequisition;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PlanningClarificationService
{
    public function __construct(
        public ZimbraMailService $zimbraMail,
    ) {}

    /**
     * Langkah 1: Admin Surat menerima email klarifikasi dari Pengadaan dan memilih 1-2 user tujuan.
     * Bila hanya perubahan ETA, alur langsung dipintas ke Langkah 6 (Proses di SAP oleh Drafter).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function receiveAndAssignTargets(User $actor, array $attributes): PlanningClarification
    {
        if (! $actor->can('Manage Clarification Mail')) {
            throw new AuthorizationException('Hanya Admin Surat Perencanaan yang berhak meregistrasi surat klarifikasi masuk.');
        }

        $isEtaOnly = (bool) ($attributes['is_eta_only_change'] ?? false);
        $nextStep = $isEtaOnly ? 6 : 2;
        $nextStatus = $isEtaOnly ? 'Perubahan ETA — Proses SAP Drafter' : 'Menunggu Tanda Tangan AVP';

        $referenceNo = $attributes['reference_no'] ?? ('KL-'.now()->format('Ym').'-'.str_pad((string) (PlanningClarification::query()->count() + 1), 3, '0', STR_PAD_LEFT));

        $clarification = PlanningClarification::query()->create([
            'reference_no' => $referenceNo,
            'planning_purchase_requisition_id' => $attributes['planning_purchase_requisition_id'] ?? null,
            'pr_number' => $attributes['pr_number'] ?? null,
            'mr_sr_number' => $attributes['mr_sr_number'] ?? null,
            'subject' => trim((string) $attributes['subject']),
            'question_notes' => $attributes['question_notes'] ?? null,
            'procurement_sender_email' => $attributes['procurement_sender_email'] ?? null,
            'requesting_unit_id' => $attributes['requesting_unit_id'] ?? null,
            'target_user_id_1' => $attributes['target_user_id_1'] ?? null,
            'target_user_id_2' => $attributes['target_user_id_2'] ?? null,
            'target_emails' => $attributes['target_emails'] ?? null,
            'is_eta_only_change' => $isEtaOnly,
            'current_step' => $nextStep,
            'status' => $nextStatus,
            'due_date' => $attributes['due_date'] ?? now()->addDays(5)->toDateString(),
        ]);

        if ($clarification->planning_purchase_requisition_id !== null && Schema::hasTable('planning_purchase_requisitions')) {
            PlanningPurchaseRequisition::query()
                ->whereKey($clarification->planning_purchase_requisition_id)
                ->update([
                    'current_stage' => 6,
                    'status' => 'Klarifikasi',
                ]);
        }

        return $clarification;
    }

    /**
     * Langkah 2: Tanda tangan pengantar klarifikasi oleh AVP Perencanaan (-> Langkah 3).
     */
    public function signOutgoingByAvp(PlanningClarification $clarification, User $actor): PlanningClarification
    {
        if (! $actor->can('Sign Avp Clarification')) {
            throw new AuthorizationException('Hanya AVP Perencanaan yang berhak menandatangani surat klarifikasi.');
        }

        if ((int) $clarification->current_step !== 2) {
            throw ValidationException::withMessages([
                'current_step' => 'Klarifikasi harus berada pada Langkah 2 (Tanda Tangan AVP).',
            ]);
        }

        $clarification->forceFill([
            'avp_signed_by' => $actor->id,
            'avp_signed_at' => now(),
            'current_step' => 3,
            'status' => 'Siap Dikirim ke User Departemen',
        ])->save();

        return $clarification;
    }

    /**
     * Langkah 3: Admin Surat menerbitkan PDF pengantar & mengirim email ke 1-2 User Departemen via Zimbra (-> Langkah 4).
     */
    public function dispatchEmailToDepartmentUsers(
        PlanningClarification $clarification,
        User $actor,
        string $disk = 'local',
    ): PlanningClarification {
        if (! $actor->can('Manage Clarification Mail')) {
            throw new AuthorizationException('Hanya Admin Surat yang berhak mengirim email klarifikasi ke User Departemen.');
        }

        if ((int) $clarification->current_step !== 3) {
            throw ValidationException::withMessages([
                'current_step' => 'Klarifikasi harus berada pada Langkah 3 (Kirim Email ke User Departemen).',
            ]);
        }

        $pdfPath = $this->renderClarificationPdf($clarification, 'pengantar', $disk);
        $recipients = $this->resolveDepartmentRecipients($clarification);

        $dispatchStatus = 'queued_local';
        $messageId = null;

        if ($recipients !== [] && $this->zimbraMail->isConfigured()) {
            $override = $this->zimbraMail->testOverrideTo();
            $to = $override !== null ? [$override] : $recipients;
            $result = $this->zimbraMail->sendMessage(
                to: $to,
                subject: "[Klarifikasi Pengadaan PP&P] {$clarification->subject}",
                htmlBody: "<p>Yth. Bapak/Ibu Unit Kerja,</p><p>Mohon tanggapan klarifikasi pengadaan untuk PR <strong>{$clarification->pr_number}</strong>: {$clarification->question_notes}</p>",
                attachments: [
                    [
                        'path' => Storage::disk($disk)->path($pdfPath),
                        'filename' => basename($pdfPath),
                    ],
                ],
            );
            $dispatchStatus = 'sent_zimbra';
            $messageId = $result['message_id'] ?? null;
        }

        $clarification->forceFill([
            'outgoing_pdf_path' => $pdfPath,
            'email_dispatch_status' => $dispatchStatus,
            'last_zimbra_message_id' => $messageId,
            'current_step' => 4,
            'status' => 'Menunggu Jawaban User Departemen',
        ])->save();

        return $clarification;
    }

    /**
     * Langkah 5: Reviewer mengisi kesimpulan hasil jawaban User Departemen (-> Langkah 6 Proses SAP Drafter).
     */
    public function recordReviewerConclusion(
        PlanningClarification $clarification,
        User $actor,
        string $conclusion,
        bool $hasSapChange = false,
    ): PlanningClarification {
        if (! $actor->can('Review Clarification')) {
            throw new AuthorizationException('Hanya Reviewer yang berhak mengisi kesimpulan klarifikasi.');
        }

        if ((int) $clarification->current_step !== 5) {
            throw ValidationException::withMessages([
                'current_step' => 'Klarifikasi harus berada pada Langkah 5 (Kesimpulan Reviewer).',
            ]);
        }

        $clarification->forceFill([
            'reviewer_conclusion' => trim($conclusion),
            'has_sap_change' => $hasSapChange,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
            'current_step' => 6,
            'status' => 'Menunggu Proses SAP Drafter',
        ])->save();

        return $clarification;
    }

    /**
     * Langkah 6: Drafter memproses tindak lanjut di SAP.
     * Bila Spek/OE/ETA berubah di SAP -> Langkah 7 (Pemeriksaan Reviewer); bila tidak -> langsung Langkah 8 (Paraf AVP).
     */
    public function processSapByDrafter(
        PlanningClarification $clarification,
        User $actor,
        string $sapNotes,
        bool $hasSapChange,
    ): PlanningClarification {
        if (! $actor->can('Process Sap Clarification')) {
            throw new AuthorizationException('Hanya Drafter yang berhak memproses tindak lanjut klarifikasi di SAP.');
        }

        if ((int) $clarification->current_step !== 6) {
            throw ValidationException::withMessages([
                'current_step' => 'Klarifikasi harus berada pada Langkah 6 (Proses di SAP oleh Drafter).',
            ]);
        }

        $nextStep = $hasSapChange ? 7 : 8;
        $nextStatus = $hasSapChange ? 'Menunggu Pemeriksaan PR SAP (Reviewer)' : 'Menunggu Paraf AVP';

        $clarification->forceFill([
            'drafter_sap_notes' => trim($sapNotes),
            'has_sap_change' => $hasSapChange,
            'sap_processed_by' => $actor->id,
            'sap_processed_at' => now(),
            'current_step' => $nextStep,
            'status' => $nextStatus,
        ])->save();

        return $clarification;
    }

    /**
     * Langkah 7: Reviewer memeriksa hasil perubahan PR di SAP (-> Langkah 8 Paraf AVP).
     */
    public function verifySapChangesByReviewer(
        PlanningClarification $clarification,
        User $actor,
        ?string $checkNotes = null,
    ): PlanningClarification {
        if (! $actor->can('Review Clarification')) {
            throw new AuthorizationException('Hanya Reviewer yang berhak memeriksa perubahan PR SAP.');
        }

        if ((int) $clarification->current_step !== 7) {
            throw ValidationException::withMessages([
                'current_step' => 'Klarifikasi harus berada pada Langkah 7 (Pemeriksaan Perubahan PR SAP).',
            ]);
        }

        $clarification->forceFill([
            'sap_check_notes' => $checkNotes,
            'sap_checked_by' => $actor->id,
            'sap_checked_at' => now(),
            'current_step' => 8,
            'status' => 'Menunggu Paraf AVP',
        ])->save();

        return $clarification;
    }

    /**
     * Langkah 8: Paraf akhir AVP Perencanaan (-> Langkah 9 Penerbitan PDF Bertanda Tangan & Kirim Balik Pengadaan).
     */
    public function initialFinalByAvp(PlanningClarification $clarification, User $actor): PlanningClarification
    {
        if (! $actor->can('Sign Avp Clarification')) {
            throw new AuthorizationException('Hanya AVP Perencanaan yang berhak memberikan paraf akhir klarifikasi.');
        }

        if ((int) $clarification->current_step !== 8) {
            throw ValidationException::withMessages([
                'current_step' => 'Klarifikasi harus berada pada Langkah 8 (Paraf AVP).',
            ]);
        }

        $clarification->forceFill([
            'avp_initialed_by' => $actor->id,
            'avp_initialed_at' => now(),
            'current_step' => 9,
            'status' => 'Siap Kirim Balik ke Pengadaan',
        ])->save();

        return $clarification;
    }

    /**
     * Langkah 9: Admin Surat membuat PDF resmi bertanda tangan/paraf otomatis & mengirim kembali via Zimbra ke Pengadaan.
     */
    public function finalizePdfAndReplyToProcurement(
        PlanningClarification $clarification,
        User $actor,
        string $disk = 'local',
    ): PlanningClarification {
        if (! $actor->can('Manage Clarification Mail')) {
            throw new AuthorizationException('Hanya Admin Surat yang berhak menyelesaikan pengiriman balik surat klarifikasi.');
        }

        if ((int) $clarification->current_step !== 9) {
            throw ValidationException::withMessages([
                'current_step' => 'Klarifikasi harus berada pada Langkah 9 (Kirim Balik ke Pengadaan).',
            ]);
        }

        $signedPdfPath = $this->renderClarificationPdf($clarification, 'final_signed', $disk);
        $replyEmail = trim((string) $clarification->procurement_sender_email);
        $dispatchStatus = 'completed_local';
        $messageId = $clarification->last_zimbra_message_id;

        if ($replyEmail !== '' && $this->zimbraMail->isConfigured()) {
            $override = $this->zimbraMail->testOverrideTo();
            $to = [$override !== null ? $override : $replyEmail];
            $result = $this->zimbraMail->sendMessage(
                to: $to,
                subject: "[Hasil Klarifikasi PP&P] {$clarification->subject}",
                htmlBody: "<p>Yth. Tim Pengadaan,</p><p>Terlampir hasil resmi klarifikasi yang telah disetujui dan diparaf untuk PR <strong>{$clarification->pr_number}</strong>.</p>",
                attachments: [
                    [
                        'path' => Storage::disk($disk)->path($signedPdfPath),
                        'filename' => basename($signedPdfPath),
                    ],
                ],
            );
            $dispatchStatus = 'replied_zimbra';
            $messageId = $result['message_id'] ?? $messageId;
        }

        $clarification->forceFill([
            'signed_pdf_path' => $signedPdfPath,
            'email_dispatch_status' => $dispatchStatus,
            'last_zimbra_message_id' => $messageId,
            'status' => 'Selesai',
            'completed_at' => now(),
        ])->save();

        if ($clarification->planning_purchase_requisition_id !== null && Schema::hasTable('planning_purchase_requisitions')) {
            $pr = PlanningPurchaseRequisition::query()->find($clarification->planning_purchase_requisition_id);
            if ($pr instanceof PlanningPurchaseRequisition && (int) $pr->current_stage === 6) {
                $pr->forceFill([
                    'current_stage' => 7,
                    'status' => $pr->procurement_channel === 'PI' ? 'Proses di PI' : 'Rilis / Pengadaan',
                ])->save();
            }
        }

        return $clarification;
    }

    protected function renderClarificationPdf(
        PlanningClarification $clarification,
        string $suffix,
        string $disk,
    ): string {
        $clarification->loadMissing(['requestingUnit', 'avpSigner', 'avpInitialer']);
        $refKey = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) ($clarification->reference_no ?: ('KL_'.$clarification->id)));
        $fileName = "{$refKey}_{$suffix}.pdf";
        $relativePath = "planning-folders/clarifications/{$fileName}";

        $binary = Pdf::loadView('pdf.planning.clarification_sheet', [
            'clarification' => $clarification,
        ])->setPaper('a4', 'portrait')->output();

        Storage::disk($disk)->put($relativePath, $binary);

        return $relativePath;
    }

    /**
     * @return list<string>
     */
    protected function resolveDepartmentRecipients(PlanningClarification $clarification): array
    {
        $clarification->loadMissing(['targetUserOne', 'targetUserTwo', 'requestingUnit']);
        $emails = [];

        if ($clarification->targetUserOne?->email) {
            $emails[] = $clarification->targetUserOne->email;
        }
        if ($clarification->targetUserTwo?->email) {
            $emails[] = $clarification->targetUserTwo->email;
        }
        if (is_array($clarification->target_emails)) {
            foreach ($clarification->target_emails as $extra) {
                if (is_string($extra) && trim($extra) !== '') {
                    $emails[] = trim($extra);
                }
            }
        }
        if ($emails === [] && $clarification->requestingUnit?->pic_email) {
            $emails[] = $clarification->requestingUnit->pic_email;
        }

        return array_values(array_unique($emails));
    }
}
