<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WarehouseTransmittalItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'warehouse_transmittal_id',
        'warehouse_delivery_batch_item_id',
        'delivery_order_receipt_detail_id',
        'qty_sent',
        'qty_received',
        'qty_discrepancy',
        'receive_status',
        'assigned_bin_lokasi',
        'received_at',
        'received_by',
        'discrepancy_notes',
    ];

    protected $casts = [
        'qty_sent' => 'decimal:4',
        'qty_received' => 'decimal:4',
        'qty_discrepancy' => 'decimal:4',
        'received_at' => 'datetime',
    ];

    public function transmittal()
    {
        return $this->belongsTo(WarehouseTransmittal::class, 'warehouse_transmittal_id');
    }

    public function batchItem()
    {
        return $this->belongsTo(WarehouseDeliveryBatchItem::class, 'warehouse_delivery_batch_item_id');
    }

    public function detail()
    {
        return $this->belongsTo(DeliveryOrderReceiptDetail::class, 'delivery_order_receipt_detail_id');
    }

    public function receivedByUser()
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
