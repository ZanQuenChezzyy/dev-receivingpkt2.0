<?php

use App\Filament\Resources\InvoicingReceipts\Pages\ListInvoicingReceipts;
use App\Filament\Resources\InvoicingReceipts\Tables\InvoicingReceiptsTable;
use App\Models\DeliveryOrderReceipt;
use App\Models\DeliveryOrderReceiptDetail;
use App\Models\InvoicingReceipt;
use App\Models\PurchaseOrderIssued;
use App\Models\User;
use App\Models\Vendor;
use App\Services\InvoicingCsvImportService;
use App\Services\MonitoringBarangImportService;
use Filament\Tables\Table;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Schema::dropIfExists('invoicing_email_logs');
    Schema::dropIfExists('invoicing_receipt_items');
    Schema::dropIfExists('invoicing_receipts');
    Schema::dropIfExists('cashier_transmittals');
    Schema::dropIfExists('grs_rdtv_items');
    Schema::dropIfExists('grs_rdtvs');
    Schema::dropIfExists('delivery_order_receipt_details');
    Schema::dropIfExists('delivery_order_receipts');
    Schema::dropIfExists('purchase_order_issueds');
    Schema::dropIfExists('vendors');
    Schema::dropIfExists('users');

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password');
        $table->boolean('is_active')->default(true);
        $table->string('npk')->nullable();
        $table->string('avatar_url')->nullable();
        $table->rememberToken();
        $table->timestamps();
    });

    if (! Schema::hasTable('permissions')) {
        $permissionMigration = include database_path('migrations/2026_05_15_101350_create_permission_tables.php');
        $permissionMigration->up();
    }

    Schema::create('vendors', function (Blueprint $table) {
        $table->id();
        $table->string('name')->nullable();
        $table->string('vendor_number')->nullable();
        $table->text('email')->nullable();
        $table->timestamps();
    });

    Schema::create('purchase_order_issueds', function (Blueprint $table) {
        $table->id();
        $table->string('purchase_order_and_item')->nullable();
        $table->string('mrp_type')->nullable();
        $table->string('material_type')->nullable();
        $table->string('purchase_order_no')->nullable();
        $table->integer('item_no')->nullable();
        $table->string('material_code')->nullable();
        $table->string('description')->nullable();
        $table->decimal('qty_po', 12, 3)->default(0);
        $table->string('uoi')->nullable();
        $table->string('vendor_id')->nullable();
        $table->string('vendor_name')->nullable();
        $table->date('date_create')->nullable();
        $table->date('delivery_date_po')->nullable();
        $table->decimal('net_price', 18, 2)->nullable();
        $table->decimal('total_amount_in_lc', 18, 2)->default(0);
        $table->string('requisitioner')->nullable();
        $table->timestamps();
    });

    Schema::create('delivery_order_receipts', function (Blueprint $table) {
        $table->id();
        $table->string('delivery_order_no')->nullable();
        $table->date('received_date')->nullable();
        $table->date('physical_received_date')->nullable();
        $table->boolean('is_physically_received')->default(true);
        $table->string('source_type')->nullable();
        $table->string('document_code')->nullable();
        $table->string('status')->nullable();
        $table->string('receipt_mode')->nullable();
        $table->timestamps();
    });

    Schema::create('delivery_order_receipt_details', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('delivery_order_receipt_id')->nullable();
        $table->unsignedBigInteger('purchase_order_issued_id')->nullable();
        $table->integer('item_no')->nullable();
        $table->decimal('quantity', 12, 3)->default(0);
        $table->string('material_code')->nullable();
        $table->string('description')->nullable();
        $table->string('uoi')->nullable();
        $table->string('mrp_type')->nullable();
        $table->string('material_type')->nullable();
        $table->decimal('total_amount_snapshot', 18, 2)->default(0);
        $table->timestamps();
    });

    Schema::create('grs_rdtvs', function (Blueprint $table) {
        $table->id();
        $table->date('transaction_date')->nullable();
        $table->string('category')->nullable();
        $table->unsignedBigInteger('created_by')->nullable();
        $table->timestamps();
    });

    Schema::create('grs_rdtv_items', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('grs_rdtv_id')->nullable();
        $table->unsignedBigInteger('delivery_order_receipt_id')->nullable();
        $table->string('document_code')->nullable();
        $table->string('file_path')->nullable();
        $table->string('status')->nullable();
        $table->timestamps();
    });

    $createCashierTransmittalsMigration = include database_path('migrations/2026_11_22_194126_create_cashier_transmittals_table.php');
    $createCashierTransmittalsMigration->up();
    $createInvoicingMigration = include database_path('migrations/2026_10_24_121247_create_invoicing_receipts_table.php');
    $createInvoicingMigration->up();
    $addCashierTransmittalIdMigration = include database_path('migrations/2026_11_22_194127_add_cashier_transmittal_id_to_invoicing_receipts_table.php');
    $addCashierTransmittalIdMigration->up();
    $addInvoiceDocMigration = include database_path('migrations/2026_10_24_135117_add_dokumen_invoice_to_invoicing_receipts_table.php');
    $addInvoiceDocMigration->up();
    $addKelengkapanMigration = include database_path('migrations/2026_10_26_194128_add_dokumen_kelengkapan_to_invoicing_receipts_table.php');
    $addKelengkapanMigration->up();
    $addKategoriMigration = include database_path('migrations/2026_11_17_182934_add_kategori_barang_to_invoicing_receipts_table.php');
    $addKategoriMigration->up();
    if (! Schema::hasTable('invoicing_receipt_items')) {
        $createItemsMigration = include database_path('migrations/2026_11_18_093000_create_invoicing_receipt_items_table.php');
        $createItemsMigration->up();
        $dropSubtotalsMigration = include database_path('migrations/2026_11_19_223946_drop_subtotals_from_invoicing_receipt_items_table.php');
        $dropSubtotalsMigration->up();
    }

    if (! Schema::hasTable('invoicing_email_logs')) {
        $createEmailLogsMigration = include database_path('migrations/2026_11_23_012849_create_invoicing_email_logs_table.php');
        $createEmailLogsMigration->up();
    }
});

function seedMonitoringPicUsers(): array
{
    $emails = [
        'alex@receiving.com' => 'Alex',
        'camel@receiving.com' => 'Camel',
        'husdayanti@receiving.com' => 'Husdayanti',
        'eva@receiving.com' => 'Eva',
        'nafisa@receiving.com' => 'Nafisa',
        'rizki@receiving.com' => 'Rizki',
        'wahyu@receiving.com' => 'Wahyu',
    ];

    $users = [];
    foreach ($emails as $email => $name) {
        $users[$email] = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
    }

    return $users;
}

function sampleMonitoringBarangCsv(): string
{
    return <<<'CSV'
 ,Tanggal Terima GRS,Jenis,No. GRS,No. RDTV,No. PO,PIC,Vendor,Deskripsi,Email,Tanggal Info GRS,,Vendor,PO,No. Invoice,No. DO,Faktur Pajak,Nama Barang,"Quantity 
Penagihan","Quantity 
di PO",UOI,"Sub Total
(Exclude PPN)","Sub Total
(Include PPN)","Tanggal 
terima & koreksi Invoice",Tanggal Kirim Kasir,"Lama 
Pekerjaan",Keterangan
10698,2026-10-23,Karung,5007686214,,5000009409,CAMEL,DASAPLAST NUSANTARA ,-,dasaplast.smg@gmail.com,2026-10-25,,DASAPLAST NUSANTARA,5000009409,,,,-,,,,,0,,,0,
10699,2026-10-25,Batubara/Methanol,5007689042,TAHAP 7,5300066465,ELLA,HUMPUSS ,METHANOL:[CH3OH],gendhis.sekar@humpuss.co.id,2026-10-27,,HUMPUSS,5300066465,223/MEOH-13/10-2026,0954/HS-S/,03002600441782470,METHANOL:[CH3OH],600,600,TON,7680000000,8524800000,2026-10-27,2026-10-28,1,
10700,2026-10-25,Chemical/Bahan Baku,5007687166,,5000009256,WAHYU,PERMATA DWITUNGGAL ABADI ,"SULPHURIC ACID,TECH:[H2SO4];98% MIN",csmarketing@permataabadi.co.id robbyprawirapermana@gmail.com,2026-10-26,,PERMATA DWITUNGGAL ABADI,5000009256,INV.PDA.2026-0613,,03002600453962096,"SULPHURIC ACID,TECH:[H2SO4];98% MIN",25500,300000,KG,355470000,394571700,2026-11-10,2026-11-10,0,
10701,2026-10-25,Chemical/Bahan Baku,5007687759,,5000009400,NAFISA,VERONA MULTIKIMIA ABADI ,PEWARNA UREA;RED;3% ORG,indra.verona@yahoo.com verona.sby@gmail.com,2026-10-25,,VERONA MULTIKIMIA ABADI,5000009400,,,,PEWARNA UREA;RED;3% ORG,,,,,0,,,0,
10702,2026-10-25,Karung,5007689766,,5000009406,CAMEL,MURNI MAPAN MAKMUR ,SACK:UREA;PIHC;SS;50KG,simonsoetanto@mmmpas.com,2026-10-27,,MURNI MAPAN MAKMUR,5000009406,,,,SACK:UREA;PIHC;SS;50KG,,,,,0,,,0,
10703,2026-10-25,Chemical/Bahan Baku,5007687163,,5000009374,NAFISA,CLARIANT KUJANG CATALYSTS ,CATALYST:LTS,dinda.elefani@clariant-kujang.com marsa.rudwinanda@clariant-kujang.com,2026-10-25,,CLARIANT KUJANG CATALYSTS,5000009374,9051495321,54947106,03002600458805437,CATALYST:LTS,54,54,M3,21599994600,23975994006,2026-11-12,2026-11-12,0,
10704,2026-10-26,Chemical/Bahan Baku,5007662550,,5300062754,NAFISA,SAMATOR GAS INDUSTRI ,"NITROGEN
NITROGEN",mkt_kutai@sgi-gas.com se_bontang@sgi-gas.com hiel.ade@samator.com abidfikry77@gmail.com,2026-10-26,,SAMATOR GAS INDUSTRI,5300062754,1203871,SGIO1067738,04002600436179422,"NITROGEN
NITROGEN",1,30,BT,100000,111000,2026-10-26,2026-10-26,0,
10705,2026-10-26,Chemical/Bahan Baku,5007678864,,5000009399,NAFISA,PETROSIDA GRESIK ,pewARNA UREA;RED;3% ORG,korporasipetrosida@gmail.com,2026-10-26,,PETROSIDA GRESIK,5000009399,000127/10/PJL-KIM/26,27-3/08/SJ-KIM/2026,03002600439089910,pewARNA UREA;RED;3% ORG,50000,440000,KG,305000000,338550000,2026-10-29,2026-10-29,0,
10706,2026-10-29,Sparepart,5007694619,,5300062383,EVA,INDOBARA BAHANA ,"RING,RETAINING:CS;EBARA 150X100IFWM DP
SETSCREW:EBARA 150X100IFWM-3215XA;M-10
BEARING,SLEEVE:EBARA;400X300CDHT;POS.052
GASKET:EBARA;150X100UCWM;POS.117-01",info@indobara.co.id,2026-11-03,,INDOBARA BAHANA,5300062383,,,,"RING,RETAINING:CS;EBARA 150X100IFWM DP
SETSCREW:EBARA 150X100IFWM-3215XA;M-10
BEARING,SLEEVE:EBARA;400X300CDHT;POS.052
GASKET:EBARA;150X100UCWM;POS.117-01",,,,,0,,,0,
10707,2026-10-29,Sparepart,5007697783,,5300066419,ALEX,NUANSA DHARMA CIPTA ,FURNITURE KANTOR DEP P&P,sspristi1@gmail.com,2026-10-30,,NUANSA DHARMA CIPTA,5300066419,SG/INV/2610/00767,66419,04002600433686172,FURNITURE KANTOR DEP P&P,1,1,UNIT,61035000,67748850,,,0,
10708,2026-10-29,Sparepart,5007697779,,5300066316,ALEX,NUANSA DHARMA CIPTA ,TISSUE ROLL,sspristi1@gmail.com,2026-10-30,,NUANSA DHARMA CIPTA,5300066316,,,,TISSUE ROLL,,,,,0,,,0,
10709,2026-10-29,Sparepart,5007697707,,5300066803,ALEX,BONTANG PRATAMA INTERNASIONAL ,"BAND IT VALUCLIPS STAINLESS STEEL 3/4""",bontangpratamains@gmail.com,2026-11-30,,BONTANG PRATAMA INTERNASIONAL,5300066803,,,,"BAND IT VALUCLIPS STAINLESS STEEL 3/4""",,,,,0,,,,
10710,2026-10-29,Sparepart,5007697383,,5300065755,ELLA,DUTA KARSACIPTA BUANA ,"STEAM TRAP TBH71-105W 1""",sales@dkbuana.co.id,2026-11-02,,DUTA KARSACIPTA BUANA,5300065755,IN001975,DO001644,03002600458662170,"STEAM TRAP TBH71-105W 1""",4,4,EA,200000000,222000000,2026-11-10,2026-11-11,,
CSV;
}

