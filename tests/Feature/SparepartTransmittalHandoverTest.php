<?php

use App\Filament\SparepartWarehouse\Pages\ScanReceiveTransmittal;
use App\Filament\SparepartWarehouse\Resources\ReceivingMaterialIssues\Pages\ListReceivingMaterialIssues;
use App\Filament\SparepartWarehouse\Resources\ReceivingMaterialIssues\ReceivingMaterialIssueResource;
use App\Models\MaterialIssue;
use App\Models\SparepartReceipt;
use App\Models\SparepartStock;
use App\Models\SparepartStockCard;
use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Models\WarehouseDeliveryBatch;
use App\Models\WarehouseDeliveryBatchItem;
use App\Models\WarehouseDestination;
use App\Models\WarehouseTransmittal;
use App\Models\WarehouseTransmittalItem;
use App\Services\PortalAccessService;
use App\Services\SparepartTransmittalHandoverService;
use Database\Seeders\SparepartWarehouseRolesSeeder;
use Database\Seeders\SparepartWarehouseSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

    if (! Schema::hasTable('permissions')) {
        (include database_path('migrations/2026_05_15_101350_create_permission_tables.php'))->up();
    }

    if (! Schema::hasTable('notifications')) {
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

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
            $table->foreignId('warehouse_delivery_batch_id')->nullable();
            $table->foreignId('delivery_order_receipt_detail_id')->nullable();
            $table->foreignId('warehouse_transmittal_id')->nullable();
            $table->string('po_number')->nullable();
            $table->string('item_no')->nullable();
            $table->string('material_code')->nullable();
            $table->string('description')->nullable();
            $table->decimal('quantity', 15, 4)->nullable();
            $table->string('uom')->nullable();
            $table->string('storage_location')->nullable();
            $table->string('mat_doc_105')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('warehouse_transmittal_items')) {
        Schema::create('warehouse_transmittal_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('warehouse_transmittal_id');
            $table->foreignId('warehouse_delivery_batch_item_id')->nullable();
            $table->foreignId('delivery_order_receipt_detail_id')->nullable();
            $table->timestamps();
        });
    }

    $coreMigration = database_path('migrations/2026_12_15_000100_create_sparepart_warehouse_core_tables.php');
    if (is_file($coreMigration) && ! Schema::hasTable('sparepart_warehouses')) {
        (include $coreMigration)->up();
    }

    $handoverMigration = database_path('migrations/2026_12_15_000200_add_handover_columns_and_sparepart_receipts_table.php');
    if (is_file($handoverMigration) && ! Schema::hasTable('sparepart_receipts')) {
        (include $handoverMigration)->up();
    }

    $this->seed(SparepartWarehouseRolesSeeder::class);
    $this->seed(SparepartWarehouseSeeder::class);
});

