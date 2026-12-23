<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpPlanRolPeriod extends Model
{
    use HasFactory;

    protected $table = 'sp_plan_rol_periods';

    protected $fillable = [
        'name',
        'snapshot_date',
        'target_rutin_per_pic',
        'target_ta_p4_per_pic',
        'is_active',
        'total_rol_count',
        'notes',
        'uploaded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'snapshot_date' => 'date',
            'target_rutin_per_pic' => 'integer',
            'target_ta_p4_per_pic' => 'integer',
            'is_active' => 'boolean',
            'total_rol_count' => 'integer',
        ];
    }

    public function rolItems(): HasMany
    {
        return $this->hasMany(SpPlanRolItem::class, 'period_id');
    }

    public function mmmRequests(): HasMany
    {
        return $this->hasMany(SpPlanMmmRequest::class, 'period_id');
    }

    public function picProgresses(): HasMany
    {
        return $this->hasMany(SpPlanPicProgress::class, 'period_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