it('imports the 13 sample monitoring barang rows with PIC mapping, status Selesai, date fallback, and incomplete row tracking', function () {
    $users = seedMonitoringPicUsers();

    $service = app(MonitoringBarangImportService::class);
    $summary = $service->importFromString(sampleMonitoringBarangCsv());

    expect($summary['total_rows'])->toBe(13)
        ->and($summary['created'])->toBe(13)
        ->and($summary['updated'])->toBe(0)
        ->and($summary['fallback_kasir_count'])->toBe(1) // Baris 10707
        ->and($summary['unmatched_pics'])->toBeEmpty()
        ->and(InvoicingReceipt::count())->toBe(13);

    // 10698: Tanpa invoice -> Menunggu Verifikasi, PIC CAMEL, kategori_barang Karung
    $row10698 = InvoicingReceipt::where('no_grs', '5007686214')->first();
    expect($row10698)->not->toBeNull()
        ->and($row10698->pic_id)->toBe($users['camel@receiving.com']->id)
        ->and($row10698->status)->toBe('Menunggu Verifikasi')
        ->and($row10698->jenis)->toBe('GRS')
        ->and($row10698->kategori_barang)->toBe('Karung')
        ->and($row10698->vendor_name)->toBe('DASAPLAST NUSANTARA')
        ->and($row10698->tanggal_kirim_kasir)->toBeNull();

    // 10699: Ada invoice + Tanggal Kirim Kasir terisi + No. RDTV = TAHAP 7 + No. GRS terisi -> jenis GRS, status Selesai
    $row10699 = InvoicingReceipt::where('no_grs', '5007689042')->first();
    expect($row10699)->not->toBeNull()
        ->and($row10699->pic_id)->toBe($users['husdayanti@receiving.com']->id)
        ->and($row10699->status)->toBe('Selesai')
        ->and($row10699->jenis)->toBe('GRS')
        ->and($row10699->kategori_barang)->toBe('Batubara/Methanol')
        ->and($row10699->no_rdtv)->toBe('TAHAP 7')
        ->and($row10699->tanggal_kirim_kasir->format('Y-m-d'))->toBe('2026-10-28')
        ->and($row10699->lama_pekerjaan)->toBe(1)
        ->and((float) $row10699->subtotal_include_ppn)->toBe(8524800000.0);

    // 10700: Multi-email spasi dinormalisasi jadi koma & tanpa No. DO -> tercatat di incomplete_invoiced_rows
    $row10700 = InvoicingReceipt::where('no_grs', '5007687166')->first();
    expect($row10700->pic_id)->toBe($users['wahyu@receiving.com']->id)
        ->and($row10700->status)->toBe('Selesai')
        ->and($row10700->email_vendor)->toBe('csmarketing@permataabadi.co.id, robbyprawirapermana@gmail.com');

    // 10703: PIC NAFISA -> nafisa@receiving.com
    $row10703 = InvoicingReceipt::where('no_grs', '5007687163')->first();
    expect($row10703->pic_id)->toBe($users['nafisa@receiving.com']->id)
        ->and($row10703->status)->toBe('Selesai')
        ->and((float) $row10703->subtotal_include_ppn)->toBe(23975994006.0);

    // 10706: PIC EVA & deskripsi multiline
    $row10706 = InvoicingReceipt::where('no_grs', '5007694619')->first();
    expect($row10706->pic_id)->toBe($users['eva@receiving.com']->id)
        ->and($row10706->status)->toBe('Menunggu Verifikasi')
        ->and($row10706->deskripsi)->toContain('SETSCREW:EBARA');

    // 10707: Ada invoice, tanggal koreksi & kasir kosong -> tanggal_terima_koreksi_invoice null, tanggal_kirim_kasir = tanggal_info_grs + 3 hari (2026-11-02)
    $row10707 = InvoicingReceipt::where('no_grs', '5007697783')->first();
    expect($row10707->pic_id)->toBe($users['alex@receiving.com']->id)
        ->and($row10707->status)->toBe('Selesai')
        ->and($row10707->tanggal_terima_koreksi_invoice)->toBeNull()
        ->and($row10707->tanggal_kirim_kasir->format('Y-m-d'))->toBe('2026-11-02')
        ->and($row10707->lama_pekerjaan)->toBe(0);

    // 10710: Ada invoice + koreksi & kasir terisi, lama_pekerjaan kosong di CSV -> dihitung otomatis 1 hari
    $row10710 = InvoicingReceipt::where('no_grs', '5007697383')->first();
    expect($row10710->status)->toBe('Selesai')
        ->and($row10710->tanggal_kirim_kasir->format('Y-m-d'))->toBe('2026-11-11')
        ->and($row10710->lama_pekerjaan)->toBe(1);

    // Cek incomplete_invoiced_rows memuat baris 10700 (tanpa No. DO) dan 10707 (tanpa Tgl Terima & Koreksi Invoice)
    $incompleteByPo = collect($summary['incomplete_invoiced_rows'])->keyBy('no_po');
    expect($incompleteByPo->has('5000009256'))->toBeTrue()
        ->and($incompleteByPo->get('5000009256')['missing_fields'])->toContain('No. DO')
        ->and($incompleteByPo->has('5300066419'))->toBeTrue()
        ->and($incompleteByPo->get('5300066419')['missing_fields'])->toContain('Tanggal Terima & Koreksi Invoice');
});

it('maps all 11 PIC aliases correctly and reports unmatched PICs', function () {
    $users = seedMonitoringPicUsers();

    $csv = <<<'CSV'
 ,Tanggal Terima GRS,Jenis,No. GRS,No. RDTV,No. PO,PIC,Vendor,Deskripsi,Email,Tanggal Info GRS,,Vendor,PO,No. Invoice,No. DO,Faktur Pajak,Nama Barang,Quantity Penagihan,Quantity di PO,UOI,Sub Total (Exclude PPN),Sub Total (Include PPN),Tanggal terima & koreksi Invoice,Tanggal Kirim Kasir,Lama Pekerjaan,Keterangan
1,2026-10-25,Sparepart,5001000001,,5300000001,ALEX,VENDOR A,ITEM,a@test.com,2026-10-26,,VENDOR A,5300000001,,,,,,,,,,,,
2,2026-10-25,Sparepart,5001000002,,5300000002,HENGKY,VENDOR A,ITEM,a@test.com,2026-10-26,,VENDOR A,5300000002,,,,,,,,,,,,
3,2026-10-25,Sparepart,5001000003,,5300000003,MICHAEL,VENDOR A,ITEM,a@test.com,2026-10-26,,VENDOR A,5300000003,,,,,,,,,,,,
4,2026-10-25,Sparepart,5001000004,,5300000004,CAMEL,VENDOR A,ITEM,a@test.com,2026-10-26,,VENDOR A,5300000004,,,,,,,,,,,,
5,2026-10-25,Sparepart,5001000005,,5300000005,ELLA,VENDOR A,ITEM,a@test.com,2026-10-26,,VENDOR A,5300000005,,,,,,,,,,,,
6,2026-10-25,Sparepart,5001000006,,5300000006,PUGUH,VENDOR A,ITEM,a@test.com,2026-10-26,,VENDOR A,5300000006,,,,,,,,,,,,
7,2026-10-25,Sparepart,5001000007,,5300000007,EVA,VENDOR A,ITEM,a@test.com,2026-10-26,,VENDOR A,5300000007,,,,,,,,,,,,
8,2026-10-25,Sparepart,5001000008,,5300000008,ICAN,VENDOR A,ITEM,a@test.com,2026-10-26,,VENDOR A,5300000008,,,,,,,,,,,,
9,2026-10-25,Sparepart,5001000009,,5300000009,NAFISA,VENDOR A,ITEM,a@test.com,2026-10-26,,VENDOR A,5300000009,,,,,,,,,,,,
10,2026-10-25,Sparepart,5001000010,,5300000010,RIZKI,VENDOR A,ITEM,a@test.com,2026-10-26,,VENDOR A,5300000010,,,,,,,,,,,,
11,2026-10-25,Sparepart,5001000011,,5300000011,WAHYU,VENDOR A,ITEM,a@test.com,2026-10-26,,VENDOR A,5300000011,,,,,,,,,,,,
12,2026-10-25,Sparepart,5001000012,,5300000012,UNKNOWN_PIC,VENDOR A,ITEM,a@test.com,2026-10-26,,VENDOR A,5300000012,,,,,,,,,,,,
CSV;

    $summary = app(MonitoringBarangImportService::class)->importFromString($csv);

    expect($summary['created'])->toBe(12)
        ->and($summary['unmatched_pics'])->toHaveCount(1)
        ->and($summary['unmatched_pics'][0])->toContain('UNKNOWN_PIC');

    expect(InvoicingReceipt::where('no_grs', '5001000001')->value('pic_id'))->toBe($users['alex@receiving.com']->id)
        ->and(InvoicingReceipt::where('no_grs', '5001000002')->value('pic_id'))->toBe($users['alex@receiving.com']->id)
        ->and(InvoicingReceipt::where('no_grs', '5001000003')->value('pic_id'))->toBe($users['alex@receiving.com']->id)
        ->and(InvoicingReceipt::where('no_grs', '5001000004')->value('pic_id'))->toBe($users['camel@receiving.com']->id)
        ->and(InvoicingReceipt::where('no_grs', '5001000005')->value('pic_id'))->toBe($users['husdayanti@receiving.com']->id)
        ->and(InvoicingReceipt::where('no_grs', '5001000006')->value('pic_id'))->toBe($users['husdayanti@receiving.com']->id)
        ->and(InvoicingReceipt::where('no_grs', '5001000007')->value('pic_id'))->toBe($users['eva@receiving.com']->id)
        ->and(InvoicingReceipt::where('no_grs', '5001000008')->value('pic_id'))->toBe($users['nafisa@receiving.com']->id)
        ->and(InvoicingReceipt::where('no_grs', '5001000009')->value('pic_id'))->toBe($users['nafisa@receiving.com']->id)
        ->and(InvoicingReceipt::where('no_grs', '5001000010')->value('pic_id'))->toBe($users['rizki@receiving.com']->id)
        ->and(InvoicingReceipt::where('no_grs', '5001000011')->value('pic_id'))->toBe($users['wahyu@receiving.com']->id)
        ->and(InvoicingReceipt::where('no_grs', '5001000012')->value('pic_id'))->toBeNull();
});

it('handles all cashier date fallback tiers including leaving null when all dates are missing, and preserves explicit subtotal include PPN without adding 11% again', function () {
    seedMonitoringPicUsers();

    $csv = <<<'CSV'
 ,Tanggal Terima GRS,Jenis,No. GRS,No. RDTV,No. PO,PIC,Vendor,Deskripsi,Email,Tanggal Info GRS,,Vendor,PO,No. Invoice,No. DO,Faktur Pajak,Nama Barang,Quantity Penagihan,Quantity di PO,UOI,Sub Total (Exclude PPN),Sub Total (Include PPN),Tanggal terima & koreksi Invoice,Tanggal Kirim Kasir,Lama Pekerjaan,Keterangan
1,2026-10-01,Sparepart,5002000001,,5300000021,ALEX,VENDOR A,BARANG 1,a@test.com,2026-10-05,,VENDOR A,5300000021,INV-KOREKSI,DO-1,010,BARANG 1,1,1,EA,1000000,1120000,2026-10-09,,,
2,2026-10-01,Sparepart,5002000002,,5300000022,ALEX,VENDOR A,BARANG 2,a@test.com,2026-10-05,,VENDOR A,5300000022,INV-INFO3,DO-2,010,BARANG 2,1,1,EA,1000000,,,,,
3,2026-10-01,Sparepart,5002000003,,5300000023,ALEX,VENDOR A,BARANG 3,a@test.com,,,VENDOR A,5300000023,INV-ALL-EMPTY,DO-3,010,BARANG 3,1,1,EA,2000000,2220000,,,,
CSV;

    $summary = app(MonitoringBarangImportService::class)->importFromString($csv);

    // Baris 1: Ada koreksi -> tanggal_kirim_kasir ikut koreksi (2026-10-09); include PPN tetap 1120000 (tidak ditimpa/ditambah 11%)
    $r1 = InvoicingReceipt::where('no_grs', '5002000001')->first();
    expect($r1->status)->toBe('Selesai')
        ->and($r1->tanggal_kirim_kasir->format('Y-m-d'))->toBe('2026-10-09')
        ->and((float) $r1->subtotal_include_ppn)->toBe(1120000.0);

    // Baris 2: Koreksi & kasir kosong -> tanggal_kirim_kasir = info_grs + 3 hari (2026-10-08); include PPN kosong -> auto +11% (1110000)
    $r2 = InvoicingReceipt::where('no_grs', '5002000002')->first();
    expect($r2->status)->toBe('Selesai')
        ->and($r2->tanggal_terima_koreksi_invoice)->toBeNull()
        ->and($r2->tanggal_kirim_kasir->format('Y-m-d'))->toBe('2026-10-08')
        ->and((float) $r2->subtotal_include_ppn)->toBe(1110000.0);

    // Baris 3: Ketiga tanggal (kasir, koreksi, info GRS) kosong semua -> tetap null (tidak ambil tanggal terima GRS) & masuk warning
    $r3 = InvoicingReceipt::where('no_grs', '5002000003')->first();
    expect($r3->status)->toBe('Selesai')
        ->and($r3->tanggal_kirim_kasir)->toBeNull()
        ->and((float) $r3->subtotal_include_ppn)->toBe(2220000.0);

    $incompleteR3 = collect($summary['incomplete_invoiced_rows'])->firstWhere('no_invoice', 'INV-ALL-EMPTY');
    expect($incompleteR3)->not->toBeNull()
        ->and($incompleteR3['missing_fields'])->toContain('Tanggal Kirim Kasir', 'Tanggal Terima & Koreksi Invoice', 'Tanggal Info GRS');
});

it('keeps multi-stage GRS (unique No. GRS) and RDTV vs GRS on the same PO separate, auto-links DO/PO/Vendor, and is idempotent on re-import', function () {
    $users = seedMonitoringPicUsers();

    $vendor = Vendor::create([
        'vendor_number' => '10000999',
        'name' => 'PT SINAR JAYA',
        'email' => ['finance@sinarjaya.co.id'],
    ]);

    $po = PurchaseOrderIssued::create([
        'purchase_order_and_item' => '5300099999-10',
        'mrp_type' => 'PD',
        'material_type' => 'ZSP',
        'purchase_order_no' => '5300099999',
        'item_no' => 10,
        'material_code' => '60009999',
        'description' => 'POMPA INDUSTRI',
        'qty_po' => 10,
        'uoi' => 'UNIT',
        'vendor_id' => '10000999',
        'vendor_name' => 'PT SINAR JAYA',
        'total_amount_in_lc' => 50000000,
    ]);

    $do1 = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'SJ-001',
        'received_date' => '2026-10-10',
        'physical_received_date' => '2026-10-10',
        'is_physically_received' => true,
        'source_type' => 'Sparepart',
        'document_code' => '5300099999-01-SJ001',
        'status' => 'GRS',
    ]);
    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $do1->id,
        'purchase_order_issued_id' => $po->id,
        'item_no' => 10,
        'quantity' => 5,
        'material_code' => '60009999',
        'description' => 'POMPA INDUSTRI',
        'uoi' => 'UNIT',
        'material_type' => 'ZSP',
    ]);

    $csvInitial = <<<'CSV'
 ,Tanggal Terima GRS,Jenis,No. GRS,No. RDTV,No. PO,PIC,Vendor,Deskripsi,Email,Tanggal Info GRS,,Vendor,PO,No. Invoice,No. DO,Faktur Pajak,Nama Barang,Quantity Penagihan,Quantity di PO,UOI,Sub Total (Exclude PPN),Sub Total (Include PPN),Tanggal terima & koreksi Invoice,Tanggal Kirim Kasir,Lama Pekerjaan,Keterangan
