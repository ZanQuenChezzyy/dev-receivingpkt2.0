<?php

namespace App\Filament\PlanningSparepart\Resources\InvestmentItems\Pages;

use App\Filament\PlanningSparepart\Resources\InvestmentItems\InvestmentItemResource;
use App\Services\PlanningSparepart\InvestmentMonitorImportService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListInvestmentItems extends ListRecords
{
    protected static string $resource = InvestmentItemResource::class;

    protected function getHeaderActions(): array
    {
        $canImport = Auth::user()?->can('Import Planning Sparepart') ?? false;

        return [
            Action::make('import_investment_excel')
                ->label('Impor Excel Investasi Rutin')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('primary')
                ->visible($canImport)
                ->form([
                    TextInput::make('fiscal_year')
                        ->label('Tahun RKAP')
                        ->numeric()
                        ->default(2026)
                        ->required(),
                    FileUpload::make('excel_file')
                        ->label('File Excel Monitoring Investasi (.xlsx)')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ])
                        ->disk('local')
                        ->directory('imports/perencanaan_sparepart')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $fullPath = Storage::disk('local')->path((string) $data['excel_file']);
                    $year = (int) ($data['fiscal_year'] ?? 2026);
                    $summary = app(InvestmentMonitorImportService::class)->import($fullPath, $year);

                    Notification::make()
                        ->title("Impor Investasi Rutin {$year} Selesai")
                        ->body(sprintf(
                            '%d item utama dan %d baris MR/SR/PR/PO diimpor. Total RKAP: Rp %s M.',
                            $summary['items'],
                            $summary['lines'],
                            number_format($summary['total_rkap'] / 1_000_000_000, 2, ',', '.'),
                        ))
                        ->success()
                        ->send();
                }),

            Action::make('export_csv')
                ->label('Ekspor CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(function (): StreamedResponse {
                    $query = $this->getFilteredTableQuery();

                    return response()->streamDownload(function () use ($query): void {
                        $out = fopen('php://output', 'w');
                        fputcsv($out, ['No', 'Nama Item', 'UKPA', 'Jenis Investasi', 'Kategori', 'Asal', 'Jalur', 'Jenis Daan', 'RKAP (Rp)', 'Nilai PO (Rp)', 'Realisasi (Rp)', 'Prognosa (Rp)', 'Status Ramon', 'PIC', 'Update Terakhir']);
                        $query->chunk(200, function ($rows) use ($out): void {
                            foreach ($rows as $row) {
                                fputcsv($out, [
                                    $row->item_no,
                                    $row->item_name,
                                    $row->ukpa,
                                    $row->investment_type,
                                    $row->category_group,
                                    $row->origin_type,
                                    $row->procurement_channel,
                                    $row->procurement_type,
                                    $row->rkap_amount,
                                    $row->total_po_value,
                                    $row->total_realization_year,
                                    $row->total_prognosa_year,
                                    $row->status_ramon,
                                    $row->pic_names,
                                    $row->recent_update,
                                ]);
                            }
                        });
                        fclose($out);
                    }, 'investasi-rutin-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
                }),
        ];
    }
}
