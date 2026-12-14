<?php

use App\Livewire\Frontend\PublicSparepartMirForm;
use App\Models\SparepartIssue;
use App\Models\SparepartStock;
use App\Models\SparepartStockCard;
use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Services\PortalAccessService;
use App\Services\SparepartIssueService;
use Database\Seeders\SparepartWarehouseRolesSeeder;
use Database\Seeders\SparepartWarehouseSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Gate;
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

    foreach ([
        '2026_12_15_000100_create_sparepart_warehouse_core_tables.php' => 'sparepart_warehouses',
        '2026_12_15_000400_create_sparepart_issues_tables.php' => 'sparepart_issues',
    ] as $file => $table) {
        $path = database_path('migrations/'.$file);
        if (is_file($path) && ! Schema::hasTable($table)) {
            (include $path)->up();
        }
    }

    $this->seed(SparepartWarehouseRolesSeeder::class);
    $this->seed(SparepartWarehouseSeeder::class);
});

test('MIR isolates stock per warehouse, permits negative BOH with audit flags, and transitions to issued after Inspect Reservasi + CI', function (): void {
    $staff1 = User::factory()->create(['npk' => '3600001', 'is_active' => true]);
    $staff1->assignRole(PortalAccessService::ROLE_STAFF_GUDANG_SP_1);

    $wh3b01 = SparepartWarehouse::query()->where('storage_location', '3B01')->firstOrFail();
    $wh3c01 = SparepartWarehouse::query()->where('storage_location', '3C01')->firstOrFail();

    $stock3b01 = SparepartStock::query()->create([
        'sparepart_warehouse_id' => $wh3b01->id,
        'material_code_sap' => '60000111',
        'description' => 'MECHANICAL SEAL CRANE',
        'uom' => 'EA',
        'qty_boh' => 4,
        'bin_lokasi' => 'A2-01',
    ]);

    $stock3c01 = SparepartStock::query()->create([
        'sparepart_warehouse_id' => $wh3c01->id,
        'material_code_sap' => '60000111',
        'description' => 'MECHANICAL SEAL CRANE',
        'uom' => 'EA',
        'qty_boh' => 30,
        'bin_lokasi' => 'BLK-02',
    ]);

    $service = app(SparepartIssueService::class);

    // Issue 10 EA when BOH is 4 EA -> allowed with negative BOH audit override
    $issue = $service->createIssue(
        header: [
            'issue_type' => 'rutin',
            'sparepart_warehouse_id' => $wh3b01->id,
            'reservation_no' => 'RES-2026-0091',
            'requester_npk' => '2100555',
            'requester_name' => 'Agus Santoso',
            'unit_kerja' => 'HARMEKANIK P1A',
            'equipment_no' => 'P-101A',
            'pabrik' => 'Pabrik 1A',
            'area' => 'Ammonia',
            'planner_name' => 'Hendra Planner',
        ],
        items: [
            [
                'material_code_sap' => '60000111',
                'description' => 'MECHANICAL SEAL CRANE',
                'uom' => 'EA',
                'qty_requested' => 10,
                'qty_issued' => 10,
            ],
        ],
        actor: $staff1,
        enforceWarehouseScope: true,
    );

    expect($issue->mir_number)->toStartWith('MIR-SP/')
        ->and($issue->issue_type)->toBe('rutin')
        ->and($issue->status)->toBe('pending_inspection')
        ->and($issue->has_negative_stock_override)->toBeTrue();

    $item = $issue->items()->firstOrFail();
    expect((float) $item->boh_before)->toBe(4.0)
        ->and((float) $item->boh_after)->toBe(-6.0)
        ->and($item->is_negative_stock_override)->toBeTrue();

    // 3B01 deducted to -6, 3C01 completely untouched at 30
    expect((float) $stock3b01->fresh()->qty_boh)->toBe(-6.0)
        ->and((float) $stock3c01->fresh()->qty_boh)->toBe(30.0)
        ->and(SparepartStockCard::query()->where('sparepart_warehouse_id', $wh3b01->id)->where('is_negative_stock', true)->count())->toBe(1);

    // Step 1: Inspect Reservasi only -> stays pending_inspection
    $afterRes = $service->toggleInspectReservasi($issue, true, $staff1);
    expect($afterRes->inspect_reservasi)->toBeTrue()
        ->and($afterRes->status)->toBe('pending_inspection');

    // Step 2: Inspect CI -> auto-transitions to issued!
    $afterCi = $service->toggleInspectCi($afterRes, true, $staff1);
    expect($afterCi->inspect_ci)->toBeTrue()
        ->and($afterCi->status)->toBe('issued')
        ->and($afterCi->issued_at)->not->toBeNull();
});

