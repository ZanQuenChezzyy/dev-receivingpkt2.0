<?php

use App\Enums\PlanningCommodityGroup;
use App\Filament\Livewire\MegaMenuTopbar;
use App\Models\PlanningMaterial;
use App\Models\PlanningPurchaseRequisition;
use App\Models\RequestingUnit;
use App\Models\User;
use App\Services\PlanningDashboardService;
use App\Services\PlanningMrSrService;
use Database\Seeders\PlanningRolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    if (! Schema::hasTable('requesting_units')) {
        Schema::create('requesting_units', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('npk')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('requesting_unit_id')->nullable();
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

    foreach ([
        '2026_12_08_000200_create_planning_materials_table.php',
        '2026_12_08_000300_create_planning_purchase_requisitions_tables.php',
        '2026_12_08_000400_create_planning_mr_sr_requests_table.php',
    ] as $migrationFile) {
        $path = database_path('migrations/'.$migrationFile);
        if (is_file($path)) {
            (include $path)->up();
        }
    }

    $this->seed(PlanningRolePermissionSeeder::class);
    Http::fake(['*' => Http::response([], 200)]);
});

test('PPBJ registers MR/SR intake with automatic round-robin routine SR Drafter assignment, Folder 01 PR & MR attachment, and linked PI/PKT Draft PR', function (): void {
    $ppbj = User::query()->create(['name' => 'Petugas PPBJ', 'npk' => '2100201', 'email' => 'ppbj@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $ppbj->assignRole('PPBJ');

    $fahri = User::query()->create(['name' => 'Fahrian Nur', 'npk' => '2100202', 'email' => 'fahri@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $fahri->assignRole('Drafter Non-SP & Jasa');

    $hanifa = User::query()->create(['name' => 'Hanifa', 'npk' => '2100203', 'email' => 'hanifa@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $hanifa->assignRole('Drafter Non-SP & Jasa');

    $idris = User::query()->create(['name' => 'Idris', 'npk' => '2100204', 'email' => 'idris@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $idris->assignRole('Drafter Non-SP & Jasa');

    $unit = RequestingUnit::query()->create(['name' => 'RENDALHAR P1A', 'is_active' => true]);

    $service = app(PlanningMrSrService::class);

    // 1. First routine SR automatically picks first Drafter in round-robin order (Fahrian Nur by ID)
    $sr1 = $service->registerIntake($ppbj, [
        'no_mr_sr' => 'SR-2026-001',
        'title' => 'Jasa Pembersihan Rutin Cooling Tower P1A',
        'request_type' => 'SR',
        'is_routine_service' => true,
        'is_pi_centralized' => false,
        'requesting_unit_id' => $unit->id,
        'received_at_ppbj' => '2026-12-01',
        'estimated_value_idr' => 240000000,
        'folder_attachment_path' => 'planning-folders/01-pr-mr/SR-2026-001.pdf',
    ]);

    expect($sr1->pic_user_id)->toBe($fahri->id)
        ->and($sr1->status)->toBe('IN PROGRESS');

    // 2. Next routine SR rotates automatically to Hanifa!
    $nextDrafter = $service->resolveNextRoutineSrDrafter();
    expect($nextDrafter?->id)->toBe($hanifa->id);

    $sr2 = $service->registerIntake($ppbj, [
        'no_mr_sr' => 'SR-2026-002',
        'title' => 'Jasa Pengujian Rutin Emisi Boiler',
        'request_type' => 'SR',
        'is_routine_service' => true,
        'is_pi_centralized' => false,
        'requesting_unit_id' => $unit->id,
        'received_at_ppbj' => '2026-12-02',
        'estimated_value_idr' => 180000000,
    ]);
    expect($sr2->pic_user_id)->toBe($hanifa->id);

    // 3. PI-centralized MR creates linked Pusat PR with procurement_channel = 'PI' and status = 'PR-U'
    $mrPi = $service->registerIntake($ppbj, [
        'no_mr_sr' => 'MR-2026-109',
        'title' => 'Pengadaan Katalis Reformer Sentralisasi PI',
        'request_type' => 'MR',
        'is_routine_service' => false,
        'is_pi_centralized' => true,
        'commodity_group' => PlanningCommodityGroup::Catalyst->value,
        'requesting_unit_id' => $unit->id,
        'pic_user_id' => $idris->id,
        'received_at_ppbj' => '2026-12-03',
        'estimated_value_idr' => 3200000000,
    ]);

    $linkedPr = $service->createLinkedDraftPr($mrPi, $idris);
    expect($linkedPr->source_type)->toBe('mr_sr')
        ->and($linkedPr->procurement_channel)->toBe('PI')
        ->and($mrPi->fresh()->planning_purchase_requisition_id)->toBe($linkedPr->id)
        ->and($mrPi->fresh()->status)->toBe('PR-U');
});

test('PlanningDashboardService populates role-specific Tugas Saya, 5 KPI drilldowns, ROP alerts, PIC workloads, and renders live dashboard', function (): void {
    $drafter = User::query()->create(['name' => 'Idris', 'npk' => '2100301', 'email' => 'idris_dash@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    $vp = User::query()->create(['name' => 'VP PP&P', 'npk' => '2100302', 'email' => 'vp_dash@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $vp->assignRole('VP PP&P');

    PlanningMaterial::query()->create([
        'material_code' => '4000027',
        'name' => 'Pewarna Urea',
        'commodity_group' => PlanningCommodityGroup::ChemicalMethanol,
        'uom' => 'Kg',
        'boh' => 229000,
        'boo' => 980000,
        'monthly_usage' => 200000,
        'rop' => 1433333,
        'pic_user_id' => $drafter->id,
    ]);

    PlanningPurchaseRequisition::query()->create([
        'pr_number' => null,
        'title' => 'Draft OE Pewarna Urea',
        'commodity_group' => PlanningCommodityGroup::ChemicalMethanol->value,
        'current_stage' => 2,
        'status' => 'Draft',
        'pic_user_id' => $drafter->id,
    ]);

    PlanningPurchaseRequisition::query()->create([
        'pr_number' => '2400088123',
        'title' => 'Pengadaan Methanol Murni',
        'commodity_group' => PlanningCommodityGroup::ChemicalMethanol->value,
        'procurement_channel' => 'PI',
        'current_stage' => 5,
        'status' => 'Menunggu Approval VP',
        'pic_user_id' => $drafter->id,
    ]);

    $dashService = app(PlanningDashboardService::class);

    $drafterData = $dashService->buildDashboardData($drafter, 'chemical_methanol', 'stok_perlu_pr');
    expect($drafterData['myTasks'])->not->toBeEmpty()
        ->and(collect($drafterData['myTasks'])->pluck('title')->implode(' '))->toContain('Draft OE Pewarna Urea')
        ->and($drafterData['kpis'])->toHaveCount(5)
        ->and($drafterData['drilldown']['rows'])->toHaveCount(1)
        ->and($drafterData['nearestDepletedMaterials'])->toHaveCount(1);

    $vpData = $dashService->buildDashboardData($vp, 'chemical_methanol', 'pr_berjalan');
    expect($vpData['myTasks'])->toHaveCount(1)
        ->and($vpData['myTasks'][0]['title'])->toContain('2400088123');

    $this->actingAs($vp)
        ->get('/perencanaan-non-sp')
        ->assertOk()
        ->assertSee('2400088123')
        ->assertSee('Pewarna Urea')
        ->assertSee('pkt-topbar-ctn', false)
        ->assertSee('pkt-left-rail', false)
        ->assertSee('pkt-bento-card', false)
        ->assertSee('Dashboard')
        ->assertSee('Kalender & Waktu')
        ->assertSee('Pintasan Cepat')
        ->assertSee('Master & Sistem')
        ->assertSee('Perencanaan')
        ->assertSee('PP&amp;P', false);

    $planningPanel = Filament::getPanel('planning_non_sp');
    expect($planningPanel->getTopbarLivewireComponent())->toBe(MegaMenuTopbar::class)
        ->and($planningPanel->getFontFamily())->toBe('Plus Jakarta Sans')
        ->and($planningPanel->getBrandName())->toBe('Perencanaan PP&P');
});
