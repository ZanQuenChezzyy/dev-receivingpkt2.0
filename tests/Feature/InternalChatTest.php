<?php

use App\Livewire\InternalChat\ChatDrawer;
use App\Livewire\InternalChat\ChatTopbarButton;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use App\Models\UserChatKey;
use App\Services\InternalChatService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Spatie\Permission\Models\Role;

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
            $table->string('developer_badge_style')->nullable();
            $table->boolean('has_exclusive_badge')->nullable();
            $table->json('unlocked_exclusive_badges')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('permissions')) {
        (include database_path('migrations/2026_05_15_101350_create_permission_tables.php'))->up();
    }

    (include database_path('migrations/2026_12_21_200928_create_internal_chat_tables.php'))->up();
    (include database_path('migrations/2026_12_21_212547_create_internal_chat_e2ee_tables_and_columns.php'))->up();

    ChatMessage::withTrashed()->forceDelete();
    ChatConversation::query()->delete();
    UserChatKey::query()->delete();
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

it('serves PDF attachments inline for preview and as download when requested', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice', 'alice@example.test');
    $bob = createChatUser('Bob', 'bob@example.test');

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);
    $file = UploadedFile::fake()->create('lampiran-po.pdf', 60, 'application/pdf');
    $message = $service->sendMessage($conversation, $alice, 'Cek PDF ini', $file);

    $inlineResponse = $this->actingAs($bob)
        ->get(route('internal-chat.attachments.show', ['message' => $message->id]));

    $inlineResponse->assertOk();
    expect((string) $inlineResponse->headers->get('Content-Type'))->toContain('application/pdf')
        ->and((string) $inlineResponse->headers->get('Content-Disposition'))->toStartWith('inline');

    $downloadResponse = $this->actingAs($bob)
        ->get(route('internal-chat.attachments.show', ['message' => $message->id, 'download' => 1]));

    $downloadResponse->assertOk();
    expect((string) $downloadResponse->headers->get('Content-Disposition'))->toStartWith('attachment');

    // PDF bukan spreadsheet sehingga endpoint preview JSON mengembalikan 422
    $this->actingAs($bob)
        ->getJson(route('internal-chat.attachments.preview', ['message' => $message->id]))
        ->assertStatus(422);
});

it('returns multi-sheet XLSX preview JSON with authorization and 30-minute expiry enforcement', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice', 'alice@example.test');
    $bob = createChatUser('Bob', 'bob@example.test');
    $charlie = createChatUser('Charlie', 'charlie@example.test');

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);

    $tempPath = tempnam(sys_get_temp_dir(), 'chat-xlsx-');
    $xlsxPath = $tempPath.'.xlsx';
    @rename($tempPath, $xlsxPath);

    try {
        $writer = new XlsxWriter;
        $writer->openToFile($xlsxPath);
        $sheetOne = $writer->getCurrentSheet();
        $sheetOne->setName('Ringkasan PO');
        $writer->addRow(Row::fromValues(['Nomor PO', 'Material', 'Qty']));
        $writer->addRow(Row::fromValues(['5300067233', 'Bearing 6205', 4]));

        $sheetTwo = $writer->addNewSheetAndMakeItCurrent();
        $sheetTwo->setName('Catatan');
        $writer->addRow(Row::fromValues(['Status', 'Keterangan']));
        $writer->addRow(Row::fromValues(['OK', 'Siap kirim']));
        $writer->close();

        $uploaded = new UploadedFile(
            $xlsxPath,
            'rekap-po.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );

        $message = $service->sendMessage($conversation, $alice, 'Rekap PO terbaru', $uploaded);

        $response = $this->actingAs($bob)
            ->getJson(route('internal-chat.attachments.preview', ['message' => $message->id]));

        $response->assertOk()
            ->assertJsonPath('file_name', 'rekap-po.xlsx')
            ->assertJsonPath('extension', 'xlsx')
            ->assertJsonPath('sheets.0.name', 'Ringkasan PO')
            ->assertJsonPath('sheets.0.rows.0.0', 'Nomor PO')
            ->assertJsonPath('sheets.0.rows.1.1', 'Bearing 6205')
            ->assertJsonPath('sheets.0.rows.1.2', '4')
            ->assertJsonPath('sheets.1.name', 'Catatan')
            ->assertJsonPath('sheets.1.rows.1.1', 'Siap kirim');

        // Non-peserta ditolak 403
        $this->actingAs($charlie)
            ->getJson(route('internal-chat.attachments.preview', ['message' => $message->id]))
            ->assertForbidden();

        // Setelah lewat 30 menit -> 410 Gone
        $this->travel(31)->minutes();
        $this->actingAs($bob)
            ->getJson(route('internal-chat.attachments.preview', ['message' => $message->id]))
            ->assertStatus(410);
    } finally {
        @unlink($xlsxPath);
    }
});

