<?php

namespace App\Models;

use App\Enums\PlanningCommodityGroup;
use Database\Factories\PlanningMaterialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'material_code',
    'name',
    'commodity_group',
    'material_group',
    'purchasing_group',
    'uom',
    'is_import',
    'boh',
    'boo',
    'qc_qty',
    'monthly_usage',
    'min_stock',
    'safety_stock',
    'rop',
    'max_stock',
    'delivery_time_days',
    'total_lead_time_days',
    'planned_pr_date',
    'manufacturer',
    'packaging_label',
    'spec_reference',
    'spec_json',
    'requirement_flags',
    'own_requirement_text',
    'last_oe_format',
    'market_or_contract_price_usd',
    'bi_exchange_rate',
    'cif_cost_percent',
    'discount_rate_percent',
    'specification_text',
    'pr_text_template',
    'pic_user_id',
    'last_stock_synced_at',
    'notes',
])]
class PlanningMaterial extends Model
{
    /** @use HasFactory<PlanningMaterialFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'commodity_group' => PlanningCommodityGroup::class,
            'is_import' => 'boolean',
            'boh' => 'float',
            'boo' => 'float',
            'qc_qty' => 'float',
            'monthly_usage' => 'float',
            'min_stock' => 'float',
            'safety_stock' => 'float',
            'rop' => 'float',
            'max_stock' => 'float',
            'delivery_time_days' => 'integer',
            'total_lead_time_days' => 'integer',
            'planned_pr_date' => 'date',
            'spec_json' => 'array',
            'requirement_flags' => 'array',
            'market_or_contract_price_usd' => 'float',
            'bi_exchange_rate' => 'float',
            'cif_cost_percent' => 'float',
            'discount_rate_percent' => 'float',
            'last_stock_synced_at' => 'datetime',
        ];
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function purchaseRequisitions(): BelongsToMany
    {
        return $this->belongsToMany(
            PlanningPurchaseRequisition::class,
            'planning_pr_items',
            'planning_material_id',
            'planning_purchase_requisition_id'
        )->withPivot(['quantity', 'uom', 'unit_price_idr', 'subtotal_idr']);
    }

    /**
     * @return HasMany<PlanningOeRecord, $this>
     */
    public function oeRecords(): HasMany
    {
        return $this->hasMany(PlanningOeRecord::class, 'planning_material_id');
    }

    /**
     * Status 5 tingkat ala Pusat PR Bahan Kimia berbasis Rencana PR Terbit & PR/PO berjalan:
     * - pr: Sudah ada PR/PO aktif (atau BOO > 0)
     * - urgent: Rencana PR terbit sudah lewat (<= 0 hari) atau BOH+BOO < ROP
     * - soon: Rencana PR terbit <= 30 hari lagi
     * - ok: Rencana PR terbit > 30 hari lagi (atau BOH >= ROP)
     * - cek: Belum ada tanggal rencana PR maupun parameter ROP
     *
     * @return array{key: 'urgent'|'soon'|'pr'|'ok'|'cek', label: string, tone: string, reason: string}
     */
    public function chemicalPlanStatus(bool $hasActivePrOrPo = false, ?Carbon $referenceDate = null): array
    {
        if ($hasActivePrOrPo || (float) $this->boo > 0) {
            return [
                'key' => 'pr',
                'label' => 'Sudah ada PR/PO',
                'tone' => 'info',
                'reason' => 'Terdapat PR atau PO aktif (BOO '.number_format((float) $this->boo, 0, ',', '.')." {$this->uom}).",
            ];
        }

        if ($this->planned_pr_date instanceof Carbon) {
            $today = ($referenceDate ? $referenceDate->copy() : now())->startOfDay();
            $days = (int) $today->diffInDays($this->planned_pr_date->copy()->startOfDay(), false);

            if ($days <= 0) {
                return [
                    'key' => 'urgent',
                    'label' => 'Segera buat PR',
                    'tone' => 'danger',
                    'reason' => 'Rencana PR terbit '.$this->planned_pr_date->translatedFormat('d M Y').' sudah lewat dan belum ada PR.',
                ];
            }

            if ($days <= 30) {
                return [
                    'key' => 'soon',
                    'label' => 'Siapkan PR',
                    'tone' => 'warning',
                    'reason' => 'Rencana PR terbit '.$this->planned_pr_date->translatedFormat('d M Y')." ({$days} hari lagi).",
                ];
            }

            return [
                'key' => 'ok',
                'label' => 'Stok aman',
                'tone' => 'success',
                'reason' => 'Rencana PR terbit '.$this->planned_pr_date->translatedFormat('d M Y')." ({$days} hari lagi).",
            ];
        }

        if ((float) $this->rop > 0) {
            if ($this->needsNewPr()) {
                return [
                    'key' => 'urgent',
                    'label' => 'Segera buat PR',
                    'tone' => 'danger',
                    'reason' => 'BOH + BOO di bawah ROP dan belum ada PR aktif.',
                ];
            }

            return [
                'key' => 'ok',
                'label' => 'Stok aman',
                'tone' => 'success',
                'reason' => 'Stok saat ini berada di atas batas ROP.',
            ];
        }

        return [
            'key' => 'cek',
            'label' => 'Cek manual',
            'tone' => 'gray',
            'reason' => 'Rencana PR terbit dan batas ROP belum diisi. Lengkapi parameter stok atau impor data.',
        ];
    }

