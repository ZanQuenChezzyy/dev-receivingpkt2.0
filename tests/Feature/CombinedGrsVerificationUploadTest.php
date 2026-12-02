<?php

use App\Filament\Pages\CombinedGrsVerificationUpload;
use App\Filament\Resources\GrsRdtvs\Pages\ListGrsRdtvs;
use App\Filament\Resources\InvoicingReceipts\Pages\ListInvoicingReceipts;
use App\Models\DeliveryOrderReceipt;
use App\Models\DeliveryOrderReceiptDetail;
use App\Models\GrsRdtv;
use App\Models\GrsRdtvItem;
use App\Models\InvoicingEmailLog;
use App\Models\InvoicingReceipt;
use App\Models\LocationReceiving;
use App\Models\PicMaterialAssignment;
use App\Models\PurchaseOrderIssued;
use App\Models\QcHistory;
use App\Models\User;
use App\Models\Vendor;
use App\Services\CombinedGrsVerificationService;
use App\Services\GrsPdfParserService;
use App\Services\GrsRdtvProcessingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema as DbSchema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

function makeTextPdfUpload(string $filename, string $text): UploadedFile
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

function fakeCombinedZimbraSuccess(): void
{
    $uploadCount = 0;

    Http::fake([
        'https://mailpkt.pupukkaltim.com/service/upload*' => function () use (&$uploadCount) {
            $uploadCount++;

            return Http::response("200,'null','aid-combined-{$uploadCount}'", 200);
        },
        'https://mailpkt.pupukkaltim.com/service/soap' => function (HttpClientRequest $request) {
            $body = $request->data();

            if (isset($body['Body']['AuthRequest'])) {
                return Http::response([
                    'Body' => [
                        'AuthResponse' => [
                            'authToken' => [['_content' => 'fake-zimbra-token']],
                            'lifetime' => 3600000,
                        ],
                    ],
                ], 200);
            }

            return Http::response([
                'Body' => [
                    'SendMsgResponse' => [
                        'm' => [['id' => 'msg-combined-001']],
                    ],
                ],
            ], 200);
        },
    ]);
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
        'services.zimbra.enabled' => true,
        'services.zimbra.base_url' => 'https://mailpkt.pupukkaltim.com',
        'services.zimbra.username' => 'receiving.jasa@pupukkaltim.com',
        'services.zimbra.password' => 'secret-pass',
        'services.zimbra.from_name' => 'Receiving Jasa - PT Pupuk Kalimantan Timur',
        'services.zimbra.test_override_to' => '',
    ]);
});

function createEligibleDoFixture(
    string $docCode,
    string $poNo,
    string $doNo = 'SJ-001',
    string $vendorName = 'PT Mitra Industri',
    string $vendorEmail = 'vendor@mitra.test',
    bool $withPost103 = true,
    bool $withQcKembali = true,
): array {
    $vendor = Vendor::firstOrCreate(
        ['name' => $vendorName],
        ['vendor_number' => 'V-'.substr($poNo, -4), 'email' => $vendorEmail],
    );

    $po = PurchaseOrderIssued::firstOrCreate(
        ['purchase_order_no' => $poNo],
        [
            'material_type' => 'STOK',
            'material_code' => 'MAT-01',
            'description' => 'Valve Stainless 2 Inch',
            'qty_po' => 10,
            'uoi' => 'EA',
            'total_amount_in_lc' => 1500000,
            'vendor_id' => $vendor->vendor_number,
            'vendor_name' => $vendor->name,
        ],
    );

    $do = DeliveryOrderReceipt::create([
        'delivery_order_no' => $doNo,
        'received_date' => '2026-11-20',
        'document_code' => $docCode,
        'status' => 'Diterima',
        'post_103' => $withPost103 ? now() : null,
    ]);

    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $do->id,
        'purchase_order_issued_id' => $po->id,
        'material_code' => 'MAT-01',
        'description' => 'Valve Stainless 2 Inch',
        'quantity' => 5,
        'uoi' => 'EA',
        'material_type' => 'STOK',
        'total_amount_snapshot' => 750000,
    ]);

    if ($withQcKembali) {
        QcHistory::create([
            'delivery_order_receipt_id' => $do->id,
            'status' => 'Kembali',
        ]);
    }

    return compact('vendor', 'po', 'do');
}

test('GrsPdfParserService classifies GRS slip, Verifikasi GRS, RDTV slip, and Verifikasi RDTV accurately', function (): void {
    $parser = app(GrsPdfParserService::class);

    $grsSlip = makeTextPdfUpload('PKT-DO-1001.pdf', 'GOODS RECEIPT SLIP No. Release GR 5007711111 Purchase Order 5300067497 Delivery Date 20.11.2026');
    $resGrsSlip = $parser->classifyDocument($grsSlip->getRealPath(), 'PKT-DO-1001.pdf', true);
    expect($resGrsSlip['role'])->toBe('grs_slip')
        ->and($resGrsSlip['jenis'])->toBe('GRS')
        ->and($resGrsSlip['no_grs'])->toBe('5007711111')
        ->and($resGrsSlip['no_po'])->toBe('5300067497');

    $verifGrs = makeTextPdfUpload('Verifikasi_GRS_5007711111.pdf', 'VERIFIKASI PENERIMAAN BARANG Nomor PO 5300067497 Nomor GR (103) 5007700000 Nomor GRS (105) 5007711111');
    $resVerifGrs = $parser->classifyDocument($verifGrs->getRealPath(), 'Verifikasi_GRS_5007711111.pdf', false);
    expect($resVerifGrs['role'])->toBe('verifikasi_grs')
        ->and($resVerifGrs['jenis'])->toBe('GRS')
        ->and($resVerifGrs['no_grs'])->toBe('5007711111')
        ->and($resVerifGrs['no_po'])->toBe('5300067497');

    $rdtvSlip = makeTextPdfUpload('PKT-DO-1002.pdf', 'RETURN DELIVERY TO VENDOR RDTV (124) 5007722222 Purchase Order 5300067498');
    $resRdtvSlip = $parser->classifyDocument($rdtvSlip->getRealPath(), 'PKT-DO-1002.pdf', true);
    expect($resRdtvSlip['role'])->toBe('rdtv_slip')
        ->and($resRdtvSlip['jenis'])->toBe('RDTV')
        ->and($resRdtvSlip['no_rdtv'])->toBe('5007722222');

    $verifRdtv = makeTextPdfUpload('Verifikasi_RDTV_5007722222.pdf', 'VERIFIKASI PENOLAKAN BARANG Nomor PO 5300067498 Nomor GR (103) 5007700001 Nomor RDTV (124) 5007722222 Alasan Pengembalian Barang rusak');
    $resVerifRdtv = $parser->classifyDocument($verifRdtv->getRealPath(), 'Verifikasi_RDTV_5007722222.pdf', false);
    expect($resVerifRdtv['role'])->toBe('verifikasi_rdtv')
        ->and($resVerifRdtv['jenis'])->toBe('RDTV')
        ->and($resVerifRdtv['no_rdtv'])->toBe('5007722222');
});

test('inspect and precheck endpoints detect document metadata and enforce DO eligibility rules', function (): void {
    $user = User::create([
        'name' => 'Staff Combined',
        'email' => 'staff_combined@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    createEligibleDoFixture('PKT-DO-2001', '5300067501', 'SJ-2001');
    createEligibleDoFixture('PKT-DO-2002', '5300067502', 'SJ-2002', withPost103: false);

    $slip = makeTextPdfUpload('PKT-DO-2001.pdf', 'GOODS RECEIPT SLIP No. Release GR 5007733333 Purchase Order 5300067501');

    $inspectRes = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.inspect'), [
        'file' => $slip,
        'original_name' => 'PKT-DO-2001.pdf',
    ]);

    $inspectRes->assertOk()->assertJsonPath('data.role', 'grs_slip')
        ->assertJsonPath('data.no_grs', '5007733333')
        ->assertJsonPath('data.no_po', '5300067501')
        ->assertJsonPath('data.filename_matches_do', true);

    $precheckRes = $this->actingAs($user)->postJson(route('filament.admin.grs-rdtv.combined_upload.precheck'), [
        'transaction_date' => '2026-11-24',
        'rows' => [
            [
                'row_id' => 'r1',
                'mode' => 'pair',
                'jenis' => 'GRS',
                'document_code' => 'PKT-DO-2001',
                'no_grs' => '5007733333',
                'no_po' => '5300067501',
                'verif_no_grs' => '5007733333',
                'verif_no_po' => '5300067501',
            ],
            [
                'row_id' => 'r2',
                'mode' => 'pair',
                'jenis' => 'GRS',
                'document_code' => 'PKT-DO-2002',
                'no_grs' => '5007733334',
                'no_po' => '5300067502',
                'verif_no_grs' => '5007733334',
                'verif_no_po' => '5300067502',
            ],
        ],
    ]);

    $precheckRes->assertOk()
        ->assertJsonPath('results.0.status', 'ready')
        ->assertJsonPath('results.1.status', 'blocked')
        ->assertJsonPath('results.1.reason_code', 'unposted_103');
});

