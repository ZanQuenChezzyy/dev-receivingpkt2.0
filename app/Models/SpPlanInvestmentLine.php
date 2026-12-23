<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpPlanInvestmentLine extends Model
{
    use HasFactory;

    protected $table = 'sp_plan_investment_lines';

    protected $fillable = [
        'investment_item_id',
        'line_index',
        'mr_sr_number',
        'sent_to_ppbj_at',
        'verified_ppbj_at',
        'procurex_number',
        'submitted_procurex_at',
        'sent_to_pi_at',
        'pr_number',
        'pr_oe_value',
        'sent_to_daan_pkt_at',
        'po_number',
        'po_value_excl_ppn',
        'line_status',
        'line_update',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'line_index' => 'integer',
            'pr_oe_value' => 'decimal:2',
            'po_value_excl_ppn' => 'decimal:2',
        ];
    }

    public function investmentItem(): BelongsTo
    {
        return $this->belongsTo(SpPlanInvestmentItem::class, 'investment_item_id');
    }
}
