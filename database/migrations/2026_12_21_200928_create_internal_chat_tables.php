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
        if (! Schema::hasTable('chat_conversations')) {
            Schema::create('chat_conversations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_one_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('user_two_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedBigInteger('user_one_last_read_message_id')->nullable();
                $table->unsignedBigInteger('user_two_last_read_message_id')->nullable();
                $table->unsignedBigInteger('last_message_id')->nullable();
                $table->timestamp('last_message_at')->nullable()->index();
                $table->timestamps();

                $table->unique(['user_one_id', 'user_two_id']);
                $table->index(['user_one_id', 'last_message_at']);
                $table->index(['user_two_id', 'last_message_at']);
            });
        }

        if (! Schema::hasTable('chat_messages')) {
            Schema::create('chat_messages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('conversation_id')->constrained('chat_conversations')->cascadeOnDelete();
                $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('reply_to_id')->nullable()->constrained('chat_messages')->nullOnDelete();
                $table->text('body')->nullable();
                $table->string('attachment_path', 255)->nullable();
                $table->string('attachment_name', 255)->nullable();
                $table->string('attachment_mime', 100)->nullable();
                $table->unsignedInteger('attachment_size')->nullable();
                $table->timestamp('attachment_expires_at')->nullable()->index();
                $table->timestamp('attachment_expired_at')->nullable();
                $table->softDeletes();
                $table->timestamps();

                $table->index(['conversation_id', 'id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_conversations');
    }
};
