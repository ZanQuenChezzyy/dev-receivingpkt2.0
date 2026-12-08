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
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class ChemicalPrCenter extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-beaker';

    protected static string|BackedEnum|null $activeNavigationIcon = 'heroicon-s-beaker';

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 12;

    protected static ?string $slug = 'pusat-pr-bahan-kimia';

    protected string $view = 'filament.planning-non-sp.pages.chemical-pr-center';

    public string $viewMode = 'mat';

    public string $search = '';

    public string $filterChip = 'all';

    public string $statusFilter = 'all';

    public ?string $selectedMaterialCode = null;

    public ?string $selectedPrNumber = null;

    public static function getNavigationLabel(): string
    {
        return 'Pusat PR Bahan Kimia';
    }

    public function getTitle(): string
    {
        return 'Pusat PR Bahan Kimia';
    }

    public function getSubheading(): ?string
    {
        return 'Lihat per PR atau per material. Satu layar menampilkan OE/HPS, Form TKDN, Teks PR SAP, stok dan PO, serta riwayat surat.';
    }

    public function mount(): void
    {
        if (Schema::hasTable('planning_materials') && $this->selectedMaterialCode === null) {
            $first = PlanningMaterial::query()
                ->where('commodity_group', PlanningCommodityGroup::ChemicalMethanol->value)
                ->orderBy('name')
                ->first();
            $this->selectedMaterialCode = $first?->material_code;
        }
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
                                        ->closeOnDateSelection()
                                        ->required(),
                                    DatePicker::make('period_end')
                                        ->label('Berlaku Sampai')
                                        ->native(false)
                                        ->displayFormat('d/m/Y')
                                        ->closeOnDateSelection()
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
     * Native Filament Slide-Over Form untuk Buat OE Baru (Non-Methanol Present Value CIF & Methanol Methanex).
     */
    public function createOeAction(): Action
    {
        return Action::make('createOe')
            ->label('Buat OE Baru')
            ->icon('heroicon-o-calculator')
            ->color('primary')
            ->slideOver()
            ->modalWidth('4xl')
            ->modalIcon('heroicon-o-calculator')
            ->modalHeading(function (array $arguments): string {
                $code = (string) ($arguments['materialCode'] ?? $this->selectedMaterialCode ?? '');
                $mat = $code !== '' ? PlanningMaterial::query()->where('material_code', $code)->first() : null;

                return $code === '3000023'
                    ? 'Kalkulator OE Methanol (Formula Methanex)'
                    : 'Kalkulator OE Non-Methanol — '.($mat?->name ?? $code);
            })
            ->modalDescription('Nomor PR SAP dapat dikosongkan untuk menyimpan sebagai Draft OE terlebih dahulu.')
            ->modalSubmitActionLabel('Simpan OE ke Rekap')
            ->fillForm(function (array $arguments): array {
                $code = (string) ($arguments['materialCode'] ?? $this->selectedMaterialCode ?? '');
                $prNumber = (string) ($arguments['prNumber'] ?? '');
                $mat = $code !== '' ? PlanningMaterial::query()->where('material_code', $code)->first() : null;
                $lastOe = $code !== '' ? PlanningOeRecord::query()->where('material_code', $code)->latest('id')->first() : null;
                $etaDays = (int) ($mat?->delivery_time_days ?? 45);
                $taxRate = Schema::hasTable('planning_tax_rates') ? PlanningTaxRate::latestActive() : null;

                return [
                    'material_code' => $code,
                    'material_name' => $mat?->name ?? ($lastOe?->material_name ?? $code),
                    'uom' => $mat?->uom ?: 'Kg',
                    'purchasing_group' => $mat?->purchasing_group ?? ($lastOe?->purchasing_group ?? ''),
                    'pr_number' => $prNumber,
                    'method' => $code === '3000023' ? 'Methanex' : 'Present Value',
                    'source_label' => 'ME5A',
                    'quantity' => null,
                    'last_po_no' => $lastOe?->po_realization_no ?: ($lastOe?->last_po_no ?? ''),
                    'last_po_price_idr' => $lastOe?->po_net_price_idr ?? $lastOe?->last_po_price_idr,
                    'last_po_date' => $lastOe?->po_realization_date?->toDateString() ?? $lastOe?->last_po_date?->toDateString(),
                    'estimation_date' => now()->toDateString(),
                    'eta_date' => now()->addDays(max(7, $etaDays))->toDateString(),
                    'cif_percent' => $lastOe?->cif_percent ?? 3.17,
                    'margin_percent' => null,
                    'final_unit_price_idr' => null,
                    'methanex_price_usd' => $lastOe?->methanex_price_usd,
                    'methanex_period' => now()->translatedFormat('F Y'),
                    'margin_usd' => $lastOe?->margin_usd ?? 15,
                    'hedging_usd' => $lastOe?->hedging_usd ?? 5,
                    'usd_idr_rate' => $taxRate?->usd_rate ?: ($lastOe?->usd_idr_rate ?? 16000),
                    'notes' => '',
                ];
            })
            ->schema(function (array $arguments): array {
                $code = (string) ($arguments['materialCode'] ?? $this->selectedMaterialCode ?? '');
                $mat = $code !== '' ? PlanningMaterial::query()->where('material_code', $code)->first() : null;
                $uom = $mat?->uom ?: 'Kg';

                if ($code === '3000023') {
                    return [
                        Hidden::make('material_code'),
                        Hidden::make('material_name'),
                        Hidden::make('uom'),
                        Hidden::make('purchasing_group'),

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
                                        ->displayFormat('d/m/Y')
                                        ->closeOnDateSelection(),
                                    TextInput::make('final_unit_price_idr')
                                        ->label('Override OE / Kg Final (opsional)')
                                        ->prefix('Rp')
                                        ->placeholder('Otomatis dibulatkan ke Rp100')
                                        ->numeric()
                                        ->live(onBlur: true),
                                ]),
                                TextInput::make('notes')
                                    ->label('Catatan / Keterangan OE')
                                    ->maxLength(255),
                            ]),

                        Section::make('Pratinjau Hasil Perhitungan')
                            ->icon('heroicon-o-chart-bar')
                            ->compact()
                            ->schema([
                                TextEntry::make('methanol_preview')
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
                                            ['Saran Pembulatan', $p['suggested_rounded_idr'] !== null ? 'Rp '.number_format($p['suggested_rounded_idr'], 0, ',', '.') : '-'],
                                            ['OE / Kg Final', $p['final_unit_price_idr'] !== null ? 'Rp '.number_format($p['final_unit_price_idr'], 0, ',', '.') : '-'],
                                            ['Total OE', $p['total_oe_idr'] !== null ? 'Rp '.number_format($p['total_oe_idr'], 0, ',', '.') : '-'],
                                        ], $p['requires_tkdn']);
                                    }),
                            ]),
                    ];
                }

                return [
                    Hidden::make('material_code'),
                    Hidden::make('uom'),

                    Section::make('Identitas & Referensi PO Terakhir')
                        ->icon('heroicon-o-calculator')
                        ->schema([
                            Grid::make(['default' => 1, 'md' => 3])->schema([
                                TextInput::make('pr_number')
                                    ->label('No. PR SAP (Kosong = Draft)')
                                    ->prefix('PR')
                                    ->placeholder('24000xxxxx')
                                    ->maxLength(10)
                                    ->live(onBlur: true),
                                TextInput::make('material_name')
                                    ->label('Nama Barang')
                                    ->required(),
                                TextInput::make('purchasing_group')
                                    ->label('Purchasing Group (PG)')
                                    ->placeholder('45'),
                            ]),
                            Grid::make(['default' => 1, 'md' => 4])->schema([
                                TextInput::make('quantity')
                                    ->label('Qty Order')
                                    ->suffix($uom)
                                    ->numeric()
                                    ->required()
                                    ->live(onBlur: true),
                                Select::make('method')
                                    ->label('Metode')
                                    ->options([
                                        'Present Value' => 'Present Value',
                                        'Valuation Price PR' => 'Valuation Price PR',
                                    ])
                                    ->native(false)
                                    ->default('Present Value'),
                                TextInput::make('last_po_no')
                                    ->label('Last PO / Referensi')
                                    ->placeholder('53000xxxxx'),
                                TextInput::make('last_po_price_idr')
                                    ->label('Last PO Price')
                                    ->prefix('Rp')
                                    ->numeric()
                                    ->live(onBlur: true),
                            ]),
                            Grid::make(['default' => 1, 'md' => 3])->schema([
                                DatePicker::make('last_po_date')
                                    ->label('Tanggal PO')
                                    ->placeholder('Pilih tanggal PO')
                                    ->native(false)
                                    ->displayFormat('d/m/Y')
                                    ->closeOnDateSelection()
                                    ->live(),
                                DatePicker::make('estimation_date')
                                    ->label('Tanggal Estimasi')
                                    ->native(false)
                                    ->displayFormat('d/m/Y')
                                    ->closeOnDateSelection(),
                                DatePicker::make('eta_date')
                                    ->label('Target ETA (N)')
                                    ->native(false)
                                    ->displayFormat('d/m/Y')
                                    ->closeOnDateSelection()
                                    ->live(),
                            ]),
                            Grid::make(['default' => 1, 'md' => 3])->schema([
                                TextInput::make('cif_percent')
                                    ->label('CIF')
                                    ->suffix('%')
                                    ->placeholder('3,17')
                                    ->helperText('Desimal memakai koma, mis. 3,17')
                                    ->live(onBlur: true),
                                TextInput::make('margin_percent')
                                    ->label('Margin')
                                    ->suffix('%')
                                    ->placeholder('Opsional')
                                    ->helperText('Hanya dipakai bila CIF kosong')
                                    ->live(onBlur: true),
                                TextInput::make('final_unit_price_idr')
                                    ->label('Override OE / Unit Final')
                                    ->prefix('Rp')
                                    ->placeholder('Otomatis (bulat Rp100)')
                                    ->helperText('Kosongkan untuk saran pembulatan')
                                    ->numeric()
                                    ->live(onBlur: true),
                            ]),
                            TextInput::make('notes')
                                ->label('Keterangan (opsional)')
                                ->placeholder('Catatan sumber harga atau referensi memo...')
                                ->maxLength(255),
                        ]),

                    Section::make('Pratinjau Hasil Perhitungan Present Value CIF')
                        ->icon('heroicon-o-chart-bar')
                        ->compact()
                        ->schema([
                            TextEntry::make('non_methanol_preview')
                                ->hiddenLabel()
                                ->state(function (Get $get): HtmlString {
                                    $p = app(PlanningChemicalOeService::class)->previewNonMethanol([
                                        'quantity' => $get('quantity'),
                                        'last_po_price_idr' => $get('last_po_price_idr'),
                                        'last_po_date' => $get('last_po_date'),
                                        'eta_date' => $get('eta_date'),
                                        'cif_percent' => $get('cif_percent'),
                                        'margin_percent' => $get('margin_percent'),
                                        'final_unit_price_idr' => $get('final_unit_price_idr'),
                                    ]);

                                    return $this->renderOePreviewHtml([
                                        ['N (Tahun)', $p['n_years'] !== null ? number_format($p['n_years'], 3, ',', '.') : '-'],
                                        ['Faktor PV', $p['pv_factor'] !== null ? number_format($p['pv_factor'], 4, ',', '.') : '-'],
                                        ['PV × Last PO', $p['calculated_unit_price_idr'] !== null ? 'Rp '.number_format($p['calculated_unit_price_idr'], 0, ',', '.') : '-'],
                                        ['Saran Pembulatan', $p['suggested_rounded_idr'] !== null ? 'Rp '.number_format($p['suggested_rounded_idr'], 0, ',', '.') : '-'],
                                        ['OE / Unit Final', $p['final_unit_price_idr'] !== null ? 'Rp '.number_format($p['final_unit_price_idr'], 0, ',', '.') : '-'],
                                        ['Total Harga OE', $p['total_oe_idr'] !== null ? 'Rp '.number_format($p['total_oe_idr'], 0, ',', '.') : '-'],
                                    ], $p['requires_tkdn']);
                                }),
                        ]),
                ];
            })
            ->action(function (array $data): void {
                $user = Auth::user();
                if (! $user instanceof User || ! $user->can('Draft Planning Pr')) {
                    Notification::make()->title('Akses Ditolak')->body('Hanya Drafter yang dapat membuat atau menyimpan OE.')->danger()->send();

                    return;
                }

                try {
                    $service = app(PlanningChemicalOeService::class);
                    $code = (string) ($data['material_code'] ?? '');
                    $saved = $code === '3000023'
                        ? $service->saveMethanolOe($user, $data)
                        : $service->saveNonMethanolOe($user, $data);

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
            });
    }

    /**
     * Native Filament Modal untuk menetapkan Nomor PR SAP (10 digit) ke Draft OE.
     */
    public function assignDraftPrAction(): Action
    {
        return Action::make('assignDraftPr')
            ->label('Isi No. PR SAP')
            ->icon('heroicon-o-hashtag')
            ->color('warning')
            ->modalHeading('Tetapkan Nomor PR SAP pada Draft OE')
            ->modalDescription('Masukkan 10 digit Nomor PR SAP untuk mengganti label Draft OE.')
            ->modalWidth('md')
            ->modalSubmitActionLabel('Simpan Nomor PR')
            ->fillForm(fn (array $arguments): array => [
                'oe_record_id' => $arguments['oeId'] ?? null,
                'pr_number' => '',
            ])
            ->schema([
                Hidden::make('oe_record_id'),
                TextInput::make('pr_number')
                    ->label('Nomor PR SAP (10 Digit)')
                    ->prefix('PR')
                    ->placeholder('24000xxxxx')
                    ->length(10)
                    ->required(),
            ])
            ->action(function (array $data): void {
                $user = Auth::user();
                $record = PlanningOeRecord::query()->find((int) ($data['oe_record_id'] ?? 0));
                if (! $user instanceof User || ! $user->can('Draft Planning Pr') || ! $record instanceof PlanningOeRecord) {
                    return;
                }

                try {
                    app(PlanningChemicalOeService::class)->assignPrNumberToDraft($record, (string) $data['pr_number'], $user);
                    Notification::make()
                        ->title('No. PR SAP Ditetapkan')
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
            });
    }

    /**
     * Native Filament Slide-Over Form untuk menerbitkan Form TKDN (> Rp1 Miliar).
     */
    public function createTkdnAction(): Action
    {
        return Action::make('createTkdn')
            ->label('Terbitkan Form TKDN')
            ->icon('heroicon-o-document-check')
            ->color('primary')
            ->slideOver()
            ->modalWidth('5xl')
            ->modalIcon('heroicon-o-document-check')
            ->modalHeading('Formulir Identifikasi Kebutuhan Barang (Form TKDN)')
            ->modalDescription('Kolom Manufacture, Ref P3DN, TKDN, BMP, Kategori, dan TKDN Minimum terisi otomatis dari formulir terakhir material yang sama.')
            ->modalSubmitActionLabel('Terbitkan Form TKDN & Ambil Nomor Urut')
            ->fillForm(function (array $arguments): array {
                $prNumber = (string) ($arguments['prNumber'] ?? $this->selectedPrNumber ?? '');
                $oeRows = PlanningOeRecord::query()->where('pr_number', $prNumber)->orderBy('id')->get();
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
                            TextInput::make('pr_number')->label('No. PR SAP')->prefix('PR')->required()->readOnly(),
                            TextInput::make('procurement_name')->label('Nama Pengadaan')->required()->columnSpan(['default' => 1, 'md' => 3]),
                        ]),
                        Grid::make(['default' => 1, 'md' => 2])->schema([
                            TextInput::make('requesting_unit_name')->label('Unit Kerja Peminta')->default('PP&P')->required(),
                            TextInput::make('estimated_need_label')->label('Estimasi Kebutuhan Barang')->placeholder('Contoh: Februari 2027'),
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
                if (! $user instanceof User || ! $user->can('Draft Planning Pr')) {
                    return;
                }

                try {
                    $form = app(PlanningTkdnFormService::class)->createForm($user, $data);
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
            });
    }

    public function setMode(string $mode): void
    {
        $this->viewMode = in_array($mode, ['mat', 'pr'], true) ? $mode : 'mat';
    }

    public function setFilterChip(string $chip): void
    {
        $this->filterChip = $chip;
    }

    public function toggleStatusFilter(string $status): void
    {
        $this->statusFilter = $this->statusFilter === $status ? 'all' : $status;
        $this->viewMode = 'mat';
    }

    public function selectMaterial(string $code): void
    {
        $this->viewMode = 'mat';
        $this->selectedMaterialCode = $code;
    }

    public function selectPr(string $prNumber): void
    {
        $this->viewMode = 'pr';
        $this->selectedPrNumber = $prNumber;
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

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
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
                ->with(['items', 'pos'])
                ->where('commodity_group', PlanningCommodityGroup::ChemicalMethanol->value)
                ->latest('id')
                ->get()
            : collect();

        $allLetters = Schema::hasTable('planning_clarification_letters')
            ? PlanningClarificationLetter::query()->latest('letter_date')->latest('id')->get()
            : collect();

        $allTkdn = Schema::hasTable('planning_tkdn_forms')
            ? PlanningTkdnForm::query()->latest('id')->get()
            : collect();

        $statusCounts = ['urgent' => 0, 'soon' => 0, 'pr' => 0, 'ok' => 0, 'cek' => 0];
        $statusOrder = ['urgent' => 0, 'soon' => 1, 'pr' => 2, 'ok' => 3, 'cek' => 4];
        $materialRows = [];

        foreach ($materials as $mat) {
            $matOes = $allOes->where('material_code', $mat->material_code);
            $matPrs = $allPrs->filter(fn (PlanningPurchaseRequisition $pr): bool => $pr->items->contains('material_code', $mat->material_code));
            $hasActivePr = $matPrs->contains(fn (PlanningPurchaseRequisition $pr): bool => (int) $pr->current_stage < 8);
            $status = $mat->chemicalPlanStatus($hasActivePr);
            $statusCounts[$status['key']]++;

            $matPrNumbers = collect([
                ...$matOes->where('is_draft', false)->pluck('pr_number')->filter()->all(),
                ...$matPrs->pluck('pr_number')->filter()->all(),
            ])->unique()->values()->all();

            $hasLetters = $allLetters->whereIn('pr_number', $matPrNumbers)->isNotEmpty();
            $hasNoPo = $matPrs->contains(fn (PlanningPurchaseRequisition $pr): bool => $pr->pos->isEmpty());

            $materialRows[] = [
                'model' => $mat,
                'code' => $mat->material_code,
                'name' => $mat->name,
                'status' => $status,
                'sort_rank' => $statusOrder[$status['key']] ?? 9,
                'oe_count' => $matOes->count(),
                'pr_count' => count($matPrNumbers),
                'has_no_po' => $hasNoPo,
                'has_letters' => $hasLetters,
            ];
        }

        usort($materialRows, fn (array $a, array $b): int => ($a['sort_rank'] <=> $b['sort_rank']) ?: strcmp($a['name'], $b['name']));

        $prNumbers = collect([
            ...$allPrs->pluck('pr_number')->filter()->all(),
            ...$allOes->where('is_draft', false)->pluck('pr_number')->filter()->all(),
        ])->unique()->sortDesc()->values();

        $prRows = $prNumbers->map(function (string $prNo) use ($allPrs, $allOes, $allLetters): array {
            $prModel = $allPrs->firstWhere('pr_number', $prNo);
            $oes = $allOes->where('pr_number', $prNo)->values();
            $letters = $allLetters->where('pr_number', $prNo)->values();
            $codes = collect([
                ...($prModel ? $prModel->items->pluck('material_code')->filter()->all() : []),
                ...$oes->pluck('material_code')->filter()->all(),
            ])->unique()->values()->all();
            $title = $prModel?->title ?: ($oes->first()?->material_name ?? "PR {$prNo}");
            $hasPo = $prModel !== null && $prModel->pos->isNotEmpty();

            return [
                'pr_number' => $prNo,
                'title' => $title,
                'codes' => $codes,
                'has_oe' => $oes->isNotEmpty(),
                'has_po' => $hasPo,
                'has_letters' => $letters->isNotEmpty(),
                'total_oe' => (float) ($oes->sum('total_oe_idr') ?: ($prModel?->total_oe_idr ?? 0)),
            ];
        })->all();

        $q = mb_strtolower(trim($this->search));
        $filteredMaterials = array_values(array_filter($materialRows, function (array $row) use ($q): bool {
            if ($this->statusFilter !== 'all' && $row['status']['key'] !== $this->statusFilter) {
                return false;
            }
            if ($this->filterChip === 'oe' && $row['oe_count'] === 0) {
                return false;
            }
            if ($this->filterChip === 'nopo' && ! $row['has_no_po']) {
                return false;
            }
            if ($this->filterChip === 'surat' && ! $row['has_letters']) {
                return false;
            }
            if ($q !== '' && ! str_contains(mb_strtolower($row['code'].' '.$row['name']), $q)) {
                return false;
            }

            return true;
        }));

        $filteredPrs = array_values(array_filter($prRows, function (array $row) use ($q): bool {
            if ($this->filterChip === 'oe' && ! $row['has_oe']) {
                return false;
            }
            if ($this->filterChip === 'nopo' && $row['has_po']) {
                return false;
            }
            if ($this->filterChip === 'surat' && ! $row['has_letters']) {
                return false;
            }
            if ($q !== '' && ! str_contains(mb_strtolower($row['pr_number'].' '.$row['title'].' '.implode(' ', $row['codes'])), $q)) {
                return false;
            }

            return true;
        }));

        $spekService = app(PlanningSpekPdfService::class);
        $prTextService = app(PlanningChemicalPrTextService::class);

        $activeMaterial = $this->selectedMaterialCode
            ? $materials->firstWhere('material_code', $this->selectedMaterialCode)
            : null;

        $activeMaterialDetail = null;
        if ($this->viewMode === 'mat' && $activeMaterial instanceof PlanningMaterial) {
            $matOes = $allOes->where('material_code', $activeMaterial->material_code)->values();
            $nonDraftOes = $matOes->where('is_draft', false)->values();
            $draftOes = $matOes->where('is_draft', true)->values();
            $matPrs = $allPrs->filter(fn (PlanningPurchaseRequisition $pr): bool => $pr->items->contains('material_code', $activeMaterial->material_code))->values();
            $matPrNumbers = collect([
                ...$nonDraftOes->pluck('pr_number')->filter()->all(),
                ...$matPrs->pluck('pr_number')->filter()->all(),
            ])->unique()->values()->all();

            $unitPrices = $matOes->pluck('final_unit_price_idr')->filter(fn (mixed $v): bool => (float) $v > 0)->map(fn (mixed $v): float => (float) $v)->values();

            $activeMaterialDetail = [
                'material' => $activeMaterial,
                'status' => $activeMaterial->chemicalPlanStatus($matPrs->contains(fn (PlanningPurchaseRequisition $p): bool => (int) $p->current_stage < 8)),
                'has_spek' => $spekService->hasSpekPdf($activeMaterial->material_code),
                'oes' => $matOes,
                'draft_oes' => $draftOes,
                'latest_unit_oe' => $unitPrices->first(),
                'avg_unit_oe' => $unitPrices->isNotEmpty() ? round($unitPrices->avg(), 0) : null,
                'prs' => $matPrs,
                'pr_count' => count($matPrNumbers),
                'pr_text' => $prTextService->buildForMaterial($activeMaterial->material_code, $matOes->first()?->eta_date),
                'letters' => $allLetters->whereIn('pr_number', $matPrNumbers)->values(),
                'tkdn_forms' => $allTkdn->whereIn('pr_number', $matPrNumbers)->values(),
            ];
        }

        $activePrDetail = null;
        if ($this->viewMode === 'pr' && $this->selectedPrNumber) {
            $prNo = $this->selectedPrNumber;
            $prModel = $allPrs->firstWhere('pr_number', $prNo);
            $oes = $allOes->where('pr_number', $prNo)->values();
            $codes = collect([
                ...($prModel ? $prModel->items->pluck('material_code')->filter()->all() : []),
                ...$oes->pluck('material_code')->filter()->all(),
            ])->unique()->values()->all();

            $eta = $oes->first()?->eta_date ?? $prModel?->target_eta_date;
            $totalOe = (float) ($oes->sum('total_oe_idr') ?: ($prModel?->total_oe_idr ?? 0));
            $prTexts = [];
            foreach ($codes as $c) {
                $prTexts[$c] = $prTextService->buildForMaterial($c, $eta instanceof Carbon ? $eta : null);
            }

            $activePrDetail = [
                'pr_number' => $prNo,
                'title' => $prModel?->title ?: ($oes->first()?->material_name ?? "PR {$prNo}"),
                'pr_model' => $prModel,
                'codes' => $codes,
                'spek_codes' => array_values(array_filter($codes, fn (string $c): bool => $spekService->hasSpekPdf($c))),
                'oes' => $oes,
                'total_oe' => $totalOe,
                'requires_tkdn' => $totalOe > OwnerEstimateCalculatorService::TKDN_THRESHOLD_IDR,
                'tkdn_forms' => $allTkdn->where('pr_number', $prNo)->values(),
                'pr_texts' => $prTexts,
                'materials' => $materials->whereIn('material_code', $codes)->values(),
                'letters' => $allLetters->where('pr_number', $prNo)->values(),
                'pos' => $prModel ? $prModel->pos : collect(),
            ];
        }

        return [
            'statusCounts' => $statusCounts,
            'filteredMaterials' => $filteredMaterials,
            'filteredPrs' => $filteredPrs,
            'activeMaterialDetail' => $activeMaterialDetail,
            'activePrDetail' => $activePrDetail,
            'latestTaxRate' => Schema::hasTable('planning_tax_rates') ? PlanningTaxRate::latestActive() : null,
            'canDraft' => (bool) auth()->user()?->can('Draft Planning Pr'),
        ];
    }
}