test('Scan Terima Transmittal matching BOH posts to stock, stock card, receipt, and is idempotent on re-scan', function (): void {
    $sender = User::factory()->create(['npk' => '3400001', 'is_active' => true]);
    $staff1 = User::factory()->create(['npk' => '3400002', 'is_active' => true]);
    $staff1->assignRole(PortalAccessService::ROLE_STAFF_GUDANG_SP_1);

    $wh3b01 = SparepartWarehouse::query()->where('storage_location', '3B01')->firstOrFail();
    $dest1 = WarehouseDestination::query()->where('name', 'GUDANG SPAREPART 1')->firstOrFail();

    $batch = WarehouseDeliveryBatch::query()->create(['batch_no' => 'BATCH-01', 'status' => 'delivered']);
    $transmittal = WarehouseTransmittal::query()->create([
        'transmittal_no' => 'TRM-GDG/202612/0001',
        'warehouse_destination_id' => $dest1->id,
        'tanggal' => now()->toDateString(),
        'created_by' => $sender->id,
        'handover_status' => 'sent',
        'dispatched_at' => now(),
    ]);

    $batchItem = WarehouseDeliveryBatchItem::query()->create([
        'warehouse_delivery_batch_id' => $batch->id,
        'warehouse_transmittal_id' => $transmittal->id,
        'po_number' => '5300067999',
        'item_no' => '10',
        'material_code' => '40000111',
        'description' => 'COUPLING FLEXIBLE PUMP',
        'quantity' => 10,
        'uom' => 'EA',
        'storage_location' => '3B01',
        'mat_doc_105' => '5009998881',
        'status' => 'delivered',
    ]);

    $item = WarehouseTransmittalItem::query()->create([
        'warehouse_transmittal_id' => $transmittal->id,
        'warehouse_delivery_batch_item_id' => $batchItem->id,
        'qty_sent' => 10,
        'receive_status' => 'pending',
    ]);

    $service = app(SparepartTransmittalHandoverService::class);

    // Lookup by QR transmittal_no and by MatDoc 105
    expect($service->lookupByScanCode('TRM-GDG/202612/0001')?->id)->toBe($transmittal->id)
        ->and($service->lookupByScanCode('5009998881')?->id)->toBe($transmittal->id);

    $result = $service->confirmReceipt(
        transmittal: $transmittal,
        targetWarehouse: $wh3b01,
        itemsPayload: [
            $item->id => [
                'qty_received' => 10,
                'bin_lokasi' => 'R2-B1',
                'notes' => 'Fisik lengkap & sesuai',
            ],
        ],
        receiver: $staff1,
    );

    expect($result['status'])->toBe('received')
        ->and($result['matched'])->toBe(1)
        ->and($result['discrepancies'])->toBe(0);

    $stock = SparepartStock::query()
        ->where('sparepart_warehouse_id', $wh3b01->id)
        ->where('material_code_sap', '40000111')
        ->firstOrFail();

    expect((float) $stock->qty_boh)->toBe(10.0)
        ->and($stock->bin_lokasi)->toBe('R2-B1')
        ->and(SparepartReceipt::query()->where('warehouse_transmittal_item_id', $item->id)->count())->toBe(1)
        ->and(SparepartStockCard::query()->where('material_code_sap', '40000111')->where('movement_type', 'in')->count())->toBe(1)
        ->and($transmittal->fresh()->handover_status)->toBe('received');

    // Re-scan / re-confirm same item by another user must be idempotent AND preserve original received_by / received_at
    $originalReceivedBy = $transmittal->fresh()->received_by;
    $avp = User::factory()->create(['npk' => '3400099', 'is_active' => true]);
    $avp->assignRole(PortalAccessService::ROLE_AVP_GUDANG_SP);

    $second = $service->confirmReceipt(
        transmittal: $transmittal->fresh(),
        targetWarehouse: $wh3b01,
        itemsPayload: [
            $item->id => [
                'qty_received' => 10,
                'bin_lokasi' => 'R2-B1',
            ],
        ],
        receiver: $avp,
    );

    expect($second['skipped'])->toBe(1)
        ->and($transmittal->fresh()->received_by)->toBe($originalReceivedBy)
        ->and((float) $stock->fresh()->qty_boh)->toBe(10.0)
        ->and(SparepartStockCard::query()->where('material_code_sap', '40000111')->count())->toBe(1);
});

