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
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty_boh' => 'decimal:4',
            'qty_issued_total' => 'decimal:4',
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
