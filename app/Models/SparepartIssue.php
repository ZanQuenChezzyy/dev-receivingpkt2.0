<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SparepartIssue extends Model
{
    use HasFactory;

    public const TYPE_RUTIN = 'rutin';

    public const TYPE_TA = 'ta';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING_INSPECTION = 'pending_inspection';

    public const STATUS_ISSUED = 'issued';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'mir_number',
        'issue_type',
        'sparepart_warehouse_id',
        'reservation_no',
        'inspect_reservasi',
        'inspect_reservasi_at',
        'inspect_reservasi_by',
        'inspect_ci',
        'inspect_ci_at',
        'inspect_ci_by',
        'status',
        'has_negative_stock_override',
        'requester_npk',
        'requester_name',
        'unit_kerja',
        'no_hp',
        'equipment_no',
        'pabrik',
        'area',
        'planner_name',
        'requester_signature',
        'issuer_signature',
        'requested_at',
        'issued_at',
        'notes',
        'created_by',
        'import_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inspect_reservasi' => 'boolean',
            'inspect_reservasi_at' => 'datetime',
            'inspect_ci' => 'boolean',
            'inspect_ci_at' => 'datetime',
            'has_negative_stock_override' => 'boolean',
            'requested_at' => 'datetime',
            'issued_at' => 'datetime',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(SparepartWarehouse::class, 'sparepart_warehouse_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SparepartIssueItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reservasiInspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspect_reservasi_by');
    }

    public function ciInspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspect_ci_by');
    }
}
