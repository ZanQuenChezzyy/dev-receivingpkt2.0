<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SpPlanRolItem extends Model
{
    use HasFactory;

    protected $table = 'sp_plan_rol_items';

    protected $fillable = [
        'period_id',
        'material_code',
        'description',
        'mvt_type',
        'boh',
        'uom',
        'min_stock',
        'rop',
        'roq',
        'max_stock',
        'mrp_type',
        'abc_indicator',
        'purchasing_group',
        'material_group',
        'priority',
        'is_critical',
        'eca_status',
        'boo1_pr',
        'boo2_po',
        'qty_mmm',
        'qty_order_ror',
        'qty_order_combined',
        'draft_pr',
        'pr_date',
        'last_po',
        'last_po_price',
        'last_po_vendor',
        'currency',
        'rol_priority_label',
        'created_pr_number',
        'created_pr_at',
        'pic_name',
        'pic_user_id',
        'asset_note',
        'rotor_note',
        'remarks',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'boh' => 'decimal:4',
            'min_stock' => 'decimal:4',
            'rop' => 'decimal:4',
            'roq' => 'decimal:4',
            'max_stock' => 'decimal:4',
            'priority' => 'integer',
            'is_critical' => 'boolean',
            'boo1_pr' => 'decimal:4',
            'boo2_po' => 'decimal:4',
            'qty_mmm' => 'decimal:4',
            'qty_order_ror' => 'decimal:4',
            'qty_order_combined' => 'decimal:4',
            'pr_date' => 'date',
            'last_po_price' => 'decimal:2',
            'created_pr_at' => 'date',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(SpPlanRolPeriod::class, 'period_id');
    }

    public function picUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function liveWarehouseStocks(): HasMany
    {
        return $this->hasMany(SparepartStock::class, 'material_code_sap', 'material_code');
    }

    public function rotorEvaluation(): HasOne
    {
        return $this->hasOne(SpPlanRotorEvaluation::class, 'material_code', 'material_code');
    }

    public function assetNumbers(): HasMany
    {
        return $this->hasMany(SpPlanAssetNumber::class, 'material_code', 'material_code');
    }

    public function hasCreatedPr(): bool
    {
        return filled($this->created_pr_number);
    }
}
