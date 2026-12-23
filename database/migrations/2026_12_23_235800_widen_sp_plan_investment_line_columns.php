<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sp_plan_investment_lines', function (Blueprint $table): void {
            $table->string('mr_sr_number', 255)->nullable()->change();
            $table->string('sent_to_ppbj_at', 120)->nullable()->change();
            $table->string('verified_ppbj_at', 120)->nullable()->change();
            $table->string('procurex_number', 255)->nullable()->change();
            $table->string('submitted_procurex_at', 120)->nullable()->change();
            $table->string('sent_to_pi_at', 120)->nullable()->change();
            $table->string('pr_number', 255)->nullable()->change();
            $table->string('sent_to_daan_pkt_at', 120)->nullable()->change();
            $table->string('po_number', 255)->nullable()->change();
            $table->string('line_status', 160)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('sp_plan_investment_lines', function (Blueprint $table): void {
            $table->string('mr_sr_number', 80)->nullable()->change();
            $table->string('sent_to_ppbj_at', 60)->nullable()->change();
            $table->string('verified_ppbj_at', 60)->nullable()->change();
            $table->string('procurex_number', 80)->nullable()->change();
            $table->string('submitted_procurex_at', 60)->nullable()->change();
            $table->string('sent_to_pi_at', 60)->nullable()->change();
            $table->string('pr_number', 80)->nullable()->change();
            $table->string('sent_to_daan_pkt_at', 60)->nullable()->change();
            $table->string('po_number', 80)->nullable()->change();
            $table->string('line_status', 80)->nullable()->change();
        });
    }
};