1,2026-10-12,Sparepart,,RDTV-001,5300099999,ALEX,PT SINAR JAYA,POMPA INDUSTRI (TOLAK),,2026-10-13,,PT SINAR JAYA,5300099999,,SJ-REJECT,,POMPA INDUSTRI (TOLAK),2,10,UNIT,,,,,,,,,
2,2026-10-15,Sparepart,5009000001,,5300099999,ALEX,PT SINAR JAYA,POMPA INDUSTRI TAHAP 1,,2026-10-16,,PT SINAR JAYA,5300099999,,SJ-001,,POMPA INDUSTRI TAHAP 1,5,10,UNIT,,,,,,,,,
3,2026-10-20,Sparepart,5009000002,,5300099999,RIZKI,PT SINAR JAYA,POMPA INDUSTRI TAHAP 2,,2026-10-21,,PT SINAR JAYA,5300099999,INV-TAHAP-2,SJ-002,03002600000000001,POMPA INDUSTRI TAHAP 2,5,10,UNIT,25000000,27750000,,,,
CSV;

    $service = app(MonitoringBarangImportService::class);
    $firstSummary = $service->importFromString($csvInitial);

    expect($firstSummary['created'])->toBe(3)
        ->and($firstSummary['linked_do'])->toBe(1)
        ->and(InvoicingReceipt::count())->toBe(3);

    $rdtvRow = InvoicingReceipt::where('jenis', 'RDTV')->where('no_rdtv', 'RDTV-001')->first();
    $grsRow1 = InvoicingReceipt::where('no_grs', '5009000001')->first();
    $grsRow2 = InvoicingReceipt::where('no_grs', '5009000002')->first();

    expect($rdtvRow)->not->toBeNull()
        ->and($rdtvRow->status)->toBe('Selesai')
        ->and($rdtvRow->tanggal_kirim_kasir)->toBeNull()
        ->and($rdtvRow->vendor_id)->toBe($vendor->id)
        ->and($grsRow1)->not->toBeNull()
        ->and($grsRow1->jenis)->toBe('GRS')
        ->and($grsRow1->delivery_order_receipt_id)->toBe($do1->id)
        ->and($grsRow1->purchase_order_issued_id)->toBe($po->id)
        ->and($grsRow1->material_type)->toBe('ZSP')
        ->and($grsRow1->email_vendor)->toBe('finance@sinarjaya.co.id')
        ->and($grsRow2)->not->toBeNull()
        ->and($grsRow2->status)->toBe('Selesai')
        ->and($grsRow2->pic_id)->toBe($users['rizki@receiving.com']->id)
        ->and($grsRow2->tanggal_kirim_kasir->format('Y-m-d'))->toBe('2026-10-24');

    // Re-import persis sama -> 0 created, 0 updated, 3 unchanged
    $secondSummary = $service->importFromString($csvInitial);
    expect($secondSummary['created'])->toBe(0)
        ->and($secondSummary['updated'])->toBe(0)
        ->and($secondSummary['unchanged'])->toBe(3)
        ->and(InvoicingReceipt::count())->toBe(3);

    // Update baris Tahap 1 (5009000001) dengan No. Invoice -> hanya Tahap 1 ter-update ke Selesai, RDTV & Tahap 2 tetap utuh
    $csvUpdated = str_replace(
        '2,2026-10-15,Sparepart,5009000001,,5300099999,ALEX,PT SINAR JAYA,POMPA INDUSTRI TAHAP 1,,2026-10-16,,PT SINAR JAYA,5300099999,,SJ-001,,POMPA INDUSTRI TAHAP 1,5,10,UNIT,,,,,,,,,',
        '2,2026-10-15,Sparepart,5009000001,,5300099999,ALEX,PT SINAR JAYA,POMPA INDUSTRI TAHAP 1,,2026-10-16,,PT SINAR JAYA,5300099999,INV-TAHAP-1,SJ-001,03002600000000002,POMPA INDUSTRI TAHAP 1,5,10,UNIT,25000000,27750000,2026-10-18,2026-10-19,1,',
        $csvInitial
    );

    $thirdSummary = $service->importFromString($csvUpdated);
    expect($thirdSummary['created'])->toBe(0)
        ->and($thirdSummary['updated'])->toBe(1)
        ->and($thirdSummary['unchanged'])->toBe(2)
        ->and(InvoicingReceipt::count())->toBe(3);

    $grsRow1->refresh();
    expect($grsRow1->status)->toBe('Selesai')
        ->and($grsRow1->no_invoice)->toBe('INV-TAHAP-1')
        ->and($grsRow1->tanggal_kirim_kasir->format('Y-m-d'))->toBe('2026-10-19');
});

it('keeps RDTV in Menunggu Verifikasi until Tanggal Info GRS is filled, then finishes at Selesai without Kasir fallback', function () {
    seedMonitoringPicUsers();

    $csvPendingRdtv = <<<'CSV'
 ,Tanggal Terima GRS,Jenis,No. GRS,No. RDTV,No. PO,PIC,Vendor,Deskripsi,Email,Tanggal Info GRS,,Vendor,PO,No. Invoice,No. DO,Faktur Pajak,Nama Barang,Quantity Penagihan,Quantity di PO,UOI,Sub Total (Exclude PPN),Sub Total (Include PPN),Tanggal terima & koreksi Invoice,Tanggal Kirim Kasir,Lama Pekerjaan,Keterangan
1,2026-10-12,Sparepart,,RDTV-PEND-1,5300088881,ALEX,PT SINAR JAYA,VALVE REJECT,,,,PT SINAR JAYA,5300088881,,DO-PEND-1,,VALVE REJECT,2,2,UNIT,,,,,,,,,
CSV;

    $service = app(MonitoringBarangImportService::class);
    $first = $service->importFromString($csvPendingRdtv);

    $rdtv = InvoicingReceipt::where('no_rdtv', 'RDTV-PEND-1')->first();

    expect($first['created'])->toBe(1)
        ->and($rdtv)->not->toBeNull()
        ->and($rdtv->jenis)->toBe('RDTV')
        ->and($rdtv->material_type)->toBe('Non Stock')
        ->and($rdtv->tanggal_info_grs)->toBeNull()
        ->and($rdtv->status)->toBe('Menunggu Verifikasi');

    // Setelah kolom Tanggal Info GRS diisi saat impor ulang -> otomatis Selesai tanpa fallback tgl kirim kasir
    $csvInformedRdtv = str_replace(
        'VALVE REJECT,,,,PT SINAR JAYA',
        'VALVE REJECT,,2026-10-14,,PT SINAR JAYA',
        $csvPendingRdtv
    );

    $second = $service->importFromString($csvInformedRdtv);
    $rdtv->refresh();

    expect($second['updated'])->toBe(1)
        ->and($second['fallback_kasir_count'])->toBe(0)
        ->and($second['incomplete_invoiced_rows'])->toBeEmpty()
        ->and($rdtv->material_type)->toBe('Non Stock')
        ->and($rdtv->tanggal_info_grs->format('Y-m-d'))->toBe('2026-10-14')
        ->and($rdtv->tanggal_kirim_kasir)->toBeNull()
        ->and($rdtv->status)->toBe('Selesai');

    // Re-import persis sama tanpa PO material_type -> tetap unchanged
    $third = $service->importFromString($csvInformedRdtv);
    expect($third['unchanged'])->toBe(1);

    // Jika master PO kemudian terisi material_type spesifik -> re-import memperbarui Non Stock menjadi ZSP
    PurchaseOrderIssued::create([
        'purchase_order_and_item' => '5300088881-10',
        'purchase_order_no' => '5300088881',
        'item_no' => 10,
        'material_type' => 'ZSP',
        'description' => 'VALVE REJECT',
    ]);

    $fourth = $service->importFromString($csvInformedRdtv);
    $rdtv->refresh();
    expect($fourth['updated'])->toBe(1)
        ->and($rdtv->material_type)->toBe('ZSP');
});

it('directly imports an Excel (.xlsx) Monitoring Barang workbook with formula cells, title row, and CLI command', function () {
    $users = seedMonitoringPicUsers();

    $tempXlsxPath = tempnam(sys_get_temp_dir(), 'monitoring_barang_').'.xlsx';
    $zip = new ZipArchive;
    $zip->open($tempXlsxPath, ZipArchive::OVERWRITE | ZipArchive::CREATE);

    $contentTypesXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
</Types>
XML;

    $relsXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;

    $workbookXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Monitoring Barang" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>
XML;

    $workbookRelsXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
</Relationships>
XML;

    // Baris 1: Judul tabel (untuk memastikan deteksi header dinamis melewati baris banner)
    // Baris 2: Header Monitoring Barang
    // Baris 3 & 4: Data dengan FormulaCell (<f>...</f><v>cached</v>) dan angka serial tanggal Excel (46320 = 2026-10-25)
    $sheet1Xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <sheetData>
    <row r="1">
      <c r="A1" t="inlineStr"><is><t>REKAP MONITORING BARANG PKT</t></is></c>
    </row>
    <row r="2">
      <c r="A2" t="inlineStr"><is><t> </t></is></c>
      <c r="B2" t="inlineStr"><is><t>Tanggal Terima GRS</t></is></c>
      <c r="C2" t="inlineStr"><is><t>Jenis</t></is></c>
      <c r="D2" t="inlineStr"><is><t>No. GRS</t></is></c>
      <c r="E2" t="inlineStr"><is><t>No. RDTV</t></is></c>
      <c r="F2" t="inlineStr"><is><t>No. PO</t></is></c>
      <c r="G2" t="inlineStr"><is><t>PIC</t></is></c>
      <c r="H2" t="inlineStr"><is><t>Vendor</t></is></c>
      <c r="I2" t="inlineStr"><is><t>Deskripsi</t></is></c>
      <c r="J2" t="inlineStr"><is><t>Email</t></is></c>
      <c r="K2" t="inlineStr"><is><t>Tanggal Info GRS</t></is></c>
      <c r="L2" t="inlineStr"><is><t></t></is></c>
      <c r="M2" t="inlineStr"><is><t>Vendor</t></is></c>
      <c r="N2" t="inlineStr"><is><t>PO</t></is></c>
      <c r="O2" t="inlineStr"><is><t>No. Invoice</t></is></c>
      <c r="P2" t="inlineStr"><is><t>No. DO</t></is></c>
      <c r="Q2" t="inlineStr"><is><t>Faktur Pajak</t></is></c>
      <c r="R2" t="inlineStr"><is><t>Nama Barang</t></is></c>
      <c r="S2" t="inlineStr"><is><t>Quantity 
Penagihan</t></is></c>
      <c r="T2" t="inlineStr"><is><t>Quantity 
di PO</t></is></c>
      <c r="U2" t="inlineStr"><is><t>UOI</t></is></c>
      <c r="V2" t="inlineStr"><is><t>Sub Total
(Exclude PPN)</t></is></c>
      <c r="W2" t="inlineStr"><is><t>Sub Total
(Include PPN)</t></is></c>
      <c r="X2" t="inlineStr"><is><t>Tanggal 
terima &amp; koreksi Invoice</t></is></c>
      <c r="Y2" t="inlineStr"><is><t>Tanggal Kirim Kasir</t></is></c>
      <c r="Z2" t="inlineStr"><is><t>Lama 
Pekerjaan</t></is></c>
      <c r="AA2" t="inlineStr"><is><t>Keterangan</t></is></c>
    </row>
    <row r="3">
      <c r="A3"><v>10699</v></c>
      <c r="B3"><v>46320</v></c>
      <c r="C3" t="inlineStr"><is><t>Batubara/Methanol</t></is></c>
      <c r="D3" t="inlineStr"><is><t>5007689042</t></is></c>
      <c r="E3" t="inlineStr"><is><t>TAHAP 7</t></is></c>
      <c r="F3" t="inlineStr"><is><t>5300066465</t></is></c>
      <c r="G3" t="inlineStr"><is><t>PUGUH</t></is></c>
      <c r="H3" t="inlineStr"><is><t>HUMPUSS </t></is></c>
      <c r="I3" t="inlineStr"><is><t>METHANOL:[CH3OH]</t></is></c>
      <c r="J3" t="inlineStr"><is><t>gendhis.sekar@humpuss.co.id</t></is></c>
      <c r="K3" t="inlineStr"><is><t>2026-10-27</t></is></c>
      <c r="M3" t="inlineStr"><is><t>HUMPUSS</t></is></c>
      <c r="N3"><f>F3</f><v>5300066465</v></c>
      <c r="O3" t="inlineStr"><is><t>223/MEOH-13/10-2026</t></is></c>
      <c r="P3" t="inlineStr"><is><t>0954/HS-S/</t></is></c>
      <c r="Q3" t="inlineStr"><is><t>03002600441782470</t></is></c>
      <c r="R3" t="inlineStr"><is><t>METHANOL:[CH3OH]</t></is></c>
      <c r="S3"><v>600</v></c>
      <c r="T3"><v>600</v></c>
      <c r="U3" t="inlineStr"><is><t>TON</t></is></c>
      <c r="V3"><v>7680000000</v></c>
      <c r="W3"><f>V3*1.11</f><v>8524800000</v></c>
      <c r="X3" t="inlineStr"><is><t>2026-10-27</t></is></c>
      <c r="Y3" t="inlineStr"><is><t>2026-10-28</t></is></c>
      <c r="Z3"><f>Y3-X3</f><v>1</v></c>
    </row>
    <row r="4">
      <c r="A4"><v>10707</v></c>
      <c r="B4" t="inlineStr"><is><t>2026-10-29</t></is></c>
      <c r="C4" t="inlineStr"><is><t>Sparepart</t></is></c>
      <c r="D4" t="inlineStr"><is><t>5007697783</t></is></c>
      <c r="F4" t="inlineStr"><is><t>5300066419</t></is></c>
      <c r="G4" t="inlineStr"><is><t>HENGKY</t></is></c>
      <c r="H4" t="inlineStr"><is><t>NUANSA DHARMA CIPTA</t></is></c>
      <c r="I4" t="inlineStr"><is><t>FURNITURE KANTOR DEP P&amp;P</t></is></c>
      <c r="J4" t="inlineStr"><is><t>sspristi1@gmail.com</t></is></c>
      <c r="K4" t="inlineStr"><is><t>2026-10-30</t></is></c>
      <c r="O4" t="inlineStr"><is><t>SG/INV/2610/00767</t></is></c>
      <c r="P4" t="inlineStr"><is><t>66419</t></is></c>
      <c r="Q4" t="inlineStr"><is><t>04002600433686172</t></is></c>
      <c r="R4" t="inlineStr"><is><t>FURNITURE KANTOR DEP P&amp;P</t></is></c>
      <c r="S4"><v>1</v></c>
      <c r="T4"><v>1</v></c>
      <c r="U4" t="inlineStr"><is><t>UNIT</t></is></c>
      <c r="V4"><v>61035000</v></c>
      <c r="W4"><v>67748850</v></c>
    </row>
  </sheetData>
</worksheet>
XML;

    $zip->addFromString('[Content_Types].xml', $contentTypesXml);
    $zip->addFromString('_rels/.rels', $relsXml);
    $zip->addFromString('xl/workbook.xml', $workbookXml);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheet1Xml);
    $zip->close();

    try {
        $this->artisan('invoicing:import-monitoring', ['file' => $tempXlsxPath])
            ->assertExitCode(0);

        expect(InvoicingReceipt::count())->toBe(2);

        $row3 = InvoicingReceipt::where('no_grs', '5007689042')->first();
        expect($row3)->not->toBeNull()
            ->and($row3->tanggal_terima_grs->format('Y-m-d'))->toBe('2026-10-25')
            ->and($row3->pic_id)->toBe($users['husdayanti@receiving.com']->id)
            ->and($row3->status)->toBe('Selesai')
            ->and((float) $row3->subtotal_include_ppn)->toBe(8524800000.0)
            ->and($row3->lama_pekerjaan)->toBe(1);

        $row4 = InvoicingReceipt::where('no_grs', '5007697783')->first();
        expect($row4)->not->toBeNull()
            ->and($row4->pic_id)->toBe($users['alex@receiving.com']->id)
            ->and($row4->status)->toBe('Selesai')
            ->and($row4->tanggal_terima_koreksi_invoice)->toBeNull()
            ->and($row4->tanggal_kirim_kasir->format('Y-m-d'))->toBe('2026-11-02')
            ->and((float) $row4->subtotal_include_ppn)->toBe(67748850.0);
    } finally {
        @unlink($tempXlsxPath);
    }
});

