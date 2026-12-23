<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpPlanRotorEvaluation extends Model
{
    use HasFactory;

    protected $table = 'sp_plan_rotor_evaluations';

    protected $fillable = [
        'row_no',
        'material_code',
        'description',
        'boh',
        'uom',
        'rop',
        'max_stock',
        'mrp_type',
        'abc_indicator',
        'purchasing_group',
        'recommendation_note',
        'additional_note',
        'user_confirmation',
        'conclusion',
        'letter_number',
        'source_updated_label',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'row_no' => 'integer',
            'boh' => 'decimal:4',
            'rop' => 'decimal:4',
            'max_stock' => 'decimal:4',
        ];
    }
}
