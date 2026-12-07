<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanningMrSrRequest extends Model
{
    use HasFactory;

    /**
     * Status standar monitoring MR/SR dan PR Sentralisasi PI.
     *
     * @var array<string, string>
     */
    public const STATUS_OPTIONS = [
        'IN PROGRESS' => 'IN PROGRESS',
        'HOLD' => 'HOLD',
        'PROCUREX' => 'PROCUREX',
        'PR-U' => 'PR-U (Sentralisasi PI)',
        'OK' => 'OK',
        'REALISASI' => 'REALISASI',
        'REJECT / BATAL' => 'REJECT / BATAL',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'request_type' => 'MR',
        'is_routine_service' => false,
        'is_pi_centralized' => false,
        'commodity_group' => 'chemical_methanol',
        'status' => 'IN PROGRESS',
        'estimated_value_idr' => 0,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'no_mr_sr',
        'title',
        'request_type',
        'is_routine_service',
        'is_pi_centralized',
        'commodity_group',
        'status',
        'requesting_unit_id',
        'received_at_ppbj',
        'estimated_value_idr',
        'pic_user_id',
        'registered_by',
        'planning_purchase_requisition_id',
        'folder_attachment_path',
        'rejection_reason',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_routine_service' => 'boolean',
            'is_pi_centralized' => 'boolean',
            'received_at_ppbj' => 'date',
            'estimated_value_idr' => 'float',
        ];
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
    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    /**
     * @return BelongsTo<PlanningPurchaseRequisition, $this>
     */
    public function purchaseRequisition(): BelongsTo
    {
        return $this->belongsTo(PlanningPurchaseRequisition::class, 'planning_purchase_requisition_id');
    }
}
