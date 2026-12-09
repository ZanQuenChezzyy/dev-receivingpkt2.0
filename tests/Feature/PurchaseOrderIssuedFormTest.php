<?php

use App\Filament\Resources\PurchaseOrderIssueds\Pages\CreatePurchaseOrderIssued;
use App\Filament\Resources\PurchaseOrderIssueds\Pages\EditPurchaseOrderIssued;
use App\Models\PurchaseOrderIssued;
use App\Models\User;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

beforeEach(function (): void {
    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('permissions')) {
        $permissionMigration = include database_path('migrations/2026_05_15_101350_create_permission_tables.php');
        $permissionMigration->up();
    }

    Schema::dropIfExists('purchase_order_issueds');
    Schema::create('purchase_order_issueds', function (Blueprint $table): void {
        $table->id();
        $table->string('purchase_order_and_item', 20)->nullable()->index();
        $table->string('material_type', 5)->nullable();
        $table->string('mrp_type', 10);
        $table->string('purchase_order_no', 12)->index();
        $table->mediumInteger('item_no');
        $table->string('material_code', 20)->nullable();
        $table->string('aac', 1)->nullable();
        $table->string('abc_indicator', 1)->nullable();
        $table->text('description');
        $table->decimal('qty_po', 15, 4)->default(0);
        $table->string('uoi', 5);
        $table->string('vendor_id', 20)->nullable();
        $table->string('vendor_name', 100);
        $table->date('date_create');
        $table->date('delivery_date_po')->nullable();
        $table->string('po_status', 2)->nullable();
        $table->string('incoterm', 100)->nullable();
        $table->string('currency', 5)->default('IDR');
        $table->decimal('net_price', 20, 4)->default(0);
        $table->decimal('total_amount_in_lc', 20, 4)->default(0);
        $table->string('requisitioner', 100);
        $table->timestamps();
    });

    $user = User::firstOrCreate(
        ['email' => 'po-form-tester@test.com'],
        [
            'name' => 'PO Form Tester',
            'password' => bcrypt('password'),
        ],
    );

    Auth::login($user);
});

test('PO Terbit edit form uses step any without step 1000 and keeps code fields as plain text', function (): void {
    $po = PurchaseOrderIssued::create([
        'purchase_order_and_item' => '5300067745-40',
        'material_type' => null,
        'mrp_type' => 'INVESTASI',
        'purchase_order_no' => '5300067745',
        'item_no' => 40,
        'material_code' => '005000232',
        'aac' => 'A',
        'abc_indicator' => null,
        'description' => 'CREALITY K2 PLUS CFS',
        'qty_po' => 1,
        'uoi' => 'EA',
        'vendor_id' => '0010001064',
        'vendor_name' => 'ERWEMAS PRATAMA',
        'date_create' => '2026-09-28',
        'delivery_date_po' => null,
        'po_status' => null,
        'incoterm' => 'DDP',
        'currency' => 'IDR',
        'net_price' => 56400,
        'total_amount_in_lc' => 56400,
        'requisitioner' => '',
    ]);

    $component = Livewire::test(EditPurchaseOrderIssued::class, ['record' => $po->getRouteKey()])
        ->assertOk()
        ->assertDontSee('step="1000"', false);

    $fields = $component->instance()->getSchema('form')->getFlatFields();

    foreach (['item_no', 'qty_po', 'net_price', 'total_amount_in_lc'] as $numericField) {
        $field = $fields[$numericField] ?? null;

        expect($field)->toBeInstanceOf(TextInput::class)
            ->and($field->isNumeric())->toBeTrue()
            ->and($field->getStep())->toBe('any');
    }

    foreach (['material_code', 'vendor_id'] as $textCodeField) {
        $field = $fields[$textCodeField] ?? null;

        expect($field)->toBeInstanceOf(TextInput::class)
            ->and($field->isNumeric())->toBeFalse()
            ->and($field->getType())->toBe('text');
    }
});

