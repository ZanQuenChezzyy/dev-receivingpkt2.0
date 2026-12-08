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
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class ChemicalPrCenter extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-beaker';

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

    // Inline OE Form State
    public bool $showOeForm = false;

    public string $oeKind = 'non_methanol';

    /** @var array<string, mixed> */
    public array $oeForm = [];

    /** @var array<int, string> */
    public array $draftPrInputs = [];

    // Inline TKDN Form State
    public bool $showTkdnForm = false;

    /** @var array<string, mixed> */
    public array $tkdnForm = [];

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
        if (Schema::hasTable('planning_materials') && $this->selectedMaterialCode === null) {
            $first = PlanningMaterial::query()
                ->where('commodity_group', PlanningCommodityGroup::ChemicalMethanol->value)
                ->orderBy('material_code')
                ->first();
            $this->selectedMaterialCode = $first?->material_code;
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('setTaxRates')
                ->label('Atur Kurs Pajak Mingguan')
                ->icon('heroicon-o-currency-dollar')
                ->color('info')
                ->modalHeading('Pengaturan Kurs Pajak Mingguan')
                ->modalDescription('Kurs pajak yang disimpan langsung digunakan pada bagian Header Note Teks PR SAP untuk seluruh material bahan kimia.')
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
                                TextInput::make('usd_rate')
                                    ->label('1 USD (Dolar AS)')
                                    ->prefix('Rp')
                                    ->numeric()
                                    ->required(),
                                TextInput::make('eur_rate')
                                    ->label('1 EUR (Euro)')
                                    ->prefix('Rp')
                                    ->numeric()
                                    ->required(),
                                TextInput::make('jpy_rate')
                                    ->label('1 JPY (Yen Jepang)')
                                    ->prefix('Rp')
                                    ->numeric()
                                    ->required(),
                                TextInput::make('sgd_rate')
                                    ->label('1 SGD (Dolar Singapura)')
                                    ->prefix('Rp')
                                    ->numeric()
                                    ->required(),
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
                                ->helperText('Gunakan tombol Unduh Template CSV untuk mendapatkan urutan kolom yang sesuai.'),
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
        ];
    }

    public function setMode(string $mode): void
    {
        $this->viewMode = in_array($mode, ['mat', 'pr'], true) ? $mode : 'mat';
        $this->showOeForm = false;
        $this->showTkdnForm = false;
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
        $this->showOeForm = false;
        $this->showTkdnForm = false;
    }

    public function selectPr(string $prNumber): void
    {
        $this->viewMode = 'pr';
        $this->selectedPrNumber = $prNumber;
        $this->showOeForm = false;
        $this->showTkdnForm = false;
    }

    public function openNewOeForm(string $materialCode, ?string $prNumber = null): void
    {
        $material = PlanningMaterial::query()->where('material_code', $materialCode)->first();
        $lastOe = PlanningOeRecord::query()
            ->where('material_code', $materialCode)
            ->latest('id')
            ->first();

        $this->oeKind = $materialCode === '3000023' ? 'methanol' : 'non_methanol';
        $etaDays = (int) ($material?->delivery_time_days ?? 45);
        $taxRate = Schema::hasTable('planning_tax_rates') ? PlanningTaxRate::latestActive() : null;

        $this->oeForm = [
            'pr_number' => $prNumber ?? '',
            'material_code' => $materialCode,
            'material_name' => $material?->name ?? ($lastOe?->material_name ?? $materialCode),
            'purchasing_group' => $material?->purchasing_group ?? ($lastOe?->purchasing_group ?? ''),
            'uom' => $material?->uom ?? 'Kg',
            'method' => $this->oeKind === 'methanol' ? 'Methanex' : 'Present Value',
            'source_label' => 'ME5A',
            'quantity' => '',
            'last_po_no' => $lastOe?->po_realization_no ?: ($lastOe?->last_po_no ?? ''),
            'last_po_price_idr' => $lastOe?->po_net_price_idr ?? $lastOe?->last_po_price_idr ?? '',
            'last_po_date' => $lastOe?->po_realization_date?->toDateString() ?? $lastOe?->last_po_date?->toDateString() ?? '',
            'estimation_date' => now()->toDateString(),
            'eta_date' => now()->addDays(max(7, $etaDays))->toDateString(),
            'cif_percent' => $lastOe?->cif_percent ?? 3.17,
            'margin_percent' => '',
            'final_unit_price_idr' => '',
            'methanex_price_usd' => $lastOe?->methanex_price_usd ?? '',
            'methanex_period' => now()->translatedFormat('F Y'),
            'margin_usd' => $lastOe?->margin_usd ?? 15,
            'hedging_usd' => $lastOe?->hedging_usd ?? 5,
            'usd_idr_rate' => $taxRate?->usd_rate ?: ($lastOe?->usd_idr_rate ?? 16000),
            'notes' => '',
        ];

        $this->showOeForm = true;
    }

    public function saveOe(): void
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('Draft Planning Pr')) {
            Notification::make()->title('Akses Ditolak')->body('Hanya Drafter yang dapat membuat atau menyimpan OE.')->danger()->send();

            return;
        }

        try {
            $service = app(PlanningChemicalOeService::class);
            $record = $this->oeKind === 'methanol'
                ? $service->saveMethanolOe($user, $this->oeForm)
                : $service->saveNonMethanolOe($user, $this->oeForm);

            $this->showOeForm = false;
            Notification::make()
                ->title('OE Berhasil Disimpan')
                ->body("OE {$record->pr_number} tersimpan dengan total Rp ".number_format((float) $record->total_oe_idr, 0, ',', '.').'.')
                ->success()
                ->send();
        } catch (ValidationException $e) {
            Notification::make()
                ->title('Isian OE Belum Lengkap')
                ->body(collect($e->errors())->flatten()->implode(' '))
                ->danger()
                ->send();
        }
    }

    public function assignDraftPr(int $oeRecordId): void
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('Draft Planning Pr')) {
            return;
        }

        $record = PlanningOeRecord::query()->find($oeRecordId);
        $prNo = trim((string) ($this->draftPrInputs[$oeRecordId] ?? ''));
        if (! $record instanceof PlanningOeRecord) {
            return;
        }

        try {
            app(PlanningChemicalOeService::class)->assignPrNumberToDraft($record, $prNo, $user);
            unset($this->draftPrInputs[$oeRecordId]);
            Notification::make()->title('No PR SAP Ditetapkan')->body("Draft OE kini tercatat pada PR {$prNo}.")->success()->send();
        } catch (ValidationException $e) {
            Notification::make()->title('Nomor PR Tidak Valid')->body(collect($e->errors())->flatten()->implode(' '))->danger()->send();
        }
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

    public function openTkdnPreview(string $prNumber): void
    {
        $oeRows = PlanningOeRecord::query()
            ->where('pr_number', $prNumber)
            ->orderBy('id')
            ->get();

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

        $this->tkdnForm = [
            'pr_number' => $prNumber,
            'procurement_name' => $items[0]['name'] ?? "Pengadaan PR {$prNumber}",
            'requesting_unit_name' => 'PP&P',
            'estimated_need_label' => $oeRows->first()?->eta_date?->translatedFormat('d F Y') ?? now()->addMonths(2)->translatedFormat('F Y'),
            'notes' => $items !== [] ? ($tkdnService->resolvePreviousItemTemplate((string) $items[0]['code'])['notes'] ?? '') : '',
            'items' => $items,
        ];
        $this->showTkdnForm = true;
    }

    public function saveTkdnForm(): void
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->can('Draft Planning Pr')) {
            return;
        }

        try {
            $form = app(PlanningTkdnFormService::class)->createForm($user, $this->tkdnForm);
            $this->showTkdnForm = false;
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

        // Hitung 5 kartu status stok
        $statusCounts = ['urgent' => 0, 'soon' => 0, 'pr' => 0, 'ok' => 0, 'cek' => 0];
        $materialRows = [];

        foreach ($materials as $mat) {
            $matOes = $allOes->where('material_code', $mat->material_code);
            $matPrs = $allPrs->filter(fn (PlanningPurchaseRequisition $pr): bool => $pr->items->contains('material_code', $mat->material_code));
            $hasActivePr = $matPrs->contains(fn (PlanningPurchaseRequisition $pr): bool => (int) $pr->current_stage < 8);
            $status = $mat->chemicalPlanStatus($hasActivePr);
            $statusCounts[$status['key']]++;

            $matPrNumbers = collect([
                ...$matOes->pluck('pr_number')->filter()->all(),
                ...$matPrs->pluck('pr_number')->filter()->all(),
            ])->unique()->values()->all();

            $hasLetters = $allLetters->whereIn('pr_number', $matPrNumbers)->isNotEmpty();
            $hasNoPo = $matPrs->contains(fn (PlanningPurchaseRequisition $pr): bool => $pr->pos->isEmpty());

            $materialRows[] = [
                'model' => $mat,
                'code' => $mat->material_code,
                'name' => $mat->name,
                'status' => $status,
                'oe_count' => $matOes->count(),
                'pr_count' => count($matPrNumbers),
                'has_no_po' => $hasNoPo,
                'has_letters' => $hasLetters,
            ];
        }

        // Bangun daftar PR terpadu (gabungan Pusat PR + OE Records yang punya No PR)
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

        // Detail panel aktif
        $spekService = app(PlanningSpekPdfService::class);
        $prTextService = app(PlanningChemicalPrTextService::class);
        $oeService = app(PlanningChemicalOeService::class);

        $activeMaterial = $this->selectedMaterialCode
            ? $materials->firstWhere('material_code', $this->selectedMaterialCode)
            : null;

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
                'pr_texts' => array_map(
                    fn (string $c): array => $prTextService->buildForMaterial($c, $eta instanceof Carbon ? $eta : null),
                    $codes
                ),
                'materials' => $materials->whereIn('material_code', $codes)->values(),
                'letters' => $allLetters->where('pr_number', $prNo)->values(),
            ];
        }

        $activeMaterialDetail = null;
        if ($this->viewMode === 'mat' && $activeMaterial instanceof PlanningMaterial) {
            $matOes = $allOes->where('material_code', $activeMaterial->material_code)->values();
            $matPrs = $allPrs->filter(fn (PlanningPurchaseRequisition $pr): bool => $pr->items->contains('material_code', $activeMaterial->material_code))->values();
            $matPrNumbers = collect([
                ...$matOes->pluck('pr_number')->filter()->all(),
                ...$matPrs->pluck('pr_number')->filter()->all(),
            ])->unique()->values()->all();

            $activeMaterialDetail = [
                'material' => $activeMaterial,
                'status' => $activeMaterial->chemicalPlanStatus($matPrs->contains(fn (PlanningPurchaseRequisition $p): bool => (int) $p->current_stage < 8)),
                'has_spek' => $spekService->hasSpekPdf($activeMaterial->material_code),
                'oes' => $matOes,
                'draft_oes' => $matOes->where('is_draft', true)->values(),
                'prs' => $matPrs,
                'pr_text' => $prTextService->buildForMaterial($activeMaterial->material_code, $matOes->first()?->eta_date),
                'letters' => $allLetters->whereIn('pr_number', $matPrNumbers)->values(),
                'tkdn_forms' => $allTkdn->whereIn('pr_number', $matPrNumbers)->values(),
            ];
        }

        $oePreview = ($this->showOeForm && $this->oeKind === 'non_methanol')
            ? $oeService->previewNonMethanol($this->oeForm)
            : null;

        $oeMethanolPreview = ($this->showOeForm && $this->oeKind === 'methanol')
            ? $oeService->previewMethanol($this->oeForm)
            : null;

        return [
            'statusCounts' => $statusCounts,
            'totalMaterialCount' => $materials->count(),
            'totalPrCount' => count($prRows),
            'filteredMaterials' => $filteredMaterials,
            'filteredPrs' => $filteredPrs,
            'activeMaterialDetail' => $activeMaterialDetail,
            'activePrDetail' => $activePrDetail,
            'oePreview' => $oePreview,
            'oeMethanolPreview' => $oeMethanolPreview,
            'latestTaxRate' => Schema::hasTable('planning_tax_rates') ? PlanningTaxRate::latestActive() : null,
            'canDraft' => (bool) auth()->user()?->can('Draft Planning Pr'),
        ];
    }
}
