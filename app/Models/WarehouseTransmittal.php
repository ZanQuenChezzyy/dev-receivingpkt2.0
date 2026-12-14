<?php

namespace App\Models;

use App\Services\BadgeMilestoneService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WarehouseTransmittal extends Model
{
    use HasFactory;

    protected $fillable = [
        'transmittal_no',
        'warehouse_destination_id',
        'tanggal',
        'created_by',
        'handover_status',
        'target_sparepart_warehouse_id',
        'dispatched_at',
        'received_at',
        'received_by',
        'handover_notes',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'dispatched_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::created(function (WarehouseTransmittal $transmittal): void {
            app(BadgeMilestoneService::class)->syncMilestonesForUsers([$transmittal->created_by]);
        });

        static::deleting(function (WarehouseTransmittal $transmittal) {
            foreach ($transmittal->items as $item) {
                if ($item->batchItem) {
                    $batch = $item->batchItem->batch;
                    $item->batchItem->update([
                        'status' => 'pending',
                        'warehouse_transmittal_id' => null,
                    ]);
                    $batch?->updateProgressStatus();

                    if ($item->batchItem->deliveryOrderReceiptDetail) {
                        $item->batchItem->deliveryOrderReceiptDetail->update([
                            'warehouse_destination_id' => null,
                        ]);
                    }
                }

                if ($item->detail) {
                    $item->detail->update([
                        'warehouse_destination_id' => null,
                    ]);
                }
            }

            foreach ($transmittal->batchItems as $batchItem) {
                $batch = $batchItem->batch;
                $batchItem->update([
                    'status' => 'pending',
                    'warehouse_transmittal_id' => null,
                ]);
                $batch?->updateProgressStatus();

                if ($batchItem->deliveryOrderReceiptDetail) {
                    $batchItem->deliveryOrderReceiptDetail->update([
                        'warehouse_destination_id' => null,
                    ]);
                }
            }
        });
    }

    public function destination()
    {
        return $this->belongsTo(WarehouseDestination::class, 'warehouse_destination_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(WarehouseTransmittalItem::class);
    }

    public function batchItems()
    {
        return $this->hasMany(WarehouseDeliveryBatchItem::class, 'warehouse_transmittal_id');
    }

    public function targetSparepartWarehouse()
    {
        return $this->belongsTo(SparepartWarehouse::class, 'target_sparepart_warehouse_id');
    }

    public function receivedByUser()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function sparepartReceipts()
    {
        return $this->hasMany(SparepartReceipt::class, 'warehouse_transmittal_id');
    }
}