test('PO Terbit edit form saves arbitrary non-thousand values like 56400, decimals, large item_no, and nullable SAP fields cleanly', function (): void {
    $po = PurchaseOrderIssued::create([
        'purchase_order_and_item' => '5300067745-1890',
        'material_type' => null,
        'mrp_type' => 'ND',
        'purchase_order_no' => '5300067745',
        'item_no' => 1890,
        'material_code' => '005000232',
        'aac' => 'U',
        'abc_indicator' => 'X',
        'description' => 'MATERIAL TEST SAP',
        'qty_po' => 10,
        'uoi' => 'NOS',
        'vendor_id' => '0010001064',
        'vendor_name' => 'PT VENDOR TEST',
        'date_create' => '2026-09-28',
        'delivery_date_po' => null,
        'po_status' => null,
        'incoterm' => null,
        'currency' => 'AUD',
        'net_price' => 1000,
        'total_amount_in_lc' => 10000,
        'requisitioner' => '',
    ]);

    Livewire::test(EditPurchaseOrderIssued::class, ['record' => $po->getRouteKey()])
        ->fillForm([
            'item_no' => 1890,
            'material_code' => '005000232-A',
            'qty_po' => 12.5,
            'net_price' => 56400,
            'total_amount_in_lc' => 705000.25,
            'vendor_id' => '0010001064',
            'material_type' => null,
            'requisitioner' => '',
            'delivery_date_po' => null,
            'po_status' => null,
            'mrp_type' => 'ND',
            'aac' => 'U',
            'currency' => 'AUD',
            'uoi' => 'NOS',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $po->refresh();

    expect($po->item_no)->toBe(1890)
        ->and($po->material_code)->toBe('005000232-A')
        ->and($po->qty_po)->toBe(12.5)
        ->and($po->net_price)->toBe(56400.0)
        ->and($po->total_amount_in_lc)->toBe(705000.25)
        ->and($po->vendor_id)->toBe('0010001064')
        ->and($po->material_type)->toBeNull()
        ->and($po->requisitioner)->toBe('')
        ->and($po->delivery_date_po)->toBeNull()
        ->and($po->po_status)->toBeNull()
        ->and($po->mrp_type)->toBe('ND')
        ->and($po->aac)->toBe('U')
        ->and($po->currency)->toBe('AUD')
        ->and($po->uoi)->toBe('NOS');
});

test('PO Terbit create form accepts valid arbitrary prices and rejects negative amounts or fractional item_no', function (): void {
    Livewire::test(CreatePurchaseOrderIssued::class)
        ->fillForm([
            'purchase_order_no' => '5300099901',
            'item_no' => 350,
            'purchase_order_and_item' => '5300099901-350',
            'material_code' => '0098765',
            'description' => 'ITEM BARU TEST',
            'qty_po' => 3,
            'uoi' => 'EA',
            'material_type' => 'ZPM',
            'requisitioner' => 'PP&P',
            'currency' => 'IDR',
            'net_price' => 56400,
            'total_amount_in_lc' => 169200,
            'vendor_id' => '1000001064',
            'vendor_name' => 'PT CONTOH',
            'date_create' => '2026-10-01',
            'po_status' => 'E',
            'mrp_type' => 'NOT FOUND',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = PurchaseOrderIssued::where('purchase_order_no', '5300099901')->firstOrFail();

    expect($created->item_no)->toBe(350)
        ->and($created->material_code)->toBe('0098765')
        ->and($created->material_type)->toBe('ZPM')
        ->and($created->net_price)->toBe(56400.0)
        ->and($created->total_amount_in_lc)->toBe(169200.0)
        ->and($created->po_status)->toBe('E')
        ->and($created->mrp_type)->toBe('NOT FOUND');

    Livewire::test(CreatePurchaseOrderIssued::class)
        ->fillForm([
            'purchase_order_no' => '5300099902',
            'item_no' => 10.5,
            'description' => 'ITEM INVALID',
            'qty_po' => -5,
            'uoi' => 'EA',
            'currency' => 'IDR',
            'net_price' => -100,
            'total_amount_in_lc' => -500,
            'vendor_name' => 'PT CONTOH',
            'date_create' => '2026-10-01',
            'mrp_type' => 'PD',
        ])
        ->call('create')
        ->assertHasFormErrors([
            'item_no',
            'qty_po',
            'net_price',
            'total_amount_in_lc',
        ]);
});
