<?php

use App\Filament\SparepartWarehouse\Pages\ScanReceiveTransmittal;
use App\Filament\SparepartWarehouse\Resources\ReceivingMaterialIssues\Pages\ListReceivingMaterialIssues;
use App\Filament\SparepartWarehouse\Resources\ReceivingMaterialIssues\ReceivingMaterialIssueResource;
use App\Models\MaterialIssue;
use App\Models\MaterialIssueDetail;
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
        ->assertSee('Daftar Penerimaan Barang')
        ->assertDontSee('Atur Jumlah Salinan')
        ->assertDontSee('Cetak 1 Label Barcode');

    $this->get('/pergudangan-sparepart/sparepart-stocks')
        ->assertOk()
        ->assertSee('Stok Barang per Gudang')
        ->assertDontSee('Atur Jumlah Salinan')
        ->assertDontSee('Cetak 1 Label Barcode');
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

    // Notifikasi penerimaan parsial & kekurangan masuk ke pembuat transmittal DAN petugas Receiving
    $senderNotifs = DB::table('notifications')->where('notifiable_id', $sender->id)->pluck('data');
    $receivingStaffNotifs = DB::table('notifications')->where('notifiable_id', $receivingStaff->id)->pluck('data');

    $shortageNotif = $senderNotifs->first(fn ($data): bool => str_contains((string) $data, '5007772222'));
    $matchedNotif = $senderNotifs->first(fn ($data): bool => str_contains((string) $data, '5007771111'));

    expect($senderNotifs)->toHaveCount(2)
        ->and($receivingStaffNotifs)->toHaveCount(2)
        ->and($matchedNotif)->not->toBeNull()
        ->and($shortageNotif)->not->toBeNull()
        ->and((string) $shortageNotif)->toContain('Kurang: 2 PC');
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

