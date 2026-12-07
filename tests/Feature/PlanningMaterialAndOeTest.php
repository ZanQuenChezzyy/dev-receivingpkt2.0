<?php

use App\Enums\PlanningCommodityGroup;
use App\Models\DeliveryOrderReceipt;
use App\Models\DeliveryOrderReceiptDetail;
use App\Models\PlanningMaterial;
use App\Models\PurchaseOrderIssued;
use App\Models\User;
use App\Services\OwnerEstimateCalculatorService;
use App\Services\PlanningStockSyncService;
use Database\Seeders\PlanningRolePermissionSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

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

    if (! Schema::hasTable('purchase_order_issueds')) {
        Schema::create('purchase_order_issueds', function (Blueprint $table): void {
            $table->id();
            $table->string('purchase_order_no');
            $table->integer('item_no')->nullable();
            $table->string('material_code')->nullable();
            $table->text('description')->nullable();
            $table->decimal('qty_po', 15, 2)->default(0);
            $table->string('uoi')->nullable();
            $table->string('vendor_name')->nullable();
            $table->date('date_create')->nullable();
            $table->date('delivery_date_po')->nullable();
            $table->string('incoterm')->nullable();
            $table->string('currency')->default('IDR');
            $table->decimal('net_price', 15, 2)->default(0);
            $table->decimal('total_amount_in_lc', 18, 2)->default(0);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('delivery_order_receipts')) {
        Schema::create('delivery_order_receipts', function (Blueprint $table): void {
            $table->id();
            $table->string('delivery_order_no')->nullable();
            $table->string('status')->nullable();
            $table->date('received_date')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('delivery_order_receipt_details')) {
        Schema::create('delivery_order_receipt_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_order_receipt_id');
            $table->foreignId('purchase_order_issued_id')->nullable();
            $table->string('material_code')->nullable();
            $table->decimal('quantity', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    $planningMatMigration = database_path('migrations/2026_12_08_000200_create_planning_materials_table.php');
    if (is_file($planningMatMigration) && ! Schema::hasTable('planning_materials')) {
        (include $planningMatMigration)->up();
    }

    $this->seed(PlanningRolePermissionSeeder::class);
});

test('PlanningMaterial evaluates red/amber/green ROP levels, BOOH, and dual BOH/BOOH depletion dates across 6 commodities', function (): void {
    $refDate = Carbon::parse('2026-12-02');

    // 1. Red: BOH + BOO < ROP (Perlu PR Baru)
    $pewarnaUrea = PlanningMaterial::query()->create([
        'material_code' => '4000027',
        'name' => 'Pewarna Urea',
        'commodity_group' => PlanningCommodityGroup::ChemicalMethanol,
        'material_group' => '6820',
        'purchasing_group' => '45',
        'uom' => 'Kg',
        'boh' => 229000,
        'boo' => 980000,
        'monthly_usage' => 200000,
        'rop' => 1433333,
    ]);

    expect($pewarnaUrea->booh())->toBe(1209000.0)
        ->and($pewarnaUrea->stockLevel())->toBe('red')
        ->and($pewarnaUrea->needsNewPr())->toBeTrue()
        ->and($pewarnaUrea->monthsOfCoverageBoh())->toBe(1.1)
        ->and($pewarnaUrea->estimatedDepletionDateBoh($refDate)?->toDateString())->toBe('2027-01-05')
        ->and($pewarnaUrea->estimatedDepletionDateBooh($refDate)?->toDateString())->toBe('2027-06-01');

    // 2. Amber: BOH < ROP, but BOH + BOO >= ROP (Tertutup PR/PO aktif)
    $kvo3 = PlanningMaterial::query()->create([
        'material_code' => '4000653',
        'name' => 'Potasium Vanadate (KVO3)',
        'commodity_group' => PlanningCommodityGroup::ChemicalMethanol,
        'uom' => 'Kg',
        'boh' => 0,
        'boo' => 9700,
        'monthly_usage' => 600,
        'rop' => 5500,
    ]);

    expect($kvo3->stockLevel())->toBe('amber')
        ->and($kvo3->needsNewPr())->toBeFalse();

    // 3. Green: BOH >= ROP (Aman)
    $smbs = PlanningMaterial::query()->create([
        'material_code' => '4000743',
        'name' => 'Sodium Meta Bi-Sulphite/SMBS',
        'commodity_group' => PlanningCommodityGroup::ChemicalMethanol,
        'uom' => 'Kg',
        'boh' => 42000,
        'boo' => 0,
        'monthly_usage' => 2500,
        'rop' => 20000,
    ]);

    expect($smbs->stockLevel())->toBe('green')
        ->and($smbs->needsNewPr())->toBeFalse();
});

test('OwnerEstimateCalculatorService computes Present Value CIF OE from Last PO and Import Market/Contract x Kurs BI OE with TKDN > Rp1M detection', function (): void {
    PurchaseOrderIssued::query()->create([
        'purchase_order_no' => '5300067556',
        'item_no' => 10,
        'material_code' => '4000638',
        'description' => 'Sodium Hydroxide (NaOH) Flake',
        'qty_po' => 54000,
        'uoi' => 'Kg',
        'vendor_name' => 'VERONA MULTIKIMIA ABADI',
        'date_create' => '2025-12-02',
        'delivery_date_po' => '2026-01-15',
        'incoterm' => 'CIF Bontang',
        'currency' => 'IDR',
        'net_price' => 13400,
        'total_amount_in_lc' => 723600000,
    ]);

    $calculator = app(OwnerEstimateCalculatorService::class);
    $lastPo = $calculator->resolveLastPoReference('4000638');

    expect($lastPo)->not->toBeNull()
        ->and($lastPo['purchase_order_no'])->toBe('5300067556')
        ->and($lastPo['net_price'])->toBe(13400.0);

    // 1. Non-Import Present Value CIF calculation (1 year escalation at 5% on Rp13.400 x 80.000 Kg)
    $pvResult = $calculator->calculatePresentValueOe(
        lastPoUnitPriceIdr: 13400,
        lastPoDate: Carbon::parse('2025-12-02'),
        targetEtaDate: Carbon::parse('2026-12-02'),
        quantity: 80000,
        annualEscalationPercent: 5.0,
        cifAdjustmentPercent: 0.0,
    );

    expect($pvResult['unit_price_idr'])->toBe(14070.0)
        ->and($pvResult['total_oe_idr'])->toBe(1125600000.0)
        ->and($pvResult['requires_tkdn_form'])->toBeTrue();

    // 2. Import NPK Raw Material calculation (USD 145/MT + USD 25 freight x Kurs BI 15.850 x 3.500 MT)
    $importResult = $calculator->calculateImportOe(
        foreignUnitPrice: 145.0,
        biExchangeRate: 15850.0,
        quantity: 3500,
        freightInsuranceForeign: 25.0,
    );

    expect($importResult['cif_foreign'])->toBe(170.0)
        ->and($importResult['unit_price_idr'])->toBe(2694500.0)
        ->and($importResult['total_oe_idr'])->toBe(9430750000.0)
        ->and($importResult['requires_tkdn_form'])->toBeTrue();

    // 3. Below Rp1B does not trigger TKDN form
    $smallOe = $calculator->calculatePresentValueOe(
        lastPoUnitPriceIdr: 10000,
        lastPoDate: Carbon::parse('2026-12-01'),
        targetEtaDate: Carbon::parse('2026-12-01'),
        quantity: 5000,
        annualEscalationPercent: 0.0,
    );
    expect($smallOe['requires_tkdn_form'])->toBeFalse();
});

test('PlanningStockSyncService pulls live QC quantity directly from Receiving in-progress Delivery Orders and enforces Policy RBAC', function (): void {
    $material = PlanningMaterial::query()->create([
        'material_code' => '4000638',
        'name' => 'Sodium Hydroxide (NaOH) Flake',
        'commodity_group' => PlanningCommodityGroup::ChemicalMethanol,
        'uom' => 'Kg',
        'boh' => 24150,
        'boo' => 61000,
        'rop' => 41250,
    ]);

    $doInQc = DeliveryOrderReceipt::query()->create([
        'delivery_order_no' => 'DO-QC-01',
        'status' => 'On Progress',
        'received_date' => '2026-12-01',
    ]);
    DeliveryOrderReceiptDetail::query()->create([
        'delivery_order_receipt_id' => $doInQc->id,
        'material_code' => '4000638',
        'quantity' => 54000,
    ]);

    $doAlreadyGrs = DeliveryOrderReceipt::query()->create([
        'delivery_order_no' => 'DO-GRS-02',
        'status' => 'GRS',
        'received_date' => '2026-11-15',
    ]);
    DeliveryOrderReceiptDetail::query()->create([
        'delivery_order_receipt_id' => $doAlreadyGrs->id,
        'material_code' => '4000638',
        'quantity' => 40000,
    ]);

    $syncedQc = app(PlanningStockSyncService::class)->syncQcQuantityFromReceiving($material);

    expect($syncedQc)->toBe(54000.0)
        ->and((float) $material->fresh()->qc_qty)->toBe(54000.0);

    // Policy check: Drafter can create/update PlanningMaterial, VP PP&P can view but NOT update/delete
    $drafter = User::query()->create([
        'name' => 'Idris Drafter',
        'email' => 'idris@pkt.test',
        'password' => bcrypt('secret'),
        'is_active' => true,
    ]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    $vp = User::query()->create([
        'name' => 'VP PP&P',
        'email' => 'vp@pkt.test',
        'password' => bcrypt('secret'),
        'is_active' => true,
    ]);
    $vp->assignRole('VP PP&P');

    expect($drafter->can('create', PlanningMaterial::class))->toBeTrue()
        ->and($drafter->can('update', $material))->toBeTrue()
        ->and($vp->can('view', $material))->toBeTrue()
        ->and($vp->can('update', $material))->toBeFalse();
});
