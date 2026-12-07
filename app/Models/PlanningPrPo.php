<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanningPrPo extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'planning_purchase_requisition_id',
        'purchase_order_issued_id',
        'po_number',
        'po_date',
        'vendor_name',
        'material_code',
        'quantity',
        'uom',
        'amount_idr',
        'eta_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'po_date' => 'date',
            'eta_date' => 'date',
            'quantity' => 'float',
            'amount_idr' => 'float',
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
     * @return BelongsTo<PurchaseOrderIssued, $this>
     */
    public function purchaseOrderIssued(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderIssued::class, 'purchase_order_issued_id');
    }
}