test('Mode A pair GRS + Verifikasi creates GrsRdtv, InvoicingReceipt Terverifikasi, and dispatches Zimbra email', function (): void {
    fakeCombinedZimbraSuccess();

    $user = User::create([
        'name' => 'Staff Pair GRS',
        'email' => 'pair_grs@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    $fixture = createEligibleDoFixture('PKT-DO-3001', '5300067601', 'SJ-3001');

    $slip = makeTextPdfUpload('PKT-DO-3001.pdf', 'GOODS RECEIPT SLIP No. Release GR 5007744444 Purchase Order 5300067601 Delivery Date 19.11.2026');
    $verif = makeTextPdfUpload('Verifikasi_5007744444.pdf', 'VERIFIKASI PENERIMAAN BARANG Nomor GRS (105) 5007744444 Nomor PO 5300067601');

    $response = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'pair',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '1',
        'no_grs' => '5007744444',
        'no_po' => '5300067601',
        'slip_file' => $slip,
        'verif_file' => $verif,
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('status', 'Terverifikasi')
        ->assertJsonPath('email_status', 'sent')
        ->assertJsonPath('no_grs', '5007744444');

    $fixture['do']->refresh();
    expect($fixture['do']->status)->toBe('GRS');

    $receipt = InvoicingReceipt::first();
    expect($receipt)->not->toBeNull()
        ->and($receipt->status)->toBe('Terverifikasi')
        ->and($receipt->no_grs)->toBe('5007744444')
        ->and($receipt->dokumen_verifikasi_grs)->toStartWith('verifikasi-grs/');

    Storage::disk('public')->assertExists($receipt->dokumen_verifikasi_grs);
    Storage::disk('public')->assertExists($receipt->grsRdtvItem->file_path);

    $emailLog = InvoicingEmailLog::first();
    expect($emailLog)->not->toBeNull()
        ->and($emailLog->status)->toBe('sent')
        ->and($emailLog->trigger_source)->toBe('combined_upload');
});

test('Mode A pair RDTV + Verifikasi RDTV saves reason, sets DO to RDTV, and dispatches email', function (): void {
    fakeCombinedZimbraSuccess();

    $user = User::create([
        'name' => 'Staff Pair RDTV',
        'email' => 'pair_rdtv@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    $fixture = createEligibleDoFixture('PKT-DO-3002', '5300067602', 'SJ-3002');

    $slip = makeTextPdfUpload('PKT-DO-3002.pdf', 'RETURN DELIVERY TO VENDOR RDTV (124) 5007755555 Purchase Order 5300067602');
    $verif = makeTextPdfUpload('Verifikasi_RDTV_5007755555.pdf', 'VERIFIKASI PENOLAKAN BARANG Nomor RDTV (124) 5007755555 Nomor PO 5300067602');

    $response = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'pair',
        'jenis' => 'RDTV',
        'transaction_date' => '2026-11-24',
        'send_email' => '1',
        'reason' => 'Barang tidak sesuai spesifikasi',
        'no_rdtv' => '5007755555',
        'no_po' => '5300067602',
        'slip_file' => $slip,
        'verif_file' => $verif,
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('jenis', 'RDTV')
        ->assertJsonPath('status', 'Terverifikasi')
        ->assertJsonPath('email_status', 'sent');

    $fixture['do']->refresh();
    expect($fixture['do']->status)->toBe('RDTV')
        ->and($fixture['do']->delay_reason)->toBe('RDTV')
        ->and($fixture['do']->delay_notes)->toBe('Barang tidak sesuai spesifikasi');

    $receipt = InvoicingReceipt::first();
    expect($receipt->jenis)->toBe('RDTV')
        ->and($receipt->no_rdtv)->toBe('5007755555')
        ->and($receipt->dokumen_verifikasi_grs)->toStartWith('verifikasi-rdtv/');
});

test('Mode B slip_only creates InvoicingReceipt Menunggu Verifikasi without verif document and without sending email', function (): void {
    fakeCombinedZimbraSuccess();

    $user = User::create([
        'name' => 'Staff Slip Only',
        'email' => 'slip_only@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    createEligibleDoFixture('PKT-DO-4001', '5300067701', 'SJ-4001');

    $slip = makeTextPdfUpload('PKT-DO-4001.pdf', 'GOODS RECEIPT SLIP No. Release GR 5007766666 Purchase Order 5300067701');

    $response = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'slip_only',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '1',
        'no_grs' => '5007766666',
        'no_po' => '5300067701',
        'slip_file' => $slip,
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('status', 'Menunggu Verifikasi')
        ->assertJsonPath('email_status', 'waiting_verification');

    $receipt = InvoicingReceipt::first();
    expect($receipt)->not->toBeNull()
        ->and($receipt->status)->toBe('Menunggu Verifikasi')
        ->and($receipt->no_grs)->toBe('5007766666')
        ->and($receipt->dokumen_verifikasi_grs)->toBeNull();

    expect(InvoicingEmailLog::count())->toBe(0);
});

test('Mode C verif_only matches existing InvoicingReceipt and protects partial PO from overwrite', function (): void {
    fakeCombinedZimbraSuccess();

    $user = User::create([
        'name' => 'Staff Verif Only',
        'email' => 'verif_only@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    $batch = GrsRdtv::create(['transaction_date' => '2026-11-24', 'category' => 'GRS']);
    Storage::disk('public')->put('grs-rdtv-docs/PKT-DO-5001.pdf', '%PDF-1.4 dummy');
    $item = GrsRdtvItem::create([
        'grs_rdtv_id' => $batch->id,
        'document_code' => 'PKT-DO-5001',
        'file_path' => 'grs-rdtv-docs/PKT-DO-5001.pdf',
        'status' => 'Matched',
    ]);

    $receipt = InvoicingReceipt::create([
        'grs_rdtv_item_id' => $item->id,
        'jenis' => 'GRS',
        'no_grs' => '5007777777',
        'no_po' => '5300067801',
        'vendor_name' => 'PT Mitra Industri',
        'email_vendor' => 'vendor@mitra.test',
        'status' => 'Menunggu Verifikasi',
        'dokumen_verifikasi_grs' => null,
    ]);

    $verif = makeTextPdfUpload('Verifikasi_5007777777.pdf', 'VERIFIKASI PENERIMAAN BARANG Nomor GRS (105) 5007777777 Nomor PO 5300067801');

    $response = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'verif_only',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '1',
        'no_grs' => '5007777777',
        'no_po' => '5300067801',
        'verif_file' => $verif,
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('status', 'Terverifikasi')
        ->assertJsonPath('email_status', 'sent');

    $receipt->refresh();
    expect($receipt->status)->toBe('Terverifikasi')
        ->and($receipt->dokumen_verifikasi_grs)->toStartWith('verifikasi-grs/');

    // Uji guard parsial PO: buat 2 receipt dengan PO sama tanpa no_grs
    InvoicingReceipt::create(['jenis' => 'GRS', 'no_po' => '5300067999', 'status' => 'Menunggu Verifikasi']);
    InvoicingReceipt::create(['jenis' => 'GRS', 'no_po' => '5300067999', 'status' => 'Menunggu Verifikasi']);

    $ambiguousRes = $this->actingAs($user)->postJson(route('filament.admin.grs-rdtv.combined_upload.precheck'), [
        'transaction_date' => '2026-11-24',
        'rows' => [[
            'row_id' => 'amb1',
            'mode' => 'verif_only',
            'jenis' => 'GRS',
            'no_po' => '5300067999',
        ]],
    ]);

    $ambiguousRes->assertOk()
        ->assertJsonPath('results.0.status', 'blocked')
        ->assertJsonPath('results.0.reason_code', 'ambiguous_partial');
});

test('1 PO with 2 distinct partial GRS + Verifikasi pairs creates 2 independent InvoicingReceipts without overwriting', function (): void {
    fakeCombinedZimbraSuccess();

    $user = User::create([
        'name' => 'Staff Partial PO',
        'email' => 'partial_po@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    createEligibleDoFixture('PKT-DO-67497', '5300067497', 'SJ-67497');

    $slip1 = makeTextPdfUpload('PKT-DO-67497.pdf', 'GOODS RECEIPT SLIP No. Release GR 5007800001 Purchase Order 5300067497');
    $verif1 = makeTextPdfUpload('Verif_1.pdf', 'VERIFIKASI PENERIMAAN BARANG Nomor GRS (105) 5007800001 Nomor PO 5300067497');

    $res1 = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'pair',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '1',
        'no_grs' => '5007800001',
        'no_po' => '5300067497',
        'slip_file' => $slip1,
        'verif_file' => $verif1,
    ]);
    $res1->assertOk()->assertJsonPath('success', true);

    $slip2 = makeTextPdfUpload('PKT-DO-67497.pdf', 'GOODS RECEIPT SLIP No. Release GR 5007800002 Purchase Order 5300067497');
    $verif2 = makeTextPdfUpload('Verif_2.pdf', 'VERIFIKASI PENERIMAAN BARANG Nomor GRS (105) 5007800002 Nomor PO 5300067497');

    $res2 = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'pair',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '1',
        'no_grs' => '5007800002',
        'no_po' => '5300067497',
        'slip_file' => $slip2,
        'verif_file' => $verif2,
    ]);
    $res2->assertOk()->assertJsonPath('success', true);

    $receipts = InvoicingReceipt::where('no_po', '5300067497')->orderBy('id')->get();
    expect($receipts)->toHaveCount(2)
        ->and($receipts[0]->no_grs)->toBe('5007800001')
        ->and($receipts[1]->no_grs)->toBe('5007800002')
        ->and($receipts[0]->dokumen_verifikasi_grs)->not->toBe($receipts[1]->dokumen_verifikasi_grs);
});

test('CombinedGrsVerificationUpload page and header actions on ListGrsRdtvs and ListInvoicingReceipts are accessible', function (): void {
    $user = User::create([
        'name' => 'Dev Access',
        'email' => 'dev_access@example.com',
        'npk' => '210099',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Developer');

    Livewire::actingAs($user)
        ->test(CombinedGrsVerificationUpload::class)
        ->assertOk()
        ->assertSee('Upload Gabungan GRS/RDTV & Verifikasi');

    Livewire::actingAs($user)
        ->test(ListGrsRdtvs::class)
        ->assertActionExists('combinedUpload');

    Livewire::actingAs($user)
        ->test(ListInvoicingReceipts::class)
        ->assertActionExists('combinedGrsVerificationUpload');
});

test('CombinedGrsVerificationUpload classifies, prechecks, and commits Karung Slip GRS + Verifikasi GR (101) pair', function (): void {
    fakeCombinedZimbraSuccess();

    $user = User::create([
        'name' => 'Staff Karung Combined',
        'email' => 'karung_combined@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    // ZPM (Karung) tanpa QC Kembali tetap eligible selama Post 103 terisi
    $vendor = Vendor::create([
        'name' => 'SAMISURYAINDAH PLASTIK',
        'vendor_number' => 'V-9408',
        'email' => 'karung@samisurya.test',
    ]);
    $po = PurchaseOrderIssued::create([
        'purchase_order_no' => '5000009408',
        'material_type' => 'ZPM',
        'material_code' => '5000232',
        'description' => 'SACK:UREA GRANUL;PIHC;SUB;50KG',
        'qty_po' => 1080000,
        'uoi' => 'EA',
        'total_amount_in_lc' => 4345920000,
        'vendor_id' => $vendor->vendor_number,
        'vendor_name' => $vendor->name,
    ]);
    $do = DeliveryOrderReceipt::create([
        'delivery_order_no' => '08517/08518',
        'received_date' => '2026-11-21',
        'document_code' => '5000009408-01-0851708518-21112026-TAHAP4SCI',
        'status' => 'Diterima',
        'post_103' => now(),
    ]);
    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $do->id,
        'purchase_order_issued_id' => $po->id,
        'material_code' => '5000232',
        'description' => 'SACK:UREA GRANUL;PIHC;SUB;50KG',
        'quantity' => 80000,
        'uoi' => 'EA',
        'material_type' => 'ZPM',
        'total_amount_snapshot' => 321920000,
    ]);

    $slip = makeTextPdfUpload(
        '5000009408-01-0851708518-21112026-TAHAP4SCI.pdf',
        'GOODS RECEIPT SLIP No Release GR : 5007760024 No PO : 5000009408 No. Surat Jalan : 08517/08518'
    );
    $verif = makeTextPdfUpload(
        'Verifikasi_Karung_5007760024.pdf',
        'VERIFIKASI PENERIMAAN BARANG Nomor: GRS- 61937/D/PL/D52100/IT/2026 Bersama ini terlampir dokumen Goods Receipt Slip Nomor PO : 5000009408 Tahap 4 Nomor GR (101) : 5007760024 Nama Penyedia Barang : PT Samisuryaindah Plastik Nomor DO/SJ : 08517/08518'
    );

    $inspectVerif = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.inspect'), [
        'file' => $verif,
        'original_name' => 'Verifikasi_Karung_5007760024.pdf',
    ]);
    $inspectVerif->assertOk()
        ->assertJsonPath('data.role', 'verifikasi_grs')
        ->assertJsonPath('data.jenis', 'GRS')
        ->assertJsonPath('data.no_grs', '5007760024')
        ->assertJsonPath('data.no_po', '5000009408')
        ->assertJsonPath('data.no_do', '08517/08518');

    $commitRes = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'pair',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '1',
        'no_grs' => '5007760024',
        'no_po' => '5000009408',
        'no_do' => '08517/08518',
        'slip_file' => $slip,
        'verif_file' => $verif,
    ]);

    $commitRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('jenis', 'GRS')
        ->assertJsonPath('no_grs', '5007760024')
        ->assertJsonPath('no_po', '5000009408')
        ->assertJsonPath('status', 'Terverifikasi')
        ->assertJsonPath('email_status', 'sent');
});

test('Karung PO with missing material_type auto-classifies as ZPM, skips QC Kembali, and routes strictly to ZPM PICs', function (): void {
    fakeCombinedZimbraSuccess();

    $zpmPic1 = User::create([
        'name' => 'Camelya ZPM',
        'email' => 'camelya_zpm@example.com',
        'password' => bcrypt('password'),
    ]);
    $zpmPic1->assignRole('Staff Invoice');

    $zpmPic2 = User::create([
        'name' => 'Rizki ZPM',
        'email' => 'rizki_zpm@example.com',
        'password' => bcrypt('password'),
    ]);
    $zpmPic2->assignRole('Staff Invoice');

    $otherStaff = User::create([
        'name' => 'Staff Lain Non ZPM',
        'email' => 'staff_other@example.com',
        'password' => bcrypt('password'),
    ]);
    $otherStaff->assignRole('Staff Invoice');

    $zpmRule = PicMaterialAssignment::create([
        'material_type' => 'ZPM',
        'assignment_mode' => 'user',
        'user_id' => $zpmPic1->id,
        'notes' => 'PIC Khusus Karung / Packaging Material',
    ]);
    $zpmRule->users()->sync([$zpmPic1->id, $zpmPic2->id]);

    // Guard false-positive: jasa inspeksi karung & geotextile TIDAK boleh dianggap ZPM
    expect(InvoicingReceipt::resolveMaterialType(null, null, 'PEMERIKSAAN KUALITAS KARUNG UREA & NPK', '5300061045'))
        ->toBe('Non Stock')
        ->and(InvoicingReceipt::resolveMaterialType(null, null, 'POLYFELT NONWOVEN GEOTEXTILE', '5300061797'))
        ->toBe('Non Stock')
        ->and(InvoicingReceipt::resolveMaterialType(null, '5000024', 'SACK:UREA;PIHC;SS;50KG', '5000009305'))
        ->toBe('ZPM');

    // PO Karung tanpa material_type (null) dan tanpa QC Kembali
    $vendor = Vendor::create([
        'name' => 'POLIPLAS INDAH SEJAHTERA',
        'vendor_number' => 'V-9305',
        'email' => 'poliplas@test.local',
    ]);
    $po = PurchaseOrderIssued::create([
        'purchase_order_no' => '5000009305',
        'material_type' => null,
        'material_code' => '5000024',
        'description' => 'SACK:UREA;PIHC;SS;50KG',
        'qty_po' => 50000,
        'uoi' => 'EA',
        'total_amount_in_lc' => 200000000,
        'vendor_id' => $vendor->vendor_number,
        'vendor_name' => $vendor->name,
    ]);
    $do = DeliveryOrderReceipt::create([
        'delivery_order_no' => 'SJ-9305',
        'received_date' => '2026-11-22',
        'document_code' => '5000009305-01-SJ9305',
        'status' => 'Diterima',
        'post_103' => now(),
    ]);
    DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $do->id,
        'purchase_order_issued_id' => $po->id,
        'material_code' => '5000024',
        'description' => 'SACK:UREA;PIHC;SS;50KG',
        'quantity' => 10000,
        'uoi' => 'EA',
        'material_type' => null,
        'total_amount_snapshot' => 40000000,
    ]);

    $slip = makeTextPdfUpload('5000009305-01-SJ9305.pdf', 'GOODS RECEIPT SLIP No Release GR : 5007761111 No PO : 5000009305');

    // Upload GRS/RDTV di menu Penerimaan tetap menggunakan penugasan PIC otomatis ZPM (bukan pengunggah)
    $batch = GrsRdtv::create([
        'transaction_date' => '2026-11-24',
        'category' => 'GRS',
        'created_by' => $otherStaff->id,
    ]);

    app(GrsRdtvProcessingService::class)->processUploads($batch, [$slip]);

    $receipt = InvoicingReceipt::where('no_po', '5000009305')->first();
    expect($receipt)->not->toBeNull()
        ->and($receipt->material_type)->toBe('ZPM')
        ->and($receipt->pic_id)->toBeIn([$zpmPic1->id, $zpmPic2->id])
        ->and($receipt->pic_id)->not->toBe($otherStaff->id);
});

test('Combined upload keeps existing Slip intact without overwriting when uploading pair for already-uploaded GRS', function (): void {
    fakeCombinedZimbraSuccess();

    $user = User::create([
        'name' => 'Staff Reuse Slip',
        'email' => 'reuse_slip@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    createEligibleDoFixture('PKT-DO-8801', '5300068801', 'SJ-8801');

    // 1. Unggah Slip Saja terlebih dahulu
    $originalSlip = makeTextPdfUpload('PKT-DO-8801.pdf', 'GOODS RECEIPT SLIP No Release GR : 5007888801 No PO : 5300068801');
    $firstRes = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'slip_only',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '0',
        'no_grs' => '5007888801',
        'no_po' => '5300068801',
        'slip_file' => $originalSlip,
    ]);
    $firstRes->assertOk()->assertJsonPath('status', 'Menunggu Verifikasi');

    $existingItem = GrsRdtvItem::first();
    $existingReceipt = InvoicingReceipt::first();
    $originalSlipPath = $existingItem->file_path;

    // 2. Precheck Slip Saja lagi -> harus diblokir (tidak boleh menimpa/duplikat)
    $precheckSlipOnly = $this->actingAs($user)->postJson(route('filament.admin.grs-rdtv.combined_upload.precheck'), [
        'transaction_date' => '2026-11-24',
        'rows' => [[
            'row_id' => 'dup_slip',
            'mode' => 'slip_only',
            'jenis' => 'GRS',
            'document_code' => 'PKT-DO-8801',
            'no_grs' => '5007888801',
            'no_po' => '5300068801',
        ]],
    ]);
    $precheckSlipOnly->assertOk()
        ->assertJsonPath('results.0.status', 'blocked')
        ->assertJsonPath('results.0.reason_code', 'already_processed');

    // 3. Precheck Pasangan (Slip lama + Verifikasi baru) -> status warning reuse_existing_slip
    $precheckPair = $this->actingAs($user)->postJson(route('filament.admin.grs-rdtv.combined_upload.precheck'), [
        'transaction_date' => '2026-11-24',
        'rows' => [[
            'row_id' => 'reuse_pair',
            'mode' => 'pair',
            'jenis' => 'GRS',
            'document_code' => 'PKT-DO-8801',
            'no_grs' => '5007888801',
            'no_po' => '5300068801',
            'verif_no_grs' => '5007888801',
            'verif_no_po' => '5300068801',
        ]],
    ]);
    $precheckPair->assertOk()
        ->assertJsonPath('results.0.status', 'warning')
        ->assertJsonPath('results.0.reason_code', 'reuse_existing_slip')
        ->assertJsonPath('results.0.already_has_verif', false)
        ->assertJsonPath('results.0.target_receipt_id', $existingReceipt->id);

    // 4. Commit Pasangan -> Slip lama tetap dipertahankan, tidak membuat item/invoice duplikat, hanya memasang Verifikasi
    $newSlip = makeTextPdfUpload('PKT-DO-8801.pdf', 'GOODS RECEIPT SLIP No Release GR : 5007888801 No PO : 5300068801');
    $verif = makeTextPdfUpload('Verif_8801.pdf', 'VERIFIKASI PENERIMAAN BARANG Nomor GRS (105) 5007888801 Nomor PO 5300068801');

    $commitReuse = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'pair',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '1',
        'no_grs' => '5007888801',
        'no_po' => '5300068801',
        'target_receipt_id' => $existingReceipt->id,
        'slip_file' => $newSlip,
        'verif_file' => $verif,
    ]);
    $commitReuse->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('reused_existing_slip', true)
        ->assertJsonPath('receipt_id', $existingReceipt->id)
        ->assertJsonPath('status', 'Terverifikasi')
        ->assertJsonPath('email_status', 'sent');

    expect(GrsRdtvItem::count())->toBe(1)
        ->and(InvoicingReceipt::count())->toBe(1)
        ->and($existingItem->fresh()->file_path)->toBe($originalSlipPath)
        ->and($existingReceipt->fresh()->status)->toBe('Terverifikasi')
        ->and($existingReceipt->fresh()->dokumen_verifikasi_grs)->toStartWith('verifikasi-grs/');

    // 5. Precheck ulang setelah sudah terverifikasi -> already_has_verif = true (tidak dicentang otomatis)
    $precheckAlreadyVerif = $this->actingAs($user)->postJson(route('filament.admin.grs-rdtv.combined_upload.precheck'), [
        'transaction_date' => '2026-11-24',
        'rows' => [[
            'row_id' => 'already_v',
            'mode' => 'verif_only',
            'jenis' => 'GRS',
            'no_grs' => '5007888801',
            'no_po' => '5300068801',
        ]],
    ]);
    $precheckAlreadyVerif->assertOk()
        ->assertJsonPath('results.0.status', 'warning')
        ->assertJsonPath('results.0.reason_code', 'already_verified')
        ->assertJsonPath('results.0.already_has_verif', true);
});

