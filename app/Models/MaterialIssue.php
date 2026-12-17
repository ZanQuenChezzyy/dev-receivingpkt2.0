<?php

namespace App\Models;

use App\Services\BadgeMilestoneService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MaterialIssue extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    protected $fillable = [
        'jenis_mir',
        'status',
        'image_path',
        'po_number',
        'delivery_order_receipt_id',
        'mir_number',
        'draft_code',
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
        'draft_payload',
        'draft_saved_at',
        'created_by',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'draft_payload' => 'array',
        'draft_saved_at' => 'datetime',
    ];

    public function isDraft(): bool
    {
        return ($this->status ?? self::STATUS_SUBMITTED) === self::STATUS_DRAFT;
    }

    public function scopeDrafts(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    public function scopeSubmitted(Builder $query): Builder
    {
        return $query->where(function (Builder $sub): void {
            $sub->whereNull('status')
                ->orWhere('status', '!=', self::STATUS_DRAFT);
        });
    }

    public static function generateDraftCode(): string
    {
        do {
            $code = 'DRF-MIR-'.date('Ymd').'-'.Str::upper(Str::random(4));
        } while (self::where('draft_code', $code)->exists());

        return $code;
    }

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

            if (empty($model->status) && Schema::hasColumn($model->getTable(), 'status')) {
                $model->status = self::STATUS_SUBMITTED;
            }

            if ($model->status === self::STATUS_DRAFT) {
                if (empty($model->draft_code) && Schema::hasColumn($model->getTable(), 'draft_code')) {
                    $model->draft_code = self::generateDraftCode();
                }

                return;
            }

            if (empty($model->mir_number) && ($model->jenis_mir ?? 'digital') === 'digital') {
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
            if (! $materialIssue->isDraft() && ! empty($materialIssue->created_by)) {
                app(BadgeMilestoneService::class)->syncMilestonesForUsers([$materialIssue->created_by]);
            }
        });
    }

    public function deliveryOrderReceipt()
    {
        return $this->belongsTo(DeliveryOrderReceipt::class);
    }
}
