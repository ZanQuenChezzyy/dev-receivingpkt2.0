<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanningOeRecord extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'planning_purchase_requisition_id',
        'planning_material_id',
        'kind',
        'pr_number',
        'is_draft',
        'source_label',
        'method',
        'material_code',
        'material_name',
        'purchasing_group',
        'quantity',
        'uom',
        'last_po_no',
        'last_po_price_idr',
        'last_po_date',
        'estimation_date',
        'eta_date',
        'cif_percent',
        'margin_percent',
        'n_years',
        'pv_factor',
        'calculated_unit_price_idr',
        'suggested_rounded_idr',
        'final_unit_price_idr',
        'total_oe_idr',
        'methanex_price_usd',
        'methanex_period',
        'usd_idr_rate',
        'margin_usd',
        'hedging_usd',
        'total_usd',
        'oe_per_mt_idr',
        'oe_per_kg_idr',
        'po_realization_no',
        'po_realization_date',
        'po_net_price_idr',
        'supply_status',
        'notes',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_draft' => 'boolean',
            'quantity' => 'float',
            'last_po_price_idr' => 'float',
            'last_po_date' => 'date',
            'estimation_date' => 'date',
            'eta_date' => 'date',
            'cif_percent' => 'float',
            'margin_percent' => 'float',
            'n_years' => 'float',
            'pv_factor' => 'float',
            'calculated_unit_price_idr' => 'float',
            'suggested_rounded_idr' => 'float',
            'final_unit_price_idr' => 'float',
            'total_oe_idr' => 'float',
            'methanex_price_usd' => 'float',
            'usd_idr_rate' => 'float',
            'margin_usd' => 'float',
            'hedging_usd' => 'float',
            'total_usd' => 'float',
            'oe_per_mt_idr' => 'float',
            'oe_per_kg_idr' => 'float',
            'po_realization_date' => 'date',
            'po_net_price_idr' => 'float',
        ];
    }

    /**
     * @return BelongsTo<PlanningPurchaseRequisition, $this>
     */
    public function purchaseRequisition(): BelongsTo
    {
        return $this->belongsTo(PlanningPurchaseRequisition::class, 'planning_purchase_requisition_id');
    }

    /**
     * @return BelongsTo<PlanningMaterial, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(PlanningMaterial::class, 'planning_material_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