test('Missing DO auto-creates PO Terbit, new LocationReceiving, DO Receipt with Tanggal Penerimaan & category-based Receiver (Arief/Michael/Dio)', function (): void {
    fakeCombinedZimbraSuccess();

    $arief = User::create(['name' => 'Arief', 'email' => 'arief@receiving.com', 'password' => bcrypt('password')]);
    $michael = User::create(['name' => 'Michael Siburian', 'email' => 'michael@receiving.com', 'password' => bcrypt('password')]);
    $dio = User::create(['name' => 'Dio Indranata', 'email' => 'dio@receiving.com', 'password' => bcrypt('password')]);

    $zpmPic = User::create(['name' => 'Rizki Ardita', 'email' => 'rizki@receiving.com', 'password' => bcrypt('password')]);
    $zpmPic->assignRole('Staff Invoice');
    $zpmRule = PicMaterialAssignment::create(['material_type' => 'ZPM', 'assignment_mode' => 'user', 'user_id' => $zpmPic->id]);
    $zpmRule->users()->sync([$zpmPic->id]);

    $actor = User::create(['name' => 'Uploader Staff', 'email' => 'uploader@receiving.com', 'password' => bcrypt('password')]);
    $actor->assignRole('Staff Invoice');

    Vendor::create([
        'name' => 'SAMISURYAINDAH PLASTIK',
        'vendor_number' => 'V-9999',
        'email' => 'samisurya@test.local',
    ]);

    // 1. Karung (ZPM) tanpa DO & tanpa PO Terbit & Lokasi baru "Gudang Banyuwangi" -> Penerima = Arief
    $slipKarung = makeTextPdfUpload(
        'GRS TAHAP 2-5007734805.pdf',
        "GOODS RECEIPT SLIP\nNo Release GR : 5007734805\nNo PO : 5000009999\nTanggal PO : 23.07.2026\nTanggal Penerimaan : 18.11.2026\nTanggal Release GR : 19.11.2026\nNo. Surat Jalan : 08517/08518\n1 5000232 SACK:UREA GRANUL;PIHC;SUB;50KG D205 EA 80.000\n0 Gudang Banyuwangi\nTotal : 321.920.00\n0"
    );
    $verifKarung = makeTextPdfUpload(
        'Verifikasi_5007734805.pdf',
        "VERIFIKASI PENERIMAAN BARANG\nNomor: GRS- 61937/D/PL/D52100/IT/2026\nNomor PO : 5000009999 Tahap 2\nNomor GR (101) : 5007734805\nNama Penyedia Barang : PT Samisuryaindah Plastik\nNilai PO : Rp4.345.920.000\nNilai GR : Rp321.920.000\nNomor DO/SJ : 08517/08518\nLokasi Penerimaan : Gudang Banyuwangi\nDapat kami sampaikan"
    );

    $precheckRes = $this->actingAs($actor)->postJson(route('filament.admin.grs-rdtv.combined_upload.precheck'), [
        'transaction_date' => '2026-11-24',
        'rows' => [[
            'row_id' => 'karung_auto',
            'mode' => 'pair',
            'jenis' => 'GRS',
            'document_code' => 'GRS TAHAP 2-5007734805',
            'no_grs' => '5007734805',
            'no_po' => '5000009999',
            'verif_no_grs' => '5007734805',
            'verif_no_po' => '5000009999',
            'lokasi_penerimaan' => 'Gudang Banyuwangi',
            'tanggal_penerimaan' => '2026-11-18',
            'material_code' => '5000232',
            'nama_barang' => 'SACK:UREA GRANUL;PIHC;SUB;50KG',
        ]],
    ]);

    $precheckRes->assertOk()
        ->assertJsonPath('results.0.status', 'warning')
        ->assertJsonPath('results.0.reason_code', 'auto_create_do')
        ->assertJsonPath('results.0.will_auto_create_do', true)
        ->assertJsonPath('results.0.will_auto_create_po', true)
        ->assertJsonPath('results.0.auto_receiver_name', 'Arief')
        ->assertJsonPath('results.0.auto_location_name', 'GUDANG BANYUWANGI');

    $commitKarung = $this->actingAs($actor)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'pair',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '1',
        'no_grs' => '5007734805',
        'no_po' => '5000009999',
        'no_do' => '08517/08518',
        'lokasi_penerimaan' => 'Gudang Banyuwangi',
        'tanggal_penerimaan' => '2026-11-18',
        'material_code' => '5000232',
        'nama_barang' => 'SACK:UREA GRANUL;PIHC;SUB;50KG',
        'slip_file' => $slipKarung,
        'verif_file' => $verifKarung,
    ]);

    $commitKarung->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('auto_created_do', true)
        ->assertJsonPath('auto_created_po', true)
        ->assertJsonPath('auto_created_location', true)
        ->assertJsonPath('auto_receiver_name', 'Arief')
        ->assertJsonPath('auto_location_name', 'GUDANG BANYUWANGI')
        ->assertJsonPath('status', 'Terverifikasi')
        ->assertJsonPath('email_status', 'sent');

    $createdLoc = LocationReceiving::where('name', 'GUDANG BANYUWANGI')->first();
    expect($createdLoc)->not->toBeNull();

    $createdPo = PurchaseOrderIssued::where('purchase_order_no', '5000009999')->first();
    expect($createdPo)->not->toBeNull()
        ->and($createdPo->material_type)->toBe('ZPM');

    $createdDo = DeliveryOrderReceipt::where('document_code', 'GRS TAHAP 2-5007734805')->first();
    expect($createdDo)->not->toBeNull()
        ->and($createdDo->received_date->toDateString())->toBe('2026-11-18')
        ->and((int) $createdDo->received_by)->toBe($arief->id)
        ->and($createdDo->current_location)->toBe('GUDANG BANYUWANGI');

    $receiptKarung = InvoicingReceipt::where('no_po', '5000009999')->first();
    expect($receiptKarung)->not->toBeNull()
        ->and($receiptKarung->material_type)->toBe('ZPM')
        ->and((int) $receiptKarung->pic_id)->toBe($actor->id)
        ->and($receiptKarung->status)->toBe('Terverifikasi');

    // 2. Sparepart (ZSP) tanpa DO -> Penerima = Michael Siburian; Bahan Baku (ZRM) tanpa DO -> Penerima = Dio Indranata
    $service = app(CombinedGrsVerificationService::class);
    expect($service->resolveAutoReceiverInfo('ZPM')['user_id'])->toBe($arief->id)
        ->and($service->resolveAutoReceiverInfo('ZSP')['user_id'])->toBe($michael->id)
        ->and($service->resolveAutoReceiverInfo('Non Stock')['user_id'])->toBe($michael->id)
        ->and($service->resolveAutoReceiverInfo('ZRM')['user_id'])->toBe($dio->id)
        ->and($service->resolveAutoReceiverInfo('ZSM')['user_id'])->toBe($dio->id);
});

