<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('planning_clarifications')) {
            Schema::create('planning_clarifications', function (Blueprint $table): void {
                $table->id();
                $table->string('reference_no', 50)->nullable()->index();
                $table->unsignedBigInteger('planning_purchase_requisition_id')->nullable()->index();
                $table->string('pr_number', 40)->nullable()->index();
                $table->string('mr_sr_number', 50)->nullable()->index();
                $table->string('subject', 255);
                $table->text('question_notes')->nullable();
                $table->string('procurement_sender_email', 180)->nullable();
                $table->unsignedBigInteger('requesting_unit_id')->nullable()->index();
                $table->unsignedBigInteger('target_user_id_1')->nullable()->index();
                $table->unsignedBigInteger('target_user_id_2')->nullable()->index();
                $table->json('target_emails')->nullable();
                $table->boolean('is_eta_only_change')->default(false);
                $table->boolean('has_sap_change')->default(false);
                $table->unsignedTinyInteger('current_step')->default(1)->index();
                $table->string('status', 60)->default('Diterima Admin Surat')->index();
                $table->date('due_date')->nullable();
                $table->text('user_response')->nullable();
                $table->unsignedBigInteger('responded_by')->nullable();
                $table->timestamp('responded_at')->nullable();
                $table->text('reviewer_conclusion')->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('drafter_sap_notes')->nullable();
                $table->unsignedBigInteger('sap_processed_by')->nullable();
                $table->timestamp('sap_processed_at')->nullable();
                $table->text('sap_check_notes')->nullable();
                $table->unsignedBigInteger('sap_checked_by')->nullable();
                $table->timestamp('sap_checked_at')->nullable();
                $table->unsignedBigInteger('avp_signed_by')->nullable();
                $table->timestamp('avp_signed_at')->nullable();
                $table->unsignedBigInteger('avp_initialed_by')->nullable();
                $table->timestamp('avp_initialed_at')->nullable();
                $table->string('outgoing_pdf_path', 255)->nullable();
                $table->string('signed_pdf_path', 255)->nullable();
                $table->string('email_dispatch_status', 40)->nullable();
                $table->string('last_zimbra_message_id', 100)->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('planning_clarification_letters')) {
            Schema::create('planning_clarification_letters', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('planning_clarification_id')
                    ->nullable()
                    ->constrained('planning_clarifications')
                    ->nullOnDelete();
                $table->string('stage_code', 20)->default('8.1')->index();
                $table->string('letter_number', 80)->nullable();
                $table->string('pr_number', 40)->nullable()->index();
                $table->string('sender', 120)->default('VP PP&P');
                $table->string('recipient', 120);
                $table->string('subject', 255);
                $table->date('letter_date')->nullable();
                $table->date('due_date')->nullable();
                $table->date('replied_at')->nullable();
                $table->string('attachment_path', 255)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('planning_clarification_letters');
        Schema::dropIfExists('planning_clarifications');
    }
};