it('detects semicolon delimiter when previewing CSV attachments', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice', 'alice@example.test');
    $bob = createChatUser('Bob', 'bob@example.test');

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);
    $csvContent = "Kode;Nama Material;Qty\n6000007;Seal Kit;12\n";
    $file = UploadedFile::fake()->createWithContent('stok-gudang.csv', $csvContent);

    $message = $service->sendMessage($conversation, $alice, 'Data stok CSV', $file);

    $this->actingAs($bob)
        ->getJson(route('internal-chat.attachments.preview', ['message' => $message->id]))
        ->assertOk()
        ->assertJsonPath('extension', 'csv')
        ->assertJsonPath('sheets.0.rows.0.0', 'Kode')
        ->assertJsonPath('sheets.0.rows.0.1', 'Nama Material')
        ->assertJsonPath('sheets.0.rows.1.0', '6000007')
        ->assertJsonPath('sheets.0.rows.1.2', '12');
});

it('renders inline preview triggers in ChatDrawer for image, PDF, and XLSX attachments', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice', 'alice@example.test');
    $bob = createChatUser('Bob', 'bob@example.test');

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);

    $service->sendMessage($conversation, $alice, 'Foto', UploadedFile::fake()->image('bukti-fisik.png'));
    $service->sendMessage($conversation, $alice, 'PDF', UploadedFile::fake()->create('slip.pdf', 50, 'application/pdf'));
    $service->sendMessage($conversation, $alice, 'Excel', UploadedFile::fake()->create('daftar.xlsx', 50, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'));

    $this->actingAs($bob);

    Livewire::test(ChatDrawer::class)
        ->call('openChat', $alice->id)
        ->assertSee('bukti-fisik.png')
        ->assertSee('Klik untuk lihat PDF')
        ->assertSee('Klik untuk pratinjau tabel')
        ->assertSee('data-preview=', false);
});

it('renders full internal chat motion hooks on ChatDrawer and ChatTopbarButton', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice Motion', 'alice-motion@example.test');
    $bob = createChatUser('Bob Motion', 'bob-motion@example.test');

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);
    $service->sendMessage($conversation, $alice, 'Tes motion lengkap');

    $this->actingAs($bob);

    Livewire::test(ChatTopbarButton::class)
        ->assertSet('unreadCount', 1)
        ->assertSee('pkt-chat-icon-nudge', false)
        ->assertSee('pkt-chat-badge-halo', false)
        ->assertSee('pkt-chat-badge-pop', false);

    Livewire::test(ChatDrawer::class)
        ->call('openChat', $alice->id)
        ->assertSee('pkt-chat-room-enter', false)
        ->assertSee('pkt-chat-dropzone-in', false)
        ->assertSee('pkt-chat-pending-pulse', false)
        ->assertSee('pkt-chat-plane-fly', false)
        ->assertSee('pkt-chat-date-pill-in', false)
        ->assertSee('pkt-chat-list-item-in', false)
        ->assertSee('pkt-chat-active-bar-in', false)
        ->assertSee('Gulir ke pesan terbaru', false)
        ->assertSee('Lepaskan file di sini untuk melampirkan', false);
});

it('reads metadata before moving Livewire TemporaryUploadedFile so UnableToRetrieveMetadata never occurs', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice Tmp', 'alice-tmp@example.test');
    $bob = createChatUser('Bob Tmp', 'bob-tmp@example.test');

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);

    $pdfContent = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n%%EOF\n";
    $tmpName = 'temp-slip-grs.pdf';
    $tmpPath = 'livewire-tmp/'.$tmpName;
    Storage::disk('local')->put($tmpPath, $pdfContent);
    Storage::disk('local')->put($tmpPath.'.json', json_encode([
        'name' => 'slip-grs-asli.pdf',
        'type' => 'application/pdf',
        'size' => strlen($pdfContent),
        'hash' => 'testhash123',
    ]));

    $tempFile = new TemporaryUploadedFile($tmpName, 'local');

    $message = $service->sendMessage($conversation, $alice, 'Kirim PDF via temp file', $tempFile);

    expect($message->attachment_name)->toBe('slip-grs-asli.pdf')
        ->and($message->attachment_size)->toBe(strlen($pdfContent))
        ->and($message->attachment_mime)->toBe('application/pdf')
        ->and(Storage::disk('local')->exists($message->attachment_path))->toBeTrue()
        ->and(Storage::disk('local')->exists($tmpPath))->toBeFalse();
});

it('gracefully clears a stale missing TemporaryUploadedFile during polling and rendering', function (): void {
    $alice = createChatUser('Alice Stale', 'alice-stale@example.test');
    $bob = createChatUser('Bob Stale', 'bob-stale@example.test');

    $this->actingAs($alice);

    $tmpName = 'hilang-12345.pdf';
    $tmpPath = 'livewire-tmp/'.$tmpName;
    Storage::disk('local')->put($tmpPath, '%PDF-1.4');
    Storage::disk('local')->put($tmpPath.'.json', json_encode([
        'name' => 'hilang-asli.pdf',
        'type' => 'application/pdf',
        'size' => 8,
        'hash' => 'stalehash',
    ]));

    $staleTempFile = new TemporaryUploadedFile($tmpName, 'local');

    $drawer = new ChatDrawer;
    $drawer->isOpen = true;
    $drawer->attachment = $staleTempFile;

    // Simulasi file sementara sudah dipindahkan atau dihapus saat polling berlangsung
    Storage::disk('local')->delete($tmpPath);

    $drawer->pollActive();
    expect($drawer->attachment)->toBeNull();

    // Render ulang dengan file sementara hilang tetap tidak melempar UnableToRetrieveMetadata
    $drawer->attachment = $staleTempFile;
    $view = $drawer->render();
    expect($drawer->attachment)->toBeNull()
        ->and($view->getData()['pendingAttachment'])->toBeNull();
});

