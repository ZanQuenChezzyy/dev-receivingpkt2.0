<?php

namespace App\Models;

use App\Services\BadgeMilestoneService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class MaterialIssue extends Model
{
    use HasFactory;

    protected $fillable = [
        'jenis_mir',
        'image_path',
        'po_number',
        'delivery_order_receipt_id',
        'mir_number',
        'tanggal',
        'purchase_order_issued_id',
        'no_hp',
        'no_reservasi',
        'departemen',
        'bagian',
        'no_jor_wo',
        'digunakan_untuk',
        'no_alat',
        'kode_biaya',
        'diminta_oleh',
        'npk',
        'diminta_signature',
        'disetujui_oleh',
        'disetujui_npk',
        'disetujui_signature',
        'diketahui_oleh',
        'diserahkan_oleh',
        'diserahkan_npk',
        'diserahkan_signature',
        'diterima_oleh',
        'created_by',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function purchaseOrderIssued()
    {
        return $this->belongsTo(PurchaseOrderIssued::class);
    }

    public function materialIssueDetails()
    {
        return $this->hasMany(MaterialIssueDetail::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->created_by) && Auth::check()) {
                $model->created_by = Auth::id();
            }

            if (empty($model->mir_number) && $model->jenis_mir === 'digital') {
                $month = date('Ym');
                $lastRecord = self::where('mir_number', 'LIKE', "MIR/{$month}/%")->orderBy('id', 'desc')->first();
                $nextId = 1;
                if ($lastRecord) {
                    $parts = explode('/', $lastRecord->mir_number);
                    $nextId = (int) end($parts) + 1;
                }
                $model->mir_number = "MIR/{$month}/".str_pad($nextId, 4, '0', STR_PAD_LEFT);
            }
        });

        static::created(function (MaterialIssue $materialIssue): void {
            app(BadgeMilestoneService::class)->syncMilestonesForUsers([$materialIssue->created_by]);
        });
    }

    public function deliveryOrderReceipt()
    {
        return $this->belongsTo(DeliveryOrderReceipt::class);
    }
}
