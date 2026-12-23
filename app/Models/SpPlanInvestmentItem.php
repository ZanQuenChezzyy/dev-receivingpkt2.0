<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpPlanInvestmentItem extends Model
{
    use HasFactory;

    protected $table = 'sp_plan_investment_items';

    public const STATUS_INTERNAL_OPTIONS = [
        'Belum Submit MR/SR' => 'Belum Submit MR/SR',
        'Proses Penerbitan PR' => 'Proses Penerbitan PR',
        'Proses Tender (belum PO)' => 'Proses Tender (belum PO)',
        'Expediting (PO Barang)' => 'Expediting (PO Barang)',
        'I/p Pekerjaan (PO Jasa)' => 'I/p Pekerjaan (PO Jasa)',
        'GRS/SA' => 'GRS/SA',
        'Batal/Tunda' => 'Batal/Tunda',
    ];

    public const STATUS_RAMON_OPTIONS = [
        '1. PROSES MR/SR' => '1. PROSES MR/SR',
        '2. PROSES PR' => '2. PROSES PR',
        '3. JPP' => '3. JPP',
        '4. PROSES PI' => '4. PROSES PI',
        '5. PROSES DANBA' => '5. PROSES DANBA',
        '6. PROSES DANSA' => '6. PROSES DANSA',
        '7. EXPEDITING' => '7. EXPEDITING',
        '8. I/P PEKERJAAN' => '8. I/P PEKERJAAN',
        '9. GRS/SA' => '9. GRS/SA',
        '0. TUNDA' => '0. TUNDA',
        '0. BATAL' => '0. BATAL',
    ];

    protected $fillable = [
        'fiscal_year',
        'item_no',
        'item_code',
        'investment_type',
        'category_group',
        'item_name',
        'fund_center',
        'commit_item',
        'fund_code',
        'asset_number',
        'qty',
        'uom',
        'ukpa',
        'user_unit',
        'location',
        'ta_category',
        'origin_type',
        'eac_amount',
        'duration_type',
        'year_span',
        'rkap_amount',
        'total_pr_value',
        'total_po_value',
        'status_ramon',
        'status_internal',
        'status_external',
        'procurement_channel',
        'procurement_type',
        'pic_names',
        'eta_info',
        'previous_progress',
        'recent_update',
        'realization_until_prev_year',
        'realization_monthly',
        'total_realization_year',
        'target_rkap_monthly',
        'prognosa_monthly',
        'total_prognosa_year',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fiscal_year' => 'integer',
            'item_no' => 'integer',
            'qty' => 'decimal:4',
            'eac_amount' => 'decimal:2',
            'rkap_amount' => 'decimal:2',
            'total_pr_value' => 'decimal:2',
            'total_po_value' => 'decimal:2',
            'realization_until_prev_year' => 'decimal:2',
            'realization_monthly' => 'array',
            'total_realization_year' => 'decimal:2',
            'target_rkap_monthly' => 'array',
            'prognosa_monthly' => 'array',
            'total_prognosa_year' => 'decimal:2',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SpPlanInvestmentLine::class, 'investment_item_id')->orderBy('line_index');
    }

    public function realizationPercentage(): float
    {
        $rkap = (float) $this->rkap_amount;
        if ($rkap <= 0) {
            return 0.0;
        }

        return round(((float) $this->total_realization_year / $rkap) * 100, 1);
    }

    public function prognosaPercentage(): float
    {
        $rkap = (float) $this->rkap_amount;
        if ($rkap <= 0) {
            return 0.0;
        }

        return round(((float) $this->total_prognosa_year / $rkap) * 100, 1);
    }

    /**
     * Memetakan status Ramon menjadi status rekap internal (7 tahap pada Sheet REKAP ITEM).
     */
    public static function mapStatusInternal(?string $statusRamon): string
    {
        $upper = strtoupper(trim((string) $statusRamon));

        return match (true) {
            str_contains($upper, 'MR/SR') => 'Belum Submit MR/SR',
            str_contains($upper, 'PROSES PR') => 'Proses Penerbitan PR',
            str_contains($upper, 'JPP'),
            str_contains($upper, 'PROSES PI'),
            str_contains($upper, 'DANBA'),
            str_contains($upper, 'DANSA'),
            str_contains($upper, 'TENDER') => 'Proses Tender (belum PO)',
            str_contains($upper, 'EXPEDITING') => 'Expediting (PO Barang)',
            str_contains($upper, 'I/P PEKERJAAN'),
            str_contains($upper, 'PEKERJAAN') => 'I/p Pekerjaan (PO Jasa)',
            str_contains($upper, 'GRS'),
            str_contains($upper, 'SA') => 'GRS/SA',
            str_contains($upper, 'BATAL'),
            str_contains($upper, 'TUNDA') => 'Batal/Tunda',
            default => 'Belum Submit MR/SR',
        };
    }

    /**
     * Memetakan status Ramon menjadi 5 tahap eksternal sesuai catatan REKAP ITEM baris 186–190.
     */
    public static function mapStatusExternal(?string $statusRamon): string
    {
        $upper = strtoupper(trim((string) $statusRamon));

        return match (true) {
            str_contains($upper, 'MR/SR'),
            str_contains($upper, 'BATAL'),
            str_contains($upper, 'TUNDA') => 'Proses MR/SR',
            str_contains($upper, 'PROSES PR') => 'Proses Penerbitan PR',
            str_contains($upper, 'JPP'),
            str_contains($upper, 'PROSES PI'),
            str_contains($upper, 'DANBA'),
            str_contains($upper, 'DANSA'),
            str_contains($upper, 'TENDER') => 'Terbit PR',
            str_contains($upper, 'EXPEDITING'),
            str_contains($upper, 'I/P PEKERJAAN') => 'Terbit PO',
            str_contains($upper, 'GRS'),
            str_contains($upper, 'SA') => 'Barang/Jasa Diterima',
            default => 'Proses MR/SR',
        };
    }

    public static function resolveCategoryGroup(?string $investmentType): string
    {
        $type = (string) $investmentType;

        if (preg_match('/peralatan\s*pabrik|suku\s*cadang\s*penyangga|\bscp\b|mesin\s*bengkel|alat\s*berat/i', $type) === 1) {
            if (preg_match('/mesin\s*bengkel|alat\s*berat/i', $type) === 1) {
                return 'Non-Pabrik';
            }

            return 'Pabrik';
        }

        return 'Non-Pabrik';
    }
}
