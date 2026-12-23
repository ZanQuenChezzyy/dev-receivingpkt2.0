<?php

namespace App\Filament\SparepartWarehouse\Resources\SparepartLoanReceipts;

use App\Filament\SparepartWarehouse\Resources\SparepartLoanReceipts\Pages\CreateSparepartLoanReceipt;
use App\Filament\SparepartWarehouse\Resources\SparepartLoanReceipts\Pages\EditSparepartLoanReceipt;
use App\Filament\SparepartWarehouse\Resources\SparepartLoanReceipts\Pages\ListSparepartLoanReceipts;
use App\Models\SparepartLoanReceipt;
use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Services\SparepartLoanHandoverService;
use App\Services\SparepartWarehouseAccessService;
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
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class SparepartLoanReceiptResource extends Resource
{
    protected static ?string $model = SparepartLoanReceipt::class;

    protected static ?string $slug = 'sparepart-loan-receipts';

    protected static string|UnitEnum|null $navigationGroup = 'Penerimaan & Serah Terima';

    protected static ?int $navigationSort = 30;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?string $navigationLabel = 'Penerimaan Peminjaman User';

    protected static ?string $modelLabel = 'Peminjaman User';

    protected static ?string $pluralModelLabel = 'Penerimaan Peminjaman User';

    protected static ?string $recordTitleAttribute = 'loan_no';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Serah Terima Peminjaman User (Receiving → Pergudangan)')
                    ->icon('heroicon-o-arrows-right-left')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Select::make('source_type')
                            ->label('Sumber Peminjaman')
                            ->options([
                                'receiving_loan' => 'Peminjaman User dari Receiving',
                                'user_return' => 'Pengembalian Peminjaman User',
                                'third_party_loan' => 'Peminjaman Anper / Pihak Ketiga',
                            ])
                            ->default('receiving_loan')
                            ->required(),

                        Select::make('sparepart_warehouse_id')
                            ->label('Gudang / SLoc Tujuan')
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
                                        $wh->id => "{$wh->storage_location} — {$wh->name}",
                                    ])
                                    ->all();
                            })
                            ->searchable()
                            ->required()
                            ->disabled(fn (?SparepartLoanReceipt $record): bool => $record !== null && ($record->stock_posted || $record->status !== SparepartLoanReceipt::STATUS_WAITING)),

                        TextInput::make('material_code_sap')
                            ->label('Kode Material SAP')
                            ->required()
                            ->maxLength(64)
                            ->disabled(fn (?SparepartLoanReceipt $record): bool => $record !== null && ($record->stock_posted || $record->status !== SparepartLoanReceipt::STATUS_WAITING)),

                        TextInput::make('uom')
                            ->label('Satuan (UoM)')
                            ->default('EA')
                            ->required()
                            ->maxLength(32),

                        TextInput::make('description')
                            ->label('Deskripsi Material')
                            ->required()
                            ->maxLength(500)
                            ->columnSpanFull(),

                        TextInput::make('qty_borrowed')
                            ->label('Qty Dipinjam / Diserahkan')
                            ->numeric()
                            ->step('any')
                            ->minValue(0.0001)
                            ->required()
                            ->disabled(fn (?SparepartLoanReceipt $record): bool => $record !== null && ($record->stock_posted || $record->status !== SparepartLoanReceipt::STATUS_WAITING)),

                        TextInput::make('bin_lokasi')
                            ->label('Bin Lokasi Penyimpanan')
                            ->maxLength(120),

                        TextInput::make('borrower_name')
                            ->label('Nama Peminjam / User')
                            ->required()
                            ->maxLength(180),

                        TextInput::make('borrower_npk')
                            ->label('NPK Peminjam')
                            ->maxLength(64),

                        TextInput::make('borrower_unit')
                            ->label('Unit Kerja Peminjam')
                            ->maxLength(180),

                        TextInput::make('equipment_no')
                            ->label('Nomor Equipment')
                            ->maxLength(120),

                        DatePicker::make('handover_date')
                            ->label('Tanggal Serah Terima')
                            ->default(now()),

                        DatePicker::make('return_due_date')
                            ->label('Batas Pengembalian'),

                        Textarea::make('notes')
                            ->label('Catatan')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['warehouse', 'receivingSender', 'warehouseReceiver']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('loan_no')->label('No. Peminjaman')->fontFamily('mono')->weight('bold')->searchable()->sortable(),
                TextColumn::make('warehouse.storage_location')->label('SLoc')->badge()->sortable(),
                TextColumn::make('material_code_sap')->label('Kode Material')->fontFamily('mono')->searchable(),
                TextColumn::make('description')->label('Deskripsi')->searchable()->wrap()->limit(45),
                TextColumn::make('qty_borrowed')->label('Qty Pinjam')->numeric(decimalPlaces: 2)->alignEnd(),
                TextColumn::make('qty_received_warehouse')->label('Qty Terima')->numeric(decimalPlaces: 2)->alignEnd()->placeholder('-'),
                TextColumn::make('borrower_name')
                    ->label('Peminjam')
                    ->description(fn (SparepartLoanReceipt $record): ?string => trim(($record->borrower_npk ? $record->borrower_npk.' · ' : '').($record->borrower_unit ?? '')) ?: null)
                    ->searchable(['borrower_name', 'borrower_npk', 'borrower_unit']),
                TextColumn::make('return_due_date')->label('Jatuh Tempo')->date('d/m/Y')->placeholder('-')->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'menunggu_terima' => 'Menunggu Terima Gudang',
                        'diterima_gudang' => 'Diterima Gudang',
                        'dikembalikan_user' => 'Dikembalikan User',
                        'selesai' => 'Selesai',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'menunggu_terima' => 'warning',
                        'diterima_gudang' => 'info',
                        'selesai' => 'success',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('sparepart_warehouse_id')
                    ->label('Gudang (SLoc)')
                    ->relationship('warehouse', 'storage_location')
                    ->getOptionLabelFromRecordUsing(fn (SparepartWarehouse $record): string => "{$record->storage_location} — {$record->name}")
                    ->preload(),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'menunggu_terima' => 'Menunggu Terima Gudang',
                        'diterima_gudang' => 'Diterima Gudang',
                        'dikembalikan_user' => 'Dikembalikan User',
                        'selesai' => 'Selesai',
                    ]),
            ])
            ->recordActions([
                Action::make('confirm_receive')
                    ->label('Konfirmasi Terima')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(function (SparepartLoanReceipt $record): bool {
                        $user = Auth::user();

                        return $record->status === SparepartLoanReceipt::STATUS_WAITING
                            && $user instanceof User
                            && $user->can('Update Sparepart Loan Receipt')
                            && $record->warehouse !== null
                            && app(SparepartWarehouseAccessService::class)->canManageWarehouse($user, $record->warehouse);
                    })
                    ->fillForm(fn (SparepartLoanReceipt $record): array => [
                        'qty_received' => (float) $record->qty_borrowed,
                        'bin_lokasi' => $record->bin_lokasi,
                        'post_to_stock' => true,
                    ])
                    ->schema([
                        TextInput::make('qty_received')->label('Qty Diterima Fisik')->numeric()->step('any')->required(),
                        TextInput::make('bin_lokasi')->label('Bin Lokasi')->maxLength(120),
                        Toggle::make('post_to_stock')->label('Posting masuk ke BOH & Kartu Stok')->default(true),
                        Textarea::make('notes')->label('Catatan Penerimaan')->rows(2),
                    ])
                    ->action(function (SparepartLoanReceipt $record, array $data): void {
                        $user = Auth::user();
                        if (! $user instanceof User) {
                            return;
                        }

                        app(SparepartLoanHandoverService::class)->confirmReceiveAtWarehouse(
                            loan: $record,
                            qtyReceived: (float) $data['qty_received'],
                            binLokasi: $data['bin_lokasi'] ?? null,
                            postToStock: (bool) ($data['post_to_stock'] ?? false),
                            receiver: $user,
                            notes: $data['notes'] ?? null,
                        );

                        Notification::make()
                            ->title('Peminjaman Diterima Gudang')
                            ->body("Dokumen {$record->loan_no} berhasil dikonfirmasi.")
                            ->success()
                            ->send();
                    }),

                Action::make('complete_loan')
                    ->label('Tandai Selesai')
                    ->icon('heroicon-o-check-badge')
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(function (SparepartLoanReceipt $record): bool {
                        $user = Auth::user();

                        return $record->status === SparepartLoanReceipt::STATUS_RECEIVED
                            && $user instanceof User
                            && $user->can('Update Sparepart Loan Receipt')
                            && $record->warehouse !== null
                            && app(SparepartWarehouseAccessService::class)->canManageWarehouse($user, $record->warehouse);
                    })
                    ->action(function (SparepartLoanReceipt $record): void {
                        $user = Auth::user();
                        if (! $user instanceof User) {
                            return;
                        }

                        app(SparepartLoanHandoverService::class)->completeLoan($record, $user);

                        Notification::make()
                            ->title('Peminjaman Selesai')
                            ->success()
                            ->send();
                    }),

                EditAction::make()
                    ->label('Ubah')
                    ->visible(fn (SparepartLoanReceipt $record): bool => static::canEdit($record)),
            ])
            ->emptyStateHeading('Belum ada data peminjaman user')
            ->emptyStateDescription('Data serah terima peminjaman material dari Receiving ke Pergudangan akan tampil di sini.')
            ->emptyStateIcon('heroicon-o-arrows-right-left');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSparepartLoanReceipts::route('/'),
            'create' => CreateSparepartLoanReceipt::route('/create'),
            'edit' => EditSparepartLoanReceipt::route('/{record}/edit'),
        ];
    }
}
