<?php

use App\Filament\SparepartWarehouse\Resources\SparepartStocks\SparepartStockResource;
use App\Models\SparepartMasterPlanner;
use App\Models\SparepartMasterPlantArea;
use App\Models\SparepartMasterUser;
use App\Models\SparepartStock;
use App\Models\SparepartStockCard;
use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Models\WarehouseDestination;
use App\Services\PortalAccessService;
use App\Services\SparepartStockLedgerService;
use Database\Seeders\SparepartWarehouseRolesSeeder;
use Database\Seeders\SparepartWarehouseSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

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

    if (! Schema::hasTable('warehouse_destinations')) {
        Schema::create('warehouse_destinations', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->foreignId('pic_id')->nullable();
            $table->timestamps();
        });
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

    $coreMigration = database_path('migrations/2026_12_15_000100_create_sparepart_warehouse_core_tables.php');
    if (is_file($coreMigration) && ! Schema::hasTable('sparepart_warehouses')) {
        (include $coreMigration)->up();
    }

    $this->seed(SparepartWarehouseRolesSeeder::class);
});

test('SparepartWarehouseSeeder creates all 6 SAP Storage Locations across 3 groups idempotently and links warehouse_destinations', function (): void {
    WarehouseDestination::query()->firstOrCreate(['name' => 'GUDANG SPAREPART 1']);
    WarehouseDestination::query()->firstOrCreate(['name' => 'GUDANG SPAREPART 2']);
    WarehouseDestination::query()->firstOrCreate(['name' => 'GUDANG EX-KPA']);

    $this->seed(SparepartWarehouseSeeder::class);
    $this->seed(SparepartWarehouseSeeder::class);

    $warehouses = SparepartWarehouse::query()->orderBy('storage_location')->get()->keyBy('storage_location');

    expect($warehouses)->toHaveCount(6)
        ->and($warehouses['3B01']->group_code)->toBe('GS1')
        ->and($warehouses['3B01']->name)->toBe('Gudang Sparepart 1')
        ->and($warehouses['3B02']->group_code)->toBe('GS1')
        ->and($warehouses['3B02']->name)->toBe('Gudang Sparepart 1')
        ->and($warehouses['3C01']->group_code)->toBe('GS2')
        ->and($warehouses['3C01']->name)->toBe('Gudang Bulk Material')
        ->and($warehouses['3H01']->group_code)->toBe('GS2')
        ->and($warehouses['3H01']->name)->toBe('Gudang Alat Berat')
        ->and($warehouses['3B04']->group_code)->toBe('GS3')
        ->and($warehouses['3B04']->name)->toBe('Gudang Ex KPA')
        ->and($warehouses['3C02']->group_code)->toBe('GS3')
        ->and($warehouses['3C02']->name)->toBe('Gudang Rotor');

    expect($warehouses['3B01']->warehouseDestination?->name)->toBe('GUDANG SPAREPART 1')
        ->and($warehouses['3C01']->warehouseDestination?->name)->toBe('GUDANG SPAREPART 2')
        ->and($warehouses['3B04']->warehouseDestination?->name)->toBe('GUDANG EX-KPA')
        ->and($warehouses['3C02']->warehouseDestination?->name)->toBe('GUDANG SPAREPART 3');
});