test('Chrome PDF.js viewer printed Verifikasi PDF (header/footer text > 150 chars, image body) triggers needs_ocr=true and accepts client OCR metadata', function (): void {
    $user = User::create([
        'name' => 'Staff PDFJS',
        'email' => 'pdfjs_staff@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    // Simulasikan PDF cetak Chrome PDF.js viewer dari Digital Office (hanya punya header/footer teks, body gambar kosong)
    $chromePrintPdf = makeTextPdfUpload(
        'Verifikasi_Karung_Tahap3.pdf',
        '11/24/26, 7:51 PM PDF.js viewer https://dof.pupuk-indonesia.com/FileHandling/Print/53e0802c-d832-4c7a-bc44-d4bc2432bf1b?type=PRINT_DOC&hmm=oprx 1/1'
    );

    // 1. Inspect awal WAJIB menandai needs_ocr = true walau teks header/footer > 150 karakter
    $firstInspect = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.inspect'), [
        'file' => $chromePrintPdf,
        'original_name' => 'Verifikasi_Karung_Tahap3.pdf',
    ]);

    $firstInspect->assertOk()
        ->assertJsonPath('data.needs_ocr', true)
        ->assertJsonPath('data.no_grs', null);

    // 2. Re-inspect setelah OCR client-side mengisi metadata + ocr_done=1
    $secondInspect = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.inspect'), [
        'file' => $chromePrintPdf,
        'original_name' => 'Verifikasi_Karung_Tahap3.pdf',
        'ocr_done' => '1',
        'jenis' => 'GRS',
        'role' => 'verifikasi_grs',
        'no_grs' => '5007754968',
        'no_po' => '5000009408',
        'no_do' => '20261108407',
        'lokasi_penerimaan' => 'Gudang Banyuwangi',
    ]);

    $secondInspect->assertOk()
        ->assertJsonPath('data.needs_ocr', false)
        ->assertJsonPath('data.role', 'verifikasi_grs')
        ->assertJsonPath('data.jenis', 'GRS')
        ->assertJsonPath('data.no_grs', '5007754968')
        ->assertJsonPath('data.no_po', '5000009408')
        ->assertJsonPath('data.no_do', '20261108407')
        ->assertJsonPath('data.lokasi_penerimaan', 'Gudang Banyuwangi');
});

