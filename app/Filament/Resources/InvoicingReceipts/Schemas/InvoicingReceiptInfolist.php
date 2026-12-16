<?php

namespace App\Filament\Resources\InvoicingReceipts\Schemas;

use App\Models\InvoicingReceipt;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Illuminate\Support\Facades\Storage;

class InvoicingReceiptInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Dokumen GRS / RDTV')
                    ->icon('heroicon-o-document-currency-dollar')
                    ->schema([
                        TextEntry::make('tanggal_terima_grs')
                            ->label('Tanggal Terima GRS')
                            ->date('d F Y')
                            ->icon('heroicon-m-calendar')
                            ->placeholder('-'),

                        TextEntry::make('jenis')
                            ->label('Jenis Dokumen')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'GRS' => 'success',
                                'RDTV' => 'warning',
                                default => 'gray',
                            }),

                        TextEntry::make('kategori_barang')
                            ->label('Kategori / Jenis Barang')
                            ->badge()
                            ->color('gray')
                            ->placeholder('-'),

                        TextEntry::make('no_grs')
                            ->label('No. GRS')
                            ->copyable()
                            ->placeholder('-'),

                        TextEntry::make('no_rdtv')
                            ->label('No. RDTV')
                            ->copyable()
                            ->placeholder('-'),

                        TextEntry::make('tanggal_info_grs')
                            ->label('Tanggal Info GRS ke Vendor')
                            ->date('d F Y')
                            ->placeholder('-'),

                        TextEntry::make('tanggal_penerimaan')
                            ->label('Tanggal Penerimaan (GRS)')
                            ->date('d F Y')
                            ->icon('heroicon-m-calendar')
                            ->copyable()
                            ->placeholder('-'),

                        TextEntry::make('delivery_date')
                            ->label('Delivery Date (GRS/RDTV)')
                            ->date('d F Y')
                            ->icon('heroicon-m-truck')
                            ->copyable()
                            ->placeholder('-'),
                    ])->columns(2),

                Section::make('Referensi PO & DO')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->schema([
                        TextEntry::make('no_po')
                            ->label('Nomor PO')
                            ->weight(FontWeight::Bold)
                            ->color('primary')
                            ->icon('heroicon-m-document-duplicate')
                            ->copyable(),

                        TextEntry::make('no_do')
                            ->label('Nomor DO')
                            ->icon('heroicon-m-truck')
                            ->copyable()
                            ->placeholder('-'),

                        TextEntry::make('material_type')
                            ->label('Tipe Material')
                            ->badge()
                            ->default(InvoicingReceipt::DEFAULT_MATERIAL_TYPE)
                            ->formatStateUsing(fn (?string $state): string => InvoicingReceipt::normalizeMaterialType($state))
                            ->color(fn (?string $state): string => InvoicingReceipt::normalizeMaterialType($state) === InvoicingReceipt::DEFAULT_MATERIAL_TYPE ? 'gray' : 'info')
                            ->placeholder(InvoicingReceipt::DEFAULT_MATERIAL_TYPE),

                        TextEntry::make('pic.name')
                            ->label('PIC Ditugaskan')
                            ->placeholder('Bebas ke Siapapun (Pool)')
                            ->badge()
                            ->color(fn ($record) => $record->pic_id ? 'primary' : 'warning')
                            ->icon(fn ($record) => $record->pic_id ? 'heroicon-m-user' : 'heroicon-m-user-group'),
                    ])->columns(2),

                Section::make('Informasi Vendor')
                    ->icon('heroicon-o-building-office')
                    ->schema([
                        TextEntry::make('vendor_name')
                            ->label('Nama Vendor')
                            ->weight(FontWeight::Bold)
                            ->placeholder('-'),

                        TextEntry::make('email_vendor')
                            ->label('Email Vendor')
                            ->icon('heroicon-m-envelope')
                            ->copyable()
                            ->placeholder('-'),

                        TextEntry::make('deskripsi')
                            ->label('Deskripsi')
                            ->columnSpanFull()
                            ->formatStateUsing(fn ($state) => filled($state) ? nl2br(e($state)) : '-')
                            ->html(),
                    ])->columns(2),

                Section::make('Rincian Penagihan & Mitraku')
                    ->icon('heroicon-o-receipt-percent')
                    ->schema([
                        TextEntry::make('currency')
                            ->label('Mata Uang')
                            ->state(fn (InvoicingReceipt $record): string => $record->resolved_currency)
                            ->badge()
                            ->color(fn (string $state): string => InvoicingReceipt::isForeignCurrency($state) ? 'info' : 'gray'),

                        TextEntry::make('no_invoice')
                            ->label('Nomor Invoice')
                            ->copyable()
                            ->placeholder('-'),

                        TextEntry::make('faktur_pajak')
                            ->label('Nomor Faktur Pajak')
                            ->copyable()
                            ->placeholder(fn (InvoicingReceipt $record): string => InvoicingReceipt::isForeignCurrency($record->resolved_currency) ? 'Tidak Perlu (PO Luar Negeri)' : '-'),

                        TextEntry::make('tanggal_invoice')
                            ->label('Tanggal Invoice')
                            ->date('d F Y')
                            ->icon('heroicon-m-calendar')
                            ->copyable()
                            ->placeholder('-'),

                        TextEntry::make('tanggal_faktur_pajak')
                            ->label('Tanggal Faktur Pajak')
                            ->date('d F Y')
                            ->icon('heroicon-m-calendar')
                            ->copyable()
                            ->placeholder('-'),

                        RepeatableEntry::make('items')
                            ->label('Daftar Rincian Barang Ditagihkan')
                            ->columnSpanFull()
                            ->visible(fn ($record) => $record?->items()->exists())
                            ->schema([
                                TextEntry::make('item_no')
                                    ->label('Item No.')
                                    ->badge()
                                    ->color('gray')
                                    ->placeholder('-')
                                    ->columnSpan(['default' => 12, 'sm' => 2, 'md' => 2]),

                                TextEntry::make('nama_barang')
                                    ->label('Nama / Deskripsi Barang')
                                    ->weight(FontWeight::SemiBold)
                                    ->columnSpan(['default' => 12, 'sm' => 10, 'md' => 10]),

                                TextEntry::make('no_grs')
                                    ->label('No. GRS')
                                    ->icon('heroicon-m-document-text')
                                    ->copyable()
                                    ->placeholder('-')
                                    ->columnSpan(['default' => 6, 'sm' => 3, 'md' => 3]),

                                TextEntry::make('no_do')
                                    ->label('No. DO')
                                    ->icon('heroicon-m-truck')
                                    ->copyable()
                                    ->placeholder('-')
                                    ->columnSpan(['default' => 6, 'sm' => 3, 'md' => 3]),

                                TextEntry::make('qty_penagihan')
                                    ->label('Qty Ditagihkan')
                                    ->weight(FontWeight::Bold)
                                    ->color('success')
                                    ->formatStateUsing(fn ($record) => ($record->qty_penagihan !== null ? (floor((float) $record->qty_penagihan) == (float) $record->qty_penagihan ? number_format((float) $record->qty_penagihan, 0, ',', '.') : number_format((float) $record->qty_penagihan, 2, ',', '.')) : '-').(filled($record->uoi) ? ' '.$record->uoi : ''))
                                    ->columnSpan(['default' => 6, 'sm' => 3, 'md' => 3]),

                                TextEntry::make('qty_po')
                                    ->label('Qty di PO')
                                    ->formatStateUsing(fn ($record) => ($record->qty_po !== null ? (floor((float) $record->qty_po) == (float) $record->qty_po ? number_format((float) $record->qty_po, 0, ',', '.') : number_format((float) $record->qty_po, 2, ',', '.')) : '-').(filled($record->uoi) ? ' '.$record->uoi : ''))
                                    ->columnSpan(['default' => 6, 'sm' => 3, 'md' => 3]),
                            ])
                            ->columns(12),

                        TextEntry::make('nama_barang')
                            ->label('Ringkasan Nama Barang')
                            ->columnSpanFull()
                            ->placeholder('-'),

                        TextEntry::make('subtotal_exclude_ppn')
                            ->label('Sub Total (Exclude Pajak)')
                            ->formatStateUsing(fn ($state, InvoicingReceipt $record): ?string => InvoicingReceipt::formatMoneyDisplay($state, $record->resolved_currency))
                            ->copyable()
                            ->placeholder('-'),

                        TextEntry::make('subtotal_include_ppn')
                            ->label('Total Tagihan (Include Pajak)')
                            ->formatStateUsing(fn ($state, InvoicingReceipt $record): ?string => InvoicingReceipt::formatMoneyDisplay($state, $record->resolved_currency))
                            ->weight(FontWeight::Bold)
                            ->color('success')
                            ->copyable()
                            ->placeholder('-'),
                    ])->columns(2),

                Section::make('Timeline & Verifikasi Dokumen')
                    ->icon('heroicon-o-check-circle')
                    ->schema([
                        TextEntry::make('tanggal_terima_koreksi_invoice')
                            ->label('Tanggal Terima/Koreksi')
                            ->date('d F Y')
                            ->placeholder('-'),

                        TextEntry::make('tanggal_kirim_kasir')
                            ->label('Tanggal Kirim Kasir')
                            ->date('d F Y')
                            ->placeholder(fn ($record): string => match (true) {
                                $record->jenis === 'RDTV' => 'Tidak Perlu (RDTV)',
                                $record->status === 'Selesai' => 'Tanggal Kosong',
                                default => 'Belum Dikirim',
                            }),

                        TextEntry::make('lama_pekerjaan')
                            ->label('Lama Pekerjaan')
                            ->state(fn (InvoicingReceipt $record): ?int => $record->getEffectiveLamaPekerjaan())
                            ->badge()
                            ->suffix(' Hari')
                            ->color(fn ($state) => $state > 3 ? 'danger' : 'info')
                            ->placeholder('-'),

                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'Menunggu Verifikasi' => 'warning',
                                'Terverifikasi' => 'info',
                                'Terkirim Kasir', 'Selesai' => 'success',
                                default => 'gray',
                            }),

                        TextEntry::make('grsRdtvItem.file_path')
                            ->label('Dokumen GRS (Goods Receipt Slip)')
                            ->formatStateUsing(fn ($state) => $state ? 'Buka Dokumen GRS' : 'Belum Ada Berkas')
                            ->badge()
                            ->color(fn ($state) => $state ? 'info' : 'gray')
                            ->icon(fn ($state) => $state ? 'heroicon-m-arrow-top-right-on-square' : null)
                            ->url(fn ($record) => $record->grsRdtvItem?->document_url)
                            ->openUrlInNewTab()
                            ->placeholder('-'),

                        TextEntry::make('dokumen_verifikasi_grs')
                            ->label('Dokumen Verifikasi GRS')
                            ->formatStateUsing(function ($state, $record) {
                                if (! $state || ($record->grsRdtvItem && $record->grsRdtvItem->file_path === $state)) {
                                    return 'Belum Ada Berkas';
                                }

                                return 'Buka Dokumen Verifikasi';
                            })
                            ->badge()
                            ->color(function ($state, $record) {
                                if (! $state || ($record->grsRdtvItem && $record->grsRdtvItem->file_path === $state)) {
                                    return 'gray';
                                }

                                return 'success';
                            })
                            ->icon(function ($state, $record) {
                                if (! $state || ($record->grsRdtvItem && $record->grsRdtvItem->file_path === $state)) {
                                    return null;
                                }

                                return 'heroicon-m-check-badge';
                            })
                            ->url(function ($record) {
                                if (! $record->dokumen_verifikasi_grs || ($record->grsRdtvItem && $record->grsRdtvItem->file_path === $record->dokumen_verifikasi_grs)) {
                                    return null;
                                }

                                return Storage::disk('public')->url($record->dokumen_verifikasi_grs);
                            })
                            ->openUrlInNewTab()
                            ->placeholder('-'),

                        TextEntry::make('dokumen_invoice')
                            ->label('Berkas Invoice Vendor')
                            ->formatStateUsing(fn ($state) => $state ? 'Buka Berkas Invoice' : 'Belum Ada Berkas')
                            ->badge()
                            ->color(fn ($state) => $state ? 'primary' : 'gray')
                            ->icon(fn ($state) => $state ? 'heroicon-m-arrow-top-right-on-square' : null)
                            ->url(fn ($record) => $record->dokumen_invoice ? Storage::disk('public')->url($record->dokumen_invoice) : null)
                            ->openUrlInNewTab()
                            ->placeholder('-'),

                        TextEntry::make('keterangan')
                            ->label('Keterangan')
                            ->columnSpanFull()
                            ->placeholder('-'),
                    ])->columns(2),

                Section::make('Kelengkapan Dokumen Penagihan Vendor (16 Dokumen Persyaratan)')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->description('Daftar berkas penagihan invoice yang diunggah oleh vendor melalui portal tracking self-service.')
                    ->schema([
                        ViewEntry::make('dokumen_kelengkapan')
                            ->label('Checklist Dokumen')
                            ->view('filament.infolists.components.dokumen-kelengkapan')
                            ->columnSpanFull(),
                    ]),

                Section::make('Riwayat Pengiriman Email Vendor (Zimbra)')
                    ->icon('heroicon-o-envelope')
                    ->description('Log pengiriman email pemberitahuan GRS/RDTV beserta 2 lampiran PDF ke vendor melalui Zimbra Receiving Jasa.')
                    ->schema([
                        ViewEntry::make('email_logs_history')
                            ->hiddenLabel()
                            ->view('filament.infolists.components.email-logs')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
