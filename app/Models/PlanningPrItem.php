<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanningPrItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'planning_purchase_requisition_id',
        'planning_material_id',
        'material_code',
        'material_name',
        'quantity',
        'uom',
        'unit_price_idr',
        'subtotal_idr',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'unit_price_idr' => 'float',
            'subtotal_idr' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $item): void {
            if ((float) $item->subtotal_idr <= 0 && (float) $item->quantity > 0 && (float) $item->unit_price_idr > 0) {
                $item->subtotal_idr = round((float) $item->quantity * (float) $item->unit_price_idr, 2);
            }
        });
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
    public function planningMaterial(): BelongsTo
    {
        return $this->belongsTo(PlanningMaterial::class, 'planning_material_id');
    }
}
