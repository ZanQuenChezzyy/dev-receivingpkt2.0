<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningMrSrRequests;

use App\Enums\PlanningCommodityGroup;
use App\Filament\PlanningNonSp\Resources\PlanningMrSrRequests\Pages\CreatePlanningMrSrRequest;
use App\Filament\PlanningNonSp\Resources\PlanningMrSrRequests\Pages\EditPlanningMrSrRequest;
use App\Filament\PlanningNonSp\Resources\PlanningMrSrRequests\Pages\ListPlanningMrSrRequests;
use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\PlanningPurchaseRequisitionResource;
use App\Models\PlanningMrSrRequest;
use App\Models\User;
use App\Services\PlanningMrSrService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema as DbSchema;
use UnitEnum;

class PlanningMrSrRequestResource extends Resource
{
    protected static ?string $model = PlanningMrSrRequest::class;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 20;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox-stack';

    public static function getNavigationLabel(): string
    {
        return 'MR / SR & PR ke PI';
    }

    public static function getModelLabel(): string
    {
        return 'Permohonan MR / SR';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Monitoring MR / SR & PR Sentralisasi PI';
    }

    public static function getNavigationBadge(): ?string
    {
        if (! DbSchema::hasTable('planning_mr_sr_requests')) {
            return null;
        }

        $count = PlanningMrSrRequest::query()
            ->whereIn('status', ['IN PROGRESS', 'HOLD', 'PROCUREX', 'PR-U'])
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Registrasi Permohonan MR / SR (PPBJ & Distribusi Drafter)')
                ->description('Pencatatan permohonan masuk dari unit kerja, pengelompokan komoditas, serta jalur internal PKT atau sentralisasi PI.')
                ->icon('heroicon-o-inbox-stack')
                ->columnSpanFull()
                ->schema([
                    Grid::make(['default' => 1, 'md' => 12])->schema([
                        TextInput::make('no_mr_sr')
                            ->label('Nomor MR / SR')
                            ->placeholder('Contoh: MR-2026-0014')
                            ->prefixIcon('heroicon-o-hashtag')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true)
                            ->columnSpan(['default' => 1, 'md' => 4]),

                        ToggleButtons::make('request_type')
                            ->label('Jenis Permohonan')
                            ->options([
                                'MR' => 'Material (MR)',
                                'SR' => 'Jasa (SR)',
                            ])
                            ->icons([
                                'MR' => 'heroicon-o-cube',
                                'SR' => 'heroicon-o-wrench-screwdriver',
                            ])
                            ->colors([
                                'MR' => 'info',
                                'SR' => 'warning',
                            ])
                            ->inline()
                            ->default('MR')
                            ->required()
                            ->columnSpan(['default' => 1, 'md' => 4]),

                        DatePicker::make('received_at_ppbj')
                            ->label('Tanggal Masuk PPBJ')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->default(now())
                            ->columnSpan(['default' => 1, 'md' => 4]),
                    ]),

                    ToggleButtons::make('status')
                        ->label('Status Monitoring')
                        ->options(PlanningMrSrRequest::STATUS_OPTIONS)
                        ->colors([
                            'IN PROGRESS' => 'primary',
                            'HOLD' => 'warning',
                            'PROCUREX' => 'info',
                            'PR-U' => 'info',
                            'OK' => 'success',
                            'REALISASI' => 'success',
                            'REJECT / BATAL' => 'danger',
                        ])
                        ->inline()
                        ->live()
                        ->default('IN PROGRESS')
                        ->required(),

                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        TextInput::make('title')
                            ->label('Uraian Permohonan Material / Jasa')
                            ->placeholder('Ringkasan kebutuhan barang / jasa yang diminta unit')
                            ->required()
                            ->maxLength(255),

                        Select::make('requesting_unit_id')
                            ->label('Unit Kerja Pemohon')
                            ->relationship('requestingUnit', 'name')
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Nama Unit Kerja / Bagian')
                                    ->placeholder('Contoh: RENDALHAR P1A')
                                    ->required()
                                    ->maxLength(150),
                                TextInput::make('pic_email')
                                    ->label('Email PIC Unit (opsional)')
                                    ->email()
                                    ->maxLength(180),
                            ])
                            ->searchable()
                            ->preload()
                            ->native(false),
                    ]),

                    Grid::make(['default' => 1, 'md' => 4])->schema([
                        Select::make('commodity_group')
                            ->label('Kelompok Komoditas')
                            ->options(PlanningCommodityGroup::options())
                            ->default(PlanningCommodityGroup::ChemicalMethanol->value)
                            ->required()
                            ->native(false),

                        TextInput::make('estimated_value_idr')
                            ->label('Estimasi Nilai (Rp)')
                            ->prefix('Rp')
                            ->numeric()
                            ->default(0),

                        Select::make('pic_user_id')
                            ->label('PIC Drafter (otomatis bergilir untuk SR Jasa Rutin bila dikosongkan)')
                            ->relationship('pic', 'name')
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->columnSpan(['default' => 1, 'md' => 2]),
                    ]),

                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        Toggle::make('is_routine_service')
                            ->label('SR Jasa Rutin (aktifkan pembagian giliran otomatis ke Drafter)')
                            ->default(false),

                        Toggle::make('is_pi_centralized')
                            ->label('Pengadaan Sentralisasi ke Pupuk Indonesia (PR-U / PI)')
                            ->default(false),
                    ]),
                ]),

            Section::make('Berkas Folder 01 PR & MR')
                ->description('Dokumen pendukung dari unit peminta dan catatan tindak lanjut atau alasan penolakan.')
                ->icon('heroicon-o-folder-open')
                ->columnSpanFull()
                ->schema([
                    FileUpload::make('folder_attachment_path')
                        ->label('Unggah Dokumen Pendukung (Folder 01 PR & MR)')
                        ->disk('local')
                        ->directory('planning-folders/01-pr-mr'),

                    Textarea::make('notes')
                        ->label('Catatan / Keterangan Tambahan')
                        ->placeholder('Catatan koordinasi PPBJ, kelengkapan dokumen, atau informasi tambahan...')
                        ->rows(2),

                    Textarea::make('rejection_reason')
                        ->label('Alasan Batal / Penolakan')
                        ->placeholder('Tuliskan alasan pembatalan atau penolakan permohonan MR/SR...')
                        ->visible(fn (Get $get): bool => $get('status') === 'REJECT / BATAL' || filled($get('rejection_reason')))
                        ->rows(2),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                ColumnGroup::make('Permohonan MR / SR', [
                    TextColumn::make('no_mr_sr')
                        ->label('No. MR / SR')
                        ->icon('heroicon-m-inbox-stack')
                        ->iconColor('primary')
                        ->color('primary')
                        ->weight(FontWeight::Bold)
                        ->fontFamily('mono')
                        ->searchable()
                        ->copyable()
                        ->copyMessage('Nomor MR/SR disalin!'),

                    TextColumn::make('request_type')
                        ->label('Jenis')
                        ->badge()
                        ->color(fn (string $state): string => $state === 'SR' ? 'info' : 'gray'),

                    TextColumn::make('title')
                        ->label('Uraian Permohonan')
                        ->weight(FontWeight::SemiBold)
                        ->searchable()
                        ->limit(40)
                        ->tooltip(fn (PlanningMrSrRequest $record): string => $record->title),

                    TextColumn::make('requestingUnit.name')
                        ->label('Unit Pemohon')
                        ->default('-'),
                ]),

                ColumnGroup::make('Monitoring & PIC', [
                    TextColumn::make('received_at_ppbj')
                        ->label('Tgl PPBJ')
                        ->icon(Heroicon::CalendarDays)
                        ->iconColor('gray')
                        ->date('d/m/Y'),

                    TextColumn::make('pic.name')
                        ->label('PIC Drafter')
                        ->default('-'),

                    TextColumn::make('status')
                        ->label('Status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'OK', 'REALISASI' => 'success',
                            'PR-U', 'PROCUREX' => 'info',
                            'HOLD' => 'warning',
                            'REJECT / BATAL' => 'danger',
                            default => 'primary',
                        }),

                    TextColumn::make('purchaseRequisition.pr_number')
                        ->label('PR Terkait')
                        ->default('-'),
                ]),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->native(false)
                    ->options(PlanningMrSrRequest::STATUS_OPTIONS),

                SelectFilter::make('request_type')
                    ->label('Jenis')
                    ->native(false)
                    ->options([
                        'MR' => 'MR',
                        'SR' => 'SR',
                    ]),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->recordActions([
                ActionGroup::make([
                    Action::make('createDraftPr')
                        ->label('Buat Draft PR')
                        ->icon('heroicon-o-document-plus')
                        ->color('primary')
                        ->visible(fn (PlanningMrSrRequest $record): bool => $record->planning_purchase_requisition_id === null
                            && (bool) auth()->user()?->can('Draft Planning Pr'))
                        ->action(function (PlanningMrSrRequest $record) {
                            $user = auth()->user();
                            if (! $user instanceof User) {
                                return null;
                            }
                            $pr = app(PlanningMrSrService::class)->createLinkedDraftPr($record, $user);
                            Notification::make()
                                ->title('Draft PR Berhasil Dibuat')
                                ->body("Permohonan {$record->no_mr_sr} telah dihubungkan ke Pusat PR.")
                                ->success()
                                ->send();

                            return redirect()->to(PlanningPurchaseRequisitionResource::getUrl('edit', ['record' => $pr]));
                        }),

                    EditAction::make()->color('info'),
                ])
                    ->label('')
                    ->icon(Heroicon::EllipsisHorizontal)
                    ->size(Size::Small)
                    ->color('info')
                    ->outlined()
                    ->button(),
            ])
            ->emptyStateHeading('Belum ada Permohonan MR / SR')
            ->emptyStateDescription('Catat permohonan MR/SR dari unit peminta untuk didistribusikan ke PIC Drafter dan diteruskan ke Pusat PR.')
            ->emptyStateIcon('heroicon-o-inbox-stack');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanningMrSrRequests::route('/'),
            'create' => CreatePlanningMrSrRequest::route('/create'),
            'edit' => EditPlanningMrSrRequest::route('/{record}/edit'),
        ];
    }
}