it('registers Selesai tab, single unified importInvoiceBarang action, and kategori_barang column/filter in Filament UI', function () {
    $page = app(ListInvoicingReceipts::class);
    $tabs = $page->getTabs();

    expect($tabs)->toHaveKey('selesai');

    $table = new Table($page);
    InvoicingReceiptsTable::configure($table);

    expect($table->getColumn('kategori_barang'))->not->toBeNull()
        ->and($table->getFilter('kategori_barang'))->not->toBeNull()
        ->and($table->getFilter('status'))->not->toBeNull();

    $headerMethod = new ReflectionMethod($page, 'getHeaderActions');
    $headerMethod->setAccessible(true);
    $headerActions = collect($headerMethod->invoke($page))->map(fn ($a) => $a->getName())->values()->all();

    expect($headerActions)->toBe(['importInvoiceBarang', 'combinedGrsVerificationUpload', 'batchUploadVerifikasiGrs', 'cashierTransmittalHistory', 'create']);

    $selesaiRecord = new InvoicingReceipt([
        'no_po' => '5300066419',
        'jenis' => 'GRS',
        'status' => 'Selesai',
    ]);
    $modalView = (string) view('filament.actions.input-invoice-modal-header', ['record' => $selesaiRecord]);
    expect($modalView)->toContain('Selesai')
        ->and($modalView)->toContain('bg-success-100');
});

it('auto-detects Monitoring Barang vs Mitraku CSV format cleanly for single import flow', function () {
    $monitoringPath = tempnam(sys_get_temp_dir(), 'mon_detect_').'.csv';
    $mitrakuPath = tempnam(sys_get_temp_dir(), 'mit_detect_').'.csv';

    file_put_contents($monitoringPath, sampleMonitoringBarangCsv());
    file_put_contents($mitrakuPath, "Invoice Number,SAP Document Number,Transaction Type,PO Numbers\nINV-001,,PO Barang,5300066895\n");

    try {
        $monitoringService = app(MonitoringBarangImportService::class);
        $mitrakuService = app(InvoicingCsvImportService::class);

        expect($monitoringService->canHandleFile($monitoringPath))->toBeTrue()
            ->and($monitoringService->canHandleFile($mitrakuPath))->toBeFalse()
            ->and($mitrakuService->canHandleFile($mitrakuPath))->toBeTrue()
            ->and($mitrakuService->canHandleFile($monitoringPath))->toBeFalse();
    } finally {
        @unlink($monitoringPath);
        @unlink($mitrakuPath);
    }
});

it('supports multi-chunk upload assembly, deletion, extension guard, and ownership isolation', function () {
    Storage::fake('local');

    $owner = User::create([
        'name' => 'Owner User',
        'email' => 'owner-chunk@receiving.com',
        'password' => Hash::make('secret123'),
        'is_active' => true,
        'npk' => '111111',
    ]);

    $otherUser = User::create([
        'name' => 'Other User',
        'email' => 'other-chunk@receiving.com',
        'password' => Hash::make('secret123'),
        'is_active' => true,
        'npk' => '222222',
    ]);

    $csvPayload = sampleMonitoringBarangCsv();
    $splitAt = (int) floor(strlen($csvPayload) / 2);
    $part1 = substr($csvPayload, 0, $splitAt);
    $part2 = substr($csvPayload, $splitAt);
    $uploadId = (string) Str::uuid();

    // Tamu yang belum login ditolak
    $this->postJson(route('filament.admin.resources.invoicing-receipts.import_chunks'), [
        'upload_id' => $uploadId,
        'chunk_index' => 0,
        'total_chunks' => 1,
        'total_size' => strlen($csvPayload),
        'original_name' => 'monitoring.csv',
        'chunk' => UploadedFile::fake()->createWithContent('chunk0.part', $csvPayload),
    ])->assertUnauthorized();

    // Ekstensi selain .xlsx/.csv ditolak
    $this->actingAs($owner)
        ->postJson(route('filament.admin.resources.invoicing-receipts.import_chunks'), [
            'upload_id' => $uploadId,
            'chunk_index' => 0,
            'total_chunks' => 1,
            'total_size' => 12,
            'original_name' => 'shell.php',
            'chunk' => UploadedFile::fake()->createWithContent('chunk0.part', '<?php echo 1;'),
        ])->assertStatus(422);

    // Bagian pertama -> status uploading
    $this->actingAs($owner)
        ->postJson(route('filament.admin.resources.invoicing-receipts.import_chunks'), [
            'upload_id' => $uploadId,
            'chunk_index' => 0,
            'total_chunks' => 2,
            'total_size' => strlen($csvPayload),
            'original_name' => 'monitoring_barang.csv',
            'chunk' => UploadedFile::fake()->createWithContent('chunk0.part', $part1),
        ])
        ->assertOk()
        ->assertJson([
            'status' => 'uploading',
            'chunk_index' => 0,
            'total_chunks' => 2,
        ]);

    // Bagian kedua -> tergabung utuh byte-per-byte dan folder chunk dibersihkan
    $completedResponse = $this->actingAs($owner)
        ->postJson(route('filament.admin.resources.invoicing-receipts.import_chunks'), [
            'upload_id' => $uploadId,
            'chunk_index' => 1,
            'total_chunks' => 2,
            'total_size' => strlen($csvPayload),
            'original_name' => 'monitoring_barang.csv',
            'chunk' => UploadedFile::fake()->createWithContent('chunk1.part', $part2),
        ])
        ->assertOk()
        ->assertJson([
            'status' => 'completed',
            'name' => 'monitoring_barang.csv',
            'size' => strlen($csvPayload),
        ]);

    $assembledPath = $completedResponse->json('path');
    expect($assembledPath)->toStartWith("temp-monitoring-barang-imports/{$owner->id}-")
        ->and(Storage::disk('local')->exists($assembledPath))->toBeTrue()
        ->and(Storage::disk('local')->get($assembledPath))->toBe($csvPayload)
        ->and(Storage::disk('local')->exists("temp-monitoring-barang-imports/chunks/{$owner->id}/{$uploadId}"))->toBeFalse();

    // User lain tidak boleh menghapus file milik owner maupun path traversal
    $this->actingAs($otherUser)
        ->deleteJson(route('filament.admin.resources.invoicing-receipts.import_chunks.destroy'), [
            'path' => $assembledPath,
        ])->assertOk();
    expect(Storage::disk('local')->exists($assembledPath))->toBeTrue();

    $this->actingAs($otherUser)
        ->deleteJson(route('filament.admin.resources.invoicing-receipts.import_chunks.destroy'), [
            'path' => '../.env',
        ])->assertOk();

    // Owner menghapus filenya sendiri -> terhapus bersih
    $this->actingAs($owner)
        ->deleteJson(route('filament.admin.resources.invoicing-receipts.import_chunks.destroy'), [
            'path' => $assembledPath,
        ])->assertOk();
    expect(Storage::disk('local')->exists($assembledPath))->toBeFalse();
});

it('renders chunked uploader in importInvoiceBarang modal, imports uploaded file, and rejects unowned paths', function () {
    Storage::fake('local');
    $users = seedMonitoringPicUsers();
    $actingUser = $users['alex@receiving.com'];

    $csvPayload = sampleMonitoringBarangCsv();
    $uploadId = (string) Str::uuid();

    $response = $this->actingAs($actingUser)
        ->postJson(route('filament.admin.resources.invoicing-receipts.import_chunks'), [
            'upload_id' => $uploadId,
            'chunk_index' => 0,
            'total_chunks' => 1,
            'total_size' => strlen($csvPayload),
            'original_name' => 'monitoring.csv',
            'chunk' => UploadedFile::fake()->createWithContent('chunk0.part', $csvPayload),
        ])->assertOk();

    $assembledPath = $response->json('path');

    // Pastikan modal merender ViewField chunked upload dengan binding state yang tepat,
    // lalu path traversal ditolak tanpa mengimpor data
    $testable = Livewire::actingAs($actingUser)
        ->test(ListInvoicingReceipts::class)
        ->mountAction('importInvoiceBarang')
        ->assertActionMounted('importInvoiceBarang');

    $schemaMethod = new ReflectionMethod($testable->instance(), 'getMountedActionSchema');
    $schemaMethod->setAccessible(true);
    $modalHtml = $schemaMethod->invoke($testable->instance())->toHtml();

    expect($modalHtml)
        ->toContain('data-upload-url')
        ->toContain('mountedActions.0.data.monitoring_file');

    $testable
        ->fillForm([
            'monitoring_file' => '../.env',
        ])
        ->callMountedAction();

    expect(InvoicingReceipt::count())->toBe(0);

    // Path hasil chunked upload berhasil diimpor lalu file sementara otomatis dihapus
    Livewire::actingAs($actingUser)
        ->test(ListInvoicingReceipts::class)
        ->mountAction('importInvoiceBarang')
        ->fillForm([
            'monitoring_file' => $assembledPath,
        ])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect(InvoicingReceipt::count())->toBe(13)
        ->and(Storage::disk('local')->exists($assembledPath))->toBeFalse();
});

