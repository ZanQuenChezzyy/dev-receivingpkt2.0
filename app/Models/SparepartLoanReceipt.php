<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SparepartLoanReceipt extends Model
{
    use HasFactory;

    public const STATUS_WAITING = 'menunggu_terima';

    public const STATUS_RECEIVED = 'diterima_gudang';

    public const STATUS_RETURNED = 'dikembalikan_user';

    public const STATUS_COMPLETED = 'selesai';

    protected $fillable = [
        'loan_no',
        'source_type',
        'delivery_order_receipt_id',
        'delivery_order_receipt_detail_id',
        'material_issue_id',
        'sparepart_warehouse_id',
        'material_code_sap',
        'description',
        'qty_borrowed',
        'qty_received_warehouse',
        'uom',
        'bin_lokasi',
        'borrower_name',
        'borrower_npk',
        'borrower_unit',
        'equipment_no',
        'handover_date',
        'return_due_date',
        'received_at',
        'completed_at',
        'status',
        'receiving_handed_by',
        'warehouse_received_by',
        'notes',
        'post_to_stock',
        'stock_posted',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty_borrowed' => 'decimal:4',
            'qty_received_warehouse' => 'decimal:4',
            'handover_date' => 'date',
            'return_due_date' => 'date',
            'received_at' => 'datetime',
            'completed_at' => 'datetime',
            'post_to_stock' => 'boolean',
            'stock_posted' => 'boolean',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(SparepartWarehouse::class, 'sparepart_warehouse_id');
    }

    public function receivingSender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiving_handed_by');
    }

    public function warehouseReceiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'warehouse_received_by');
    }

    public function materialIssue(): BelongsTo
    {
        return $this->belongsTo(MaterialIssue::class, 'material_issue_id');
    }
}