test('Scan Terima Transmittal with BOH discrepancy posts actual received qty, marks discrepancy, and notifies Receiving sender', function (): void {
    $sender = User::factory()->create(['npk' => '3400010', 'is_active' => true]);
    $staff1 = User::factory()->create(['npk' => '3400011', 'is_active' => true]);
    $staff1->assignRole(PortalAccessService::ROLE_STAFF_GUDANG_SP_1);

    $wh3b01 = SparepartWarehouse::query()->where('storage_location', '3B01')->firstOrFail();
    $dest1 = WarehouseDestination::query()->where('name', 'GUDANG SPAREPART 1')->firstOrFail();

    $transmittal = WarehouseTransmittal::query()->create([
        'transmittal_no' => 'TRM-GDG/202612/0002',
        'warehouse_destination_id' => $dest1->id,
        'tanggal' => now()->toDateString(),
        'created_by' => $sender->id,
        'handover_status' => 'sent',
        'dispatched_at' => now(),
    ]);

    $batchItem = WarehouseDeliveryBatchItem::query()->create([
        'warehouse_transmittal_id' => $transmittal->id,
        'po_number' => '5300068000',
        'material_code' => '40000222',
        'description' => 'O-RING VITON 45MM',
        'quantity' => 10,
        'uom' => 'EA',
        'storage_location' => '3B01',
        'mat_doc_105' => '5009998882',
        'status' => 'delivered',
    ]);

    $item = WarehouseTransmittalItem::query()->create([
        'warehouse_transmittal_id' => $transmittal->id,
        'warehouse_delivery_batch_item_id' => $batchItem->id,
        'qty_sent' => 10,
        'receive_status' => 'pending',
    ]);

    $result = app(SparepartTransmittalHandoverService::class)->confirmReceipt(
        transmittal: $transmittal,
        targetWarehouse: $wh3b01,
        itemsPayload: [
            $item->id => [
                'qty_received' => 8,
                'bin_lokasi' => 'R3-C1',
                'notes' => 'Kurang 2 pcs saat penghitungan fisik di Gudang 1',
            ],
        ],
        receiver: $staff1,
    );

    expect($result['status'])->toBe('discrepancy')
        ->and($result['discrepancies'])->toBe(1);

    $item->refresh();
    $transmittal->refresh();

    expect((float) $item->qty_received)->toBe(8.0)
        ->and((float) $item->qty_discrepancy)->toBe(-2.0)
        ->and($item->receive_status)->toBe('discrepancy')
        ->and($transmittal->handover_status)->toBe('discrepancy');

    $stock = SparepartStock::query()
        ->where('sparepart_warehouse_id', $wh3b01->id)
        ->where('material_code_sap', '40000222')
        ->firstOrFail();

    expect((float) $stock->qty_boh)->toBe(8.0);

    // Database notification sent to Receiving creator
    expect(DB::table('notifications')->where('notifiable_id', $sender->id)->count())->toBe(1);
});

test('Staff Gudang Sparepart 1 is forbidden from confirming transmittal receipt for 3C01 (GS2) and ScanReceiveTransmittal page renders', function (): void {
    $staff1 = User::factory()->create(['npk' => '3400020', 'is_active' => true]);
    $staff1->assignRole(PortalAccessService::ROLE_STAFF_GUDANG_SP_1);

    $wh3b01 = SparepartWarehouse::query()->where('storage_location', '3B01')->firstOrFail();
    $wh3c01 = SparepartWarehouse::query()->where('storage_location', '3C01')->firstOrFail();
    $dest2 = WarehouseDestination::query()->where('name', 'GUDANG SPAREPART 2')->firstOrFail();

    $transmittal = WarehouseTransmittal::query()->create([
        'transmittal_no' => 'TRM-GDG/202612/0003',
        'warehouse_destination_id' => $dest2->id,
        'tanggal' => now()->toDateString(),
        'handover_status' => 'sent',
    ]);

    $item = WarehouseTransmittalItem::query()->create([
        'warehouse_transmittal_id' => $transmittal->id,
        'qty_sent' => 5,
        'receive_status' => 'pending',
    ]);

    // Blocked when passing GS2 warehouse
    expect(fn () => app(SparepartTransmittalHandoverService::class)->confirmReceipt(
        transmittal: $transmittal,
        targetWarehouse: $wh3c01,
        itemsPayload: [$item->id => ['qty_received' => 5]],
        receiver: $staff1,
    ))->toThrow(AuthorizationException::class);

    // Blocked even if Staff 1 tries to hijack GS2 transmittal by choosing their own GS1 warehouse (3B01)
    expect(fn () => app(SparepartTransmittalHandoverService::class)->confirmReceipt(
        transmittal: $transmittal,
        targetWarehouse: $wh3b01,
        itemsPayload: [$item->id => ['qty_received' => 5]],
        receiver: $staff1,
    ))->toThrow(AuthorizationException::class);

    $this->actingAs($staff1);
    Filament::setCurrentPanel(Filament::getPanel(PortalAccessService::PANEL_WAREHOUSE_SPAREPART));

    $this->get(ScanReceiveTransmittal::getUrl())
        ->assertOk()
        ->assertSee('Scan Terima Transmittal');

    $this->get('/pergudangan-sparepart/sparepart-receipts')
        ->assertOk()
        ->assertSee('Daftar Penerimaan Barang');
});

