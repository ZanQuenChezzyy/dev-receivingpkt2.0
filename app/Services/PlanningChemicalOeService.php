<?php

namespace App\Services;

use App\Models\PlanningMaterial;
use App\Models\PlanningOeRecord;
use App\Models\PlanningPurchaseRequisition;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PlanningChemicalOeService
{
    /**
     * Menghitung pratinjau OE Non-Methanol (Present Value CIF + pembulatan kelipatan Rp100 ke atas).
     *
     * @param  array<string, mixed>  $input
     * @return array{
     *     n_years: ?float,
     *     pv_factor: ?float,
     *     calculated_unit_price_idr: ?float,
     *     suggested_rounded_idr: ?float,
     *     final_unit_price_idr: ?float,
     *     total_oe_idr: ?float,
     *     requires_tkdn: bool
     * }
     */
    public function previewNonMethanol(array $input): array
    {
        $lastPrice = $this->toFloat($input['last_po_price_idr'] ?? null);
        $qty = $this->toFloat($input['quantity'] ?? null);
        $cif = $this->toFloat($input['cif_percent'] ?? null);
        $margin = $this->toFloat($input['margin_percent'] ?? null);
        $overrideFinal = $this->toFloat($input['final_unit_price_idr'] ?? null);

        $poDate = ! empty($input['last_po_date']) ? Carbon::parse((string) $input['last_po_date']) : null;
        $etaDate = ! empty($input['eta_date']) ? Carbon::parse((string) $input['eta_date']) : null;

        $nYears = ($poDate instanceof Carbon && $etaDate instanceof Carbon)
            ? round($poDate->diffInDays($etaDate, false) / 365.0, 6)
            : null;

        $pvFactor = ($nYears !== null && $cif !== null)
            ? round((1.0 + ($cif / 100.0)) ** $nYears, 7)
            : null;

        $calculated = null;
        if ($lastPrice !== null) {
            $calculated = $pvFactor !== null
                ? round($lastPrice * $pvFactor, 2)
                : round($lastPrice * (1.0 + (($margin ?? 0.0) / 100.0)), 2);
        }

        $suggested = $calculated !== null ? (float) (ceil(($calculated / 100.0) - 1e-9) * 100.0) : null;
        $finalUnit = ($overrideFinal !== null && $overrideFinal > 0) ? $overrideFinal : $suggested;
        $total = ($finalUnit !== null && $qty !== null) ? round($finalUnit * $qty, 2) : null;

        return [
            'n_years' => $nYears,
            'pv_factor' => $pvFactor,
            'calculated_unit_price_idr' => $calculated,
            'suggested_rounded_idr' => $suggested,
            'final_unit_price_idr' => $finalUnit,
            'total_oe_idr' => $total,
            'requires_tkdn' => ($total ?? 0.0) > OwnerEstimateCalculatorService::TKDN_THRESHOLD_IDR,
        ];
    }

    /**
     * Menghitung pratinjau OE Methanol (Methanex USD/MT + Margin + Hedging x Kurs USD-IDR).
     *
     * @param  array<string, mixed>  $input
     * @return array{
     *     total_usd: ?float,
     *     oe_per_mt_idr: ?float,
     *     oe_per_kg_idr: ?float,
     *     suggested_rounded_idr: ?float,
     *     final_unit_price_idr: ?float,
     *     total_oe_idr: ?float,
     *     requires_tkdn: bool
     * }
     */
    public function previewMethanol(array $input): array
    {
        $qty = $this->toFloat($input['quantity'] ?? null);
        $methanex = $this->toFloat($input['methanex_price_usd'] ?? null);
        $marginUsd = $this->toFloat($input['margin_usd'] ?? null) ?? 0.0;
        $hedgingUsd = $this->toFloat($input['hedging_usd'] ?? null) ?? 0.0;
        $kurs = $this->toFloat($input['usd_idr_rate'] ?? null);
        $overrideFinal = $this->toFloat($input['final_unit_price_idr'] ?? null);

        $totalUsd = $methanex !== null ? round($methanex + $marginUsd + $hedgingUsd, 2) : null;
        $oeMt = ($totalUsd !== null && $kurs !== null) ? round($totalUsd * $kurs, 2) : null;
        $oeKg = $oeMt !== null ? round($oeMt / 1000.0, 2) : null;
        $suggested = $oeKg !== null ? (float) (ceil(($oeKg / 100.0) - 1e-9) * 100.0) : null;
        $finalKg = ($overrideFinal !== null && $overrideFinal > 0) ? $overrideFinal : $suggested;
        $totalIdr = ($finalKg !== null && $qty !== null) ? round($finalKg * $qty, 2) : null;

        return [
            'total_usd' => $totalUsd,
            'oe_per_mt_idr' => $oeMt,
            'oe_per_kg_idr' => $oeKg,
            'suggested_rounded_idr' => $suggested,
            'final_unit_price_idr' => $finalKg,
            'total_oe_idr' => $totalIdr,
            'requires_tkdn' => ($totalIdr ?? 0.0) > OwnerEstimateCalculatorService::TKDN_THRESHOLD_IDR,
        ];
    }

    /**
     * Menyimpan baris OE Non-Methanol (mendukung Draft pra-PR SAP maupun No PR 10 digit).
     *
     * @param  array<string, mixed>  $input
     */
    public function saveNonMethanolOe(User $actor, array $input): PlanningOeRecord
    {
        $rawPr = trim((string) ($input['pr_number'] ?? ''));
        if ($rawPr !== '' && ! preg_match('/^\d{10}$/', $rawPr)) {
            throw ValidationException::withMessages([
                'pr_number' => 'Nomor PR SAP harus 10 angka, atau kosongkan untuk menyimpan sebagai Draft OE.',
            ]);
        }

        $code = trim((string) ($input['material_code'] ?? ''));
        $name = trim((string) ($input['material_name'] ?? ''));
        $qty = $this->toFloat($input['quantity'] ?? null) ?? 0.0;

        if ($name === '' || $qty <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Nama material dan kuantitas order wajib diisi dengan benar.',
            ]);
        }

        $calc = $this->previewNonMethanol($input);
        if (($calc['final_unit_price_idr'] ?? 0.0) <= 0) {
            throw ValidationException::withMessages([
                'final_unit_price_idr' => 'OE per unit final belum dapat dihitung. Lengkapi Last PO Price, tanggal PO/ETA, dan CIF atau isi OE final langsung.',
            ]);
        }

        $isDraft = $rawPr === '';
        $prLabel = $isDraft
            ? 'DRAFT '.($code !== '' ? $code : 'KIMIA').' '.now()->format('dmy')
            : $rawPr;

        $material = ($code !== '' && Schema::hasTable('planning_materials'))
            ? PlanningMaterial::query()->where('material_code', $code)->first()
            : null;

        $pr = (! $isDraft && Schema::hasTable('planning_purchase_requisitions'))
            ? PlanningPurchaseRequisition::query()->where('pr_number', $rawPr)->first()
            : null;

        return PlanningOeRecord::query()->create([
            'planning_purchase_requisition_id' => $pr?->id,
            'planning_material_id' => $material?->id,
            'kind' => 'non_methanol',
            'pr_number' => $prLabel,
            'is_draft' => $isDraft,
            'source_label' => $input['source_label'] ?? null,
            'method' => (string) ($input['method'] ?? 'Present Value'),
            'material_code' => $code !== '' ? $code : null,
            'material_name' => $name,
            'purchasing_group' => $input['purchasing_group'] ?? $material?->purchasing_group,
            'quantity' => $qty,
            'uom' => (string) ($input['uom'] ?? $material?->uom ?? 'Kg'),
            'last_po_no' => $input['last_po_no'] ?? null,
            'last_po_price_idr' => $this->toFloat($input['last_po_price_idr'] ?? null),
            'last_po_date' => $input['last_po_date'] ?: null,
            'estimation_date' => $input['estimation_date'] ?: now()->toDateString(),
            'eta_date' => $input['eta_date'] ?: null,
            'cif_percent' => $this->toFloat($input['cif_percent'] ?? null),
            'margin_percent' => $this->toFloat($input['margin_percent'] ?? null),
            'n_years' => $calc['n_years'],
            'pv_factor' => $calc['pv_factor'],
            'calculated_unit_price_idr' => $calc['calculated_unit_price_idr'],
            'suggested_rounded_idr' => $calc['suggested_rounded_idr'],
            'final_unit_price_idr' => $calc['final_unit_price_idr'],
            'total_oe_idr' => $calc['total_oe_idr'] ?? 0.0,
            'notes' => $input['notes'] ?? null,
            'created_by' => $actor->id,
        ]);
    }

    /**
     * Mengisi Nomor PR SAP (10 digit) ke Draft OE yang sudah dibuat sebelumnya.
     */
    public function assignPrNumberToDraft(PlanningOeRecord $record, string $prNumber, User $actor): PlanningOeRecord
    {
        $cleanPr = trim($prNumber);
        if (! preg_match('/^\d{10}$/', $cleanPr)) {
            throw ValidationException::withMessages([
                'pr_number' => 'Nomor PR SAP harus terdiri dari 10 angka.',
            ]);
        }

        $pr = Schema::hasTable('planning_purchase_requisitions')
            ? PlanningPurchaseRequisition::query()->where('pr_number', $cleanPr)->first()
            : null;

        $record->forceFill([
            'pr_number' => $cleanPr,
            'is_draft' => false,
            'planning_purchase_requisition_id' => $pr?->id ?? $record->planning_purchase_requisition_id,
        ])->save();

        return $record;
    }

    /**
     * Menyimpan baris OE Methanol (rumus Methanex USD/MT + Margin + Hedging x Kurs USD-IDR).
     *
     * @param  array<string, mixed>  $input
     */
    public function saveMethanolOe(User $actor, array $input): PlanningOeRecord
    {
        $rawPr = trim((string) ($input['pr_number'] ?? ''));
        $isDraft = $rawPr === '';
        if (! $isDraft && ! preg_match('/^\d{10}$/', $rawPr)) {
            throw ValidationException::withMessages([
                'pr_number' => 'Nomor PR SAP harus 10 angka atau kosong untuk draft.',
            ]);
        }

        $qty = $this->toFloat($input['quantity'] ?? null) ?? 0.0;
        $methanex = $this->toFloat($input['methanex_price_usd'] ?? null) ?? 0.0;
        $marginUsd = $this->toFloat($input['margin_usd'] ?? null) ?? 0.0;
        $hedgingUsd = $this->toFloat($input['hedging_usd'] ?? null) ?? 0.0;
        $kurs = $this->toFloat($input['usd_idr_rate'] ?? null) ?? 0.0;

        if ($qty <= 0 || $methanex <= 0 || $kurs <= 0) {
            throw ValidationException::withMessages([
                'methanex_price_usd' => 'Kuantitas (Kg), harga Methanex (USD/MT), dan kurs USD-IDR wajib diisi.',
            ]);
        }

        $totalUsd = round($methanex + $marginUsd + $hedgingUsd, 2);
        $oeMt = round($totalUsd * $kurs, 2);
        $oeKg = round($oeMt / 1000.0, 2);
        $suggested = (float) (ceil(($oeKg / 100.0) - 1e-9) * 100.0);
        $overrideFinal = $this->toFloat($input['final_unit_price_idr'] ?? null);
        $finalKg = ($overrideFinal !== null && $overrideFinal > 0) ? $overrideFinal : $suggested;
        $totalIdr = round($finalKg * $qty, 2);

        $material = Schema::hasTable('planning_materials')
            ? PlanningMaterial::query()->where('material_code', '3000023')->first()
            : null;

        $pr = (! $isDraft && Schema::hasTable('planning_purchase_requisitions'))
            ? PlanningPurchaseRequisition::query()->where('pr_number', $rawPr)->first()
            : null;

        return PlanningOeRecord::query()->create([
            'planning_purchase_requisition_id' => $pr?->id,
            'planning_material_id' => $material?->id,
            'kind' => 'methanol',
            'pr_number' => $isDraft ? ('DRAFT 3000023 '.now()->format('dmy')) : $rawPr,
            'is_draft' => $isDraft,
            'method' => 'Methanex',
            'material_code' => '3000023',
            'material_name' => 'METHANOL',
            'quantity' => $qty,
            'uom' => 'Kg',
            'estimation_date' => $input['estimation_date'] ?: now()->toDateString(),
            'methanex_price_usd' => $methanex,
            'methanex_period' => $input['methanex_period'] ?? now()->translatedFormat('F Y'),
            'margin_usd' => $marginUsd,
            'hedging_usd' => $hedgingUsd,
            'total_usd' => $totalUsd,
            'usd_idr_rate' => $kurs,
            'oe_per_mt_idr' => $oeMt,
            'oe_per_kg_idr' => $oeKg,
            'suggested_rounded_idr' => $suggested,
            'final_unit_price_idr' => $finalKg,
            'total_oe_idr' => $totalIdr,
            'notes' => $input['notes'] ?? null,
            'created_by' => $actor->id,
        ]);
    }

    /**
     * Menerbitkan biner PDF OE/HPS sesuai tata letak resmi cetak PRINT NON-METHANOL atau PRINT METHANOL.
     */
    public function generateOePdfBinary(string $prNumber, string $kind = 'non_methanol'): string
    {
        $items = PlanningOeRecord::query()
            ->where('pr_number', $prNumber)
            ->where('kind', $kind)
            ->orderBy('id')
            ->get();

        $view = $kind === 'methanol'
            ? 'pdf.planning.oe_methanol'
            : 'pdf.planning.oe_non_methanol';

        return Pdf::loadView($view, [
            'prNumber' => $prNumber,
            'items' => $items,
            'first' => $items->first(),
            'grandTotal' => (float) $items->sum('total_oe_idr'),
        ])->setPaper('letter', 'landscape')->output();
    }

    protected function toFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $clean = trim((string) $value);
        if ($clean === '') {
            return null;
        }

        // Tangani angka format Indonesia ("3,17" atau "13.400") maupun titik desimal standar ("3.17")
        if (str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        }

        return is_numeric($clean) ? (float) $clean : null;
    }
}
