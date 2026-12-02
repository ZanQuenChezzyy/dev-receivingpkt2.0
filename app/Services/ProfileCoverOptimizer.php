<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Imagick;
use Throwable;

class ProfileCoverOptimizer
{
    public const ANIMATED_OPTIMIZE_MIN_BYTES = 409600; // 400 KB

    public const STATIC_OPTIMIZE_MIN_BYTES = 204800; // 200 KB

    public const MAX_ANIMATED_WIDTH = 1100;

    public const MAX_STATIC_WIDTH = 1440;

    public const MAX_ANIMATED_FRAMES = 100;

    public const POSTER_SUFFIX = '.poster.webp';

    /**
     * Cache keberadaan file poster per-request untuk menghindari disk stat berulang.
     *
     * @var array<string, ?string>
     */
    private static array $posterUrlMemo = [];

    public static function flushMemoryCache(): void
    {
        self::$posterUrlMemo = [];
    }

    /**
     * Menghasilkan path relatif file poster statis (frame pertama WebP) dari path cover.
     */
    public static function posterPathFor(?string $relativePath): ?string
    {
        $clean = trim((string) $relativePath);
        if ($clean === '' || str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return null;
        }

        if (str_ends_with(strtolower($clean), self::POSTER_SUFFIX)) {
            return $clean;
        }

        $info = pathinfo($clean);
        $dir = isset($info['dirname']) && $info['dirname'] !== '.' && $info['dirname'] !== ''
            ? $info['dirname'].'/'
            : '';
        $filename = (string) ($info['filename'] ?? '');

        if ($filename === '') {
            return null;
        }

        return $dir.$filename.self::POSTER_SUFFIX;
    }

    /**
     * Mengembalikan URL publik file poster statis jika tersedia pada disk.
     */
    public static function resolvePosterUrl(?string $relativePath, string $disk = 'public'): ?string
    {
        $clean = trim((string) $relativePath);
        if ($clean === '' || str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return null;
        }

        $memoKey = "{$disk}:{$clean}";
        if (array_key_exists($memoKey, self::$posterUrlMemo)) {
            return self::$posterUrlMemo[$memoKey];
        }

        $posterPath = self::posterPathFor($clean);
        if ($posterPath === null) {
            return self::$posterUrlMemo[$memoKey] = null;
        }

        try {
            if (Storage::disk($disk)->exists($posterPath)) {
                return self::$posterUrlMemo[$memoKey] = Storage::disk($disk)->url($posterPath);
            }
        } catch (Throwable) {
            // Abaikan error filesystem
        }

        return self::$posterUrlMemo[$memoKey] = null;
    }

    /**
     * Mengoptimalkan foto sampul (GIF animasi besar -> Animated WebP hemat ukuran + poster frame pertama;
     * gambar statis besar -> WebP terkompresi) tanpa mengurangi tampilan visual profil.
     */
    public function optimizeStoredCover(?string $relativePath, string $disk = 'public'): ?string
    {
        $clean = trim((string) $relativePath);
        if ($clean === '' || str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $relativePath;
        }

        $storage = Storage::disk($disk);
        if (! $storage->exists($clean)) {
            return $clean;
        }

        $absPath = $storage->path($clean);
        if (! is_file($absPath) || ! is_readable($absPath)) {
            return $clean;
        }

        $size = (int) (@filesize($absPath) ?: 0);
        if ($size <= 0) {
            return $clean;
        }

        $ext = strtolower((string) pathinfo($clean, PATHINFO_EXTENSION));
        $isAnimated = $this->detectAnimated($absPath, $ext);

        if ($isAnimated) {
            return $this->optimizeAnimatedCover($clean, $absPath, $size, $ext, $disk);
        }

        return $this->optimizeStaticCover($clean, $absPath, $size, $ext, $disk);
    }

    /**
     * Membersihkan file poster lama saat pengguna mengganti atau menghapus foto sampul.
     */
    public function cleanupOldCoverPoster(?string $oldRelativePath, ?string $newRelativePath = null, string $disk = 'public'): void
    {
        $oldClean = trim((string) $oldRelativePath);
        $newClean = trim((string) $newRelativePath);

        if ($oldClean === '' || $oldClean === $newClean) {
            return;
        }

        $oldPoster = self::posterPathFor($oldClean);
        $newPoster = self::posterPathFor($newClean);

        if ($oldPoster === null || $oldPoster === $newPoster) {
            return;
        }

        try {
            if (Storage::disk($disk)->exists($oldPoster)) {
                Storage::disk($disk)->delete($oldPoster);
            }
        } catch (Throwable) {
            // Abaikan error penghapusan poster lama
        }

        self::flushMemoryCache();
    }

