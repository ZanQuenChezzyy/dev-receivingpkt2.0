<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartIssues;

use App\Models\SparepartIssue;
use App\Models\SparepartMasterPlanner;
use App\Models\SparepartMasterPlantArea;
use App\Models\SparepartStock;
use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Services\SparepartIssueService;
use App\Services\SparepartWarehouseAccessService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class SparepartIssueSchema
{
    public static function form(Schema $schema, string $defaultIssueType = SparepartIssue::TYPE_RUTIN): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pengambilan Material (MIR)')
                    ->description('Pengambilan saat saldo BOH tidak mencukupi tetap diizinkan dengan peringatan visual merah dan penanda audit.')
                    ->icon('heroicon-o-arrow-right-start-on-rectangle')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Select::make('sparepart_warehouse_id')
                            ->label('Gudang / SLoc Asal')
                            ->options(function (): array {
                                $user = Auth::user();
                                $query = SparepartWarehouse::query()->where('is_active', true)->orderBy('storage_location');
                                if ($user instanceof User) {
                                    $allowedGroups = app(SparepartWarehouseAccessService::class)->assignedGroupCodes($user);
                                    if ($allowedGroups !== []) {
                                        $query->whereIn('group_code', $allowedGroups);
                                    }
                                }

                                return $query->get()
                                    ->mapWithKeys(fn (SparepartWarehouse $wh): array => [
                                        $wh->id => "{$wh->storage_location} — {$wh->name} ({$wh->group_name})",
                                    ])
                                    ->all();
                            })
                            ->searchable()
                            ->required()
                            ->live()
                            ->disabled(fn (string $operation): bool => $operation === 'edit'),

                        Select::make('issue_type')
                            ->label('Kategori Pengambilan')
                            ->options([
                                SparepartIssue::TYPE_RUTIN => 'Pengambilan Rutin',
                                SparepartIssue::TYPE_TA => 'Pengambilan Turn Around (TA)',
                            ])
                            ->default($defaultIssueType)
                            ->required()
                            ->disabled(fn (string $operation): bool => $operation === 'edit'),

                        TextInput::make('reservation_no')
                            ->label('No. Reservasi SAP')
                            ->maxLength(100),

                        TextInput::make('equipment_no')
                            ->label('Nomor Equipment')
                            ->maxLength(120),

                        TextInput::make('requester_npk')
                            ->label('NPK SAP Pemohon')
                            ->required()
                            ->maxLength(64),

                        TextInput::make('requester_name')
                            ->label('Nama Pemohon / Pengambil')
                            ->required()
                            ->maxLength(180),

                        TextInput::make('unit_kerja')
                            ->label('Unit Kerja')
                            ->required()
                            ->maxLength(180),

                        TextInput::make('no_hp')
                            ->label('No. HP')
                            ->maxLength(60),

                        Select::make('pabrik')
                            ->label('Pabrik')
                            ->options(fn (): array => SparepartMasterPlantArea::query()
                                ->where('is_active', true)
                                ->distinct()
                                ->orderBy('pabrik')
                                ->pluck('pabrik', 'pabrik')
                                ->all())
                            ->searchable()
                            ->allowHtml(false),

                        Select::make('area')
                            ->label('Area')
                            ->options(fn (): array => SparepartMasterPlantArea::query()
                                ->where('is_active', true)
                                ->distinct()
                                ->orderBy('area')
                                ->pluck('area', 'area')
                                ->all())
                            ->searchable(),

                        Select::make('planner_name')
                            ->label('Planner')
                            ->options(fn (): array => SparepartMasterPlanner::query()
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'name')
                                ->all())
                            ->searchable(),

                        Textarea::make('notes')
                            ->label('Catatan')
                            ->columnSpanFull()
                            ->rows(2),
                    ]),

                Section::make('Daftar Material Diambil')
                    ->icon('heroicon-o-cube')
                    ->columnSpanFull()
                    ->visible(fn (string $operation): bool => $operation === 'create')
                    ->schema([
                        Repeater::make('issue_items')
                            ->label('Item Material')
                            ->minItems(1)
                            ->columns(4)
                            ->schema([
                                TextInput::make('material_code_sap')
                                    ->label('Kode Material SAP')
                                    ->required()
                                    ->maxLength(64)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, callable $set, callable $get): void {
                                        $whId = $get('../../sparepart_warehouse_id');
                                        if (blank($state) || blank($whId)) {
                                            return;
                                        }
                                        $stock = SparepartStock::query()
                                            ->where('sparepart_warehouse_id', $whId)
                                            ->where('material_code_sap', trim($state))
                                            ->first();
                                        if ($stock instanceof SparepartStock) {
                                            $set('description', $stock->description);
                                            $set('uom', $stock->uom);
                                        }
                                    }),

                                TextInput::make('description')
                                    ->label('Deskripsi Material')
                                    ->required()
                                    ->maxLength(500)
                                    ->columnSpan(2),

                                TextInput::make('uom')
                                    ->label('UoM')
                                    ->default('EA')
                                    ->required()
                                    ->maxLength(32),

                                TextInput::make('qty_issued')
                                    ->label('Qty Diambil')
                                    ->numeric()
                                    ->step('any')
                                    ->minValue(0.0001)
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table, bool $isHistory = false): Table
    {
        return $table
            ->deferLoading()
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['warehouse', 'items']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('mir_number')
                    ->label('No. MIR')
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->copyable()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('warehouse.storage_location')
                    ->label('SLoc')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        '3B01', '3B02' => 'success',
                        '3C01', '3H01' => 'info',
                        '3B04', '3C02' => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('issue_type')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => strtoupper((string) $state))
                    ->color(fn (?string $state): string => $state === 'ta' ? 'warning' : 'info')
                    ->visible($isHistory),

                TextColumn::make('reservation_no')
                    ->label('Reservasi')
                    ->fontFamily('mono')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('requester_name')
                    ->label('Pemohon')
                    ->description(fn (SparepartIssue $record): ?string => trim(($record->requester_npk ? $record->requester_npk.' · ' : '').($record->unit_kerja ?? '')) ?: null)
                    ->searchable(['requester_name', 'requester_npk', 'unit_kerja']),

                TextColumn::make('items_summary')
                    ->label('Material & Qty')
                    ->getStateUsing(function (SparepartIssue $record): string {
                        return $record->items
                            ->take(2)
                            ->map(fn ($it): string => "{$it->material_code_sap} ({$it->qty_issued} {$it->uom})")
                            ->implode(', ')
                            .($record->items->count() > 2 ? ' +'.($record->items->count() - 2).' lainnya' : '');
                    })
                    ->wrap(),

                TextColumn::make('has_negative_stock_override')
                    ->label('Audit BOH')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'BOH Negatif' : 'Normal')
                    ->color(fn (bool $state): string => $state ? 'danger' : 'success'),

                IconColumn::make('inspect_reservasi')
                    ->label('Inspect Res.')
                    ->boolean()
                    ->alignCenter(),

                IconColumn::make('inspect_ci')
                    ->label('Inspect CI')
                    ->boolean()
                    ->alignCenter(),

                TextColumn::make('requested_at')
                    ->label('Tgl Input')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('sparepart_warehouse_id')
                    ->label('Gudang (SLoc)')
                    ->relationship('warehouse', 'storage_location')
                    ->getOptionLabelFromRecordUsing(fn (SparepartWarehouse $record): string => "{$record->storage_location} — {$record->name}")
                    ->preload(),

                Filter::make('negative_override')
                    ->label('Pengambilan BOH Negatif')
                    ->query(fn (Builder $query): Builder => $query->where('has_negative_stock_override', true)),
            ])
            ->recordActions([
                Action::make('toggle_inspect_reservasi')
                    ->label(fn (SparepartIssue $record): string => $record->inspect_reservasi ? 'Batal Res.' : 'Inspect Res.')
                    ->icon('heroicon-o-check-circle')
                    ->color(fn (SparepartIssue $record): string => $record->inspect_reservasi ? 'gray' : 'info')
                    ->visible(function (SparepartIssue $record) use ($isHistory): bool {
                        if ($isHistory) {
                            return false;
                        }
                        $user = Auth::user();

                        return $user instanceof User
                            && $user->can('Inspect Sparepart Issue')
                            && $record->warehouse !== null
                            && app(SparepartWarehouseAccessService::class)->canManageWarehouse($user, $record->warehouse);
                    })
                    ->action(function (SparepartIssue $record): void {
                        $user = Auth::user();
                        if (! $user instanceof User) {
                            return;
                        }
                        app(SparepartIssueService::class)->toggleInspectReservasi($record, ! $record->inspect_reservasi, $user);
                        Notification::make()->title('Inspect Reservasi Diperbarui')->success()->send();
                    }),

                Action::make('toggle_inspect_ci')
                    ->label(fn (SparepartIssue $record): string => $record->inspect_ci ? 'Batal CI' : 'Inspect CI')
                    ->icon('heroicon-o-check-badge')
                    ->color(fn (SparepartIssue $record): string => $record->inspect_ci ? 'gray' : 'success')
                    ->visible(function (SparepartIssue $record) use ($isHistory): bool {
                        if ($isHistory) {
                            return false;
                        }
                        $user = Auth::user();

                        return $user instanceof User
                            && $user->can('Inspect Sparepart Issue')
                            && $record->warehouse !== null
                            && app(SparepartWarehouseAccessService::class)->canManageWarehouse($user, $record->warehouse);
                    })
                    ->action(function (SparepartIssue $record): void {
                        $user = Auth::user();
                        if (! $user instanceof User) {
                            return;
                        }
                        $updated = app(SparepartIssueService::class)->toggleInspectCi($record, ! $record->inspect_ci, $user);
                        Notification::make()
                            ->title($updated->status === SparepartIssue::STATUS_ISSUED ? 'MIR Selesai & Dipindahkan ke Riwayat Issued' : 'Inspect CI Diperbarui')
                            ->success()
                            ->send();
                    }),

                Action::make('print_pdf')
                    ->label('Cetak PDF')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (SparepartIssue $record): string => route('filament.warehouse_sparepart.issues.print', $record))
                    ->openUrlInNewTab(),

                EditAction::make()
                    ->label('Ubah')
                    ->visible(fn (SparepartIssue $record): bool => ! $isHistory && auth()->user()?->can('update', $record) === true),
            ])
            ->emptyStateHeading($isHistory ? 'Belum ada riwayat issued MIR' : 'Belum ada pengambilan material aktif')
            ->emptyStateDescription($isHistory
                ? 'Dokumen MIR yang telah selesai diperiksa Reservasi & CI akan tersimpan di sini.'
                : 'Pengambilan material rutin atau TA yang sedang berjalan akan tampil di sini.')
            ->emptyStateIcon('heroicon-o-clipboard-document-list');
    }
}
