<?php

use App\Models\CalendarNote;
use App\Models\SpPlanAssetNumber;
use App\Models\SpPlanInvestmentLine;
use App\Models\SpPlanMmmRequest;
use App\Models\SpPlanPicProgress;
use App\Models\SpPlanRamonSnapshot;
use App\Models\SpPlanRolPeriod;
use App\Models\SpPlanRotorEvaluation;
use App\Models\SpPlanScpFund;
use App\Models\User;
use App\Services\PlanningSparepart\InvestmentMonitorImportService;
use App\Services\PlanningSparepart\RolSparepartImportService;
use App\Services\PortalAccessService;
use Database\Seeders\PlanningRolePermissionSeeder;
use Database\Seeders\PlanningSparepartSeeder;
use Illuminate\Database\Schema\Blueprint;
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
            $table->string('avatar_url')->nullable();
            $table->string('cover_photo_url')->nullable();
            $table->json('left_rail_shortcuts')->nullable();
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

    if (! Schema::hasTable('settings')) {
        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('calendar_notes')) {
        Schema::create('calendar_notes', function (Blueprint $table): void {
            $table->id();
            $table->string('unit_scope', 40)->default('admin');
            $table->foreignId('user_id')->nullable();
            $table->string('title');
            $table->string('category', 30);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('sparepart_warehouses')) {
        Schema::create('sparepart_warehouses', function (Blueprint $table): void {
            $table->id();
            $table->string('group_code', 10);
            $table->string('group_name');
            $table->string('storage_location', 20)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('sparepart_stocks')) {
        Schema::create('sparepart_stocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sparepart_warehouse_id')->nullable();
            $table->string('material_code_sap', 40)->index();
            $table->text('description')->nullable();
            $table->string('uom', 20)->nullable();
            $table->decimal('qty_boh', 14, 4)->default(0);
            $table->string('mrp_type', 15)->nullable();
            $table->string('abc_indicator', 10)->nullable();
            $table->decimal('value_inventory', 20, 2)->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('sp_plan_rol_periods')) {
        (include database_path('migrations/2026_12_23_233000_create_planning_sparepart_tables.php'))->up();
    }

    $this->seed(PlanningRolePermissionSeeder::class);
    $this->seed(PlanningSparepartSeeder::class);
});

it('grants planning sparepart portal access to all 4 unit roles and denies receiving portal', function (string $roleName): void {
    $user = User::factory()->create(['is_active' => true, 'npk' => '999001']);
    $user->assignRole($roleName);

    $service = app(PortalAccessService::class);

    expect($service->canAccessPanel($user, PortalAccessService::PANEL_PLANNING_SPAREPART))->toBeTrue()
        ->and($service->canAccessPanel($user, PortalAccessService::PANEL_RECEIVING))->toBeFalse();
})->with([
    PortalAccessService::ROLE_AVP_PERENCANAAN_SP,
    PortalAccessService::ROLE_ADMIN_PERENCANAAN_SP,
    PortalAccessService::ROLE_PLANNER_PERENCANAAN_SP,
    PortalAccessService::ROLE_DRAFTER_PERENCANAAN_SP,
]);

it('isolates calendar notes strictly for planning sparepart unit', function (): void {
    $avp = User::factory()->create(['is_active' => true, 'npk' => '999002']);
    $avp->assignRole(PortalAccessService::ROLE_AVP_PERENCANAAN_SP);

    $planner = User::factory()->create(['is_active' => true, 'npk' => '999003']);
    $planner->assignRole(PortalAccessService::ROLE_PLANNER_PERENCANAAN_SP);

    CalendarNote::create([
        'unit_scope' => CalendarNote::UNIT_RECEIVING,
        'title' => 'Catatan Receiving',
        'category' => CalendarNote::CATEGORY_DINAS,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
    ]);

    CalendarNote::create([
        'unit_scope' => CalendarNote::UNIT_PERENCANAAN_SPAREPART,
        'title' => 'Catatan Perencanaan SP',
        'category' => CalendarNote::CATEGORY_KEGIATAN,
        'start_date' => now()->toDateString(),
        'end_date' => now()->toDateString(),
    ]);

    $spNotes = CalendarNote::query()->forUnit(CalendarNote::UNIT_PERENCANAAN_SPAREPART)->pluck('title')->all();
    expect($spNotes)->toBe(['Catatan Perencanaan SP'])
        ->and(CalendarNote::canUserManage($avp, CalendarNote::UNIT_PERENCANAAN_SPAREPART))->toBeTrue()
        ->and(CalendarNote::canUserManage($planner, CalendarNote::UNIT_PERENCANAAN_SPAREPART))->toBeFalse();
});

it('renders planning sparepart dashboard and key pages for avp and drafter', function (string $roleName): void {
    $user = User::factory()->create(['is_active' => true, 'npk' => '999010']);
    $user->assignRole($roleName);

    $this->actingAs($user)
        ->get('/perencanaan-sparepart')
        ->assertOk()
        ->assertSee('Balansitas Sparepart')
        ->assertSee('SLA Penerbitan PR')
        ->assertSee('Pelayanan Material')
        ->assertSee('Investasi Rutin');

    $this->actingAs($user)->get('/perencanaan-sparepart/rol-items')->assertOk();
    $this->actingAs($user)->get('/perencanaan-sparepart/mmm-requests')->assertOk();
    $this->actingAs($user)->get('/perencanaan-sparepart/pic-progress')->assertOk();
    $this->actingAs($user)->get('/perencanaan-sparepart/investment-items')->assertOk();
    $this->actingAs($user)->get('/perencanaan-sparepart/investment-recap')->assertOk();
    $this->actingAs($user)->get('/perencanaan-sparepart/ramon-snapshots')->assertOk();
    $this->actingAs($user)->get('/perencanaan-sparepart/sparepart-inventory-overview')->assertOk();
})->with([
    PortalAccessService::ROLE_AVP_PERENCANAAN_SP,
    PortalAccessService::ROLE_DRAFTER_PERENCANAAN_SP,
]);

it('imports real rol sparepart and investment monitor workbooks accurately when available', function (): void {
    $rolPath = 'C:/Users/ander/.gemini/antigravity/brain/ccea8056-521a-4ac7-87c9-572344c6b53c/scratch/perencanaan_sparepart/rol_sparepart.xlsx';
    $invPath = 'C:/Users/ander/.gemini/antigravity/brain/ccea8056-521a-4ac7-87c9-572344c6b53c/scratch/perencanaan_sparepart/monitor_investasi_2026.xlsx';

    if (! is_file($rolPath) || ! is_file($invPath)) {
        $this->markTestSkipped('Scratch Excel files not found.');
    }

    $rolSummary = app(RolSparepartImportService::class)->import($rolPath);
    expect($rolSummary['periods'])->toBe(2)
        ->and($rolSummary['rol_items'])->toBeGreaterThan(4500)
        ->and(SpPlanRolPeriod::query()->where('is_active', true)->exists())->toBeTrue()
        ->and(SpPlanMmmRequest::query()->count())->toBeGreaterThan(1900)
        ->and(SpPlanPicProgress::query()->count())->toBeGreaterThan(10)
        ->and(SpPlanRotorEvaluation::query()->count())->toBe(253)
        ->and(SpPlanAssetNumber::query()->count())->toBeGreaterThan(290)
        ->and(SpPlanScpFund::query()->count())->toBeGreaterThanOrEqual(6);

    $invSummary = app(InvestmentMonitorImportService::class)->import($invPath, 2026);
    expect($invSummary['items'])->toBe(565)
        ->and(SpPlanInvestmentLine::query()->count())->toBeGreaterThan(500)
        ->and($invSummary['total_rkap'])->toBeGreaterThan(1_390_000_000_000.0)
        ->and(SpPlanRamonSnapshot::query()->where('period_year', 2026)->where('period_month', 12)->exists())->toBeTrue();
});