    /**
     * Mengoptimalkan cover animasi (GIF / Animated WebP) sekaligus membuat poster frame pertama (~15 KB).
     */
    private function optimizeAnimatedCover(
        string $relativePath,
        string $absPath,
        int $origSize,
        string $ext,
        string $disk,
    ): string {
        $storage = Storage::disk($disk);
        $dimensions = @getimagesize($absPath);
        $width = is_array($dimensions) ? (int) ($dimensions[0] ?? 0) : 0;

        $finalRelativePath = $relativePath;
        $finalAbsPath = $absPath;

        $needsOptimization = $ext === 'gif'
            && ($origSize >= self::ANIMATED_OPTIMIZE_MIN_BYTES || $width > self::MAX_ANIMATED_WIDTH);

        if ($needsOptimization) {
            $converted = $this->convertGifToAnimatedWebp($relativePath, $absPath, $origSize, $disk);
            if ($converted !== null) {
                $finalRelativePath = $converted;
                $finalAbsPath = $storage->path($converted);
            } else {
                $this->optimizeGifInPlaceWithGifsicle($absPath, $origSize);
            }
        }

        // Pastikan poster statis frame pertama (~15 KB) selalu tersedia untuk instan first-paint & pause off-viewport
        $posterRel = self::posterPathFor($finalRelativePath);
        if ($posterRel !== null) {
            $posterAbs = $storage->path($posterRel);
            if (! is_file($posterAbs) || $finalRelativePath !== $relativePath) {
                $this->generateFirstFramePoster($finalAbsPath, $posterAbs);
            }
        }

        self::flushMemoryCache();

        return $finalRelativePath;
    }

    /**
     * Mengonversi GIF animasi besar ke Animated WebP (umumnya 85-92% lebih kecil & jauh lebih ringan didekode browser).
     */
    private function convertGifToAnimatedWebp(
        string $relativePath,
        string $absPath,
        int $origSize,
        string $disk,
    ): ?string {
        if (! $this->imagickSupportsWebp()) {
            return null;
        }

        $info = pathinfo($relativePath);
        $dir = isset($info['dirname']) && $info['dirname'] !== '.' && $info['dirname'] !== ''
            ? $info['dirname'].'/'
            : '';
        $filename = (string) ($info['filename'] ?? '');
        if ($filename === '') {
            return null;
        }

        $targetRel = $dir.$filename.'.webp';
        $storage = Storage::disk($disk);
        $targetAbs = $storage->path($targetRel);
        $tmpWorkingGif = null;
        $tmpTargetWebp = $targetAbs.'.tmp.webp';

        try {
            $sourceForImagick = $absPath;

            // Pre-resize dengan gifsicle (proses C hemat RAM) jika tersedia agar aman untuk GIF 10-20 MB
            $gifsicleBin = $this->findGifsicleBinary();
            if ($gifsicleBin !== null) {
                $tmpWorkingGif = sys_get_temp_dir().DIRECTORY_SEPARATOR.'pkt_gif_'.uniqid('', true).'.gif';
                $cmd = escapeshellcmd($gifsicleBin)
                    .' --resize-fit-width '.self::MAX_ANIMATED_WIDTH
                    .' '.escapeshellarg($absPath)
                    .' -o '.escapeshellarg($tmpWorkingGif).' 2>&1';
                @exec($cmd, $out, $exitCode);

                if ($exitCode === 0 && is_file($tmpWorkingGif) && filesize($tmpWorkingGif) > 0) {
                    $sourceForImagick = $tmpWorkingGif;
                } else {
                    @unlink($tmpWorkingGif);
                    $tmpWorkingGif = null;
                }
            }

            $im = new Imagick($sourceForImagick);
            $im = $im->coalesceImages();
            $frameCount = $im->getNumberImages();

            // Jika frame sangat banyak (>100), lewati tiap frame ganjil sambil menggandakan delay
            // agar kecepatan gerak tetap sama persis namun RAM & ukuran turun 2x lipat.
            $skipStride = $frameCount > self::MAX_ANIMATED_FRAMES ? 2 : 1;
            $quality = $frameCount > 80 ? 64 : 70;

            $output = new Imagick;
            $output->setFormat('webp');

            $index = 0;
            foreach ($im as $frame) {
                if ($skipStride > 1 && ($index % $skipStride) !== 0) {
                    $index++;

                    continue;
                }

                $cloned = clone $frame;
                if ($cloned->getImageWidth() > self::MAX_ANIMATED_WIDTH) {
                    $cloned->thumbnailImage(self::MAX_ANIMATED_WIDTH, 0);
                }

                if ($skipStride > 1) {
                    $delay = max(1, (int) $cloned->getImageDelay());
                    $cloned->setImageDelay($delay * $skipStride);
                }

                $cloned->setImageFormat('webp');
                $cloned->setOption('webp:method', '2');
                $cloned->setImageCompressionQuality($quality);
                $output->addImage($cloned);
                $cloned->clear();
                $cloned->destroy();
                $index++;
            }

            $im->clear();
            $im->destroy();

            if ($output->getNumberImages() === 0) {
                $output->clear();
                $output->destroy();

                return null;
            }

            $output->setImageIterations(0);
            $output->writeImages($tmpTargetWebp, true);
            $output->clear();
            $output->destroy();

            $newSize = is_file($tmpTargetWebp) ? (int) (@filesize($tmpTargetWebp) ?: 0) : 0;

            // Hanya ganti jika hasil WebP benar-benar valid dan lebih ringan dari GIF asli
            if ($newSize > 0 && $newSize < $origSize) {
                @rename($tmpTargetWebp, $targetAbs);

                if (is_file($targetAbs) && $targetRel !== $relativePath) {
                    @unlink($absPath);
                }

                return $targetRel;
            }

            @unlink($tmpTargetWebp);

            return null;
        } catch (Throwable) {
            @unlink($tmpTargetWebp);

            return null;
        } finally {
            if ($tmpWorkingGif !== null && is_file($tmpWorkingGif)) {
                @unlink($tmpWorkingGif);
            }
        }
    }