test('GrsPdfParserService extracts vendor_name cleanly without bleeding into previous address line', function (): void {
    $parser = app(GrsPdfParserService::class);

    $rawSapHeader = "Ciruas Kab. Serang \n\nJl. Raya Serang KM. 80 Cimiung, Kas \n\nMURNI MAPAN MANDIRI, PT. \n\n: \n\n: \n\nNama Vendor \n\nAlamat Vendor \n\nGOODS RECEIPT SLIP \nNo Release GR : 5007734805\nNo PO : 5000009407";
    $parsed = $parser->parse($rawSapHeader);

    expect($parsed['vendor_name'])->toBe('MURNI MAPAN MANDIRI, PT.')
        ->and($parsed['no_grs'])->toBe('5007734805')
        ->and($parsed['no_po'])->toBe('5000009407');
});

test('Skipped email can be updated with vendor_email and resent via resend-email endpoint', function (): void {
    fakeCombinedZimbraSuccess();

    $user = User::create([
        'name' => 'Staff Resend',
        'email' => 'resend_staff@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    // Vendor tanpa alamat email
    $fixture = createEligibleDoFixture('PKT-DO-9901', '5300069901', 'SJ-9901', 'PT Tanpa Email', '');

    $slip = makeTextPdfUpload('PKT-DO-9901.pdf', 'GOODS RECEIPT SLIP No Release GR : 5007990101 No PO : 5300069901');
    $verif = makeTextPdfUpload('Verif_9901.pdf', 'VERIFIKASI PENERIMAAN BARANG Nomor GRS (105) 5007990101 Nomor PO 5300069901');

    // 1. Commit awal -> tersimpan & Terverifikasi, namun email_status = skipped
    $commitRes = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'pair',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '1',
        'no_grs' => '5007990101',
        'no_po' => '5300069901',
        'slip_file' => $slip,
        'verif_file' => $verif,
    ]);

    $commitRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('status', 'Terverifikasi')
        ->assertJsonPath('email_status', 'skipped');

    $receiptId = $commitRes->json('receipt_id');

    // 2. Email format tidak valid -> ditolak 422 dengan pesan jelas
    $invalidRes = $this->actingAs($user)->postJson(route('filament.admin.grs-rdtv.combined_upload.resend_email'), [
        'receipt_id' => $receiptId,
        'vendor_email' => 'bukan-email-valid',
    ]);
    $invalidRes->assertStatus(422)
        ->assertJsonPath('success', false);

    // 3. Isi email vendor valid & kirim ulang -> tersimpan ke receipt & master vendor, email terkirim!
    $resendRes = $this->actingAs($user)->postJson(route('filament.admin.grs-rdtv.combined_upload.resend_email'), [
        'receipt_id' => $receiptId,
        'vendor_email' => 'info@tanpaemail.test',
    ]);
    $resendRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('email_status', 'sent')
        ->assertJsonPath('email_vendor', 'info@tanpaemail.test');

    expect(InvoicingReceipt::find($receiptId)->email_vendor)->toBe('info@tanpaemail.test')
        ->and($fixture['vendor']->fresh()->email)->toContain('info@tanpaemail.test');
});

test('Re-uploading downloaded Slip with stored timestamp_hash suffix matches existing DO without duplicating DO or Invoice', function (): void {
    fakeCombinedZimbraSuccess();

    $user = User::create([
        'name' => 'Staff Suffix Dedup',
        'email' => 'suffix_dedup@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    createEligibleDoFixture('5000009305-01-S-PKT04726-17112026-TAHAP5SCI', '5000009305', 'S-PKT04726');

    // 1. Unggah Slip Saja awal
    $firstSlip = makeTextPdfUpload('5000009305-01-S-PKT04726-17112026-TAHAP5SCI.pdf', 'GOODS RECEIPT SLIP No Release GR : 5007761421 No PO : 5000009305');
    $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'slip_only',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '0',
        'no_grs' => '5007761421',
        'no_po' => '5000009305',
        'slip_file' => $firstSlip,
    ])->assertOk();

    $existingReceipt = InvoicingReceipt::where('no_grs', '5007761421')->first();
    expect($existingReceipt)->not->toBeNull();

    // 2. Unggah ulang Slip yang diunduh dengan akhiran __20261124083036_p96zzg + Verifikasi
    $downloadedSlip = makeTextPdfUpload('5000009305-01-S-PKT04726-17112026-TAHAP5SCI__20261124083036_p96zzg.pdf', 'GOODS RECEIPT SLIP No Release GR : 5007761421 No PO : 5000009305');
    $verif = makeTextPdfUpload('5000009305-Verifikasi-TAHAP5SCI.pdf', 'VERIFIKASI PENERIMAAN BARANG Nomor GR (101) 5007761421 Nomor PO 5000009305');

    $inspectRes = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.inspect'), [
        'file' => $downloadedSlip,
    ]);
    $inspectRes->assertOk()
        ->assertJsonPath('data.document_code', '5000009305-01-S-PKT04726-17112026-TAHAP5SCI')
        ->assertJsonPath('data.filename_matches_do', true);

    $precheckRes = $this->actingAs($user)->postJson(route('filament.admin.grs-rdtv.combined_upload.precheck'), [
        'transaction_date' => '2026-11-24',
        'rows' => [[
            'row_id' => 'suffix_pair',
            'mode' => 'pair',
            'jenis' => 'GRS',
            'document_code' => '5000009305-01-S-PKT04726-17112026-TAHAP5SCI__20261124083036_p96zzg',
            'no_grs' => '5007761421',
            'no_po' => '5000009305',
            'verif_no_grs' => '5007761421',
            'verif_no_po' => '5000009305',
        ]],
    ]);
    $precheckRes->assertOk()
        ->assertJsonPath('results.0.reason_code', 'reuse_existing_slip')
        ->assertJsonPath('results.0.will_auto_create_do', false)
        ->assertJsonPath('results.0.target_receipt_id', $existingReceipt->id);

    $commitRes = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'pair',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '1',
        'no_grs' => '5007761421',
        'no_po' => '5000009305',
        'slip_file' => $downloadedSlip,
        'verif_file' => $verif,
    ]);
    $commitRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('receipt_id', $existingReceipt->id)
        ->assertJsonPath('reused_existing_slip', true)
        ->assertJsonPath('status', 'Terverifikasi');

    expect(DeliveryOrderReceipt::count())->toBe(1)
        ->and(InvoicingReceipt::count())->toBe(1)
        ->and($existingReceipt->fresh()->status)->toBe('Terverifikasi')
        ->and($existingReceipt->fresh()->dokumen_verifikasi_grs)->toStartWith('verifikasi-grs/');
});

test('Uploading renamed Slip whose No. GRS already exists reuses existing Invoice instead of auto-creating duplicate DO and Invoice', function (): void {
    fakeCombinedZimbraSuccess();

    $user = User::create([
        'name' => 'Staff Renamed Dedup',
        'email' => 'renamed_dedup@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    createEligibleDoFixture('PKT-DO-7701', '5000009305', 'SJ-7701');

    // 1. Unggah Slip Saja awal
    $firstSlip = makeTextPdfUpload('PKT-DO-7701.pdf', 'GOODS RECEIPT SLIP No Release GR : 5007761425 No PO : 5000009305');
    $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'slip_only',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '0',
        'no_grs' => '5007761425',
        'no_po' => '5000009305',
        'slip_file' => $firstSlip,
    ])->assertOk();

    $existingReceipt = InvoicingReceipt::where('no_grs', '5007761425')->first();
    expect($existingReceipt)->not->toBeNull();

    // 2. Unggah ulang dengan nama berkas berbeda total, tetapi No. GRS sama (5007761425)
    $renamedSlip = makeTextPdfUpload('Slip_Karung_Revisi_Final.pdf', 'GOODS RECEIPT SLIP No Release GR : 5007761425 No PO : 5000009305');
    $verif = makeTextPdfUpload('Verif_Karung_Final.pdf', 'VERIFIKASI PENERIMAAN BARANG Nomor GR (101) 5007761425 Nomor PO 5000009305');

    $precheckRes = $this->actingAs($user)->postJson(route('filament.admin.grs-rdtv.combined_upload.precheck'), [
        'transaction_date' => '2026-11-24',
        'rows' => [[
            'row_id' => 'renamed_pair',
            'mode' => 'pair',
            'jenis' => 'GRS',
            'document_code' => 'Slip_Karung_Revisi_Final',
            'no_grs' => '5007761425',
            'no_po' => '5000009305',
            'verif_no_grs' => '5007761425',
            'verif_no_po' => '5000009305',
        ]],
    ]);
    $precheckRes->assertOk()
        ->assertJsonPath('results.0.status', 'warning')
        ->assertJsonPath('results.0.reason_code', 'reuse_existing_slip')
        ->assertJsonPath('results.0.will_auto_create_do', false)
        ->assertJsonPath('results.0.target_receipt_id', $existingReceipt->id);

    $commitRes = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'pair',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '1',
        'no_grs' => '5007761425',
        'no_po' => '5000009305',
        'slip_file' => $renamedSlip,
        'verif_file' => $verif,
    ]);
    $commitRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('receipt_id', $existingReceipt->id)
        ->assertJsonPath('reused_existing_slip', true)
        ->assertJsonPath('status', 'Terverifikasi');

    expect(DeliveryOrderReceipt::count())->toBe(1)
        ->and(InvoicingReceipt::count())->toBe(1)
        ->and($existingReceipt->fresh()->status)->toBe('Terverifikasi')
        ->and($existingReceipt->fresh()->dokumen_verifikasi_grs)->toStartWith('verifikasi-grs/');
});

