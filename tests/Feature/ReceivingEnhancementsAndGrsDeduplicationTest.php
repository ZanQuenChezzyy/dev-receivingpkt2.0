<?php

use App\Livewire\Frontend\PdNonstockList;
use App\Livewire\Frontend\VendorPoTracking;
use App\Models\DeliveryOrderReceipt;
use App\Models\DeliveryOrderReceiptDetail;
use App\Models\GrsRdtv;
use App\Models\GrsRdtvItem;
use App\Models\InvoicingReceipt;
use App\Models\PurchaseOrderIssued;
use App\Models\Vendor;
use App\Services\GrsRdtvProcessingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('npk')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('vendors')) {
        Schema::create('vendors', function (Blueprint $table): void {
            $table->id();
            $table->string('vendor_number')->nullable();
            $table->string('name');
            $table->text('email')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('location_receivings')) {
        Schema::create('location_receivings', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('warehouse_destinations')) {
        Schema::create('warehouse_destinations', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('purchase_order_issueds')) {
        Schema::create('purchase_order_issueds', function (Blueprint $table): void {
            $table->id();
            $table->string('purchase_order_and_item')->nullable();
            $table->string('purchase_order_no')->nullable();
            $table->string('item_no')->nullable();
            $table->string('material_code')->nullable();
            $table->string('description')->nullable();
            $table->decimal('qty_po', 15, 3)->nullable();
            $table->string('uoi')->nullable();
            $table->string('material_type')->nullable();
            $table->string('mrp_type')->nullable();
            $table->string('vendor_id')->nullable();
            $table->string('vendor_name')->nullable();
            $table->string('currency', 10)->nullable();
            $table->decimal('net_price', 18, 2)->nullable();
            $table->decimal('total_amount_in_lc', 18, 2)->nullable();
            $table->string('requisitioner')->nullable();
            $table->string('po_status')->nullable();
            $table->date('delivery_date_po')->nullable();
            $table->date('date_create')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('delivery_order_receipts')) {
        Schema::create('delivery_order_receipts', function (Blueprint $table): void {
            $table->id();
            $table->string('document_code')->nullable();
            $table->string('delivery_order_no')->nullable();
            $table->date('received_date')->nullable();
            $table->timestamp('physical_received_date')->nullable();
            $table->string('status')->nullable();
            $table->string('stage')->nullable();
            $table->string('receipt_mode')->default('Standard');
            $table->date('post_103')->nullable();
            $table->string('qr_103_code')->nullable();
            $table->string('delay_reason')->nullable();
            $table->text('delay_notes')->nullable();
            $table->date('pending_date')->nullable();
            $table->foreignId('received_by')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('delivery_order_receipt_details')) {
        Schema::create('delivery_order_receipt_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_order_receipt_id');
            $table->foreignId('purchase_order_issued_id')->nullable();
            $table->foreignId('location_receiving_id')->nullable();
            $table->foreignId('warehouse_destination_id')->nullable();
            $table->string('item_no')->nullable();
            $table->string('material_code')->nullable();
            $table->string('description')->nullable();
            $table->decimal('quantity', 15, 3)->default(0);
            $table->string('uoi')->nullable();
            $table->string('mrp_type')->nullable();
            $table->string('material_type')->nullable();
            $table->decimal('total_amount_snapshot', 18, 2)->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('material_issue_details')) {
        Schema::create('material_issue_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('material_issue_id')->nullable();
            $table->foreignId('delivery_order_receipt_detail_id');
            $table->decimal('diserahkan', 15, 3)->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('qc_histories')) {
        Schema::create('qc_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_order_receipt_id');
            $table->string('status');
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('delivery_order_receipt_delay_logs')) {
        Schema::create('delivery_order_receipt_delay_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_order_receipt_id');
            $table->string('delay_reason')->nullable();
            $table->text('delay_notes')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('delivery_order_receipt_termins')) {
        Schema::create('delivery_order_receipt_termins', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_order_receipt_id');
            $table->string('stage')->nullable();
            $table->decimal('percentage', 5, 2)->nullable();
            $table->date('post_103')->nullable();
            $table->string('qr_103_code')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('rdtv_compliances')) {
        Schema::create('rdtv_compliances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_order_receipt_id');
            $table->foreignId('purchase_order_issued_id')->nullable();
            $table->foreignId('vendor_id')->nullable();
            $table->string('document_type')->nullable();
            $table->string('file_path')->nullable();
            $table->string('original_filename')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->text('vendor_notes')->nullable();
            $table->string('status')->default('Menunggu Review');
            $table->foreignId('reviewed_by')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('warehouse_transmittal_items')) {
        Schema::create('warehouse_transmittal_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('warehouse_transmittal_id')->nullable();
            $table->foreignId('delivery_order_receipt_detail_id')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('grs_rdtvs')) {
        Schema::create('grs_rdtvs', function (Blueprint $table): void {
            $table->id();
            $table->date('transaction_date');
            $table->string('category');
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('grs_rdtv_items')) {
        Schema::create('grs_rdtv_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('grs_rdtv_id');
            $table->foreignId('delivery_order_receipt_id')->nullable();
            $table->string('document_code')->nullable();
            $table->string('file_path')->nullable();
            $table->string('status')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('permissions')) {
        (include database_path('migrations/2026_05_15_101350_create_permission_tables.php'))->up();
    }

    Role::firstOrCreate(['name' => 'Staff Invoice', 'guard_name' => 'web']);

    if (! Schema::hasTable('pic_material_assignments')) {
        Schema::create('pic_material_assignments', function (Blueprint $table): void {
            $table->id();
            $table->string('material_type')->nullable();
            $table->foreignId('user_id')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('invoicing_receipt_items')) {
        Schema::create('invoicing_receipt_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoicing_receipt_id');
            $table->foreignId('purchase_order_issued_id')->nullable();
            $table->string('item_no')->nullable();
            $table->string('material_code')->nullable();
            $table->string('nama_barang')->nullable();
            $table->string('no_grs')->nullable();
            $table->string('no_do')->nullable();
            $table->decimal('qty_penagihan', 15, 3)->nullable();
            $table->decimal('qty_po', 15, 3)->nullable();
            $table->string('uoi')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('invoicing_receipts')) {
        Schema::create('invoicing_receipts', function (Blueprint $table): void {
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
            $table->string('kategori_barang')->nullable();
            $table->string('no_grs')->nullable();
            $table->string('no_rdtv')->nullable();
            $table->string('no_po')->nullable();
            $table->string('no_do')->nullable();
            $table->string('material_type')->nullable();
            $table->string('vendor_name')->nullable();
            $table->text('deskripsi')->nullable();
            $table->text('email_vendor')->nullable();
            $table->date('tanggal_info_grs')->nullable();
            $table->string('no_invoice')->nullable();
            $table->date('tanggal_invoice')->nullable();
            $table->string('faktur_pajak')->nullable();
            $table->date('tanggal_faktur_pajak')->nullable();
            $table->string('nama_barang')->nullable();
            $table->decimal('qty_penagihan', 15, 3)->nullable();
            $table->decimal('qty_po', 15, 3)->nullable();
            $table->string('uoi')->nullable();
            $table->string('currency', 10)->default('IDR');
            $table->decimal('subtotal_exclude_ppn', 18, 2)->nullable();
            $table->decimal('subtotal_include_ppn', 18, 2)->nullable();
            $table->string('tax_mode', 20)->nullable();
            $table->date('tanggal_terima_koreksi_invoice')->nullable();
            $table->date('tanggal_kirim_kasir')->nullable();
            $table->integer('lama_pekerjaan')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('dokumen_verifikasi_grs')->nullable();
            $table->string('dokumen_invoice')->nullable();
            $table->json('dokumen_kelengkapan')->nullable();
            $table->string('status')->default('Menunggu Verifikasi');
            $table->timestamps();
        });
    }
});

test('PdNonstockList displays MRP Type INVESTASI materials alongside PD and NONSTOCK tabs', function (): void {
    $poInv = PurchaseOrderIssued::query()->create([
        'purchase_order_no' => '5300099001',
        'description' => 'KOMPRESOR INVESTASI PABRIK 5',
        'requisitioner' => 'TIM PROYEK INVESTASI',
        'mrp_type' => 'INVESTASI',
    ]);

    $do = DeliveryOrderReceipt::query()->create([
        'document_code' => '5300099001-01-DO-INV',
        'delivery_order_no' => 'DO-INV-001',
        'received_date' => now()->toDateString(),
        'status' => 'Diterima',
    ]);

    DeliveryOrderReceiptDetail::query()->create([
        'delivery_order_receipt_id' => $do->id,
        'purchase_order_issued_id' => $poInv->id,
        'material_code' => '90001122',
        'description' => 'KOMPRESOR INVESTASI PABRIK 5',
        'quantity' => 2,
        'uoi' => 'UN',
        'mrp_type' => 'INVESTASI',
        'material_type' => null,
    ]);

    Livewire::test(PdNonstockList::class)
        ->assertDontSee('KOMPRESOR INVESTASI PABRIK 5')
        ->call('setTab', 'INVESTASI')
        ->assertSet('activeTab', 'INVESTASI')
        ->assertSee('KOMPRESOR INVESTASI PABRIK 5')
        ->assertSee('5300099001')
        ->assertSee('INVESTASI');
});

test('InvoicingReceipt supports foreign currencies (USD/EUR/JPY), skips forced 11% tax on manual/foreign PO, and supports optional tax modes', function (): void {
    PurchaseOrderIssued::query()->create([
        'purchase_order_no' => '5300088001',
        'currency' => 'USD',
        'total_amount_in_lc' => 1250.50,
    ]);

    // Parsing multi-mata uang dengan desimal
    expect(InvoicingReceipt::parseMoney('1,250.50', 'USD'))->toBe(1250.5)
        ->and(InvoicingReceipt::parseMoney('1.250,50', 'EUR'))->toBe(1250.5)
        ->and(InvoicingReceipt::formatMoneyDisplay(1250.5, 'USD'))->toBe('USD 1.250,50')
        ->and(InvoicingReceipt::formatMoneyDisplay(150000, 'JPY'))->toBe('JPY 150.000')
        ->and(InvoicingReceipt::formatMoneyDisplay(10000000, 'IDR'))->toBe('Rp 10.000.000')
        ->and(InvoicingReceipt::isForeignCurrency('USD'))->toBeTrue()
        ->and(InvoicingReceipt::isForeignCurrency('IDR'))->toBeFalse();

    // PO luar negeri (USD): currency otomatis terdeteksi USD, faktur pajak tidak wajib, dan subtotal_include_ppn TIDAK dipaksa +11%
    $foreignReceipt = InvoicingReceipt::query()->create([
        'no_po' => '5300088001',
        'no_do' => 'DO-IMP-01',
        'jenis' => 'GRS',
        'subtotal_exclude_ppn' => 1250.50,
        'subtotal_include_ppn' => null,
        'tax_mode' => InvoicingReceipt::TAX_MODE_MANUAL,
    ]);

    expect($foreignReceipt->currency)->toBe('USD')
        ->and((float) $foreignReceipt->subtotal_exclude_ppn)->toBe(1250.5)
        ->and($foreignReceipt->subtotal_include_ppn)->toBeNull()
        ->and($foreignReceipt->faktur_pajak)->toBeNull();

    // IDR dengan mode pajak manual: nilai custom dipertahankan tanpa ditimpa 11%
    $manualIdr = InvoicingReceipt::query()->create([
        'no_po' => '5300088002',
        'no_do' => 'DO-LOC-01',
        'jenis' => 'GRS',
        'currency' => 'IDR',
        'tax_mode' => InvoicingReceipt::TAX_MODE_MANUAL,
        'subtotal_exclude_ppn' => 1000000,
        'subtotal_include_ppn' => 1050000,
    ]);

    expect((float) $manualIdr->subtotal_include_ppn)->toBe(1050000.0);

    // Mode otomatis PPN 12% & Tanpa Pajak 0%
    expect(InvoicingReceipt::calculateIncludePpn(1000000, InvoicingReceipt::TAX_MODE_PPN_12, 'IDR'))->toBe(1120000.0)
        ->and(InvoicingReceipt::calculateIncludePpn(1000000, InvoicingReceipt::TAX_MODE_NONE, 'IDR'))->toBe(1000000.0)
        ->and(InvoicingReceipt::calculateIncludePpn(1250.5, InvoicingReceipt::TAX_MODE_MANUAL, 'USD'))->toBeNull();
});

test('Re-uploading GRS for same DO reuses 1 GrsRdtvItem and keeps only 1 physical file in storage', function (): void {
    Storage::fake('public');

    $do = DeliveryOrderReceipt::query()->create([
        'document_code' => '5300077100-01-DO1',
        'delivery_order_no' => 'DO1',
        'received_date' => now()->toDateString(),
        'status' => 'Kembali dari ISTEK',
        'post_103' => now()->toDateString(),
    ]);

    $batch1 = GrsRdtv::query()->create(['transaction_date' => '2026-12-10', 'category' => 'GRS']);
    $batch2 = GrsRdtv::query()->create(['transaction_date' => '2026-12-11', 'category' => 'GRS']);

    $service = app(GrsRdtvProcessingService::class);

    $file1 = UploadedFile::fake()->create('5300077100-01-DO1.pdf', 10, 'application/pdf');
    $service->processUploads($batch1, [$file1]);

    expect(GrsRdtvItem::query()->where('delivery_order_receipt_id', $do->id)->count())->toBe(1)
        ->and(count(Storage::disk('public')->files('grs-rdtv-docs')))->toBe(1);

    // Unggah ulang berkas GRS untuk DO yang sama -> harus memperbarui item eksisting & hapus file lama (bukan duplikat 2x!)
    $file2 = UploadedFile::fake()->create('5300077100-01-DO1.pdf', 12, 'application/pdf');
    $service->processUploads($batch2, [$file2]);

    expect(GrsRdtvItem::query()->where('delivery_order_receipt_id', $do->id)->count())->toBe(1)
        ->and(count(Storage::disk('public')->files('grs-rdtv-docs')))->toBe(1);
});

test('VendorPoTracking deduplicates duplicate GRS rows for 1 reception but preserves 2 separate receptions', function (): void {
    Storage::fake('public');

    $vendor = Vendor::query()->create([
        'vendor_number' => 'V-999',
        'name' => 'PT Uji Vendor',
        'email' => 'vendor@uji.test',
    ]);

    $po = PurchaseOrderIssued::query()->create([
        'purchase_order_no' => '5300091234',
        'item_no' => '10',
        'material_code' => '40001234',
        'description' => 'VALVE TEST',
        'qty_po' => 10,
        'uoi' => 'EA',
        'vendor_id' => 'V-999',
        'vendor_name' => 'PT Uji Vendor',
        'date_create' => now()->subDays(5)->toDateString(),
    ]);

    $do1 = DeliveryOrderReceipt::query()->create([
        'document_code' => '5300091234-01-DO1',
        'delivery_order_no' => 'DO-1',
        'received_date' => now()->subDays(3)->toDateString(),
        'status' => 'GRS',
    ]);

    DeliveryOrderReceiptDetail::query()->create([
        'delivery_order_receipt_id' => $do1->id,
        'purchase_order_issued_id' => $po->id,
        'material_code' => '40001234',
        'description' => 'VALVE TEST',
        'quantity' => 5,
        'uoi' => 'EA',
    ]);

    $batchA = GrsRdtv::query()->create(['transaction_date' => '2026-12-10', 'category' => 'GRS']);
    $batchB = GrsRdtv::query()->create(['transaction_date' => '2026-12-11', 'category' => 'GRS']);

    Storage::disk('public')->put('grs-rdtv-docs/dup-a.pdf', 'pdf-a');
    Storage::disk('public')->put('grs-rdtv-docs/dup-b.pdf', 'pdf-b');

    // Simulasikan 2 baris duplikat GRS pada DO yang sama (1 yatim tanpa invoice + 1 aktif ber-invoice)
    $dupOrphan = GrsRdtvItem::query()->create([
        'grs_rdtv_id' => $batchA->id,
        'delivery_order_receipt_id' => $do1->id,
        'document_code' => '5300091234-01-DO1',
        'file_path' => 'grs-rdtv-docs/dup-a.pdf',
        'status' => 'Matched',
    ]);

    $canonical = GrsRdtvItem::query()->create([
        'grs_rdtv_id' => $batchB->id,
        'delivery_order_receipt_id' => $do1->id,
        'document_code' => '5300091234-01-DO1',
        'file_path' => 'grs-rdtv-docs/dup-b.pdf',
        'status' => 'Matched',
    ]);

    InvoicingReceipt::query()->create([
        'grs_rdtv_item_id' => $canonical->id,
        'delivery_order_receipt_id' => $do1->id,
        'no_po' => '5300091234',
        'no_do' => 'DO-1',
        'no_grs' => '5007999001',
        'jenis' => 'GRS',
    ]);

    // Tambahkan DO ke-2 (penerimaan ke-2 sah!) -> harus tetap tampil sebagai GRS ke-2
    $do2 = DeliveryOrderReceipt::query()->create([
        'document_code' => '5300091234-02-DO2',
        'delivery_order_no' => 'DO-2',
        'received_date' => now()->subDays(1)->toDateString(),
        'status' => 'GRS',
    ]);

    DeliveryOrderReceiptDetail::query()->create([
        'delivery_order_receipt_id' => $do2->id,
        'purchase_order_issued_id' => $po->id,
        'material_code' => '40001234',
        'description' => 'VALVE TEST',
        'quantity' => 5,
        'uoi' => 'EA',
    ]);

    Storage::disk('public')->put('grs-rdtv-docs/do2.pdf', 'pdf-do2');
    $do2Grs = GrsRdtvItem::query()->create([
        'grs_rdtv_id' => $batchB->id,
        'delivery_order_receipt_id' => $do2->id,
        'document_code' => '5300091234-02-DO2',
        'file_path' => 'grs-rdtv-docs/do2.pdf',
        'status' => 'Matched',
    ]);

    // Verifikasi tampilan Lacak PO Vendor: DO-1 hanya muncul 1 GRS (canonical) + DO-2 muncul 1 GRS = total 2 (bukan 3!)
    $component = Livewire::test(VendorPoTracking::class)
        ->set('poNumber', '5300091234')
        ->set('activePo', '5300091234')
        ->set('verificationEmail', 'vendor@uji.test')
        ->call('verifyVendorEmail');

    $trackingData = $component->get('trackingData');
    $grsIds = $trackingData['grs_items']->pluck('id')->all();

    expect($grsIds)->toBe([$canonical->id, $do2Grs->id]);

    $grsTimelineCount = collect($trackingData['timeline'])
        ->filter(fn (array $ev): bool => $ev['stage_order'] === 60)
        ->count();
    expect($grsTimelineCount)->toBe(2);

    // Jalankan command pembersih duplikat --apply -> hapus $dupOrphan & file fisiknya, pertahankan $canonical & $do2Grs
    Artisan::call('grs:deduplicate-items', ['--apply' => true]);

    expect(GrsRdtvItem::query()->find($dupOrphan->id))->toBeNull()
        ->and(GrsRdtvItem::query()->find($canonical->id))->not->toBeNull()
        ->and(GrsRdtvItem::query()->find($do2Grs->id))->not->toBeNull()
        ->and(Storage::disk('public')->exists('grs-rdtv-docs/dup-a.pdf'))->toBeFalse()
        ->and(Storage::disk('public')->exists('grs-rdtv-docs/dup-b.pdf'))->toBeTrue()
        ->and(Storage::disk('public')->exists('grs-rdtv-docs/do2.pdf'))->toBeTrue()
        ->and(InvoicingReceipt::query()->where('no_grs', '5007999001')->exists())->toBeTrue();
});

test('DeliveryOrderReceipt and PurchaseOrderIssued can be searched by requisitioner', function (): void {
    $poMatch = PurchaseOrderIssued::query()->create([
        'purchase_order_and_item' => '5300095001-10',
        'purchase_order_no' => '5300095001',
        'item_no' => '10',
        'description' => 'POMPA KIMIA',
        'requisitioner' => 'ANDI HARJONO',
    ]);

    $poOther = PurchaseOrderIssued::query()->create([
        'purchase_order_and_item' => '5300095002-10',
        'purchase_order_no' => '5300095002',
        'item_no' => '10',
        'description' => 'PIPA BAJA',
        'requisitioner' => 'BUDI SANTOSO',
    ]);

    $doMatch = DeliveryOrderReceipt::query()->create([
        'document_code' => '5300095001-01-DOA',
        'delivery_order_no' => 'DO-REQ-A',
        'received_date' => now()->toDateString(),
        'status' => 'Diterima',
    ]);
    DeliveryOrderReceiptDetail::query()->create([
        'delivery_order_receipt_id' => $doMatch->id,
        'purchase_order_issued_id' => $poMatch->id,
        'description' => 'POMPA KIMIA',
        'quantity' => 1,
        'uoi' => 'EA',
    ]);

    $doOther = DeliveryOrderReceipt::query()->create([
        'document_code' => '5300095002-01-DOB',
        'delivery_order_no' => 'DO-REQ-B',
        'received_date' => now()->toDateString(),
        'status' => 'Diterima',
    ]);
    DeliveryOrderReceiptDetail::query()->create([
        'delivery_order_receipt_id' => $doOther->id,
        'purchase_order_issued_id' => $poOther->id,
        'description' => 'PIPA BAJA',
        'quantity' => 1,
        'uoi' => 'EA',
    ]);

    $poQuery = PurchaseOrderIssued::query()->where('requisitioner', 'like', '%ANDI HARJONO%')->pluck('id')->all();
    expect($poQuery)->toBe([$poMatch->id]);

    $doQuery = DeliveryOrderReceipt::query()
        ->whereHas('deliveryOrderReceiptDetails.purchaseOrderIssued', fn ($q) => $q->where('requisitioner', 'like', '%ANDI HARJONO%'))
        ->pluck('id')
        ->all();
    expect($doQuery)->toBe([$doMatch->id]);
});