it('returns read-only DOCX preview JSON with authorization and 30-minute expiry enforcement', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice Docx', 'alice-docx@example.test');
    $bob = createChatUser('Bob Docx', 'bob-docx@example.test');
    $charlie = createChatUser('Charlie Docx', 'charlie-docx@example.test');

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);

    $tempPath = tempnam(sys_get_temp_dir(), 'chat-docx-');
    $docxPath = $tempPath.'.docx';
    @rename($tempPath, $docxPath);

    try {
        $documentXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:body>
    <w:p>
      <w:pPr><w:pStyle w:val="Heading1"/></w:pPr>
      <w:r><w:t>Berita Acara Penerimaan</w:t></w:r>
    </w:p>
    <w:p>
      <w:r><w:t>Material telah diterima dengan kondisi baik.</w:t></w:r>
    </w:p>
    <w:p>
      <w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="1"/></w:numPr></w:pPr>
      <w:r><w:t>Item sesuai dokumen PO</w:t></w:r>
    </w:p>
    <w:tbl>
      <w:tr>
        <w:tc><w:p><w:r><w:t>PO</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>Qty</w:t></w:r></w:p></w:tc>
      </w:tr>
      <w:tr>
        <w:tc><w:p><w:r><w:t>5300067233</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>4 EA</w:t></w:r></w:p></w:tc>
      </w:tr>
    </w:tbl>
  </w:body>
</w:document>
XML;

        $zip = new ZipArchive;
        expect($zip->open($docxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();
        $zip->addFromString('word/document.xml', $documentXml);
        $zip->close();

        $uploaded = new UploadedFile(
            $docxPath,
            'berita-acara.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true,
        );

        $message = $service->sendMessage($conversation, $alice, 'Dokumen Word terbaru', $uploaded);

        $this->actingAs($bob)
            ->getJson(route('internal-chat.attachments.preview', ['message' => $message->id]))
            ->assertOk()
            ->assertJsonPath('kind', 'docx')
            ->assertJsonPath('file_name', 'berita-acara.docx')
            ->assertJsonPath('extension', 'docx')
            ->assertJsonPath('blocks.0.type', 'heading')
            ->assertJsonPath('blocks.0.level', 1)
            ->assertJsonPath('blocks.0.text', 'Berita Acara Penerimaan')
            ->assertJsonPath('blocks.1.type', 'paragraph')
            ->assertJsonPath('blocks.1.text', 'Material telah diterima dengan kondisi baik.')
            ->assertJsonPath('blocks.2.type', 'list_item')
            ->assertJsonPath('blocks.2.text', 'Item sesuai dokumen PO')
            ->assertJsonPath('blocks.3.type', 'table')
            ->assertJsonPath('blocks.3.rows.1.0', '5300067233')
            ->assertJsonPath('blocks.3.rows.1.1', '4 EA');

        $this->actingAs($charlie)
            ->getJson(route('internal-chat.attachments.preview', ['message' => $message->id]))
            ->assertForbidden();

        // Trigger preview muncul di ChatDrawer
        $this->actingAs($bob);
        Livewire::test(ChatDrawer::class)
            ->call('openChat', $alice->id)
            ->assertSee('berita-acara.docx')
            ->assertSee('Klik untuk lihat dokumen')
            ->assertSee('data-preview=', false);

        $this->travel(31)->minutes();
        $this->actingAs($bob)
            ->getJson(route('internal-chat.attachments.preview', ['message' => $message->id]))
            ->assertStatus(410);
    } finally {
        @unlink($docxPath);
    }
});

it('registers E2EE keypairs, increments key version on reset, and never leaks another user private key backup', function (): void {
    $alice = createChatUser('Alice E2EE', 'alice-e2ee@example.test');
    $bob = createChatUser('Bob E2EE', 'bob-e2ee@example.test');

    $aliceJwk = json_encode(['kty' => 'EC', 'crv' => 'P-256', 'x' => 'alice-x-val', 'y' => 'alice-y-val']);
    $bobJwk = json_encode(['kty' => 'EC', 'crv' => 'P-256', 'x' => 'bob-x-val', 'y' => 'bob-y-val']);

    $this->actingAs($bob);
    $bobDrawer = new ChatDrawer;
    $resBob = $bobDrawer->registerEncryptionKey($bobJwk, 'BOB_SECRET_WRAPPED_PRIVATE_KEY', 'bob-salt', 'bob-iv', 'AAAA-BBBB-CCCC-DDDD');
    expect($resBob['ok'])->toBeTrue()->and($resBob['keyVersion'])->toBe(1);

    $this->actingAs($alice);
    $aliceDrawer = new ChatDrawer;
    $res1 = $aliceDrawer->registerEncryptionKey($aliceJwk, 'ALICE_WRAPPED_V1', 'alice-salt-1', 'alice-iv-1', '1111-2222-3333-4444');
    $res2 = $aliceDrawer->registerEncryptionKey($aliceJwk, 'ALICE_WRAPPED_V2', 'alice-salt-2', 'alice-iv-2', '5555-6666-7777-8888');
    expect($res1['ok'])->toBeTrue()->and($res1['keyVersion'])->toBe(1)
        ->and($res2['ok'])->toBeTrue()->and($res2['keyVersion'])->toBe(2);

    // Saat ChatDrawer dibuka, backup kunci privat Bob tidak pernah bocor dan kunci publik tetap aman di service
    Livewire::test(ChatDrawer::class)
        ->call('openChat', $bob->id)
        ->assertDontSee('BOB_SECRET_WRAPPED_PRIVATE_KEY');

    $bobAutoKey = app(InternalChatService::class)->ensureAutoManagedUserKey($bob);
    $otherChatKey = $bobAutoKey->toPublicPayload();
    expect($bobAutoKey->encrypted_private_key)->toStartWith('PKTK2:')
        ->and($otherChatKey)->toHaveKeys(['public_key_jwk', 'key_version', 'fingerprint'])
        ->and($otherChatKey['fingerprint'])->toBe($bobAutoKey->fingerprint)
        ->and($otherChatKey)->not->toHaveKey('encrypted_private_key')
        ->and($otherChatKey)->not->toHaveKey('key_salt')
        ->and($otherChatKey)->not->toHaveKey('key_iv');
});

