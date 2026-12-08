<?php

use App\Filament\PlanningNonSp\GlobalSearch\PlanningGlobalSearchProvider;
use App\Filament\PlanningNonSp\Resources\PlanningPoReferences\PlanningPoReferenceResource;
use App\Filament\PlanningNonSp\Resources\PlanningUnitPemintas\PlanningUnitPemintaResource;
use App\Models\DeliveryOrderReceipt;
use App\Models\PlanningClarification;
use App\Models\PlanningMaterial;
use App\Models\PlanningMrSrRequest;
use App\Models\PlanningPrHistory;
use App\Models\PlanningPurchaseRequisition;
use App\Models\PurchaseOrderIssued;
use App\Models\RequestingUnit;
use App\Models\User;
use App\Models\Vendor;
use App\Services\UserActivityLogService;
use App\Services\UserProfileGamificationService;
use App\Support\ProfileRewardCatalog;
use App\Support\UnitBrandCatalog;
use Database\Seeders\PlanningRolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    if (! Schema::hasTable('requesting_units')) {
        Schema::create('requesting_units', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->json('requisitioner_aliases')->nullable();
            $table->string('pic_name')->nullable();
            $table->string('pic_npk')->nullable();
            $table->string('pic_email')->nullable();
            $table->string('pic_phone')->nullable();
            $table->string('avp_name')->nullable();
            $table->string('avp_title')->nullable();
            $table->string('avp_email')->nullable();
            $table->string('avp_phone')->nullable();
            $table->string('vp_name')->nullable();
            $table->string('vp_title')->nullable();
            $table->string('vp_email')->nullable();
            $table->string('vp_phone')->nullable();
            $table->boolean('is_pilot')->default(false);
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
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('avatar_url')->nullable();
            $table->string('cover_photo_url')->nullable();
            $table->string('cover_preset')->nullable();
            $table->string('profile_title')->nullable();
            $table->string('developer_badge_style')->nullable();
            $table->boolean('has_exclusive_badge')->default(false);
            $table->json('unlocked_exclusive_badges')->nullable();
            $table->json('badge_milestone_notified')->nullable();
            $table->unsignedInteger('mokondo_coins_spent')->default(0);
            $table->json('left_rail_shortcuts')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    $addReqUnitMigration = database_path('migrations/2026_12_08_000100_add_requesting_unit_id_to_users_table.php');
    if (is_file($addReqUnitMigration)) {
        (include $addReqUnitMigration)->up();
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

    if (! Schema::hasTable('user_appreciations')) {
        Schema::create('user_appreciations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('from_user_id');
            $table->foreignId('to_user_id');
            $table->date('appreciation_date');
            $table->string('message')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('delivery_order_receipts')) {
        Schema::create('delivery_order_receipts', function (Blueprint $table): void {
            $table->id();
            $table->string('do_number')->nullable();
            $table->string('po_number')->nullable();
            $table->string('vendor_name')->nullable();
            $table->string('status')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->foreignId('received_by')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('vendors')) {
        Schema::create('vendors', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('vendor_number')->nullable();
            $table->string('city')->nullable();
            $table->string('street')->nullable();
            $table->string('street2')->nullable();
            $table->string('street3')->nullable();
            $table->string('street4')->nullable();
            $table->string('telephone_1')->nullable();
            $table->string('telephone_2')->nullable();
            $table->string('fax_number')->nullable();
            $table->string('salesperson')->nullable();
            $table->string('telp_salesperson')->nullable();
            $table->text('email')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('purchase_order_issueds')) {
        Schema::create('purchase_order_issueds', function (Blueprint $table): void {
            $table->id();
            $table->string('purchase_order_and_item')->nullable();
            $table->string('material_type')->nullable();
            $table->string('mrp_type')->nullable();
            $table->string('purchase_order_no')->nullable();
            $table->integer('item_no')->nullable();
            $table->string('material_code')->nullable();
            $table->string('description')->nullable();
            $table->decimal('qty_po', 18, 4)->nullable();
            $table->string('uoi')->nullable();
            $table->string('vendor_name')->nullable();
            $table->date('date_create')->nullable();
            $table->date('delivery_date_po')->nullable();
            $table->string('po_status')->nullable();
            $table->string('incoterm')->nullable();
            $table->string('currency')->nullable();
            $table->decimal('net_price', 18, 2)->nullable();
            $table->decimal('total_amount_in_lc', 18, 2)->nullable();
            $table->string('requisitioner')->nullable();
            $table->timestamps();
        });
    }

    foreach ([
        '2026_12_08_000200_create_planning_materials_table.php',
        '2026_12_08_000300_create_planning_purchase_requisitions_tables.php',
        '2026_12_08_000400_create_planning_mr_sr_requests_table.php',
        '2026_12_08_000500_create_planning_clarifications_tables.php',
    ] as $migrationFile) {
        $path = database_path('migrations/'.$migrationFile);
        if (is_file($path)) {
            $tableName = match ($migrationFile) {
                '2026_12_08_000200_create_planning_materials_table.php' => 'planning_materials',
                '2026_12_08_000300_create_planning_purchase_requisitions_tables.php' => 'planning_purchase_requisitions',
                '2026_12_08_000400_create_planning_mr_sr_requests_table.php' => 'planning_mr_sr_requests',
                '2026_12_08_000500_create_planning_clarifications_tables.php' => 'planning_clarifications',
            };
            if (! Schema::hasTable($tableName)) {
                (include $path)->up();
            }
        }
    }

    Role::firstOrCreate(['name' => 'Staff Invoice', 'guard_name' => 'web']);
    $this->seed(PlanningRolePermissionSeeder::class);
});

test('Non-SP MemberProfile strictly isolates Non-SP activities, KPI cards, categories, and heatmap with zero Receiving leakage', function (): void {
    $drafter = User::factory()->create(['name' => 'Rina Perencana', 'npk' => '2200101', 'is_active' => true]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    // Simulasikan ada data Receiving lama di DB milik user ini — TIDAK BOLEH bocor ke profil Non-SP!
    DeliveryOrderReceipt::query()->create([
        'do_number' => 'DO-LEAK-99999',
        'po_number' => 'PO-LEAK-88888',
        'vendor_name' => 'PT Bocor Receiving',
        'status' => 'Received',
        'created_by' => $drafter->id,
        'received_by' => $drafter->id,
    ]);

    // Buat aktivitas asli Perencanaan Non-SP
    $material = PlanningMaterial::query()->create([
        'material_code' => 'MAT-NSP-001',
        'name' => 'Methanol Technical Grade',
        'commodity_group' => 'chemical_methanol',
        'uom' => 'MT',
        'boh' => 100,
        'boo' => 50,
        'rop' => 200,
        'monthly_usage' => 60,
        'pic_user_id' => $drafter->id,
    ]);

    $pr = PlanningPurchaseRequisition::query()->create([
        'pr_number' => '1100077701',
        'title' => 'Pengadaan Methanol Pabrik 5',
        'commodity_group' => 'chemical_methanol',
        'current_stage' => 2,
        'status' => 'Draft',
        'pic_user_id' => $drafter->id,
    ]);

    PlanningPrHistory::query()->create([
        'planning_purchase_requisition_id' => $pr->id,
        'actor_id' => $drafter->id,
        'action' => 'draft_saved',
        'to_stage' => 2,
        'notes' => 'Menyusun draft OE Methanol',
    ]);

    PlanningMrSrRequest::query()->create([
        'no_mr_sr' => 'MR-2026-0771',
        'title' => 'Permohonan Bahan Kimia Rutin',
        'request_type' => 'MR',
        'status' => 'IN PROGRESS',
        'pic_user_id' => $drafter->id,
        'registered_by' => $drafter->id,
    ]);

    PlanningClarification::query()->create([
        'reference_no' => 'KL-2026-0099',
        'pr_number' => '1100077701',
        'subject' => 'Klarifikasi Spesifikasi Kemasan',
        'sap_processed_by' => $drafter->id,
    ]);

    $summary = app(UserActivityLogService::class)->getSummaryCounts($drafter);
    expect($summary['scope'])->toBe('planning_non_sp')
        ->and($summary['receiving_grs'])->toBe(0)
        ->and($summary['planning_pr'])->toBe(1)
        ->and($summary['planning_mr_sr'])->toBe(1)
        ->and($summary['planning_clarification_stock'])->toBe(2)
        ->and($summary['total'])->toBe(4);

    $heatmap = app(UserProfileGamificationService::class)->getActivityHeatmap($drafter, 90, 'planning_non_sp');
    expect($heatmap['total_90d'])->toBe(4);

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/member-profile/'.$drafter->id)
        ->assertOk()
        ->assertSee('Pusat PR & Approval')
        ->assertSee('MR / SR & PR ke PI')
        ->assertSee('Klarifikasi & Stok')
        ->assertSee('Pusat PR & Persetujuan')
        ->assertSee('Perencanaan Non-SP & Jasa PKT')
        ->assertSee('1100077701')
        ->assertSee('MR-2026-0771')
        ->assertSee('KL-2026-0099')
        ->assertSee('MAT-NSP-001')
        ->assertDontSee('Penerimaan & GRS')
        ->assertDontSee('Gudang & MIR')
        ->assertDontSee('Invoice & Monitoring')
        ->assertDontSee('Penerimaan DO')
        ->assertDontSee('DO-LEAK-99999');
});

test('Non-SP users can edit their profile with Non-SP title presets and browse cross-unit colleagues on Daftar Pengguna', function (): void {
    $drafter = User::factory()->create(['name' => 'Dina Drafter', 'npk' => '2200102', 'is_active' => true]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    $receivingColleague = User::factory()->create(['name' => 'Budi Receiving', 'npk' => '2200103', 'is_active' => true]);
    $receivingColleague->assignRole('Staff Invoice');

    $presets = ProfileRewardCatalog::unlockedTitlePresets($drafter);
    expect($presets)->toContain('Tim Perencanaan Non-SP PKT')
        ->not->toContain('Tim Receiving PKT');

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/profile')
        ->assertOk()
        ->assertSee('Pengaturan Profil')
        ->assertSee('Senior Perencanaan Non-SP');

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/users')
        ->assertOk()
        ->assertSee('Dina Drafter')
        ->assertSee('Budi Receiving')
        ->assertSee('Departemen PP&P PKT')
        ->assertDontSee('Tabel Kelola')
        ->assertDontSee('Akses dan Perizinan');
});

test('Dedicated Perencanaan Non-SP Master Data resources work with proper RBAC and read-only PO reference', function (): void {
    $drafter = User::factory()->create(['npk' => '2200104', 'is_active' => true]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    RequestingUnit::factory()->create(['name' => 'RENDALHAR P1A', 'pic_name' => 'Agus PIC']);
    Vendor::query()->create(['name' => 'PT Mitra Kimia Nusantara', 'vendor_number' => 'VND-9001', 'city' => 'Bontang']);
    PurchaseOrderIssued::query()->create([
        'purchase_order_no' => '4500099111',
        'item_no' => 10,
        'material_code' => 'MAT-PO-101',
        'description' => 'Catalyst Reformer Grade A',
        'vendor_name' => 'PT Mitra Kimia Nusantara',
        'qty_po' => 25,
        'uoi' => 'MT',
        'incoterm' => 'CIF',
        'currency' => 'USD',
        'net_price' => 1200,
        'total_amount_in_lc' => 480000000,
        'date_create' => now()->toDateString(),
    ]);

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/master-unit-peminta')
        ->assertOk()
        ->assertSee('RENDALHAR P1A');

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/master-unit-peminta/create')
        ->assertOk();

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/master-rekanan')
        ->assertOk()
        ->assertSee('PT Mitra Kimia Nusantara');

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/master-rekanan/create')
        ->assertOk();

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/referensi-po-sap')
        ->assertOk()
        ->assertSee('4500099111')
        ->assertSee('Catalyst Reformer Grade A');

    $poModel = PurchaseOrderIssued::query()->firstOrFail();
    expect(PlanningPoReferenceResource::canCreate())->toBeFalse()
        ->and(PlanningPoReferenceResource::canEdit($poModel))->toBeFalse()
        ->and(PlanningPoReferenceResource::canDelete($poModel))->toBeFalse();
});

test('Reviewer Non-SP can view Unit Kerja Peminta master data but cannot create new units', function (): void {
    $reviewer = User::factory()->create(['npk' => '2200105', 'is_active' => true]);
    $reviewer->assignRole('Reviewer Non-SP & Jasa');

    $this->actingAs($reviewer);
    expect(PlanningUnitPemintaResource::canAccess())->toBeTrue()
        ->and(PlanningUnitPemintaResource::canCreate())->toBeFalse();

    $this->get('/perencanaan-non-sp/master-unit-peminta')->assertOk();
    $this->get('/perencanaan-non-sp/master-unit-peminta/create')->assertForbidden();
});

test('PlanningGlobalSearchProvider searches only Planning Non-SP data and cross-unit users with zero Receiving DO leakage', function (): void {
    $drafter = User::factory()->create(['name' => 'Siti Perencana', 'npk' => '2200106', 'is_active' => true]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    DeliveryOrderReceipt::query()->create([
        'do_number' => 'DO-UNIQUE-SECRET-777',
        'po_number' => 'PO-SECRET',
        'vendor_name' => 'PT Rahasia Receiving',
        'created_by' => $drafter->id,
    ]);

    PlanningPurchaseRequisition::query()->create([
        'pr_number' => '1100055599',
        'title' => 'PR Katalis Ammonia Unit 2',
        'pic_user_id' => $drafter->id,
    ]);

    PlanningMaterial::query()->create([
        'material_code' => 'MAT-SRCH-55',
        'name' => 'Karung Urea 50 Kg',
        'commodity_group' => 'sack_thread',
        'uom' => 'Pcs',
    ]);

    $this->actingAs($drafter);
    Filament::setCurrentPanel(Filament::getPanel('planning_non_sp'));

    $provider = app(PlanningGlobalSearchProvider::class);

    $prSearch = $provider->getResults('1100055599');
    expect($prSearch?->getCategories())->toHaveKey('Pusat PR (Purchase Requisition)');

    $matSearch = $provider->getResults('MAT-SRCH-55');
    expect($matSearch?->getCategories())->toHaveKey('Stok 6 Komoditas & ROP');

    $userSearch = $provider->getResults('Siti Perencana');
    expect($userSearch?->getCategories())->toHaveKey('Daftar Pengguna & Profil');

    $menuAliasSearch = $provider->getResults('booh');
    expect($menuAliasSearch?->getCategories())->toHaveKey('Menu & Halaman');

    $doSearch = $provider->getResults('DO-UNIQUE-SECRET-777');
    expect($doSearch?->getCategories() ?? [])->toBeEmpty();
});

test('Upgraded Non-SP Material, MR/SR, and Clarification create forms render live banners cleanly', function (): void {
    $drafter = User::factory()->create(['npk' => '2200107', 'is_active' => true]);
    $drafter->assignRole(['Drafter Non-SP & Jasa', 'PPBJ', 'Admin Surat Perencanaan']);

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/planning-materials/create')
        ->assertOk()
        ->assertSee('Pratinjau Evaluasi Stok');

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/planning-mr-sr-requests/create')
        ->assertOk()
        ->assertSee('Material (MR)')
        ->assertSee('Jasa (SR)');

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/planning-clarifications/create')
        ->assertOk()
        ->assertSee('Alur Klarifikasi User (9 Langkah)');
});

test('Each PP&P unit resolves its own logo image or falls back to designated brand text', function (): void {
    expect(UnitBrandCatalog::brandText('perencanaan_sparepart'))->toBe('Perencanaan PP&P')
        ->and(UnitBrandCatalog::brandText('planning_non_sp'))->toBe('Perencanaan PP&P')
        ->and(UnitBrandCatalog::brandText('receiving'))->toBe('Receiving PP&P')
        ->and(UnitBrandCatalog::brandText('pergudangan'))->toBe('Pergudangan PP&P');

    expect(UnitBrandCatalog::filamentBrandLogo(UnitBrandCatalog::UNIT_RECEIVING, dark: false))
        ->toBe('/images/logo/receiving_dark.png')
        ->and(UnitBrandCatalog::filamentBrandLogo(UnitBrandCatalog::UNIT_RECEIVING, dark: true))
        ->toBe('/images/logo/receiving_white.png');

    $planningBrand = UnitBrandCatalog::filamentBrandLogo(UnitBrandCatalog::UNIT_PERENCANAAN, dark: false);
    expect($planningBrand)->toBeInstanceOf(HtmlString::class)
        ->and((string) $planningBrand)->toContain('Perencanaan')
        ->and((string) $planningBrand)->toContain('PP&amp;P');

    $warehouseBrand = UnitBrandCatalog::filamentBrandLogo(UnitBrandCatalog::UNIT_PERGUDANGAN, dark: false);
    expect($warehouseBrand)->toBeInstanceOf(HtmlString::class)
        ->and((string) $warehouseBrand)->toContain('Pergudangan')
        ->and((string) $warehouseBrand)->toContain('PP&amp;P');

    $drafter = User::factory()->create(['npk' => '2200109', 'is_active' => true]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp')
        ->assertOk()
        ->assertSee('Perencanaan')
        ->assertSee('PP&P')
        ->assertSee('Menyiapkan ruang kerja Perencanaan PP&P')
        ->assertDontSee('receiving_dark.png')
        ->assertDontSee('receiving_white.png');

    $this->get('/')
        ->assertOk()
        ->assertSee('Perencanaan')
        ->assertSee('Pergudangan')
        ->assertSee('PP&P');
});
