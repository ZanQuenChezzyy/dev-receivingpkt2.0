<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class PlanningTaxRate extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'period_start',
        'period_end',
        'usd_rate',
        'eur_rate',
        'jpy_rate',
        'sgd_rate',
        'source_note',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'usd_rate' => 'float',
            'eur_rate' => 'float',
            'jpy_rate' => 'float',
            'sgd_rate' => 'float',
        ];
    }

    public static function latestActive(): ?self
    {
        return self::query()->orderByDesc('period_end')->orderByDesc('id')->first();
    }

    public function isValidForDate(?Carbon $date = null): bool
    {
        if (! $this->period_start instanceof Carbon || ! $this->period_end instanceof Carbon) {
            return false;
        }

        $target = ($date ? $date->copy() : now())->startOfDay();

        return $target->betweenIncluded(
            $this->period_start->copy()->startOfDay(),
            $this->period_end->copy()->startOfDay(),
        );
    }
}
