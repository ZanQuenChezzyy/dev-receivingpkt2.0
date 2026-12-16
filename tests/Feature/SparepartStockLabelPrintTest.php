<?php

use App\Models\SparepartStock;
use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Services\Code128BarcodeService;
use Database\Seeders\SparepartWarehouseSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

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
        Schema::create('permissions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });
    }

    if (! Schema::hasTable('roles')) {
        Schema::create('roles', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });
    }

    if (! Schema::hasTable('model_has_permissions')) {
        Schema::create('model_has_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['permission_id', 'model_id', 'model_type'], 'mhp_primary');
        });
    }

    if (! Schema::hasTable('model_has_roles')) {
        Schema::create('model_has_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type'], 'mhr_primary');
        });
    }

    if (! Schema::hasTable('role_has_permissions')) {
        Schema::create('role_has_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id'], 'rhp_primary');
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
        '2026_12_15_000100_create_sparepart_warehouse_core_tables.php',
        '2026_12_17_005902_add_sap_r15_columns_to_sparepart_stocks_table.php',
    ] as $file) {
        $path = database_path('migrations/'.$file);
        if (is_file($path)) {
            (include $path)->up();
        }
    }

    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->seed(SparepartWarehouseSeeder::class);
});

it('encodes Code 128B barcode modules and returns valid image data uri', function (): void {
    $service = app(Code128BarcodeService::class);

    $modules = $service->encodeModules('6176198');
    // Quiet zone 10 + Start(11) + 7 chars(77) + Checksum(11) + Stop(13) + Quiet zone 10 = 132 modul
    expect(count($modules))->toBe(132)
        ->and(array_slice($modules, 0, 10))->toBe(array_fill(0, 10, 0))
        ->and(array_slice($modules, -10))->toBe(array_fill(0, 10, 0));

    $uri = $service->toDataUri('6176198');
    expect($uri)->toMatch('/^data:image\/(png|svg\+xml);base64,/');
});

it('streams a single 3x2in landscape pdf label with exact page count and distinct pergudangan design', function (): void {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('View Any Sparepart Stock', 'web');
    $user->givePermissionTo($permission);

    $warehouse = SparepartWarehouse::query()->where('storage_location', '3C01')->firstOrFail();
    $stock = SparepartStock::query()->create([
        'sparepart_warehouse_id' => $warehouse->id,
        'material_code_sap' => '6176198',
        'description' => 'CABLE TIES:SIZE3.6X250 MM;NYLON;WHITE HEAVY DUTY INDUSTRIAL PACKAGING EXTRA',
        'uom' => 'PAK',
        'qty_boh' => 34254,
        'bin_lokasi' => 'O7SAFETY',
        'mrp_type' => 'V1',
        'abc_indicator' => 'A',
        'min_reorder_point' => 38042,
        'max_stock_level' => 66581,
        'material_group' => '5900',
        'purchasing_group' => 'D12',
        'material_type' => 'ZSP',
        'valuation_type' => 'ZORI',
    ]);

    $response = $this->actingAs($user)
        ->get(route('filament.sparepart-warehouse.resources.sparepart-stocks.print_label', [
            'sparepartStock' => $stock->id,
            'copies' => 1,
            'show_boh' => 1,
        ]));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');

    $pdfBinary = $response->getContent();
    expect(str_starts_with($pdfBinary, '%PDF-'))->toBeTrue();

    // Pastikan 1 salinan tepat menghasilkan 1 halaman stiker (tidak meluap ke halaman kosong kedua)
    preg_match_all('/\/Type\s*\/Page\b/', $pdfBinary, $pageMatches);
    expect(count($pageMatches[0]))->toBe(1);

    // Pastikan salinan=3 menghasilkan tepat 3 halaman stiker
    $multiResponse = $this->actingAs($user)
        ->get(route('filament.sparepart-warehouse.resources.sparepart-stocks.print_label', [
            'sparepartStock' => $stock->id,
            'copies' => 3,
        ]));
    $multiResponse->assertOk();
    preg_match_all('/\/Type\s*\/Page\b/', $multiResponse->getContent(), $multiPages);
    expect(count($multiPages[0]))->toBe(3);

    // Pastikan template blade mempertahankan ukuran 3in x 2in landscape & desain khas Pergudangan
    $blade = file_get_contents(resource_path('views/pdf/sparepart-stock-label.blade.php'));
    expect($blade)->toContain('size: 3in 2in landscape;')
        ->and($blade)->toContain('KODE MATERIAL')
        ->and($blade)->not->toContain('SAP')
        ->and($blade)->toContain('BIN / LOKASI RAK')
        ->and($blade)->toContain('MIN / MAX');
});

it('streams bulk pdf labels for multiple selected stocks and enforces authorization', function (): void {
    $warehouse1 = SparepartWarehouse::query()->where('storage_location', '3B01')->firstOrFail();
    $warehouse2 = SparepartWarehouse::query()->where('storage_location', '3B04')->firstOrFail();

    $s1 = SparepartStock::query()->create([
        'sparepart_warehouse_id' => $warehouse1->id,
        'material_code_sap' => '6033961',
        'description' => 'WASHER,FLAT:M4;4.48X10X0.7MM;SS304',
        'uom' => 'EA',
        'qty_boh' => 100,
        'bin_lokasi' => '01A-02',
    ]);
    $s2 = SparepartStock::query()->create([
        'sparepart_warehouse_id' => $warehouse2->id,
        'material_code_sap' => '6099002',
        'description' => 'BEARING EX KPA 6205',
        'uom' => 'EA',
        'qty_boh' => 12,
        'bin_lokasi' => 'KPA-01',
    ]);

    // Pengguna tanpa izin harus ditolak (403)
    $unauthorized = User::factory()->create();
    $this->actingAs($unauthorized)
        ->get(route('filament.sparepart-warehouse.resources.sparepart-stocks.print_label', $s1))
        ->assertForbidden();

    // Pengguna dengan role Developer dapat mencetak massal
    $dev = User::factory()->create();
    $devRole = Role::findOrCreate('Developer', 'web');
    $dev->assignRole($devRole);

    $this->actingAs($dev)
        ->get(route('filament.sparepart-warehouse.resources.sparepart-stocks.bulk_print_label', [
            'ids' => '',
        ]))
        ->assertUnprocessable();

    $bulkResponse = $this->actingAs($dev)
        ->get(route('filament.sparepart-warehouse.resources.sparepart-stocks.bulk_print_label', [
            'ids' => "{$s1->id},{$s2->id}",
            'copies' => 1,
        ]));

    $bulkResponse->assertOk();
    expect($bulkResponse->headers->get('content-type'))->toContain('application/pdf');
    preg_match_all('/\/Type\s*\/Page\b/', $bulkResponse->getContent(), $bulkPages);
    expect(count($bulkPages[0]))->toBe(2);
});