    /**
     * Total stok fisik gudang ditambah pesanan PR/PO yang masih berjalan (BOH + BOO).
     */
    public function booh(): float
    {
        return max(0.0, (float) $this->boh + (float) $this->boo);
    }

    /**
     * Evaluasi level stok tiga warna:
     * - red: BOH + BOO < ROP (Perlu PR baru)
     * - amber: BOH < ROP tetapi BOH + BOO >= ROP (Tertutup PR/PO aktif)
     * - green: BOH >= ROP atau ROP belum ditetapkan
     */
    public function stockLevel(): string
    {
        $rop = (float) $this->rop;
        $boh = (float) $this->boh;
        $booh = $this->booh();

        if ($rop <= 0) {
            if ((float) $this->safety_stock > 0 && $booh < (float) $this->safety_stock) {
                return 'red';
            }

            return 'green';
        }

        if ($booh < $rop) {
            return 'red';
        }

        if ($boh < $rop) {
            return 'amber';
        }

        return 'green';
    }

    public function stockLevelLabel(): string
    {
        return match ($this->stockLevel()) {
            'red' => 'Perlu PR Baru',
            'amber' => 'Di Bawah ROP (Tertutup PR/PO)',
            default => 'Aman',
        };
    }

    public function needsNewPr(): bool
    {
        return $this->stockLevel() === 'red';
    }

    public function monthsOfCoverageBoh(): ?float
    {
        $usage = (float) $this->monthly_usage;
        if ($usage <= 0) {
            return null;
        }

        return round((float) $this->boh / $usage, 1);
    }

    /**
     * Estimasi tanggal stok habis jika hanya mengandalkan BOH saat ini (h1).
     */
    public function estimatedDepletionDateBoh(?Carbon $referenceDate = null): ?Carbon
    {
        $usage = (float) $this->monthly_usage;
        if ($usage <= 0) {
            return null;
        }

        $dailyUsage = $usage / 30.0;
        $days = (int) floor(max(0.0, (float) $this->boh) / $dailyUsage);

        return ($referenceDate ?? now())->copy()->startOfDay()->addDays($days);
    }

    /**
     * Estimasi tanggal stok habis setelah memperhitungkan kedatangan PR/PO aktif (BOOH / h2).
     */
    public function estimatedDepletionDateBooh(?Carbon $referenceDate = null): ?Carbon
    {
        $usage = (float) $this->monthly_usage;
        if ($usage <= 0) {
            return null;
        }

        $dailyUsage = $usage / 30.0;
        $days = (int) floor($this->booh() / $dailyUsage);

        return ($referenceDate ?? now())->copy()->startOfDay()->addDays($days);
    }
}
