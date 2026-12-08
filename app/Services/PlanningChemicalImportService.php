<?php

namespace App\Services;

use App\Enums\PlanningCommodityGroup;
use App\Models\PlanningMaterial;
use Illuminate\Support\Carbon;

class PlanningChemicalImportService
{
    public function sampleStockCsv(): string
    {
        return implode("\n", [
            'material_code,name,uom,boh,boo,qc_qty,monthly_usage,rop,max_stock,delivery_time_days,total_lead_time_days,planned_pr_date,manufacturer,packaging_label',
            '4000638,Sodium Hydroxide (NaOH) Flake,Kg,24150,0,12000,15000,41250,90000,45,90,2026-12-15,Asahimas or Equal,SAK 25 KG DI ATAS PALLET',
            '4000027,Pewarna Urea,Kg,229000,980000,0,200000,1433333,2000000,60,120,2026-12-20,Organik Standar PKT,IBC TANK 1000 KG',
        ]);
    }

    /**
     * Mengimpor data stok Bahan Kimia dari berkas CSV (format pengganti Google Sheet Chemical).
     *
     * @return array{imported: int, skipped: int}
     */
    public function importStockCsvContent(string $csvContent): array
    {
        $trimmed = trim(preg_replace('/^\xEF\xBB\xBF/', '', $csvContent) ?? $csvContent);
        if ($trimmed === '') {
            return ['imported' => 0, 'skipped' => 0];
        }

        $lines = preg_split("/\r\n|\n|\r/", $trimmed) ?: [];
        if (count($lines) < 2) {
            return ['imported' => 0, 'skipped' => 0];
        }

        $delimiter = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
        $headers = array_map(
            static fn (string $h): string => strtolower(trim($h)),
            str_getcsv($lines[0], $delimiter)
        );

        $imported = 0;
        $skipped = 0;

        for ($i = 1; $i < count($lines); $i++) {
            if (trim($lines[$i]) === '') {
                continue;
            }

            $cols = str_getcsv($lines[$i], $delimiter);
            $row = [];
            foreach ($headers as $idx => $key) {
                if ($key !== '') {
                    $row[$key] = isset($cols[$idx]) ? trim((string) $cols[$idx]) : '';
                }
            }

            $code = trim((string) ($row['material_code'] ?? ($row['material'] ?? ($row['kode_material'] ?? ''))));
            if ($code === '') {
                $skipped++;

                continue;
            }

            $existing = PlanningMaterial::query()->where('material_code', $code)->first();
            $name = trim((string) ($row['name'] ?? ($row['nama'] ?? ($existing?->name ?? "Material {$code}"))));

            $payload = [
                'name' => $name,
                'commodity_group' => $existing?->commodity_group ?? PlanningCommodityGroup::ChemicalMethanol,
                'uom' => ($row['uom'] ?? ($row['satuan'] ?? '')) !== '' ? ($row['uom'] ?? $row['satuan']) : ($existing?->uom ?? 'Kg'),
                'boh' => $this->toNumber($row['boh'] ?? null, (float) ($existing?->boh ?? 0)),
                'boo' => $this->toNumber($row['boo'] ?? null, (float) ($existing?->boo ?? 0)),
                'qc_qty' => $this->toNumber($row['qc_qty'] ?? ($row['in_qc'] ?? null), (float) ($existing?->qc_qty ?? 0)),
                'monthly_usage' => $this->toNumber($row['monthly_usage'] ?? ($row['pakai_bulan'] ?? null), (float) ($existing?->monthly_usage ?? 0)),
                'rop' => $this->toNumber($row['rop'] ?? null, (float) ($existing?->rop ?? 0)),
                'max_stock' => $this->toNullableNumber($row['max_stock'] ?? ($row['max'] ?? null)) ?? $existing?->max_stock,
                'delivery_time_days' => $this->toNullableInt($row['delivery_time_days'] ?? ($row['delivery_time'] ?? null)) ?? $existing?->delivery_time_days,
                'total_lead_time_days' => $this->toNullableInt($row['total_lead_time_days'] ?? ($row['lead_time'] ?? null)) ?? $existing?->total_lead_time_days,
                'planned_pr_date' => $this->toNullableDate($row['planned_pr_date'] ?? ($row['rencana_pr_terbit'] ?? null)) ?? $existing?->planned_pr_date,
                'manufacturer' => ($row['manufacturer'] ?? '') !== '' ? $row['manufacturer'] : $existing?->manufacturer,
                'packaging_label' => ($row['packaging_label'] ?? ($row['kemasan'] ?? '')) !== '' ? ($row['packaging_label'] ?? $row['kemasan']) : $existing?->packaging_label,
                'last_stock_synced_at' => now(),
            ];

            PlanningMaterial::query()->updateOrCreate(
                ['material_code' => $code],
                $payload,
            );
            $imported++;
        }

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    protected function toNumber(?string $raw, float $default): float
    {
        $val = $this->toNullableNumber($raw);

        return $val ?? $default;
    }

    protected function toNullableNumber(?string $raw): ?float
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $clean = trim($raw);
        if (str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        }

        return is_numeric($clean) ? (float) $clean : null;
    }

    protected function toNullableInt(?string $raw): ?int
    {
        $num = $this->toNullableNumber($raw);

        return $num !== null ? (int) round($num) : null;
    }

    protected function toNullableDate(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        try {
            return Carbon::parse(trim($raw))->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
