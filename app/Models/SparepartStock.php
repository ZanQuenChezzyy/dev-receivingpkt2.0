<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SparepartStock extends Model
{
    use HasFactory;

    protected $fillable = [
        'sparepart_warehouse_id',
        'material_code_sap',
        'description',
        'uom',
        'qty_boh',
        'qty_issued_total',
        'bin_lokasi',
        'old_stock_no',
        'sap_storage_label',
        'mrp_type',
        'abc_indicator',
        'min_reorder_point',
        'max_stock_level',
        'moving_avg_price',
        'last_issue_date',
        'last_receipt_date',
        'po_on_order_stock',
        'pr_open_quantity',
        'value_inventory',
        'purchasing_group',
        'mrp_controller',
        'material_type',
        'material_group',
        'plant',
        'lot_size',
        'valuation_type',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty_boh' => 'decimal:4',
            'qty_issued_total' => 'decimal:4',
            'min_reorder_point' => 'decimal:4',
            'max_stock_level' => 'decimal:4',
            'moving_avg_price' => 'decimal:2',
            'last_issue_date' => 'date',
            'last_receipt_date' => 'date',
            'po_on_order_stock' => 'decimal:4',
            'pr_open_quantity' => 'decimal:4',
            'value_inventory' => 'decimal:2',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(SparepartWarehouse::class, 'sparepart_warehouse_id');
    }

    public function stockCards(): HasMany
    {
        return $this->hasMany(SparepartStockCard::class);
    }

    public function scopeNegative(Builder $query): Builder
    {
        return $query->where('qty_boh', '<', 0);
    }

    public function scopeEmptyStock(Builder $query): Builder
    {
        return $query->where('qty_boh', '<=', 0);
    }

    public function scopeInGroup(Builder $query, string $groupCode): Builder
    {
        return $query->whereHas('warehouse', fn (Builder $q): Builder => $q->where('group_code', $groupCode));
    }
}
