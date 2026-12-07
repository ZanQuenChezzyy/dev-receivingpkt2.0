<?php

namespace App\Models;

use App\Enums\PlanningCommodityGroup;
use Database\Factories\PlanningMaterialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