test('Vendor::findBestMatch strictly prioritizes exact match, prevents short-name hijacking, and refuses ambiguous partials', function (): void {
    Vendor::create(['name' => 'MANDIRI', 'vendor_number' => 'V-SHORT', 'email' => 'short@wrong.test']);
    Vendor::create(['name' => 'MURNI MAPAN MAKMUR', 'vendor_number' => 'V-MAKMUR', 'email' => 'makmur@wrong.test']);
    $mandiri = Vendor::create(['name' => 'MURNI MAPAN MANDIRI', 'vendor_number' => 'V-MANDIRI', 'email' => 'info@murnimapan.com']);

    // 1. Exact normalized match menang atas vendor lebih awal di tabel
    expect(Vendor::findBestMatch(null, ['MURNI MAPAN MANDIRI, PT.'])?->id)->toBe($mandiri->id)
        ->and(Vendor::findBestMatch(null, ['PT. MURNI MAPAN MANDIRI'])?->id)->toBe($mandiri->id);

    // 2. Reverse-contain dengan awalan nyasar tetap cocok ke nama terpanjang ("MURNI MAPAN MANDIRI"), BUKAN "MANDIRI"
    expect(Vendor::findBestMatch(null, ['Kas MURNI MAPAN MANDIRI, PT.'])?->id)->toBe($mandiri->id);

    // 3. Partial ambigu ("MURNI MAPAN" cocok 2 vendor berbeda) tidak boleh menebak vendor yang salah
    expect(Vendor::findBestMatch(null, ['MURNI MAPAN']))->toBeNull();
});

test('Precheck blocks duplicate No. GRS inside the same upload batch even with different filenames', function (): void {
    $user = User::create([
        'name' => 'Staff Batch Dup',
        'email' => 'batch_dup@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    $precheck = $this->actingAs($user)->postJson(route('filament.admin.grs-rdtv.combined_upload.precheck'), [
        'transaction_date' => '2026-11-24',
        'rows' => [
            [
                'row_id' => 'row_1',
                'mode' => 'pair',
                'jenis' => 'GRS',
                'document_code' => '5000009305-01-TAHAP5SCI',
                'no_grs' => '5007769999',
                'no_po' => '5000009305',
                'verif_no_grs' => '5007769999',
                'verif_no_po' => '5000009305',
            ],
            [
                'row_id' => 'row_2',
                'mode' => 'pair',
                'jenis' => 'GRS',
                'document_code' => '5000009305-01-TAHAP5SCI_COPY',
                'no_grs' => '5007769999',
                'no_po' => '5000009305',
                'verif_no_grs' => '5007769999',
                'verif_no_po' => '5000009305',
            ],
        ],
    ]);

    $precheck->assertOk()
        ->assertJsonPath('results.0.reason_code', 'auto_create_do')
        ->assertJsonPath('results.1.status', 'blocked')
        ->assertJsonPath('results.1.reason_code', 'duplicate_in_batch');
});

test('Verifying legacy Karung invoice auto-upgrades material_type to ZPM and backfills missing vendor & email', function (): void {
    fakeCombinedZimbraSuccess();

    $user = User::create([
        'name' => 'Staff Upgrade ZPM',
        'email' => 'upgrade_zpm@example.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    $vendor = Vendor::create([
        'name' => 'MURNI MAPAN MANDIRI',
        'vendor_number' => '1000003593',
        'email' => 'info@murnimapan.com',
    ]);

    $batch = GrsRdtv::create([
        'transaction_date' => '2026-11-24',
        'category' => 'GRS',
        'created_by' => $user->id,
    ]);
    $slipPath = 'grs-rdtv-docs/legacy-karung-slip.pdf';
    Storage::disk('public')->put($slipPath, '%PDF-1.4 dummy slip');
    $item = $batch->grsRdtvItems()->create([
        'document_code' => 'LEGACY-KARUNG-01',
        'file_path' => $slipPath,
        'status' => 'Matched',
    ]);

    // Invoice lama: material_type masih Non Stock, vendor_id & email_vendor masih kosong, vendor_name pakai ", PT."
    $legacyReceipt = InvoicingReceipt::create([
        'grs_rdtv_item_id' => $item->id,
        'jenis' => 'GRS',
        'no_po' => '5000009407',
        'no_grs' => '5007739999',
        'material_type' => 'Non Stock',
        'nama_barang' => 'SACK:UREA;PIHC;SUB;50KG',
        'vendor_id' => null,
        'vendor_name' => 'MURNI MAPAN MANDIRI, PT.',
        'email_vendor' => null,
        'status' => 'Menunggu Verifikasi',
        'dokumen_verifikasi_grs' => $slipPath,
    ]);

    $verif = makeTextPdfUpload('Verif_Legacy_Karung.pdf', 'VERIFIKASI PENERIMAAN BARANG Nomor GR (101) 5007739999 Nomor PO 5000009407');

    $res = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'verif_only',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '1',
        'target_receipt_id' => $legacyReceipt->id,
        'no_grs' => '5007739999',
        'no_po' => '5000009407',
        'verif_file' => $verif,
    ]);

    $res->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('status', 'Terverifikasi')
        ->assertJsonPath('email_status', 'sent');

    $fresh = $legacyReceipt->fresh();
    expect($fresh->material_type)->toBe('ZPM')
        ->and($fresh->vendor_id)->toBe($vendor->id)
        ->and($fresh->email_vendor)->toBe('info@murnimapan.com')
        ->and((int) $fresh->pic_id)->toBe($user->id);
});

test('Combined upload assigns uploader as PIC and overwrites existing PIC from Penerimaan GRS upload (Alex -> Rizki)', function (): void {
    fakeCombinedZimbraSuccess();

    $adminSparepart = User::create([
        'name' => 'Admin Sparepart',
        'email' => 'admin_sparepart@example.com',
        'password' => bcrypt('password'),
    ]);
    $adminSparepart->assignRole('Staff Invoice');

    $alex = User::create([
        'name' => 'Alex',
        'email' => 'alex@example.com',
        'password' => bcrypt('password'),
    ]);
    $alex->assignRole('Staff Invoice');

    $rizki = User::create([
        'name' => 'Rizki',
        'email' => 'rizki@example.com',
        'password' => bcrypt('password'),
    ]);
    $rizki->assignRole('Staff Invoice');

    // Aturan PIC otomatis Penerimaan untuk STOK diarahkan ke Alex
    $stokRule = PicMaterialAssignment::create([
        'material_type' => 'STOK',
        'assignment_mode' => 'user',
        'user_id' => $alex->id,
    ]);
    $stokRule->users()->sync([$alex->id]);

    createEligibleDoFixture('PKT-DO-9565', '5300069565', 'SJ-9565');

    // 1. Admin Sparepart mengunggah GRS 5007769565 di menu Penerimaan -> PIC otomatis menjadi Alex (bukan pengunggah)
    $penerimaanSlip = makeTextPdfUpload('PKT-DO-9565.pdf', 'GOODS RECEIPT SLIP No Release GR : 5007769565 No PO : 5300069565');
    $penerimaanBatch = GrsRdtv::create([
        'transaction_date' => '2026-11-24',
        'category' => 'GRS',
        'created_by' => $adminSparepart->id,
    ]);

    app(GrsRdtvProcessingService::class)->processUploads($penerimaanBatch, [$penerimaanSlip]);

    $receipt = InvoicingReceipt::where('no_grs', '5007769565')->first();
    expect($receipt)->not->toBeNull()
        ->and((int) $receipt->pic_id)->toBe($alex->id);

    // 2. Rizki mengunggah Gabungan GRS/RDTV & Verifikasi untuk 5007769565 (pair reuse slip) -> PIC berpindah dari Alex ke Rizki
    $combinedSlip = makeTextPdfUpload('PKT-DO-9565.pdf', 'GOODS RECEIPT SLIP No Release GR : 5007769565 No PO : 5300069565');
    $combinedVerif = makeTextPdfUpload('Verif_5007769565.pdf', 'VERIFIKASI PENERIMAAN BARANG Nomor GRS (105) 5007769565 Nomor PO 5300069565');

    $pairRes = $this->actingAs($rizki)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'pair',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '1',
        'no_grs' => '5007769565',
        'no_po' => '5300069565',
        'slip_file' => $combinedSlip,
        'verif_file' => $combinedVerif,
    ]);

    $pairRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('receipt_id', $receipt->id)
        ->assertJsonPath('pic_id', $rizki->id)
        ->assertJsonPath('pic_name', 'Rizki')
        ->assertJsonPath('status', 'Terverifikasi');

    expect(InvoicingReceipt::where('no_grs', '5007769565')->count())->toBe(1)
        ->and((int) $receipt->fresh()->pic_id)->toBe($rizki->id);

    // 3. Upload Gabungan baru (belum ada di Penerimaan) oleh Rizki -> langsung menetapkan Rizki sebagai PIC, bukan Alex
    createEligibleDoFixture('PKT-DO-9566', '5300069566', 'SJ-9566');
    $newSlip = makeTextPdfUpload('PKT-DO-9566.pdf', 'GOODS RECEIPT SLIP No Release GR : 5007769566 No PO : 5300069566');

    $newRes = $this->actingAs($rizki)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'slip_only',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '0',
        'no_grs' => '5007769566',
        'no_po' => '5300069566',
        'slip_file' => $newSlip,
    ]);

    $newRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('pic_id', $rizki->id)
        ->assertJsonPath('pic_name', 'Rizki');

    $newReceipt = InvoicingReceipt::where('no_grs', '5007769566')->first();
    expect($newReceipt)->not->toBeNull()
        ->and((int) $newReceipt->pic_id)->toBe($rizki->id);

    // 4. Upload Gabungan mode verif_only oleh Alex atas invoice milik Rizki -> PIC berpindah ke Alex (pengunggah)
    $verifOnlyFile = makeTextPdfUpload('Verif_5007769566.pdf', 'VERIFIKASI PENERIMAAN BARANG Nomor GRS (105) 5007769566 Nomor PO 5300069566');

    $verifOnlyRes = $this->actingAs($alex)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'verif_only',
        'jenis' => 'GRS',
        'transaction_date' => '2026-11-24',
        'send_email' => '1',
        'no_grs' => '5007769566',
        'no_po' => '5300069566',
        'verif_file' => $verifOnlyFile,
    ]);

    $verifOnlyRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('pic_id', $alex->id)
        ->assertJsonPath('pic_name', 'Alex');

    expect((int) $newReceipt->fresh()->pic_id)->toBe($alex->id);
});

