<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions;

use App\Enums\PlanningCommodityGroup;
use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\Pages\CreatePlanningPurchaseRequisition;
use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\Pages\EditPlanningPurchaseRequisition;
use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\Pages\ListPlanningPurchaseRequisitions;
use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\Pages\ViewPlanningPurchaseRequisition;
use App\Models\PlanningMaterial;
use App\Models\PlanningPrDocument;
use App\Models\PlanningPurchaseRequisition;
use App\Models\User;
use App\Services\PlanningPrFolderGeneratorService;
use App\Services\PlanningPrWorkflowService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema as DbSchema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class PlanningPurchaseRequisitionResource extends Resource
{
    protected static ?string $model = PlanningPurchaseRequisition::class;

    protected static string|UnitEnum|null $navigationGroup = 'Ringkasan';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    public static function getNavigationLabel(): string
    {
        return 'Pusat PR';
    }

    public static function getModelLabel(): string
    {
        return 'Purchase Requisition';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Pusat Purchase Requisition (PR)';
    }

    public static function getNavigationBadge(): ?string
    {
        if (! DbSchema::hasTable('planning_purchase_requisitions')) {
            return null;
        }

        $activeCount = PlanningPurchaseRequisition::query()
            ->where('current_stage', '<', 8)
            ->count();

        return $activeCount > 0 ? (string) $activeCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas Purchase Requisition (PR) & Jalur Pengadaan')
                ->schema([
                    Grid::make(['default' => 1, 'md' => 4])->schema([
                        TextInput::make('pr_number')
                            ->label('Nomor PR SAP (boleh kosong saat Draft OE)')
                            ->placeholder('Contoh: 2400041568')
                            ->maxLength(40),

                        Select::make('source_type')
                            ->label('Sumber Kebutuhan')
                            ->options([
                                'stock_rop' => 'Evaluasi Stok < ROP',
                                'mr_sr' => 'Permohonan MR / SR User',
                                'manual' => 'Input Manual Perencanaan',
                            ])
                            ->default('stock_rop')
                            ->required()
                            ->native(false),

                        Select::make('procurement_channel')
                            ->label('Jalur Pengadaan')
                            ->options([
                                'PKT' => 'Internal PKT',
                                'PI' => 'Sentralisasi Pupuk Indonesia (PI)',
                            ])
                            ->default('PKT')
                            ->required()
                            ->native(false),

                        Select::make('commodity_group')
                            ->label('Kelompok Komoditas')
                            ->options(PlanningCommodityGroup::options())
                            ->default(PlanningCommodityGroup::ChemicalMethanol->value)
                            ->required()
                            ->native(false),
                    ]),

                    Grid::make(['default' => 1, 'md' => 4])->schema([
                        TextInput::make('title')
                            ->label('Judul Pengadaan PR')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(['default' => 1, 'md' => 2]),

                        Select::make('oe_format')
                            ->label('Format Kalkulasi OE')
                            ->options([
                                'cif_pv' => 'Non-Impor (Present Value CIF)',
                                'import_mp' => 'Impor (Harga Pasar/Kontrak × Kurs BI)',
                            ])
                            ->default('cif_pv')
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
                            ->default(now()),

                        DatePicker::make('target_eta_date')
                            ->label('Target Kedatangan (ETA)'),

                        TextInput::make('material_group')
                            ->label('Material Group (MG)')
                            ->maxLength(30),

                        TextInput::make('purchasing_group')
                            ->label('Purchasing Group (PG)')
                            ->maxLength(30),
                    ]),
                ]),

            Section::make('Rincian Item Material & Owner Estimate (Multi-Material)')
                ->schema([
                    Repeater::make('items')
                        ->relationship()
                        ->label('Daftar Item PR')
                        ->defaultItems(1)
                        ->schema([
                            Grid::make(['default' => 1, 'md' => 6])->schema([
                                Select::make('planning_material_id')
                                    ->label('Referensi Material')
                                    ->options(fn (): array => DbSchema::hasTable('planning_materials')
                                        ? PlanningMaterial::query()->orderBy('name')->get()->mapWithKeys(fn (PlanningMaterial $m): array => [$m->id => "{$m->material_code} - {$m->name}"])->all()
                                        : [])
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(function (?int $state, callable $set): void {
                                        if ($state === null) {
                                            return;
                                        }
                                        $mat = PlanningMaterial::query()->find($state);
                                        if ($mat instanceof PlanningMaterial) {
                                            $set('material_code', $mat->material_code);
                                            $set('material_name', $mat->name);
                                            $set('uom', $mat->uom);
                                        }
                                    }),

                                TextInput::make('material_code')
                                    ->label('Kode SAP')
                                    ->maxLength(40),

                                TextInput::make('material_name')
                                    ->label('Nama Material / Jasa')
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('quantity')
                                    ->label('Kuantitas')
                                    ->numeric()
                                    ->default(1)
                                    ->required(),

                                TextInput::make('uom')
                                    ->label('Satuan')
                                    ->default('Kg')
                                    ->required()
                                    ->maxLength(20),

                                TextInput::make('unit_price_idr')
                                    ->label('Harga Satuan OE (Rp)')
                                    ->numeric()
                                    ->default(0)
                                    ->required(),
                            ]),
                        ]),
                ]),

            Section::make('Folder PR Digital (SPEK, Teks PR SAP, & Berkas Cetak SAP)')
                ->schema([
                    Textarea::make('specification_text')
                        ->label('Spesifikasi Teknis (SPEK)')
                        ->rows(3),

                    Textarea::make('pr_sap_text')
                        ->label('Teks PR SAP (bagian bertanda [ISI] wajib dilengkapi sebelum diajukan ke Review)')
                        ->rows(3),

                    FileUpload::make('sap_pr_print_path')
                        ->label('Unggah Hasil Cetak PR dari SAP (PRINT_PR_SAP.pdf)')
                        ->disk('local')
                        ->directory('planning-folders/sap-prints')
                        ->acceptedFileTypes(['application/pdf']),

                    Textarea::make('notes')
                        ->label('Catatan Internal')
                        ->rows(2),
                ]),

            Section::make('Realisasi Multi-PO (Apabila 1 PR Terpecah ke Beberapa Vendor)')
                ->collapsed()
                ->schema([
                    Repeater::make('pos')
                        ->relationship()
                        ->label('Daftar PO Terkait')
                        ->defaultItems(0)
                        ->schema([
                            Grid::make(['default' => 1, 'md' => 6])->schema([
                                TextInput::make('po_number')
                                    ->label('Nomor PO')
                                    ->required()
                                    ->maxLength(40),

                                DatePicker::make('po_date')
                                    ->label('Tanggal PO'),

                                TextInput::make('vendor_name')
                                    ->label('Nama Rekanan / Vendor')
                                    ->maxLength(255),

                                TextInput::make('quantity')
                                    ->label('Kuantitas PO')
                                    ->numeric()
                                    ->default(0),

                                TextInput::make('amount_idr')
                                    ->label('Nilai PO (Rp)')
                                    ->numeric()
                                    ->default(0),

                                DatePicker::make('eta_date')
                                    ->label('ETA PO'),
                            ]),
                        ]),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Ringkasan Status Pusat PR')
                ->schema([
                    Grid::make(['default' => 1, 'md' => 4])->schema([
                        TextEntry::make('pr_number')
                            ->label('Nomor PR SAP')
                            ->default('DRAFT (Pra-PR SAP)')
                            ->weight(FontWeight::Bold),

                        TextEntry::make('stage_display')
                            ->label('Tahap Pusat PR')
                            ->state(fn (PlanningPurchaseRequisition $record): string => $record->stageLabel())
                            ->badge(),

                        TextEntry::make('status')
                            ->label('Status')
                            ->badge(),

                        TextEntry::make('procurement_channel')
                            ->label('Jalur Pengadaan')
                            ->badge(),
                    ]),

                    Grid::make(['default' => 1, 'md' => 4])->schema([
                        TextEntry::make('title')
                            ->label('Judul Pengadaan')
                            ->columnSpan(['default' => 1, 'md' => 2]),

                        TextEntry::make('total_oe_idr')
                            ->label('Total Nilai OE')
                            ->money('IDR', locale: 'id'),

                        TextEntry::make('tkdn_badge')
                            ->label('Kewajiban Form TKDN')
                            ->state(fn (PlanningPurchaseRequisition $record): string => $record->requires_tkdn ? 'Wajib (> Rp1 Miliar)' : 'Tidak Wajib')
                            ->badge()
                            ->color(fn (PlanningPurchaseRequisition $record): string => $record->requires_tkdn ? 'warning' : 'gray'),
                    ]),

                    TextEntry::make('pr_sap_text')
                        ->label('Teks PR SAP')
                        ->default('-'),

                    TextEntry::make('specification_text')
                        ->label('Spesifikasi Teknis')
                        ->default('-'),

                    TextEntry::make('hold_reason')
                        ->label('Alasan Hold Aktif')
                        ->visible(fn (PlanningPurchaseRequisition $record): bool => $record->is_on_hold),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('pr_number')
                    ->label('No. PR SAP')
                    ->default('DRAFT (Pra-PR)')
                    ->weight(FontWeight::Bold)
                    ->searchable()
                    ->copyable(),

                TextColumn::make('title')
                    ->label('Judul Pengadaan')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->limit(42),

                TextColumn::make('commodity_group')
                    ->label('Komoditas')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => PlanningCommodityGroup::tryFrom((string) $state)?->shortLabel() ?? (string) $state),

                TextColumn::make('procurement_channel')
                    ->label('Jalur')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'PI' ? 'info' : 'gray'),

                TextColumn::make('stage_label')
                    ->label('Tahap (1–8)')
                    ->state(fn (PlanningPurchaseRequisition $record): string => $record->stageLabel())
                    ->badge()
                    ->color('primary'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Hold' => 'danger',
                        'Menunggu Review', 'Menunggu Persetujuan AVP', 'Menunggu Approval VP' => 'warning',
                        'OK', 'Rilis / Pengadaan', 'Proses di PI', 'Sudah PO' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('total_oe_idr')
                    ->label('Total OE (Rp)')
                    ->numeric(decimalPlaces: 0, decimalSeparator: ',', thousandsSeparator: '.')
                    ->sortable(),

                TextColumn::make('pic.name')
                    ->label('PIC Drafter')
                    ->default('-'),
            ])
            ->filters([
                SelectFilter::make('commodity_group')
                    ->label('Komoditas')
                    ->options(PlanningCommodityGroup::options()),

                SelectFilter::make('procurement_channel')
                    ->label('Jalur Pengadaan')
                    ->options([
                        'PKT' => 'Internal PKT',
                        'PI' => 'Sentralisasi PI',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (PlanningPurchaseRequisition $record): bool => (bool) auth()->user()?->can('update', $record)),
            ]);
    }

    /**
     * Kumpulan tombol aksi workflow Pusat PR & Folder PR Digital untuk halaman View maupun Edit.
     *
     * @return list<Action>
     */
    public static function buildWorkflowHeaderActions(PlanningPurchaseRequisition $record): array
    {
        return [
            Action::make('generateFolderPdf')
                ->label('Buat PDF Folder PR')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->visible(fn (): bool => (bool) auth()->user()?->can('Draft Planning Pr'))
                ->action(function () use ($record): void {
                    $user = auth()->user();
                    $docs = app(PlanningPrFolderGeneratorService::class)->generateFolderDocuments(
                        $record,
                        $user instanceof User ? $user : null,
                    );
                    Notification::make()
                        ->title('Folder PR Berhasil Dibuat')
                        ->body(count($docs).' dokumen PDF standar berhasil diperbarui.')
                        ->success()
                        ->send();
                }),

            Action::make('downloadOePdf')
                ->label('Unduh PDF OE')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->visible(fn (): bool => $record->documents()->where('doc_type', 'OE')->exists())
                ->action(function () use ($record): ?StreamedResponse {
                    $doc = $record->documents()->where('doc_type', 'OE')->first();
                    if (! $doc instanceof PlanningPrDocument || ! Storage::disk($doc->disk)->exists($doc->file_path)) {
                        return null;
                    }

                    return Storage::disk($doc->disk)->download($doc->file_path, $doc->file_name);
                }),

            Action::make('submitForReview')
                ->label('Ajukan ke Reviewer')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->visible(fn (): bool => $record->isEditableByDrafter() && (bool) auth()->user()?->can('Draft Planning Pr'))
                ->action(function () use ($record): void {
                    $user = auth()->user();
                    if (! $user instanceof User) {
                        return;
                    }

                    try {
                        app(PlanningPrWorkflowService::class)->submitForReview($record, $user);
                        Notification::make()
                            ->title('PR Diajukan ke Reviewer')
                            ->body('Draft PR telah dikunci dan diteruskan ke Tahap 3 (Review).')
                            ->success()
                            ->send();
                    } catch (ValidationException $e) {
                        Notification::make()
                            ->title('Kelengkapan PR Belum Terpenuhi')
                            ->body(collect($e->errors())->flatten()->implode(' '))
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('approveReview')
                ->label('Setujui Review')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => (int) $record->current_stage === 3 && ! $record->is_on_hold && (bool) auth()->user()?->can('Review Planning Pr'))
                ->schema([
                    Textarea::make('notes')
                        ->label('Catatan Reviewer (opsional)')
                        ->rows(2),
                ])
                ->action(function (array $data) use ($record): void {
                    $user = auth()->user();
                    if ($user instanceof User) {
                        app(PlanningPrWorkflowService::class)->approveReview($record, $user, $data['notes'] ?? null);
                        Notification::make()->title('Review Disetujui')->body('PR diteruskan ke Tahap 4 (Persetujuan AVP).')->success()->send();
                    }
                }),

            Action::make('approveAvp')
                ->label('Setujui AVP')
                ->icon('heroicon-o-shield-check')
                ->color('success')
                ->visible(fn (): bool => (int) $record->current_stage === 4 && ! $record->is_on_hold && (bool) auth()->user()?->can('Approve Avp Planning Pr'))
                ->schema([
                    Textarea::make('notes')
                        ->label('Catatan AVP (opsional)')
                        ->rows(2),
                ])
                ->action(function (array $data) use ($record): void {
                    $user = auth()->user();
                    if ($user instanceof User) {
                        app(PlanningPrWorkflowService::class)->approveAvp($record, $user, $data['notes'] ?? null);
                        Notification::make()->title('Disetujui AVP')->success()->send();
                    }
                }),

            Action::make('releaseVp')
                ->label('Setujui & Rilis PR (VP PP&P)')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->visible(fn (): bool => (int) $record->current_stage === 5 && ! $record->is_on_hold && (bool) auth()->user()?->can('Release Vp Planning Pr'))
                ->schema([
                    Textarea::make('notes')
                        ->label('Catatan Rilis VP PP&P (opsional)')
                        ->rows(2),
                ])
                ->action(function (array $data) use ($record): void {
                    $user = auth()->user();
                    if ($user instanceof User) {
                        app(PlanningPrWorkflowService::class)->releaseVp($record, $user, $data['notes'] ?? null);
                        Notification::make()->title('PR Resmi Dirilis')->body('Status PR diperbarui ke Tahap 7 (Pengadaan).')->success()->send();
                    }
                }),

            Action::make('holdPr')
                ->label('Hold PR')
                ->icon('heroicon-o-pause-circle')
                ->color('warning')
                ->visible(fn (): bool => ! $record->is_on_hold && (int) $record->current_stage < 8 && (bool) auth()->user()?->can('Hold Planning Pr'))
                ->schema([
                    Textarea::make('reason')
                        ->label('Alasan Penahanan (Hold)')
                        ->required()
                        ->rows(2),
                ])
                ->action(function (array $data) use ($record): void {
                    $user = auth()->user();
                    if ($user instanceof User) {
                        app(PlanningPrWorkflowService::class)->hold($record, $user, (string) $data['reason']);
                        Notification::make()->title('PR Ditahan (Hold)')->warning()->send();
                    }
                }),

            Action::make('resumeHoldPr')
                ->label('Buka Status Hold')
                ->icon('heroicon-o-play-circle')
                ->color('info')
                ->visible(fn (): bool => $record->is_on_hold && (bool) auth()->user()?->can('Hold Planning Pr'))
                ->action(function () use ($record): void {
                    $user = auth()->user();
                    if ($user instanceof User) {
                        app(PlanningPrWorkflowService::class)->resumeFromHold($record, $user);
                        Notification::make()->title('Status Hold Dibuka')->success()->send();
                    }
                }),

            Action::make('returnToDrafter')
                ->label('Kembalikan ke Drafter')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('danger')
                ->visible(fn (): bool => ((int) $record->current_stage > 2 || $record->is_on_hold) && (bool) auth()->user()?->can('Return Planning Pr'))
                ->schema([
                    Textarea::make('reason')
                        ->label('Catatan Revisi untuk Drafter')
                        ->required()
                        ->rows(2),
                ])
                ->action(function (array $data) use ($record): void {
                    $user = auth()->user();
                    if ($user instanceof User) {
                        app(PlanningPrWorkflowService::class)->returnToDrafter($record, $user, (string) $data['reason']);
                        Notification::make()->title('PR Dikembalikan ke Drafter')->body('Kunci edit Drafter pada Tahap 2 telah dibuka kembali.')->warning()->send();
                    }
                }),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanningPurchaseRequisitions::route('/'),
            'create' => CreatePlanningPurchaseRequisition::route('/create'),
            'view' => ViewPlanningPurchaseRequisition::route('/{record}'),
            'edit' => EditPlanningPurchaseRequisition::route('/{record}/edit'),
        ];
    }
}
