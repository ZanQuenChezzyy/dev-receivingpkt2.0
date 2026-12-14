<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SparepartWarehouse extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_code',
        'group_name',
        'storage_location',
        'name',
        'warehouse_destination_id',
        'pic_id',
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

    public function warehouseDestination(): BelongsTo
    {
        return $this->belongsTo(WarehouseDestination::class);
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(SparepartStock::class);
    }

    public function stockCards(): HasMany
    {
        return $this->hasMany(SparepartStockCard::class);
    }

    public function displayLabel(): string
    {
        return "{$this->storage_location} — {$this->name} ({$this->group_name})";
    }
}