test('Combined upload attaches Slip GRS and Verifikasi to existing CSV-imported InvoicingReceipt without creating duplicate or shifting month', function (): void {
    fakeCombinedZimbraSuccess();

    $user = User::create([
        'name' => 'Andereyan Muhammat',
        'email' => 'andereyan@receiving.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    // Simulasikan kondisi nyata PO 5300066344: DO sudah ada & eligible (Post 103 + QC Kembali),
    // dan Invoice Barang sudah lebih dulu masuk dari impor CSV Monitoring Barang pada 2 Desember 2026
    // tanpa berkas Slip GRS maupun Verifikasi GRS.
    $fixture = createEligibleDoFixture(
        docCode: '5300066344-05-66344-24112026',
        poNo: '5300066344',
        doNo: '66344',
        vendorName: 'Kawan Lama Solusi',
        vendorEmail: 'group.pupuk@kawanlama.com',
    );

    $csvReceipt = InvoicingReceipt::create([
        'grs_rdtv_item_id' => null,
        'delivery_order_receipt_id' => $fixture['do']->id,
        'purchase_order_issued_id' => $fixture['po']->id,
        'vendor_id' => $fixture['vendor']->id,
        'pic_id' => $user->id,
        'tanggal_terima_grs' => '2026-12-02',
        'jenis' => 'GRS',
        'kategori_barang' => 'Sparepart',
        'no_grs' => '5007774520',
        'no_po' => '5300066344',
        'no_do' => '66344',
        'material_type' => 'Non Stock',
        'vendor_name' => 'Kawan Lama Solusi',
        'deskripsi' => "1. AIR QUICK PLUG 1/4 INCH PH-20\n2. AIR QUICK PLUG 3/8 INCH PM-30",
        'nama_barang' => 'AIR QUICK PLUG 1/4 INCH PH-20, AIR QUICK PLUG 3/8 INCH PM-30',
        'email_vendor' => 'group.pupuk@kawanlama.com',
        'qty_penagihan' => 600,
        'qty_po' => 600,
        'uoi' => 'EA',
        'dokumen_verifikasi_grs' => null,
        'status' => 'Menunggu Verifikasi',
    ]);

    // 1. Precheck harus mengenali Invoice Barang eksisting (#csvReceipt) dengan status ready
    $precheckRes = $this->actingAs($user)->postJson(route('filament.admin.grs-rdtv.combined_upload.precheck'), [
        'transaction_date' => '2026-12-02',
        'rows' => [[
            'row_id' => 'csv_pair_1',
            'mode' => 'pair',
            'jenis' => 'GRS',
            'document_code' => '5300066344-05-66344-24112026',
            'no_grs' => '5007774520',
            'no_po' => '5300066344',
            'verif_no_grs' => '5007774520',
            'verif_no_po' => '5300066344',
        ]],
    ]);

    $precheckRes->assertOk()
        ->assertJsonPath('results.0.status', 'ready')
        ->assertJsonPath('results.0.reason_code', 'attach_to_existing_receipt')
        ->assertJsonPath('results.0.target_receipt_id', $csvReceipt->id);

    // 2. Commit pasangan Slip (dengan Tanggal Release GR bulan sebelumnya: 30.11.2026) + Surat Verifikasi
    $slip = makeTextPdfUpload(
        '5300066344-05-66344-24112026.pdf',
        'GOODS RECEIPT SLIP No Release GR : 5007774520 No PO : 5300066344 Tanggal Release GR : 30.11.2026 Delivery Date 18.12.2026'
    );
    $verif = makeTextPdfUpload(
        'Verifikasi_5007774520.pdf',
        'VERIFIKASI PENERIMAAN BARANG Nomor GRS (105) 5007774520 Nomor PO 5300066344'
    );

    $commitRes = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'pair',
        'jenis' => 'GRS',
        'transaction_date' => '2026-12-02',
        'send_email' => '1',
        'no_grs' => '5007774520',
        'no_po' => '5300066344',
        'target_receipt_id' => $csvReceipt->id,
        'slip_file' => $slip,
        'verif_file' => $verif,
    ]);

    $commitRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('receipt_id', $csvReceipt->id)
        ->assertJsonPath('status', 'Terverifikasi')
        ->assertJsonPath('email_status', 'sent');

    // Tidak boleh ada duplikat InvoicingReceipt; berkas Slip & Verifikasi menempel langsung di $csvReceipt
    // dan tanggal_terima_grs (Desember) serta deskripsi multi-item dari CSV tetap utuh.
    expect(InvoicingReceipt::where('no_po', '5300066344')->count())->toBe(1)
        ->and(GrsRdtvItem::count())->toBe(1)
        ->and($fixture['do']->fresh()->status)->toBe('GRS');

    $freshReceipt = $csvReceipt->fresh(['grsRdtvItem']);
    expect($freshReceipt->grs_rdtv_item_id)->not->toBeNull()
        ->and($freshReceipt->dokumen_grs)->toStartWith('grs-rdtv-docs/5300066344-05-66344-24112026__')
        ->and($freshReceipt->dokumen_verifikasi_grs)->toStartWith('verifikasi-grs/')
        ->and($freshReceipt->status)->toBe('Terverifikasi')
        ->and($freshReceipt->tanggal_terima_grs->format('Y-m-d'))->toBe('2026-12-02')
        ->and($freshReceipt->kategori_barang)->toBe('Sparepart')
        ->and($freshReceipt->deskripsi)->toBe("1. AIR QUICK PLUG 1/4 INCH PH-20\n2. AIR QUICK PLUG 3/8 INCH PM-30")
        ->and((float) $freshReceipt->subtotal_exclude_ppn)->toBe(750000.0);

    Storage::disk('public')->assertExists($freshReceipt->dokumen_grs);
    Storage::disk('public')->assertExists($freshReceipt->dokumen_verifikasi_grs);

    expect(InvoicingEmailLog::where('invoicing_receipt_id', $csvReceipt->id)->where('status', 'sent')->exists())->toBeTrue();

    // 3. Pastikan status 'Selesai' pada baris CSV eksisting tidak pernah diturunkan menjadi 'Terverifikasi'
    $fixtureDone = createEligibleDoFixture(
        docCode: '5300067288-05-RG26-02468-25112026',
        poNo: '5300067288',
        doNo: 'RG26-02468',
        vendorName: 'RASI GEMILANG',
        vendorEmail: 'marketing@rasigem.com',
    );

    $doneCsvReceipt = InvoicingReceipt::create([
        'grs_rdtv_item_id' => null,
        'delivery_order_receipt_id' => $fixtureDone['do']->id,
        'purchase_order_issued_id' => $fixtureDone['po']->id,
        'vendor_id' => $fixtureDone['vendor']->id,
        'pic_id' => $user->id,
        'tanggal_terima_grs' => '2026-12-02',
        'jenis' => 'GRS',
        'no_grs' => '5007774521',
        'no_po' => '5300067288',
        'no_do' => 'RG26-02468',
        'no_invoice' => 'INV-RG-2026-01',
        'status' => 'Selesai',
    ]);

    $slipDone = makeTextPdfUpload(
        '5300067288-05-RG26-02468-25112026.pdf',
        'GOODS RECEIPT SLIP No Release GR : 5007774521 No PO : 5300067288 Tanggal Release GR : 30.11.2026'
    );
    $verifDone = makeTextPdfUpload(
        'Verifikasi_5007774521.pdf',
        'VERIFIKASI PENERIMAAN BARANG Nomor GRS (105) 5007774521 Nomor PO 5300067288'
    );

    $commitDone = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'pair',
        'jenis' => 'GRS',
        'transaction_date' => '2026-12-02',
        'send_email' => '0',
        'no_grs' => '5007774521',
        'no_po' => '5300067288',
        'slip_file' => $slipDone,
        'verif_file' => $verifDone,
    ]);

    $commitDone->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('receipt_id', $doneCsvReceipt->id)
        ->assertJsonPath('status', 'Selesai');

    expect(InvoicingReceipt::where('no_po', '5300067288')->count())->toBe(1)
        ->and($doneCsvReceipt->fresh()->status)->toBe('Selesai')
        ->and($doneCsvReceipt->fresh()->grs_rdtv_item_id)->not->toBeNull()
        ->and($doneCsvReceipt->fresh()->dokumen_verifikasi_grs)->toStartWith('verifikasi-grs/');
});

