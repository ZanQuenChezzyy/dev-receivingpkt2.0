<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpPlanRamonSnapshot extends Model
{
    use HasFactory;

    protected $table = 'sp_plan_ramon_snapshots';

    protected $fillable = [
        'period_year',
        'period_month',
        'as_of_date',
        'label',
        'is_active',
        'pr_lead_time_avg_days',
        'pr_sla_target_days',
        'pr_issued_monthly',
        'pr_issued_ytd',
        'pr_within_sla_pct',
        'material_service_monthly_pct',
        'material_service_ytd_pct',
        'material_service_target_pct',
        'balance_actual_billion',
        'balance_target_billion',
        'balance_d1_target_billion',
        'balance_realization_pct',
        'balance_decrease_billion',
        'balance_increase_billion',
        'non_stock_decrease_billion',
        'nd_decrease_billion',
        'shp_evaluated_items',
        'shp_total_items',
        'shp_v1_to_pd_count',
        'shp_v1_to_pd_saving_billion',
        'shp_pd_to_v1_count',
        'shp_pd_to_v1_value_billion',
        'shp_to_obsolete_count',
        'shp_to_obsolete_value_billion',
        'catalog_reviewed_items',
        'catalog_total_items',
        'catalog_final_items',
        'catalog_diff_items',
        'duplication_reviewed_items',
        'duplication_total_items',
        'historical_usage_matrix',
        'aging_reference_matrix',
        'sla_pr_series',
        'material_service_series',
        'npk_raw_materials',
        'critical_materials',
        'sack_inventory',
        'vendor_management',
        'receiving_sla_series',
        'procurement_centralization',
        'bod_instructions',
        'notes',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_year' => 'integer',
            'period_month' => 'integer',
            'as_of_date' => 'date',
            'is_active' => 'boolean',
            'pr_lead_time_avg_days' => 'decimal:2',
            'pr_sla_target_days' => 'decimal:2',
            'pr_issued_monthly' => 'integer',
            'pr_issued_ytd' => 'integer',
            'pr_within_sla_pct' => 'decimal:2',
            'material_service_monthly_pct' => 'decimal:2',
            'material_service_ytd_pct' => 'decimal:2',
            'material_service_target_pct' => 'decimal:2',
            'balance_actual_billion' => 'decimal:2',
            'balance_target_billion' => 'decimal:2',
            'balance_d1_target_billion' => 'decimal:2',
            'balance_realization_pct' => 'decimal:2',
            'balance_decrease_billion' => 'decimal:2',
            'balance_increase_billion' => 'decimal:2',
            'non_stock_decrease_billion' => 'decimal:2',
            'nd_decrease_billion' => 'decimal:2',
            'shp_evaluated_items' => 'integer',
            'shp_total_items' => 'integer',
            'shp_v1_to_pd_count' => 'integer',
            'shp_v1_to_pd_saving_billion' => 'decimal:2',
            'shp_pd_to_v1_count' => 'integer',
            'shp_pd_to_v1_value_billion' => 'decimal:2',
            'shp_to_obsolete_count' => 'integer',
            'shp_to_obsolete_value_billion' => 'decimal:2',
            'catalog_reviewed_items' => 'integer',
            'catalog_total_items' => 'integer',
            'catalog_final_items' => 'integer',
            'catalog_diff_items' => 'integer',
            'duplication_reviewed_items' => 'integer',
            'duplication_total_items' => 'integer',
            'historical_usage_matrix' => 'array',
            'aging_reference_matrix' => 'array',
            'sla_pr_series' => 'array',
            'material_service_series' => 'array',
            'npk_raw_materials' => 'array',
            'critical_materials' => 'array',
            'sack_inventory' => 'array',
            'vendor_management' => 'array',
            'receiving_sla_series' => 'array',
            'procurement_centralization' => 'array',
            'bod_instructions' => 'array',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function shpProgressPercentage(): float
    {
        if ($this->shp_total_items <= 0) {
            return 0.0;
        }

        return round(($this->shp_evaluated_items / $this->shp_total_items) * 100, 1);
    }

    public function catalogProgressPercentage(): float
    {
        if ($this->catalog_total_items <= 0) {
            return 0.0;
        }

        return round(($this->catalog_reviewed_items / $this->catalog_total_items) * 100, 1);
    }

    public function duplicationProgressPercentage(): float
    {
        if ($this->duplication_total_items <= 0) {
            return 0.0;
        }

        return round(($this->duplication_reviewed_items / $this->duplication_total_items) * 100, 1);
    }

    /**
     * Mengembalikan label periode yang bersih tanpa embel-embel "(Ramon D3 ...)".
     */
    public function displayLabel(): string
    {
        $cleaned = trim((string) preg_replace('/\s*\([^)]*ramon[^)]*\)/i', '', (string) $this->label));

        if ($cleaned !== '') {
            return $cleaned;
        }

        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $monthName = $months[(int) $this->period_month] ?? (string) $this->period_month;

        return trim($monthName.' '.$this->period_year);
    }
}
