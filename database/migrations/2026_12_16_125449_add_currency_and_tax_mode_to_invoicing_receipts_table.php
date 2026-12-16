<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoicing_receipts', function (Blueprint $table): void {
            if (! Schema::hasColumn('invoicing_receipts', 'currency')) {
                $table->string('currency', 10)->default('IDR')->after('uoi');
            }

            if (! Schema::hasColumn('invoicing_receipts', 'tax_mode')) {
                $table->string('tax_mode', 20)->nullable()->after('subtotal_include_ppn');
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoicing_receipts', function (Blueprint $table): void {
            if (Schema::hasColumn('invoicing_receipts', 'tax_mode')) {
                $table->dropColumn('tax_mode');
            }

            if (Schema::hasColumn('invoicing_receipts', 'currency')) {
                $table->dropColumn('currency');
            }
        });
    }
};