    /**
     * Fallback optimasi GIF in-place dengan gifsicle jika Imagick WebP tidak tersedia.
     */
    private function optimizeGifInPlaceWithGifsicle(string $absPath, int $origSize): bool
    {
        $gifsicleBin = $this->findGifsicleBinary();
        if ($gifsicleBin === null) {
            return false;
        }

        $tmpOut = $absPath.'.opt.gif';

        try {
            $cmd = escapeshellcmd($gifsicleBin)
                .' -O3 --lossy=80 --colors 128 --resize-fit-width '.self::MAX_ANIMATED_WIDTH
                .' '.escapeshellarg($absPath)
                .' -o '.escapeshellarg($tmpOut).' 2>&1';
            @exec($cmd, $out, $exitCode);

            $newSize = is_file($tmpOut) ? (int) (@filesize($tmpOut) ?: 0) : 0;
            if ($exitCode === 0 && $newSize > 0 && $newSize < $origSize) {
                @rename($tmpOut, $absPath);

                return true;
            }

            @unlink($tmpOut);

            return false;
        } catch (Throwable) {
            @unlink($tmpOut);

            return false;
        }
    }

    /**
     * Mengoptimalkan cover statis (JPG/PNG/WEBP besar) agar lebar maksimal 1440px & ukuran ringkas.
     */
    private function optimizeStaticCover(
        string $relativePath,
        string $absPath,
        int $origSize,
        string $ext,
        string $disk,
    ): string {
        // Jangan ubah GIF statis kecil (misalnya file uji atau ikon kecil)
        if ($ext === 'gif' && $origSize < self::ANIMATED_OPTIMIZE_MIN_BYTES) {
            return $relativePath;
        }

        $dimensions = @getimagesize($absPath);
        $width = is_array($dimensions) ? (int) ($dimensions[0] ?? 0) : 0;

        if ($origSize < self::STATIC_OPTIMIZE_MIN_BYTES && $width <= self::MAX_STATIC_WIDTH) {
            return $relativePath;
        }

        if (! $this->imagickSupportsWebp()) {
            return $relativePath;
        }

        $info = pathinfo($relativePath);
        $dir = isset($info['dirname']) && $info['dirname'] !== '.' && $info['dirname'] !== ''
            ? $info['dirname'].'/'
            : '';
        $filename = (string) ($info['filename'] ?? '');
        if ($filename === '') {
            return $relativePath;
        }

        $targetRel = $dir.$filename.'.webp';
        $storage = Storage::disk($disk);
        $targetAbs = $storage->path($targetRel);
        $tmpTarget = $targetAbs.'.tmp.webp';

        try {
            $im = new Imagick($absPath.'[0]');
            $im->autoOrient();
            if ($im->getImageWidth() > self::MAX_STATIC_WIDTH) {
                $im->thumbnailImage(self::MAX_STATIC_WIDTH, 0);
            }
            $im->stripImage();
            $im->setImageFormat('webp');
            $im->setImageCompressionQuality(82);
            $im->writeImage($tmpTarget);
            $im->clear();
            $im->destroy();

            $newSize = is_file($tmpTarget) ? (int) (@filesize($tmpTarget) ?: 0) : 0;
            if ($newSize > 0 && ($newSize < $origSize || $width > self::MAX_STATIC_WIDTH)) {
                @rename($tmpTarget, $targetAbs);
                if (is_file($targetAbs) && $targetRel !== $relativePath) {
                    @unlink($absPath);
                }

                return $targetRel;
            }

            @unlink($tmpTarget);
        } catch (Throwable) {
            @unlink($tmpTarget);
        }

        return $relativePath;
    }

