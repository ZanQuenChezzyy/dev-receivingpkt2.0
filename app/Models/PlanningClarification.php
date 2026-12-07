<?php

namespace App\Models;

use App\Services\PortalAccessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class PlanningClarification extends Model
{
    use HasFactory;

    /**
     * Label baku untuk 9 langkah alur Klarifikasi User Departemen PP&P.
     *
     * @var array<int, string>
     */
    public const STEP_LABELS = [
        1 => '1. Terima Email & Pilih User Tujuan (Admin Surat)',
        2 => '2. Tanda Tangan AVP',
        3 => '3. Kirim Email ke User Departemen (Zimbra)',
        4 => '4. Jawaban User Departemen',
        5 => '5. Kesimpulan Reviewer',
        6 => '6. Proses di SAP (Drafter)',
        7 => '7. Pemeriksaan Perubahan PR SAP (Reviewer)',
        8 => '8. Paraf AVP',
        9 => '9. PDF Bertanda Tangan & Kirim Balik Pengadaan',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_eta_only_change' => false,
        'has_sap_change' => false,
        'current_step' => 1,
        'status' => 'Diterima Admin Surat',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'reference_no',
        'planning_purchase_requisition_id',
        'pr_number',
        'mr_sr_number',
        'subject',
        'question_notes',
        'procurement_sender_email',
        'requesting_unit_id',
        'target_user_id_1',
        'target_user_id_2',
        'target_emails',
        'is_eta_only_change',
        'has_sap_change',
        'current_step',
        'status',
        'due_date',
        'user_response',
        'responded_by',
        'responded_at',
        'reviewer_conclusion',
        'reviewed_by',
        'reviewed_at',
        'drafter_sap_notes',
        'sap_processed_by',
        'sap_processed_at',
        'sap_check_notes',
        'sap_checked_by',
        'sap_checked_at',
        'avp_signed_by',
        'avp_signed_at',
        'avp_initialed_by',
        'avp_initialed_at',
        'outgoing_pdf_path',
        'signed_pdf_path',
        'email_dispatch_status',
        'last_zimbra_message_id',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_emails' => 'array',
            'is_eta_only_change' => 'boolean',
            'has_sap_change' => 'boolean',
            'current_step' => 'integer',
            'due_date' => 'date',
            'responded_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'sap_processed_at' => 'datetime',
            'sap_checked_at' => 'datetime',
            'avp_signed_at' => 'datetime',
            'avp_initialed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Scope isolasi data Lapisan 5 untuk User Departemen (hanya melihat klarifikasi unitnya / yang ditujukan langsung kepadanya).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleToDepartmentUser(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(PortalAccessService::PLANNING_NON_SP_ROLES)) {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($user): void {
            $sub->where('target_user_id_1', $user->id)
                ->orWhere('target_user_id_2', $user->id);

            if ($user->requesting_unit_id !== null) {
                $sub->orWhere('requesting_unit_id', $user->requesting_unit_id);
            }
        });
    }

    /**
     * Mencatat jawaban klarifikasi dari User Departemen (Langkah 4 -> Langkah 5 Kesimpulan Reviewer).
     */
    public function recordDepartmentResponse(User $user, string $response): self
    {
        $this->forceFill([
            'user_response' => trim($response),
            'responded_by' => $user->id,
            'responded_at' => now(),
            'current_step' => 5,
            'status' => 'Menunggu Kesimpulan Reviewer',
        ])->save();

        return $this;
    }

    public function stageLabel(): string
    {
        return self::STEP_LABELS[(int) $this->current_step] ?? ('Langkah '.$this->current_step);
    }

    public function overdueDays(?Carbon $referenceDate = null): int
    {
        if ($this->completed_at !== null || $this->status === 'Selesai' || ! $this->due_date instanceof Carbon) {
            return 0;
        }

        $today = ($referenceDate ? $referenceDate->copy() : Carbon::now())->startOfDay();
        $due = $this->due_date->copy()->startOfDay();

        if ($today->lessThanOrEqualTo($due)) {
            return 0;
        }

        return (int) $due->diffInDays($today);
    }

    /**
     * @return BelongsTo<PlanningPurchaseRequisition, $this>
     */
    public function purchaseRequisition(): BelongsTo
    {
        return $this->belongsTo(PlanningPurchaseRequisition::class, 'planning_purchase_requisition_id');
    }

    /**
     * @return BelongsTo<RequestingUnit, $this>
     */
    public function requestingUnit(): BelongsTo
    {
        return $this->belongsTo(RequestingUnit::class, 'requesting_unit_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function targetUserOne(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id_1');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function targetUserTwo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id_2');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function avpSigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'avp_signed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function avpInitialer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'avp_initialed_by');
    }

    /**
     * @return HasMany<PlanningClarificationLetter, $this>
     */
    public function letters(): HasMany
    {
        return $this->hasMany(PlanningClarificationLetter::class, 'planning_clarification_id');
    }
}