test('Combined upload matches multiline CSV no_grs token-safely and links unattached PO+DO CSV rows without duplicating', function (): void {
    fakeCombinedZimbraSuccess();

    $user = User::create([
        'name' => 'Staff Anti Dup',
        'email' => 'antidup@receiving.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    // Kasus A: Baris CSV memiliki multiline No. GRS ("5007779001\n5007779002") tanpa berkas Slip
    $fixtureMulti = createEligibleDoFixture(
        docCode: '5300069001-01-DO9001-01122026',
        poNo: '5300069001',
        doNo: 'DO-9001',
        vendorName: 'PT Multi GRS',
        vendorEmail: 'multi@vendor.test',
    );
    $csvMultiReceipt = InvoicingReceipt::create([
        'grs_rdtv_item_id' => null,
        'delivery_order_receipt_id' => $fixtureMulti['do']->id,
        'purchase_order_issued_id' => $fixtureMulti['po']->id,
        'vendor_id' => $fixtureMulti['vendor']->id,
        'tanggal_terima_grs' => '2026-12-02',
        'jenis' => 'GRS',
        'no_grs' => "5007779001\n5007779002",
        'no_po' => '5300069001',
        'no_do' => 'DO-9001',
        'status' => 'Menunggu Verifikasi',
    ]);

    // Precheck untuk substring yang bukan token penuh ('500777900') TIDAK boleh salah cocok
    $precheckWrongSub = $this->actingAs($user)->postJson(route('filament.admin.grs-rdtv.combined_upload.precheck'), [
        'transaction_date' => '2026-12-02',
        'rows' => [[
            'row_id' => 'sub_check',
            'mode' => 'pair',
            'jenis' => 'GRS',
            'document_code' => '5300069001-01-DO9001-01122026',
            'no_grs' => '500777900',
            'no_po' => '5300069001',
            'verif_no_grs' => '500777900',
            'verif_no_po' => '5300069001',
        ]],
    ]);
    $precheckWrongSub->assertOk()->assertJsonPath('results.0.target_receipt_id', null);

    // Precheck & Commit untuk token tepat '5007779001' harus menempel ke $csvMultiReceipt tanpa duplikat
    $slipMulti = makeTextPdfUpload(
        '5300069001-01-DO9001-01122026.pdf',
        'GOODS RECEIPT SLIP No Release GR : 5007779001 No PO : 5300069001'
    );
    $verifMulti = makeTextPdfUpload(
        'Verif_5007779001.pdf',
        'VERIFIKASI PENERIMAAN BARANG Nomor GRS (105) 5007779001 Nomor PO 5300069001'
    );

    $commitMulti = $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'pair',
        'jenis' => 'GRS',
        'transaction_date' => '2026-12-02',
        'send_email' => '0',
        'no_grs' => '5007779001',
        'no_po' => '5300069001',
        'slip_file' => $slipMulti,
        'verif_file' => $verifMulti,
    ]);

    $commitMulti->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('receipt_id', $csvMultiReceipt->id);

    expect(InvoicingReceipt::where('no_po', '5300069001')->count())->toBe(1)
        ->and($csvMultiReceipt->fresh()->grs_rdtv_item_id)->not->toBeNull()
        ->and($csvMultiReceipt->fresh()->dokumen_verifikasi_grs)->toStartWith('verifikasi-grs/');

    // Kasus B: Baris CSV dengan No. GRS kosong & belum tertaut DO (delivery_order_receipt_id null),
    // namun No. PO & No. DO cocok -> upload Slip lewat GrsRdtvProcessingService harus menautkan tanpa duplikat
    $fixturePoDo = createEligibleDoFixture(
        docCode: '5300069002-01-SJ9002-01122026',
        poNo: '5300069002',
        doNo: 'SJ/9002',
        vendorName: 'PT PO DO Fallback',
        vendorEmail: 'podo@vendor.test',
    );
    $csvBlankGrsReceipt = InvoicingReceipt::create([
        'grs_rdtv_item_id' => null,
        'delivery_order_receipt_id' => null,
        'tanggal_terima_grs' => '2026-12-02',
        'jenis' => 'GRS',
        'no_grs' => null,
        'no_po' => '5300069002',
        'no_do' => 'SJ-9002',
        'status' => 'Menunggu Verifikasi',
    ]);

    $batch = GrsRdtv::create([
        'transaction_date' => '2026-12-02',
        'category' => 'GRS',
        'created_by' => $user->id,
    ]);
    $slipPoDo = makeTextPdfUpload(
        '5300069002-01-SJ9002-01122026.pdf',
        'GOODS RECEIPT SLIP No Release GR : 5007779009 No PO : 5300069002 Tanggal Release GR : 28.11.2026'
    );

    app(GrsRdtvProcessingService::class)->processUploads($batch, [$slipPoDo]);

    expect(InvoicingReceipt::where('no_po', '5300069002')->count())->toBe(1);
    $freshPoDo = $csvBlankGrsReceipt->fresh();
    expect($freshPoDo->grs_rdtv_item_id)->not->toBeNull()
        ->and($freshPoDo->delivery_order_receipt_id)->toBe($fixturePoDo['do']->id)
        ->and($freshPoDo->no_grs)->toBe('5007779009')
        ->and($freshPoDo->tanggal_terima_grs->format('Y-m-d'))->toBe('2026-12-02');
});

test('GRS upload leaves tanggal_terima_koreksi_invoice and lama_pekerjaan null until no_invoice is filled, then auto-sets today and calculates lama_pekerjaan', function (): void {
    fakeCombinedZimbraSuccess();

    $user = User::create([
        'name' => 'Staff Invoice Date',
        'email' => 'invoicedate@receiving.com',
        'password' => bcrypt('password'),
    ]);
    $user->assignRole('Staff Invoice');

    createEligibleDoFixture(
        docCode: '5300069555-01-DO9555-01122026',
        poNo: '5300069555',
        doNo: 'DO-9555',
        vendorName: 'PT Invoice Date Test',
        vendorEmail: 'invdate@vendor.test',
    );

    // 1. Upload Slip GRS + Verifikasi -> belum ada nomor invoice, maka tanggal_terima_koreksi_invoice & lama_pekerjaan wajib null
    $slip = makeTextPdfUpload('5300069555-01-DO9555-01122026.pdf', 'GOODS RECEIPT SLIP No Release GR : 5007779555 No PO : 5300069555 Tanggal Release GR : 30.11.2026');
    $verif = makeTextPdfUpload('Verif_5007779555.pdf', 'VERIFIKASI PENERIMAAN BARANG Nomor GRS (105) 5007779555 Nomor PO 5300069555');

    $this->actingAs($user)->post(route('filament.admin.grs-rdtv.combined_upload.commit'), [
        'mode' => 'pair',
        'jenis' => 'GRS',
        'transaction_date' => '2026-12-02',
        'send_email' => '0',
        'no_grs' => '5007779555',
        'no_po' => '5300069555',
        'slip_file' => $slip,
        'verif_file' => $verif,
    ])->assertOk()->assertJsonPath('success', true);

    $receipt = InvoicingReceipt::where('no_grs', '5007779555')->firstOrFail();
    expect($receipt->no_invoice)->toBeNull()
        ->and($receipt->tanggal_terima_koreksi_invoice)->toBeNull()
        ->and($receipt->lama_pekerjaan)->toBeNull()
        ->and($receipt->getEffectiveLamaPekerjaan())->toBeNull();

    // 2. Nomor Invoice diisi -> tanggal_terima_koreksi_invoice otomatis tercatat hari ini & lama_pekerjaan = 0 hari
    $receipt->update(['no_invoice' => 'INV-2026-9555']);
    $receipt->refresh();

    expect($receipt->tanggal_terima_koreksi_invoice?->format('Y-m-d'))->toBe(now()->toDateString())
        ->and($receipt->lama_pekerjaan)->toBe(0)
        ->and($receipt->getEffectiveLamaPekerjaan())->toBe(0);

    // 3. Jika tanggal terima invoice 3 hari lalu & belum kirim kasir -> getEffectiveLamaPekerjaan() berjalan dinamis = 3 hari
    $receipt->tanggal_terima_koreksi_invoice = now()->subDays(3)->toDateString();
    $receipt->saveQuietly();
    expect($receipt->getEffectiveLamaPekerjaan())->toBe(3);

    // 4. Saat dikirim ke kasir (misal 2 hari setelah terima invoice) -> lama_pekerjaan terkunci 2 hari
    $receipt->update(['tanggal_kirim_kasir' => now()->subDay()->toDateString()]);
    $receipt->refresh();
    expect($receipt->lama_pekerjaan)->toBe(2)
        ->and($receipt->getEffectiveLamaPekerjaan())->toBe(2);

    // 5. Jika Nomor Invoice dikosongkan kembali -> tanggal_terima_koreksi_invoice & lama_pekerjaan kembali null
    $receipt->update([
        'no_invoice' => null,
        'tanggal_kirim_kasir' => null,
    ]);
    $receipt->refresh();
    expect($receipt->tanggal_terima_koreksi_invoice)->toBeNull()
        ->and($receipt->lama_pekerjaan)->toBeNull()
        ->and($receipt->getEffectiveLamaPekerjaan())->toBeNull();
});
