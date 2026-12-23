<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpPlanAssetNumber extends Model
{
    use HasFactory;

    protected $table = 'sp_plan_asset_numbers';

    protected $fillable = [
        'material_code',
        'description',
        'dof_letter_number',
        'mrp_type',
        'abc_indicator',
        'purchasing_group',
        'asset_number',
        'used_asset_number',
        'created_pr_number',
        'pic_name',
        'status_note',
        'is_used',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_used' => 'boolean',
        ];
    }
}