it('stores client-encrypted message ciphertext verbatim and encrypts attachments at rest with PKTE1 AES-256-GCM', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice Cipher', 'alice-cipher@example.test');
    $bob = createChatUser('Bob Cipher', 'bob-cipher@example.test');

    $aliceJwk = json_encode(['kty' => 'EC', 'crv' => 'P-256', 'x' => 'ax', 'y' => 'ay']);
    $bobJwk = json_encode(['kty' => 'EC', 'crv' => 'P-256', 'x' => 'bx', 'y' => 'by']);
    $service->upsertUserKey($alice, $aliceJwk, 'alice-enc', 'asalt', 'aiv', '1111-1111-1111-1111');
    $service->upsertUserKey($bob, $bobJwk, 'bob-enc', 'bsalt', 'biv', '2222-2222-2222-2222');

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);

    // ChatDrawer mengirim pesan langsung sebagai teks biasa tanpa overhead enkripsi browser
    $this->actingAs($alice);
    $fakeCipher = base64_encode('ciphertext-rahasia-xyz');
    $fakeIv = base64_encode(random_bytes(12));
    Livewire::test(ChatDrawer::class)
        ->call('openChat', $bob->id)
        ->call('sendMessage', 'Pesan teks langsung')
        ->assertHasNoErrors();

    $plainMsg = ChatMessage::query()->latest('id')->firstOrFail();
    expect($plainMsg->is_encrypted)->toBeFalse()
        ->and($plainMsg->body)->toBe('Pesan teks langsung');

    // Service backend tetap dapat menyimpan ciphertext terenkripsi bila dipanggil langsung
    $msg = $service->sendMessage($conversation, $alice, $fakeCipher, null, null, [
        'iv' => $fakeIv,
        'version' => 1,
        'sender_key_version' => 1,
        'recipient_key_version' => 1,
    ]);
    expect($msg->is_encrypted)->toBeTrue()
        ->and($msg->body)->toBe($fakeCipher)
        ->and($msg->encryption_iv)->toBe($fakeIv)
        ->and($msg->encryption_version)->toBe(1)
        ->and($msg->sender_key_version)->toBe(1)
        ->and($msg->recipient_key_version)->toBe(1);

    // Kirim lampiran CSV dan pastikan file di disk terenkripsi AES-256-GCM (diawali PKTE1) tanpa plaintext
    $csvContent = "PO;Material;Rahasia\n5300099999;Valve Khusus;RAHASIA-123\n";
    $csvFile = UploadedFile::fake()->createWithContent('rahasia.csv', $csvContent);
    $attMsg = $service->sendMessage($conversation, $alice, $fakeCipher, $csvFile, null, [
        'iv' => $fakeIv,
        'version' => 1,
        'sender_key_version' => 1,
        'recipient_key_version' => 1,
    ]);

    expect($attMsg->attachment_encrypted)->toBeTrue();
    $rawDiskContents = (string) Storage::disk('local')->get($attMsg->attachment_path);
    expect($rawDiskContents)->toStartWith('PKTE1')
        ->and($rawDiskContents)->not->toContain('RAHASIA-123')
        ->and($rawDiskContents)->not->toContain('Valve Khusus');

    // Controller show() dan preview() tetap mengembalikan isi terdekripsi utuh bagi peserta
    $downloadResp = $this->actingAs($bob)
        ->get(route('internal-chat.attachments.show', ['message' => $attMsg->id, 'download' => 1]))
        ->assertOk();
    expect($downloadResp->getContent())->toBe($csvContent);

    $this->actingAs($bob)
        ->getJson(route('internal-chat.attachments.preview', ['message' => $attMsg->id]))
        ->assertOk()
        ->assertJsonPath('kind', 'spreadsheet')
        ->assertJsonPath('sheets.0.rows.1.2', 'RAHASIA-123');
});