it('handles real-workbook xlsx quirks: out-of-range date styles, error cells, scientific notation, negative formula days, multiline uoi/qty, and BARANG_ sheet priority', function () {
    $users = seedMonitoringPicUsers();

    $tempXlsxPath = sys_get_temp_dir().'/monitoring_quirks_'.uniqid().'.xlsx';
    $zip = new ZipArchive;
    expect($zip->open($tempXlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();

    $contentTypesXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/worksheets/sheet3.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
</Types>
XML;

    $relsXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;

    $workbookXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Master Data Vendor" sheetId="1" r:id="rId1"/>
    <sheet name="BARANG_BACKUP" sheetId="2" r:id="rId2"/>
    <sheet name="BARANG_" sheetId="3" r:id="rId3"/>
  </sheets>
</workbook>
XML;

    $workbookRelsXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>
  <Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet3.xml"/>
</Relationships>
XML;

    // Style xf index 1 memakai custom numFmt 188 (dd/mm/yyyy)
    $stylesXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <numFmts count="1">
    <numFmt numFmtId="188" formatCode="dd/mm/yyyy"/>
  </numFmts>
  <cellXfs count="2">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
    <xf numFmtId="188" fontId="0" fillId="0" borderId="0" applyNumberFormat="1"/>
  </cellXfs>
</styleSheet>
XML;

    $sheet1Xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <sheetData>
    <row r="1"><c r="A1" t="inlineStr"><is><t>NAMA VENDOR</t></is></c></row>
  </sheetData>
</worksheet>
XML;

    $sheet2Xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <sheetData>
    <row r="1">
      <c r="A1" t="inlineStr"><is><t>Tanggal Terima GRS</t></is></c>
      <c r="B1" t="inlineStr"><is><t>No. GRS</t></is></c>
      <c r="C1" t="inlineStr"><is><t>No. PO</t></is></c>
      <c r="D1" t="inlineStr"><is><t>No. Invoice</t></is></c>
    </row>
    <row r="2">
      <c r="A2" t="inlineStr"><is><t>2026-01-01</t></is></c>
      <c r="B2" t="inlineStr"><is><t>5009999999</t></is></c>
      <c r="C2" t="inlineStr"><is><t>5300999999</t></is></c>
      <c r="D2" t="inlineStr"><is><t>BACKUP-SHOULD-NOT-WIN</t></is></c>
    </row>
  </sheetData>
</worksheet>
XML;

    // Sheet3 = BARANG_ dengan kasus nyata:
    // - Cell No. DO bernilai 2.057894E7 (20578940) bersandar style tanggal s="1" (dd/mm/yyyy)
    // - Cell No. GRS bernilai 5.006259101E9 & No. PO bernilai 5.300058418E9
    // - Cell Deskripsi berisi error cell t="e" (#N/A)
    // - Cell Quantity Penagihan multiline "1\n10\n5" -> 16 & UOI multiline > 20 char
    // - Cell Lama Pekerjaan negatif -46183 -> tidak disimpan negatif
    // - Tanggal dengan double slash "6//11/25" -> 2025-11-06 & "TAHUN 2023" -> null
    $sheet3Xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <sheetData>
    <row r="1">
      <c r="A1" t="inlineStr"><is><t>Tanggal Terima GRS</t></is></c>
      <c r="B1" t="inlineStr"><is><t>Jenis</t></is></c>
      <c r="C1" t="inlineStr"><is><t>No. GRS</t></is></c>
      <c r="D1" t="inlineStr"><is><t>No. PO</t></is></c>
      <c r="E1" t="inlineStr"><is><t>PIC</t></is></c>
      <c r="F1" t="inlineStr"><is><t>PADI</t></is></c>
      <c r="G1" t="inlineStr"><is><t>Vendor</t></is></c>
      <c r="H1" t="inlineStr"><is><t>Deskripsi</t></is></c>
      <c r="I1" t="inlineStr"><is><t>Tanggal Info GRS</t></is></c>
      <c r="J1" t="inlineStr"><is><t>No. Invoice</t></is></c>
      <c r="K1" t="inlineStr"><is><t>No. DO</t></is></c>
      <c r="L1" t="inlineStr"><is><t>Quantity Penagihan</t></is></c>
      <c r="M1" t="inlineStr"><is><t>UOI</t></is></c>
      <c r="N1" t="inlineStr"><is><t>Sub Total (Exclude PPN)</t></is></c>
      <c r="O1" t="inlineStr"><is><t>Sub Total (Include PPN)</t></is></c>
      <c r="P1" t="inlineStr"><is><t>Tanggal terima &amp; koreksi Invoice</t></is></c>
      <c r="Q1" t="inlineStr"><is><t>Tanggal Kirim Kasir</t></is></c>
      <c r="R1" t="inlineStr"><is><t>Lama Pekerjaan</t></is></c>
    </row>
    <row r="2">
      <c r="A2" t="inlineStr"><is><t>Sudah Invoice</t></is></c>
    </row>
    <row r="3">
      <c r="A3" s="1"><v>45738</v></c>
      <c r="B3" t="inlineStr"><is><t>Sparepart</t></is></c>
      <c r="C3"><v>5.006259101E9</v></c>
      <c r="D3"><v>5.300058418E9</v></c>
      <c r="E3" t="inlineStr"><is><t>ICAN</t></is></c>
      <c r="F3" t="inlineStr"><is><t>UMKM</t></is></c>
      <c r="G3" t="inlineStr"><is><t>PT QUIRK MAJU</t></is></c>
      <c r="H3" t="e"><v>#N/A</v></c>
      <c r="I3" t="inlineStr"><is><t>6//11/25</t></is></c>
      <c r="J3"><v>1.1029263E7</v></c>
      <c r="K3" s="1"><v>2.057894E7</v></c>
      <c r="L3" t="inlineStr"><is><t>1
10
5</t></is></c>
      <c r="M3" t="inlineStr"><is><t>EA
SET
SET
EA
ROLL</t></is></c>
      <c r="N3"><v>1.29573E7</v></c>
      <c r="O3"><v>14382603</v></c>
      <c r="P3" t="inlineStr"><is><t>TAHUN 2023</t></is></c>
      <c r="R3"><v>-46183</v></c>
    </row>
  </sheetData>
</worksheet>
XML;

    $zip->addFromString('[Content_Types].xml', $contentTypesXml);
    $zip->addFromString('_rels/.rels', $relsXml);
    $zip->addFromString('xl/workbook.xml', $workbookXml);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
    $zip->addFromString('xl/styles.xml', $stylesXml);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheet1Xml);
    $zip->addFromString('xl/worksheets/sheet2.xml', $sheet2Xml);
    $zip->addFromString('xl/worksheets/sheet3.xml', $sheet3Xml);
    $zip->close();

    try {
        $service = app(MonitoringBarangImportService::class);
        expect($service->canHandleFile($tempXlsxPath))->toBeTrue();

        $summary = $service->importFromFile($tempXlsxPath);
        expect($summary['created'])->toBe(1)
            ->and(InvoicingReceipt::where('no_invoice', 'BACKUP-SHOULD-NOT-WIN')->exists())->toBeFalse();

        $record = InvoicingReceipt::where('no_grs', '5006259101')->first();
        expect($record)->not->toBeNull()
            ->and($record->no_po)->toBe('5300058418')
            ->and($record->padi)->toBe('UMKM')
            ->and($record->pic_id)->toBe($users['nafisa@receiving.com']->id)
            ->and($record->deskripsi)->toBeNull()
            ->and($record->tanggal_terima_grs->format('Y-m-d'))->toBe('2025-03-22')
            ->and($record->tanggal_info_grs->format('Y-m-d'))->toBe('2025-11-06')
            ->and($record->no_invoice)->toBe('11029263')
            ->and($record->no_do)->toBe('20578940')
            ->and((float) $record->qty_penagihan)->toBe(16.0)
            ->and($record->uoi)->toBe('EA/SET/ROLL')
            ->and((float) $record->subtotal_exclude_ppn)->toBe(12957300.0)
            ->and((float) $record->subtotal_include_ppn)->toBe(14382603.0)
            ->and($record->tanggal_terima_koreksi_invoice)->toBeNull()
            ->and($record->tanggal_kirim_kasir->format('Y-m-d'))->toBe('2025-11-09')
            ->and($record->lama_pekerjaan)->toBeNull()
            ->and($record->status)->toBe('Selesai');
    } finally {
        @unlink($tempXlsxPath);
    }
});

it('links DeliveryOrderReceipts via multiline No. DO, slash-formatted DO segments, and direct orphan No. DO fallback without false cross-PO linking', function () {
    seedMonitoringPicUsers();

    // Setup PO 5300061881 dengan 2 DO
    $po1 = PurchaseOrderIssued::create([
        'purchase_order_no' => '5300061881',
        'material_type' => 'ZRM',
        'vendor_name' => 'PT VENDOR A',
        'description' => 'MATERIAL A',
        'qty_po' => 10,
        'uoi' => 'EA',
    ]);
    $doMulti1 = DeliveryOrderReceipt::create([
        'delivery_order_no' => '9510207908',
        'document_code' => 'DO-5300061881-1',
        'status' => 'Diterima',
    ]);
    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $doMulti1->id,
        'purchase_order_issued_id' => $po1->id,
        'material_type' => 'ZRM',
        'description' => 'MATERIAL A',
        'uoi' => 'EA',
    ]);

    // Setup PO 5000008380 dengan DO "IV/26.001"
    $po2 = PurchaseOrderIssued::create([
        'purchase_order_no' => '5000008380',
        'material_type' => 'ZRM',
        'vendor_name' => 'PT VENDOR B',
        'description' => 'MATERIAL B',
        'qty_po' => 5,
        'uoi' => 'EA',
    ]);
    $doSlash = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'IV/26.001',
        'document_code' => 'DO-5000008380-1',
        'status' => 'Diterima',
    ]);
    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $doSlash->id,
        'purchase_order_issued_id' => $po2->id,
        'material_type' => 'ZRM',
        'description' => 'MATERIAL B',
        'uoi' => 'EA',
    ]);

    // Setup PO 5300061623 dengan DO "371"
    $po3 = PurchaseOrderIssued::create([
        'purchase_order_no' => '5300061623',
        'material_type' => 'ZRM',
        'vendor_name' => 'PT VENDOR C',
        'description' => 'MATERIAL C',
        'qty_po' => 2,
        'uoi' => 'SET',
    ]);
    $doPrefix = DeliveryOrderReceipt::create([
        'delivery_order_no' => '371',
        'document_code' => 'DO-5300061623-1',
        'status' => 'Diterima',
    ]);
    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $doPrefix->id,
        'purchase_order_issued_id' => $po3->id,
        'material_type' => 'ZRM',
        'description' => 'MATERIAL C',
        'uoi' => 'SET',
    ]);

    // DO orphan tanpa link PO detail di DB -> harus bisa ditautkan lewat No. DO langsung
    $doOrphan = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'SADO2609-0075',
        'document_code' => 'DO-ORPHAN-1',
        'status' => 'Diterima',
    ]);

    // DO milik PO lain (5000004330) dengan nomor pendek "40" -> TIDAK BOLEH tertaut ke PO berbeda 5300059489
    $poOther = PurchaseOrderIssued::create([
        'purchase_order_no' => '5000004330',
        'vendor_name' => 'PT OTHER',
    ]);
    $doOther = DeliveryOrderReceipt::create([
        'delivery_order_no' => '40',
        'document_code' => 'DO-OTHER-40',
        'status' => 'Diterima',
    ]);
    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $doOther->id,
        'purchase_order_issued_id' => $poOther->id,
    ]);

    $csv = <<<'CSV'
Tanggal Terima GRS,Jenis,No. GRS,No. PO,PIC,Vendor,Tanggal Info GRS,No. Invoice,No. DO
2026-10-01,Sparepart,5009100001,5300061881,ALEX,PT VENDOR A,2026-10-02,INV-DO-1,"9510207908
9510895235"
2026-10-01,Sparepart,5009100002,5000008380,ALEX,PT VENDOR B,2026-10-02,INV-DO-2,"PESWA/IV/26,001"
2026-10-01,Sparepart,5009100003,5300061623,ALEX,PT VENDOR C,2026-10-02,INV-DO-3,371/IX/25
2026-10-01,Sparepart,5009100004,,ALEX,PT ORPHAN,2026-10-02,INV-DO-4,SADO2609-0075
2026-10-01,Sparepart,5009100005,5300059489,ALEX,PT VENDOR X,2026-10-02,INV-DO-5,40
CSV;

    $summary = app(MonitoringBarangImportService::class)->importFromString($csv);

    expect($summary['created'])->toBe(5)
        ->and($summary['linked_do'])->toBe(4)
        ->and(InvoicingReceipt::where('no_grs', '5009100001')->value('delivery_order_receipt_id'))->toBe($doMulti1->id)
        ->and(InvoicingReceipt::where('no_grs', '5009100002')->value('delivery_order_receipt_id'))->toBe($doSlash->id)
        ->and(InvoicingReceipt::where('no_grs', '5009100003')->value('delivery_order_receipt_id'))->toBe($doPrefix->id)
        ->and(InvoicingReceipt::where('no_grs', '5009100004')->value('delivery_order_receipt_id'))->toBe($doOrphan->id)
        ->and(InvoicingReceipt::where('no_grs', '5009100005')->value('delivery_order_receipt_id'))->toBeNull();
});

it('handles arbitrary operator DO inputs on matching PO via single-DO fallback, typo edit distance, qty/date disambiguation, and strict reservation protection', function () {
    seedMonitoringPicUsers();

    // 1. PO dengan 1 DO yang nomor DO-nya diisi sembarangan oleh operator ("61874" padahal di invoice "250930UXL0")
    $poSingle = PurchaseOrderIssued::create([
        'purchase_order_no' => '5300061874',
        'vendor_name' => 'PT SINGLE DO',
    ]);
    $doSingle = DeliveryOrderReceipt::create([
        'delivery_order_no' => '61874',
        'document_code' => 'DO-5300061874-1',
        'status' => 'Posted 103',
    ]);
    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $doSingle->id,
        'purchase_order_issued_id' => $poSingle->id,
        'quantity' => 5,
    ]);

    // 2. PO dengan 2 DO, salah satunya typo 1 karakter (DO2551030GMAB vs DO251030GMAB)
    $poTypo = PurchaseOrderIssued::create([
        'purchase_order_no' => '5300062057',
        'vendor_name' => 'PT TYPO DO',
    ]);
    $doTypoMatch = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'DO2551030GMAB',
        'document_code' => 'DO-5300062057-1',
        'status' => 'Posted 103',
    ]);
    $doTypoOther = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'DO999999XYZ',
        'document_code' => 'DO-5300062057-2',
        'status' => 'Posted 103',
    ]);
    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $doTypoMatch->id,
        'purchase_order_issued_id' => $poTypo->id,
        'quantity' => 10,
    ]);
    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $doTypoOther->id,
        'purchase_order_issued_id' => $poTypo->id,
        'quantity' => 10,
    ]);

    // 3. PO parsial dengan 2 DO bernomor sembarangan, dibedakan oleh qty_penagihan (20 vs 80) & tanggal kedatangan
    $poPartial = PurchaseOrderIssued::create([
        'purchase_order_no' => '5300077777',
        'vendor_name' => 'PT PARTIAL QTY',
    ]);
    $doPartial1 = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'asal-operator-a',
        'document_code' => 'DO-5300077777-1',
        'received_date' => '2026-10-05',
        'physical_received_date' => '2026-10-05',
        'status' => 'Posted 103',
    ]);
    $doPartial2 = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'asal-operator-b',
        'document_code' => 'DO-5300077777-2',
        'received_date' => '2026-10-15',
        'physical_received_date' => '2026-10-15',
        'status' => 'Posted 103',
    ]);
    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $doPartial1->id,
        'purchase_order_issued_id' => $poPartial->id,
        'quantity' => 20,
    ]);
    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $doPartial2->id,
        'purchase_order_issued_id' => $poPartial->id,
        'quantity' => 80,
    ]);

    // 4. PO parsial ambigu: 2 DO identik (qty sama, tanggal sama, nomor sembarangan) -> tidak boleh menebak acak
    $poAmbiguous = PurchaseOrderIssued::create([
        'purchase_order_no' => '5300088888',
        'vendor_name' => 'PT AMBIGU',
    ]);
    $doAmb1 = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'sembarang-1',
        'document_code' => 'DO-5300088888-1',
        'received_date' => '2026-10-10',
        'physical_received_date' => '2026-10-10',
        'status' => 'Posted 103',
    ]);
    $doAmb2 = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'sembarang-2',
        'document_code' => 'DO-5300088888-2',
        'received_date' => '2026-10-10',
        'physical_received_date' => '2026-10-10',
        'status' => 'Posted 103',
    ]);
    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $doAmb1->id,
        'purchase_order_issued_id' => $poAmbiguous->id,
        'quantity' => 10,
    ]);
    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $doAmb2->id,
        'purchase_order_issued_id' => $poAmbiguous->id,
        'quantity' => 10,
    ]);

    $csv = <<<'CSV'
