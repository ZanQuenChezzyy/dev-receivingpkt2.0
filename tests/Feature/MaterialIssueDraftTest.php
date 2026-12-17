<?php

use App\Livewire\Frontend\PublicMaterialIssueForm;
use App\Models\DeliveryOrderReceipt;
use App\Models\DeliveryOrderReceiptDetail;
use App\Models\MaterialIssue;
use App\Models\MaterialIssueDetail;
use App\Models\PurchaseOrderIssued;
use App\Models\WarehouseDeliveryBatch;
use App\Models\WarehouseDeliveryBatchItem;
use App\Models\WarehouseDestination;
use App\Models\WarehouseTransmittal;
use App\Models\WarehouseTransmittalItem;
use App\Services\SparepartTransmittalHandoverService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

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

    if (! Schema::hasTable('permissions')) {
        (include database_path('migrations/2026_05_15_101350_create_permission_tables.php'))->up();
    }

    if (! Schema::hasTable('purchase_order_issueds')) {
        Schema::create('purchase_order_issueds', function (Blueprint $table): void {
            $table->id();
            $table->string('purchase_order_no')->nullable();
            $table->string('item_no')->nullable();
            $table->string('material_code')->nullable();
            $table->string('short_text')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('location_receivings')) {
        Schema::create('location_receivings', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('delivery_order_receipts')) {
        Schema::create('delivery_order_receipts', function (Blueprint $table): void {
            $table->id();
            $table->string('do_number')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('grs_rdtvs')) {
        Schema::create('grs_rdtvs', function (Blueprint $table): void {
            $table->id();
            $table->string('category')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('grs_rdtv_items')) {
        Schema::create('grs_rdtv_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('grs_rdtv_id')->nullable();
            $table->foreignId('delivery_order_receipt_id')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('delivery_order_receipt_details')) {
        Schema::create('delivery_order_receipt_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_order_receipt_id')->nullable();
            $table->foreignId('purchase_order_issued_id')->nullable();
            $table->foreignId('location_receiving_id')->nullable();
            $table->string('item_no')->nullable();
            $table->string('material_code')->nullable();
            $table->string('description')->nullable();
            $table->string('uoi')->default('EA');
            $table->decimal('quantity', 15, 2)->default(0);
            $table->decimal('total_amount_snapshot', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('material_issues')) {
        Schema::create('material_issues', function (Blueprint $table): void {
            $table->id();
            $table->string('jenis_mir')->default('digital');
            $table->string('image_path')->nullable();
            $table->string('po_number')->nullable();
            $table->foreignId('delivery_order_receipt_id')->nullable();
            $table->string('mir_number')->nullable()->unique();
            $table->date('tanggal')->nullable();
            $table->foreignId('purchase_order_issued_id')->nullable();
            $table->string('no_hp')->nullable();
            $table->string('no_reservasi')->nullable();
            $table->string('departemen')->nullable();
            $table->string('bagian')->nullable();
            $table->string('no_jor_wo')->nullable();
            $table->text('digunakan_untuk')->nullable();
            $table->string('no_alat')->nullable();
            $table->string('kode_biaya')->nullable();
            $table->string('diminta_oleh')->nullable();
            $table->string('npk')->nullable();
            $table->longText('diminta_signature')->nullable();
            $table->string('disetujui_oleh')->nullable();
            $table->string('disetujui_npk')->nullable();
            $table->longText('disetujui_signature')->nullable();
            $table->string('diketahui_oleh')->nullable();
            $table->string('diserahkan_oleh')->nullable();
            $table->string('diserahkan_npk')->nullable();
            $table->longText('diserahkan_signature')->nullable();
            $table->string('diterima_oleh')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });
    }

    (include database_path('migrations/2026_12_17_162236_add_draft_support_to_material_issues_table.php'))->up();

    if (! Schema::hasTable('material_issue_details')) {
        Schema::create('material_issue_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('material_issue_id');
            $table->foreignId('delivery_order_receipt_detail_id');
            $table->decimal('diminta', 15, 2)->default(0);
            $table->decimal('diserahkan', 15, 2)->default(0);
            $table->decimal('boh', 15, 2)->default(0);
            $table->string('stage_when_issued')->nullable();
            $table->timestamps();
        });
    }

    MaterialIssueDetail::query()->delete();
    MaterialIssue::query()->delete();
    DeliveryOrderReceiptDetail::query()->delete();
    DeliveryOrderReceipt::query()->delete();
    PurchaseOrderIssued::query()->delete();
});

it('saves a daytime draft with ISTEK signature, reloads it at night intact, and finalizes cleanly', function (): void {
    $po = PurchaseOrderIssued::create([
        'purchase_order_no' => '5300099111',
        'item_no' => '10',
        'material_code' => '6000123',
        'short_text' => 'VALVE CONTROL HIGH PRESSURE',
    ]);

    $do = DeliveryOrderReceipt::create([
        'do_number' => 'DO-NIGHT-001',
        'status' => 'QC', // Belum GRS -> wajib TTD ISTEK
    ]);

    $doDetail = DeliveryOrderReceiptDetail::create([
        'delivery_order_receipt_id' => $do->id,
        'purchase_order_issued_id' => $po->id,
        'item_no' => '10',
        'material_code' => '6000123',
        'description' => 'VALVE CONTROL HIGH PRESSURE',
        'uoi' => 'EA',
        'quantity' => 5,
    ]);

    $istekSignature = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
    $pemintaSignature = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    $receivingSignature = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    // 1. Siang hari: isi data PO + item + TTD ISTEK, TANPA TTD Receiving, lalu simpan Draft
    $daytime = Livewire::test(PublicMaterialIssueForm::class)
        ->set('diminta_oleh', 'Budi Santoso')
        ->set('npk', '4091111')
        ->set('no_hp', '081234567890')
        ->set('departemen', 'Pemeliharaan')
        ->set('bagian', 'Instrumentasi')
        ->set('digunakan_untuk', 'Perbaikan darurat shift malam Pabrik 3')
        ->set('purchase_order_issued_id', $po->id)
        ->set('details.0.diminta', 2)
        ->set('pilihan_istek', 'Pasarela')
        ->set('disetujui_signature', $istekSignature)
        ->call('saveDraft')
        ->assertHasNoErrors()
        ->assertSet('showDraftSavedModal', true);

    $draftCode = $daytime->get('activeDraftCode');
    expect($draftCode)->toStartWith('DRF-MIR-');

    $draft = MaterialIssue::where('draft_code', $draftCode)->first();
    expect($draft)->not->toBeNull()
        ->and($draft->status)->toBe(MaterialIssue::STATUS_DRAFT)
        ->and($draft->mir_number)->toBeNull()
        ->and($draft->disetujui_oleh)->toBe('Pasarela')
        ->and($draft->disetujui_npk)->toBe('4124213')
        ->and($draft->disetujui_signature)->toBe($istekSignature)
        ->and(MaterialIssueDetail::count())->toBe(0)
        ->and((float) $doDetail->fresh()->issued_quantity)->toBe(0.0);

    // 2. Perbarui draft yang sama tidak boleh membuat duplikat
    $daytime->set('no_jor_wo', 'WO-998877')
        ->call('saveDraft')
        ->assertHasNoErrors();

    expect(MaterialIssue::count())->toBe(1)
        ->and(MaterialIssue::first()->no_jor_wo)->toBe('WO-998877');

    // 3. Malam hari (perangkat baru / query ?draft=CODE): muat draft dan pastikan TTD ISTEK tetap utuh
    $nighttime = Livewire::withQueryParams(['draft' => $draftCode])
        ->test(PublicMaterialIssueForm::class)
        ->assertSet('activeDraftId', $draft->id)
        ->assertSet('activeDraftCode', $draftCode)
        ->assertSet('diminta_oleh', 'Budi Santoso')
        ->assertSet('purchase_order_issued_id', $po->id)
        ->assertSet('requiresIstekSignature', true)
        ->assertSet('pilihan_istek', 'Pasarela')
        ->assertSet('disetujui_oleh', 'Pasarela')
        ->assertSet('disetujui_npk', '4124213')
        ->assertSet('disetujui_signature', $istekSignature)
        ->assertSet('details.0.delivery_order_receipt_detail_id', '10')
        ->assertSet('details.0.diminta', 2);

    // 4. Lengkapi TTD Peminta & Petugas Receiving malam lalu kirim final
    $nighttime
        ->set('diminta_signature', $pemintaSignature)
        ->set('pilihan_receiving', 'Lainnya')
        ->set('diserahkan_oleh', 'Petugas Shift Malam')
        ->set('diserahkan_npk', '4099999')
        ->set('diserahkan_signature', $receivingSignature)
        ->set('agreement', true)
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('showSuccessMessage', true)
        ->assertSet('activeDraftId', null);

    $finalMir = MaterialIssue::find($draft->id);
    expect(MaterialIssue::count())->toBe(1)
        ->and($finalMir->status)->toBe(MaterialIssue::STATUS_SUBMITTED)
        ->and($finalMir->mir_number)->toStartWith('MIR-')
        ->and($finalMir->draft_payload)->toBeNull()
        ->and($finalMir->disetujui_signature)->toBe($istekSignature)
        ->and($finalMir->diminta_signature)->toBe($pemintaSignature)
        ->and($finalMir->diserahkan_signature)->toBe($receivingSignature)
        ->and(MaterialIssueDetail::count())->toBe(1)
        ->and((float) $doDetail->fresh()->issued_quantity)->toBe(2.0);
});

it('excludes draft MIR records from sparepart handover MIR detection and supports deleting drafts', function (): void {
    if (! Schema::hasTable('warehouse_destinations')) {
        Schema::create('warehouse_destinations', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->foreignId('pic_id')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('warehouse_delivery_batches')) {
        Schema::create('warehouse_delivery_batches', function (Blueprint $table): void {
            $table->id();
            $table->string('batch_no')->nullable();
            $table->date('delivery_date')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('warehouse_transmittals')) {
        Schema::create('warehouse_transmittals', function (Blueprint $table): void {
            $table->id();
            $table->string('transmittal_no')->unique();
            $table->foreignId('warehouse_destination_id')->nullable();
            $table->date('tanggal')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('warehouse_delivery_batch_items')) {
        Schema::create('warehouse_delivery_batch_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('warehouse_delivery_batch_id');
            $table->foreignId('delivery_order_receipt_id')->nullable();
            $table->foreignId('delivery_order_receipt_detail_id')->nullable();
            $table->string('po_number')->nullable();
            $table->string('item_no')->nullable();
            $table->string('material_code')->nullable();
            $table->string('description')->nullable();
            $table->string('uom')->default('EA');
            $table->decimal('qty_sent', 15, 2)->default(0);
            $table->string('mat_doc_105')->nullable();
            $table->string('storage_location')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('warehouse_transmittal_items')) {
        Schema::create('warehouse_transmittal_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('warehouse_transmittal_id');
            $table->foreignId('warehouse_delivery_batch_item_id')->nullable();
            $table->foreignId('delivery_order_receipt_detail_id')->nullable();
            $table->string('receive_status')->default('pending');
            $table->timestamps();
        });
    }

    $po = PurchaseOrderIssued::create([
        'purchase_order_no' => '5300088222',
        'item_no' => '10',
        'material_code' => '6000456',
        'short_text' => 'BEARING DRAFT TEST',
    ]);

    $draft = MaterialIssue::create([
        'jenis_mir' => 'digital',
        'status' => MaterialIssue::STATUS_DRAFT,
        'purchase_order_issued_id' => $po->id,
        'po_number' => '5300088222',
        'diminta_oleh' => 'Andi Draft',
        'tanggal' => now()->format('Y-m-d'),
    ]);

    $destination = WarehouseDestination::firstOrCreate(['name' => 'GUDANG SPAREPART 1']);
    $batch = WarehouseDeliveryBatch::create(['batch_no' => 'B-DRAFT-1', 'delivery_date' => now()]);
    $transmittal = WarehouseTransmittal::create([
        'transmittal_no' => 'TR-DRAFT-CHECK',
        'warehouse_destination_id' => $destination->id,
        'tanggal' => now(),
    ]);
    $batchItem = WarehouseDeliveryBatchItem::create([
        'warehouse_delivery_batch_id' => $batch->id,
        'po_number' => '5300088222',
        'item_no' => '10',
        'material_code' => '6000456',
        'description' => 'BEARING DRAFT TEST',
        'uom' => 'EA',
        'qty_sent' => 4,
        'mat_doc_105' => '5009998881',
        'storage_location' => '3B01',
    ]);
    $trItem = WarehouseTransmittalItem::create([
        'warehouse_transmittal_id' => $transmittal->id,
        'warehouse_delivery_batch_item_id' => $batchItem->id,
    ]);

    $mirMap = app(SparepartTransmittalHandoverService::class)
        ->resolveMirInfoForItems(collect([$trItem->load(['batchItem', 'detail'])]), '3B01');

    expect($mirMap[$trItem->id]['has_mir'] ?? false)->toBeFalse();

    Livewire::test(PublicMaterialIssueForm::class)
        ->call('deleteDraft', $draft->id)
        ->assertDispatched('draft-deleted');

    expect(MaterialIssue::find($draft->id))->toBeNull();
});