test('Receiving sender and active Receiving staff receive database notifications on both partial and complete matched warehouse receipts without duplicates on re-scan', function (): void {
    $receivingRole = Role::findOrCreate('Staff Receiving', 'web');

    $sender = User::factory()->create(['name' => 'Michael Siburian', 'npk' => '3400301', 'is_active' => true]);
    $receivingColleague = User::factory()->create(['name' => 'Rina Receiving', 'npk' => '3400302', 'is_active' => true]);
    $receivingColleague->assignRole($receivingRole);

    $staff1 = User::factory()->create(['name' => 'Ardy Gudang', 'npk' => '3400303', 'is_active' => true]);
    $staff1->assignRole(PortalAccessService::ROLE_STAFF_GUDANG_SP_1);

    $wh3b01 = SparepartWarehouse::query()->where('storage_location', '3B01')->firstOrFail();
    $dest1 = WarehouseDestination::query()->where('name', 'GUDANG SPAREPART 1')->firstOrFail();

    $transmittal = WarehouseTransmittal::query()->create([
        'transmittal_no' => 'TRM-GDG/202612/0099',
        'warehouse_destination_id' => $dest1->id,
        'tanggal' => now()->toDateString(),
        'created_by' => $sender->id,
        'handover_status' => 'sent',
        'dispatched_at' => now(),
    ]);

    $batch1 = WarehouseDeliveryBatchItem::query()->create([
        'warehouse_transmittal_id' => $transmittal->id,
        'po_number' => '5300090001',
        'material_code' => '6000007',
        'description' => 'CONTROL,TEMPERATURE:BENTLY',
        'quantity' => 5,
        'uom' => 'EA',
        'storage_location' => '3B01',
        'mat_doc_105' => '5009111111',
        'status' => 'delivered',
    ]);
    $batch2 = WarehouseDeliveryBatchItem::query()->create([
        'warehouse_transmittal_id' => $transmittal->id,
        'po_number' => '5300090002',
        'material_code' => '6000008',
        'description' => 'BEARING SKF 6308',
        'quantity' => 3,
        'uom' => 'EA',
        'storage_location' => '3B01',
        'mat_doc_105' => '5009222222',
        'status' => 'delivered',
    ]);

    $item1 = WarehouseTransmittalItem::query()->create([
        'warehouse_transmittal_id' => $transmittal->id,
        'warehouse_delivery_batch_item_id' => $batch1->id,
        'qty_sent' => 5,
        'receive_status' => 'pending',
    ]);
    $item2 = WarehouseTransmittalItem::query()->create([
        'warehouse_transmittal_id' => $transmittal->id,
        'warehouse_delivery_batch_item_id' => $batch2->id,
        'qty_sent' => 3,
        'receive_status' => 'pending',
    ]);

    $service = app(SparepartTransmittalHandoverService::class);

    // 1. Terima Kode 105 pertama (parsial 1/2 item) -> Receiving mendapat notifikasi info
    $service->confirmReceipt(
        transmittal: $transmittal,
        targetWarehouse: $wh3b01,
        itemsPayload: [
            $item1->id => ['qty_received' => 5, 'bin_lokasi' => '01CRT2D02'],
        ],
        receiver: $staff1,
    );

    $senderNotifsAfterFirst = DB::table('notifications')->where('notifiable_id', $sender->id)->get();
    expect($senderNotifsAfterFirst)->toHaveCount(1)
        ->and(DB::table('notifications')->where('notifiable_id', $receivingColleague->id)->count())->toBe(1);

    $firstPayload = json_decode((string) $senderNotifsAfterFirst->first()->data, true);
    expect($firstPayload['title'])->toContain('Material Diterima Gudang (1/2 Item)')
        ->and($firstPayload['title'])->toContain('TRM-GDG/202612/0099')
        ->and($firstPayload['body'])->toContain('Ardy Gudang')
        ->and($firstPayload['body'])->toContain('3B01')
        ->and($firstPayload['body'])->toContain('105:5009111111')
        ->and($firstPayload['body'])->toContain('Rak: 01CRT2D02');

    // 2. Re-scan item pertama (idempoten) -> TIDAK boleh mengirim notifikasi duplikat
    $service->confirmReceipt(
        transmittal: $transmittal->fresh(),
        targetWarehouse: $wh3b01,
        itemsPayload: [
            $item1->id => ['qty_received' => 5, 'bin_lokasi' => '01CRT2D02'],
        ],
        receiver: $staff1,
    );
    expect(DB::table('notifications')->where('notifiable_id', $sender->id)->count())->toBe(1);

    // 3. Terima Kode 105 kedua (lengkap 2/2 item) -> Receiving mendapat notifikasi diterima lengkap
    $service->confirmReceipt(
        transmittal: $transmittal->fresh(),
        targetWarehouse: $wh3b01,
        itemsPayload: [
            $item2->id => ['qty_received' => 3, 'bin_lokasi' => '01B-04'],
        ],
        receiver: $staff1,
    );

    $senderNotifsAfterSecond = DB::table('notifications')
        ->where('notifiable_id', $sender->id)
        ->pluck('data')
        ->map(fn ($raw): array => json_decode((string) $raw, true) ?: []);

    expect($senderNotifsAfterSecond)->toHaveCount(2);
    $completePayload = $senderNotifsAfterSecond->first(
        fn (array $payload): bool => str_contains((string) ($payload['title'] ?? ''), 'Material Diterima Lengkap'),
    );
    expect($completePayload)->not->toBeNull()
        ->and($completePayload['title'])->toContain('Material Diterima Lengkap')
        ->and($completePayload['body'])->toContain('2/2 item selesai')
        ->and($completePayload['body'])->toContain('105:5009222222')
        ->and($completePayload['body'])->toContain('Rak: 01B-04');

    // Relasi batchItem -> transmittalItem tersedia untuk tampilan status MB51
    expect($batch1->fresh()->transmittalItem?->receive_status)->toBe('matched')
        ->and($batch2->fresh()->transmittalItem?->assigned_bin_lokasi)->toBe('01B-04');
});

