<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SparepartReceipt extends Model
{
    use HasFactory;

    protected $fillable = [
        'sparepart_warehouse_id',
        'warehouse_transmittal_id',
        'warehouse_transmittal_item_id',
        'inspection_date',
        'po_number',
        'document_no',
        'material_code_sap',
        'description',
        'qty_sent',
        'qty_received',
        'qty_discrepancy',
        'uom',
        'location',
        'document_received_date',
        'final_post_date',
        'status',
        'notes',
        'received_by',
        'import_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inspection_date' => 'date',
            'document_received_date' => 'date',
            'final_post_date' => 'date',
            'qty_sent' => 'decimal:4',
            'qty_received' => 'decimal:4',
            'qty_discrepancy' => 'decimal:4',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(SparepartWarehouse::class, 'sparepart_warehouse_id');
    }

    public function transmittal(): BelongsTo
    {
        return $this->belongsTo(WarehouseTransmittal::class, 'warehouse_transmittal_id');
    }

    public function transmittalItem(): BelongsTo
    {
        return $this->belongsTo(WarehouseTransmittalItem::class, 'warehouse_transmittal_item_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
