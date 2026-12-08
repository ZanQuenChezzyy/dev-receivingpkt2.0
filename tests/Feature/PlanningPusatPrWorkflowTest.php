<?php

use App\Enums\PlanningCommodityGroup;
use App\Models\PlanningMaterial;
use App\Models\PlanningPurchaseRequisition;
use App\Models\User;
use App\Services\PlanningPrFolderGeneratorService;
use App\Services\PlanningPrWorkflowService;
use App\Services\PortalAccessService;
use Database\Seeders\PlanningRolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    Storage::fake('local');

    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('npk')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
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
    ] as $migrationFile) {
        $path = database_path('migrations/'.$migrationFile);
        if (is_file($path)) {
            (include $path)->up();
        }
    }

    $this->seed(PlanningRolePermissionSeeder::class);
});

test('Pusat PR supports draft OE before PR number, multi-material items, auto-generates Folder PR PDFs including TKDN when > Rp1B, blocks unfilled [ISI], and enforces stage locks + Drafter collaboration', function (): void {
    $idris = User::query()->create(['name' => 'Idris', 'email' => 'idris@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $idris->assignRole('Drafter Non-SP & Jasa');

    $lulu = User::query()->create(['name' => 'Lulu', 'email' => 'lulu@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $lulu->assignRole('Drafter Non-SP & Jasa');

    $meitha = User::query()->create(['name' => 'Meitha', 'email' => 'meitha@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $meitha->assignRole('Reviewer Non-SP & Jasa');

    $avp = User::query()->create(['name' => 'Qurotul Uyun', 'email' => 'avp@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $avp->assignRole('AVP Perencanaan Non-SP & Jasa');

    $vp = User::query()->create(['name' => 'VP PP&P', 'email' => 'vp@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $vp->assignRole('VP PP&P');

    $anion = PlanningMaterial::query()->create([
        'material_code' => '4000679',
        'name' => 'Anion Resin',
        'commodity_group' => PlanningCommodityGroup::Catalyst,
        'uom' => 'l',
        'boh' => 10000,
        'rop' => 30000,
    ]);
    $cation = PlanningMaterial::query()->create([
        'material_code' => '4000713',
        'name' => 'Cation Resin',
        'commodity_group' => PlanningCommodityGroup::Catalyst,
        'uom' => 'l',
        'boh' => 12000,
        'rop' => 30000,
    ]);

    // 1. Draft OE created BEFORE PR SAP number exists, with 2 materials totaling Rp 1.400.000.000 (> Rp 1B)
    $pr = PlanningPurchaseRequisition::query()->create([
        'pr_number' => null,
        'title' => 'Pengadaan Anion & Cation Resin Demin Plant',
        'source_type' => 'stock_rop',
        'procurement_channel' => 'PI',
        'commodity_group' => PlanningCommodityGroup::Catalyst->value,
        'oe_format' => 'cif_pv',
        'specification_text' => 'Resin penukar ion standar pabrik pupuk.',
        'pr_sap_text' => 'Pengadaan Resin Demin Plant untuk jadwal pengiriman [ISI]',
        'pic_user_id' => $idris->id,
    ]);

    $pr->items()->createMany([
        [
            'planning_material_id' => $anion->id,
            'material_code' => '4000679',
            'material_name' => 'Anion Resin',
            'quantity' => 40000,
            'uom' => 'l',
            'unit_price_idr' => 20000,
            'subtotal_idr' => 800000000,
        ],
        [
            'planning_material_id' => $cation->id,
            'material_code' => '4000713',
            'material_name' => 'Cation Resin',
            'quantity' => 40000,
            'uom' => 'l',
            'unit_price_idr' => 15000,
            'subtotal_idr' => 600000000,
        ],
    ]);

    $pr->recalculateTotals();
    expect($pr->fresh()->total_oe_idr)->toBe(1400000000.0)
        ->and($pr->fresh()->requires_tkdn)->toBeTrue()
        ->and($pr->isEditableByDrafter())->toBeTrue();

    // 2. Auto-generate Folder PR PDFs (OE, SPEK, TEKS_PR, and FORM_TKDN because > Rp1B)
    $folderService = app(PlanningPrFolderGeneratorService::class);
    $generatedDocs = $folderService->generateFolderDocuments($pr->fresh(), $idris);

    $docTypes = collect($generatedDocs)->pluck('doc_type')->all();
    expect($docTypes)->toContain('OE', 'SPEK', 'TEKS_PR', 'FORM_TKDN');
    foreach ($generatedDocs as $doc) {
        Storage::disk('local')->assertExists($doc->file_path);
    }

    // 3. Cannot submit to Review while pr_number is empty or [ISI] is still present
    $workflow = app(PlanningPrWorkflowService::class);
    expect(fn () => $workflow->submitForReview($pr->fresh(), $idris))
        ->toThrow(ValidationException::class);

    // 4. Fellow Drafter (Lulu) helps complete PR SAP number, replaces [ISI], uploads print PR SAP, and submits (recorded in audit history!)
    $workflow->assistUpdateDraft($pr, $lulu, [
        'pr_number' => '2400041568',
        'pr_sap_text' => 'Pengadaan Resin Demin Plant untuk jadwal pengiriman Januari 2027',
        'sap_pr_print_path' => 'planning-folders/2400041568/PRINT_PR_SAP.pdf',
    ]);
    Storage::disk('local')->put('planning-folders/2400041568/PRINT_PR_SAP.pdf', '%PDF-1.4 dummy sap print');

    $workflow->submitForReview($pr->fresh(), $lulu);

    $pr->refresh();
    expect($pr->current_stage)->toBe(3)
        ->and($pr->status)->toBe('Menunggu Review')
        ->and($pr->updated_by)->toBe($lulu->id)
        ->and($pr->isEditableByDrafter())->toBeFalse();

    // 5. Drafter CANNOT approve Review (Lapisan 3 RBAC enforced!)
    expect(fn () => $workflow->approveReview($pr, $lulu))
        ->toThrow(AuthorizationException::class);

    // 6. Reviewer approves -> Stage 4; AVP puts on HOLD then returns to Drafter -> unlocks Stage 2!
    $workflow->approveReview($pr, $meitha, 'Dokumen Folder PR & TKDN lengkap.');
    expect($pr->fresh()->current_stage)->toBe(4);

    $workflow->hold($pr->fresh(), $avp, 'Menunggu konfirmasi jadwal turnaround P5.');
    expect($pr->fresh()->is_on_hold)->toBeTrue()
        ->and($pr->fresh()->status)->toBe('Hold');

    $workflow->returnToDrafter($pr->fresh(), $avp, 'Sesuaikan jadwal ETA ke Februari 2027.');
    $pr->refresh();
    expect($pr->current_stage)->toBe(2)
        ->and($pr->is_on_hold)->toBeFalse()
        ->and($pr->isEditableByDrafter())->toBeTrue();

    // 7. Re-submit -> Reviewer -> AVP -> VP PP&P releases PR (Stage 7: Proses di PI)
    $workflow->submitForReview($pr, $idris);
    $workflow->approveReview($pr->fresh(), $meitha);
    $workflow->approveAvp($pr->fresh(), $avp);
    expect($pr->fresh()->current_stage)->toBe(5)
        ->and($pr->fresh()->status)->toBe('Menunggu Approval VP');

    $workflow->releaseVp($pr->fresh(), $vp, 'PR dirilis untuk tender sentralisasi PI.');
    $pr->refresh();
    expect($pr->current_stage)->toBe(7)
        ->and($pr->status)->toBe('Proses di PI')
        ->and($pr->histories()->count())->toBeGreaterThanOrEqual(7);
});

test('Pusat PR MR/SR internal terminates at AVP (OK) while Stock PR at Stage 5 surfaces VP Portal Switcher badge and renders Filament resource', function (): void {
    $drafter = User::query()->create(['name' => 'Hanifa', 'email' => 'hanifa@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    $reviewer = User::query()->create(['name' => 'Rachmad', 'email' => 'rachmad@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $reviewer->assignRole('Reviewer Non-SP & Jasa');

    $avp = User::query()->create(['name' => 'AVP Non-SP', 'email' => 'avp2@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $avp->assignRole('AVP Perencanaan Non-SP & Jasa');

    $vp = User::query()->create(['name' => 'VP PP&P 2', 'npk' => '2100001', 'email' => 'vp2@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $vp->assignRole('VP PP&P');

    $folder = app(PlanningPrFolderGeneratorService::class);
    $workflow = app(PlanningPrWorkflowService::class);

    // Case A: MR/SR Internal PKT terminates at AVP -> Stage 7 (OK)
    $mrPr = PlanningPurchaseRequisition::query()->create([
        'pr_number' => '2400099001',
        'title' => 'Jasa Kalibrasi Alat Uji',
        'source_type' => 'mr_sr',
        'procurement_channel' => 'PKT',
        'commodity_group' => PlanningCommodityGroup::ChemicalMethanol->value,
        'pr_sap_text' => 'Jasa Kalibrasi sesuai TOR.',
        'sap_pr_print_path' => 'planning-folders/2400099001/PRINT.pdf',
        'pic_user_id' => $drafter->id,
    ]);
    $mrPr->items()->create([
        'material_name' => 'Jasa Kalibrasi',
        'quantity' => 1,
        'uom' => 'AU',
        'unit_price_idr' => 85000000,
        'subtotal_idr' => 85000000,
    ]);
    $folder->generateFolderDocuments($mrPr, $drafter);
    $workflow->submitForReview($mrPr->fresh(), $drafter);
    $workflow->approveReview($mrPr->fresh(), $reviewer);
    $workflow->approveAvp($mrPr->fresh(), $avp);

    expect($mrPr->fresh()->current_stage)->toBe(7)
        ->and($mrPr->fresh()->status)->toBe('OK');

    // Case B: Stock ROP PR at Stage 5 surfaces pending badge in VP Portal Switcher
    $stockPr = PlanningPurchaseRequisition::query()->create([
        'pr_number' => '2400099002',
        'title' => 'Pengadaan Karung Urea 50 Kg',
        'source_type' => 'stock_rop',
        'procurement_channel' => 'PKT',
        'commodity_group' => PlanningCommodityGroup::SackThread->value,
        'pr_sap_text' => 'Pengadaan Karung Urea standar SNI.',
        'sap_pr_print_path' => 'planning-folders/2400099002/PRINT.pdf',
        'pic_user_id' => $drafter->id,
    ]);
    $stockPr->items()->create([
        'material_name' => 'Karung Urea 50 Kg',
        'quantity' => 100000,
        'uom' => 'EA',
        'unit_price_idr' => 3500,
        'subtotal_idr' => 350000000,
    ]);
    $folder->generateFolderDocuments($stockPr, $drafter);
    $workflow->submitForReview($stockPr->fresh(), $drafter);
    $workflow->approveReview($stockPr->fresh(), $reviewer);
    $workflow->approveAvp($stockPr->fresh(), $avp);

    expect($stockPr->fresh()->current_stage)->toBe(5);

    $portals = app(PortalAccessService::class)->accessiblePortals($vp, 'admin');
    $nonSpPortal = collect($portals)->firstWhere('id', 'planning_non_sp');
    expect($nonSpPortal)->not->toBeNull()
        ->and($nonSpPortal['pending_badge'])->toBe(1);

    $this->actingAs($vp)
        ->get('/perencanaan-non-sp/planning-purchase-requisitions')
        ->assertOk()
        ->assertSee('2400099002');

    // Verify redesigned View page (with 8-stage stepper & live OE/readiness sidebar)
    $this->actingAs($vp)
        ->get('/perencanaan-non-sp/planning-purchase-requisitions/'.$stockPr->id)
        ->assertOk()
        ->assertSee('Alur Kerja Pusat PR (8 Tahap)')
        ->assertSee('Ringkasan Owner Estimate')
        ->assertSee('Kesiapan Ajukan Review');
});

test('Redesigned Pusat PR Create and Edit forms render 8-stage stepper, ToggleButtons, and live OE & readiness panel', function (): void {
    $drafter = User::query()->create([
        'name' => 'Idris Form',
        'npk' => '2100099',
        'email' => 'idris.form@pkt.test',
        'password' => bcrypt('x'),
        'is_active' => true,
    ]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    $draftPr = PlanningPurchaseRequisition::query()->create([
        'pr_number' => null,
        'title' => 'Draft OE Pengadaan Katalis',
        'commodity_group' => PlanningCommodityGroup::Catalyst->value,
        'pr_sap_text' => 'Pengadaan katalis pengiriman [ISI]',
        'pic_user_id' => $drafter->id,
    ]);

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/planning-purchase-requisitions/create')
        ->assertOk()
        ->assertSee('Klasifikasi &amp; Jalur Pengadaan', false)
        ->assertSee('Alur Kerja Pusat PR (8 Tahap)')
        ->assertSee('Ringkasan Owner Estimate');

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/planning-purchase-requisitions/'.$draftPr->id.'/edit')
        ->assertOk()
        ->assertSee('Draft OE Pengadaan Katalis')
        ->assertSee('Kesiapan Ajukan Review')
        ->assertSee('Perhatian Teks PR SAP');
});