test('Scan Terima Transmittal shows MIR info, qty taken, requester, hides WhatsApp when reservation exists, and shows polite WhatsApp reservation reminder button when reservation is missing', function (): void {
    if (! Schema::hasTable('material_issues')) {
        Schema::create('material_issues', function (Blueprint $table): void {
            $table->id();
            $table->string('jenis_mir')->default('digital');
            $table->string('mir_number')->nullable();
            $table->date('tanggal')->nullable();
            $table->string('po_number')->nullable();
            $table->foreignId('delivery_order_receipt_id')->nullable();
            $table->string('no_hp')->nullable();
            $table->string('no_reservasi')->nullable();
            $table->string('diminta_oleh')->nullable();
            $table->string('diterima_oleh')->nullable();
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

    if (! Schema::hasTable('delivery_order_receipt_details')) {
        Schema::create('delivery_order_receipt_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_order_receipt_id')->nullable();
            $table->foreignId('purchase_order_issued_id')->nullable();
            $table->string('item_no')->nullable();
            $table->string('material_code')->nullable();
            $table->string('description')->nullable();
            $table->decimal('quantity', 15, 3)->nullable();
            $table->string('uoi')->nullable();
            $table->timestamps();
        });
    }

    $service = app(SparepartTransmittalHandoverService::class);

    // Uji normalisasi nomor WhatsApp Indonesia
    expect($service->formatIndonesianWhatsappPhone('0812-3456-7890'))->toBe('6281234567890')
        ->and($service->formatIndonesianWhatsappPhone('+62 813 9988 7766'))->toBe('6281399887766')
        ->and($service->formatIndonesianWhatsappPhone('81299998888'))->toBe('6281299998888')
        ->and($service->formatIndonesianWhatsappPhone('620811223344'))->toBe('62811223344')
        ->and($service->formatIndonesianWhatsappPhone('-'))->toBeNull();

    $staff1 = User::factory()->create(['name' => 'Ardy Gudang', 'npk' => '3400401', 'is_active' => true]);
    $staff1->assignRole(PortalAccessService::ROLE_STAFF_GUDANG_SP_1);
    $dest1 = WarehouseDestination::query()->where('name', 'GUDANG SPAREPART 1')->firstOrFail();

    $transmittal = WarehouseTransmittal::query()->create([
        'transmittal_no' => 'TR-WH/2026/12/0401',
        'warehouse_destination_id' => $dest1->id,
        'tanggal' => now()->toDateString(),
        'handover_status' => 'sent',
    ]);

    // Kasus 1: Material punya MIR TANPA nomor reservasi -> wajib tampil info MIR + tombol WhatsApp penagihan reservasi
    $doDetailNoRes = DB::table('delivery_order_receipt_details')->insertGetId([
        'item_no' => '10',
        'material_code' => '6001111',
        'description' => 'VALVE GLOBE 2 INCH',
        'quantity' => 10,
        'uoi' => 'EA',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $batchNoRes = WarehouseDeliveryBatchItem::query()->create([
        'warehouse_transmittal_id' => $transmittal->id,
        'delivery_order_receipt_detail_id' => $doDetailNoRes,
        'po_number' => '5300091111',
        'item_no' => '10',
        'material_code' => '6001111',
        'description' => 'VALVE GLOBE 2 INCH',
        'quantity' => 10,
        'uom' => 'EA',
        'storage_location' => '3B01',
        'mat_doc_105' => '5009333333',
        'status' => 'delivered',
    ]);

    $itemNoRes = WarehouseTransmittalItem::query()->create([
        'warehouse_transmittal_id' => $transmittal->id,
        'warehouse_delivery_batch_item_id' => $batchNoRes->id,
        'delivery_order_receipt_detail_id' => $doDetailNoRes,
        'qty_sent' => 10,
        'receive_status' => 'pending',
    ]);

    $mirNoRes = MaterialIssue::query()->create([
        'jenis_mir' => 'digital',
        'mir_number' => 'MIR/202612/0111',
        'tanggal' => now()->toDateString(),
        'po_number' => '5300091111',
        'no_hp' => '0812-3456-7890',
        'no_reservasi' => null,
        'diminta_oleh' => 'Hendra Wijaya',
        'npk' => '2100777',
        'departemen' => 'Pemeliharaan',
        'bagian' => 'Mekanik P1A',
    ]);

    MaterialIssueDetail::query()->create([
        'material_issue_id' => $mirNoRes->id,
        'delivery_order_receipt_detail_id' => $doDetailNoRes,
        'diminta' => 3,
        'diserahkan' => 3,
    ]);

    // Kasus 2: Material punya MIR DENGAN nomor reservasi -> tampil nomor reservasi & TIDAK ada tombol WhatsApp
    $doDetailWithRes = DB::table('delivery_order_receipt_details')->insertGetId([
        'item_no' => '20',
        'material_code' => '6002222',
        'description' => 'GASKET SPIRAL WOUND',
        'quantity' => 8,
        'uoi' => 'EA',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $batchWithRes = WarehouseDeliveryBatchItem::query()->create([
        'warehouse_transmittal_id' => $transmittal->id,
        'delivery_order_receipt_detail_id' => $doDetailWithRes,
        'po_number' => '5300092222',
        'item_no' => '20',
        'material_code' => '6002222',
        'description' => 'GASKET SPIRAL WOUND',
        'quantity' => 8,
        'uom' => 'EA',
        'storage_location' => '3B01',
        'mat_doc_105' => '5009444444',
        'status' => 'delivered',
    ]);

    $itemWithRes = WarehouseTransmittalItem::query()->create([
        'warehouse_transmittal_id' => $transmittal->id,
        'warehouse_delivery_batch_item_id' => $batchWithRes->id,
        'delivery_order_receipt_detail_id' => $doDetailWithRes,
        'qty_sent' => 8,
        'receive_status' => 'pending',
    ]);

    $mirWithRes = MaterialIssue::query()->create([
        'jenis_mir' => 'digital',
        'mir_number' => 'MIR/202612/0222',
        'tanggal' => now()->toDateString(),
        'po_number' => '5300092222',
        'no_hp' => '0813-9999-0000',
        'no_reservasi' => '4500987654',
        'diminta_oleh' => 'Dedi Kurniawan',
        'npk' => '2100888',
        'departemen' => 'Operasi',
        'bagian' => 'Pabrik 2',
    ]);

    MaterialIssueDetail::query()->create([
        'material_issue_id' => $mirWithRes->id,
        'delivery_order_receipt_detail_id' => $doDetailWithRes,
        'diminta' => 2,
        'diserahkan' => 2,
    ]);

    // Verifikasi hasil service untuk kedua kasus
    $mirMap = $service->resolveMirInfoForItems(
        WarehouseTransmittalItem::query()->with(['batchItem', 'detail'])->whereIn('id', [$itemNoRes->id, $itemWithRes->id])->get(),
        '3B01 — Gudang Sparepart 1',
    );

    $noResInfo = $mirMap[$itemNoRes->id];
    expect($noResInfo['has_mir'])->toBeTrue()
        ->and($noResInfo['total_mir_qty'])->toBe(3.0)
        ->and($noResInfo['has_missing_reservation'])->toBeTrue()
        ->and($noResInfo['records'][0]['requester_name'])->toBe('Hendra Wijaya')
        ->and($noResInfo['records'][0]['has_reservation'])->toBeFalse()
        ->and($noResInfo['records'][0]['whatsapp_phone'])->toBe('6281234567890')
        ->and($noResInfo['records'][0]['whatsapp_url'])->toStartWith('https://wa.me/6281234567890?text=')
        ->and($noResInfo['records'][0]['whatsapp_message'])->toContain('Hendra Wijaya')
        ->and($noResInfo['records'][0]['whatsapp_message'])->toContain('Reservasi')
        ->and($noResInfo['records'][0]['whatsapp_message'])->toContain('MIR/202612/0111')
        ->and($noResInfo['records'][0]['whatsapp_message'])->toContain('5009333333')
        ->and($noResInfo['records'][0]['view_url'])->toContain('/receiving/material-issues/');

    $withResInfo = $mirMap[$itemWithRes->id];
    expect($withResInfo['has_mir'])->toBeTrue()
        ->and($withResInfo['total_mir_qty'])->toBe(2.0)
        ->and($withResInfo['has_missing_reservation'])->toBeFalse()
        ->and($withResInfo['records'][0]['no_reservasi'])->toBe('4500987654')
        ->and($withResInfo['records'][0]['whatsapp_url'])->toBeNull()
        ->and($withResInfo['records'][0]['view_url'])->toContain('/receiving/material-issues/');

    // Verifikasi tampilan Livewire ScanReceiveTransmittal
    $this->actingAs($staff1);
    Filament::setCurrentPanel(Filament::getPanel(PortalAccessService::PANEL_WAREHOUSE_SPAREPART));

    // Scan Kode 105 tanpa reservasi -> tampil tombol Lihat MIR (tab baru), Cetak Label Material, WhatsApp & aksi penyesuaian Qty MIR bekerja
    $scanComponent = Livewire::test(ScanReceiveTransmittal::class)
        ->call('processScan', '5009333333')
        ->assertSee('MIR/202612/0111')
        ->assertSee('Hendra Wijaya')
        ->assertSee('Belum Ada Nomor Reservasi')
        ->assertSee('Lihat MIR')
        ->assertSee('Cetak Label Material')
        ->assertSee('Submit Penerimaan Material')
        ->assertSee('target="_blank"', false)
        ->assertSee('Hubungi via WhatsApp')
        ->assertSee('https://wa.me/6281234567890?text=', false);

    // Pastikan floating mobile bar hanya memiliki 2 tombol: "Scan Lain" dan "Submit Penerimaan Material" (tanpa Cetak Label)
    // dan mengambang di atas .pkt-mobile-dock (z-index: 39) agar menu floating tidak tertutup
    $renderedHtml = $scanComponent->html();
    preg_match('/<div class="sp-sticky-mobile-bar[^"]*">.*?<\/div>\s*<\/div>/s', $renderedHtml, $stickyMatch);
    expect($stickyMatch[0] ?? '')->toContain('Scan Lain')
        ->and($stickyMatch[0] ?? '')->toContain('Submit Penerimaan Material')
        ->and($stickyMatch[0] ?? '')->not->toContain('Cetak Label')
        ->and($renderedHtml)->toContain('bottom: calc(5.65rem + env(safe-area-inset-bottom))')
        ->and($renderedHtml)->toContain('z-index: 36;');

    $scanComponent
        ->call('applyMirShortageQty', $itemNoRes->id)
        ->assertSet("itemInputs.{$itemNoRes->id}.qty_received", '7');

    // Scan Kode 105 yang sudah punya nomor reservasi -> tampil nomor reservasi, Lihat MIR tetap muncul, & tombol WhatsApp TIDAK ditampilkan
    Livewire::test(ScanReceiveTransmittal::class)
        ->call('processScan', '5009444444')
        ->assertSee('MIR/202612/0222')
        ->assertSee('Dedi Kurniawan')
        ->assertSee('Reservasi: 4500987654')
        ->assertSee('Lihat MIR')
        ->assertSee('tidak perlu menghubungi user')
        ->assertDontSee('Hubungi via WhatsApp');
});
