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
        if (! Schema::hasTable('user_chat_keys')) {
            Schema::create('user_chat_keys', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->text('public_key_jwk');
                $table->text('encrypted_private_key');
                $table->string('key_salt', 64);
                $table->string('key_iv', 64);
                $table->unsignedInteger('key_version')->default(1);
                $table->string('fingerprint', 64);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('chat_messages')) {
            Schema::table('chat_messages', function (Blueprint $table): void {
                if (! Schema::hasColumn('chat_messages', 'is_encrypted')) {
                    $table->boolean('is_encrypted')->default(false)->after('body');
                }
                if (! Schema::hasColumn('chat_messages', 'encryption_iv')) {
                    $table->string('encryption_iv', 64)->nullable()->after('is_encrypted');
                }
                if (! Schema::hasColumn('chat_messages', 'encryption_version')) {
                    $table->unsignedSmallInteger('encryption_version')->nullable()->after('encryption_iv');
                }
                if (! Schema::hasColumn('chat_messages', 'sender_key_version')) {
                    $table->unsignedInteger('sender_key_version')->nullable()->after('encryption_version');
                }
                if (! Schema::hasColumn('chat_messages', 'recipient_key_version')) {
                    $table->unsignedInteger('recipient_key_version')->nullable()->after('sender_key_version');
                }
                if (! Schema::hasColumn('chat_messages', 'attachment_encrypted')) {
                    $table->boolean('attachment_encrypted')->default(false)->after('attachment_size');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('chat_messages')) {
            Schema::table('chat_messages', function (Blueprint $table): void {
                $columns = array_values(array_filter([
                    'is_encrypted',
                    'encryption_iv',
                    'encryption_version',
                    'sender_key_version',
                    'recipient_key_version',
                    'attachment_encrypted',
                ], static fn (string $column): bool => Schema::hasColumn('chat_messages', $column)));

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }

        Schema::dropIfExists('user_chat_keys');
    }
};
