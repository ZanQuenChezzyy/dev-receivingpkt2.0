<?php

use App\Models\DeliveryOrderReceipt;
use App\Models\DeliveryOrderReceiptDetail;
use App\Models\GrsRdtv;
use App\Models\GrsRdtvItem;
use App\Models\InvoicingReceipt;
use App\Models\PurchaseOrderIssued;
use App\Models\QcHistory;
use App\Models\User;
use App\Models\Vendor;
use App\Services\GrsRdtvProcessingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema as DbSchema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

function makeAutoMatchPdf(string $filename, string $text): UploadedFile
{
    $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    $stream = "BT /F1 12 Tf 40 720 Td ({$escaped}) Tj ET";
    $len = strlen($stream);

    $pdf = "%PDF-1.4\n"
        ."1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
        ."2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
        ."3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n"
        ."4 0 obj << /Length {$len} >> stream\n{$stream}\nendstream endobj\n"
        ."5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n"
        ."%%EOF\n";

    return UploadedFile::fake()->createWithContent($filename, $pdf);
}

beforeEach(function (): void {
    Storage::fake('public');
    Storage::fake('local');

    if (! DbSchema::hasTable('users')) {
        DbSchema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('npk')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('permissions')) {
        $permissionMigration = include database_path('migrations/2026_05_15_101350_create_permission_tables.php');
        $permissionMigration->up();
    }

    Role::firstOrCreate(['name' => 'Developer', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Staff Invoice', 'guard_name' => 'web']);

    if (! DbSchema::hasTable('settings')) {
        DbSchema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('pic_material_assignments')) {
        DbSchema::create('pic_material_assignments', function (Blueprint $table): void {
            $table->id();
            $table->string('material_type')->unique();
            $table->string('assignment_mode')->default('free_pool');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('notes')->nullable();
            $table->json('conditional_rules')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('pic_material_assignment_user')) {
        DbSchema::create('pic_material_assignment_user', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pic_material_assignment_id');
            $table->unsignedBigInteger('user_id');
        });
    }

    if (! DbSchema::hasTable('vendors')) {
        DbSchema::create('vendors', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('vendor_number')->nullable();
            $table->text('email')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('location_receivings')) {
        DbSchema::create('location_receivings', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('purchase_order_issueds')) {
        DbSchema::create('purchase_order_issueds', function (Blueprint $table): void {
            $table->id();
            $table->string('purchase_order_and_item')->nullable();
            $table->string('purchase_order_no')->unique();
            $table->integer('item_no')->default(10);
            $table->string('material_type')->nullable();
            $table->string('mrp_type')->default('ND');
            $table->string('material_code')->nullable();
            $table->text('description')->nullable();
            $table->decimal('qty_po', 15, 4)->nullable();
            $table->string('uoi', 20)->nullable();
            $table->decimal('net_price', 18, 4)->default(0);
            $table->decimal('total_amount_in_lc', 18, 2)->nullable();
            $table->string('vendor_id')->nullable();
            $table->string('vendor_name')->nullable();
            $table->date('date_create')->nullable();
            $table->date('delivery_date_po')->nullable();
            $table->string('currency', 5)->default('IDR');
            $table->string('requisitioner')->default('RECEIVING');
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('delivery_order_receipts')) {
        DbSchema::create('delivery_order_receipts', function (Blueprint $table): void {
            $table->id();
            $table->string('delivery_order_no', 50)->nullable();
            $table->date('received_date')->nullable();
            $table->date('physical_received_date')->nullable();
            $table->foreignId('received_by')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->string('source_type', 20)->nullable();
            $table->string('stage', 100)->nullable();
            $table->string('document_code', 100)->nullable()->unique();
            $table->string('status', 50)->default('Diterima');
            $table->dateTime('post_103')->nullable();
            $table->string('qr_103_code', 100)->nullable();
            $table->string('delay_reason')->nullable();
            $table->text('delay_notes')->nullable();
            $table->string('receipt_mode', 30)->default('Standard');
            $table->boolean('is_physically_received')->default(false);
            $table->string('current_location')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('delivery_order_receipt_details')) {
        DbSchema::create('delivery_order_receipt_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_order_receipt_id');
            $table->foreignId('purchase_order_issued_id')->nullable();
            $table->integer('item_no')->default(10);
            $table->string('material_code')->nullable();
            $table->text('description')->nullable();
            $table->decimal('quantity', 15, 4)->nullable();
            $table->string('uoi', 20)->nullable();
            $table->string('mrp_type')->nullable();
            $table->string('material_type')->nullable();
            $table->decimal('total_amount_snapshot', 18, 2)->nullable();
            $table->foreignId('location_id')->nullable();
            $table->boolean('is_different_location')->default(false);
            $table->boolean('is_qty_tolerance')->default(false);
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('delivery_order_receipt_delay_logs')) {
        DbSchema::create('delivery_order_receipt_delay_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_order_receipt_id');
            $table->string('delay_reason')->nullable();
            $table->text('delay_notes')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('delivery_order_receipt_termins')) {
        DbSchema::create('delivery_order_receipt_termins', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_order_receipt_id');
            $table->integer('termin_number')->default(1);
            $table->string('status')->default('Draft');
            $table->dateTime('post_103')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('qc_histories')) {
        DbSchema::create('qc_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_order_receipt_id');
            $table->string('status');
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('grs_rdtvs')) {
        DbSchema::create('grs_rdtvs', function (Blueprint $table): void {
            $table->id();
            $table->date('transaction_date')->nullable();
            $table->string('category')->default('GRS');
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('grs_rdtv_items')) {
        DbSchema::create('grs_rdtv_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('grs_rdtv_id')->nullable();
            $table->foreignId('delivery_order_receipt_id')->nullable();
            $table->string('document_code')->nullable();
            $table->string('file_path')->nullable();
            $table->string('status')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('invoicing_receipts')) {
        DbSchema::create('invoicing_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('grs_rdtv_item_id')->nullable();
            $table->foreignId('delivery_order_receipt_id')->nullable();
            $table->foreignId('purchase_order_issued_id')->nullable();
            $table->foreignId('vendor_id')->nullable();
            $table->foreignId('pic_id')->nullable();
            $table->date('tanggal_terima_grs')->nullable();
            $table->date('delivery_date')->nullable();
            $table->date('tanggal_penerimaan')->nullable();
            $table->date('tanggal_po')->nullable();
            $table->string('jenis')->default('GRS');
            $table->string('kategori_barang')->default('Barang');
            $table->string('no_grs')->nullable();
            $table->string('no_rdtv')->nullable();
            $table->string('no_po')->default('-');
            $table->string('no_do')->nullable();
            $table->string('padi')->nullable();
            $table->string('material_type')->nullable();
            $table->string('vendor_name')->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('email_vendor')->nullable();
            $table->date('tanggal_info_grs')->nullable();
            $table->string('no_invoice')->nullable();
            $table->date('tanggal_invoice')->nullable();
            $table->string('faktur_pajak')->nullable();
            $table->date('tanggal_faktur_pajak')->nullable();
            $table->text('nama_barang')->nullable();
            $table->decimal('qty_penagihan', 15, 4)->nullable();
            $table->decimal('qty_po', 15, 4)->nullable();
            $table->string('uoi', 20)->nullable();
            $table->decimal('subtotal_exclude_ppn', 18, 2)->nullable();
            $table->decimal('subtotal_include_ppn', 18, 2)->nullable();
            $table->date('tanggal_terima_koreksi_invoice')->nullable();
            $table->date('tanggal_kirim_kasir')->nullable();
            $table->integer('lama_pekerjaan')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('dokumen_grs')->nullable();
            $table->string('dokumen_verifikasi_grs')->nullable();
            $table->string('dokumen_invoice')->nullable();
            $table->string('dokumen_kelengkapan')->nullable();
            $table->string('status')->default('Menunggu Verifikasi');
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('invoicing_receipt_items')) {
        DbSchema::create('invoicing_receipt_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoicing_receipt_id')->constrained('invoicing_receipts')->cascadeOnDelete();
            $table->string('no_grs')->nullable();
            $table->string('no_do')->nullable();
            $table->string('nama_barang')->nullable();
            $table->timestamps();
        });
    }

    if (! DbSchema::hasTable('invoicing_email_logs')) {
        $logMigration = include database_path('migrations/2026_11_23_012849_create_invoicing_email_logs_table.php');
        $logMigration->up();
    }

    config([
        'services.zimbra.enabled' => false,
    ]);
    Http::fake();
});

function createAutoMatchDoFixture(
    string $docCode,
    string $poNo,
    string $doNo,
    string $receivedDate = '2026-12-10',
    ?string $qr103Code = null,
    string $vendorName = 'CV Karya Teknik Utama',
    string $description = 'KUNCI PUKUL KUNINGAN 24 MM',
    ?string $materialCode = null,
    bool $withQcKembali = true,
): array {
    $vendor = Vendor::firstOrCreate(
        ['name' => $vendorName],
        ['vendor_number' => 'V-'.substr($poNo, -4), 'email' => 'vendor@'.strtolower(substr($poNo, -4)).'.test'],
    );

    $po = PurchaseOrderIssued::firstOrCreate(
        ['purchase_order_no' => $poNo],
        [
            'material_type' => 'STOK',
            'material_code' => $materialCode,
            'description' => $description,
            'qty_po' => 2,
            'uoi' => 'EA',
            'total_amount_in_lc' => 80880000,
            'vendor_id' => $vendor->vendor_number,
            'vendor_name' => $vendor->name,
        ],
    );

    $do = DeliveryOrderReceipt::create([
        'delivery_order_no' => $doNo,
        'received_date' => $receivedDate,
        'document_code' => $docCode,
        'status' => 'Diterima',
        'post_103' => now(),
        'qr_103_code' => $qr103Code,
    ]);

    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $do->id,
        'purchase_order_issued_id' => $po->id,
        'material_code' => $materialCode,
        'description' => $description,
        'quantity' => 2,
        'uoi' => 'EA',
        'material_type' => 'STOK',
        'total_amount_snapshot' => 80880000,
    ]);

    if ($withQcKembali) {
        QcHistory::create([
            'delivery_order_receipt_id' => $do->id,
            'status' => 'Kembali',
        ]);
    }

    return compact('vendor', 'po', 'do');
}

test('standard upload auto-matches and auto-renames when filename is not found (case 5300067646)', function (): void {
    $fixture = createAutoMatchDoFixture(
        docCode: '5300067646-08-67646-10122026',
        poNo: '5300067646',
        doNo: '67646',
        receivedDate: '2026-12-10',
        qr103Code: '50078054712026',
    );

    $file = makeAutoMatchPdf(
        '5300067646-02-67746-10122026.pdf',
        'GOODS RECEIPT SLIP No Release GR : 5007815926 No PO : 5300067646 Tanggal PO : 11.11.2026 Tanggal Penerimaan : 10.12.2026 Tanggal Release GR : 15.12.2026 No. Surat Jalan : 67646 Total : 80.880.000'
    );

    $service = app(GrsRdtvProcessingService::class);
    $validation = $service->validateUploads('GRS', [$file]);

    expect($validation['has_errors'])->toBeFalse()
        ->and($validation['auto_renamed'])->toHaveCount(1)
        ->and($validation['auto_renamed'][0]['original'])->toBe('5300067646-02-67746-10122026')
        ->and($validation['auto_renamed'][0]['resolved'])->toBe('5300067646-08-67646-10122026');

    $batch = GrsRdtv::create(['transaction_date' => '2026-12-17', 'category' => 'GRS']);
    $summary = $service->processUploads($batch, $validation['uploaded_files']);

    expect($summary['matched'])->toBe(['5300067646-08-67646-10122026'])
        ->and($summary['not_found'])->toBe([])
        ->and($summary['auto_renamed'])->toHaveCount(1);

    $item = GrsRdtvItem::firstOrFail();
    expect($item->delivery_order_receipt_id)->toBe($fixture['do']->id)
        ->and($item->document_code)->toBe('5300067646-08-67646-10122026')
        ->and($item->status)->toBe('Matched')
        ->and($item->file_path)->toStartWith('grs-rdtv-docs/5300067646-08-67646-10122026__');

    Storage::disk('public')->assertExists($item->file_path);

    expect($fixture['do']->fresh()->status)->toBe('GRS');

    $receipt = InvoicingReceipt::firstOrFail();
    expect($receipt->delivery_order_receipt_id)->toBe($fixture['do']->id)
        ->and($receipt->no_po)->toBe('5300067646')
        ->and($receipt->no_grs)->toBe('5007815926');
});

test('standard and combined upload redirect mismatched filename pointing to wrong DO (5300067746 -> 5300067646)', function (): void {
    $user = User::create([
        'name' => 'Staff Redirect',
        'email' => 'redirect_staff@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    $do1 = createAutoMatchDoFixture(
        docCode: '5300067646-08-67646-10122026',
        poNo: '5300067646',
        doNo: '67646',
        receivedDate: '2026-12-10',
        qr103Code: '50078054712026',
        vendorName: 'CV Karya Teknik Utama',
    );

    $do2 = createAutoMatchDoFixture(
        docCode: '5300067746-02-67746-10122026',
        poNo: '5300067746',
        doNo: '67746',
        receivedDate: '2026-12-10',
        qr103Code: '50078055372026',
        vendorName: 'RASI GEMILANG',
    );

    $slip = makeAutoMatchPdf(
        '5300067746-02-67746-10122026.pdf',
        'GOODS RECEIPT SLIP No Release GR : 5007815926 No PO : 5300067646 Tanggal PO : 11.11.2026 Tanggal Penerimaan : 10.12.2026 Tanggal Release GR : 15.12.2026 No. Surat Jalan : 67646 Total : 80.880.000'
    );

    // 1. Inspect endpoint auto-renames and fills data from DO #1, NOT DO #2
    $inspectRes = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.inspect'), [
        'file' => $slip,
        'original_name' => '5300067746-02-67746-10122026.pdf',
    ]);

    $inspectRes->assertOk()
        ->assertJsonPath('data.document_code', '5300067646-08-67646-10122026')
        ->assertJsonPath('data.original_document_code', '5300067746-02-67746-10122026')
        ->assertJsonPath('data.was_auto_renamed', true)
        ->assertJsonPath('data.no_po', '5300067646')
        ->assertJsonPath('data.no_do', '67646');

    // 2. Precheck endpoint resolves to DO #1 and does NOT auto_create_do
    $precheckRes = $this->actingAs($user)->postJson(route('filament.admin.grs-rdtv.combined_upload.precheck'), [
        'transaction_date' => '2026-12-17',
        'rows' => [[
            'row_id' => 'row_redirect',
            'mode' => 'slip_only',
            'jenis' => 'GRS',
            'document_code' => '5300067746-02-67746-10122026',
            'no_grs' => '5007815926',
            'no_po' => '5300067646',
            'no_do' => '67646',
            'tanggal_penerimaan' => '2026-12-10',
        ]],
    ]);

    $precheckRes->assertOk()
        ->assertJsonPath('results.0.status', 'ready')
        ->assertJsonPath('results.0.was_auto_renamed', true)
        ->assertJsonPath('results.0.resolved_document_code', '5300067646-08-67646-10122026')
        ->assertJsonPath('results.0.will_auto_create_do', false);

    // 3. Commit endpoint links to DO #1, leaves DO #2 untouched, creates NO duplicate DO
    $commitRes = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'slip_only',
        'jenis' => 'GRS',
        'transaction_date' => '2026-12-17',
        'send_email' => '0',
        'no_grs' => '5007815926',
        'no_po' => '5300067646',
        'no_do' => '67646',
        'slip_file' => makeAutoMatchPdf(
            '5300067746-02-67746-10122026.pdf',
            'GOODS RECEIPT SLIP No Release GR : 5007815926 No PO : 5300067646 Tanggal Penerimaan : 10.12.2026 No. Surat Jalan : 67646'
        ),
    ]);

    $commitRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('was_auto_renamed', true)
        ->assertJsonPath('original_document_code', '5300067746-02-67746-10122026')
        ->assertJsonPath('resolved_document_code', '5300067646-08-67646-10122026');

    expect(DeliveryOrderReceipt::count())->toBe(2)
        ->and($do1['do']->fresh()->status)->toBe('GRS')
        ->and($do2['do']->fresh()->status)->toBe('Kembali dari ISTEK');

    $item = GrsRdtvItem::firstOrFail();
    expect($item->delivery_order_receipt_id)->toBe($do1['do']->id)
        ->and($item->document_code)->toBe('5300067646-08-67646-10122026')
        ->and($item->file_path)->toStartWith('grs-rdtv-docs/5300067646-08-67646-10122026__');
});

test('GR 103 matching resolves exact DO even with 4-digit year suffix on qr_103_code and arbitrary filename', function (): void {
    $user = User::create([
        'name' => 'Staff GR103',
        'email' => 'gr103@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    $po = PurchaseOrderIssued::create([
        'purchase_order_no' => '5300068888',
        'material_type' => 'STOK',
        'description' => 'ITEM PARTIAL',
        'qty_po' => 10,
        'uoi' => 'EA',
        'vendor_name' => 'CV Mitra',
    ]);

    $doA = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'SJ-SAME',
        'received_date' => '2026-12-10',
        'document_code' => '5300068888-01-SJSAME-10122026',
        'status' => 'Diterima',
        'post_103' => now(),
        'qr_103_code' => '50078054712026',
    ]);
    $doB = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'SJ-SAME',
        'received_date' => '2026-12-10',
        'document_code' => '5300068888-02-SJSAME-10122026',
        'status' => 'Diterima',
        'post_103' => now(),
        'qr_103_code' => '50078099992026',
    ]);

    foreach ([$doA, $doB] as $d) {
        DeliveryOrderReceiptDetail::create([
            'delivery_order_receipt_id' => $d->id,
            'purchase_order_issued_id' => $po->id,
            'description' => 'ITEM PARTIAL',
            'quantity' => 5,
            'uoi' => 'EA',
            'material_type' => 'STOK',
        ]);
        QcHistory::create(['delivery_order_receipt_id' => $d->id, 'status' => 'Kembali']);
    }

    $slip = makeAutoMatchPdf('Scan_GRS_001.pdf', 'GOODS RECEIPT SLIP No Release GR : 5007815926 No PO : 5300068888');
    $verif = makeAutoMatchPdf('Verif_001.pdf', 'VERIFIKASI PENERIMAAN BARANG Nomor PO 5300068888 Nomor GR (103) 5007805471 Nomor GRS (105) 5007815926');

    $res = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'pair',
        'jenis' => 'GRS',
        'transaction_date' => '2026-12-17',
        'send_email' => '0',
        'no_grs' => '5007815926',
        'no_gr_103' => '5007805471',
        'no_po' => '5300068888',
        'slip_file' => $slip,
        'verif_file' => $verif,
    ]);

    $res->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('was_auto_renamed', true)
        ->assertJsonPath('resolved_document_code', '5300068888-01-SJSAME-10122026');

    expect($doA->fresh()->status)->toBe('GRS')
        ->and($doB->fresh()->status)->toBe('Kembali dari ISTEK');
});

test('multi-DO partial PO disambiguates by No. Surat Jalan and blocks when truly ambiguous', function (): void {
    $po = PurchaseOrderIssued::create([
        'purchase_order_no' => '5300069111',
        'material_type' => 'STOK',
        'description' => 'PIPA BAJA',
        'qty_po' => 20,
        'uoi' => 'EA',
        'vendor_name' => 'PT Baja Jaya',
    ]);

    $doA = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'SJ-101',
        'received_date' => '2026-12-10',
        'document_code' => '5300069111-01-SJ101-10122026',
        'status' => 'Diterima',
        'post_103' => now(),
    ]);
    $doB = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'SJ-102',
        'received_date' => '2026-12-12',
        'document_code' => '5300069111-02-SJ102-12122026',
        'status' => 'Diterima',
        'post_103' => now(),
    ]);

    foreach ([$doA, $doB] as $d) {
        DeliveryOrderReceiptDetail::create([
            'delivery_order_receipt_id' => $d->id,
            'purchase_order_issued_id' => $po->id,
            'description' => 'PIPA BAJA',
            'quantity' => 10,
            'uoi' => 'EA',
            'material_type' => 'STOK',
        ]);
        QcHistory::create(['delivery_order_receipt_id' => $d->id, 'status' => 'Kembali']);
    }

    $service = app(GrsRdtvProcessingService::class);

    // Cocok dengan SJ-102 -> diarahkan ke DO B
    $specificFile = makeAutoMatchPdf(
        'Salah_Nama_B.pdf',
        'GOODS RECEIPT SLIP No Release GR : 5007820002 No PO : 5300069111 No. Surat Jalan : SJ-102'
    );
    $resSpecific = $service->validateUploads('GRS', [$specificFile]);
    expect($resSpecific['has_errors'])->toBeFalse()
        ->and($resSpecific['auto_renamed'][0]['resolved'])->toBe('5300069111-02-SJ102-12122026');

    // Tanpa SJ, tanpa GR 103, tanpa tanggal penerimaan -> harus ditolak sebagai ambigu
    $ambiguousFile = makeAutoMatchPdf(
        'Salah_Nama_Ambigu.pdf',
        'GOODS RECEIPT SLIP No Release GR : 5007820003 No PO : 5300069111'
    );
    $resAmbiguous = $service->validateUploads('GRS', [$ambiguousFile]);
    expect($resAmbiguous['has_errors'])->toBeTrue()
        ->and($resAmbiguous['error_body'])->toContain('Lebih dari 1 Kandidat DO');
});

