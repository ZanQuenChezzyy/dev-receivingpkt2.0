<?php

namespace App\Http\Controllers;

use App\Models\SparepartStock;
use App\Models\User;
use App\Services\Code128BarcodeService;
use App\Services\SparepartWarehouseAccessService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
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

    private function authorizeLabelPrint(Request $request): void
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $allowed = $this->accessService->canManageAllWarehouses($user)
            || $user->can('View Any Sparepart Stock')
            || $user->can('View Sparepart Stock');

        abort_unless($allowed, 403, 'Anda tidak memiliki akses untuk mencetak label stok gudang.');
    }

    private function normalizeCopies(int $copies): int
    {
        return max(1, min(50, $copies));
    }

    /**
     * @param  Collection<int, SparepartStock>  $stocks
     * @return list<array{
     *     stock: SparepartStock,
     *     sloc: string,
     *     warehouse_name: string,
     *     material_code: string,
     *     description: string,
     *     bin_lokasi: string,
     *     uom: string,
     *     mrp_abc: string,
     *     material_group: string,
     *     valuation_type: ?string,
     *     qty_boh: string,
     *     barcode: string,
     *     qr: string
     * }>
     */
    private function buildLabelPayloads(Collection $stocks, int $copies): array
    {
        $labels = [];

        foreach ($stocks as $stock) {
            $materialCode = trim((string) $stock->material_code_sap);
            $sloc = strtoupper(trim((string) ($stock->warehouse?->storage_location ?? '-')));
            $warehouseName = trim((string) ($stock->warehouse?->name ?? 'GUDANG SPAREPART'));

            $rawDesc = (string) ($stock->description ?? '-');
            $descFlat = trim((string) preg_replace('/\s+/u', ' ', str_replace(["\r\n", "\n", "\r", "\t"], ' ', $rawDesc)));

            $mrpParts = array_values(array_filter([
                $stock->mrp_type ? strtoupper(trim($stock->mrp_type)) : null,
                $stock->abc_indicator ? 'ABC '.strtoupper(trim($stock->abc_indicator)) : null,
            ]));

            $qtyBohFormatted = rtrim(rtrim(number_format((float) $stock->qty_boh, 2, ',', '.'), '0'), ',');
            $formatCompactNum = static function (mixed $val): ?string {
                if ($val === null || $val === '') {
                    return null;
                }

                return rtrim(rtrim(number_format((float) $val, 2, ',', '.'), '0'), ',');
            };
            $minVal = $formatCompactNum($stock->min_reorder_point);
            $maxVal = $formatCompactNum($stock->max_stock_level);
            $minMax = ($minVal !== null || $maxVal !== null)
                ? ($minVal ?? '0').' / '.($maxVal ?? '-')
                : '-';

            $barcode = $this->barcodeService->toDataUri($materialCode, heightPx: 64, moduleWidth: 2);
            $qr = $this->generateQrDataUri($materialCode);

            $payload = [
                'stock' => $stock,
                'sloc' => $sloc,
                'warehouse_name' => mb_strtoupper($warehouseName),
                'material_code' => $materialCode,
                'description' => mb_substr($descFlat !== '' ? $descFlat : '-', 0, 76),
                'bin_lokasi' => trim((string) ($stock->bin_lokasi ?: '-')),
                'uom' => strtoupper(trim((string) ($stock->uom ?: 'EA'))),
                'mrp_abc' => $mrpParts !== [] ? implode(' · ', $mrpParts) : 'ZSP',
                'min_max' => $minMax,
                'material_group' => trim((string) ($stock->material_group ?: '-')),
                'purchasing_group' => trim((string) ($stock->purchasing_group ?: '-')),
                'material_type' => strtoupper(trim((string) ($stock->material_type ?: 'ZSP'))),
                'valuation_type' => $stock->valuation_type ? strtoupper(trim($stock->valuation_type)) : null,
                'qty_boh' => $qtyBohFormatted,
                'barcode' => $barcode,
                'qr' => $qr,
            ];

            for ($i = 0; $i < $copies; $i++) {
                $labels[] = $payload;
            }
        }

        return $labels;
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