it('renders strict OOXML DOCX with sdt, textbox, merged table, header, embedded image, and escapes XSS', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice Strict', 'alice-strict@example.test');
    $bob = createChatUser('Bob Strict', 'bob-strict@example.test');
    $conversation = $service->findOrCreateDirectConversation($alice, $bob);

    $tempPath = tempnam(sys_get_temp_dir(), 'chat-strict-docx-');
    $docxPath = $tempPath.'.docx';
    @rename($tempPath, $docxPath);

    // 1x1 transparent PNG
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

    try {
        $relsRoot = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://purl.oclc.org/ooxml/officeDocument/relationships/officeDocument" Target="word/document2.xml"/>
</Relationships>
XML;

        $docRels = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rIdImg" Type="http://purl.oclc.org/ooxml/officeDocument/relationships/image" Target="media/logo.png"/>
  <Relationship Id="rIdHdr" Type="http://purl.oclc.org/ooxml/officeDocument/relationships/header" Target="header1.xml"/>
</Relationships>
XML;

        $headerXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<w:hdr xmlns:w="http://purl.oclc.org/ooxml/wordprocessingml/main">
  <w:p><w:r><w:t>PT Pupuk Kalimantan Timur — Header Resmi</w:t></w:r></w:p>
</w:hdr>
XML;

        $strictDocXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<w:document
  xmlns:w="http://purl.oclc.org/ooxml/wordprocessingml/main"
  xmlns:r="http://purl.oclc.org/ooxml/officeDocument/relationships"
  xmlns:a="http://purl.oclc.org/ooxml/drawingml/main"
  xmlns:wp="http://purl.oclc.org/ooxml/drawingml/wordprocessingDrawing"
  xmlns:pic="http://purl.oclc.org/ooxml/drawingml/picture">
  <w:body>
    <w:sdt>
      <w:sdtContent>
        <w:p>
          <w:pPr><w:jc w:val="center"/></w:pPr>
          <w:r>
            <w:rPr><w:b/><w:color w:val="0054A6"/></w:rPr>
            <w:t>Judul Dari Content Control</w:t>
          </w:r>
        </w:p>
      </w:sdtContent>
    </w:sdt>
    <w:p>
      <w:r>
        <w:drawing>
          <wp:inline><wp:extent cx="952500" cy="476250"/>
            <a:graphic><a:graphicData><pic:pic><pic:blipFill><a:blip r:embed="rIdImg"/></pic:blipFill></pic:pic></a:graphicData></a:graphic>
          </wp:inline>
        </w:drawing>
      </w:r>
      <w:r>
        <w:t>&lt;script&gt;alert(1)&lt;/script&gt;</w:t>
      </w:r>
    </w:p>
    <w:p>
      <w:r>
        <w:drawing>
          <w:txbxContent>
            <w:p><w:r><w:t>Isi Kotak Teks Rahasia</w:t></w:r></w:p>
          </w:txbxContent>
        </w:drawing>
      </w:r>
    </w:p>
    <w:tbl>
      <w:tr>
        <w:tc><w:tcPr><w:gridSpan w:val="2"/></w:tcPr><w:p><w:r><w:t>Header Gabungan</w:t></w:r></w:p></w:tc>
      </w:tr>
      <w:tr>
        <w:tc><w:tcPr><w:vMerge w:val="restart"/></w:tcPr><w:p><w:r><w:t>Grup A</w:t></w:r></w:p></w:tc>
        <w:tc><w:p><w:r><w:t>Item 1</w:t></w:r></w:p></w:tc>
      </w:tr>
      <w:tr>
        <w:tc><w:tcPr><w:vMerge/></w:tcPr><w:p/></w:tc>
        <w:tc><w:p><w:r><w:t>Item 2</w:t></w:r></w:p></w:tc>
      </w:tr>
    </w:tbl>
    <w:sectPr>
      <w:headerReference w:type="default" r:id="rIdHdr"/>
    </w:sectPr>
  </w:body>
</w:document>
XML;

        $zip = new ZipArchive;
        expect($zip->open($docxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();
        $zip->addFromString('_rels/.rels', $relsRoot);
        $zip->addFromString('word/_rels/document2.xml.rels', $docRels);
        $zip->addFromString('word/header1.xml', $headerXml);
        $zip->addFromString('word/media/logo.png', $pngBytes);
        $zip->addFromString('word/document2.xml', $strictDocXml);
        $zip->close();

        $uploaded = new UploadedFile(
            $docxPath,
            'dokumen-strict.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true,
        );

        $message = $service->sendMessage($conversation, $alice, 'Strict OOXML', $uploaded);

        $response = $this->actingAs($bob)
            ->getJson(route('internal-chat.attachments.preview', ['message' => $message->id]))
            ->assertOk()
            ->assertJsonPath('kind', 'docx')
            ->assertJsonPath('has_content', true);

        $html = (string) $response->json('html');
        expect($html)->toContain('Header Resmi')
            ->and($html)->toContain('Judul Dari Content Control')
            ->and($html)->toContain('color:#0054a6')
            ->and($html)->toContain('data:image/png;base64,')
            ->and($html)->toContain('Isi Kotak Teks Rahasia')
            ->and($html)->toContain('colspan="2"')
            ->and($html)->toContain('rowspan="2"')
            ->and($html)->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
            ->and($html)->not->toContain('<script>alert(1)</script>');
    } finally {
        @unlink($docxPath);
    }
});

it('renders image-only DOCX via embedded media and fallback without claiming empty document', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice ImgDocx', 'alice-imgdocx@example.test');
    $bob = createChatUser('Bob ImgDocx', 'bob-imgdocx@example.test');
    $conversation = $service->findOrCreateDirectConversation($alice, $bob);

    $tempPath = tempnam(sys_get_temp_dir(), 'chat-imgonly-docx-');
    $docxPath = $tempPath.'.docx';
    @rename($tempPath, $docxPath);

    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

    try {
        $docXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:body>
    <w:p/>
  </w:body>
</w:document>
XML;

        $zip = new ZipArchive;
        expect($zip->open($docxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();
        $zip->addFromString('word/document.xml', $docXml);
        $zip->addFromString('word/media/scan.png', $pngBytes);
        $zip->close();

        $uploaded = new UploadedFile(
            $docxPath,
            'scan-do.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true,
        );

        $message = $service->sendMessage($conversation, $alice, 'Scan DO', $uploaded);

        $response = $this->actingAs($bob)
            ->getJson(route('internal-chat.attachments.preview', ['message' => $message->id]))
            ->assertOk()
            ->assertJsonPath('kind', 'docx')
            ->assertJsonPath('has_content', true);

        expect((string) $response->json('html'))->toContain('<img src="data:image/png;base64,');
    } finally {
        @unlink($docxPath);
    }
});

it('renders ChatDrawer with a single root div element so Livewire listeners always mount cleanly', function (): void {
    $alice = createChatUser('Alice Root', 'alice-root@example.test');
    $bob = createChatUser('Bob Root', 'bob-root@example.test');

    $this->actingAs($alice);

    $closedComponent = Livewire::test(ChatDrawer::class);
    $closedHtml = ltrim($closedComponent->html());
    expect($closedHtml)->toStartWith('<div')
        ->and($closedHtml)->not->toStartWith('<script');

    $openComponent = Livewire::test(ChatDrawer::class)->call('openChat', $bob->id);
    $openHtml = ltrim($openComponent->html());
    expect($openHtml)->toStartWith('<div')
        ->and($openHtml)->not->toStartWith('<script');
});

it('auto-provisions ECDH P-256 keys via service and serves own key safely via /internal-chat/e2ee/my-key while ChatDrawer opens instantly without E2EE blockers', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice Auto', 'alice-auto@example.test');
    $bob = createChatUser('Bob Auto', 'bob-auto@example.test');

    expect(UserChatKey::query()->count())->toBe(0);

    $this->actingAs($alice);
    Livewire::test(ChatDrawer::class)
        ->call('openChat', $bob->id)
        ->assertDontSee('Atur PIN Enkripsi')
        ->assertDontSee('Masukkan PIN Enkripsi')
        ->assertDontSee('Menyiapkan enkripsi otomatis')
        ->assertDontSee('e2ee-script', false)
        ->assertDontSee('syncE2eeState', false);

    // Backend helper & endpoint tetap tersedia dan aman untuk kompatibilitas
    $aliceKey = $service->ensureAutoManagedUserKey($alice);
    $bobKey = $service->ensureAutoManagedUserKey($bob);

    expect($aliceKey->encrypted_private_key)->toStartWith('PKTK2:')
        ->and($bobKey->encrypted_private_key)->toStartWith('PKTK2:')
        ->and($aliceKey->id)->toBe($service->ensureAutoManagedUserKey($alice)->id);

    // Guest ditolak
    auth()->logout();
    $this->getJson(route('internal-chat.e2ee.my-key'))->assertUnauthorized();

    // User login menerima kunci privat miliknya sendiri dengan Cache-Control: private, no-store
    $response = $this->actingAs($alice)
        ->getJson(route('internal-chat.e2ee.my-key'))
        ->assertOk()
        ->assertJsonPath('key_version', $aliceKey->key_version)
        ->assertJsonPath('fingerprint', $aliceKey->fingerprint);

    $privJwk = json_decode((string) $response->json('private_key_jwk'), true);
    expect($privJwk)->toBeArray()
        ->and($privJwk['kty'] ?? null)->toBe('EC')
        ->and($privJwk['crv'] ?? null)->toBe('P-256')
        ->and($privJwk['d'] ?? null)->not->toBeEmpty()
        ->and((string) $response->headers->get('Cache-Control'))->toContain('no-store');
});

it('renders badge-synchronized animated avatars and header role badge inside ChatDrawer', function (): void {
    $role = Role::query()->firstOrCreate([
        'name' => 'Developer',
        'guard_name' => 'web',
    ]);

    $viewer = createChatUser('Viewer Chat', 'viewer-badge@example.test');
    $mythicUser = createChatUser('Mythic Partner', 'mythic-badge@example.test');
    $mythicUser->forceFill([
        'has_exclusive_badge' => true,
        'developer_badge_style' => User::DEVELOPER_BADGE_CRIMSON_ECLIPSE,
    ])->save();
    $mythicUser->assignRole($role);

    $exclusiveUser = createChatUser('Electric Member', 'electric-badge@example.test');
    $exclusiveUser->forceFill([
        'unlocked_exclusive_badges' => [User::DEVELOPER_BADGE_ELECTRIC],
        'developer_badge_style' => User::DEVELOPER_BADGE_ELECTRIC,
    ])->save();

    $classicUser = createChatUser('Classic Cobalt', 'classic-badge@example.test');
    $classicUser->forceFill([
        'developer_badge_style' => User::CLASSIC_BADGE_BLUE,
    ])->save();

    $service = app(InternalChatService::class);
    $conversation = $service->findOrCreateDirectConversation($viewer, $mythicUser);
    $service->sendMessage($conversation, $mythicUser, 'Halo dengan badge crimson');

    $this->actingAs($viewer);

    Livewire::test(ChatDrawer::class)
        ->call('openChat', $mythicUser->id)
        ->assertSee('pkt-chat-avatar-slot', false)
        ->assertSee('pkt-mythic-avatar--crimson_eclipse', false)
        ->assertSee('pkt-dev-avatar-ring--crimson_eclipse', false)
        ->assertSee('pkt-avatar-mythic-fx--crimson_eclipse', false)
        ->assertSee('role="img" aria-label="Mythic Partner"', false)
        ->assertSee('pkt-chat-header-role', false)
        ->assertSee('pkt-dev-badge--crimson_eclipse', false)
        ->assertSee('pkt-dev-avatar-ring--electric', false)
        ->assertSee('ring-[#0054A6]/45', false);
});

it('renders custom delete confirmation modal instead of native wire:confirm alert', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice Delete', 'alice-delete-modal@example.test');
    $bob = createChatUser('Bob Delete', 'bob-delete-modal@example.test');

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);
    $message = $service->sendMessage($conversation, $alice, 'Pesan uji modal hapus');

    $this->actingAs($alice);

    Livewire::test(ChatDrawer::class)
        ->call('openChat', $bob->id)
        ->assertDontSee('wire:confirm', false)
        ->assertSee('promptDeleteMessage('.$message->id.')', false)
        ->assertSee('pkt-chat-scroll', false)
        ->assertSee('overflow-y-hidden', false)
        ->call('promptDeleteMessage', $message->id)
        ->assertSet('confirmDeleteType', 'message')
        ->assertSet('confirmDeleteId', $message->id)
        ->assertSee('role="alertdialog"', false)
        ->assertSee('Hapus pesan ini?')
        ->assertSee('Pesan yang dihapus tidak dapat dikembalikan.')
        ->assertSee('Pesan uji modal hapus')
        ->call('confirmPendingDelete')
        ->assertSet('confirmDeleteType', null)
        ->assertSet('confirmDeleteId', null);

    expect($message->fresh()->trashed())->toBeTrue();
});