test('Scan HP per Kode 105 loads only that 105 item, supports partial receipt, shortage reduction, and notifies Receiving', function (): void {
    Role::firstOrCreate(['name' => 'Staff Receiving', 'guard_name' => 'web']);

    $sender = User::factory()->create(['npk' => '3400101', 'is_active' => true]);
    $receivingStaff = User::factory()->create(['npk' => '3400102', 'is_active' => true]);
    $receivingStaff->assignRole('Staff Receiving');

    $staff1 = User::factory()->create(['npk' => '3400103', 'is_active' => true]);
    $staff1->assignRole(PortalAccessService::ROLE_STAFF_GUDANG_SP_1);

    $wh3b01 = SparepartWarehouse::query()->where('storage_location', '3B01')->firstOrFail();
    $dest1 = WarehouseDestination::query()->where('name', 'GUDANG SPAREPART 1')->firstOrFail();

    $transmittal = WarehouseTransmittal::query()->create([
        'transmittal_no' => 'TR-WH/2026/12/0099',
        'warehouse_destination_id' => $dest1->id,
        'tanggal' => now()->toDateString(),
        'created_by' => $sender->id,
        'handover_status' => 'sent',
        'dispatched_at' => now(),
    ]);

    $batch1 = WarehouseDeliveryBatchItem::query()->create([
        'warehouse_transmittal_id' => $transmittal->id,
        'po_number' => '5300077001',
        'item_no' => '10',
        'material_code' => '40009001',
        'description' => 'BEARING SKF 6308',
        'quantity' => 10,
        'uom' => 'EA',
        'storage_location' => '3B01',
        'mat_doc_105' => '5007771111',
        'status' => 'delivered',
    ]);

    $batch2 = WarehouseDeliveryBatchItem::query()->create([
        'warehouse_transmittal_id' => $transmittal->id,
        'po_number' => '5300077002',
        'item_no' => '20',
        'material_code' => '40009002',
        'description' => 'MECHANICAL SEAL 50MM',
        'quantity' => 5,
        'uom' => 'PC',
        'storage_location' => '3B01',
        'mat_doc_105' => '5007772222',
        'status' => 'delivered',
    ]);

    $item1 = WarehouseTransmittalItem::query()->create([
        'warehouse_transmittal_id' => $transmittal->id,
        'warehouse_delivery_batch_item_id' => $batch1->id,
        'qty_sent' => 10,
        'receive_status' => 'pending',
    ]);

    $item2 = WarehouseTransmittalItem::query()->create([
        'warehouse_transmittal_id' => $transmittal->id,
        'warehouse_delivery_batch_item_id' => $batch2->id,
        'qty_sent' => 5,
        'receive_status' => 'pending',
    ]);

    $this->actingAs($staff1);
    Filament::setCurrentPanel(Filament::getPanel(PortalAccessService::PANEL_WAREHOUSE_SPAREPART));

    // 1. Scan 14-digit barcode Kode 105 pertama -> hanya item1 yang dimuat, bukan seluruh transmittal
    Livewire::test(ScanReceiveTransmittal::class)
        ->call('processScan', '50077711112026')
        ->assertSet('activeMatDoc105', '5007771111')
        ->assertSet('activeItemIds', [$item1->id])
        ->assertSet('targetWarehouseId', $wh3b01->id)
        ->call('confirmReceipt');

    expect($item1->fresh()->receive_status)->toBe('matched')
        ->and((float) $item1->fresh()->qty_received)->toBe(10.0)
        ->and($item2->fresh()->receive_status)->toBe('pending')
        ->and($transmittal->fresh()->handover_status)->toBe('partially_received');

    // 2. Scan Kode 105 kedua -> tolak jika qty melebihi qty kirim, lalu kurangi qty dari 5 ke 3 -> info ke Receiving
    Livewire::test(ScanReceiveTransmittal::class)
        ->call('processScan', '5007772222')
        ->assertSet('activeMatDoc105', '5007772222')
        ->assertSet('activeItemIds', [$item2->id])
        ->set("itemInputs.{$item2->id}.qty_received", '8')
        ->call('confirmReceipt');

    // Tidak boleh diproses saat melebihi qty kirim
    expect($item2->fresh()->receive_status)->toBe('pending');

    Livewire::test(ScanReceiveTransmittal::class)
        ->call('processScan', '5007772222')
        ->call('adjustQty', $item2->id, -2)
        ->assertSet("itemInputs.{$item2->id}.qty_received", '3')
        ->set("itemInputs.{$item2->id}.notes", 'Kurang 2 PC di dus')
        ->call('confirmReceipt');

    $item2->refresh();
    $transmittal->refresh();

    expect($item2->receive_status)->toBe('discrepancy')
        ->and((float) $item2->qty_received)->toBe(3.0)
        ->and((float) $item2->qty_discrepancy)->toBe(-2.0)
        ->and($item2->discrepancy_notes)->toBe('Kurang 2 PC di dus')
        ->and($transmittal->handover_status)->toBe('discrepancy');

    $stock2 = SparepartStock::query()
        ->where('sparepart_warehouse_id', $wh3b01->id)
        ->where('material_code_sap', '40009002')
        ->firstOrFail();

    expect((float) $stock2->qty_boh)->toBe(3.0);

    // Notifikasi kekurangan masuk ke pembuat transmittal DAN petugas Receiving
    $senderNotif = DB::table('notifications')->where('notifiable_id', $sender->id)->first();
    $receivingStaffNotif = DB::table('notifications')->where('notifiable_id', $receivingStaff->id)->first();

    expect($senderNotif)->not->toBeNull()
        ->and($receivingStaffNotif)->not->toBeNull()
        ->and((string) $senderNotif->data)->toContain('5007772222')
        ->and((string) $senderNotif->data)->toContain('Kurang: 2 PC');
});