test('hard mismatch blocks cleanly when filename matches PO A DO but PDF is for PO B with no DO yet', function (): void {
    $user = User::create([
        'name' => 'Staff Mismatch',
        'email' => 'mismatch@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    $do = createAutoMatchDoFixture(
        docCode: '5300067746-02-67746-10122026',
        poNo: '5300067746',
        doNo: '67746',
        qr103Code: '50078055372026',
    );

    $wrongPdf = makeAutoMatchPdf(
        '5300067746-02-67746-10122026.pdf',
        'GOODS RECEIPT SLIP No Release GR : 5007899999 No PO : 5300099999 No. Surat Jalan : 99999'
    );

    $service = app(GrsRdtvProcessingService::class);
    $validation = $service->validateUploads('GRS', [$wrongPdf]);
    expect($validation['has_errors'])->toBeTrue()
        ->and($validation['error_body'])->toContain('Nama Dokumen Tidak Sesuai Isi PDF');

    $precheckRes = $this->actingAs($user)->postJson(route('filament.admin.grs-rdtv.combined_upload.precheck'), [
        'transaction_date' => '2026-12-17',
        'rows' => [[
            'row_id' => 'row_mismatch',
            'mode' => 'pair',
            'jenis' => 'GRS',
            'document_code' => '5300067746-02-67746-10122026',
            'no_grs' => '5007899999',
            'no_po' => '5300099999',
            'no_do' => '99999',
        ]],
    ]);

    $precheckRes->assertOk()
        ->assertJsonPath('results.0.status', 'blocked')
        ->assertJsonPath('results.0.reason_code', 'mismatched_document_code')
        ->assertJsonPath('results.0.will_auto_create_do', false);

    expect($do['do']->fresh()->status)->toBe('Kembali dari ISTEK');
});

test('duplicate detection runs on resolved canonical document code after auto-rename', function (): void {
    createAutoMatchDoFixture(
        docCode: '5300067646-08-67646-10122026',
        poNo: '5300067646',
        doNo: '67646',
        receivedDate: '2026-12-10',
    );

    $correctFile = makeAutoMatchPdf(
        '5300067646-08-67646-10122026.pdf',
        'GOODS RECEIPT SLIP No Release GR : 5007815926 No PO : 5300067646 No. Surat Jalan : 67646'
    );
    $wrongNameFile = makeAutoMatchPdf(
        '5300067646-02-67746-10122026.pdf',
        'GOODS RECEIPT SLIP No Release GR : 5007815926 No PO : 5300067646 No. Surat Jalan : 67646'
    );

    $validation = app(GrsRdtvProcessingService::class)->validateUploads('GRS', [$correctFile, $wrongNameFile]);
    expect($validation['has_errors'])->toBeTrue()
        ->and($validation['error_body'])->toContain('duplikat');
});

test('RDTV upload with wrong filename auto-matches and auto-renames to canonical DO', function (): void {
    $fixture = createAutoMatchDoFixture(
        docCode: '5300067888-01-SJ888-10122026',
        poNo: '5300067888',
        doNo: 'SJ-888',
        receivedDate: '2026-12-10',
    );

    $rdtvFile = makeAutoMatchPdf(
        'RDTV_SALAH_NAMA.pdf',
        'RETURN DELIVERY TO VENDOR No Document Return : 5007855555 No PO : 5300067888 No. Surat Jalan : SJ-888'
    );

    $service = app(GrsRdtvProcessingService::class);
    $validation = $service->validateUploads('RDTV', [], [['file' => $rdtvFile, 'reason' => 'Rusak']]);

    expect($validation['has_errors'])->toBeFalse()
        ->and($validation['auto_renamed'])->toHaveCount(1)
        ->and($validation['auto_renamed'][0]['resolved'])->toBe('5300067888-01-SJ888-10122026');

    $batch = GrsRdtv::create(['transaction_date' => '2026-12-17', 'category' => 'RDTV']);
    $summary = $service->processUploads($batch, [], $validation['uploaded_items']);

    expect($summary['matched'])->toBe(['5300067888-01-SJ888-10122026'])
        ->and($fixture['do']->fresh()->status)->toBe('RDTV');

    $item = GrsRdtvItem::firstOrFail();
    expect($item->document_code)->toBe('5300067888-01-SJ888-10122026')
        ->and($item->file_path)->toStartWith('grs-rdtv-docs/5300067888-01-SJ888-10122026__');
});

test('partial GRS with different GR 103 on same PO and DO is accepted cleanly without false mismatch (case 5300065841)', function (): void {
    $user = User::create([
        'name' => 'Staff Partial 103',
        'email' => 'partial103@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    $fixture = createAutoMatchDoFixture(
        docCode: '5300065841-03-DN109026PKT-08092026',
        poNo: '5300065841',
        doNo: 'DN109026PKT',
        receivedDate: '2026-09-08',
        qr103Code: '50077455922026',
        vendorName: 'INDOMOULD ANUGRAH CIPTA, CV.',
        description: 'O-RING:128X6MM;EPDM;80 A',
        materialCode: '6015723',
    );

    // Existing first partial GRS (5007815857) on the same DO
    $existingBatch = GrsRdtv::create(['transaction_date' => '2026-12-18', 'category' => 'GRS']);
    $existingPath = 'grs-rdtv-docs/5300065841-03-DN109026PKT-08092026__20261218101527_olzakv.pdf';
    Storage::disk('public')->put($existingPath, '%PDF-1.4 existing');
    $existingItem = GrsRdtvItem::create([
        'grs_rdtv_id' => $existingBatch->id,
        'delivery_order_receipt_id' => $fixture['do']->id,
        'document_code' => '5300065841-03-DN109026PKT-08092026',
        'file_path' => $existingPath,
        'status' => 'Matched',
    ]);
    InvoicingReceipt::create([
        'grs_rdtv_item_id' => $existingItem->id,
        'delivery_order_receipt_id' => $fixture['do']->id,
        'no_grs' => '5007815857',
        'no_po' => '5300065841',
        'no_do' => 'DN109026PKT',
        'status' => 'Terverifikasi',
    ]);

    $slip = makeAutoMatchPdf(
        '5300065841-03-DN109026PKT-08092026.pdf',
        'GOODS RECEIPT SLIP No Release GR : 5007729781 No PO : 5300065841 Tanggal PO : 15.06.2026 Tanggal Penerimaan : 01.10.2026 Tanggal Release GR : 10.11.2026 No. Surat Jalan : DN109026PKT Total : 9.027.500'
    );
    $verif = makeAutoMatchPdf(
        'Verif_5007729781.pdf',
        'VERIFIKASI PENERIMAAN BARANG Nomor PO : 5300065841 Nomor GR (103) : 5007689041 Nomor GRS (105) : 5007729781 Nomor DO/SJ : DN109026PKT'
    );

    // 1. Inspect keeps the exact DO code
    $inspectRes = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.inspect'), [
        'file' => $slip,
        'original_name' => '5300065841-03-DN109026PKT-08092026.pdf',
        'no_gr_103' => '5007689041',
    ]);
    $inspectRes->assertOk()
        ->assertJsonPath('data.document_code', '5300065841-03-DN109026PKT-08092026')
        ->assertJsonPath('data.filename_matches_do', true);

    // 2. Precheck accepts as ready (no false mismatch, no "Nomor PO kosong", no auto_create_do)
    $precheckRes = $this->actingAs($user)->postJson(route('filament.admin.grs-rdtv.combined_upload.precheck'), [
        'transaction_date' => '2026-12-23',
        'rows' => [[
            'row_id' => 'row_5300065841',
            'mode' => 'pair',
            'jenis' => 'GRS',
            'document_code' => '5300065841-03-DN109026PKT-08092026',
            'no_grs' => '5007729781',
            'no_gr_103' => '5007689041',
            'verif_no_grs' => '5007729781',
            'verif_no_gr_103' => '5007689041',
            'no_po' => '5300065841',
            'verif_no_po' => '5300065841',
            'no_do' => 'DN109026PKT',
            'tanggal_penerimaan' => '2026-10-01',
        ]],
    ]);
    $precheckRes->assertOk()
        ->assertJsonPath('results.0.status', 'ready')
        ->assertJsonPath('results.0.will_auto_create_do', false);
    expect((string) $precheckRes->json('results.0.message'))
        ->not->toContain('Nomor PO kosong')
        ->not->toContain('belum memiliki DO di sistem');

    // 3. Commit creates the second partial GRS linked to the same DO without overwriting 5007815857
    $commitRes = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'pair',
        'jenis' => 'GRS',
        'transaction_date' => '2026-12-23',
        'send_email' => '0',
        'no_grs' => '5007729781',
        'no_gr_103' => '5007689041',
        'no_po' => '5300065841',
        'no_do' => 'DN109026PKT',
        'slip_file' => makeAutoMatchPdf(
            '5300065841-03-DN109026PKT-08092026.pdf',
            'GOODS RECEIPT SLIP No Release GR : 5007729781 No PO : 5300065841 No. Surat Jalan : DN109026PKT'
        ),
        'verif_file' => $verif,
    ]);
    $commitRes->assertOk()->assertJsonPath('success', true);

    expect(DeliveryOrderReceipt::count())->toBe(1)
        ->and(GrsRdtvItem::where('delivery_order_receipt_id', $fixture['do']->id)->count())->toBe(2)
        ->and(InvoicingReceipt::where('no_grs', '5007815857')->exists())->toBeTrue()
        ->and(InvoicingReceipt::where('no_grs', '5007729781')->where('delivery_order_receipt_id', $fixture['do']->id)->exists())->toBeTrue();
});

