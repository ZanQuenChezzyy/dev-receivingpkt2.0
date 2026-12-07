<?php

namespace App\Services;

use App\Models\PurchaseOrderIssued;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class OwnerEstimateCalculatorService
{
    public const TKDN_THRESHOLD_IDR = 1_000_000_000.0;

    /**
     * Menarik referensi harga dan metadata PO terakhir dari tabel purchase_order_issueds.
     *
     * @return ?array{
     *     purchase_order_no: string,
     *     net_price: float,
     *     currency: string,
     *     incoterm: ?string,
     *     date_create: ?string,
     *     delivery_date_po: ?string,
     *     vendor_name: ?string
     * }
     */
    public function resolveLastPoReference(string $materialCode): ?array
    {
        $cleanCode = trim($materialCode);
        if ($cleanCode === '' || ! Schema::hasTable('purchase_order_issueds')) {
            return null;
        }

        $po = PurchaseOrderIssued::query()
            ->where('material_code', $cleanCode)
            ->orderByDesc('date_create')
            ->orderByDesc('id')
            ->first();

        if (! $po) {
            return null;
        }

        return [
            'purchase_order_no' => (string) $po->purchase_order_no,
            'net_price' => (float) ($po->net_price ?? 0),
            'currency' => (string) ($po->currency ?: 'IDR'),
            'incoterm' => $po->incoterm ? (string) $po->incoterm : null,
            'date_create' => $po->date_create?->toDateString(),
            'delivery_date_po' => $po->delivery_date_po?->toDateString(),
            'vendor_name' => $po->vendor_name ? (string) $po->vendor_name : null,
        ];
    }

    /**
     * Menghitung Owner Estimate (OE) Non-Impor berbasis Present Value / CIF (Kimia, Methanol, NPK Non-Impor).
     *
     * @return array{
     *     format: 'cif_pv',
     *     years_factor: float,
     *     unit_price_idr: float,
     *     total_oe_idr: float,
     *     requires_tkdn_form: bool
     * }
     */
    public function calculatePresentValueOe(
        float $lastPoUnitPriceIdr,
        ?Carbon $lastPoDate,
        ?Carbon $targetEtaDate,
        float $quantity,
        float $annualEscalationPercent = 5.0,
        float $cifAdjustmentPercent = 0.0,
    ): array {
        $years = 0.0;
        if ($lastPoDate !== null && $targetEtaDate !== null && $targetEtaDate->gt($lastPoDate)) {
            $days = $lastPoDate->copy()->startOfDay()->diffInDays($targetEtaDate->copy()->startOfDay());
            $years = $days / 365.0;
        }

        $escalationFactor = pow(1.0 + ($annualEscalationPercent / 100.0), $years);
        $cifFactor = 1.0 + ($cifAdjustmentPercent / 100.0);

        $unitPriceIdr = round(max(0.0, $lastPoUnitPriceIdr) * $escalationFactor * $cifFactor);
        $totalOeIdr = round($unitPriceIdr * max(0.0, $quantity));

        return [
            'format' => 'cif_pv',
            'years_factor' => round($years, 4),
            'unit_price_idr' => (float) $unitPriceIdr,
            'total_oe_idr' => (float) $totalOeIdr,
            'requires_tkdn_form' => $totalOeIdr > self::TKDN_THRESHOLD_IDR,
        ];
    }

    /**
     * Menghitung Owner Estimate (OE) Impor berbasis Harga Pasar / Kontrak x Kurs BI (Sheet OE MP Bahan Baku NPK).
     *
     * @return array{
     *     format: 'import_mp',
     *     cif_foreign: float,
     *     unit_price_idr: float,
     *     total_oe_idr: float,
     *     requires_tkdn_form: bool
     * }
     */
    public function calculateImportOe(
        float $foreignUnitPrice,
        float $biExchangeRate,
        float $quantity,
        float $freightInsuranceForeign = 0.0,
        float $handlingPercent = 0.0,
    ): array {
        $cifForeign = max(0.0, $foreignUnitPrice) + max(0.0, $freightInsuranceForeign);
        $handlingFactor = 1.0 + ($handlingPercent / 100.0);

        $unitPriceIdr = round($cifForeign * max(0.0, $biExchangeRate) * $handlingFactor);
        $totalOeIdr = round($unitPriceIdr * max(0.0, $quantity));

        return [
            'format' => 'import_mp',
            'cif_foreign' => round($cifForeign, 4),
            'unit_price_idr' => (float) $unitPriceIdr,
            'total_oe_idr' => (float) $totalOeIdr,
            'requires_tkdn_form' => $totalOeIdr > self::TKDN_THRESHOLD_IDR,
        ];
    }
}
