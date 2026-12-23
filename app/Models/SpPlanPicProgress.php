<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpPlanPicProgress extends Model
{
    use HasFactory;

    protected $table = 'sp_plan_pic_progresses';

    protected $fillable = [
        'period_id',
        'period_label',
        'period_date',
        'pic_name',
        'user_id',
        'target_rutin',
        'realisasi_rutin',
        'target_ta_p4',
        'realisasi_ta_p4',
        'total_realisasi',
        'target_akumulasi',
        'kekurangan_akhir',
        'total_rol_snapshot',
        'sisa_rol',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_date' => 'date',
            'target_rutin' => 'integer',
            'realisasi_rutin' => 'integer',
            'target_ta_p4' => 'integer',
            'realisasi_ta_p4' => 'integer',
            'total_realisasi' => 'integer',
            'target_akumulasi' => 'integer',
            'kekurangan_akhir' => 'integer',
            'total_rol_snapshot' => 'integer',
            'sisa_rol' => 'integer',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(SpPlanRolPeriod::class, 'period_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
