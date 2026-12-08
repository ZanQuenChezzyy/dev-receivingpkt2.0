<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions;

use App\Enums\PlanningCommodityGroup;
use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\Pages\CreatePlanningPurchaseRequisition;
use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\Pages\EditPlanningPurchaseRequisition;
use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\Pages\ListPlanningPurchaseRequisitions;
use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\Pages\ViewPlanningPurchaseRequisition;
use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\Schemas\PlanningPurchaseRequisitionForm;
use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\Schemas\PlanningPurchaseRequisitionInfolist;
use App\Models\PlanningPrDocument;
use App\Models\PlanningPurchaseRequisition;
use App\Models\User;
use App\Services\PlanningPrFolderGeneratorService;
use App\Services\PlanningPrWorkflowService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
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
        return PlanningPurchaseRequisitionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PlanningPurchaseRequisitionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                ColumnGroup::make('Informasi PR', [
                    TextColumn::make('pr_number')
                        ->label('No. PR SAP')
                        ->icon('heroicon-m-document-duplicate')
                        ->iconColor('primary')
                        ->color('primary')
                        ->default('DRAFT (Pra-PR)')
                        ->weight(FontWeight::Bold)
                        ->fontFamily('mono')
                        ->searchable()
                        ->copyable()
                        ->copyMessage('Nomor PR disalin!'),

                    TextColumn::make('title')
                        ->label('Judul Pengadaan')
                        ->weight(FontWeight::SemiBold)
                        ->searchable()
                        ->limit(42)
                        ->tooltip(fn (PlanningPurchaseRequisition $record): string => $record->title),

                    TextColumn::make('commodity_group')
                        ->label('Komoditas')
                        ->badge()
                        ->formatStateUsing(fn (mixed $state): string => PlanningCommodityGroup::tryFrom((string) $state)?->shortLabel() ?? (string) $state),

                    TextColumn::make('procurement_channel')
                        ->label('Jalur')
                        ->badge()
                        ->color(fn (string $state): string => $state === 'PI' ? 'info' : 'gray'),
                ]),

                ColumnGroup::make('Alur & Nilai OE', [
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
                        ->prefix('Rp ')
                        ->weight(FontWeight::Bold)
                        ->sortable(),

                    TextColumn::make('pic.name')
                        ->label('PIC Drafter')
                        ->default('-'),
                ]),
            ])
            ->filters([
                SelectFilter::make('commodity_group')
                    ->label('Komoditas')
                    ->native(false)
                    ->options(PlanningCommodityGroup::options()),

                SelectFilter::make('procurement_channel')
                    ->label('Jalur Pengadaan')
                    ->native(false)
                    ->options([
                        'PKT' => 'Internal PKT',
                        'PI' => 'Sentralisasi PI',
                    ]),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()->color('gray'),
                    EditAction::make()
                        ->color('info')
                        ->visible(fn (PlanningPurchaseRequisition $record): bool => (bool) auth()->user()?->can('update', $record)),
                ])
                    ->label('')
                    ->icon(Heroicon::EllipsisHorizontal)
                    ->size(Size::Small)
                    ->color('info')
                    ->outlined()
                    ->button(),
            ])
            ->emptyStateHeading('Belum ada Purchase Requisition')
            ->emptyStateDescription('Buat Draft PR baru untuk menyusun OE, SPEK, Teks PR SAP, dan pengajuan persetujuan berjenjang.')
            ->emptyStateIcon('heroicon-o-clipboard-document-list');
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