test('SparepartStockLedgerService handles atomic IN, OUT, negative BOH override flag, and isolates same material across warehouses', function (): void {
    $this->seed(SparepartWarehouseSeeder::class);

    $wh3b01 = SparepartWarehouse::query()->where('storage_location', '3B01')->firstOrFail();
    $wh3c01 = SparepartWarehouse::query()->where('storage_location', '3C01')->firstOrFail();

    $actor = User::factory()->create(['npk' => '3200001', 'is_active' => true]);
    $actor->assignRole(PortalAccessService::ROLE_AVP_GUDANG_SP);

    $ledger = app(SparepartStockLedgerService::class);

    // 1. Record IN on 3B01 & 3C01 with same material code
    $stock3b01 = $ledger->recordIn(
        warehouse: $wh3b01,
        materialCode: '10000123',
        description: 'BEARING BALL 6205-2Z SKF',
        uom: 'EA',
        qty: 4,
        referenceNo: 'PO-5300010001',
        actor: $actor,
        binLokasi: 'A1-02',
    );

    $stock3c01 = $ledger->recordIn(
        warehouse: $wh3c01,
        materialCode: '10000123',
        description: 'BEARING BALL 6205-2Z SKF',
        uom: 'EA',
        qty: 20,
        referenceNo: 'PO-5300010002',
        actor: $actor,
        binLokasi: 'B4-01',
    );

    expect((float) $stock3b01->qty_boh)->toBe(4.0)
        ->and($stock3b01->bin_lokasi)->toBe('A1-02')
        ->and((float) $stock3c01->qty_boh)->toBe(20.0)
        ->and(SparepartStock::query()->where('material_code_sap', '10000123')->count())->toBe(2);

    // 2. Record OUT on 3B01 exceeding BOH (4 - 10 = -6) with allowNegative = true
    $outResult = $ledger->recordOut(
        warehouse: $wh3b01,
        materialCode: '10000123',
        description: 'BEARING BALL 6205-2Z SKF',
        uom: 'EA',
        qty: 10,
        referenceNo: 'MIR-SP/202612/0001',
        actor: $actor,
        allowNegative: true,
    );

    expect($outResult['boh_before'])->toBe(4.0)
        ->and($outResult['boh_after'])->toBe(-6.0)
        ->and($outResult['is_negative_stock'])->toBeTrue()
        ->and((float) $stock3b01->fresh()->qty_boh)->toBe(-6.0)
        ->and((float) $stock3b01->fresh()->qty_issued_total)->toBe(10.0)
        ->and((float) $stock3c01->fresh()->qty_boh)->toBe(20.0);

    $outCard = SparepartStockCard::query()
        ->where('sparepart_warehouse_id', $wh3b01->id)
        ->where('movement_type', 'out')
        ->firstOrFail();

    expect((float) $outCard->qty_out)->toBe(10.0)
        ->and((float) $outCard->sisa_stok)->toBe(-6.0)
        ->and($outCard->is_negative_stock)->toBeTrue();

    // 3. When allowNegative = false, exceeding BOH must throw
    expect(fn () => $ledger->recordOut(
        warehouse: $wh3c01,
        materialCode: '10000123',
        description: 'BEARING BALL 6205-2Z SKF',
        uom: 'EA',
        qty: 25,
        referenceNo: 'MIR-STRICT-1',
        actor: $actor,
        allowNegative: false,
    ))->toThrow(RuntimeException::class);

    expect((float) $stock3c01->fresh()->qty_boh)->toBe(20.0);
});

test('SparepartStockLedgerService::adjustStock enforces write-scope for single-warehouse staff', function (): void {
    $this->seed(SparepartWarehouseSeeder::class);

    $wh3b01 = SparepartWarehouse::query()->where('storage_location', '3B01')->firstOrFail();
    $wh3c01 = SparepartWarehouse::query()->where('storage_location', '3C01')->firstOrFail();

    $staff1 = User::factory()->create(['npk' => '3200002', 'is_active' => true]);
    $staff1->assignRole(PortalAccessService::ROLE_STAFF_GUDANG_SP_1);

    $ledger = app(SparepartStockLedgerService::class);

    $stock3b01 = SparepartStock::query()->create([
        'sparepart_warehouse_id' => $wh3b01->id,
        'material_code_sap' => '20000111',
        'description' => 'GASKET SPIRAL WOUND',
        'uom' => 'EA',
        'qty_boh' => 10,
    ]);

    $stock3c01 = SparepartStock::query()->create([
        'sparepart_warehouse_id' => $wh3c01->id,
        'material_code_sap' => '20000222',
        'description' => 'VALVE GATE 2 INCH',
        'uom' => 'EA',
        'qty_boh' => 5,
    ]);

    // Staff 1 CAN adjust 3B01 (GS1)
    $adjusted = $ledger->adjustStock($stock3b01, 15, 'Stock Opname', $staff1);
    expect((float) $adjusted->qty_boh)->toBe(15.0);

    // Staff 1 CANNOT adjust 3C01 (GS2)
    expect(fn () => $ledger->adjustStock($stock3c01, 8, 'Unauthorized Opname', $staff1))
        ->toThrow(AuthorizationException::class);

    expect((float) $stock3c01->fresh()->qty_boh)->toBe(5.0);
});

