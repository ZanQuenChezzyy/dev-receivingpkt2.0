<?php

use App\Livewire\InternalChat\ChatDrawer;
use App\Livewire\InternalChat\ChatTopbarButton;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use App\Services\InternalChatService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    Cache::flush();
    Storage::fake('local');

    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('npk')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('avatar_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('permissions')) {
        (include database_path('migrations/2026_05_15_101350_create_permission_tables.php'))->up();
    }

    (include database_path('migrations/2026_12_21_200928_create_internal_chat_tables.php'))->up();

    ChatMessage::withTrashed()->forceDelete();
    ChatConversation::query()->delete();
    User::query()->delete();
});

function createChatUser(string $name, string $email, bool $isActive = true): User
{
    return User::query()->create([
        'name' => $name,
        'email' => $email,
        'password' => bcrypt('password'),
        'is_active' => $isActive,
    ]);
}

it('creates a single canonical 1-on-1 conversation in either direction and rejects self-chat', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice', 'alice@example.test');
    $bob = createChatUser('Bob', 'bob@example.test');

    $first = $service->findOrCreateDirectConversation($alice, $bob);
    $second = $service->findOrCreateDirectConversation($bob, $alice);

    expect($first->id)->toBe($second->id)
        ->and($first->user_one_id)->toBe(min($alice->id, $bob->id))
        ->and($first->user_two_id)->toBe(max($alice->id, $bob->id))
        ->and(ChatConversation::query()->count())->toBe(1);

    expect(fn () => $service->findOrCreateDirectConversation($alice, $alice))
        ->toThrow(InvalidArgumentException::class);

    $inactive = createChatUser('Inactive', 'inactive@example.test', isActive: false);
    expect(fn () => $service->findOrCreateDirectConversation($alice, $inactive))
        ->toThrow(InvalidArgumentException::class);
});

it('tracks unread count, reply quotes, and read receipts accurately', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice', 'alice@example.test');
    $bob = createChatUser('Bob', 'bob@example.test');

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);
    $msg1 = $service->sendMessage($conversation, $alice, 'Halo Bob, apakah PO 530001 sudah masuk?');
    $msg2 = $service->sendMessage($conversation, $alice, 'Tolong dicek ya.', replyToId: $msg1->id);

    expect($msg2->reply_to_id)->toBe($msg1->id)
        ->and($service->getTotalUnreadCount($alice))->toBe(0)
        ->and($service->getTotalUnreadCount($bob))->toBe(2);

    $service->markAsRead($conversation->fresh(), $bob);

    expect($service->getTotalUnreadCount($bob))->toBe(0)
        ->and($conversation->fresh()->otherLastReadMessageIdFor($alice->id))->toBe($msg2->id);
});

it('stores private attachments with 30-minute expiry and enforces participant authorization', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice', 'alice@example.test');
    $bob = createChatUser('Bob', 'bob@example.test');
    $charlie = createChatUser('Charlie', 'charlie@example.test');

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);
    $file = UploadedFile::fake()->create('slip-grs.pdf', 120, 'application/pdf');

    $message = $service->sendMessage($conversation, $alice, 'Terlampir slip GRS', $file);

    expect($message->attachment_path)->not->toBeNull()
        ->and($message->attachment_expires_at)->not->toBeNull()
        ->and((int) round(now()->diffInMinutes($message->attachment_expires_at, false)))->toBeBetween(29, 31)
        ->and(Storage::disk('local')->exists($message->attachment_path))->toBeTrue();

    // Kedua peserta bisa mengunduh
    $this->actingAs($alice)
        ->get(route('internal-chat.attachments.show', ['message' => $message->id]))
        ->assertOk();

    $this->actingAs($bob)
        ->get(route('internal-chat.attachments.show', ['message' => $message->id, 'download' => 1]))
        ->assertOk();

    // Pengguna lain di luar percakapan ditolak 403
    $this->actingAs($charlie)
        ->get(route('internal-chat.attachments.show', ['message' => $message->id]))
        ->assertForbidden();
});