it('deletes an entire conversation including replies, soft-deleted messages, and attachments for both participants', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice Clear', 'alice-clear@example.test');
    $bob = createChatUser('Bob Clear', 'bob-clear@example.test');
    $charlie = createChatUser('Charlie Clear', 'charlie-clear@example.test');

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);
    $file = UploadedFile::fake()->create('lampiran-percakapan.pdf', 30, 'application/pdf');
    $firstMsg = $service->sendMessage($conversation, $alice, 'Pesan pertama dengan lampiran', $file);
    $attachmentPath = (string) $firstMsg->attachment_path;
    $replyMsg = $service->sendMessage($conversation, $bob, 'Balasan untuk pesan pertama', null, $firstMsg->id);
    $deletedMsg = $service->sendMessage($conversation, $alice, 'Pesan soft delete');
    $service->deleteMessage($deletedMsg, $alice);
    $service->setTyping($conversation, $bob);

    Storage::disk('local')->assertExists($attachmentPath);

    // Non-peserta ditolak
    expect(fn () => $service->deleteConversation($conversation, $charlie))
        ->toThrow(AuthorizationException::class);

    $deletedCount = $service->deleteConversation($conversation, $alice);

    expect($deletedCount)->toBe(3)
        ->and(ChatMessage::withTrashed()->where('conversation_id', $conversation->id)->count())->toBe(0)
        ->and(ChatConversation::query()->find($conversation->id))->toBeNull()
        ->and($service->listConversationsForUser($alice))->toBeEmpty()
        ->and($service->listConversationsForUser($bob))->toBeEmpty()
        ->and($service->getTotalUnreadCount($alice))->toBe(0)
        ->and($service->getTotalUnreadCount($bob))->toBe(0)
        ->and($service->isTyping($conversation, $bob->id))->toBeFalse();

    Storage::disk('local')->assertMissing($attachmentPath);
});