Tanggal Terima GRS,Jenis,No. GRS,No. PO,PIC,Vendor,Tanggal Info GRS,No. Invoice,No. DO,Quantity Penagihan
2026-10-10,Sparepart,5009200001,5300061874,ALEX,PT SINGLE DO,2026-10-11,INV-FALLBACK-1,250930UXL0,5
2026-10-12,Sparepart,5009200002,5300062057,ALEX,PT TYPO DO,2026-10-13,INV-FALLBACK-2,DO251030GMAB,10
2026-10-08,Sparepart,5009200003,5300077777,ALEX,PT PARTIAL QTY,2026-10-09,INV-FALLBACK-3,DO-INVOICE-20,20
2026-10-18,Sparepart,5009200004,5300077777,ALEX,PT PARTIAL QTY,2026-10-19,INV-FALLBACK-4,DO-INVOICE-80,80
2026-10-12,Sparepart,5009200005,5300088888,ALEX,PT AMBIGU,2026-10-13,INV-FALLBACK-5,DO-INVOICE-UNKNOWN,10
CSV;

    $summary = app(MonitoringBarangImportService::class)->importFromString($csv);

    expect($summary['created'])->toBe(5)
        ->and($summary['linked_do'])->toBe(4)
        ->and(InvoicingReceipt::where('no_grs', '5009200001')->value('delivery_order_receipt_id'))->toBe($doSingle->id)
        ->and(InvoicingReceipt::where('no_grs', '5009200002')->value('delivery_order_receipt_id'))->toBe($doTypoMatch->id)
        ->and(InvoicingReceipt::where('no_grs', '5009200003')->value('delivery_order_receipt_id'))->toBe($doPartial1->id)
        ->and(InvoicingReceipt::where('no_grs', '5009200004')->value('delivery_order_receipt_id'))->toBe($doPartial2->id)
        ->and(InvoicingReceipt::where('no_grs', '5009200005')->value('delivery_order_receipt_id'))->toBeNull();
});

it('splits multiline items in a single invoice into separate invoicing_receipt_items', function () {
    $csv = <<<'CSV'
Tanggal Terima GRS,Jenis,No. GRS,No. PO,PIC,Vendor,Tanggal Info GRS,No. Invoice,No. DO,Nama Barang,Quantity Penagihan,Quantity di PO,UOI,Sub Total (Exclude PPN)
15 Oktober 2026,Sparepart,5007666216,5300063406,ELLA,MITSUBISHI HEAVY INDUSTRIES,16 Oktober 2026,IVM26090020,DO-MHI-01,"SEAL,LABYRINTH:5H-6B
SEAL,LABYRINTH:MHI
BEARING THRUST:MHI","1
1
2","1
1
2",SET,45500
CSV;

    $summary = app(MonitoringBarangImportService::class)->importFromString($csv);

    expect($summary['created'])->toBe(1);

    $receipt = InvoicingReceipt::where('no_invoice', 'IVM26090020')->first();
    expect($receipt)->not->toBeNull()
        ->and((float) $receipt->qty_penagihan)->toBe(4.0)
        ->and((float) $receipt->subtotal_exclude_ppn)->toBe(45500.0)
        ->and($receipt->items)->toHaveCount(3);

    $items = $receipt->items->sortBy('item_no')->values();
    expect($items[0]->nama_barang)->toBe('SEAL,LABYRINTH:5H-6B')
        ->and((float) $items[0]->qty_penagihan)->toBe(1.0)
        ->and((float) $items[0]->qty_po)->toBe(1.0)
        ->and($items[0]->uoi)->toBe('SET')
        ->and($items[1]->nama_barang)->toBe('SEAL,LABYRINTH:MHI')
        ->and((float) $items[1]->qty_penagihan)->toBe(1.0)
        ->and((float) $items[1]->qty_po)->toBe(1.0)
        ->and($items[1]->uoi)->toBe('SET')
        ->and($items[2]->nama_barang)->toBe('BEARING THRUST:MHI')
        ->and((float) $items[2]->qty_penagihan)->toBe(2.0)
        ->and((float) $items[2]->qty_po)->toBe(2.0)
        ->and($items[2]->uoi)->toBe('SET');

    // Re-import smart upsert: pastikan tidak membuat duplikasi item
    $summary2 = app(MonitoringBarangImportService::class)->importFromString($csv);
    expect($summary2['updated'] + $summary2['unchanged'])->toBe(1);

    $receipt->refresh();
    expect($receipt->items()->count())->toBe(3);
});

it('updates existing invoicing records and aligns PIC from latest Monitoring Barang CSV import without duplicating', function () {
    $users = seedMonitoringPicUsers();

    // 1. Record eksisting dengan No. GRS sama & sudah ber-invoice (status Selesai), namun PIC lama masih WAHYU
    $existingInvoiced = InvoicingReceipt::create([
        'no_po' => '5000008275',
        'no_grs' => '5007731014',
        'no_invoice' => 'INV-EXISTING-01',
        'jenis' => 'GRS',
        'pic_id' => $users['wahyu@receiving.com']->id,
        'status' => 'Selesai',
    ]);

    // 2. Record auto-generate dari upload GRS sebelumnya yang belum punya no_grs & PIC lama masih ALEX
    $existingAutoNoGrs = InvoicingReceipt::create([
        'no_po' => '5300065223',
        'no_grs' => null,
        'no_do' => 'DO-AUTO-65223',
        'jenis' => 'GRS',
        'pic_id' => $users['alex@receiving.com']->id,
        'status' => 'Menunggu Verifikasi',
    ]);

    // 3. Record eksisting tanpa No. GRS / DO / Invoice dengan PIC lama WAHYU
    $existingBlankGrs = InvoicingReceipt::create([
        'no_po' => '5300066995',
        'no_grs' => null,
        'jenis' => 'GRS',
        'pic_id' => $users['wahyu@receiving.com']->id,
        'status' => 'Menunggu Verifikasi',
    ]);

    // 4. Record tahap sebelumnya pada PO 5000009408 dengan No. GRS berbeda & PIC lama EVA
    $existingSiblingPo = InvoicingReceipt::create([
        'no_po' => '5000009408',
        'no_grs' => '5007700001',
        'jenis' => 'GRS',
        'pic_id' => $users['eva@receiving.com']->id,
        'status' => 'Menunggu Verifikasi',
    ]);

    $csv = <<<'CSV'
,Tanggal Terima GRS,Jenis,No. GRS,No. RDTV,No. PO,,PIC,PADI,Vendor,Deskripsi,Email,Tanggal Info GRS,,Vendor,PO,No. Invoice, No. DO ,Faktur Pajak,Nama Barang,"Quantity 
Penagihan","Quantity 
di PO",UOI," Sub Total
(Exclude PPN)"," Sub Total
(Include PPN)","Tanggal 
terima & koreksi Invoice",Tanggal Kirim Kasir,"Lama 
Pekerjaan",Keterangan
,Sudah Invoice,,,,,,,,,,,,,,,,,,,,,,,,,,,,
,17 November 2026,Sparepart,5007731014,,5000008275,ICAN,NAFISA,,TRAFOINDO PRIMA PERKASA ,Trafo,iqbal.harish@trafoindonesia.com,7 November 2026,,TRAFOINDO PRIMA PERKASA ,5000008275,,,,Trafo,,,,, Rp -   ,,,,
,17 November 2026,Sparepart,5007731015,,5300065223,#N/A,EVA,,REFRATECH MANDALA PERKASA ,HEXAGONAL TILES,Soni@refratechmandalaperkasa.com,18 November 2026,,REFRATECH MANDALA PERKASA ,5300065223,,,,HEXAGONAL TILES,,,,, Rp -   ,,,,
,21 November 2026,Sparepart,,,5300066995,#N/A,CAMEL,,IGUS INDONESIA ,IGUS ECHAIN,info@igus.co.id,,,IGUS INDONESIA ,5300066995,,,,IGUS ECHAIN,,,,, Rp -   ,,,,
,17 November 2026,Karung,5007746209,,5000009408,RIZKI,RIZKI,,SAMISURYAINDAH PLASTIK ,-,samisuryaip@yahoo.com,18 November 2026,,SAMISURYAINDAH PLASTIK ,5000009408,,,,-,,,,, Rp -   ,,,,
CSV;

    $siblingUpdateBindings = [];
    DB::listen(function ($query) use (&$siblingUpdateBindings): void {
        if (str_contains(strtolower($query->sql), 'update') && str_contains(strtolower($query->sql), 'where "no_po" = ?')) {
            $siblingUpdateBindings[] = $query->bindings;
        }
    });

    $summary = app(MonitoringBarangImportService::class)->importFromString($csv);

    // Pastikan binding no_po pada query update PIC sibling selalu bertipe string (tidak ter-cast ke integer oleh PHP)
    expect($siblingUpdateBindings)->not->toBeEmpty();
    foreach ($siblingUpdateBindings as $bindings) {
        expect($bindings[2])->toBeString();
    }

    // 1. Record 5007731014 diperbarui PIC-nya ke NAFISA tanpa duplikasi & tetap mempertahankan No. Invoice + status Selesai
    $existingInvoiced->refresh();
    expect(InvoicingReceipt::where('no_po', '5000008275')->count())->toBe(1)
        ->and($existingInvoiced->pic_id)->toBe($users['nafisa@receiving.com']->id)
        ->and($existingInvoiced->no_invoice)->toBe('INV-EXISTING-01')
        ->and($existingInvoiced->status)->toBe('Selesai');

    // 2. Record auto-generate 5300065223 terisi No. GRS 5007731015 & PIC berubah ke EVA tanpa duplikasi
    $existingAutoNoGrs->refresh();
    expect(InvoicingReceipt::where('no_po', '5300065223')->count())->toBe(1)
        ->and($existingAutoNoGrs->no_grs)->toBe('5007731015')
        ->and($existingAutoNoGrs->pic_id)->toBe($users['eva@receiving.com']->id);

    // 3. Record 5300066995 tanpa No. GRS diperbarui PIC-nya ke CAMEL tanpa duplikasi
    $existingBlankGrs->refresh();
    expect(InvoicingReceipt::where('no_po', '5300066995')->count())->toBe(1)
        ->and($existingBlankGrs->pic_id)->toBe($users['camel@receiving.com']->id);

    // 4. PO 5000009408 punya 2 GRS (5007700001 eksisting + 5007746209 baru), keduanya kini seragam PIC = RIZKI
    $existingSiblingPo->refresh();
    $newGrsRow = InvoicingReceipt::where('no_grs', '5007746209')->first();
    expect($newGrsRow)->not->toBeNull()
        ->and($newGrsRow->pic_id)->toBe($users['rizki@receiving.com']->id)
        ->and($existingSiblingPo->pic_id)->toBe($users['rizki@receiving.com']->id)
        ->and($summary['unmatched_pics'])->toBeEmpty();
});

