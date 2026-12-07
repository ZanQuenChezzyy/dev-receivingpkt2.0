<?php

namespace App\Models;

use App\Services\OwnerEstimateCalculatorService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanningPurchaseRequisition extends Model
{
    use HasFactory;

    /**
     * Label baku untuk 8 tahap Pusat PR Perencanaan Non-Sparepart & Jasa.
     *
     * @var array<int, string>
     */
    public const STAGE_LABELS = [
        1 => '1. Kebutuhan Masuk',
        2 => '2. Draft PR + OE',
        3 => '3. Review',
        4 => '4. Persetujuan AVP',
        5 => '5. VP, PR Rilis',
        6 => '6. Klarifikasi',
        7 => '7. Pengadaan',
        8 => '8. PO dan Kedatangan',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'source_type' => 'stock_rop',
        'procurement_channel' => 'PKT',
        'commodity_group' => 'chemical_methanol',
        'current_stage' => 2,
        'status' => 'Draft',
        'is_on_hold' => false,
        'oe_format' => 'cif_pv',
        'total_oe_idr' => 0,
        'requires_tkdn' => false,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'pr_number',
        'title',
        'source_type',
        'procurement_channel',
        'commodity_group',
        'material_group',
        'purchasing_group',
        'current_stage',
        'status',
        'is_on_hold',
        'hold_reason',
        'oe_format',
        'total_oe_idr',
        'requires_tkdn',
        'target_eta_date',
        'pr_date',
        'specification_text',
        'pr_sap_text',
        'sap_pr_print_path',
        'pic_user_id',
        'reviewed_by',
        'reviewed_at',
        'approved_avp_by',
        'approved_avp_at',
        'released_vp_by',
        'released_vp_at',
        'updated_by',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'current_stage' => 'integer',
            'is_on_hold' => 'boolean',
            'total_oe_idr' => 'float',
            'requires_tkdn' => 'boolean',
            'target_eta_date' => 'date',
            'pr_date' => 'date',
            'reviewed_at' => 'datetime',
            'approved_avp_at' => 'datetime',
            'released_vp_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<PlanningPrItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PlanningPrItem::class, 'planning_purchase_requisition_id');
    }

    /**
     * @return HasMany<PlanningPrPo, $this>
     */
    public function pos(): HasMany
    {
        return $this->hasMany(PlanningPrPo::class, 'planning_purchase_requisition_id');
    }

    /**
     * @return HasMany<PlanningPrDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(PlanningPrDocument::class, 'planning_purchase_requisition_id');
    }

    /**
     * @return HasMany<PlanningPrHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(PlanningPrHistory::class, 'planning_purchase_requisition_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function avpApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_avp_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function vpReleaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_vp_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Menghitung ulang total nilai OE PR dari seluruh item material dan memperbarui status wajib TKDN (> Rp1 Miliar).
     */
    public function recalculateTotals(): self
    {
        $items = $this->items()->get();
        $total = 0.0;

        foreach ($items as $item) {
            $subtotal = (float) $item->subtotal_idr;
            if ($subtotal <= 0 && (float) $item->quantity > 0 && (float) $item->unit_price_idr > 0) {
                $subtotal = round((float) $item->quantity * (float) $item->unit_price_idr, 2);
                $item->update(['subtotal_idr' => $subtotal]);
            }

            $total += $subtotal;
        }

        $roundedTotal = round($total, 2);

        $this->forceFill([
            'total_oe_idr' => $roundedTotal,
            'requires_tkdn' => $roundedTotal > OwnerEstimateCalculatorService::TKDN_THRESHOLD_IDR,
        ])->save();

        return $this;
    }

    /**
     * Menentukan apakah PR masih dapat diubah langsung oleh Drafter (dikunci setelah masuk tahap Review/AVP/VP).
     */
    public function isEditableByDrafter(): bool
    {
        return ! $this->is_on_hold && in_array((int) $this->current_stage, [1, 2], true);
    }

    /**
     * Memeriksa apakah Teks PR SAP masih memiliki penanda [ISI] yang belum dilengkapi.
     */
    public function hasUnfilledSapPlaceholders(): bool
    {
        return str_contains((string) $this->pr_sap_text, '[ISI]');
    }

    public function stageLabel(): string
    {
        return self::STAGE_LABELS[(int) $this->current_stage] ?? ('Tahap '.$this->current_stage);
    }

    public function folderIdentifier(): string
    {
        $cleanPr = trim((string) $this->pr_number);

        return $cleanPr !== '' ? $cleanPr : ('DRAFT-'.$this->id);
    }
}
