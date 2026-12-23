<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpPlanMmmRequest extends Model
{
    use HasFactory;

    protected $table = 'sp_plan_mmm_requests';

    protected $fillable = [
        'period_id',
        'row_no',
        'material_code',
        'description',
        'purchasing_group',
        'material_group',
        'requirement_qty',
        'uom',
        'plant_name',
        'wo_number',
        'validity_status',
        'priority',
        'pr_po_number',
        'pic_name',
        'remarks',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'row_no' => 'integer',
            'requirement_qty' => 'decimal:4',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(SpPlanRolPeriod::class, 'period_id');
    }
}