it('streams large CSV imports across multiple PO-grouped chunks while preserving DO linking, PIC sync, and row ordering', function () {
    $users = seedMonitoringPicUsers();

    $vendor = Vendor::create([
        'name' => 'PT CHUNK TEST INDONESIA',
        'vendor_number' => 'V-CHUNK-01',
        'email' => ['chunk1@vendor.test', 'chunk2@vendor.test'],
    ]);

    $sharedPo = PurchaseOrderIssued::create([
        'purchase_order_no' => '5300099001',
        'item_no' => 10,
        'description' => 'MATERIAL CHUNK SHARED',
        'qty_po' => 10,
        'uoi' => 'EA',
        'vendor_id' => $vendor->vendor_number,
        'vendor_name' => $vendor->name,
        'material_type' => 'ZSP',
    ]);

    $do1 = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'DO-CHUNK-001',
        'received_date' => '2026-10-20',
        'physical_received_date' => '2026-10-20',
        'status' => 'GRS',
    ]);
    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $do1->id,
        'purchase_order_issued_id' => $sharedPo->id,
        'item_no' => 10,
        'quantity' => 5,
        'description' => 'MATERIAL CHUNK SHARED',
        'uoi' => 'EA',
        'material_type' => 'ZSP',
    ]);

    $do2 = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'DO-CHUNK-002',
        'received_date' => '2026-10-22',
        'physical_received_date' => '2026-10-22',
        'status' => 'GRS',
    ]);
    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $do2->id,
        'purchase_order_issued_id' => $sharedPo->id,
        'item_no' => 10,
        'quantity' => 5,
        'description' => 'MATERIAL CHUNK SHARED',
        'uoi' => 'EA',
        'material_type' => 'ZSP',
    ]);

    // Sibling eksisting dengan PIC lama ALEX yang harus disinkronkan ke RIZKI saat PO 5300099001 diimpor
    $existingSibling = InvoicingReceipt::create([
        'no_po' => '5300099001',
        'no_grs' => '5009900000',
        'jenis' => 'GRS',
        'pic_id' => $users['alex@receiving.com']->id,
        'status' => 'Menunggu Verifikasi',
    ]);

    $lines = [
        ' ,Tanggal Terima GRS,Jenis,No. GRS,No. RDTV,No. PO,PIC,Vendor,Deskripsi,Email,Tanggal Info GRS,,Vendor,PO,No. Invoice,No. DO,Faktur Pajak,Nama Barang,Quantity Penagihan,Quantity di PO,UOI,Sub Total (Exclude PPN),Sub Total (Include PPN),Tanggal terima & koreksi Invoice,Tanggal Kirim Kasir,Lama Pekerjaan,Keterangan',
    ];

    // Baris 1: PO 5300099001 dengan DO-CHUNK-001 (tanpa Faktur Pajak -> masuk incomplete_invoiced_rows urutan awal)
    $lines[] = '1,2026-10-21,Sparepart,5009900001,,5300099001,RIZKI,PT CHUNK TEST INDONESIA,MATERIAL CHUNK SHARED,,2026-10-22,,PT CHUNK TEST INDONESIA,5300099001,INV-CHUNK-1,DO-CHUNK-001,,MATERIAL CHUNK SHARED,5,10,EA,1000000,1110000,2026-10-23,2026-10-24,1,';

    // 220 PO unik di tengah untuk memaksa pemrosesan melintasi 3+ chunk (ukuran chunk 100)
    for ($i = 1; $i <= 220; $i++) {
        $poNo = (string) (5300080000 + $i);
        $grsNo = (string) (5008000000 + $i);
        $inv = $i === 150 ? 'INV-MID-150' : '';
        $lines[] = ($i + 1).",2026-10-21,Sparepart,{$grsNo},,{$poNo},EVA,PT VENDOR {$i},ITEM {$i},vendor{$i}@test.com,2026-10-22,,PT VENDOR {$i},{$poNo},{$inv},,,ITEM {$i},1,1,EA,100000,111000,,,,";
    }

    // Baris terakhir (baris 223): kembali ke PO 5300099001 dengan No. DO salah ketik agar fallback PO memilih DO-CHUNK-002 (bukan merebut DO-CHUNK-001)
    $lines[] = '222,2026-10-23,Sparepart,5009900002,,5300099001,RIZKI,PT CHUNK TEST INDONESIA,MATERIAL CHUNK SHARED,,2026-10-24,,PT CHUNK TEST INDONESIA,5300099001,INV-CHUNK-2,TYPO-DO-999,,MATERIAL CHUNK SHARED,5,10,EA,1000000,1110000,2026-10-25,2026-10-26,1,';

    $tmpPath = storage_path('framework/testing/chunked_monitoring_barang_'.Str::random(8).'.csv');
    if (! is_dir(dirname($tmpPath))) {
        mkdir(dirname($tmpPath), 0777, true);
    }
    file_put_contents($tmpPath, "\xEF\xBB\xBF".implode("\n", $lines));

    try {
        $service = app(MonitoringBarangImportService::class);
        expect($service->canHandleFile($tmpPath))->toBeTrue();

        $summary = $service->importFromFile($tmpPath);
    } finally {
        @unlink($tmpPath);
    }

    expect($summary['total_rows'])->toBe(222)
        ->and($summary['created'])->toBe(222)
        ->and($summary['updated'])->toBe(1) // sibling eksisting 5009900000
        ->and($summary['linked_do'])->toBe(2)
        ->and($summary['unmatched_pics'])->toBeEmpty();

    // Kedua baris PO 5300099001 tertaut ke DO masing-masing & mengambil email vendor dari preload ringan
    $firstShared = InvoicingReceipt::where('no_grs', '5009900001')->firstOrFail();
    $secondShared = InvoicingReceipt::where('no_grs', '5009900002')->firstOrFail();
    $existingSibling->refresh();

    expect($firstShared->delivery_order_receipt_id)->toBe($do1->id)
        ->and($secondShared->delivery_order_receipt_id)->toBe($do2->id)
        ->and($firstShared->vendor_id)->toBe($vendor->id)
        ->and($firstShared->email_vendor)->toBe('chunk1@vendor.test, chunk2@vendor.test')
        ->and($existingSibling->pic_id)->toBe($users['rizki@receiving.com']->id);

    // Pastikan incomplete_invoiced_rows tetap terurut menaik sesuai nomor baris asli CSV
    $incompleteRowNumbers = array_column($summary['incomplete_invoiced_rows'], 'row_number');
    expect($incompleteRowNumbers)->toBe([2, 152, 223]);
});

it('defaults Invoice Barang date filter to current month and syncs all tab badges with active table filters', function () {
    $users = seedMonitoringPicUsers();
    $actingUser = $users['alex@receiving.com'];

    $thisMonthDate = now()->startOfMonth()->addDays(2)->toDateString();
    $lastMonthDate = now()->subMonthNoOverflow()->startOfMonth()->addDays(2)->toDateString();

    // 3 record bulan ini (1 Menunggu Verifikasi milik Alex, 1 Terverifikasi bebas PIC, 1 Selesai milik Alex)
    $thisMonthWaiting = InvoicingReceipt::create([
        'jenis' => 'GRS',
        'no_po' => '5300091001',
        'tanggal_terima_grs' => $thisMonthDate,
        'pic_id' => $actingUser->id,
        'status' => 'Menunggu Verifikasi',
    ]);
    $thisMonthFreePool = InvoicingReceipt::create([
        'jenis' => 'GRS',
        'no_po' => '5300091002',
        'tanggal_terima_grs' => $thisMonthDate,
        'pic_id' => null,
        'status' => 'Terverifikasi',
    ]);
    $thisMonthSelesai = InvoicingReceipt::create([
        'jenis' => 'GRS',
        'no_po' => '5300091003',
        'tanggal_terima_grs' => $thisMonthDate,
        'pic_id' => $actingUser->id,
        'status' => 'Selesai',
    ]);

    // 2 record bulan lalu (tidak boleh ikut terhitung saat default bulan ini aktif)
    $lastMonthWaiting = InvoicingReceipt::create([
        'jenis' => 'GRS',
        'no_po' => '5300091901',
        'tanggal_terima_grs' => $lastMonthDate,
        'pic_id' => $actingUser->id,
        'status' => 'Menunggu Verifikasi',
    ]);
    $lastMonthCashier = InvoicingReceipt::create([
        'jenis' => 'GRS',
        'no_po' => '5300091902',
        'tanggal_terima_grs' => $lastMonthDate,
        'pic_id' => null,
        'status' => 'Terkirim Kasir',
    ]);

    $expectedDefaultRange = now()->startOfMonth()->format('d/m/Y').' - '.now()->endOfMonth()->format('d/m/Y');

    $component = Livewire::actingAs($actingUser)
        ->test(ListInvoicingReceipts::class)
        ->assertTableFilterExists('tanggal_terima_grs')
        ->assertCanSeeTableRecords([$thisMonthWaiting, $thisMonthFreePool, $thisMonthSelesai])
        ->assertCanNotSeeTableRecords([$lastMonthWaiting, $lastMonthCashier]);

    /** @var ListInvoicingReceipts $instance */
    $instance = $component->instance();

    expect($instance->tableFilters['tanggal_terima_grs']['tanggal_terima_grs'] ?? null)->toBe($expectedDefaultRange);

    // Badge setiap tab hanya menghitung data bulan ini (3 total, 1 tugas saya, 1 bebas PIC, 1 menunggu, 1 terverifikasi, 0 kasir, 1 selesai)
    $tabsThisMonth = $instance->getCachedTabs();
    expect($tabsThisMonth['all']->getBadge())->toBe('3')
        ->and($tabsThisMonth['my_tasks']->getBadge())->toBe('1')
        ->and($tabsThisMonth['free_pool']->getBadge())->toBe('1')
        ->and($tabsThisMonth['waiting_verification']->getBadge())->toBe('1')
        ->and($tabsThisMonth['verified']->getBadge())->toBe('1')
        ->and($tabsThisMonth['sent_cashier']->getBadge())->toBe('0')
        ->and($tabsThisMonth['selesai']->getBadge())->toBe('1');

    // Jika filter tanggal dihapus (kosong), seluruh 5 record terlihat dan seluruh badge tab langsung berubah mengikuti filter
    $component
        ->set('tableFilters.tanggal_terima_grs.tanggal_terima_grs', null)
        ->assertCanSeeTableRecords([$thisMonthWaiting, $thisMonthFreePool, $thisMonthSelesai, $lastMonthWaiting, $lastMonthCashier]);

    $tabsAllDates = $component->instance()->getCachedTabs();
    expect($tabsAllDates['all']->getBadge())->toBe('5')
        ->and($tabsAllDates['my_tasks']->getBadge())->toBe('2')
        ->and($tabsAllDates['free_pool']->getBadge())->toBe('2')
        ->and($tabsAllDates['waiting_verification']->getBadge())->toBe('2')
        ->and($tabsAllDates['verified']->getBadge())->toBe('1')
        ->and($tabsAllDates['sent_cashier']->getBadge())->toBe('1')
        ->and($tabsAllDates['selesai']->getBadge())->toBe('1');

    // Jika filter tanggal diubah ke bulan lalu, hanya 2 record bulan lalu yang terlihat dan terhitung di badge tab
    $lastMonthRange = now()->subMonthNoOverflow()->startOfMonth()->format('d/m/Y').' - '.now()->subMonthNoOverflow()->endOfMonth()->format('d/m/Y');
    $component
        ->set('tableFilters.tanggal_terima_grs.tanggal_terima_grs', $lastMonthRange)
        ->assertCanSeeTableRecords([$lastMonthWaiting, $lastMonthCashier])
        ->assertCanNotSeeTableRecords([$thisMonthWaiting, $thisMonthFreePool, $thisMonthSelesai]);

    $tabsLastMonth = $component->instance()->getCachedTabs();
    expect($tabsLastMonth['all']->getBadge())->toBe('2')
        ->and($tabsLastMonth['my_tasks']->getBadge())->toBe('1')
        ->and($tabsLastMonth['free_pool']->getBadge())->toBe('1')
        ->and($tabsLastMonth['waiting_verification']->getBadge())->toBe('1')
        ->and($tabsLastMonth['verified']->getBadge())->toBe('0')
        ->and($tabsLastMonth['sent_cashier']->getBadge())->toBe('1')
        ->and($tabsLastMonth['selesai']->getBadge())->toBe('0');
});

it('automatically opens Tugas Saya tab by default when accessed by Staff Invoice role, and Semua Dokumen for other roles', function () {
    $users = seedMonitoringPicUsers();
    $staffUser = $users['alex@receiving.com'];
    $otherUser = $users['camel@receiving.com'];

    $staffRole = Role::firstOrCreate(['name' => 'Staff Invoice', 'guard_name' => 'web']);
    $adminRole = Role::firstOrCreate(['name' => 'Administrator', 'guard_name' => 'web']);

    $staffUser->assignRole($staffRole);
    $otherUser->assignRole($adminRole);

    $thisMonthDate = now()->startOfMonth()->addDays(2)->toDateString();

    $ownTask = InvoicingReceipt::create([
        'jenis' => 'GRS',
        'no_po' => '5300092001',
        'tanggal_terima_grs' => $thisMonthDate,
        'pic_id' => $staffUser->id,
        'status' => 'Menunggu Verifikasi',
    ]);
    $otherPicTask = InvoicingReceipt::create([
        'jenis' => 'GRS',
        'no_po' => '5300092002',
        'tanggal_terima_grs' => $thisMonthDate,
        'pic_id' => $otherUser->id,
        'status' => 'Menunggu Verifikasi',
    ]);

    // 1. User dengan role "Staff Invoice" otomatis masuk ke tab "my_tasks" (Tugas Saya)
    $staffComponent = Livewire::actingAs($staffUser)
        ->test(ListInvoicingReceipts::class)
        ->assertSet('activeTab', 'my_tasks')
        ->assertCanSeeTableRecords([$ownTask])
        ->assertCanNotSeeTableRecords([$otherPicTask]);

    expect($staffComponent->instance()->activeTab)->toBe('my_tasks');

    // 2. User dengan role selain "Staff Invoice" tetap default ke tab "all" (Semua Dokumen)
    $adminComponent = Livewire::actingAs($otherUser)
        ->test(ListInvoicingReceipts::class)
        ->assertSet('activeTab', 'all')
        ->assertCanSeeTableRecords([$ownTask, $otherPicTask]);

    expect($adminComponent->instance()->activeTab)->toBe('all');
});

it('handles RFC 4180 trailing backslashes, CRLF multiline GRS matching, and Indonesian single-dot thousands cleanly', function () {
    seedMonitoringPicUsers();

    // Pre-existing record with Windows CRLF multiline no_grs
    $existingMultiline = InvoicingReceipt::create([
        'jenis' => 'GRS',
        'no_po' => '5300065202',
        'no_grs' => "5007737579\r\n5007737581",
        'status' => 'Menunggu Verifikasi',
    ]);

    $csv = implode("\n", [
        ' ,Tanggal Terima GRS,Jenis,No. GRS,No. RDTV,No. PO,,PIC,PADI,Vendor,Deskripsi,Email,Tanggal Info GRS,,Vendor,PO,No. Invoice, No. DO ,Faktur Pajak,Nama Barang,Quantity Penagihan,Quantity di PO,UOI, Sub Total (Exclude PPN), Sub Total (Include PPN),Tanggal terima & koreksi Invoice,Tanggal Kirim Kasir,Lama Pekerjaan,Keterangan',
        '1,23 Mei 2026,Karung,5007284204,,5000008380,,RIZKI,,PT Perkebunan Nusantara I,"TUBE END FACER 5/8"" F751R-2\\",vendor@test.com,25 Mei 2026,,PT Perkebunan Nusantara I,5000008380,INV-920,DO-01,03002600203458032,"TUBE END FACER 5/8"" F751R-2\\",70.400,70.400,EA, Rp 920.000 , Rp 1.021.200 ,15 Juni 2026,17 Juni 2026,2,',
        "2,17 November 2026,Sparepart,\"5007737579\n5007737581\",,5300065202,,EVA,,PT MULTI GRS,VALVE,eva@vendor.com,18 November 2026,,PT MULTI GRS,5300065202,INV-MULTI,DO-02,03002600999999999,VALVE,2.500,2.500,EA, Rp 570.000 , Rp 632.700 ,20 November 2026,21 November 2026,1,",
    ]);

    $summary = app(MonitoringBarangImportService::class)->importFromString($csv);

    expect($summary['created'])->toBe(1)
        ->and($summary['updated'])->toBe(1)
        ->and(InvoicingReceipt::count())->toBe(2);

    $row1 = InvoicingReceipt::where('no_grs', '5007284204')->firstOrFail();
    expect($row1->no_po)->toBe('5000008380')
        ->and($row1->kategori_barang)->toBe('Karung')
        ->and((float) $row1->qty_penagihan)->toBe(70400.0)
        ->and((float) $row1->qty_po)->toBe(70400.0)
        ->and((float) $row1->subtotal_exclude_ppn)->toBe(920000.0)
        ->and((float) $row1->subtotal_include_ppn)->toBe(1021200.0);

    $existingMultiline->refresh();
    expect($existingMultiline->no_invoice)->toBe('INV-MULTI')
        ->and($existingMultiline->status)->toBe('Selesai')
        ->and((float) $existingMultiline->qty_penagihan)->toBe(2500.0)
        ->and((float) $existingMultiline->subtotal_exclude_ppn)->toBe(570000.0)
        ->and((float) $existingMultiline->subtotal_include_ppn)->toBe(632700.0);
});