test('Read-All / Write-Scoped policies allow Staff Gudang Sparepart 1 to view all 6 warehouses but edit only GS1', function (): void {
    $this->seed(SparepartWarehouseSeeder::class);

    $wh3b01 = SparepartWarehouse::query()->where('storage_location', '3B01')->firstOrFail();
    $wh3c01 = SparepartWarehouse::query()->where('storage_location', '3C01')->firstOrFail();

    $stock3b01 = SparepartStock::query()->create([
        'sparepart_warehouse_id' => $wh3b01->id,
        'material_code_sap' => '30000111',
        'description' => 'SEAL MECHANICAL PUMP 3B01',
        'uom' => 'EA',
        'qty_boh' => 12,
        'bin_lokasi' => 'R1-A2',
    ]);

    $stock3c01 = SparepartStock::query()->create([
        'sparepart_warehouse_id' => $wh3c01->id,
        'material_code_sap' => '30000222',
        'description' => 'BOLT STUD BULK 3C01',
        'uom' => 'EA',
        'qty_boh' => 50,
        'bin_lokasi' => 'BLK-05',
    ]);

    SparepartMasterUser::query()->create([
        'npk' => '2100777',
        'name' => 'Budi Teknisi',
        'unit_kerja' => 'HARMEKANIK P1A',
    ]);
    SparepartMasterPlanner::query()->create(['name' => 'Hendra Planner']);
    SparepartMasterPlantArea::query()->create(['pabrik' => 'Pabrik 1A', 'area' => 'Ammonia']);

    $staff1 = User::factory()->create(['npk' => '3300001', 'is_active' => true]);
    $staff1->assignRole(PortalAccessService::ROLE_STAFF_GUDANG_SP_1);

    $avp = User::factory()->create(['npk' => '3300002', 'is_active' => true]);
    $avp->assignRole(PortalAccessService::ROLE_AVP_GUDANG_SP);

    // Policy assertions for Staff 1
    expect(Gate::forUser($staff1)->allows('viewAny', SparepartStock::class))->toBeTrue()
        ->and(Gate::forUser($staff1)->allows('view', $stock3b01))->toBeTrue()
        ->and(Gate::forUser($staff1)->allows('view', $stock3c01))->toBeTrue()
        ->and(Gate::forUser($staff1)->allows('update', $stock3b01))->toBeTrue()
        ->and(Gate::forUser($staff1)->allows('update', $stock3c01))->toBeFalse()
        ->and(Gate::forUser($staff1)->allows('update', $wh3b01))->toBeFalse();

    // Policy assertions for AVP
    expect(Gate::forUser($avp)->allows('update', $stock3b01))->toBeTrue()
        ->and(Gate::forUser($avp)->allows('update', $stock3c01))->toBeTrue()
        ->and(Gate::forUser($avp)->allows('update', $wh3b01))->toBeTrue();

    // HTTP Filament route enforcement for Staff 1
    $this->actingAs($staff1);
    Filament::setCurrentPanel(Filament::getPanel(PortalAccessService::PANEL_WAREHOUSE_SPAREPART));

    $this->get(SparepartStockResource::getUrl('index'))
        ->assertOk()
        ->assertSee('Stok Barang per Gudang');

    $this->get(SparepartStockResource::getUrl('edit', ['record' => $stock3b01]))
        ->assertOk();

    $this->get(SparepartStockResource::getUrl('edit', ['record' => $stock3c01]))
        ->assertForbidden();

    $this->get('/pergudangan-sparepart/sparepart-stock-cards')->assertOk();
    $this->get('/pergudangan-sparepart/sparepart-warehouses')->assertOk();
    $this->get('/pergudangan-sparepart/sparepart-master-users')->assertOk();
    $this->get('/pergudangan-sparepart/sparepart-master-planners')->assertOk();
    $this->get('/pergudangan-sparepart/sparepart-master-plant-areas')->assertOk();
    $this->get('/pergudangan-sparepart/sparepart-master-users/create')->assertForbidden();

    // AVP can edit both 3B01 and 3C01 and create master data
    $this->actingAs($avp);
    $this->get(SparepartStockResource::getUrl('edit', ['record' => $stock3c01]))->assertOk();
    $this->get('/pergudangan-sparepart/sparepart-master-users/create')->assertOk();
});
