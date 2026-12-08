<?php

use App\Models\PlanningMaterial;
use App\Models\PlanningTaxRate;
use App\Models\User;
use App\Services\PlanningChemicalImportService;
use App\Services\PlanningChemicalOeService;
use App\Services\PlanningChemicalPrTextService;
use App\Services\PlanningSpekPdfService;
use App\Services\PlanningTkdnFormService;
use Database\Seeders\PlanningChemicalMasterSeeder;
use Database\Seeders\PlanningRolePermissionSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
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
        '2026_12_08_000600_create_planning_chemical_pr_center_tables.php',
    ] as $migrationFile) {
        $path = database_path('migrations/'.$migrationFile);
        if (is_file($path)) {
            (include $path)->up();
        }
    }

    $this->seed(PlanningRolePermissionSeeder::class);
    $this->seed(PlanningChemicalMasterSeeder::class);
});

test('PlanningChemicalMasterSeeder populates 54+ official materials and PlanningChemicalPrTextService generates SAP Header Note + Item Text with B3/K3 & weekly Kurs Pajak', function (): void {
    expect(PlanningMaterial::query()->count())->toBeGreaterThanOrEqual(54);

    $naoh = PlanningMaterial::query()->where('material_code', '4000638')->first();
    expect($naoh)->not->toBeNull()
        ->and($naoh->spec_reference)->toBe('Buku hal. 28');

    // Add active weekly tax rate (Kurs Pajak Bea Cukai)
    PlanningTaxRate::query()->create([
        'period_start' => Carbon::now()->subDays(2)->toDateString(),
        'period_end' => Carbon::now()->addDays(4)->toDateString(),
        'usd_rate' => 15850.00,
        'eur_rate' => 17120.50,
        'jpy_rate' => 104.25,
        'sgd_rate' => 11890.00,
        'source_note' => 'KMK Kurs Pajak Mingguan',
    ]);

    $textService = app(PlanningChemicalPrTextService::class);
    $generated = $textService->buildForMaterial('4000638', Carbon::parse('2027-02-15'));

    expect($generated['has_b3'])->toBeTrue()
        ->and($generated['has_k3'])->toBeTrue()
        ->and($generated['header_note'])->toContain('BAHAN KIMIA SODIUM HYDROXIDE (NAOH) FLAKE')
        ->and($generated['header_note'])->toContain('15 FEBRUARI 2027')
        ->and($generated['header_note'])->toContain('========RAC========')
        ->and($generated['header_note'])->toContain('15.850,00')
        ->and($generated['item_text'])->toContain('KOMPOSISI MATERIAL')
        ->and($generated['item_text'])->toContain('METODE ANALISA')
        ->and($generated['item_text'])->toContain('PERSYARATAN K3 PENGANGKUTAN BAHAN KIMIA B3')
        ->and($generated['item_text'])->toContain('PERSYARATAN PENGADAAN BAHAN BERBAHAYA DAN BERACUN (B3)');
});