test('soft GR 103 conflict still redirects to the other DO on the same PO when that DO owns the GR 103', function (): void {
    $po = PurchaseOrderIssued::create([
        'purchase_order_no' => '5300065999',
        'material_type' => 'STOK',
        'description' => 'ITEM MULTI 103',
        'qty_po' => 10,
        'uoi' => 'EA',
        'vendor_name' => 'CV Multi',
    ]);

    $doA = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'SJ-A',
        'received_date' => '2026-12-10',
        'document_code' => '5300065999-01-SJA-10122026',
        'status' => 'Diterima',
        'post_103' => now(),
        'qr_103_code' => '50078011112026',
    ]);
    $doB = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'SJ-B',
        'received_date' => '2026-12-10',
        'document_code' => '5300065999-02-SJB-10122026',
        'status' => 'Diterima',
        'post_103' => now(),
        'qr_103_code' => '50078022222026',
    ]);

    foreach ([$doA, $doB] as $d) {
        DeliveryOrderReceiptDetail::create([
            'delivery_order_receipt_id' => $d->id,
            'purchase_order_issued_id' => $po->id,
            'description' => 'ITEM MULTI 103',
            'quantity' => 5,
            'uoi' => 'EA',
            'material_type' => 'STOK',
        ]);
        QcHistory::create(['delivery_order_receipt_id' => $d->id, 'status' => 'Kembali']);
    }

    $resolution = app(GrsRdtvProcessingService::class)->resolveDeliveryOrderForDocument(
        rawDocumentCode: '5300065999-02-SJB-10122026',
        metadata: [
            'no_po' => '5300065999',
            'no_gr_103' => '5007801111',
            'no_grs' => '5007891111',
        ],
        category: 'GRS',
    );

    expect($resolution['do']?->id)->toBe($doA->id)
        ->and($resolution['was_auto_renamed'])->toBeTrue()
        ->and($resolution['resolved_document_code'])->toBe('5300065999-01-SJA-10122026')
        ->and($resolution['match_strategy'])->toBe('gr_103');
});

test('hard PO mismatch precheck does not append misleading empty PO message', function (): void {
    $user = User::create([
        'name' => 'Staff Hard Mismatch',
        'email' => 'hardmismatch@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    createAutoMatchDoFixture(
        docCode: '5300067746-02-67746-10122026',
        poNo: '5300067746',
        doNo: '67746',
        qr103Code: '50078055372026',
    );

    $precheckRes = $this->actingAs($user)->postJson(route('filament.admin.grs-rdtv.combined_upload.precheck'), [
        'transaction_date' => '2026-12-23',
        'rows' => [[
            'row_id' => 'row_hard_mismatch',
            'mode' => 'pair',
            'jenis' => 'GRS',
            'document_code' => '5300067746-02-67746-10122026',
            'no_grs' => '5007899999',
            'no_po' => '5300099999',
            'no_do' => '99999',
        ]],
    ]);

    $precheckRes->assertOk()
        ->assertJsonPath('results.0.status', 'blocked')
        ->assertJsonPath('results.0.reason_code', 'mismatched_document_code');

    expect((string) $precheckRes->json('results.0.message'))
        ->not->toContain('Nomor PO kosong');
});