test('Warehouse users can view MIR Receiving read-only inside Pergudangan Sparepart without create/edit/delete access', function (): void {
    if (! Schema::hasTable('purchase_order_issueds')) {
        Schema::create('purchase_order_issueds', function (Blueprint $table): void {
            $table->id();
            $table->string('purchase_order_no')->nullable();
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

    if (! Schema::hasTable('delivery_order_receipt_details')) {
        Schema::create('delivery_order_receipt_details', function (Blueprint $table): void {
            $table->id();
            $table->string('material_code')->nullable();
            $table->string('description')->nullable();
            $table->string('uoi')->nullable();
            $table->foreignId('location_receiving_id')->nullable();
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
            $table->string('mir_number')->nullable();
            $table->date('tanggal')->nullable();
            $table->foreignId('purchase_order_issued_id')->nullable();
            $table->string('diminta_oleh')->nullable();
            $table->string('npk')->nullable();
            $table->string('departemen')->nullable();
            $table->string('bagian')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('material_issue_details')) {
        Schema::create('material_issue_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('material_issue_id');
            $table->foreignId('delivery_order_receipt_detail_id')->nullable();
            $table->decimal('diminta', 15, 3)->nullable();
            $table->decimal('diserahkan', 15, 3)->nullable();
            $table->decimal('boh', 15, 3)->nullable();
            $table->string('stage_when_issued')->nullable();
            $table->timestamps();
        });
    }

    $staff1 = User::factory()->create(['npk' => '3400201', 'is_active' => true]);
    $staff1->assignRole(PortalAccessService::ROLE_STAFF_GUDANG_SP_1);

    $mir = MaterialIssue::query()->create([
        'jenis_mir' => 'digital',
        'mir_number' => 'MIR/202612/0042',
        'tanggal' => now()->toDateString(),
        'po_number' => '5300088123',
        'diminta_oleh' => 'Budi Santoso',
        'npk' => '123456',
        'departemen' => 'Pemeliharaan',
        'bagian' => 'Mekanik',
    ]);

    $this->actingAs($staff1);
    Filament::setCurrentPanel(Filament::getPanel(PortalAccessService::PANEL_WAREHOUSE_SPAREPART));

    expect(ReceivingMaterialIssueResource::canViewAny())->toBeTrue()
        ->and(ReceivingMaterialIssueResource::canView($mir))->toBeTrue()
        ->and(ReceivingMaterialIssueResource::canCreate())->toBeFalse()
        ->and(ReceivingMaterialIssueResource::canEdit($mir))->toBeFalse()
        ->and(ReceivingMaterialIssueResource::canDelete($mir))->toBeFalse()
        ->and(ReceivingMaterialIssueResource::canDeleteAny())->toBeFalse();

    $this->get('/pergudangan-sparepart/mir-receiving')
        ->assertOk()
        ->assertSee('Material Issue Request (Receiving)')
        ->assertSee('MIR/202612/0042');

    Livewire::test(ListReceivingMaterialIssues::class)
        ->assertCanSeeTableRecords([$mir]);
});
