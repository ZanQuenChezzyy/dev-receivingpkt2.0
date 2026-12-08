<?php

namespace App\Filament\PlanningNonSp\Pages;

use App\Enums\PlanningCommodityGroup;
use App\Models\PlanningClarificationLetter;
use App\Models\PlanningMaterial;
use App\Models\PlanningOeRecord;
use App\Models\PlanningPurchaseRequisition;
use App\Models\PlanningTaxRate;
use App\Models\PlanningTkdnForm;
use App\Models\User;
use App\Services\OwnerEstimateCalculatorService;
use App\Services\PlanningChemicalImportService;
use App\Services\PlanningChemicalOeService;
use App\Services\PlanningChemicalPrTextService;
use App\Services\PlanningSpekPdfService;
use App\Services\PlanningTkdnFormService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Resources\Concerns\HasTabs;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class ChemicalPrCenter extends Page implements HasTable
{
    use HasTabs;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-beaker';

    protected static string|BackedEnum|null $activeNavigationIcon = 'heroicon-s-beaker';

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 12;

    protected static ?string $slug = 'pusat-pr-bahan-kimia';

    protected string $view = 'filament.planning-non-sp.pages.chemical-pr-center';

    /** @var array<string, mixed>|null */
    protected ?array $summaryCache = null;

    public static function getNavigationLabel(): string
    {
        return 'Pusat PR Bahan Kimia';
    }

    public function getTitle(): string
    {
        return 'Pusat PR Bahan Kimia';
    }

    public function mount(): void
    {
        $this->loadDefaultActiveTab();
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'all';
    }

    public function updatedActiveTab(): void
    {
        $this->resetTable();
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('setTaxRates')
                    ->label('Atur Kurs Pajak Mingguan')
                    ->icon('heroicon-o-currency-dollar')
                    ->color('info')
                    ->modalHeading('Pengaturan Kurs Pajak Mingguan')
                    ->modalDescription('Kurs pajak yang disimpan langsung digunakan pada Header Note Teks PR SAP untuk seluruh material bahan kimia.')
                    ->modalIcon('heroicon-o-currency-dollar')
                    ->modalWidth('xl')
                    ->modalSubmitActionLabel('Simpan Kurs Pajak')
                    ->visible(fn (): bool => (bool) auth()->user()?->can('Draft Planning Pr'))
                    ->fillForm(function (): array {
                        $latest = Schema::hasTable('planning_tax_rates') ? PlanningTaxRate::latestActive() : null;

                        return [
                            'period_start' => $latest?->period_start?->toDateString() ?? now()->startOfWeek()->toDateString(),
                            'period_end' => $latest?->period_end?->toDateString() ?? now()->endOfWeek()->toDateString(),
                            'usd_rate' => $latest?->usd_rate ?? 0,
                            'eur_rate' => $latest?->eur_rate ?? 0,
                            'jpy_rate' => $latest?->jpy_rate ?? 0,
                            'sgd_rate' => $latest?->sgd_rate ?? 0,
                            'source_note' => $latest?->source_note ?? 'Kurs Pajak Bea Cukai Mingguan',
                        ];
                    })
                    ->schema([
                        Section::make('Periode Berlaku')
                            ->icon('heroicon-o-calendar-days')
                            ->compact()
                            ->schema([
                                Grid::make(['default' => 1, 'sm' => 2])->schema([
                                    DatePicker::make('period_start')
                                        ->label('Berlaku Mulai')
                                        ->native(false)
                                        ->displayFormat('d/m/Y')
                                        ->required(),
                                    DatePicker::make('period_end')
                                        ->label('Berlaku Sampai')
                                        ->native(false)
                                        ->displayFormat('d/m/Y')
                                        ->required(),
                                ]),
                            ]),
                        Section::make('Nilai Kurs Valuta Asing')
                            ->icon('heroicon-o-banknotes')
                            ->compact()
                            ->schema([
                                Grid::make(['default' => 1, 'sm' => 2])->schema([
                                    TextInput::make('usd_rate')->label('1 USD (Dolar AS)')->prefix('Rp')->numeric()->required(),
                                    TextInput::make('eur_rate')->label('1 EUR (Euro)')->prefix('Rp')->numeric()->required(),
                                    TextInput::make('jpy_rate')->label('1 JPY (Yen Jepang)')->prefix('Rp')->numeric()->required(),
                                    TextInput::make('sgd_rate')->label('1 SGD (Dolar Singapura)')->prefix('Rp')->numeric()->required(),
                                ]),
                                TextInput::make('source_note')
                                    ->label('Referensi KMK / Sumber')
                                    ->placeholder('Contoh: KMK No. .../MK.10/2026')
                                    ->prefixIcon('heroicon-o-document-text')
                                    ->maxLength(255),
                            ]),
                    ])
                    ->action(function (array $data): void {
                        PlanningTaxRate::query()->create([
                            'period_start' => $data['period_start'],
                            'period_end' => $data['period_end'],
                            'usd_rate' => (float) $data['usd_rate'],
                            'eur_rate' => (float) $data['eur_rate'],
                            'jpy_rate' => (float) $data['jpy_rate'],
                            'sgd_rate' => (float) $data['sgd_rate'],
                            'source_note' => $data['source_note'] ?? null,
                            'updated_by' => auth()->id(),
                        ]);

                        $this->summaryCache = null;

                        Notification::make()
                            ->title('Kurs Pajak Diperbarui')
                            ->body('Header Note Teks PR SAP kini otomatis menggunakan kurs mingguan terbaru.')
                            ->success()
                            ->send();
                    }),

                Action::make('importChemicalCsv')
                    ->label('Import Stok CSV')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('primary')
                    ->modalHeading('Import Data Stok Bahan Kimia (CSV)')
                    ->modalDescription('Unggah berkas CSV atau tempel data langsung untuk memperbarui BOH, BOO, QC, pemakaian bulanan, ROP, dan jadwal rencana PR.')
                    ->modalIcon('heroicon-o-arrow-up-tray')
                    ->modalWidth('xl')
                    ->modalSubmitActionLabel('Proses Import Stok')
                    ->visible(fn (): bool => (bool) auth()->user()?->can('Update Planning Material'))
                    ->schema([
                        Section::make('Sumber Data Stok')
                            ->compact()
                            ->schema([
                                FileUpload::make('csv_file')
                                    ->label('Unggah Berkas CSV (Format Sheet Chemical)')
                                    ->disk('local')
                                    ->directory('planning-imports')
                                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                                    ->helperText('Gunakan aksi Unduh Template CSV untuk mendapatkan urutan kolom yang sesuai.'),
                                Textarea::make('csv_paste')
                                    ->label('Atau Tempel Langsung Data CSV')
                                    ->rows(6)
                                    ->placeholder('material_code,name,uom,boh,boo,qc_qty,monthly_usage,rop,max_stock,delivery_time_days,total_lead_time_days,planned_pr_date'),
                            ]),
                    ])
                    ->action(function (array $data): void {
                        $content = '';
                        if (! empty($data['csv_file']) && Storage::disk('local')->exists((string) $data['csv_file'])) {
                            $content = (string) Storage::disk('local')->get((string) $data['csv_file']);
                        } elseif (! empty($data['csv_paste'])) {
                            $content = (string) $data['csv_paste'];
                        }

                        if (trim($content) === '') {
                            Notification::make()->title('Data CSV Kosong')->warning()->send();

                            return;
                        }

                        $res = app(PlanningChemicalImportService::class)->importStockCsvContent($content);
                        $this->summaryCache = null;

                        Notification::make()
                            ->title('Import Stok Bahan Kimia Selesai')
                            ->body("{$res['imported']} material diperbarui ({$res['skipped']} baris dilewati).")
                            ->success()
                            ->send();
                    }),

                Action::make('downloadCsvTemplate')
                    ->label('Unduh Template CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->action(function (): StreamedResponse {
                        $csv = app(PlanningChemicalImportService::class)->sampleStockCsv();

                        return response()->streamDownload(static function () use ($csv): void {
                            echo $csv;
                        }, 'template_stok_bahan_kimia.csv', ['Content-Type' => 'text/csv']);
                    }),
            ])
                ->label('Kelola Data')
                ->icon('heroicon-o-squares-plus')
                ->color('primary')
                ->button(),
        ];
    }

    /**
     * Menghitung klasifikasi 5 status stok dan keterkaitan OE/PR sekali per request.
     *
     * @return array{
     *     counts: array<string, int>,
     *     total_materials: int,
     *     total_oes: int,
     *     total_tkdn: int,
     *     status_map: array<string, array{key: string, label: string, reason: string}>,
     *     ids_by_status: array<string, list<int>>,
     *     oe_by_code: \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, PlanningOeRecord>>,
     *     tkdn_by_pr: \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, PlanningTkdnForm>>,
     *     latest_tax_rate: ?PlanningTaxRate
     * }
     */
    protected function getChemicalSummary(): array
    {
        if ($this->summaryCache !== null) {
            return $this->summaryCache;
        }

        $materials = Schema::hasTable('planning_materials')
            ? PlanningMaterial::query()
                ->where('commodity_group', PlanningCommodityGroup::ChemicalMethanol->value)
                ->orderBy('name')
                ->get()
            : collect();

        $allOes = Schema::hasTable('planning_oe_records')
            ? PlanningOeRecord::query()->latest('id')->get()
            : collect();

        $allPrs = Schema::hasTable('planning_purchase_requisitions')
            ? PlanningPurchaseRequisition::query()
                ->with('items')
                ->where('commodity_group', PlanningCommodityGroup::ChemicalMethanol->value)
                ->get()
            : collect();

        $allTkdn = Schema::hasTable('planning_tkdn_forms')
            ? PlanningTkdnForm::query()->latest('id')->get()
            : collect();

        $counts = ['urgent' => 0, 'soon' => 0, 'pr' => 0, 'ok' => 0, 'cek' => 0, 'ada_oe' => 0];
        $idsByStatus = ['urgent' => [], 'soon' => [], 'pr' => [], 'ok' => [], 'cek' => [], 'ada_oe' => []];
        $statusMap = [];
        $oeByCode = $allOes->groupBy('material_code');

        foreach ($materials as $mat) {
            $hasActivePr = $allPrs->contains(
                fn (PlanningPurchaseRequisition $pr): bool => (int) $pr->current_stage < 8
                    && $pr->items->contains('material_code', $mat->material_code)
            );
            $status = $mat->chemicalPlanStatus($hasActivePr);
            $statusMap[$mat->material_code] = $status;
            $counts[$status['key']]++;
            $idsByStatus[$status['key']][] = (int) $mat->id;

            if ($oeByCode->has($mat->material_code)) {
                $counts['ada_oe']++;
                $idsByStatus['ada_oe'][] = (int) $mat->id;
            }
        }

        $this->summaryCache = [
            'counts' => $counts,
            'total_materials' => $materials->count(),
            'total_oes' => $allOes->count(),
            'total_tkdn' => $allTkdn->count(),
            'status_map' => $statusMap,
            'ids_by_status' => $idsByStatus,
            'oe_by_code' => $oeByCode,
            'tkdn_by_pr' => $allTkdn->groupBy('pr_number'),
            'latest_tax_rate' => Schema::hasTable('planning_tax_rates') ? PlanningTaxRate::latestActive() : null,
        ];

        return $this->summaryCache;
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $summary = $this->getChemicalSummary();
        $counts = $summary['counts'];
        $ids = $summary['ids_by_status'];

        return [
            'all' => Tab::make('Semua Material')
                ->badge($summary['total_materials']),

            'urgent' => Tab::make('Segera Buat PR')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('id', $ids['urgent'] ?: [0]))
                ->badge($counts['urgent'])
                ->badgeColor('danger'),

            'soon' => Tab::make('Siapkan PR (≤30 Hr)')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('id', $ids['soon'] ?: [0]))
                ->badge($counts['soon'])
                ->badgeColor('warning'),

            'pr' => Tab::make('Sudah Ada PR / PO')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('id', $ids['pr'] ?: [0]))
                ->badge($counts['pr'])
                ->badgeColor('info'),

            'ok' => Tab::make('Stok Aman')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('id', $ids['ok'] ?: [0]))
                ->badge($counts['ok'])
                ->badgeColor('success'),

            'cek' => Tab::make('Cek Manual')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('id', $ids['cek'] ?: [0]))
                ->badge($counts['cek'])
                ->badgeColor('gray'),

            'ada_oe' => Tab::make('Ada Riwayat OE')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('id', $ids['ada_oe'] ?: [0]))
                ->badge($counts['ada_oe'])
                ->badgeColor('primary'),
        ];
    }

    public function table(Table $table): Table
    {
        $spekService = app(PlanningSpekPdfService::class);
        $canDraft = (bool) auth()->user()?->can('Draft Planning Pr');

        return $table
            ->query(fn (): Builder => PlanningMaterial::query()
                ->where('commodity_group', PlanningCommodityGroup::ChemicalMethanol->value))
            ->modifyQueryUsing(fn (Builder $query): Builder => $this->modifyQueryWithActiveTab($query))
            ->defaultSort('name', 'asc')
            ->columns([
                ColumnGroup::make('Informasi Material', [
                    TextColumn::make('material_code')
                        ->label('Kode SAP')
                        ->icon('heroicon-m-hashtag')
                        ->iconColor('primary')
                        ->color('primary')
                        ->weight(FontWeight::Bold)
                        ->fontFamily('mono')
                        ->copyable()
                        ->copyMessage('Kode material SAP disalin!')
                        ->description(fn (PlanningMaterial $record): string => $record->spec_reference ?: 'Buku Spesifikasi Rev 2')
                        ->searchable()
                        ->sortable(),

                    TextColumn::make('name')
                        ->label('Nama Bahan Kimia')
                        ->weight(FontWeight::SemiBold)
                        ->searchable()
                        ->sortable()
                        ->limit(40)
                        ->tooltip(fn (PlanningMaterial $record): string => $record->name)
                        ->description(fn (PlanningMaterial $record): string => collect([
                            $record->manufacturer,
                            $record->purchasing_group ? 'PG '.$record->purchasing_group : null,
                        ])->filter()->implode(' • ') ?: '-'),
                ]),

                ColumnGroup::make('Stok & Evaluasi ROP', [
                    TextColumn::make('boh')
                        ->label('BOH / BOOH')
                        ->numeric(decimalPlaces: 0, decimalSeparator: ',', thousandsSeparator: '.')
                        ->suffix(fn (PlanningMaterial $record): string => ' '.$record->uom)
                        ->description(fn (PlanningMaterial $record): string => 'BOOH: '.number_format($record->booh(), 0, ',', '.').' • QC: '.number_format((float) $record->qc_qty, 0, ',', '.'))
                        ->sortable(),

                    TextColumn::make('rop')
                        ->label('ROP & Pemakaian')
                        ->numeric(decimalPlaces: 0, decimalSeparator: ',', thousandsSeparator: '.')
                        ->suffix(fn (PlanningMaterial $record): string => ' '.$record->uom)
                        ->description(fn (PlanningMaterial $record): string => 'Pakai/bln: '.number_format((float) $record->monthly_usage, 0, ',', '.'))
                        ->sortable(),

                    TextColumn::make('planned_pr_date')
                        ->label('Rencana PR / Habis')
                        ->icon(Heroicon::CalendarDays)
                        ->iconColor('gray')
                        ->date('d M Y')
                        ->placeholder('Belum dijadwalkan')
                        ->description(fn (PlanningMaterial $record): string => 'Habis BOH: '.($record->estimatedDepletionDateBoh()?->translatedFormat('d M Y') ?? '-'))
                        ->sortable(),
                ]),

                ColumnGroup::make('Status & Dokumen', [
                    TextColumn::make('plan_status')
                        ->label('Status Stok')
                        ->badge()
                        ->state(fn (PlanningMaterial $record): string => $this->getChemicalSummary()['status_map'][$record->material_code]['label'] ?? 'Cek Manual')
                        ->color(fn (PlanningMaterial $record): string => match ($this->getChemicalSummary()['status_map'][$record->material_code]['key'] ?? 'cek') {
                            'urgent' => 'danger',
                            'soon' => 'warning',
                            'pr' => 'info',
                            'ok' => 'success',
                            default => 'gray',
                        })
                        ->tooltip(fn (PlanningMaterial $record): string => $this->getChemicalSummary()['status_map'][$record->material_code]['reason'] ?? ''),

                    TextColumn::make('oe_summary')
                        ->label('Riwayat OE / PR')
                        ->badge()
                        ->state(function (PlanningMaterial $record): string {
                            $oes = $this->getChemicalSummary()['oe_by_code']->get($record->material_code, collect());
                            if ($oes->isEmpty()) {
                                return 'Belum Ada OE';
                            }

                            $latest = $oes->first();

                            return $oes->count().' OE • '.$latest->pr_number;
                        })
                        ->color(function (PlanningMaterial $record): string {
                            $oes = $this->getChemicalSummary()['oe_by_code']->get($record->material_code, collect());
                            if ($oes->isEmpty()) {
                                return 'gray';
                            }

                            return $oes->first()->is_draft ? 'warning' : 'primary';
                        })
                        ->description(function (PlanningMaterial $record): string {
                            $oes = $this->getChemicalSummary()['oe_by_code']->get($record->material_code, collect());
                            if ($oes->isEmpty()) {
                                return 'Siap hitung OE baru';
                            }

                            $latest = $oes->first();

                            return 'Total: Rp '.number_format((float) $latest->total_oe_idr, 0, ',', '.');
                        }),

                    TextColumn::make('spek_status')
                        ->label('SPEK PDF')
                        ->badge()
                        ->state(fn (PlanningMaterial $record): string => $spekService->hasSpekPdf($record->material_code) ? 'Tersedia' : 'Kosong')
                        ->color(fn (PlanningMaterial $record): string => $spekService->hasSpekPdf($record->material_code) ? 'success' : 'gray')
                        ->icon(fn (PlanningMaterial $record): string => $spekService->hasSpekPdf($record->material_code) ? 'heroicon-m-document-check' : 'heroicon-m-document')
                        ->toggleable(),
                ]),
            ])
            ->filters([
                SelectFilter::make('oe_presence')
                    ->label('Ketersediaan OE')
                    ->native(false)
                    ->options([
                        'has_oe' => 'Sudah Ada Riwayat OE',
                        'has_draft' => 'Ada Draft OE (Belum No. PR)',
                        'no_oe' => 'Belum Ada OE',
                    ])
                    ->query(function (Builder $query, array $data): void {
                        $val = $data['value'] ?? null;
                        if (! $val || ! Schema::hasTable('planning_oe_records')) {
                            return;
                        }

                        if ($val === 'has_oe') {
                            $codes = PlanningOeRecord::query()->distinct()->pluck('material_code')->filter()->all();
                            $query->whereIn('material_code', $codes ?: ['__none__']);
                        } elseif ($val === 'has_draft') {
                            $codes = PlanningOeRecord::query()->where('is_draft', true)->distinct()->pluck('material_code')->filter()->all();
                            $query->whereIn('material_code', $codes ?: ['__none__']);
                        } elseif ($val === 'no_oe') {
                            $codes = PlanningOeRecord::query()->distinct()->pluck('material_code')->filter()->all();
                            if ($codes !== []) {
                                $query->whereNotIn('material_code', $codes);
                            }
                        }
                    }),

                SelectFilter::make('is_import')
                    ->label('Kategori Pengadaan')
                    ->native(false)
                    ->options([
                        '1' => 'Material Impor',
                        '0' => 'Non-Impor / Lokal',
                    ]),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->recordActions([
                ActionGroup::make([
                    Action::make('viewDetail')
                        ->label('Detail, Riwayat OE & Teks PR SAP')
                        ->icon('heroicon-o-document-text')
                        ->color('primary')
                        ->slideOver()
                        ->modalWidth('5xl')
                        ->modalHeading(fn (PlanningMaterial $record): string => "[{$record->material_code}] {$record->name}")
                        ->modalDescription('Ringkasan stok, riwayat OE/HPS, Form TKDN, surat klarifikasi, dan Teks PR SAP siap salin.')
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Tutup')
                        ->modalContent(function (PlanningMaterial $record) use ($spekService): View {
                            $oes = Schema::hasTable('planning_oe_records')
                                ? PlanningOeRecord::query()->where('material_code', $record->material_code)->latest('id')->get()
                                : collect();
                            $prNumbers = $oes->pluck('pr_number')->filter()->unique()->values()->all();
                            $tkdns = Schema::hasTable('planning_tkdn_forms') && $prNumbers !== []
                                ? PlanningTkdnForm::query()->whereIn('pr_number', $prNumbers)->latest('id')->get()
                                : collect();
                            $letters = Schema::hasTable('planning_clarification_letters') && $prNumbers !== []
                                ? PlanningClarificationLetter::query()->whereIn('pr_number', $prNumbers)->latest('letter_date')->latest('id')->get()
                                : collect();
                            $prText = app(PlanningChemicalPrTextService::class)->buildForMaterial(
                                $record->material_code,
                                $oes->first()?->eta_date,
                            );

                            return view('filament.planning-non-sp.partials.chemical-detail-modal', [
                                'material' => $record,
                                'status' => $this->getChemicalSummary()['status_map'][$record->material_code] ?? $record->chemicalPlanStatus(false),
                                'hasSpek' => $spekService->hasSpekPdf($record->material_code),
                                'oes' => $oes,
                                'tkdns' => $tkdns,
                                'letters' => $letters,
                                'prText' => $prText,
                            ]);
                        }),

                    Action::make('createOe')
                        ->label('Buat OE Baru (Kalkulator)')
                        ->icon('heroicon-o-calculator')
                        ->color('primary')
                        ->slideOver()
                        ->modalWidth('4xl')
                        ->modalIcon('heroicon-o-calculator')
                        ->modalHeading(fn (PlanningMaterial $record): string => $record->material_code === '3000023'
                            ? 'Kalkulator OE Methanol (Methanex)'
                            : "Kalkulator OE Non-Methanol — {$record->name}")
                        ->modalDescription('Nomor PR SAP dapat dikosongkan untuk menyimpan sebagai Draft OE terlebih dahulu.')
                        ->modalSubmitActionLabel('Simpan OE ke Rekap')
                        ->visible(fn (): bool => $canDraft)
                        ->fillForm(function (PlanningMaterial $record): array {
                            $lastOe = PlanningOeRecord::query()
                                ->where('material_code', $record->material_code)
                                ->latest('id')
                                ->first();
                            $etaDays = (int) ($record->delivery_time_days ?? 45);
                            $taxRate = Schema::hasTable('planning_tax_rates') ? PlanningTaxRate::latestActive() : null;

                            return [
                                'kind' => $record->material_code === '3000023' ? 'methanol' : 'non_methanol',
                                'pr_number' => '',
                                'quantity' => null,
                                'last_po_no' => $lastOe?->po_realization_no ?: ($lastOe?->last_po_no ?? ''),
                                'last_po_price_idr' => $lastOe?->po_net_price_idr ?? $lastOe?->last_po_price_idr,
                                'last_po_date' => $lastOe?->po_realization_date?->toDateString() ?? $lastOe?->last_po_date?->toDateString(),
                                'estimation_date' => now()->toDateString(),
                                'eta_date' => now()->addDays(max(7, $etaDays))->toDateString(),
                                'cif_percent' => $lastOe?->cif_percent ?? 3.17,
                                'final_unit_price_idr' => null,
                                'methanex_price_usd' => $lastOe?->methanex_price_usd,
                                'methanex_period' => now()->translatedFormat('F Y'),
                                'margin_usd' => $lastOe?->margin_usd ?? 15,
                                'hedging_usd' => $lastOe?->hedging_usd ?? 5,
                                'usd_idr_rate' => $taxRate?->usd_rate ?: ($lastOe?->usd_idr_rate ?? 16000),
                                'notes' => '',
                            ];
                        })
                        ->schema(fn (PlanningMaterial $record): array => $this->buildOeFormSchema($record))
                        ->action(function (PlanningMaterial $record, array $data): void {
                            $user = Auth::user();
                            if (! $user instanceof User) {
                                return;
                            }

                            $payload = [
                                ...$data,
                                'material_code' => $record->material_code,
                                'material_name' => $record->name,
                                'purchasing_group' => $record->purchasing_group,
                                'uom' => $record->uom ?: 'Kg',
                                'method' => $record->material_code === '3000023' ? 'Methanex' : 'Present Value',
                                'source_label' => 'ME5A',
                            ];

                            try {
                                $service = app(PlanningChemicalOeService::class);
                                $saved = $record->material_code === '3000023'
                                    ? $service->saveMethanolOe($user, $payload)
                                    : $service->saveNonMethanolOe($user, $payload);

                                $this->summaryCache = null;

                                Notification::make()
                                    ->title('OE Berhasil Disimpan')
                                    ->body("OE {$saved->pr_number} tersimpan dengan total Rp ".number_format((float) $saved->total_oe_idr, 0, ',', '.').'.')
                                    ->success()
                                    ->send();
                            } catch (ValidationException $e) {
                                Notification::make()
                                    ->title('Isian OE Belum Lengkap')
                                    ->body(collect($e->errors())->flatten()->implode(' '))
                                    ->danger()
                                    ->send();
                            }
                        }),

                    Action::make('assignDraftPr')
                        ->label('Isi No. PR SAP (Draft OE)')
                        ->icon('heroicon-o-hashtag')
                        ->color('warning')
                        ->modalHeading('Tetapkan Nomor PR SAP pada Draft OE')
                        ->modalDescription('Pilih Draft OE lalu masukkan 10 digit Nomor PR SAP yang sudah diterbitkan.')
                        ->modalWidth('lg')
                        ->modalSubmitActionLabel('Simpan Nomor PR')
                        ->visible(fn (PlanningMaterial $record): bool => $canDraft
                            && $this->getChemicalSummary()['oe_by_code']->get($record->material_code, collect())->contains('is_draft', true))
                        ->schema(fn (PlanningMaterial $record): array => [
                            Select::make('oe_record_id')
                                ->label('Pilih Draft OE')
                                ->options(fn (): array => PlanningOeRecord::query()
                                    ->where('material_code', $record->material_code)
                                    ->where('is_draft', true)
                                    ->latest('id')
                                    ->get()
                                    ->mapWithKeys(fn (PlanningOeRecord $oe): array => [
                                        $oe->id => "{$oe->pr_number} — Qty ".number_format((float) $oe->quantity, 0, ',', '.').' (Rp '.number_format((float) $oe->total_oe_idr, 0, ',', '.').')',
                                    ])
                                    ->all())
                                ->native(false)
                                ->required(),

                            TextInput::make('pr_number')
                                ->label('Nomor PR SAP (10 Digit)')
                                ->prefix('PR')
                                ->placeholder('24000xxxxx')
                                ->length(10)
                                ->required(),
                        ])
                        ->action(function (array $data): void {
                            $user = Auth::user();
                            $oe = PlanningOeRecord::query()->find((int) $data['oe_record_id']);
                            if (! $user instanceof User || ! $oe instanceof PlanningOeRecord) {
                                return;
                            }

                            try {
                                app(PlanningChemicalOeService::class)->assignPrNumberToDraft($oe, (string) $data['pr_number'], $user);
                                $this->summaryCache = null;

                                Notification::make()
                                    ->title('Nomor PR SAP Ditetapkan')
                                    ->body("Draft OE kini tercatat pada PR {$data['pr_number']}.")
                                    ->success()
                                    ->send();
                            } catch (ValidationException $e) {
                                Notification::make()
                                    ->title('Nomor PR Tidak Valid')
                                    ->body(collect($e->errors())->flatten()->implode(' '))
                                    ->danger()
                                    ->send();
                            }
                        }),

                    Action::make('createTkdn')
                        ->label('Terbitkan Form TKDN (> Rp1 M)')
                        ->icon('heroicon-o-document-check')
                        ->color('success')
                        ->slideOver()
                        ->modalWidth('5xl')
                        ->modalIcon('heroicon-o-document-check')
                        ->modalHeading('Formulir Identifikasi Kebutuhan Barang (Form TKDN)')
                        ->modalDescription('Data Manufacture, Ref P3DN, TKDN, BMP, Kategori, dan TKDN Minimum terisi otomatis dari form terakhir material ini.')
                        ->modalSubmitActionLabel('Terbitkan Form TKDN & Ambil Nomor Urut')
                        ->visible(function (PlanningMaterial $record) use ($canDraft): bool {
                            if (! $canDraft) {
                                return false;
                            }

                            return $this->getChemicalSummary()['oe_by_code']
                                ->get($record->material_code, collect())
                                ->contains(fn (PlanningOeRecord $oe): bool => ! $oe->is_draft
                                    && (float) $oe->total_oe_idr > OwnerEstimateCalculatorService::TKDN_THRESHOLD_IDR);
                        })
                        ->fillForm(function (PlanningMaterial $record): array {
                            $eligibleOe = PlanningOeRecord::query()
                                ->where('material_code', $record->material_code)
                                ->where('is_draft', false)
                                ->where('total_oe_idr', '>', OwnerEstimateCalculatorService::TKDN_THRESHOLD_IDR)
                                ->latest('id')
                                ->first();

                            $prNumber = (string) ($eligibleOe?->pr_number ?? '');
                            $oeRows = $prNumber !== ''
                                ? PlanningOeRecord::query()->where('pr_number', $prNumber)->orderBy('id')->get()
                                : collect();

                            $tkdnService = app(PlanningTkdnFormService::class);
                            $items = [];
                            foreach ($oeRows as $row) {
                                $code = (string) ($row->material_code ?? '');
                                $prev = $code !== '' ? $tkdnService->resolvePreviousItemTemplate($code) : null;
                                $mat = $code !== '' ? PlanningMaterial::query()->where('material_code', $code)->first() : null;

                                $items[] = [
                                    'code' => $code,
                                    'name' => $row->material_name,
                                    'manuf' => $prev['manuf'] ?? ($mat?->manufacturer ?? ''),
                                    'spec' => $prev['spec'] ?? $row->material_name,
                                    'qty' => (float) $row->quantity,
                                    'sat' => $row->uom ?: ($mat?->uom ?? 'Kg'),
                                    'total' => (float) $row->total_oe_idr,
                                    'ref' => $prev['ref'] ?? 'Kemenperin P3DN',
                                    'tkdn' => $prev['tkdn'] ?? '',
                                    'bmp' => $prev['bmp'] ?? '-',
                                    'cek' => now()->format('d/m/Y'),
                                    'kat' => $prev['kat'] ?? '',
                                    'min' => $prev['min'] ?? '',
                                ];
                            }

                            return [
                                'pr_number' => $prNumber,
                                'procurement_name' => $items[0]['name'] ?? "Pengadaan PR {$prNumber}",
                                'requesting_unit_name' => 'PP&P',
                                'estimated_need_label' => $oeRows->first()?->eta_date?->translatedFormat('d F Y') ?? now()->addMonths(2)->translatedFormat('F Y'),
                                'notes' => $items !== [] ? ($tkdnService->resolvePreviousItemTemplate((string) $items[0]['code'])['notes'] ?? '') : '',
                                'items' => $items,
                            ];
                        })
                        ->schema([
                            Section::make('Identitas Pengadaan')
                                ->icon('heroicon-o-identification')
                                ->schema([
                                    Grid::make(['default' => 1, 'md' => 4])->schema([
                                        TextInput::make('pr_number')
                                            ->label('No. PR SAP')
                                            ->prefix('PR')
                                            ->required()
                                            ->readOnly(),
                                        TextInput::make('procurement_name')
                                            ->label('Nama Pengadaan')
                                            ->required()
                                            ->columnSpan(['default' => 1, 'md' => 3]),
                                    ]),
                                    Grid::make(['default' => 1, 'md' => 2])->schema([
                                        TextInput::make('requesting_unit_name')
                                            ->label('Unit Kerja Peminta')
                                            ->default('PP&P')
                                            ->required(),
                                        TextInput::make('estimated_need_label')
                                            ->label('Estimasi Kebutuhan Barang')
                                            ->placeholder('Contoh: Februari 2027'),
                                    ]),
                                ]),

                            Section::make('Rincian Pengecekan P3DN Kemenperin')
                                ->icon('heroicon-o-clipboard-document-check')
                                ->schema([
                                    Repeater::make('items')
                                        ->hiddenLabel()
                                        ->addable(false)
                                        ->deletable(false)
                                        ->reorderable(false)
                                        ->itemLabel(fn (array $state): string => trim('['.($state['code'] ?? '-').'] '.($state['name'] ?? '').' — Rp '.number_format((float) ($state['total'] ?? 0), 0, ',', '.')))
                                        ->schema([
                                            Hidden::make('code'),
                                            Hidden::make('name'),
                                            Hidden::make('spec'),
                                            Hidden::make('qty'),
                                            Hidden::make('sat'),
                                            Hidden::make('total'),

                                            Grid::make(['default' => 1, 'md' => 4])->schema([
                                                TextInput::make('manuf')->label('Manufacture / Produsen')->placeholder('PT ...'),
                                                TextInput::make('ref')->label('Ref. Pencatatan P3DN')->default('Kemenperin P3DN'),
                                                TextInput::make('tkdn')->label('Nilai TKDN')->placeholder('42,50%'),
                                                TextInput::make('bmp')->label('Nilai BMP')->default('-'),
                                            ]),
                                            Grid::make(['default' => 1, 'md' => 4])->schema([
                                                TextInput::make('cek')->label('Tanggal Cek P3DN')->placeholder('dd/mm/yyyy'),
                                                TextInput::make('kat')->label('Kategori Barang')->placeholder('Barang Wajib / Dimaksimalkan')->columnSpan(['default' => 1, 'md' => 2]),
                                                TextInput::make('min')->label('TKDN Minimum')->placeholder('40%'),
                                            ]),
                                        ]),

                                    Textarea::make('notes')
                                        ->label('Keterangan / Dasar Pencatatan')
                                        ->rows(2),
                                ]),
                        ])
                        ->action(function (array $data): void {
                            $user = Auth::user();
                            if (! $user instanceof User) {
                                return;
                            }

                            try {
                                $form = app(PlanningTkdnFormService::class)->createForm($user, $data);
                                $this->summaryCache = null;

                                Notification::make()
                                    ->title('Form TKDN Diterbitkan')
                                    ->body("Nomor urut otomatis: {$form->form_number}.")
                                    ->success()
                                    ->send();
                            } catch (ValidationException $e) {
                                Notification::make()
                                    ->title('Isian Form TKDN Belum Lengkap')
                                    ->body(collect($e->errors())->flatten()->implode(' '))
                                    ->danger()
                                    ->send();
                            }
                        }),

                    Action::make('downloadSpek')
                        ->label('Unduh SPEK (PDF)')
                        ->icon('heroicon-o-document-arrow-down')
                        ->color('info')
                        ->visible(fn (PlanningMaterial $record): bool => $spekService->hasSpekPdf($record->material_code))
                        ->action(fn (PlanningMaterial $record): ?StreamedResponse => $this->downloadSpekPdf($record->material_code, 'SPEK_'.$record->material_code)),

                    Action::make('downloadLatestOePdf')
                        ->label('Unduh PDF OE Terbaru')
                        ->icon('heroicon-o-printer')
                        ->color('gray')
                        ->visible(fn (PlanningMaterial $record): bool => $this->getChemicalSummary()['oe_by_code']->has($record->material_code))
                        ->action(function (PlanningMaterial $record): ?StreamedResponse {
                            $oe = PlanningOeRecord::query()->where('material_code', $record->material_code)->latest('id')->first();
                            if (! $oe instanceof PlanningOeRecord) {
                                return null;
                            }

                            return $this->downloadOePdf($oe->pr_number, $oe->kind);
                        }),

                    Action::make('downloadLatestTkdnPdf')
                        ->label('Unduh PDF TKDN Terbaru')
                        ->icon('heroicon-o-document-text')
                        ->color('success')
                        ->visible(function (PlanningMaterial $record): bool {
                            $oes = $this->getChemicalSummary()['oe_by_code']->get($record->material_code, collect());
                            $tkdnByPr = $this->getChemicalSummary()['tkdn_by_pr'];

                            return $oes->contains(fn (PlanningOeRecord $oe): bool => $tkdnByPr->has($oe->pr_number));
                        })
                        ->action(function (PlanningMaterial $record): ?StreamedResponse {
                            $prNumbers = PlanningOeRecord::query()
                                ->where('material_code', $record->material_code)
                                ->pluck('pr_number')
                                ->filter()
                                ->all();
                            $form = PlanningTkdnForm::query()->whereIn('pr_number', $prNumbers)->latest('id')->first();
                            if (! $form instanceof PlanningTkdnForm) {
                                return null;
                            }

                            return $this->downloadTkdnPdf($form->id);
                        }),
                ])
                    ->label('')
                    ->icon(Heroicon::EllipsisHorizontal)
                    ->size(Size::Small)
                    ->color('info')
                    ->outlined()
                    ->button(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('downloadMergedSpek')
                        ->label('Unduh SPEK Gabungan (PDF)')
                        ->icon('heroicon-o-document-arrow-down')
                        ->color('info')
                        ->action(function (Collection $records) use ($spekService): ?StreamedResponse {
                            $codes = $records
                                ->pluck('material_code')
                                ->filter(fn (string $code): bool => $spekService->hasSpekPdf($code))
                                ->values()
                                ->all();

                            if ($codes === []) {
                                Notification::make()
                                    ->title('PDF Spesifikasi Tidak Tersedia')
                                    ->body('Tidak ada material terpilih yang memiliki berkas PDF SPEK.')
                                    ->warning()
                                    ->send();

                                return null;
                            }

                            return $this->downloadSpekPdf(implode(',', $codes), 'SPEK_GABUNGAN_'.now()->format('Ymd'));
                        }),
                ]),
            ])
            ->emptyStateHeading('Belum ada Material Bahan Kimia')
            ->emptyStateDescription('Gunakan menu Kelola Data → Import Stok CSV untuk memperbarui data stok bahan kimia.')
            ->emptyStateIcon('heroicon-o-beaker');
    }

    /**
     * Skema formulir native Filament untuk Kalkulator OE (Non-Methanol Present Value CIF & Methanol Methanex).
     *
     * @return array<int, mixed>
     */
    protected function buildOeFormSchema(PlanningMaterial $record): array
    {
        $isMethanol = $record->material_code === '3000023';
        $uom = $record->uom ?: 'Kg';

        if ($isMethanol) {
            return [
                Section::make('Parameter Methanol (Formula Methanex)')
                    ->icon('heroicon-o-calculator')
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 3])->schema([
                            TextInput::make('pr_number')
                                ->label('No. PR SAP (Kosong = Draft)')
                                ->prefix('PR')
                                ->placeholder('24000xxxxx')
                                ->maxLength(10)
                                ->live(onBlur: true),
                            TextInput::make('quantity')
                                ->label('Qty Order')
                                ->suffix('Kg')
                                ->numeric()
                                ->required()
                                ->live(onBlur: true),
                            TextInput::make('methanex_period')
                                ->label('Periode Methanex')
                                ->placeholder('Desember 2026'),
                        ]),
                        Grid::make(['default' => 1, 'md' => 4])->schema([
                            TextInput::make('methanex_price_usd')
                                ->label('Methanex Price')
                                ->suffix('USD/MT')
                                ->numeric()
                                ->required()
                                ->live(onBlur: true),
                            TextInput::make('margin_usd')
                                ->label('Margin')
                                ->suffix('USD/MT')
                                ->numeric()
                                ->live(onBlur: true),
                            TextInput::make('hedging_usd')
                                ->label('Hedging')
                                ->suffix('USD/MT')
                                ->numeric()
                                ->live(onBlur: true),
                            TextInput::make('usd_idr_rate')
                                ->label('Kurs USD-IDR')
                                ->prefix('Rp')
                                ->numeric()
                                ->required()
                                ->live(onBlur: true),
                        ]),
                        Grid::make(['default' => 1, 'md' => 2])->schema([
                            DatePicker::make('estimation_date')
                                ->label('Tanggal Estimasi')
                                ->native(false)
                                ->displayFormat('d/m/Y'),
                            TextInput::make('final_unit_price_idr')
                                ->label('Override OE / Kg Final (opsional)')
                                ->prefix('Rp')
                                ->placeholder('Otomatis dibulatkan ke Rp100')
                                ->numeric()
                                ->live(onBlur: true),
                        ]),
                        TextInput::make('notes')
                            ->label('Catatan OE (opsional)')
                            ->maxLength(255),
                    ]),

                Section::make('Pratinjau Perhitungan OE Methanol')
                    ->icon('heroicon-o-chart-bar')
                    ->compact()
                    ->schema([
                        TextEntry::make('methanol_live_preview')
                            ->hiddenLabel()
                            ->state(function (Get $get): HtmlString {
                                $p = app(PlanningChemicalOeService::class)->previewMethanol([
                                    'quantity' => $get('quantity'),
                                    'methanex_price_usd' => $get('methanex_price_usd'),
                                    'margin_usd' => $get('margin_usd'),
                                    'hedging_usd' => $get('hedging_usd'),
                                    'usd_idr_rate' => $get('usd_idr_rate'),
                                    'final_unit_price_idr' => $get('final_unit_price_idr'),
                                ]);

                                return $this->renderOePreviewHtml([
                                    ['Total USD/MT', $p['total_usd'] !== null ? '$ '.number_format($p['total_usd'], 2, ',', '.') : '-'],
                                    ['OE / MT', $p['oe_per_mt_idr'] !== null ? 'Rp '.number_format($p['oe_per_mt_idr'], 0, ',', '.') : '-'],
                                    ['OE / Kg', $p['oe_per_kg_idr'] !== null ? 'Rp '.number_format($p['oe_per_kg_idr'], 0, ',', '.') : '-'],
                                    ['Saran Bulat Rp100', $p['suggested_rounded_idr'] !== null ? 'Rp '.number_format($p['suggested_rounded_idr'], 0, ',', '.') : '-'],
                                    ['OE / Kg Final', $p['final_unit_price_idr'] !== null ? 'Rp '.number_format($p['final_unit_price_idr'], 0, ',', '.') : '-'],
                                    ['Total OE', $p['total_oe_idr'] !== null ? 'Rp '.number_format($p['total_oe_idr'], 0, ',', '.') : '-'],
                                ], $p['requires_tkdn']);
                            }),
                    ]),
            ];
        }

        return [
            Section::make('Parameter Present Value CIF (Non-Methanol)')
                ->icon('heroicon-o-calculator')
                ->schema([
                    Grid::make(['default' => 1, 'md' => 4])->schema([
                        TextInput::make('pr_number')
                            ->label('No. PR SAP (Kosong = Draft)')
                            ->prefix('PR')
                            ->placeholder('24000xxxxx')
                            ->maxLength(10)
                            ->live(onBlur: true),
                        TextInput::make('quantity')
                            ->label('Qty Order')
                            ->suffix($uom)
                            ->numeric()
                            ->required()
                            ->live(onBlur: true),
                        TextInput::make('last_po_no')
                            ->label('Last PO / Referensi')
                            ->placeholder('53000xxxxx'),
                        TextInput::make('last_po_price_idr')
                            ->label('Last PO Price')
                            ->prefix('Rp')
                            ->numeric()
                            ->live(onBlur: true),
                    ]),
                    Grid::make(['default' => 1, 'md' => 5])->schema([
                        DatePicker::make('last_po_date')
                            ->label('Tanggal PO')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->live(),
                        DatePicker::make('estimation_date')
                            ->label('Tanggal Estimasi')
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                        DatePicker::make('eta_date')
                            ->label('Target ETA (N)')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->live(),
                        TextInput::make('cif_percent')
                            ->label('CIF')
                            ->suffix('%')
                            ->placeholder('3,17')
                            ->live(onBlur: true),
                        TextInput::make('final_unit_price_idr')
                            ->label('Override OE/Unit')
                            ->prefix('Rp')
                            ->placeholder('Otomatis')
                            ->numeric()
                            ->live(onBlur: true),
                    ]),
                    TextInput::make('notes')
                        ->label('Catatan OE (opsional)')
                        ->maxLength(255),
                ]),

            Section::make('Pratinjau Perhitungan OE Present Value CIF')
                ->icon('heroicon-o-chart-bar')
                ->compact()
                ->schema([
                    TextEntry::make('non_methanol_live_preview')
                        ->hiddenLabel()
                        ->state(function (Get $get): HtmlString {
                            $p = app(PlanningChemicalOeService::class)->previewNonMethanol([
                                'quantity' => $get('quantity'),
                                'last_po_price_idr' => $get('last_po_price_idr'),
                                'last_po_date' => $get('last_po_date'),
                                'eta_date' => $get('eta_date'),
                                'cif_percent' => $get('cif_percent'),
                                'final_unit_price_idr' => $get('final_unit_price_idr'),
                            ]);

                            return $this->renderOePreviewHtml([
                                ['N (Tahun)', $p['n_years'] !== null ? number_format($p['n_years'], 3, ',', '.') : '-'],
                                ['Faktor PV', $p['pv_factor'] !== null ? number_format($p['pv_factor'], 4, ',', '.') : '-'],
                                ['PV × Last PO', $p['calculated_unit_price_idr'] !== null ? 'Rp '.number_format($p['calculated_unit_price_idr'], 0, ',', '.') : '-'],
                                ['Saran Bulat Rp100', $p['suggested_rounded_idr'] !== null ? 'Rp '.number_format($p['suggested_rounded_idr'], 0, ',', '.') : '-'],
                                ['OE / Unit Final', $p['final_unit_price_idr'] !== null ? 'Rp '.number_format($p['final_unit_price_idr'], 0, ',', '.') : '-'],
                                ['Total OE', $p['total_oe_idr'] !== null ? 'Rp '.number_format($p['total_oe_idr'], 0, ',', '.') : '-'],
                            ], $p['requires_tkdn']);
                        }),
                ]),
        ];
    }

    /**
     * @param  list<array{0: string, 1: string}>  $items
     */
    protected function renderOePreviewHtml(array $items, bool $requiresTkdn): HtmlString
    {
        $cells = '';
        foreach ($items as [$label, $value]) {
            $eLabel = e($label);
            $eValue = e($value);
            $cells .= '<div class="rounded-xl p-3 bg-slate-50/90 dark:bg-white/[0.04] border border-black/[0.06] dark:border-white/[0.08]">'
                ."<div class=\"text-[10.5px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400\">{$eLabel}</div>"
                ."<div class=\"mt-1 text-sm font-extrabold text-[#10141A] dark:text-white tabular-nums\">{$eValue}</div>"
                .'</div>';
        }

        $tkdnBanner = $requiresTkdn
            ? '<div class="mt-3 rounded-xl px-3.5 py-2.5 bg-amber-500/10 border border-amber-500/30 text-xs font-semibold text-amber-800 dark:text-amber-200">Total OE melebihi Rp1.000.000.000 — Wajib menerbitkan Form TKDN setelah Nomor PR SAP ditetapkan.</div>'
            : '';

        return new HtmlString('<div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">'.$cells.'</div>'.$tkdnBanner);
    }

    public function downloadOePdf(string $prNumber, string $kind = 'non_methanol'): StreamedResponse
    {
        $binary = app(PlanningChemicalOeService::class)->generateOePdfBinary($prNumber, $kind);
        $safe = preg_replace('/[^A-Za-z0-9\-_]/', '-', $prNumber) ?: 'OE';

        return response()->streamDownload(static function () use ($binary): void {
            echo $binary;
        }, "OE_{$safe}.pdf", ['Content-Type' => 'application/pdf']);
    }

    public function downloadSpekPdf(string $codesCsv, string $label = 'SPEK'): ?StreamedResponse
    {
        $codes = array_values(array_filter(array_map('trim', explode(',', $codesCsv))));
        try {
            $binary = app(PlanningSpekPdfService::class)->buildMergedPdfBinary($codes);
            $safe = preg_replace('/[^A-Za-z0-9\-_]/', '_', $label) ?: 'SPEK';

            return response()->streamDownload(static function () use ($binary): void {
                echo $binary;
            }, "{$safe}.pdf", ['Content-Type' => 'application/pdf']);
        } catch (\Throwable $e) {
            Notification::make()->title('PDF Spesifikasi Tidak Tersedia')->body($e->getMessage())->warning()->send();

            return null;
        }
    }

    public function downloadTkdnPdf(int $formId): ?StreamedResponse
    {
        $form = PlanningTkdnForm::query()->find($formId);
        if (! $form instanceof PlanningTkdnForm) {
            return null;
        }

        $binary = app(PlanningTkdnFormService::class)->renderPdfBinary($form);
        $safe = str_replace('/', '-', $form->form_number);

        return response()->streamDownload(static function () use ($binary): void {
            echo $binary;
        }, "Form_TKDN_{$safe}.pdf", ['Content-Type' => 'application/pdf']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $summary = $this->getChemicalSummary();

        return [
            'statusCounts' => $summary['counts'],
            'totalMaterials' => $summary['total_materials'],
            'totalOes' => $summary['total_oes'],
            'totalTkdn' => $summary['total_tkdn'],
            'latestTaxRate' => $summary['latest_tax_rate'],
        ];
    }
}