it('renders delete conversation button and resets both participants active room when deleted', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice ConvDel', 'alice-convdel@example.test');
    $bob = createChatUser('Bob ConvDel', 'bob-convdel@example.test');

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);
    $service->sendMessage($conversation, $alice, 'Halo Bob');

    $this->actingAs($bob);
    $bobDrawer = Livewire::test(ChatDrawer::class)
        ->call('openChat', $alice->id)
        ->assertSet('activeConversationId', $conversation->id);

    $this->actingAs($alice);
    Livewire::test(ChatDrawer::class)
        ->call('openChat', $bob->id)
        ->assertDontSee('wire:confirm', false)
        ->assertSee('promptDeleteConversation('.$conversation->id.')', false)
        ->call('promptDeleteConversation', $conversation->id)
        ->assertSet('confirmDeleteType', 'conversation')
        ->assertSet('confirmDeleteId', $conversation->id)
        ->assertSee('Hapus seluruh percakapan?', false)
        ->assertSee('Bob ConvDel', false)
        ->assertSee('Hapus Semua', false)
        ->call('confirmPendingDelete')
        ->assertSet('confirmDeleteType', null)
        ->assertSet('confirmDeleteId', null)
        ->assertSet('activeConversationId', null)
        ->assertSet('replyToMessageId', null)
        ->assertSet('lastSeenMessageId', 0);

    expect(ChatConversation::query()->count())->toBe(0)
        ->and(ChatMessage::withTrashed()->count())->toBe(0);

    $this->actingAs($bob);
    $bobDrawer->call('pollActive')
        ->assertSet('activeConversationId', null)
        ->assertSet('replyToMessageId', null)
        ->assertSet('lastSeenMessageId', 0);
});

