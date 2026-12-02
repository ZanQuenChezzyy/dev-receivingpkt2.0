<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ProfileCoverOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class OptimizeProfileCoversCommand extends Command
{
    protected $signature = 'profile:optimize-covers
                            {--dry-run : Tampilkan daftar file tanpa mengubah file atau database}';

    protected $description = 'Mengoptimalkan seluruh foto sampul (cover photo / GIF animasi) pengguna yang sudah tersimpan agar halaman profil ringan dan cepat dimuat.';

    public function handle(ProfileCoverOptimizer $optimizer): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $disk = Storage::disk('public');

        $users = User::query()
            ->whereNotNull('cover_photo_url')
            ->where('cover_photo_url', '!=', '')
            ->get(['id', 'name', 'cover_photo_url']);

        $this->info("Memeriksa {$users->count()} profil dengan foto sampul...");

        $totalSavedBytes = 0;
        $processed = 0;

        foreach ($users as $user) {
            $oldPath = (string) $user->cover_photo_url;
            if (! $disk->exists($oldPath)) {
                $this->line(" - [{$user->id}] {$user->name}: file tidak ditemukan ({$oldPath})");

                continue;
            }

            $beforeSize = (int) (@filesize($disk->path($oldPath)) ?: 0);

            if ($dryRun) {
                $this->line(sprintf(' - [DRY-RUN] [%d] %s: %s (%.1f KB)', $user->id, $user->name, $oldPath, $beforeSize / 1024));

                continue;
            }

            $newPath = $optimizer->optimizeStoredCover($oldPath);
            if ($newPath !== null && $newPath !== $oldPath) {
                $user->forceFill(['cover_photo_url' => $newPath])->save();
                $optimizer->cleanupOldCoverPoster($oldPath, $newPath);
            }

            $finalPath = $newPath ?: $oldPath;
            $afterSize = $disk->exists($finalPath) ? (int) (@filesize($disk->path($finalPath)) ?: 0) : $beforeSize;
            $saved = max(0, $beforeSize - $afterSize);
            $totalSavedBytes += $saved;
            $processed++;

            $posterPath = ProfileCoverOptimizer::posterPathFor($finalPath);
            $posterNote = ($posterPath && $disk->exists($posterPath))
                ? sprintf(', poster %.1f KB', ((int) (@filesize($disk->path($posterPath)) ?: 0)) / 1024)
                : '';

            $this->info(sprintf(
                ' ✓ [%d] %s: %.1f KB → %.1f KB (%s%s)',
                $user->id,
                $user->name,
                $beforeSize / 1024,
                $afterSize / 1024,
                $finalPath,
                $posterNote,
            ));
        }

        if (! $dryRun) {
            $this->newLine();
            $this->info(sprintf(
                'Selesai mengoptimalkan %d foto sampul. Total penghematan: %.2f MB.',
                $processed,
                $totalSavedBytes / (1024 * 1024),
            ));
        }

        return self::SUCCESS;
    }
}
