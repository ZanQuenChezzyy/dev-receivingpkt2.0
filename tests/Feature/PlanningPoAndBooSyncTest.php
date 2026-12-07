<?php

use App\Enums\PlanningCommodityGroup;
use App\Models\DeliveryOrderReceipt;
use App\Models\DeliveryOrderReceiptDetail;
use App\Models\PlanningMaterial;
use App\Models\PlanningMrSrRequest;
use App\Models\PlanningPurchaseRequisition;
use App\Models\PurchaseOrderIssued;
use App\Services\PlanningDownstreamSyncService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamps();
        });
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
            $table->decimal('total_amount_snapshot', 18, 2)->nullable();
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
});

test('PlanningDownstreamSyncService supports multi-PO split across vendors, advances PR to Stage 8 (Sudah PO), marks MR/SR REALISASI, and deducts Receiving GRS arrivals from BOO while updating QC qty', function (): void {
    $material = PlanningMaterial::query()->create([
        'material_code' => '4000027',
        'name' => 'Pewarna Urea',
        'commodity_group' => PlanningCommodityGroup::ChemicalMethanol,
        'uom' => 'Kg',
        'boh' => 229000,
        'boo' => 0,
        'qc_qty' => 0,
        'monthly_usage' => 200000,
        'rop' => 1433333,
    ]);

    // 1. Active PR #1 (Stage 5, 300.000 Kg) + Active PR #2 (Stage 7, split into 2 POs: 400.000 Kg + 280.000 Kg)
    $openPr = PlanningPurchaseRequisition::query()->create([
        'pr_number' => '2400050001',
        'title' => 'Pengadaan Pewarna Urea Batch Q2',
        'commodity_group' => PlanningCommodityGroup::ChemicalMethanol->value,
        'current_stage' => 5,
        'status' => 'Menunggu Approval VP',
    ]);
    $openPr->items()->create([
        'planning_material_id' => $material->id,
        'material_code' => '4000027',
        'material_name' => 'Pewarna Urea',
        'quantity' => 300000,
        'uom' => 'Kg',
        'unit_price_idr' => 25000,
        'subtotal_idr' => 7500000000,
    ]);

    $releasedPr = PlanningPurchaseRequisition::query()->create([
        'pr_number' => '2400050002',
        'title' => 'Pengadaan Pewarna Urea Batch Q1',
        'source_type' => 'mr_sr',
        'commodity_group' => PlanningCommodityGroup::ChemicalMethanol->value,
        'current_stage' => 7,
        'status' => 'Rilis / Pengadaan',
    ]);
    $releasedPr->items()->create([
        'planning_material_id' => $material->id,
        'material_code' => '4000027',
        'material_name' => 'Pewarna Urea',
        'quantity' => 680000,
        'uom' => 'Kg',
        'unit_price_idr' => 24500,
        'subtotal_idr' => 16660000000,
    ]);

    $mr = PlanningMrSrRequest::query()->create([
        'no_mr_sr' => 'MR-2026-888',
        'title' => 'Permohonan Pewarna Urea Q1',
        'request_type' => 'MR',
        'status' => 'OK',
        'planning_purchase_requisition_id' => $releasedPr->id,
    ]);

    $sync = app(PlanningDownstreamSyncService::class);

    // Before POs: BOO = 300.000 + 680.000 = 980.000 Kg
    expect($sync->recalculateMaterialBoo($material))->toBe(980000.0);

    // 2. Receiving imports 2 split POs from 2 different vendors for PR #2
    $poVendorA = PurchaseOrderIssued::query()->create([
        'purchase_order_no' => '5300090001',
        'item_no' => 10,
        'material_code' => '4000027',
        'description' => 'Pewarna Urea',
        'qty_po' => 400000,
        'uoi' => 'Kg',
        'vendor_name' => 'PT KIMIA NUSANTARA PUSAT',
        'date_create' => '2026-12-04',
        'delivery_date_po' => '2027-01-20',
        'net_price' => 24500,
        'total_amount_in_lc' => 9800000000,
    ]);
    $poVendorB = PurchaseOrderIssued::query()->create([
        'purchase_order_no' => '5300090002',
        'item_no' => 10,
        'material_code' => '4000027',
        'description' => 'Pewarna Urea',
        'qty_po' => 280000,
        'uoi' => 'Kg',
        'vendor_name' => 'PT WARNA MANDIRI',
        'date_create' => '2026-12-05',
        'delivery_date_po' => '2027-02-10',
        'net_price' => 24400,
        'total_amount_in_lc' => 6832000000,
    ]);

    $sync->attachPoToPr($releasedPr, $poVendorA);
    $sync->attachPoToPr($releasedPr, $poVendorB);

    $releasedPr->refresh();
    expect($releasedPr->current_stage)->toBe(8)
        ->and($releasedPr->status)->toBe('Sudah PO')
        ->and($releasedPr->pos()->count())->toBe(2)
        ->and($mr->fresh()->status)->toBe('REALISASI');

    // 3. Partial arrival in Receiving:
    // - DO #1 (150.000 Kg on PO Vendor A) already GRS -> deducted from BOO!
    // - DO #2 (50.000 Kg on PO Vendor A) still On Progress (QC) -> NOT deducted from BOO yet, counted in qc_qty!
    $doGrs = DeliveryOrderReceipt::query()->create([
        'delivery_order_no' => 'DO-GRS-100',
        'status' => 'GRS',
        'received_date' => '2026-12-06',
    ]);
    DeliveryOrderReceiptDetail::query()->create([
        'delivery_order_receipt_id' => $doGrs->id,
        'purchase_order_issued_id' => $poVendorA->id,
        'material_code' => '4000027',
        'quantity' => 150000,
    ]);

    $doQc = DeliveryOrderReceipt::query()->create([
        'delivery_order_no' => 'DO-QC-101',
        'status' => 'On Progress',
        'received_date' => '2026-12-07',
    ]);
    DeliveryOrderReceiptDetail::query()->create([
        'delivery_order_receipt_id' => $doQc->id,
        'purchase_order_issued_id' => $poVendorA->id,
        'material_code' => '4000027',
        'quantity' => 50000,
    ]);

    $updatedBoo = $sync->recalculateMaterialBoo($material->fresh());
    $material->refresh();

    // Remaining BOO = Open PR (300.000) + PO A remaining (400.000 - 150.000 = 250.000) + PO B remaining (280.000) = 830.000 Kg
    expect($updatedBoo)->toBe(830000.0)
        ->and((float) $material->boo)->toBe(830000.0)
        ->and((float) $material->qc_qty)->toBe(50000.0);
});
