<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpPlanScpFund extends Model
{
    use HasFactory;

    protected $table = 'sp_plan_scp_funds';

    protected $fillable = [
        'plant_label',
        'fund_number',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
