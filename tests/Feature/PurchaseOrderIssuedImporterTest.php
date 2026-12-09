<?php

use App\Filament\Imports\PurchaseOrderIssuedImporter;
use App\Models\PurchaseOrderIssued;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

function poImporterColumnMap(): array
{
    return [
        'purchase_order_and_item' => 'PURCHASE ORDER AND ITEM',
        'material_type' => 'MATERIAL TYPE',
        'mrp_type' => 'MRP TYPE',
        'purchase_order_no' => 'PURCHASE ORDER NO',
        'item_no' => 'ITEM NO',
        'material_code' => 'MATERIAL CODE',
        'aac' => 'AAC',
        'abc_indicator' => 'ABC INDICATOR',
        'description' => 'DESCRIPTION',
        'qty_po' => 'QTY PO',
        'uoi' => 'UOI',
        'vendor_id' => 'VENDOR ID',
        'vendor_name' => 'VENDOR NAME',
        'date_create' => 'DATE CREATE',
        'delivery_date_po' => 'DELIVERY DATE PO',
        'po_status' => 'PO STATUS',
        'incoterm' => 'INCOTERM',
        'currency' => 'CURRENCY',
        'net_price' => 'NET PRICE',
        'total_amount_in_lc' => 'TOTAL AMOUNT IN LC',
        'requisitioner' => 'REQUISITIONER',
    ];
}

function makePoImporter(): PurchaseOrderIssuedImporter
{
    $import = new Import([
        'file_name' => 'po-export.csv',
        'file_path' => 'livewire-tmp/po-export.csv',
        'importer' => PurchaseOrderIssuedImporter::class,
        'total_rows' => 1,
    ]);

    return new PurchaseOrderIssuedImporter($import, poImporterColumnMap(), []);
}

beforeEach(function (): void {
    Schema::dropIfExists('purchase_order_issueds');

    Schema::create('purchase_order_issueds', function (Blueprint $table): void {
        $table->id();
        $table->string('purchase_order_and_item', 20)->nullable()->index();
        $table->string('material_type', 5)->nullable();
        $table->string('mrp_type', 10);
        $table->string('purchase_order_no', 12)->index();
        $table->mediumInteger('item_no');
        $table->string('material_code', 20)->nullable();
        $table->string('aac', 1)->nullable();
        $table->string('abc_indicator', 1)->nullable();
        $table->text('description');
        $table->decimal('qty_po', 15, 4)->default(0);
        $table->string('uoi', 5);
        $table->string('vendor_id', 20)->nullable();
        $table->string('vendor_name', 100);
        $table->date('date_create');
        $table->date('delivery_date_po')->nullable();
        $table->string('po_status', 2)->nullable();
        $table->string('incoterm', 100)->nullable();
        $table->string('currency', 5)->default('IDR');
        $table->decimal('net_price', 20, 4)->default(0);
        $table->decimal('total_amount_in_lc', 20, 4)->default(0);
        $table->string('requisitioner', 100);
        $table->timestamps();
    });
});

