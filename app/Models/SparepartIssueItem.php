<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SparepartIssueItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sparepart_issue_id',
        'sparepart_stock_id',
        'material_code_sap',
        'description',
        'uom',
        'qty_requested',
        'qty_issued',
        'boh_before',
        'boh_after',
        'is_negative_stock_override',
        'bin_lokasi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty_requested' => 'decimal:4',
            'qty_issued' => 'decimal:4',
            'boh_before' => 'decimal:4',
            'boh_after' => 'decimal:4',
            'is_negative_stock_override' => 'boolean',
        ];
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(SparepartIssue::class, 'sparepart_issue_id');
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(SparepartStock::class, 'sparepart_stock_id');
    }
}
