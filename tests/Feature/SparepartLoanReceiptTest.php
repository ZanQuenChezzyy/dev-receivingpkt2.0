<?php

use App\Models\SparepartStock;
use App\Models\SparepartStockCard;
use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Services\PortalAccessService;
use App\Services\SparepartLoanHandoverService;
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
        '2026_12_15_000300_create_sparepart_loan_receipts_table.php' => 'sparepart_loan_receipts',
    ] as $file => $table) {
        $path = database_path('migrations/'.$file);
        if (is_file($path) && ! Schema::hasTable($table)) {
            (include $path)->up();
        }
    }

    $this->seed(SparepartWarehouseRolesSeeder::class);
    $this->seed(SparepartWarehouseSeeder::class);
});

test('Receiving hands off user loan to warehouse, staff confirms receipt posting BOH & stock card idempotently, and closes loan', function (): void {
    $receivingStaff = User::factory()->create(['npk' => '3500001', 'is_active' => true]);
    $staff1 = User::factory()->create(['npk' => '3500002', 'is_active' => true]);
    $staff1->assignRole(PortalAccessService::ROLE_STAFF_GUDANG_SP_1);

    $wh3b01 = SparepartWarehouse::query()->where('storage_location', '3B01')->firstOrFail();

    $service = app(SparepartLoanHandoverService::class);

    $loan = $service->handoffFromReceiving([
        'source_type' => 'receiving_loan',
        'sparepart_warehouse_id' => $wh3b01->id,
        'material_code_sap' => '50000123',
        'description' => 'MOTOR ELECTRIC 15KW (PINJAMAN USER)',
        'qty_borrowed' => 2,
        'uom' => 'EA',
        'borrower_name' => 'Andi Pratama',
        'borrower_npk' => '2100888',
        'borrower_unit' => 'HARLISTRIK P2',
        'equipment_no' => 'EQ-P2-M101',
        'return_due_date' => now()->addDays(14)->toDateString(),
        'notes' => 'Dipinjam darurat untuk perbaikan pompa',
    ], $receivingStaff);

    expect($loan->loan_no)->toStartWith('PINJ-SP/')
        ->and($loan->status)->toBe('menunggu_terima')
        ->and($loan->receiving_handed_by)->toBe($receivingStaff->id);

    // Staff 1 confirms receipt at 3B01 with post_to_stock = true
    $confirmed = $service->confirmReceiveAtWarehouse(
        loan: $loan,
        qtyReceived: 2,
        binLokasi: 'LOAN-A1',
        postToStock: true,
        receiver: $staff1,
    );

    expect($confirmed->status)->toBe('diterima_gudang')
        ->and((float) $confirmed->qty_received_warehouse)->toBe(2.0)
        ->and($confirmed->warehouse_received_by)->toBe($staff1->id)
        ->and($confirmed->post_to_stock)->toBeTrue();

    $stock = SparepartStock::query()
        ->where('sparepart_warehouse_id', $wh3b01->id)
        ->where('material_code_sap', '50000123')
        ->firstOrFail();

    expect((float) $stock->qty_boh)->toBe(2.0)
        ->and($stock->bin_lokasi)->toBe('LOAN-A1')
        ->and(SparepartStockCard::query()->where('material_code_sap', '50000123')->where('movement_type', 'loan_in')->count())->toBe(1);

    // Re-confirm must be idempotent
    $service->confirmReceiveAtWarehouse($confirmed, 2, 'LOAN-A1', true, $staff1);
    expect((float) $stock->fresh()->qty_boh)->toBe(2.0)
        ->and(SparepartStockCard::query()->where('material_code_sap', '50000123')->count())->toBe(1);

    // Complete loan
    $completed = $service->completeLoan($confirmed, $staff1, 'Dikembalikan utuh & selesai');
    expect($completed->status)->toBe('selesai');
});

test('Staff Gudang Sparepart 1 cannot confirm or edit a loan receipt belonging to 3C01 (GS2) while able to view it', function (): void {
    $receivingStaff = User::factory()->create(['npk' => '3500010', 'is_active' => true]);
    $staff1 = User::factory()->create(['npk' => '3500011', 'is_active' => true]);
    $staff1->assignRole(PortalAccessService::ROLE_STAFF_GUDANG_SP_1);

    $wh3c01 = SparepartWarehouse::query()->where('storage_location', '3C01')->firstOrFail();
    $service = app(SparepartLoanHandoverService::class);

    $loan3c01 = $service->handoffFromReceiving([
        'source_type' => 'receiving_loan',
        'sparepart_warehouse_id' => $wh3c01->id,
        'material_code_sap' => '50000999',
        'description' => 'PIPA CARBON STEEL 4 INCH',
        'qty_borrowed' => 5,
        'uom' => 'M',
        'borrower_name' => 'Rudi Hartono',
        'borrower_npk' => '2100999',
        'borrower_unit' => 'FABRIKASI',
    ], $receivingStaff);

    expect(Gate::forUser($staff1)->allows('view', $loan3c01))->toBeTrue()
        ->and(Gate::forUser($staff1)->allows('update', $loan3c01))->toBeFalse();

    expect(fn () => $service->confirmReceiveAtWarehouse($loan3c01, 5, null, false, $staff1))
        ->toThrow(AuthorizationException::class);

    $this->actingAs($staff1);
    Filament::setCurrentPanel(Filament::getPanel(PortalAccessService::PANEL_WAREHOUSE_SPAREPART));

    $this->get('/pergudangan-sparepart/sparepart-loan-receipts')
        ->assertOk()
        ->assertSee('Penerimaan Peminjaman User');

    $this->get('/pergudangan-sparepart/sparepart-loan-receipts/'.$loan3c01->id.'/edit')
        ->assertForbidden();
});