it('auto-expires and deletes attachment files after 30 minutes via controller and artisan command', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice', 'alice@example.test');
    $bob = createChatUser('Bob', 'bob@example.test');

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);

    $oldFile = UploadedFile::fake()->create('dokumen-lama.pdf', 80, 'application/pdf');
    $oldMessage = $service->sendMessage($conversation, $alice, 'File lama', $oldFile);
    $oldPath = $oldMessage->attachment_path;

    $this->travel(20)->minutes();

    $freshFile = UploadedFile::fake()->create('dokumen-baru.pdf', 80, 'application/pdf');
    $freshMessage = $service->sendMessage($conversation, $bob, 'File baru', $freshFile);
    $freshPath = $freshMessage->attachment_path;

    // Setelah +11 menit lagi: oldMessage = 31 menit (expired), freshMessage = 11 menit (masih aktif)
    $this->travel(11)->minutes();

    expect(Storage::disk('local')->exists($oldPath))->toBeTrue()
        ->and(Storage::disk('local')->exists($freshPath))->toBeTrue();

    // Menjalankan command terjadwal
    $this->artisan('chat:prune-attachments')
        ->assertSuccessful();

    $oldMessage->refresh();
    $freshMessage->refresh();

    expect(Storage::disk('local')->exists($oldPath))->toBeFalse()
        ->and($oldMessage->attachment_path)->toBeNull()
        ->and($oldMessage->attachment_expired_at)->not->toBeNull()
        ->and($oldMessage->body)->toBe('File lama')
        ->and($oldMessage->attachment_name)->toBe('dokumen-lama.pdf')
        ->and(Storage::disk('local')->exists($freshPath))->toBeTrue()
        ->and($freshMessage->attachment_path)->toBe($freshPath)
        ->and($freshMessage->attachment_expired_at)->toBeNull();

    // Akses HTTP ke file yang sudah kedaluwarsa mengembalikan 410 Gone
    $this->actingAs($bob)
        ->get(route('internal-chat.attachments.show', ['message' => $oldMessage->id]))
        ->assertStatus(410);

    // Fallback controller: bila file belum sempat diprune cron saat lewat 30 menit, langsung hapus & return 410
    $this->travel(25)->minutes();
    $this->actingAs($alice)
        ->get(route('internal-chat.attachments.show', ['message' => $freshMessage->id]))
        ->assertStatus(410);

    expect(Storage::disk('local')->exists($freshPath))->toBeFalse()
        ->and($freshMessage->fresh()->attachment_path)->toBeNull()
        ->and($freshMessage->fresh()->attachment_expired_at)->not->toBeNull();
});

it('only allows sender to delete their own message and removes its attachment immediately', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice', 'alice@example.test');
    $bob = createChatUser('Bob', 'bob@example.test');

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);
    $file = UploadedFile::fake()->create('sementara.pdf', 50, 'application/pdf');
    $message = $service->sendMessage($conversation, $alice, 'Akan dihapus', $file);
    $storedPath = $message->attachment_path;

    expect(fn () => $service->deleteMessage($message, $bob))
        ->toThrow(AuthorizationException::class);

    $service->deleteMessage($message, $alice);

    expect($message->fresh()->trashed())->toBeTrue()
        ->and(Storage::disk('local')->exists($storedPath))->toBeFalse();
});

it('opens 1-on-1 chat drawer, sends a message, and reflects unread count on topbar button', function (): void {
    $alice = createChatUser('Alice Sender', 'alice@example.test');
    $bob = createChatUser('Bob Receiver', 'bob@example.test');

    $this->actingAs($alice);

    Livewire::test(ChatDrawer::class)
        ->call('openChat', $bob->id)
        ->assertSet('isOpen', true)
        ->assertSee('Bob Receiver')
        ->set('messageBody', 'Halo Bob, koordinasi penerimaan PO ya.')
        ->call('sendMessage')
        ->assertHasNoErrors()
        ->assertSee('Halo Bob, koordinasi penerimaan PO ya.');

    $this->actingAs($bob);

    Livewire::test(ChatTopbarButton::class)
        ->assertSet('unreadCount', 1)
        ->assertSee('1');

    Livewire::test(ChatDrawer::class)
        ->call('openChat', $alice->id)
        ->assertSee('Halo Bob, koordinasi penerimaan PO ya.');

    Livewire::test(ChatTopbarButton::class)
        ->assertSet('unreadCount', 0);
});

it('shows live typing indicator to counterpart and clears it automatically after sending a message', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice Typing', 'alice@example.test');
    $bob = createChatUser('Bob Watcher', 'bob@example.test');

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);

    // Alice mulai mengetik melalui komponen Livewire ChatDrawer
    $this->actingAs($alice);
    $aliceDrawer = Livewire::test(ChatDrawer::class)
        ->call('openChat', $bob->id)
        ->call('notifyTyping');

    expect($service->isTyping($conversation, $alice->id))->toBeTrue();

    // Bob melihat indikator "Sedang mengetik" dan bubble "mengetik..."
    $this->actingAs($bob);
    $bobDrawer = Livewire::test(ChatDrawer::class)
        ->call('openChat', $alice->id)
        ->assertSee('Sedang mengetik')
        ->assertSee('mengetik...');

    // Setelah Alice mengirim pesan, indikator mengetik otomatis hilang
    $this->actingAs($alice);
    $aliceDrawer
        ->set('messageBody', 'Ini pesan dari Alice.')
        ->call('sendMessage')
        ->assertHasNoErrors();

    expect($service->isTyping($conversation, $alice->id))->toBeFalse();

    $this->actingAs($bob);
    $bobDrawer
        ->call('pollActive')
        ->assertDontSee('Sedang mengetik')
        ->assertSee('Ini pesan dari Alice.');
});
