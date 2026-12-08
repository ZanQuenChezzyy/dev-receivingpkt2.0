<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanningTkdnForm extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'form_number',
        'sequence_year',
        'sequence_no',
        'form_date',
        'planning_purchase_requisition_id',
        'pr_number',
        'procurement_name',
        'requesting_unit_name',
        'estimated_need_label',
        'total_value_idr',
        'items_json',
        'notes',
        'pdf_path',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence_year' => 'integer',
            'sequence_no' => 'integer',
            'form_date' => 'date',
            'total_value_idr' => 'float',
            'items_json' => 'array',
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
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