    /**
     * Mengekstrak frame pertama dari cover animasi menjadi poster WebP super ringan (~15 KB).
     */
    public function generateFirstFramePoster(string $sourceAbsPath, string $posterAbsPath): bool
    {
        if (! is_file($sourceAbsPath)) {
            return false;
        }

        if ($this->imagickSupportsWebp()) {
            try {
                $im = new Imagick($sourceAbsPath.'[0]');
                if ($im->getImageWidth() > self::MAX_ANIMATED_WIDTH) {
                    $im->thumbnailImage(self::MAX_ANIMATED_WIDTH, 0);
                }
                $im->stripImage();
                $im->setImageFormat('webp');
                $im->setImageCompressionQuality(76);
                $im->writeImage($posterAbsPath);
                $im->clear();
                $im->destroy();

                return is_file($posterAbsPath) && filesize($posterAbsPath) > 0;
            } catch (Throwable) {
                // Lanjut ke fallback GD
            }
        }

        if (function_exists('imagewebp') && function_exists('imagecreatefromstring')) {
            try {
                $raw = @file_get_contents($sourceAbsPath);
                if ($raw === false) {
                    return false;
                }

                $gd = @imagecreatefromstring($raw);
                if ($gd === false) {
                    return false;
                }

                $w = imagesx($gd);
                $h = imagesy($gd);
                if ($w > self::MAX_ANIMATED_WIDTH && $h > 0) {
                    $newH = max(1, (int) round($h * (self::MAX_ANIMATED_WIDTH / $w)));
                    $resized = imagecreatetruecolor(self::MAX_ANIMATED_WIDTH, $newH);
                    if ($resized !== false) {
                        imagecopyresampled($resized, $gd, 0, 0, 0, 0, self::MAX_ANIMATED_WIDTH, $newH, $w, $h);
                        imagedestroy($gd);
                        $gd = $resized;
                    }
                }

                $ok = @imagewebp($gd, $posterAbsPath, 76);
                imagedestroy($gd);

                return $ok && is_file($posterAbsPath) && filesize($posterAbsPath) > 0;
            } catch (Throwable) {
                return false;
            }
        }

        return false;
    }

    private function detectAnimated(string $absPath, string $ext): bool
    {
        if ($ext === 'gif') {
            return $this->isAnimatedGif($absPath);
        }

        if ($ext === 'webp') {
            return $this->isAnimatedWebp($absPath);
        }

        return false;
    }

    /**
     * Mendeteksi apakah file GIF memiliki lebih dari 1 frame tanpa memuat seluruh gambar ke RAM.
     */
    private function isAnimatedGif(string $absPath): bool
    {
        $fh = @fopen($absPath, 'rb');
        if ($fh === false) {
            return false;
        }

        $frames = 0;
        try {
            while (! feof($fh) && $frames < 2) {
                $chunk = fread($fh, 1024 * 100);
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $frames += preg_match_all('#\x21\xF9\x04.{4}\x00(\x2C|\x21)#s', $chunk);
            }
        } finally {
            fclose($fh);
        }

        return $frames > 1;
    }

    /**
     * Mendeteksi apakah file WebP memiliki flag ANIM / ANMF (Animated WebP).
     */
    private function isAnimatedWebp(string $absPath): bool
    {
        $fh = @fopen($absPath, 'rb');
        if ($fh === false) {
            return false;
        }

        try {
            $header = fread($fh, 128);
            if ($header === false) {
                return false;
            }

            return str_contains($header, 'ANIM') || str_contains($header, 'ANMF');
        } finally {
            fclose($fh);
        }
    }

    private function imagickSupportsWebp(): bool
    {
        if (! class_exists(Imagick::class)) {
            return false;
        }

        try {
            return in_array('WEBP', Imagick::queryFormats('WEBP'), true);
        } catch (Throwable) {
            return false;
        }
    }

    private function findGifsicleBinary(): ?string
    {
        foreach (['/usr/bin/gifsicle', '/usr/local/bin/gifsicle'] as $candidate) {
            if (@is_executable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
