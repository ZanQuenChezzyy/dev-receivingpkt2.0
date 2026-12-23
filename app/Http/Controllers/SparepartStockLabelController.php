<?php

namespace App\Http\Controllers;

use App\Models\SparepartReceipt;
use App\Models\SparepartStock;
use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Models\WarehouseTransmittalItem;
use App\Services\Code128BarcodeService;
use App\Services\SparepartWarehouseAccessService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class SparepartStockLabelController extends Controller
{
    public function __construct(
        private readonly Code128BarcodeService $barcodeService,
        private readonly SparepartWarehouseAccessService $accessService,
    ) {}

    public function print(Request $request, SparepartStock $sparepartStock): Response
    {
        $this->authorizeLabelPrint($request);

        $sparepartStock->loadMissing('warehouse');
        $copies = $this->normalizeCopies($request->integer('copies', 1));
        $showBoh = $request->boolean('show_boh', false);

        $labels = $this->buildLabelPayloads(collect([$sparepartStock]), $copies);

        return $this->renderLabelPdf(
            labels: $labels,
            showBoh: $showBoh,
            filename: 'Label-Gudang-'.preg_replace('/[^A-Za-z0-9_\-]/', '_', $sparepartStock->material_code_sap).'.pdf',
        );
    }

    public function bulkPrint(Request $request): Response
    {
        $this->authorizeLabelPrint($request);

        $ids = collect(explode(',', (string) $request->input('ids', '')))
            ->map(static fn (string $id): int => (int) trim($id))
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->take(200)
            ->values();

        if ($ids->isEmpty()) {
            abort(422, 'Pilih minimal satu material untuk mencetak label barcode.');
        }

        $copies = $this->normalizeCopies($request->integer('copies', 1));
        $showBoh = $request->boolean('show_boh', false);

        $stocks = SparepartStock::query()
            ->with('warehouse')
            ->whereIn('id', $ids->all())
            ->orderBy('sparepart_warehouse_id')
            ->orderBy('bin_lokasi')
            ->orderBy('material_code_sap')
            ->get();

        if ($stocks->isEmpty()) {
            abort(404, 'Data material tidak ditemukan.');
        }

        $labels = $this->buildLabelPayloads($stocks, $copies);

        return $this->renderLabelPdf(
            labels: $labels,
            showBoh: $showBoh,
            filename: 'Label-Gudang-Sparepart-Bulk-'.now()->format('Ymd-His').'.pdf',
        );
    }

    public function printReceipt(Request $request, SparepartReceipt $sparepartReceipt): Response
    {
        $this->authorizeLabelPrint($request);

        $sparepartReceipt->loadMissing('warehouse');
        $copies = $this->normalizeCopies($request->integer('copies', 1));
        $showBoh = $request->boolean('show_boh', false);

        $labels = $this->buildReceiptLabelPayloads(collect([$sparepartReceipt]), $copies);

        return $this->renderLabelPdf(
            labels: $labels,
            showBoh: $showBoh,
            filename: 'Label-Penerimaan-'.preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $sparepartReceipt->material_code_sap).'.pdf',
        );
    }

    public function bulkPrintReceipts(Request $request): Response
    {
        $this->authorizeLabelPrint($request);

        $ids = $this->parseBulkIds((string) $request->input('ids', ''));
        if ($ids->isEmpty()) {
            abort(422, 'Pilih minimal satu data penerimaan barang untuk mencetak label barcode.');
        }

        $copies = $this->normalizeCopies($request->integer('copies', 1));
        $showBoh = $request->boolean('show_boh', false);

        $receipts = SparepartReceipt::query()
            ->with('warehouse')
            ->whereIn('id', $ids->all())
            ->orderBy('sparepart_warehouse_id')
            ->orderBy('material_code_sap')
            ->get();

        if ($receipts->isEmpty()) {
            abort(404, 'Data penerimaan barang tidak ditemukan.');
        }

        $labels = $this->buildReceiptLabelPayloads($receipts, $copies);

        return $this->renderLabelPdf(
            labels: $labels,
            showBoh: $showBoh,
            filename: 'Label-Penerimaan-Bulk-'.now()->format('Ymd-His').'.pdf',
        );
    }

    public function printTransmittalItem(Request $request, WarehouseTransmittalItem $warehouseTransmittalItem): Response
    {
        $this->authorizeLabelPrint($request);

        $warehouseTransmittalItem->loadMissing([
            'transmittal.destination',
            'transmittal.targetSparepartWarehouse',
            'batchItem',
            'detail.purchaseOrderIssued',
        ]);

        $copies = $this->normalizeCopies($request->integer('copies', 1));
        $showBoh = $request->boolean('show_boh', false);
        $overrideWarehouse = $this->findWarehouseOverride($request);
        $overrideBin = trim((string) $request->query('bin_lokasi', ''));

        $labels = $this->buildTransmittalItemLabelPayloads(
            items: collect([$warehouseTransmittalItem]),
            copies: $copies,
            overrideWarehouse: $overrideWarehouse,
            overrideBin: $overrideBin !== '' ? $overrideBin : null,
        );

        $matCode = $labels[0]['material_code'] ?? 'MATERIAL';

        return $this->renderLabelPdf(
            labels: $labels,
            showBoh: $showBoh,
            filename: 'Label-Transmittal-'.preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $matCode).'.pdf',
        );
    }

    public function bulkPrintTransmittalItems(Request $request): Response
    {
        $this->authorizeLabelPrint($request);

        $ids = $this->parseBulkIds((string) $request->input('ids', ''));
        if ($ids->isEmpty()) {
            abort(422, 'Pilih minimal satu material transmittal untuk mencetak label barcode.');
        }

        $copies = $this->normalizeCopies($request->integer('copies', 1));
        $showBoh = $request->boolean('show_boh', false);
        $overrideWarehouse = $this->findWarehouseOverride($request);

        $items = WarehouseTransmittalItem::query()
            ->with([
                'transmittal.destination',
                'transmittal.targetSparepartWarehouse',
                'batchItem',
                'detail.purchaseOrderIssued',
            ])
            ->whereIn('id', $ids->all())
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {
            abort(404, 'Data item transmittal tidak ditemukan.');
        }

        $labels = $this->buildTransmittalItemLabelPayloads(
            items: $items,
            copies: $copies,
            overrideWarehouse: $overrideWarehouse,
            overrideBin: null,
        );

        return $this->renderLabelPdf(
            labels: $labels,
            showBoh: $showBoh,
            filename: 'Label-Transmittal-Bulk-'.now()->format('Ymd-His').'.pdf',
        );
    }

    private function authorizeLabelPrint(Request $request): void
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $allowed = $this->accessService->canManageAllWarehouses($user)
            || $user->can('View Any Sparepart Stock')
            || $user->can('View Sparepart Stock')
            || $user->can('Scan Receive Transmittal')
            || $user->can('View Any Sparepart Receipt')
            || $user->can('View Sparepart Receipt');

        abort_unless($allowed, 403, 'Anda tidak memiliki akses untuk mencetak label stok gudang.');
    }

    /**
     * @return Collection<int, int>
     */
    private function parseBulkIds(string $rawIds): Collection
    {
        return collect(explode(',', $rawIds))
            ->map(static fn (string $id): int => (int) trim($id))
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->take(200)
            ->values();
    }

    private function findWarehouseOverride(Request $request): ?SparepartWarehouse
    {
        $warehouseId = $request->integer('warehouse_id');

        return $warehouseId > 0
            ? SparepartWarehouse::query()->find($warehouseId)
            : null;
    }

    private function normalizeCopies(int $copies): int
    {
        return max(1, min(50, $copies));
    }

    /**
     * @param  Collection<int, SparepartStock>  $stocks
     * @return list<array<string, mixed>>
     */
    private function buildLabelPayloads(Collection $stocks, int $copies): array
    {
        $labels = [];

        foreach ($stocks as $stock) {
            $payload = $this->buildSingleLabelPayload(
                stock: $stock,
                warehouse: $stock->warehouse,
                materialCode: (string) $stock->material_code_sap,
                description: (string) ($stock->description ?? '-'),
                uom: (string) ($stock->uom ?: 'EA'),
                binLokasi: (string) ($stock->bin_lokasi ?: '-'),
                qtyBoh: (float) $stock->qty_boh,
            );

            for ($i = 0; $i < $copies; $i++) {
                $labels[] = $payload;
            }
        }

        return $labels;
    }

    /**
     * @param  Collection<int, SparepartReceipt>  $receipts
     * @return list<array<string, mixed>>
     */
    private function buildReceiptLabelPayloads(Collection $receipts, int $copies): array
    {
        $labels = [];

        foreach ($receipts as $receipt) {
            $warehouse = $receipt->warehouse;
            $materialCode = trim((string) $receipt->material_code_sap);

            $stock = $warehouse instanceof SparepartWarehouse && $materialCode !== ''
                ? SparepartStock::query()
                    ->where('sparepart_warehouse_id', $warehouse->id)
                    ->where('material_code_sap', $materialCode)
                    ->first()
                : null;

            $receiptLoc = trim((string) ($receipt->location ?? ''));
            $sloc = strtoupper(trim((string) ($warehouse?->storage_location ?? '')));
            $binLokasi = ($receiptLoc !== '' && strtoupper($receiptLoc) !== $sloc)
                ? $receiptLoc
                : (trim((string) ($stock?->bin_lokasi ?? '')) ?: ($receiptLoc !== '' ? $receiptLoc : '-'));

            $payload = $this->buildSingleLabelPayload(
                stock: $stock,
                warehouse: $warehouse,
                materialCode: $materialCode !== '' ? $materialCode : 'UNKNOWN',
                description: (string) ($receipt->description ?: ($stock?->description ?? '-')),
                uom: (string) ($receipt->uom ?: ($stock?->uom ?: 'EA')),
                binLokasi: $binLokasi,
                qtyBoh: $stock !== null ? (float) $stock->qty_boh : (float) $receipt->qty_received,
            );

            for ($i = 0; $i < $copies; $i++) {
                $labels[] = $payload;
            }
        }

        return $labels;
    }

    /**
     * @param  Collection<int, WarehouseTransmittalItem>  $items
     * @return list<array<string, mixed>>
     */
    private function buildTransmittalItemLabelPayloads(
        Collection $items,
        int $copies,
        ?SparepartWarehouse $overrideWarehouse,
        ?string $overrideBin,
    ): array {
        $labels = [];

        foreach ($items as $item) {
            $batchItem = $item->batchItem;
            $detail = $item->detail;
            $transmittal = $item->transmittal;

            $warehouse = $overrideWarehouse
                ?? $transmittal?->targetSparepartWarehouse
                ?? $this->resolveWarehouseFromSloc($batchItem?->storage_location)
                ?? ($transmittal?->warehouse_destination_id
                    ? SparepartWarehouse::query()
                        ->where('warehouse_destination_id', $transmittal->warehouse_destination_id)
                        ->orderBy('storage_location')
                        ->first()
                    : null);

            $materialCode = trim((string) ($batchItem?->material_code ?: ($detail?->material_code ?: 'UNKNOWN')));
            $stock = $warehouse instanceof SparepartWarehouse && $materialCode !== '' && $materialCode !== 'UNKNOWN'
                ? SparepartStock::query()
                    ->where('sparepart_warehouse_id', $warehouse->id)
                    ->where('material_code_sap', $materialCode)
                    ->first()
                : null;

            $binLokasi = $overrideBin
                ?? (trim((string) ($item->assigned_bin_lokasi ?? '')) ?: null)
                ?? (trim((string) ($stock?->bin_lokasi ?? '')) ?: '-');

            $qtyFallback = $item->qty_received !== null
                ? (float) $item->qty_received
                : (float) ($item->qty_sent ?? $batchItem?->quantity ?? $detail?->quantity ?? 0);

            $payload = $this->buildSingleLabelPayload(
                stock: $stock,
                warehouse: $warehouse,
                materialCode: $materialCode,
                description: (string) ($batchItem?->description ?: ($detail?->description ?: ($stock?->description ?? '-'))),
                uom: (string) ($batchItem?->uom ?: ($detail?->uoi ?: ($stock?->uom ?: 'EA'))),
                binLokasi: $binLokasi,
                qtyBoh: $stock !== null ? (float) $stock->qty_boh : $qtyFallback,
            );

            for ($i = 0; $i < $copies; $i++) {
                $labels[] = $payload;
            }
        }

        return $labels;
    }

    private function resolveWarehouseFromSloc(?string $rawSloc): ?SparepartWarehouse
    {
        if (! is_string($rawSloc) || trim($rawSloc) === '') {
            return null;
        }

        $normalized = Str::upper(trim(Str::before($rawSloc, ' ')));

        return SparepartWarehouse::query()
            ->where('storage_location', $normalized)
            ->first();
    }

    /**
     * @return array{
     *     stock: ?SparepartStock,
     *     sloc: string,
     *     warehouse_name: string,
     *     material_code: string,
     *     description: string,
     *     bin_lokasi: string,
     *     uom: string,
     *     mrp_abc: string,
     *     min_max: string,
     *     material_group: string,
     *     purchasing_group: string,
     *     material_type: string,
     *     valuation_type: ?string,
     *     qty_boh: string,
     *     barcode: string,
     *     qr: string
     * }
     */
    private function buildSingleLabelPayload(
        ?SparepartStock $stock,
        ?SparepartWarehouse $warehouse,
        string $materialCode,
        string $description,
        string $uom,
        string $binLokasi,
        float $qtyBoh,
    ): array {
        $cleanCode = trim($materialCode) !== '' ? trim($materialCode) : 'UNKNOWN';
        $sloc = strtoupper(trim((string) ($warehouse?->storage_location ?? '-')));
        $warehouseName = trim((string) ($warehouse?->name ?? 'GUDANG SPAREPART'));

        $descFlat = trim((string) preg_replace('/\s+/u', ' ', str_replace(["\r\n", "\n", "\r", "\t"], ' ', $description)));

        $mrpParts = array_values(array_filter([
            $stock?->mrp_type ? strtoupper(trim($stock->mrp_type)) : null,
            $stock?->abc_indicator ? 'ABC '.strtoupper(trim($stock->abc_indicator)) : null,
        ]));

        $qtyBohFormatted = rtrim(rtrim(number_format($qtyBoh, 2, ',', '.'), '0'), ',');
        if ($qtyBohFormatted === '') {
            $qtyBohFormatted = '0';
        }

        $formatCompactNum = static function (mixed $val): ?string {
            if ($val === null || $val === '') {
                return null;
            }

            return rtrim(rtrim(number_format((float) $val, 2, ',', '.'), '0'), ',');
        };
        $minVal = $formatCompactNum($stock?->min_reorder_point);
        $maxVal = $formatCompactNum($stock?->max_stock_level);
        $minMax = ($minVal !== null || $maxVal !== null)
            ? ($minVal ?? '0').' / '.($maxVal ?? '-')
            : '-';

        return [
            'stock' => $stock,
            'sloc' => $sloc,
            'warehouse_name' => mb_strtoupper($warehouseName),
            'material_code' => $cleanCode,
            'description' => mb_substr($descFlat !== '' ? $descFlat : '-', 0, 76),
            'bin_lokasi' => trim($binLokasi) !== '' ? trim($binLokasi) : '-',
            'uom' => strtoupper(trim($uom) !== '' ? trim($uom) : 'EA'),
            'mrp_abc' => $mrpParts !== [] ? implode(' · ', $mrpParts) : 'ZSP',
            'min_max' => $minMax,
            'material_group' => trim((string) ($stock?->material_group ?: '-')),
            'purchasing_group' => trim((string) ($stock?->purchasing_group ?: '-')),
            'material_type' => strtoupper(trim((string) ($stock?->material_type ?: 'ZSP'))),
            'valuation_type' => $stock?->valuation_type ? strtoupper(trim($stock->valuation_type)) : null,
            'qty_boh' => $qtyBohFormatted,
            'barcode' => $this->barcodeService->toDataUri($cleanCode, heightPx: 64, moduleWidth: 2),
            'qr' => $this->generateQrDataUri($cleanCode),
        ];
    }

    private function generateQrDataUri(string $content): string
    {
        try {
            $png = QrCode::format('png')->size(140)->margin(0)->generate($content);

            return 'data:image/png;base64,'.base64_encode((string) $png);
        } catch (\Throwable) {
            $svg = QrCode::format('svg')->size(140)->margin(0)->generate($content);

            return 'data:image/svg+xml;base64,'.base64_encode((string) $svg);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $labels
     */
    private function renderLabelPdf(array $labels, bool $showBoh, string $filename): Response
    {
        $logoPath = public_path('images/logo/logo-pupuk-kaltim-hitam.png');
        $logoBase64 = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : '';

        // Ukuran fisik sama persis dengan Label Material Receiving: 3in x 2in landscape ([0, 0, 144, 216] pt)
        $pdf = Pdf::loadView('pdf.sparepart-stock-label', [
            'labels' => $labels,
            'showBoh' => $showBoh,
            'logo' => $logoBase64,
            'printedAt' => now()->format('d/m/Y'),
        ])->setPaper([0, 0, 144, 216], 'landscape');

        return $pdf->stream($filename);
    }
}
