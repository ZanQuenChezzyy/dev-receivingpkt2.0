<?php

namespace App\Filament\Resources\WarehouseTransmittals\Schemas;

use App\Models\WarehouseTransmittal;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WarehouseTransmittalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Transmittal Pengiriman')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('transmittal_no')
                            ->label('Transmittal No')
                            ->required()
                            ->disabled()
                            ->maxLength(255),
                        Select::make('warehouse_destination_id')
                            ->relationship('destination', 'name')
                            ->label('Tujuan Gudang')
                            ->required()
                            ->disabled(),
                        DatePicker::make('tanggal')
                            ->label('Tanggal')
                            ->required()
                            ->disabled(),
                        Select::make('created_by')
                            ->relationship('createdBy', 'name')
                            ->label('Dibuat Oleh')
                            ->required()
                            ->disabled(),
                    ]),

                Section::make('Status Serah Terima Pergudangan Sparepart')
                    ->description('Informasi otomatis dari proses scan terima fisik di Unit Pergudangan Sparepart.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->visible(fn (?WarehouseTransmittal $record): bool => $record instanceof WarehouseTransmittal)
                    ->schema([
                        TextInput::make('handover_status_label')
                            ->label('Status Serah Terima')
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(fn (?WarehouseTransmittal $record): string => match ($record?->handover_status) {
                                'received' => 'Diterima Lengkap (Sesuai)',
                                'discrepancy' => 'Diterima dengan Kekurangan Qty',
                                'partially_received' => 'Diterima Sebagian',
                                'legacy' => 'Arsip Lama',
                                default => 'Menunggu Penerimaan Gudang',
                            }),
                        TextInput::make('target_warehouse_label')
                            ->label('SLoc / Gudang Penerima')
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(function (?WarehouseTransmittal $record): string {
                                $wh = $record?->targetSparepartWarehouse;

                                return $wh ? "{$wh->storage_location} — {$wh->name} ({$wh->group_name})" : '-';
                            }),
                        Select::make('received_by')
                            ->relationship('receivedByUser', 'name')
                            ->label('Diterima Oleh (Petugas Gudang)')
                            ->placeholder('Belum diterima')
                            ->disabled(),
                        DateTimePicker::make('received_at')
                            ->label('Waktu Diterima Gudang')
                            ->displayFormat('d/m/Y H:i')
                            ->disabled(),
                        Textarea::make('handover_notes')
                            ->label('Catatan Serah Terima Gudang')
                            ->placeholder('-')
                            ->rows(2)
                            ->columnSpanFull()
                            ->disabled(),
                    ]),
            ]);
    }
}