test('Write-scope forbids Staff 1 from inspecting or editing 3C01 TA MIR while allowing view, and PDF/Resources render', function (): void {
    $avp = User::factory()->create(['npk' => '3600010', 'is_active' => true]);
    $avp->assignRole(PortalAccessService::ROLE_AVP_GUDANG_SP);

    $staff1 = User::factory()->create(['npk' => '3600011', 'is_active' => true]);
    $staff1->assignRole(PortalAccessService::ROLE_STAFF_GUDANG_SP_1);

    $wh3c01 = SparepartWarehouse::query()->where('storage_location', '3C01')->firstOrFail();
    SparepartStock::query()->create([
        'sparepart_warehouse_id' => $wh3c01->id,
        'material_code_sap' => '60000222',
        'description' => 'STUD BOLT TA REACTOR',
        'uom' => 'EA',
        'qty_boh' => 50,
    ]);

    $service = app(SparepartIssueService::class);
    $taIssue = $service->createIssue(
        header: [
            'issue_type' => 'ta',
            'sparepart_warehouse_id' => $wh3c01->id,
            'reservation_no' => 'RES-TA-001',
            'requester_npk' => '2100777',
            'requester_name' => 'Dedi TA',
            'unit_kerja' => 'TA P3',
        ],
        items: [
            [
                'material_code_sap' => '60000222',
                'description' => 'STUD BOLT TA REACTOR',
                'uom' => 'EA',
                'qty_requested' => 5,
                'qty_issued' => 5,
            ],
        ],
        actor: $avp,
    );

    expect(Gate::forUser($staff1)->allows('view', $taIssue))->toBeTrue()
        ->and(Gate::forUser($staff1)->allows('update', $taIssue))->toBeFalse();

    expect(fn () => $service->toggleInspectReservasi($taIssue, true, $staff1))
        ->toThrow(AuthorizationException::class);

    expect(fn () => $service->toggleInspectCi($taIssue, true, $staff1))
        ->toThrow(AuthorizationException::class);

    $this->actingAs($staff1);
    Filament::setCurrentPanel(Filament::getPanel(PortalAccessService::PANEL_WAREHOUSE_SPAREPART));

    $this->get('/pergudangan-sparepart/sparepart-routine-issues')->assertOk();
    $this->get('/pergudangan-sparepart/sparepart-ta-issues')->assertOk();
    $this->get('/pergudangan-sparepart/sparepart-issued-histories')->assertOk();
    $this->get('/pergudangan-sparepart/sparepart-ta-issues/'.$taIssue->id.'/edit')->assertForbidden();

    $this->get(route('filament.warehouse_sparepart.issues.print', $taIssue))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    // User without warehouse view permission is forbidden from printing MIR PDF
    $outsider = User::factory()->create(['npk' => '3600099', 'is_active' => true]);
    $this->actingAs($outsider)
        ->get(route('filament.warehouse_sparepart.issues.print', $taIssue))
        ->assertForbidden();
});

test('Public MIR Sparepart form at /pengambilan-barang/mir-sparepart warns on negative BOH and creates per-warehouse MIR', function (): void {
    $wh3b01 = SparepartWarehouse::query()->where('storage_location', '3B01')->firstOrFail();

    $stock = SparepartStock::query()->create([
        'sparepart_warehouse_id' => $wh3b01->id,
        'material_code_sap' => '70000333',
        'description' => 'GASKET RING JOINT RTJ',
        'uom' => 'EA',
        'qty_boh' => 3,
        'bin_lokasi' => 'G1-04',
    ]);

    $this->get('/pengambilan-barang/mir-sparepart')
        ->assertOk()
        ->assertSee('Formulir Pengambilan Material Gudang Sparepart');

    Livewire::test(PublicSparepartMirForm::class)
        ->set('sparepart_warehouse_id', $wh3b01->id)
        ->set('issue_type', 'rutin')
        ->set('reservation_no', 'RES-PUB-001')
        ->set('requester_npk', '2100900')
        ->set('requester_name', 'Slamet Operator')
        ->set('unit_kerja', 'OPERASI P1A')
        ->set('no_hp', '08123456789')
        ->set('pabrik', 'Pabrik 1A')
        ->set('area', 'Urea')
        ->set('items', [
            [
                'material_code_sap' => '70000333',
                'description' => 'GASKET RING JOINT RTJ',
                'uom' => 'EA',
                'qty_requested' => 8,
                'current_boh' => 3,
            ],
        ])
        ->assertSee('Melebihi BOH')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('submittedMirNumber', fn ($val) => is_string($val) && str_starts_with($val, 'MIR-SP/'));

    $created = SparepartIssue::query()->where('reservation_no', 'RES-PUB-001')->firstOrFail();
    expect($created->has_negative_stock_override)->toBeTrue()
        ->and((float) $stock->fresh()->qty_boh)->toBe(-5.0);
});