test('PlanningChemicalOeService computes Non-Methanol PV CIF (rounded up to Rp100) + Methanol Methanex, supports Draft->PR assignment, and renders official PDFs', function (): void {
    Storage::fake('local');

    $drafter = User::query()->create(['name' => 'Idris', 'npk' => '2100801', 'email' => 'idris_chem@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    $oeService = app(PlanningChemicalOeService::class);

    // 1. Draft Non-Methanol OE (without PR number yet)
    $draftOe = $oeService->saveNonMethanolOe($drafter, [
        'pr_number' => null,
        'material_code' => '4000638',
        'material_name' => 'Sodium Hydroxide (NaOH) Flake',
        'purchasing_group' => '45',
        'quantity' => 80000,
        'uom' => 'Kg',
        'last_po_no' => '5300067556',
        'last_po_price_idr' => 13400,
        'last_po_date' => '2025-12-08',
        'estimation_date' => '2026-12-08',
        'eta_date' => '2026-12-08',
        'cif_percent' => 3.17,
    ]);

    // 13400 * (1.0317)^1 = 13824.78 -> rounded up to nearest Rp100 = 13900
    expect($draftOe->is_draft)->toBeTrue()
        ->and($draftOe->pr_number)->toStartWith('DRAFT 4000638')
        ->and($draftOe->suggested_rounded_idr)->toBe(13900.0)
        ->and($draftOe->final_unit_price_idr)->toBe(13900.0)
        ->and($draftOe->total_oe_idr)->toBe(1112000000.0);

    // Assign 10-digit PR SAP number later
    $assigned = $oeService->assignPrNumberToDraft($draftOe, '2400042369', $drafter);
    expect($assigned->is_draft)->toBeFalse()
        ->and($assigned->pr_number)->toBe('2400042369');

    $nonPdf = $oeService->generateOePdfBinary($assigned->pr_number, 'non_methanol');
    expect(substr($nonPdf, 0, 4))->toBe('%PDF');

    // 2. Methanol (Methanex) OE
    $metOe = $oeService->saveMethanolOe($drafter, [
        'pr_number' => '2400042500',
        'quantity' => 500000,
        'methanex_price_usd' => 380,
        'methanex_period' => 'Desember 2026',
        'margin_usd' => 15,
        'hedging_usd' => 5,
        'usd_idr_rate' => 16000,
        'estimation_date' => '2026-12-08',
    ]);

    // Total USD = 400/MT * 16000 = 6.400.000/MT -> 6.400/Kg -> total = 3.200.000.000
    expect($metOe->total_usd)->toBe(400.0)
        ->and($metOe->oe_per_kg_idr)->toBe(6400.0)
        ->and($metOe->total_oe_idr)->toBe(3200000000.0);

    $metPdf = $oeService->generateOePdfBinary('2400042500', 'methanol');
    expect(substr($metPdf, 0, 4))->toBe('%PDF');
});

test('PlanningTkdnFormService auto-increments yearly D28600 number, prefills prior material specs, renders official PDF, and PlanningSpekPdfService merges real SPEK PDFs', function (): void {
    Storage::fake('local');

    $drafter = User::query()->create(['name' => 'Idris', 'npk' => '2100802', 'email' => 'idris_tk@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    $tkdnService = app(PlanningTkdnFormService::class);
    $refDate = Carbon::parse('2026-12-08');

    $form1 = $tkdnService->createForm($drafter, [
        'pr_number' => '2400042369',
        'procurement_name' => 'Pengadaan Sodium Hydroxide Flake',
        'requesting_unit_name' => 'PP&P',
        'estimated_need_label' => 'Februari 2027',
        'form_date' => $refDate->toDateString(),
        'items' => [
            [
                'code' => '4000638',
                'name' => 'Sodium Hydroxide (NaOH) Flake',
                'manuf' => 'PT Asahimas Chemical',
                'spec' => 'NaOH Min. 98% wt',
                'qty' => 80000,
                'sat' => 'Kg',
                'total' => 1112000000,
                'ref' => 'Kemenperin P3DN',
                'tkdn' => '42,50%',
                'bmp' => '-',
                'cek' => '08/12/2026',
                'kat' => 'Barang Wajib',
                'min' => '40%',
            ],
        ],
        'notes' => 'Hasil cek database P3DN Kemenperin.',
    ]);

    expect($form1->form_number)->toBe('001/TKDN/D28600/XII/2026')
        ->and($form1->pdf_path)->not->toBeNull();
    Storage::disk('local')->assertExists($form1->pdf_path);

    // Pre-fill lookup for next PR of same material 4000638
    $prefill = $tkdnService->resolvePreviousItemTemplate('4000638');
    expect($prefill)->not->toBeNull()
        ->and($prefill['manuf'])->toBe('PT Asahimas Chemical')
        ->and($prefill['tkdn'])->toBe('42,50%');

    // Second form increments to 002
    $form2 = $tkdnService->createForm($drafter, [
        'pr_number' => '2400042399',
        'procurement_name' => 'Pengadaan NaOH Batch 2',
        'form_date' => $refDate->toDateString(),
        'items' => $form1->items_json,
    ]);
    expect($form2->form_number)->toBe('002/TKDN/D28600/XII/2026');

    // Multi-material real SPEK PDF merger from storage/app/private/planning-spek/
    $spekService = app(PlanningSpekPdfService::class);
    expect($spekService->hasSpekPdf('4000638'))->toBeTrue()
        ->and($spekService->hasSpekPdf('4000027'))->toBeTrue();

    $mergedPdf = $spekService->buildMergedPdfBinary(['4000638', '4000027']);
    expect(substr($mergedPdf, 0, 4))->toBe('%PDF')
        ->and(strlen($mergedPdf))->toBeGreaterThan(5000);
});

test('PlanningChemicalImportService imports Chemical stock CSV without needing Google Sheets access', function (): void {
    $csv = implode("\n", [
        'material_code,name,uom,boh,boo,qc_qty,monthly_usage,rop,max_stock,delivery_time_days,total_lead_time_days,planned_pr_date',
        '4000638,Sodium Hydroxide (NaOH) Flake,Kg,24150,0,12000,15000,41250,90000,45,90,2026-12-01',
        '4000027,Pewarna Urea,Kg,229000,0,0,200000,1433333,2000000,60,120,2026-12-20',
    ]);

    $summary = app(PlanningChemicalImportService::class)->importStockCsvContent($csv);
    expect($summary['imported'])->toBe(2);

    $naoh = PlanningMaterial::query()->where('material_code', '4000638')->firstOrFail();
    $pewarna = PlanningMaterial::query()->where('material_code', '4000027')->firstOrFail();

    expect((float) $naoh->boh)->toBe(24150.0)
        ->and($naoh->delivery_time_days)->toBe(45)
        ->and($naoh->chemicalPlanStatus(false, Carbon::parse('2026-12-08'))['key'])->toBe('urgent')
        ->and($pewarna->chemicalPlanStatus(false, Carbon::parse('2026-12-08'))['key'])->toBe('soon');
});

test('ChemicalPrCenter Filament page renders 200 OK with Receiving Bento UI, 54+ materials, and Teks PR SAP', function (): void {
    $drafter = User::query()->create(['name' => 'Idris', 'npk' => '2100899', 'email' => 'idris_ui@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    $this->actingAs($drafter)
        ->get('/perencanaan-non-sp/pusat-pr-bahan-kimia')
        ->assertOk()
        ->assertSee('Pusat PR Bahan Kimia')
        ->assertSee('pkt-topbar-ctn', false)
        ->assertSee('pkt-left-rail', false)
        ->assertSee('fi-wi-stats-overview-stat', false)
        ->assertSee('fi-section', false)
        ->assertSee('fi-btn', false)
        ->assertSee('Buat OE baru')
        ->assertSee('Teks PR SAP');

    // Verify Methanol live preview helper
    $metPreview = app(PlanningChemicalOeService::class)->previewMethanol([
        'quantity' => 500000,
        'methanex_price_usd' => 380,
        'margin_usd' => 15,
        'hedging_usd' => 5,
        'usd_idr_rate' => 16000,
    ]);

    expect($metPreview['total_usd'])->toBe(400.0)
        ->and($metPreview['oe_per_kg_idr'])->toBe(6400.0)
        ->and($metPreview['total_oe_idr'])->toBe(3200000000.0)
        ->and($metPreview['requires_tkdn'])->toBeTrue();
});