test('imports INVESTASI PO rows with Indonesian dot-thousands prices and dd.mm.yyyy dates accurately without failing', function (): void {
    $importer = makePoImporter();

    $rows = [
        [
            'PURCHASE ORDER AND ITEM' => '5300067745-40',
            'MRP TYPE' => 'INVESTASI',
            'MATERIAL TYPE' => 'INVESTASI',
            'PURCHASE ORDER NO' => '5300067745',
            'ITEM NO' => '40',
            'MATERIAL CODE' => '',
            'AAC' => 'A',
            'ABC INDICATOR' => '',
            'DESCRIPTION' => 'CREALITY K2 PLUS CFS',
            'QTY PO' => '1',
            'UOI' => 'EA',
            'VENDOR ID' => '1000001064',
            'VENDOR NAME' => 'ERWEMAS PRATAMAPusat',
            'DATE CREATE' => '28.09.2026',
            'DELIVERY DATE PO' => '18.11.2026',
            'PO STATUS' => '',
            'INCOTERM' => 'DDP Delivered Duty Paid Gudang PKT Bontang',
            'CURRENCY' => 'IDR',
            'NET PRICE' => '39.000.000',
            'TOTAL AMOUNT IN LC' => '39.000.000',
            'REQUISITIONER' => 'LAB',
        ],
        [
            'PURCHASE ORDER AND ITEM' => '5300067664-30',
            'MRP TYPE' => 'INVESTASI',
            'MATERIAL TYPE' => 'INVESTASI',
            'PURCHASE ORDER NO' => '5300067664',
            'ITEM NO' => '30',
            'MATERIAL CODE' => '',
            'AAC' => 'A',
            'ABC INDICATOR' => '',
            'DESCRIPTION' => 'STRRING HOTPLATES SERIES WITH TEFLON BAR',
            'QTY PO' => '6',
            'UOI' => 'EA',
            'VENDOR ID' => '1000024036',
            'VENDOR NAME' => 'MEGA MURNI KIMIAPusat',
            'DATE CREATE' => '28.09.2026',
            'DELIVERY DATE PO' => '12.11.2026',
            'PO STATUS' => 'A',
            'INCOTERM' => 'DDP Delivered Duty Paid Gudang PKT Bontang',
            'CURRENCY' => 'IDR',
            'NET PRICE' => '15.000.000',
            'TOTAL AMOUNT IN LC' => '90.000.000',
            'REQUISITIONER' => 'LAB',
        ],
        [
            'PURCHASE ORDER AND ITEM' => '5300067664-40',
            'MRP TYPE' => 'INVESTASI',
            'MATERIAL TYPE' => 'INVESTASI',
            'PURCHASE ORDER NO' => '5300067664',
            'ITEM NO' => '40',
            'MATERIAL CODE' => '',
            'AAC' => 'A',
            'ABC INDICATOR' => '',
            'DESCRIPTION' => 'PRECISION BALANCE',
            'QTY PO' => '2',
            'UOI' => 'EA',
            'VENDOR ID' => '1000024036',
            'VENDOR NAME' => 'MEGA MURNI KIMIAPusat',
            'DATE CREATE' => '28.09.2026',
            'DELIVERY DATE PO' => '12.11.2026',
            'PO STATUS' => 'A',
            'INCOTERM' => 'DDP Delivered Duty Paid Gudang PKT Bontang',
            'CURRENCY' => 'IDR',
            'NET PRICE' => '50.500.000',
            'TOTAL AMOUNT IN LC' => '101.000.000',
            'REQUISITIONER' => 'LAB',
        ],
        [
            'PURCHASE ORDER AND ITEM' => '5300067699-30',
            'MRP TYPE' => 'INVESTASI',
            'MATERIAL TYPE' => 'INVESTASI',
            'PURCHASE ORDER NO' => '5300067699',
            'ITEM NO' => '30',
            'MATERIAL CODE' => '',
            'AAC' => 'A',
            'ABC INDICATOR' => '',
            'DESCRIPTION' => 'LAB ANALYZER',
            'QTY PO' => '1',
            'UOI' => 'EA',
            'VENDOR ID' => '1000009999',
            'VENDOR NAME' => 'CHEMITRA JAYAPusat',
            'DATE CREATE' => '28/09/2026',
            'DELIVERY DATE PO' => '16/11/2026',
            'PO STATUS' => '',
            'INCOTERM' => 'DDP',
            'CURRENCY' => 'IDR',
            'NET PRICE' => '107.500.000',
            'TOTAL AMOUNT IN LC' => '107.500.000',
            'REQUISITIONER' => 'LAB',
        ],
        [
            'PURCHASE ORDER AND ITEM' => '5300067663-20',
            'MRP TYPE' => 'INVESTASI',
            'MATERIAL TYPE' => 'INVESTASI',
            'PURCHASE ORDER NO' => '5300067663',
            'ITEM NO' => '20',
            'MATERIAL CODE' => '',
            'AAC' => 'A',
            'ABC INDICATOR' => '',
            'DESCRIPTION' => 'SAMPLE BOTTLE',
            'QTY PO' => '17',
            'UOI' => 'EA',
            'VENDOR ID' => '1000009999',
            'VENDOR NAME' => 'CHEMITRA JAYAPusat',
            'DATE CREATE' => '2026-09-28',
            'DELIVERY DATE PO' => '2026-11-12',
            'PO STATUS' => '',
            'INCOTERM' => 'DDP',
            'CURRENCY' => 'IDR',
            'NET PRICE' => '1,150,000',
            'TOTAL AMOUNT IN LC' => '19,550,000',
            'REQUISITIONER' => 'LAB',
        ],
    ];

    foreach ($rows as $row) {
        $importer($row);
    }

    expect(PurchaseOrderIssued::count())->toBe(5);

    $po7745 = PurchaseOrderIssued::where('purchase_order_and_item', '5300067745-40')->firstOrFail();
    expect($po7745->material_type)->toBeNull()
        ->and($po7745->mrp_type)->toBe('INVESTASI')
        ->and($po7745->vendor_name)->toBe('ERWEMAS PRATAMA')
        ->and($po7745->date_create->format('Y-m-d'))->toBe('2026-09-28')
        ->and($po7745->delivery_date_po->format('Y-m-d'))->toBe('2026-11-18')
        ->and($po7745->net_price)->toBe(39000000.0)
        ->and($po7745->total_amount_in_lc)->toBe(39000000.0);

    $po7664Item30 = PurchaseOrderIssued::where('purchase_order_and_item', '5300067664-30')->firstOrFail();
    expect($po7664Item30->material_type)->toBeNull()
        ->and($po7664Item30->vendor_name)->toBe('MEGA MURNI KIMIA')
        ->and($po7664Item30->qty_po)->toBe(6.0)
        ->and($po7664Item30->net_price)->toBe(15000000.0)
        ->and($po7664Item30->total_amount_in_lc)->toBe(90000000.0);

    $po7664Item40 = PurchaseOrderIssued::where('purchase_order_and_item', '5300067664-40')->firstOrFail();
    expect($po7664Item40->material_type)->toBeNull()
        ->and($po7664Item40->qty_po)->toBe(2.0)
        ->and($po7664Item40->net_price)->toBe(50500000.0)
        ->and($po7664Item40->total_amount_in_lc)->toBe(101000000.0);

    $po7699 = PurchaseOrderIssued::where('purchase_order_and_item', '5300067699-30')->firstOrFail();
    expect($po7699->date_create->format('Y-m-d'))->toBe('2026-09-28')
        ->and($po7699->delivery_date_po->format('Y-m-d'))->toBe('2026-11-16')
        ->and($po7699->net_price)->toBe(107500000.0)
        ->and($po7699->total_amount_in_lc)->toBe(107500000.0);

    $po7663 = PurchaseOrderIssued::where('purchase_order_and_item', '5300067663-20')->firstOrFail();
    expect($po7663->date_create->format('Y-m-d'))->toBe('2026-09-28')
        ->and($po7663->delivery_date_po->format('Y-m-d'))->toBe('2026-11-12')
        ->and($po7663->net_price)->toBe(1150000.0)
        ->and($po7663->total_amount_in_lc)->toBe(19550000.0);

    // Re-import baris identik tidak boleh menggandakan data
    $importer($rows[0]);
    expect(PurchaseOrderIssued::where('purchase_order_and_item', '5300067745-40')->count())->toBe(1);
});