it('optimizes typing responsiveness by removing client E2EE, batching online presence, and skipping idle poll renders', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice Fast', 'alice-fast@example.test');
    $bob = createChatUser('Bob Fast', 'bob-fast@example.test');
    $charlie = createChatUser('Charlie Offline', 'charlie-fast@example.test');

    Cache::put('user-is-online-'.$bob->id, true, now()->addMinutes(5));

    $onlineMap = $service->resolveOnlineUserMap([$alice->id, $bob->id, $charlie->id], (int) $alice->id);
    expect($onlineMap)->toHaveKey($alice->id)
        ->and($onlineMap)->toHaveKey($bob->id)
        ->and($onlineMap)->not->toHaveKey($charlie->id);

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);

    $this->actingAs($alice);
    $drawer = Livewire::test(ChatDrawer::class)
        ->call('openChat', $bob->id)
        ->assertDontSee('data-e2ee-msg=', false)
        ->assertDontSee('x-model="draftBody"', false)
        ->assertSee('wire:poll.visible.4000ms="pollActive"', false)
        ->assertSee('handleComposerInput($el, '.$conversation->id.')', false)
        ->assertSee('wire:key="chat-composer-input-'.$conversation->id.'"', false)
        ->assertSee('draftsByConv', false)
        ->assertSee('sendTypingPing', false)
        ->assertDontSee("\$refs.messageInput.value = '';", false)
        ->assertSee('pkt-chat-composer', false)
        ->assertSee('pkt-chat-row-opt', false)
        ->call('sendMessage', 'Pesan cepat tanpa lag')
        ->assertSee('Pesan cepat tanpa lag');

    $stored = ChatMessage::query()->where('conversation_id', $conversation->id)->latest('id')->firstOrFail();
    expect($stored->body)->toBe('Pesan cepat tanpa lag')
        ->and($stored->is_encrypted)->toBeFalse();

    // Signature sudah di-inisialisasi langsung pada render() sehingga poll pertama pun langsung skipRender()
    $sigAfterSend = (string) $drawer->get('lastPollSignature');
    expect($sigAfterSend)->not->toBe('');

    $drawer->call('pollActive')
        ->assertSet('lastPollSignature', $sigAfterSend);

    // Saat lawan bicara mengirim pesan baru atau mengetik, signature langsung berubah & merender ulang
    $service->setTyping($conversation, $bob);
    $drawer->call('pollActive')
        ->assertSet('wasOtherTyping', true);
    expect((string) $drawer->get('lastPollSignature'))->not->toBe($sigAfterSend);

    $newMsg = $service->sendMessage($conversation, $bob, 'Balasan langsung tampil');
    $drawer->call('pollActive')
        ->assertSet('lastSeenMessageId', (int) $newMsg->id)
        ->assertSee('Balasan langsung tampil');
});

it('handles lightweight POST /internal-chat/typing pings with participant authorization', function (): void {
    $service = app(InternalChatService::class);
    $alice = createChatUser('Alice Ping', 'alice-ping@example.test');
    $bob = createChatUser('Bob Ping', 'bob-ping@example.test');
    $charlie = createChatUser('Charlie Ping', 'charlie-ping@example.test');

    $conversation = $service->findOrCreateDirectConversation($alice, $bob);

    // Guest ditolak
    $this->postJson(route('internal-chat.typing'), [
        'conversation_id' => $conversation->id,
        'typing' => true,
    ])->assertUnauthorized();

    // Non-peserta ditolak 403
    $this->actingAs($charlie)
        ->postJson(route('internal-chat.typing'), [
            'conversation_id' => $conversation->id,
            'typing' => true,
        ])
        ->assertForbidden();

    // Peserta menyalakan & mematikan typing indicator (204 No Content)
    $this->actingAs($alice)
        ->postJson(route('internal-chat.typing'), [
            'conversation_id' => $conversation->id,
            'typing' => true,
        ])
        ->assertNoContent();
    expect($service->isTyping($conversation, $alice->id))->toBeTrue();

    $this->actingAs($alice)
        ->postJson(route('internal-chat.typing'), [
            'conversation_id' => $conversation->id,
            'typing' => false,
        ])
        ->assertNoContent();
    expect($service->isTyping($conversation, $alice->id))->toBeFalse();
});
