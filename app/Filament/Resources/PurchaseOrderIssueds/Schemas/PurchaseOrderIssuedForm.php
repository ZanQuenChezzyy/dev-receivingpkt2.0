<?php

namespace App\Filament\Resources\PurchaseOrderIssueds\Schemas;

use App\Models\PurchaseOrderIssued;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PurchaseOrderIssuedForm
{
    /**
     * Gabungkan opsi baku dengan nilai record saat ini agar data historis SAP tetap valid saat diubah.
     *
     * @param  array<string, string>  $options
     * @return array<string, string>
     */
    private static function withCurrentOption(array $options, ?string $currentValue): array
    {
        if (filled($currentValue) && ! array_key_exists($currentValue, $options)) {
            $options[$currentValue] = $currentValue;
        }

        return $options;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi PO')
                    ->description('Masukkan informasi umum tentang Purchase Order')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('purchase_order_no')
                                ->label('No. Purchase Order')
                                ->placeholder('Masukkan nomor PO')
                                ->helperText('Contoh: 5000004191')
                                ->required()
                                ->maxLength(12)
                                ->live(onBlur: true)
                                ->afterStateUpdated(function ($state, callable $set, callable $get): void {
                                    $itemNo = $get('item_no');
                                    if (filled($state) && filled($itemNo)) {
                                        $set('purchase_order_and_item', trim((string) $state).'-'.trim((string) $itemNo));
                                    }
                                }),

                            TextInput::make('item_no')
                                ->label('Item No.')
                                ->placeholder('Masukkan nomor item PO')
                                ->helperText('Contoh: 10, 20, 30')
                                ->numeric()
                                ->step('any')
                                ->minValue(1)
                                ->maxValue(8388607)
                                ->rule('integer')
                                ->required()
                                ->live(onBlur: true)
                                ->afterStateUpdated(function ($state, callable $set, callable $get): void {
                                    $poNo = $get('purchase_order_no');
                                    if (filled($poNo) && filled($state)) {
                                        $set('purchase_order_and_item', trim((string) $poNo).'-'.trim((string) $state));
                                    }
                                }),

                            TextInput::make('purchase_order_and_item')
                                ->label('Purchase Order & Item')
                                ->disabled()
                                ->dehydrated()
                                ->placeholder('Otomatis Terisi')
                                ->maxLength(20),

                            TextInput::make('material_code')
                                ->label('Kode Material')
                                ->maxLength(20)
                                ->placeholder('Masukkan kode material'),
                        ]),

                        Textarea::make('description')
                            ->label('Deskripsi Material')
                            ->required()
                            ->columnSpanFull()
                            ->rows(3)
                            ->autosize()
                            ->placeholder('Tulis nama material atau detail spesifikasi'),

                        Grid::make(2)->schema([
                            TextInput::make('qty_po')
                                ->label('Kuantitas')
                                ->placeholder('Masukkan kuantitas')
                                ->helperText('Contoh: 1000 atau 12.5')
                                ->required()
                                ->numeric()
                                ->step('any')
                                ->minValue(0)
                                ->default(0),

                            Select::make('uoi')
                                ->label('Unit of Issue (UOI)')
                                ->placeholder('Pilih UOI')
                                ->options(fn (?PurchaseOrderIssued $record): array => self::withCurrentOption([
                                    'AML' => 'AML',
                                    'ASY' => 'ASY',
                                    'AU' => 'AU',
                                    'BAG' => 'BAG',
                                    'BAL' => 'BAL',
                                    'BDL' => 'BDL',
                                    'BOX' => 'BOX',
                                    'BT' => 'BT',
                                    'BTG' => 'BTG',
                                    'CAN' => 'CAN',
                                    'CAR' => 'CAR',
                                    'CM' => 'CM',
                                    'CRD' => 'CRD',
                                    'CV' => 'CV',
                                    'CYL' => 'CYL',
                                    'DR' => 'DR',
                                    'DZ' => 'DZ',
                                    'EA' => 'EA',
                                    'FT' => 'FT',
                                    'G' => 'G',
                                    'GAL' => 'GAL',
                                    'KG' => 'KG',
                                    'KIT' => 'KIT',
                                    'KL' => 'KL',
                                    'L' => 'L',
                                    'LBR' => 'LBR',
                                    'LGT' => 'LGT',
                                    'LIC' => 'LIC',
                                    'LMI' => 'LMI',
                                    'LNK' => 'LNK',
                                    'LOT' => 'LOT',
                                    'M' => 'M',
                                    'M2' => 'M2',
                                    'M3' => 'M3',
                                    'ML' => 'ML',
                                    'MM' => 'MM',
                                    'MM3' => 'MM3',
                                    'MON' => 'MON',
                                    'NM3' => 'NM3',
                                    'PAA' => 'PAA',
                                    'PAC' => 'PAC',
                                    'PC' => 'PC',
                                    'PKT' => 'PKT',
                                    'PL' => 'PL',
                                    'ROL' => 'ROL',
                                    'SAK' => 'SAK',
                                    'SET' => 'SET',
                                    'SHT' => 'SHT',
                                    'STK' => 'STK',
                                    'TON' => 'TON',
                                    'TUB' => 'TUB',
                                    'UN' => 'UN',
                                    'VIA' => 'VIA',
                                    'YD' => 'YD',
                                    'YD3' => 'YD3',
                                ], $record?->uoi))
                                ->native(false)
                                ->searchable()
                                ->required(),

                            Select::make('material_type')
                                ->label('Material Type')
                                ->placeholder('Pilih Material Type (opsional)')
                                ->options(fn (?PurchaseOrderIssued $record): array => self::withCurrentOption([
                                    'ZSP' => 'ZSP',
                                    'ZPM' => 'ZPM',
                                    'ZRM' => 'ZRM',
                                    'ZSM' => 'ZSM',
                                    'ZFP' => 'ZFP',
                                ], $record?->material_type))
                                ->native(false)
                                ->searchable(),

                            TextInput::make('requisitioner')
                                ->label('Requisitioner')
                                ->placeholder('Masukkan Requisitioner')
                                ->maxLength(100)
                                ->dehydrateStateUsing(fn (?string $state): string => trim((string) ($state ?? ''))),
                        ]),

                        // Penambahan Currency, Net Price, dan Total Amount dalam Grid 3
                        Grid::make(3)->schema([
                            Select::make('currency')
                                ->label('Mata Uang')
                                ->placeholder('Pilih Mata Uang')
                                ->options(fn (?PurchaseOrderIssued $record): array => self::withCurrentOption([
                                    'IDR' => 'IDR - Rupiah',
                                    'USD' => 'USD - US Dollar',
                                    'EUR' => 'EUR - Euro',
                                    'JPY' => 'JPY - Yen',
                                    'SGD' => 'SGD - Singapore Dollar',
                                    'AUD' => 'AUD - Australian Dollar',
                                ], $record?->currency))
                                ->default('IDR')
                                ->searchable()
                                ->native(false)
                                ->required(),

                            TextInput::make('net_price')
                                ->label('Net Price')
                                ->placeholder('Harga satuan')
                                ->numeric()
                                ->step('any')
                                ->minValue(0)
                                ->default(0)
                                ->required(),

                            TextInput::make('total_amount_in_lc')
                                ->label('Total Amount in LC')
                                ->placeholder('Total nilai uang')
                                ->numeric()
                                ->step('any')
                                ->minValue(0)
                                ->default(0)
                                ->required(),
                        ]),
                    ])->columnSpan(1),

                Group::make()
                    ->schema([
                        Section::make('Vendor & Pengiriman')
                            ->description('Informasi vendor dan tanggal pengiriman')
                            ->icon('heroicon-o-truck')
                            ->schema([
                                Grid::make(2)->schema([
                                    TextInput::make('vendor_id')
                                        ->label('ID Vendor')
                                        ->placeholder('Masukkan ID Vendor')
                                        ->maxLength(20),

                                    TextInput::make('vendor_name')
                                        ->label('ID & Nama Vendor')
                                        ->placeholder('Masukkan ID & Nama vendor')
                                        ->required()
                                        ->maxLength(100),
                                ]),

                                Grid::make(2)->schema([
                                    DatePicker::make('date_create')
                                        ->label('Tanggal PO Dibuat')
                                        ->placeholder('Pilih tanggal dibuat')
                                        ->native(false)
                                        ->required()
                                        ->displayFormat('d M Y'),

                                    DatePicker::make('delivery_date_po')
                                        ->label('Tanggal Pengiriman (PO)')
                                        ->placeholder('Pilih tanggal pengiriman')
                                        ->native(false)
                                        ->displayFormat('d M Y'),
                                ]),
                            ])->columnSpan(1),

                        Section::make('Lainnya')
                            ->icon('heroicon-o-cog')
                            ->schema([
                                Grid::make(2)->schema([
                                    Select::make('po_status')
                                        ->label('Status')
                                        ->placeholder('Pilih status Purchase Order')
                                        ->options(fn (?PurchaseOrderIssued $record): array => self::withCurrentOption([
                                            'A' => 'A',
                                            'B' => 'B',
                                            'C' => 'C',
                                            'D' => 'D',
                                            'E' => 'E',
                                        ], $record?->po_status))
                                        ->native(false),

                                    Select::make('mrp_type')
                                        ->label('MRP TYPE')
                                        ->placeholder('Pilih MRP TYPE')
                                        ->options(fn (?PurchaseOrderIssued $record): array => self::withCurrentOption([
                                            'V1' => 'V1',
                                            'PD' => 'PD',
                                            'ND' => 'ND',
                                            'INVESTASI' => 'INVESTASI',
                                            'NONSTOCK' => 'NONSTOCK',
                                            'NOT FOUND' => 'NOT FOUND',
                                        ], $record?->mrp_type))
                                        ->required()
                                        ->native(false),
                                ]),
                                Grid::make(2)->schema([
                                    Select::make('aac')
                                        ->label('Account Assignment Cat.')
                                        ->placeholder('Pilih AAC')
                                        ->options(fn (?PurchaseOrderIssued $record): array => self::withCurrentOption([
                                            'A' => 'A',
                                            'K' => 'K',
                                            'P' => 'P',
                                            'U' => 'U',
                                        ], $record?->aac))
                                        ->native(false),

                                    Select::make('abc_indicator')
                                        ->label('ABC Indicator')
                                        ->placeholder('Pilih ABC')
                                        ->searchable()
                                        ->options(fn (?PurchaseOrderIssued $record): array => self::withCurrentOption([
                                            'A' => 'A',
                                            'B' => 'B',
                                            'C' => 'C',
                                            'D' => 'D',
                                            'E' => 'E',
                                            'F' => 'F',
                                            'G' => 'G',
                                            'H' => 'H',
                                            'I' => 'I',
                                            'J' => 'J',
                                            'K' => 'K',
                                            'L' => 'L',
                                            'M' => 'M',
                                            'N' => 'N',
                                            'O' => 'O',
                                            'P' => 'P',
                                            'Q' => 'Q',
                                            'R' => 'R',
                                            'S' => 'S',
                                            'T' => 'T',
                                            'U' => 'U',
                                            'V' => 'V',
                                            'W' => 'W',
                                            'X' => 'X',
                                            'Y' => 'Y',
                                            'Z' => 'Z',
                                        ], $record?->abc_indicator))
                                        ->native(false),
                                ]),
                                TextInput::make('incoterm')
                                    ->label('Incoterm')
                                    ->placeholder('Masukkan Incoterm')
                                    ->maxLength(100)
                                    ->helperText('Contoh: CIF JAKARTA'),
                            ]),
                    ]),
            ])->columns(2);
    }
}