test('preserves existing valid SAP material_type when CSV sends INVESTASI and accepts valid SAP codes', function (): void {
    PurchaseOrderIssued::create([
        'purchase_order_and_item' => '5300067745-20',
        'material_type' => 'ZSP',
        'mrp_type' => 'INVESTASI',
        'purchase_order_no' => '5300067745',
        'item_no' => 20,
        'description' => 'RADIATION SUVEY METER',
        'qty_po' => 1,
        'uoi' => 'EA',
        'vendor_id' => '1000001064',
        'vendor_name' => 'ERWEMAS PRATAMA',
        'date_create' => '2026-09-28',
        'delivery_date_po' => '2026-11-18',
        'currency' => 'IDR',
        'net_price' => 136000000,
        'total_amount_in_lc' => 136000000,
        'requisitioner' => 'LAB',
    ]);

    $importer = makePoImporter();

    // 1. Re-import dengan MATERIAL TYPE = INVESTASI tetap mempertahankan ZSP eksisting di DB
    $importer([
        'PURCHASE ORDER AND ITEM' => '5300067745-20',
        'MRP TYPE' => 'INVESTASI',
        'MATERIAL TYPE' => 'INVESTASI',
        'PURCHASE ORDER NO' => '5300067745',
        'ITEM NO' => '20',
        'MATERIAL CODE' => '',
        'AAC' => 'A',
        'ABC INDICATOR' => '',
        'DESCRIPTION' => 'RADIATION SURVEY METER REV',
        'QTY PO' => '1',
        'UOI' => 'EA',
        'VENDOR ID' => '1000001064',
        'VENDOR NAME' => 'ERWEMAS PRATAMAPusat',
        'DATE CREATE' => '28.09.2026',
        'DELIVERY DATE PO' => '18.11.2026',
        'PO STATUS' => '',
        'INCOTERM' => 'DDP',
        'CURRENCY' => '',
        'NET PRICE' => '136.000.000',
        'TOTAL AMOUNT IN LC' => '136.000.000',
        'REQUISITIONER' => 'LAB',
    ]);

    $updated = PurchaseOrderIssued::where('purchase_order_and_item', '5300067745-20')->firstOrFail();
    expect($updated->material_type)->toBe('ZSP')
        ->and($updated->description)->toBe('RADIATION SURVEY METER REV')
        ->and($updated->currency)->toBe('IDR');

    // 2. Baris baru dengan kode SAP valid (zpm huruf kecil) -> dinormalkan jadi ZPM & qty desimal koma diterima
    $importer([
        'PURCHASE ORDER AND ITEM' => '5000009991-10',
        'MRP TYPE' => 'ND',
        'MATERIAL TYPE' => ' zpm ',
        'PURCHASE ORDER NO' => '5000009991',
        'ITEM NO' => '10',
        'MATERIAL CODE' => '5000232',
        'AAC' => '',
        'ABC INDICATOR' => '',
        'DESCRIPTION' => 'KARUNG UREA 50KG',
        'QTY PO' => '1.250,50',
        'UOI' => 'EA',
        'VENDOR ID' => '1000001111',
        'VENDOR NAME' => 'PT KARUNG JAYA',
        'DATE CREATE' => '5.9.2026',
        'DELIVERY DATE PO' => '-',
        'PO STATUS' => '',
        'INCOTERM' => '',
        'CURRENCY' => 'IDR',
        'NET PRICE' => '',
        'TOTAL AMOUNT IN LC' => 'Rp 500.000',
        'REQUISITIONER' => 'PP&P',
    ]);

    $zpm = PurchaseOrderIssued::where('purchase_order_and_item', '5000009991-10')->firstOrFail();
    expect($zpm->material_type)->toBe('ZPM')
        ->and($zpm->qty_po)->toBe(1250.5)
        ->and($zpm->net_price)->toBe(0.0)
        ->and($zpm->total_amount_in_lc)->toBe(500000.0)
        ->and($zpm->date_create->format('Y-m-d'))->toBe('2026-09-05')
        ->and($zpm->delivery_date_po)->toBeNull();
});

