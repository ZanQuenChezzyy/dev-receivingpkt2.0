<?php

namespace App\Filament\PlanningNonSp\Resources\PlanningPoReferences;

use App\Filament\PlanningNonSp\Resources\PlanningPoReferences\Pages\ListPlanningPoReferences;
use App\Models\PurchaseOrderIssued;
use App\Models\User;
use App\Services\PortalAccessService;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class PlanningPoReferenceResource extends Resource
{
    protected static ?string $model = PurchaseOrderIssued::class;

    protected static ?string $slug = 'referensi-po-sap';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?int $navigationSort = 30;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::DocumentDuplicate;

    protected static ?string $navigationLabel = 'Referensi PO Terakhir (SAP)';

    protected static ?string $modelLabel = 'Referensi PO';

    protected static ?string $pluralModelLabel = 'Referensi PO Terakhir (SAP)';

    protected static ?string $recordTitleAttribute = 'purchase_order_no';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && app(PortalAccessService::class)->canAccessPanel($user, PortalAccessService::PANEL_PLANNING_NON_SP);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Purchase Order (SAP)')
                    ->icon('heroicon-o-document-duplicate')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('purchase_order_no')
                            ->label('Nomor PO')
                            ->weight('bold')
                            ->copyable()
                            ->placeholder('-'),
                        TextEntry::make('item_no')
                            ->label('Item PO')
                            ->badge()
                            ->placeholder('-'),
                        TextEntry::make('po_status')
                            ->label('Status PO')
                            ->badge()
                            ->color('info')
                            ->placeholder('-'),
                        TextEntry::make('material_code')
                            ->label('Kode Material')
                            ->copyable()
                            ->placeholder('-'),
                        TextEntry::make('description')
                            ->label('Deskripsi Material / Jasa')
                            ->columnSpan(2)
                            ->placeholder('-'),
                        TextEntry::make('vendor_name')
                            ->label('Vendor / Rekanan')
                            ->columnSpan(2)
                            ->placeholder('-'),
                        TextEntry::make('requisitioner')
                            ->label('Requisitioner')
                            ->placeholder('-'),
                    ]),

                Section::make('Harga, Incoterm, & Jadwal Pengiriman (Acuan OE)')
                    ->icon('heroicon-o-calculator')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('qty_po')
                            ->label('Kuantitas PO')
                            ->numeric(decimalPlaces: 2)
                            ->suffix(fn (PurchaseOrderIssued $record): string => $record->uoi ? ' '.$record->uoi : '')
                            ->placeholder('-'),
                        TextEntry::make('currency')
                            ->label('Mata Uang')
                            ->badge()
                            ->color('warning')
                            ->placeholder('-'),
                        TextEntry::make('incoterm')
                            ->label('Incoterm')
                            ->badge()
                            ->color('gray')
                            ->placeholder('-'),
                        TextEntry::make('net_price')
                            ->label('Harga Satuan (Net Price)')
                            ->numeric(decimalPlaces: 2)
                            ->placeholder('-'),
                        TextEntry::make('total_amount_in_lc')
                            ->label('Total Nilai (IDR / LC)')
                            ->numeric(decimalPlaces: 0)
                            ->prefix('Rp ')
                            ->weight('bold')
                            ->placeholder('-'),
                        TextEntry::make('material_type')
                            ->label('Tipe Material / MRP')
                            ->formatStateUsing(fn (PurchaseOrderIssued $record): string => trim(implode(' / ', array_filter([$record->material_type, $record->mrp_type]))) ?: '-'),
                        TextEntry::make('date_create')
                            ->label('Tanggal Terbit PO')
                            ->date('d/m/Y')
                            ->placeholder('-'),
                        TextEntry::make('delivery_date_po')
                            ->label('Target Pengiriman (ETA PO)')
                            ->date('d/m/Y')
                            ->placeholder('-'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('date_create', 'desc')
            ->columns([
                TextColumn::make('purchase_order_no')
                    ->label('No. PO')
                    ->weight('bold')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('item_no')
                    ->label('Item')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('material_code')
                    ->label('Kode Material')
                    ->fontFamily('mono')
                    ->copyable()
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('description')
                    ->label('Deskripsi Material / Jasa')
                    ->searchable()
                    ->limit(55)
                    ->wrap(),
                TextColumn::make('vendor_name')
                    ->label('Vendor / Rekanan')
                    ->searchable()
                    ->limit(35)
                    ->wrap(),
                TextColumn::make('qty_po')
                    ->label('Qty')
                    ->numeric(decimalPlaces: 2)
                    ->suffix(fn (PurchaseOrderIssued $record): string => $record->uoi ? ' '.$record->uoi : '')
                    ->alignEnd(),
                TextColumn::make('incoterm')
                    ->label('Incoterm')
                    ->badge()
                    ->color('gray')
                    ->placeholder('-'),
                TextColumn::make('currency')
                    ->label('Curr')
                    ->badge()
                    ->color('info')
                    ->placeholder('-'),
                TextColumn::make('net_price')
                    ->label('Harga Satuan')
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('total_amount_in_lc')
                    ->label('Total Nilai (IDR)')
                    ->numeric(decimalPlaces: 0)
                    ->prefix('Rp ')
                    ->alignEnd()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('date_create')
                    ->label('Tgl PO')
                    ->date('d/m/Y')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('delivery_date_po')
                    ->label('ETA PO')
                    ->date('d/m/Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('currency')
                    ->label('Mata Uang')
                    ->options([
                        'IDR' => 'IDR',
                        'USD' => 'USD',
                        'EUR' => 'EUR',
                        'SGD' => 'SGD',
                        'JPY' => 'JPY',
                    ]),
                SelectFilter::make('incoterm')
                    ->label('Incoterm')
                    ->options([
                        'CIF' => 'CIF',
                        'FOB' => 'FOB',
                        'CFR' => 'CFR',
                        'DDP' => 'DDP',
                        'EXW' => 'EXW',
                    ]),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Detail')
                    ->modalHeading(fn (PurchaseOrderIssued $record): string => 'Referensi PO '.$record->purchase_order_no),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanningPoReferences::route('/'),
        ];
    }
}
