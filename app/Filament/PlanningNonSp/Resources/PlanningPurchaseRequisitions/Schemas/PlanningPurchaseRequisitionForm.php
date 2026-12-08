<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\Schemas;

use App\Enums\PlanningCommodityGroup;
use App\Models\PlanningMaterial;
use App\Models\PlanningPrDocument;
use App\Models\PlanningPrHistory;
use App\Models\PlanningPurchaseRequisition;
use App\Services\OwnerEstimateCalculatorService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema as DbSchema;
use Illuminate\Support\HtmlString;

class PlanningPurchaseRequisitionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            // 1. Visual 8-Stage Stepper Header (Full Width)
            TextEntry::make('stage_stepper_header')
                ->hiddenLabel()
                ->columnSpanFull()
                ->state(fn (Get $get, ?PlanningPurchaseRequisition $record): HtmlString => new HtmlString(
                    view('filament.planning-non-sp.components.pr-stage-stepper', [
                        'currentStage' => $record?->current_stage ?? 2,
                        'isOnHold' => (bool) ($record?->is_on_hold ?? false),
                        'status' => $record?->status ?? 'Draft',
                        'prNumber' => (string) ($get('pr_number') ?? $record?->pr_number ?? ''),
                        'procurementChannel' => (string) ($get('procurement_channel') ?? $record?->procurement_channel ?? 'PKT'),
                    ])->render(),
                )),

            // 2. Tata Letak 2 Kolom (8 Kolom Formulir Utama + 4 Kolom Panel Ringkasan Live di Kanan)
            Grid::make(['default' => 1, 'xl' => 12])
                ->columnSpanFull()
                ->schema([
                    // Kolom Kiri (Formulir Utama)
                    Group::make()
                        ->columnSpan(['default' => 1, 'xl' => 8])
                        ->schema([
                            self::getClassificationSection(),
                            self::getIdentitySection(),
                            self::getItemsSection(),
                            self::getFolderDocumentsSection(),
                            self::getMultiPoSection(),
                        ]),

                    // Kolom Kanan (Panel Sticky Ringkasan OE, Status TKDN, Checklist Review, Folder PR & Audit Trail)
                    Group::make()
                        ->columnSpan(['default' => 1, 'xl' => 4])
                        ->extraAttributes(['class' => 'xl:sticky xl:top-24 self-start'])
                        ->schema([
                            TextEntry::make('live_oe_and_readiness_sidebar')
                                ->hiddenLabel()
                                ->state(fn (Get $get, ?PlanningPurchaseRequisition $record): HtmlString => self::renderLiveSummary($get, $record)),
                        ]),
                ]),
        ]);
    }

    protected static function getClassificationSection(): Section
    {
        return Section::make('Klasifikasi & Jalur Pengadaan')
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->description('Pilih sumber kebutuhan, jalur tender (Internal PKT atau Sentralisasi PI), serta format perhitungan OE.')
            ->schema([
                ToggleButtons::make('source_type')
                    ->label('Sumber Kebutuhan')
                    ->options([
                        'stock_rop' => 'Evaluasi Stok < ROP',
                        'mr_sr' => 'Permohonan MR / SR User',
                        'manual' => 'Input Manual',
                    ])
                    ->icons([
                        'stock_rop' => Heroicon::OutlinedCube,
                        'mr_sr' => Heroicon::OutlinedInboxStack,
                        'manual' => Heroicon::OutlinedPencilSquare,
                    ])
                    ->colors([
                        'stock_rop' => 'info',
                        'mr_sr' => 'primary',
                        'manual' => 'gray',
                    ])
                    ->default('stock_rop')
                    ->inline()
                    ->live()
                    ->required(),

                Grid::make(['default' => 1, 'md' => 2])->schema([
                    ToggleButtons::make('procurement_channel')
                        ->label('Jalur Pengadaan')
                        ->options([
                            'PKT' => 'Internal PKT',
                            'PI' => 'Sentralisasi PI',
                        ])
                        ->icons([
                            'PKT' => Heroicon::OutlinedBuildingOffice2,
                            'PI' => Heroicon::OutlinedGlobeAsiaAustralia,
                        ])
                        ->colors([
                            'PKT' => 'gray',
                            'PI' => 'info',
                        ])
                        ->default('PKT')
                        ->inline()
                        ->live()
                        ->required(),

                    ToggleButtons::make('oe_format')
                        ->label('Format Kalkulasi OE')
                        ->options([
                            'cif_pv' => 'Non-Impor (CIF PV)',
                            'import_mp' => 'Impor (Kurs BI)',
                        ])
                        ->icons([
                            'cif_pv' => Heroicon::OutlinedCalculator,
                            'import_mp' => Heroicon::OutlinedCurrencyDollar,
                        ])
                        ->colors([
                            'cif_pv' => 'primary',
                            'import_mp' => 'info',
                        ])
                        ->default('cif_pv')
                        ->inline()
                        ->live()
                        ->required(),
                ]),
            ]);
    }

    protected static function getIdentitySection(): Section
    {
        return Section::make('Identitas Purchase Requisition & Jadwal')
            ->icon(Heroicon::OutlinedIdentification)
            ->description('Nomor PR SAP boleh dikosongkan selama menyusun Draft OE dan dilengkapi sebelum diajukan ke Reviewer.')
            ->schema([
                TextInput::make('title')
                    ->label('Judul Pengadaan PR')
                    ->placeholder('Contoh: Pengadaan Sodium Hydroxide (NaOH) Flake Kebutuhan Pabrik Q2 2027')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                Grid::make(['default' => 1, 'md' => 3])->schema([
                    TextInput::make('pr_number')
                        ->label('Nomor PR SAP')
                        ->prefix('PR')
                        ->placeholder('2400041568')
                        ->helperText('Opsional saat Draft OE; wajib sebelum Review.')
                        ->maxLength(40)
                        ->live(onBlur: true),

                    Select::make('commodity_group')
                        ->label('Kelompok Komoditas')
                        ->options(PlanningCommodityGroup::options())
                        ->default(PlanningCommodityGroup::ChemicalMethanol->value)
                        ->required()
                        ->native(false),

                    Select::make('pic_user_id')
                        ->label('PIC Drafter')
                        ->relationship('pic', 'name')
                        ->default(fn (): ?int => auth()->id())
                        ->searchable()
                        ->preload()
                        ->native(false),
                ]),

                Grid::make(['default' => 1, 'md' => 4])->schema([
                    DatePicker::make('pr_date')
                        ->label('Tanggal PR')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->default(now()),

                    DatePicker::make('target_eta_date')
                        ->label('Target Kedatangan (ETA)')
                        ->native(false)
                        ->displayFormat('d/m/Y'),

                    TextInput::make('material_group')
                        ->label('Material Group (MG)')
                        ->placeholder('6820')
                        ->maxLength(30),

                    TextInput::make('purchasing_group')
                        ->label('Purchasing Group (PG)')
                        ->placeholder('45')
                        ->maxLength(30),
                ]),
            ]);
    }

    protected static function getItemsSection(): Section
    {
        return Section::make('Rincian Item Material & Owner Estimate (Multi-Material)')
            ->icon(Heroicon::OutlinedCalculator)
            ->description('Pilih material untuk menarik kode SAP, satuan, dan harga referensi PO terakhir. Gunakan ikon kalkulator pada kolom harga untuk menghitung OE CIF/Impor.')
            ->schema([
                Repeater::make('items')
                    ->relationship()
                    ->label('Daftar Item PR')
                    ->addActionLabel('+ Tambah Item Material / Jasa')
                    ->defaultItems(1)
                    ->collapsible()
                    ->cloneable()
                    ->live()
                    ->itemLabel(function (array $state): string {
                        $code = trim((string) ($state['material_code'] ?? ''));
                        $name = trim((string) ($state['material_name'] ?? 'Item Material Baru'));
                        $qty = (float) ($state['quantity'] ?? 0);
                        $price = (float) ($state['unit_price_idr'] ?? 0);
                        $sub = (float) ($state['subtotal_idr'] ?? 0);
                        if ($sub <= 0 && $qty > 0 && $price > 0) {
                            $sub = round($qty * $price, 2);
                        }

                        $prefix = $code !== '' ? "[{$code}] " : '';
                        $suffix = $sub > 0 ? (' — Rp '.number_format($sub, 0, ',', '.')) : '';

                        return $prefix.$name.$suffix;
                    })
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 12])->schema([
                            Select::make('planning_material_id')
                                ->label('Referensi Master Material (6 Komoditas)')
                                ->columnSpan(['default' => 1, 'md' => 5])
                                ->options(fn (): array => DbSchema::hasTable('planning_materials')
                                    ? PlanningMaterial::query()
                                        ->orderBy('name')
                                        ->get()
                                        ->mapWithKeys(fn (PlanningMaterial $m): array => [$m->id => "{$m->material_code} — {$m->name}"])
                                        ->all()
                                    : [])
                                ->searchable()
                                ->native(false)
                                ->live()
                                ->afterStateUpdated(function (?int $state, Set $set, Get $get): void {
                                    if ($state === null) {
                                        return;
                                    }

                                    $mat = PlanningMaterial::query()->find($state);
                                    if (! $mat instanceof PlanningMaterial) {
                                        return;
                                    }

                                    $set('material_code', $mat->material_code);
                                    $set('material_name', $mat->name);
                                    $set('uom', $mat->uom);

                                    $lastPo = app(OwnerEstimateCalculatorService::class)->resolveLastPoReference($mat->material_code);
                                    if ($lastPo !== null && ($lastPo['net_price'] ?? 0) > 0) {
                                        $unitPrice = (float) $lastPo['net_price'];
                                        $qty = max(1.0, (float) ($get('quantity') ?? 1));
                                        $set('unit_price_idr', $unitPrice);
                                        $set('subtotal_idr', round($qty * $unitPrice, 2));
                                    }
                                }),

                            TextInput::make('material_code')
                                ->label('Kode SAP')
                                ->columnSpan(['default' => 1, 'md' => 3])
                                ->placeholder('4000638')
                                ->maxLength(40),

                            TextInput::make('material_name')
                                ->label('Nama Material / Jasa')
                                ->columnSpan(['default' => 1, 'md' => 4])
                                ->required()
                                ->maxLength(255)
                                ->live(onBlur: true),
                        ]),

                        Grid::make(['default' => 1, 'md' => 12])->schema([
                            TextInput::make('quantity')
                                ->label('Kuantitas')
                                ->columnSpan(['default' => 1, 'md' => 3])
                                ->numeric()
                                ->default(1)
                                ->required()
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (mixed $state, Set $set, Get $get): void {
                                    $qty = (float) ($state ?? 0);
                                    $price = (float) ($get('unit_price_idr') ?? 0);
                                    $set('subtotal_idr', round($qty * $price, 2));
                                }),

                            TextInput::make('uom')
                                ->label('Satuan')
                                ->columnSpan(['default' => 1, 'md' => 2])
                                ->default('Kg')
                                ->required()
                                ->maxLength(20),

                            TextInput::make('unit_price_idr')
                                ->label('Harga Satuan OE')
                                ->prefix('Rp')
                                ->columnSpan(['default' => 1, 'md' => 4])
                                ->numeric()
                                ->default(0)
                                ->required()
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (mixed $state, Set $set, Get $get): void {
                                    $qty = (float) ($get('quantity') ?? 0);
                                    $price = (float) ($state ?? 0);
                                    $set('subtotal_idr', round($qty * $price, 2));
                                })
                                ->suffixAction(
                                    Action::make('openOeCalculator')
                                        ->icon(Heroicon::OutlinedCalculator)
                                        ->tooltip('Buka Kalkulator OE (CIF PV / Impor Kurs BI)')
                                        ->modalHeading('Kalkulator Owner Estimate (OE)')
                                        ->modalDescription('Hitung harga satuan OE berdasarkan Present Value CIF dari PO terakhir atau formula Impor × Kurs BI.')
                                        ->modalWidth('lg')
                                        ->schema([
                                            ToggleButtons::make('calc_mode')
                                                ->label('Metode Kalkulasi')
                                                ->options([
                                                    'cif_pv' => 'Non-Impor (Present Value CIF)',
                                                    'import_mp' => 'Impor (USD × Kurs BI)',
                                                ])
                                                ->default('cif_pv')
                                                ->inline()
                                                ->live()
                                                ->required(),

                                            Grid::make(2)->schema([
                                                TextInput::make('last_po_price')
                                                    ->label('Harga Satuan PO Terakhir (Rp)')
                                                    ->numeric()
                                                    ->visible(fn (Get $modalGet): bool => $modalGet('calc_mode') === 'cif_pv')
                                                    ->required(fn (Get $modalGet): bool => $modalGet('calc_mode') === 'cif_pv'),

                                                DatePicker::make('last_po_date')
                                                    ->label('Tanggal PO Terakhir')
                                                    ->native(false)
                                                    ->displayFormat('d/m/Y')
                                                    ->default(now()->subYear())
                                                    ->visible(fn (Get $modalGet): bool => $modalGet('calc_mode') === 'cif_pv'),

                                                TextInput::make('escalation_pct')
                                                    ->label('Eskalasi / Tahun (%)')
                                                    ->numeric()
                                                    ->default(5)
                                                    ->visible(fn (Get $modalGet): bool => $modalGet('calc_mode') === 'cif_pv'),

                                                TextInput::make('cif_adj_pct')
                                                    ->label('Penyesuaian CIF (%)')
                                                    ->numeric()
                                                    ->default(0)
                                                    ->visible(fn (Get $modalGet): bool => $modalGet('calc_mode') === 'cif_pv'),

                                                TextInput::make('foreign_price')
                                                    ->label('Harga Pasar / Kontrak (USD)')
                                                    ->numeric()
                                                    ->visible(fn (Get $modalGet): bool => $modalGet('calc_mode') === 'import_mp')
                                                    ->required(fn (Get $modalGet): bool => $modalGet('calc_mode') === 'import_mp'),

                                                TextInput::make('freight_usd')
                                                    ->label('Freight & Asuransi (USD)')
                                                    ->numeric()
                                                    ->default(0)
                                                    ->visible(fn (Get $modalGet): bool => $modalGet('calc_mode') === 'import_mp'),

                                                TextInput::make('bi_rate')
                                                    ->label('Kurs Tengah BI (Rp / USD)')
                                                    ->numeric()
                                                    ->default(15850)
                                                    ->visible(fn (Get $modalGet): bool => $modalGet('calc_mode') === 'import_mp')
                                                    ->required(fn (Get $modalGet): bool => $modalGet('calc_mode') === 'import_mp'),
                                            ]),
                                        ])
                                        ->action(function (array $data, Set $set, Get $get): void {
                                            $calculator = app(OwnerEstimateCalculatorService::class);
                                            $qty = max(1.0, (float) ($get('quantity') ?? 1));

                                            if (($data['calc_mode'] ?? 'cif_pv') === 'import_mp') {
                                                $res = $calculator->calculateImportOe(
                                                    foreignUnitPrice: (float) ($data['foreign_price'] ?? 0),
                                                    biExchangeRate: (float) ($data['bi_rate'] ?? 0),
                                                    quantity: $qty,
                                                    freightInsuranceForeign: (float) ($data['freight_usd'] ?? 0),
                                                );
                                            } else {
                                                $res = $calculator->calculatePresentValueOe(
                                                    lastPoUnitPriceIdr: (float) ($data['last_po_price'] ?? 0),
                                                    lastPoDate: Carbon::parse($data['last_po_date'] ?? now()->subYear()),
                                                    targetEtaDate: Carbon::parse($get('../../target_eta_date') ?: now()),
                                                    quantity: $qty,
                                                    annualEscalationPercent: (float) ($data['escalation_pct'] ?? 5),
                                                    cifAdjustmentPercent: (float) ($data['cif_adj_pct'] ?? 0),
                                                );
                                            }

                                            $set('unit_price_idr', $res['unit_price_idr']);
                                            $set('subtotal_idr', $res['total_oe_idr']);

                                            Notification::make()
                                                ->title('Harga OE Diterapkan')
                                                ->body('Harga satuan dihitung sebesar Rp '.number_format($res['unit_price_idr'], 0, ',', '.').'.')
                                                ->success()
                                                ->send();
                                        }),
                                ),

                            Hidden::make('subtotal_idr')->default(0),

                            TextEntry::make('subtotal_display')
                                ->label('Subtotal Item')
                                ->columnSpan(['default' => 1, 'md' => 3])
                                ->state(function (Get $get): HtmlString {
                                    $qty = (float) ($get('quantity') ?? 0);
                                    $price = (float) ($get('unit_price_idr') ?? 0);
                                    $sub = round($qty * $price, 2);

                                    return new HtmlString(
                                        '<div class="rounded-xl bg-[#0054A6]/8 dark:bg-[#0054A6]/20 border border-[#0054A6]/15 px-3 py-2 text-right font-extrabold text-sm text-[#0054A6] dark:text-[#93C5FD] tabular-nums">Rp '
                                        .number_format($sub, 0, ',', '.')
                                        .'</div>',
                                    );
                                }),
                        ]),
                    ]),
            ]);
    }

    protected static function getFolderDocumentsSection(): Section
    {
        return Section::make('Folder PR Digital (SPEK, Teks PR SAP, & Berkas Cetak SAP)')
            ->icon(Heroicon::OutlinedFolderOpen)
            ->description('Berkas PDF OE, SPEK, TEKS_PR, dan FORM_TKDN (jika > Rp1 Miliar) dibuat otomatis saat formulir disimpan.')
            ->schema([
                Textarea::make('specification_text')
                    ->label('Spesifikasi Teknis (SPEK)')
                    ->placeholder('Tuliskan standar mutu, kemasan, persyaratan CoA/MSDS, atau acuan teknis pengadaan...')
                    ->rows(3),

                Textarea::make('pr_sap_text')
                    ->label('Teks PR SAP')
                    ->placeholder('Tuliskan teks PR sesuai format SAP. Pastikan seluruh bagian bertanda [ISI] sudah dilengkapi...')
                    ->rows(4)
                    ->live(onBlur: true),

                TextEntry::make('sap_placeholder_warning')
                    ->hiddenLabel()
                    ->visible(fn (Get $get): bool => str_contains((string) ($get('pr_sap_text') ?? ''), '[ISI]'))
                    ->state(function (Get $get): HtmlString {
                        $count = substr_count((string) ($get('pr_sap_text') ?? ''), '[ISI]');

                        return new HtmlString(
                            '<div class="rounded-2xl bg-amber-500/12 border border-amber-500/30 px-4 py-3 text-xs text-amber-800 dark:text-amber-200 font-medium">'
                            .'<strong>Perhatian Teks PR SAP:</strong> Masih terdapat <strong>'.$count.'</strong> penanda <code>[ISI]</code> yang belum dilengkapi. PR belum dapat diajukan ke Reviewer sebelum seluruh bagian tersebut terisi.'
                            .'</div>',
                        );
                    }),

                FileUpload::make('sap_pr_print_path')
                    ->label('Unggah Hasil Cetak PR dari SAP (PRINT_PR_SAP.pdf)')
                    ->disk('local')
                    ->directory('planning-folders/sap-prints')
                    ->acceptedFileTypes(['application/pdf'])
                    ->helperText('Format PDF hasil cetak transaksi ME53N di SAP.')
                    ->live(),

                Textarea::make('notes')
                    ->label('Catatan Internal Perencanaan')
                    ->placeholder('Catatan tambahan untuk Reviewer, AVP, atau rekan Drafter...')
                    ->rows(2),
            ]);
    }

    protected static function getMultiPoSection(): Section
    {
        return Section::make('Realisasi Multi-PO (Pemecahan ke Beberapa Rekanan)')
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->description('Diisi saat pengadaan sudah menerbitkan satu atau beberapa nomor PO pada sistem SAP/Receiving.')
            ->collapsed()
            ->schema([
                Repeater::make('pos')
                    ->relationship()
                    ->label('Daftar PO Terkait')
                    ->addActionLabel('+ Tambah Nomor PO')
                    ->defaultItems(0)
                    ->collapsible()
                    ->live()
                    ->itemLabel(fn (array $state): string => trim((string) ($state['po_number'] ?? 'PO Baru'))
                        .(filled($state['vendor_name'] ?? null) ? ' · '.$state['vendor_name'] : ''))
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 6])->schema([
                            TextInput::make('po_number')
                                ->label('Nomor PO')
                                ->required()
                                ->maxLength(40),

                            DatePicker::make('po_date')
                                ->label('Tanggal PO')
                                ->native(false)
                                ->displayFormat('d/m/Y'),

                            TextInput::make('vendor_name')
                                ->label('Nama Rekanan / Vendor')
                                ->maxLength(255),

                            TextInput::make('quantity')
                                ->label('Kuantitas PO')
                                ->numeric()
                                ->default(0),

                            TextInput::make('amount_idr')
                                ->label('Nilai PO')
                                ->prefix('Rp')
                                ->numeric()
                                ->default(0),

                            DatePicker::make('eta_date')
                                ->label('ETA PO')
                                ->native(false)
                                ->displayFormat('d/m/Y'),
                        ]),
                    ]),
            ]);
    }

    protected static function renderLiveSummary(Get $get, ?PlanningPurchaseRequisition $record): HtmlString
    {
        $items = $get('items');
        $totalOe = 0.0;
        $itemCount = 0;

        if (is_array($items)) {
            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $itemCount++;
                $qty = (float) ($item['quantity'] ?? 0);
                $price = (float) ($item['unit_price_idr'] ?? 0);
                $sub = (float) ($item['subtotal_idr'] ?? 0);
                $totalOe += ($qty > 0 && $price > 0) ? round($qty * $price, 2) : $sub;
            }
        } elseif ($record instanceof PlanningPurchaseRequisition) {
            $totalOe = (float) $record->total_oe_idr;
            $itemCount = $record->items()->count();
        }

        $pos = $get('pos');
        $poCount = is_array($pos) ? count($pos) : ($record?->pos()->count() ?? 0);

        $prNumber = (string) ($get('pr_number') ?? $record?->pr_number ?? '');
        $prSapText = (string) ($get('pr_sap_text') ?? $record?->pr_sap_text ?? '');
        $sapPrintState = $get('sap_pr_print_path');
        $hasSapPrint = is_array($sapPrintState) ? $sapPrintState !== [] : filled($sapPrintState ?: $record?->sap_pr_print_path);

        $documents = [];
        $histories = [];

        if ($record instanceof PlanningPurchaseRequisition && $record->exists) {
            $documents = $record->documents()
                ->orderBy('doc_type')
                ->get()
                ->map(fn (PlanningPrDocument $doc): array => [
                    'doc_type' => $doc->doc_type,
                    'file_name' => $doc->file_name,
                ])
                ->all();

            $histories = $record->histories()
                ->with('actor')
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn (PlanningPrHistory $h): array => [
                    'actor' => $h->actor?->name ?? 'Sistem',
                    'action' => str_replace('_', ' ', ucfirst($h->action)),
                    'notes' => $h->notes,
                    'at' => $h->created_at?->format('d/m/Y H:i') ?? '-',
                ])
                ->all();
        }

        return new HtmlString(
            view('filament.planning-non-sp.components.pr-live-summary', [
                'totalOe' => round($totalOe, 2),
                'itemCount' => $itemCount,
                'poCount' => $poCount,
                'prNumber' => $prNumber,
                'placeholderCount' => substr_count($prSapText, '[ISI]'),
                'hasSapPrint' => $hasSapPrint,
                'oeFormat' => (string) ($get('oe_format') ?? $record?->oe_format ?? 'cif_pv'),
                'documents' => $documents,
                'histories' => $histories,
            ])->render(),
        );
    }
}