test('parses localized numbers, material types, and dates cleanly while still rejecting invalid dates and empty template rows', function (): void {
    // Normalisasi material_type
    expect(PurchaseOrderIssuedImporter::normalizeMaterialType('ZSP'))->toBe('ZSP')
        ->and(PurchaseOrderIssuedImporter::normalizeMaterialType('zrm'))->toBe('ZRM')
        ->and(PurchaseOrderIssuedImporter::normalizeMaterialType('INVESTASI'))->toBeNull()
        ->and(PurchaseOrderIssuedImporter::normalizeMaterialType('NONSTOCK'))->toBeNull()
        ->and(PurchaseOrderIssuedImporter::normalizeMaterialType('PD'))->toBeNull()
        ->and(PurchaseOrderIssuedImporter::normalizeMaterialType('-'))->toBeNull()
        ->and(PurchaseOrderIssuedImporter::normalizeMaterialType('#N/A'))->toBeNull();

    // Parsing angka lokal Indonesia & internasional
    expect(PurchaseOrderIssuedImporter::parseLocalizedNumberState('101.000.000'))->toBe(101000000.0)
        ->and(PurchaseOrderIssuedImporter::parseLocalizedNumberState('107.500.000'))->toBe(107500000.0)
        ->and(PurchaseOrderIssuedImporter::parseLocalizedNumberState('101,000,000'))->toBe(101000000.0)
        ->and(PurchaseOrderIssuedImporter::parseLocalizedNumberState('50,500,000'))->toBe(50500000.0)
        ->and(PurchaseOrderIssuedImporter::parseLocalizedNumberState('1.250,75'))->toBe(1250.75)
        ->and(PurchaseOrderIssuedImporter::parseLocalizedNumberState('1,250.75'))->toBe(1250.75)
        ->and(PurchaseOrderIssuedImporter::parseLocalizedNumberState('0.500'))->toBe(0.5)
        ->and(PurchaseOrderIssuedImporter::parseLocalizedNumberState('0,5'))->toBe(0.5)
        ->and(PurchaseOrderIssuedImporter::parseLocalizedNumberState('1.0000'))->toBe(1.0)
        ->and(PurchaseOrderIssuedImporter::parseLocalizedNumberState('500.000'))->toBe(500000.0)
        ->and(PurchaseOrderIssuedImporter::parseLocalizedNumberState('500,000'))->toBe(500000.0);

    // Parsing tanggal
    expect(PurchaseOrderIssuedImporter::parseDateState('28.09.2026'))->toBe('2026-09-28')
        ->and(PurchaseOrderIssuedImporter::parseDateState('28/09/2026'))->toBe('2026-09-28')
        ->and(PurchaseOrderIssuedImporter::parseDateState('2026-09-28'))->toBe('2026-09-28')
        ->and(PurchaseOrderIssuedImporter::parseDateState('-'))->toBeNull();

    $importer = makePoImporter();

    // Tanggal tidak valid (31 Februari) harus ditolak validasi
    expect(fn () => $importer([
        'PURCHASE ORDER AND ITEM' => '5300099999-10',
        'MRP TYPE' => 'INVESTASI',
        'MATERIAL TYPE' => 'INVESTASI',
        'PURCHASE ORDER NO' => '5300099999',
        'ITEM NO' => '10',
        'MATERIAL CODE' => '',
        'AAC' => '',
        'ABC INDICATOR' => '',
        'DESCRIPTION' => 'TEST INVALID DATE',
        'QTY PO' => '1',
        'UOI' => 'EA',
        'VENDOR ID' => '',
        'VENDOR NAME' => 'PT TEST',
        'DATE CREATE' => '31.02.2026',
        'DELIVERY DATE PO' => '',
        'PO STATUS' => '',
        'INCOTERM' => '',
        'CURRENCY' => 'IDR',
        'NET PRICE' => '1000',
        'TOTAL AMOUNT IN LC' => '1000',
        'REQUISITIONER' => 'LAB',
    ]))->toThrow(ValidationException::class);

    // Baris kosong template ("-") tetap gagal validasi agar tidak menggelembungkan jumlah sukses
    expect(fn () => $importer([
        'PURCHASE ORDER AND ITEM' => '-',
        'MRP TYPE' => '-',
        'MATERIAL TYPE' => '-',
        'PURCHASE ORDER NO' => '',
        'ITEM NO' => '',
        'MATERIAL CODE' => '',
        'AAC' => '',
        'ABC INDICATOR' => '',
        'DESCRIPTION' => '',
        'QTY PO' => '',
        'UOI' => '',
        'VENDOR ID' => '',
        'VENDOR NAME' => '',
        'DATE CREATE' => '',
        'DELIVERY DATE PO' => '',
        'PO STATUS' => '',
        'INCOTERM' => '',
        'CURRENCY' => '',
        'NET PRICE' => '',
        'TOTAL AMOUNT IN LC' => '',
        'REQUISITIONER' => '',
    ]))->toThrow(ValidationException::class);
});
