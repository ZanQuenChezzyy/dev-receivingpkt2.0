<?php

namespace App\Filament\PlanningSparepart\Resources\RolItems\Pages;

use App\Filament\PlanningSparepart\Resources\RolItems\RolItemResource;
use App\Services\PlanningSparepart\RolSparepartImportService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManageRolItems extends ManageRecords
{
    protected static string $resource = RolItemResource::class;

    protected function getHeaderActions(): array
    {
        $canImport = Auth::user()?->can('Import Planning Sparepart') ?? false;

        return [
            Action::make('import_rol_excel')
                ->label('Impor Excel ROL & MMM')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('primary')
                ->visible($canImport)
                ->form([
                    FileUpload::make('excel_file')
                        ->label('File Excel ROL Sparepart (.xlsx)')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ])
                        ->disk('local')
                        ->directory('imports/perencanaan_sparepart')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $relativePath = (string) ($data['excel_file'] ?? '');
                    $fullPath = Storage::disk('local')->path($relativePath);

                    $summary = app(RolSparepartImportService::class)->import($fullPath, Auth::id());

                    Notification::make()
                        ->title('Impor ROL Sparepart Selesai')
                        ->body(sprintf(
                            '%d periode, %s item ROL, %s baris MMM, %d baris progress PIC, %d baris rotor, dan %d baris nomor asset berhasil diperbarui.',
                            $summary['periods'],
                            number_format($summary['rol_items'], 0, ',', '.'),
                            number_format($summary['mmm_requests'], 0, ',', '.'),
                            $summary['pic_progresses'],
                            $summary['rotor_rows'],
                            $summary['asset_rows'],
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
                        fputcsv($out, ['Periode', 'Material Code', 'Deskripsi', 'Mvt Type', 'Prioritas', 'Critical', 'ABC', 'MRP', 'PG', 'BOH', 'ROP', 'Max', 'Order Gabungan', 'Draft PR', 'Create PR', 'PIC', 'Status Rotor']);
                        $query->chunk(500, function ($rows) use ($out): void {
                            foreach ($rows as $row) {
                                fputcsv($out, [
                                    $row->period?->name,
                                    $row->material_code,
                                    $row->description,
                                    $row->mvt_type,
                                    $row->priority,
                                    $row->is_critical ? 'YES' : 'TIDAK',
                                    $row->abc_indicator,
                                    $row->mrp_type,
                                    $row->purchasing_group,
                                    $row->boh,
                                    $row->rop,
                                    $row->max_stock,
                                    $row->qty_order_combined,
                                    $row->draft_pr,
                                    $row->created_pr_number,
                                    $row->pic_name,
                                    $row->rotorEvaluation?->conclusion ?: $row->rotorEvaluation?->recommendation_note,
                                ]);
                            }
                        });
                        fclose($out);
                    }, 'rol-sparepart-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
                }),

            CreateAction::make()->modalWidth('2xl'),
        ];
    }
}
