<?php

namespace App\Filament\PlanningSparepart\Resources\RolItems;

use App\Filament\PlanningSparepart\Resources\RolItems\Pages\ManageRolItems;
use App\Models\SpPlanPicProgress;
use App\Models\SpPlanRolItem;
use App\Models\SpPlanRolPeriod;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use UnitEnum;

class RolItemResource extends Resource
{
    protected static ?string $model = SpPlanRolItem::class;

    protected static ?string $slug = 'rol-items';

    protected static string|UnitEnum|null $navigationGroup = 'Operasional Mingguan';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::WrenchScrewdriver;

    protected static ?string $navigationLabel = 'ROL Sparepart';

    protected static ?string $modelLabel = 'Item ROL Sparepart';

    protected static ?string $pluralModelLabel = 'ROL Sparepart';

    protected static ?string $recordTitleAttribute = 'material_code';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'period:id,name,snapshot_date',
            'rotorEvaluation:id,material_code,recommendation_note,conclusion,letter_number',
            'assetNumbers:id,material_code,asset_number,used_asset_number,is_used,dof_letter_number',
        ])->withSum('liveWarehouseStocks as live_boh_total', 'qty_boh');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                Select::make('period_id')
                    ->label('Periode Snapshot ROL')
                    ->relationship('period', 'name')
                    ->required()
                    ->native(false),
                TextInput::make('material_code')
                    ->label('Kode Material')
                    ->required()
                    ->maxLength(40),
                TextInput::make('description')
                    ->label('Deskripsi Material')
                    ->columnSpanFull(),
                Select::make('mvt_type')
                    ->label('Tipe Mvt')
                    ->options(['TA' => 'TA', 'RUTIN' => 'RUTIN'])
                    ->native(false),
                TextInput::make('priority')
                    ->label('Prioritas (1–6)')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(6),
                Toggle::make('is_critical')
                    ->label('Material Critical'),
                TextInput::make('eca_status')
                    ->label('Status ECA')
                    ->maxLength(80),
                TextInput::make('boh')->label('BOH Snapshot')->numeric(),
                TextInput::make('rop')->label('ROP')->numeric(),
                TextInput::make('qty_order_combined')->label('Order Gabungan (MMM & ROR)')->numeric(),
                TextInput::make('draft_pr')->label('Draft PR')->maxLength(60),
                TextInput::make('created_pr_number')->label('No. Create PR')->maxLength(60),
                DatePicker::make('created_pr_at')->label('Tanggal Create PR')->native(false),
                TextInput::make('pic_name')->label('PIC')->maxLength(80),
                Textarea::make('remarks')->label('Keterangan')->rows(2)->columnSpanFull(),
            ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        $activePeriodId = SpPlanRolPeriod::query()->where('is_active', true)->value('id')
            ?? SpPlanRolPeriod::query()->latest('snapshot_date')->value('id');

        return $table
            ->defaultSort('priority')
            ->columns([
                TextColumn::make('material_code')
                    ->label('Kode & Deskripsi Material')
                    ->weight(FontWeight::Bold)
                    ->fontFamily('mono')
                    ->description(fn (SpPlanRolItem $record): string => Str::limit((string) $record->description, 58))
                    ->searchable(['material_code', 'description'])
                    ->sortable(),

                TextColumn::make('mvt_type')
                    ->label('Mvt')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'TA' ? 'warning' : 'info')
                    ->sortable(),

                TextColumn::make('priority')
                    ->label('Prio')
                    ->badge()
                    ->formatStateUsing(fn (?int $state): string => $state ? "P{$state}" : '-')
                    ->color(fn (?int $state): string => match ($state) {
                        1 => 'danger',
                        2 => 'warning',
                        3 => 'info',
                        default => 'gray',
                    })
                    ->sortable(),

                IconColumn::make('is_critical')
                    ->label('Critical')
                    ->boolean()
                    ->trueIcon('heroicon-s-exclamation-triangle')
                    ->trueColor('danger')
                    ->falseIcon('heroicon-o-minus')
                    ->falseColor('gray')
                    ->sortable(),

                TextColumn::make('abc_indicator')
                    ->label('ABC / MRP')
                    ->formatStateUsing(fn (SpPlanRolItem $record): string => trim(($record->abc_indicator ?: '-').' / '.($record->mrp_type ?: '-')))
                    ->badge()
                    ->color('gray'),

                TextColumn::make('boh')
                    ->label('BOH / Live 6 SLoc')
                    ->numeric(decimalPlaces: 0)
                    ->description(function (SpPlanRolItem $record): string {
                        $live = $record->getAttribute('live_boh_total');

                        return $live !== null
                            ? 'Live Gudang: '.number_format((float) $live, 0, ',', '.').' '.$record->uom
                            : 'Belum ada di Gudang SP';
                    })
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('qty_order_combined')
                    ->label('Order Gabungan')
                    ->numeric(decimalPlaces: 0)
                    ->description(fn (SpPlanRolItem $record): string => 'ROP '.number_format((float) $record->rop, 0, ',', '.').' • Max '.number_format((float) $record->max_stock, 0, ',', '.'))
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('created_pr_number')
                    ->label('Status PR / PIC')
                    ->state(fn (SpPlanRolItem $record): string => $record->created_pr_number ?: ($record->draft_pr ?: 'Belum Ada PR'))
                    ->badge()
                    ->color(fn (SpPlanRolItem $record): string => match (true) {
                        filled($record->created_pr_number) => 'success',
                        filled($record->draft_pr) && ! str_contains(strtoupper((string) $record->draft_pr), 'TIDAK') => 'info',
                        default => 'gray',
                    })
                    ->description(fn (SpPlanRolItem $record): string => $record->pic_name ? 'PIC: '.$record->pic_name : ($record->rol_priority_label ?: '-'))
                    ->searchable(['created_pr_number', 'draft_pr', 'pic_name']),

                TextColumn::make('cross_check')
                    ->label('Cross-Check')
                    ->state(function (SpPlanRolItem $record): string {
                        $parts = [];
                        if ($record->rotorEvaluation !== null) {
                            $parts[] = 'Rotor: '.($record->rotorEvaluation->conclusion ?: Str::limit((string) $record->rotorEvaluation->recommendation_note, 18));
                        }
                        if ($record->assetNumbers->isNotEmpty()) {
                            $unused = $record->assetNumbers->where('is_used', false)->first();
                            $parts[] = $unused ? 'Asset: '.$unused->asset_number : 'Asset Terpakai';
                        }

                        return $parts !== [] ? implode(' | ', $parts) : '-';
                    })
                    ->wrap()
                    ->toggleable(),

                TextColumn::make('purchasing_group')
                    ->label('PG')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('eca_status')
                    ->label('ECA')
                    ->badge()
                    ->color(fn (?string $state): string => match (strtoupper((string) $state)) {
                        'HIGH' => 'danger',
                        'MEDIUM' => 'warning',
                        default => 'gray',
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('period_id')
                    ->label('Periode Snapshot')
                    ->relationship('period', 'name')
                    ->default($activePeriodId)
                    ->native(false),

                SelectFilter::make('mvt_type')
                    ->label('Mvt Type')
                    ->options(['TA' => 'TA', 'RUTIN' => 'RUTIN'])
                    ->native(false),

                SelectFilter::make('priority')
                    ->label('Prioritas')
                    ->options([
                        1 => 'Prioritas 1',
                        2 => 'Prioritas 2',
                        3 => 'Prioritas 3',
                        4 => 'Prioritas 4',
                        5 => 'Prioritas 5',
                        6 => 'Prioritas 6',
                    ])
                    ->native(false),

                TernaryFilter::make('is_critical')
                    ->label('Material Critical'),

                SelectFilter::make('abc_indicator')
                    ->label('Indikator ABC')
                    ->options([
                        'A' => 'A — Fast Moving',
                        'B' => 'B — Slow Moving',
                        'C' => 'C — Non Moving',
                        'D' => 'D — Insurance/SCP',
                        'E' => 'E — New Item',
                        'X' => 'X — Obsolete',
                    ])
                    ->native(false),

                SelectFilter::make('mrp_type')
                    ->label('MRP Type')
                    ->options(['V1' => 'V1', 'PD' => 'PD'])
                    ->native(false),

                TernaryFilter::make('has_created_pr')
                    ->label('Status Create PR')
                    ->placeholder('Semua')
                    ->trueLabel('Sudah Create PR')
                    ->falseLabel('Belum Create PR')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('created_pr_number')->where('created_pr_number', '!=', ''),
                        false: fn (Builder $query): Builder => $query->where(fn (Builder $q): Builder => $q->whereNull('created_pr_number')->orWhere('created_pr_number', '')),
                    ),
            ])
            ->recordActions([
                Action::make('input_pr')
                    ->label('Input PR')
                    ->icon('heroicon-o-document-plus')
                    ->color('primary')
                    ->modalHeading(fn (SpPlanRolItem $record): string => 'Input / Perbarui PR — '.$record->material_code)
                    ->form([
                        TextInput::make('created_pr_number')
                            ->label('Nomor PR')
                            ->default(fn (SpPlanRolItem $record): ?string => $record->created_pr_number)
                            ->required()
                            ->maxLength(60),
                        DatePicker::make('created_pr_at')
                            ->label('Tanggal Create PR')
                            ->default(fn (SpPlanRolItem $record) => $record->created_pr_at ?? now())
                            ->native(false)
                            ->required(),
                        TextInput::make('pic_name')
                            ->label('PIC')
                            ->default(fn (SpPlanRolItem $record): string => (string) ($record->pic_name ?: strtoupper(Str::before(Auth::user()?->name ?? '', ' '))))
                            ->required()
                            ->maxLength(80),
                        Textarea::make('remarks')
                            ->label('Keterangan')
                            ->default(fn (SpPlanRolItem $record): ?string => $record->remarks)
                            ->rows(2),
                    ])
                    ->action(function (SpPlanRolItem $record, array $data): void {
                        $hadPr = $record->hasCreatedPr();
                        $picName = strtoupper(trim((string) $data['pic_name']));

                        $record->forceFill([
                            'created_pr_number' => trim((string) $data['created_pr_number']),
                            'created_pr_at' => $data['created_pr_at'],
                            'pic_name' => $picName,
                            'pic_user_id' => Auth::id(),
                            'remarks' => $data['remarks'] ?? $record->remarks,
                        ])->save();

                        // Perbarui realisasi PIC otomatis pada periode yang sama jika baru pertama kali diisi PR
                        if (! $hadPr && $record->period_id) {
                            $progress = SpPlanPicProgress::query()
                                ->where('period_id', $record->period_id)
                                ->where('pic_name', $picName)
                                ->first();

                            if ($progress !== null) {
                                if ($record->mvt_type === 'TA') {
                                    $progress->realisasi_ta_p4++;
                                } else {
                                    $progress->realisasi_rutin++;
                                }
                                $progress->total_realisasi = $progress->realisasi_rutin + $progress->realisasi_ta_p4;
                                $progress->kekurangan_akhir = max(0, $progress->target_akumulasi - $progress->total_realisasi);
                                $progress->save();
                            }
                        }

                        Notification::make()
                            ->title('PR Berhasil Disimpan')
                            ->body("Nomor PR {$record->created_pr_number} tercatat untuk material {$record->material_code}.")
                            ->success()
                            ->send();
                    }),
                EditAction::make()->modalWidth('2xl'),
            ])
            ->striped()
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRolItems::route('/'),
        ];
    }
}