it('falls back to PurchaseOrderIssued material descriptions when BARANG_ CSV descriptions are empty, dash, or spreadsheet errors', function () {
    seedMonitoringPicUsers();

    // 1. PO 1 item: 5300066268 (Deskripsi & Nama Barang benar-benar kosong di CSV)
    $poSingle = PurchaseOrderIssued::create([
        'purchase_order_no' => '5300066268',
        'item_no' => 10,
        'material_type' => 'ZSP',
        'description' => 'MECHANICAL SEAL PUMP P-101A',
        'qty_po' => 4,
        'uoi' => 'SET',
        'vendor_name' => 'PT SINGLE PO',
    ]);

    // 2. PO multi-item (3 item): 5300067443 (Deskripsi "-" dan Nama Barang "#N/A" di CSV, tanpa qty)
    $poMulti1 = PurchaseOrderIssued::create([
        'purchase_order_no' => '5300067443',
        'item_no' => 10,
        'material_type' => 'ZSP',
        'description' => 'BEARING BALL 6308-2Z SKF',
        'qty_po' => 10,
        'uoi' => 'EA',
        'vendor_name' => 'PT MULTI PO',
    ]);
    $poMulti2 = PurchaseOrderIssued::create([
        'purchase_order_no' => '5300067443',
        'item_no' => 20,
        'material_type' => 'ZSP',
        'description' => 'OIL SEAL VITON 45X65X10',
        'qty_po' => 5,
        'uoi' => 'EA',
        'vendor_name' => 'PT MULTI PO',
    ]);
    $poMulti3 = PurchaseOrderIssued::create([
        'purchase_order_no' => '5300067443',
        'item_no' => 30,
        'material_type' => 'ZSP',
        'description' => 'GASKET SPIRAL WOUND 4 INCH',
        'qty_po' => 2,
        'uoi' => 'EA',
        'vendor_name' => 'PT MULTI PO',
    ]);

    // 3. PO multi-item dengan baris CSV lump-sum (punya No. Invoice & Qty Penagihan = 2, tapi deskripsi kosong)
    PurchaseOrderIssued::create([
        'purchase_order_no' => '5300066606',
        'item_no' => 10,
        'material_type' => 'ZSP',
        'description' => 'VALVE GLOBE 2 INCH ANSI 300',
        'qty_po' => 1,
        'uoi' => 'EA',
        'vendor_name' => 'PT LUMP SUM',
    ]);
    PurchaseOrderIssued::create([
        'purchase_order_no' => '5300066606',
        'item_no' => 20,
        'material_type' => 'ZSP',
        'description' => 'STUD BOLT B7 3/4 X 120MM',
        'qty_po' => 1,
        'uoi' => 'SET',
        'vendor_name' => 'PT LUMP SUM',
    ]);

    // 4. PO yang deskripsi CSV-nya SUDAH terisi -> deskripsi CSV harus dipertahankan
    PurchaseOrderIssued::create([
        'purchase_order_no' => '5300066999',
        'item_no' => 10,
        'material_type' => 'ZSP',
        'description' => 'DESKRIPSI MASTER PO TERBIT',
        'qty_po' => 1,
        'uoi' => 'EA',
        'vendor_name' => 'PT EXPLICIT CSV',
    ]);

    // 5. Record eksisting yang sebelumnya sempat tersimpan dengan deskripsi "-" (sebelum PO Terbit diunggah)
    $existingPlaceholder = InvoicingReceipt::create([
        'jenis' => 'GRS',
        'no_grs' => '5007769599',
        'no_po' => '5000009408',
        'vendor_name' => 'PT KARUNG EKSISTING',
        'deskripsi' => '-',
        'nama_barang' => '-',
        'status' => 'Menunggu Verifikasi',
    ]);
    PurchaseOrderIssued::create([
        'purchase_order_no' => '5000009408',
        'item_no' => 10,
        'material_type' => 'ZPM',
        'description' => 'KARUNG UREA 50KG LAMINASI',
        'qty_po' => 5000,
        'uoi' => 'PCS',
        'vendor_name' => 'PT KARUNG EKSISTING',
    ]);

    $csv = <<<'CSV'
 ,Tanggal Terima GRS,Jenis,No. GRS,No. RDTV,No. PO,PIC,Vendor,Deskripsi,Email,Tanggal Info GRS,,Vendor,PO,No. Invoice,No. DO,Faktur Pajak,Nama Barang,Quantity Penagihan,Quantity di PO,UOI,Sub Total (Exclude PPN),Sub Total (Include PPN),Tanggal terima & koreksi Invoice,Tanggal Kirim Kasir,Lama Pekerjaan,Keterangan
1,29 November 2026,Sparepart,5007769501,,5300066268,ALEX,PT SINGLE PO,,vendor1@test.com,30 November 2026,,PT SINGLE PO,5300066268,,,,,,,,,,,,,
2,29 November 2026,Sparepart,5007769502,,5300067443,EVA,PT MULTI PO,-,vendor2@test.com,30 November 2026,,PT MULTI PO,5300067443,,,,#N/A,,,,,,,,,
3,29 November 2026,Sparepart,5007769563,,5300066606,NAFISA,PT LUMP SUM,,vendor3@test.com,30 November 2026,,PT LUMP SUM,5300066606,SN26110338,3337,03002600111111111,,2,,EA,5000000,5550000,30 November 2026,30 November 2026,0,
4,29 November 2026,Sparepart,5007769504,,5300066999,RIZKI,PT EXPLICIT CSV,DESKRIPSI KHUSUS DARI CSV,vendor4@test.com,30 November 2026,,PT EXPLICIT CSV,5300066999,,,,DESKRIPSI KHUSUS DARI CSV,,,,,,,,,
5,29 November 2026,Karung,5007769599,,5000009408,CAMEL,PT KARUNG EKSISTING,-,vendor5@test.com,30 November 2026,,PT KARUNG EKSISTING,5000009408,,,,-,,,,,,,,,
CSV;

    $service = app(MonitoringBarangImportService::class);
    $summary = $service->importFromString($csv);

    expect($summary['created'])->toBe(4)
        ->and($summary['updated'])->toBe(1)
        ->and($summary['po_description_fallback_count'])->toBe(4);

    // 1. Single-item PO fallback
    $single = InvoicingReceipt::with('items')->where('no_grs', '5007769501')->firstOrFail();
    expect($single->deskripsi)->toBe('MECHANICAL SEAL PUMP P-101A')
        ->and($single->nama_barang)->toBe('MECHANICAL SEAL PUMP P-101A')
        ->and($single->purchase_order_issued_id)->toBe($poSingle->id)
        ->and($single->uoi)->toBe('SET')
        ->and($single->items)->toHaveCount(1)
        ->and($single->items->first()->nama_barang)->toBe('MECHANICAL SEAL PUMP P-101A')
        ->and($single->items->first()->purchase_order_issued_id)->toBe($poSingle->id);

    // 2. Multi-item PO fallback (semua 3 item terisi + format bernomor)
    $multi = InvoicingReceipt::with('items')->where('no_grs', '5007769502')->firstOrFail();
    expect($multi->deskripsi)->toBe("1. BEARING BALL 6308-2Z SKF\n2. OIL SEAL VITON 45X65X10\n3. GASKET SPIRAL WOUND 4 INCH")
        ->and($multi->nama_barang)->toBe('BEARING BALL 6308-2Z SKF, OIL SEAL VITON 45X65X10, GASKET SPIRAL WOUND 4 INCH')
        ->and($multi->items)->toHaveCount(3);

    $multiItems = $multi->items->sortBy('item_no')->values();
    expect($multiItems[0]->purchase_order_issued_id)->toBe($poMulti1->id)
        ->and($multiItems[0]->nama_barang)->toBe('BEARING BALL 6308-2Z SKF')
        ->and((float) $multiItems[0]->qty_po)->toBe(10.0)
        ->and($multiItems[1]->purchase_order_issued_id)->toBe($poMulti2->id)
        ->and($multiItems[1]->nama_barang)->toBe('OIL SEAL VITON 45X65X10')
        ->and((float) $multiItems[1]->qty_po)->toBe(5.0)
        ->and($multiItems[2]->purchase_order_issued_id)->toBe($poMulti3->id)
        ->and($multiItems[2]->nama_barang)->toBe('GASKET SPIRAL WOUND 4 INCH')
        ->and((float) $multiItems[2]->qty_po)->toBe(2.0);

    // 3. Baris lump-sum dengan qty_penagihan = 2 tetap menjaga qty_penagihan = 2 sambil mengambil deskripsi dari PO Terbit
    $lumpSum = InvoicingReceipt::with('items')->where('no_grs', '5007769563')->firstOrFail();
    expect($lumpSum->deskripsi)->toBe("1. VALVE GLOBE 2 INCH ANSI 300\n2. STUD BOLT B7 3/4 X 120MM")
        ->and($lumpSum->nama_barang)->toBe('VALVE GLOBE 2 INCH ANSI 300, STUD BOLT B7 3/4 X 120MM')
        ->and((float) $lumpSum->qty_penagihan)->toBe(2.0)
        ->and($lumpSum->no_invoice)->toBe('SN26110338')
        ->and($lumpSum->items)->toHaveCount(1)
        ->and((float) $lumpSum->items->first()->qty_penagihan)->toBe(2.0)
        ->and($lumpSum->items->first()->nama_barang)->toBe('VALVE GLOBE 2 INCH ANSI 300, STUD BOLT B7 3/4 X 120MM');

    // 4. Baris dengan deskripsi eksplisit dari CSV tidak ditimpa oleh PO Terbit
    $explicit = InvoicingReceipt::where('no_grs', '5007769504')->firstOrFail();
    expect($explicit->deskripsi)->toBe('DESKRIPSI KHUSUS DARI CSV')
        ->and($explicit->nama_barang)->toBe('DESKRIPSI KHUSUS DARI CSV');

    // 5. Record eksisting dengan placeholder "-" ter-backfill dari PO Terbit
    $existingPlaceholder->refresh();
    expect($existingPlaceholder->deskripsi)->toBe('KARUNG UREA 50KG LAMINASI')
        ->and($existingPlaceholder->nama_barang)->toBe('KARUNG UREA 50KG LAMINASI');

    // 6. Re-import ulang CSV yang sama harus idempoten (unchanged, tanpa duplikasi item)
    $summary2 = $service->importFromString($csv);
    expect($summary2['created'])->toBe(0)
        ->and($summary2['updated'])->toBe(0)
        ->and($summary2['unchanged'])->toBe(5)
        ->and($summary2['po_description_fallback_count'])->toBe(0)
        ->and($multi->items()->count())->toBe(3);
});

it('matches existing single-GRS uploaded receipt when later BARANG_ CSV imports multiline No. GRS on the same PO without duplicating', function () {
    $users = seedMonitoringPicUsers();

    // Receipt sudah dibuat lebih dulu lewat Upload Gabungan dengan No. GRS tunggal & berkas verifikasi
    $existingUploaded = InvoicingReceipt::create([
        'jenis' => 'GRS',
        'no_po' => '5300069101',
        'no_grs' => '5007779101',
        'pic_id' => $users['alex@receiving.com']->id,
        'dokumen_verifikasi_grs' => 'verifikasi-grs/existing-verif.pdf',
        'status' => 'Terverifikasi',
    ]);

    $csv = <<<'CSV'
 ,Tanggal Terima GRS,Jenis,No. GRS,No. RDTV,No. PO,PIC,Vendor,Deskripsi,Email,Tanggal Info GRS,,Vendor,PO,No. Invoice,No. DO,Faktur Pajak,Nama Barang,Quantity Penagihan,Quantity di PO,UOI,Sub Total (Exclude PPN),Sub Total (Include PPN),Tanggal terima & koreksi Invoice,Tanggal Kirim Kasir,Lama Pekerjaan,Keterangan
1,2 Desember 2026,Sparepart,"5007779101
5007779102",,5300069101,NAFISA,PT REVERSE ORDER,SEAL KIT,vendor@reverse.test,2 Desember 2026,,PT REVERSE ORDER,5300069101,,,,SEAL KIT,,,,,,,,,
CSV;

    $summary = app(MonitoringBarangImportService::class)->importFromString($csv);

    expect($summary['created'])->toBe(0)
        ->and($summary['updated'])->toBe(1)
        ->and(InvoicingReceipt::where('no_po', '5300069101')->count())->toBe(1);

    $existingUploaded->refresh();
    expect($existingUploaded->dokumen_verifikasi_grs)->toBe('verifikasi-grs/existing-verif.pdf')
        ->and($existingUploaded->status)->toBe('Terverifikasi')
        ->and($existingUploaded->pic_id)->toBe($users['nafisa@receiving.com']->id);
});
