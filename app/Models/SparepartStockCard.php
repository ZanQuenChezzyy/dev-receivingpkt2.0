<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SparepartStockCard extends Model
{
    use HasFactory;

    public const MOVEMENT_IN = 'in';

    public const MOVEMENT_OUT = 'out';

    public const MOVEMENT_ADJUSTMENT = 'adjustment';

    public const MOVEMENT_LOAN_IN = 'loan_in';

    public const MOVEMENT_LOAN_OUT = 'loan_out';

    protected $fillable = [
        'sparepart_warehouse_id',
        'sparepart_stock_id',
        'transaction_date',
        'material_code_sap',
        'description',
        'reference_no',
        'movement_type',
        'qty_in',
        'qty_out',
        'sisa_stok',
        'is_negative_stock',
        'source_type',
        'source_id',
        'notes',
        'created_by',
        'import_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'transaction_date' => 'datetime',
            'qty_in' => 'decimal:4',
            'qty_out' => 'decimal:4',
            'sisa_stok' => 'decimal:4',
            'is_negative_stock' => 'boolean',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(SparepartWarehouse::class, 'sparepart_warehouse_id');
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(SparepartStock::class, 'sparepart_stock_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
