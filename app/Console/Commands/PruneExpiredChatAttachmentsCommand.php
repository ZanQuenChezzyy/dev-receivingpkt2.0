<?php

namespace App\Console\Commands;

use App\Services\InternalChatService;
use Illuminate\Console\Command;

class PruneExpiredChatAttachmentsCommand extends Command
{
    protected $signature = 'chat:prune-attachments';

    protected $description = 'Menghapus file fisik lampiran chat internal yang sudah melewati batas waktu 30 menit.';

    public function handle(InternalChatService $chatService): int
    {
        $deletedCount = $chatService->pruneExpiredAttachments();

        $this->info("Lampiran chat kedaluwarsa yang dihapus: {$deletedCount}");

        return self::SUCCESS;
    }
}
