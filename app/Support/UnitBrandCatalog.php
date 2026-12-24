<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class UnitBrandCatalog
{
    public const UNIT_PORTAL = 'portal';

    public const UNIT_PERENCANAAN = 'perencanaan';

    public const UNIT_RECEIVING = 'receiving';

    public const UNIT_PERGUDANGAN = 'pergudangan';

    /**
     * Definisi identitas resmi setiap unit di Departemen PP&P beserta nama file logo dan teks bawaan.
     *
     * @var array<string, array{
     *     text: string,
     *     prefix: string,
     *     file_prefix: string,
     *     accent_from: string,
     *     accent_to: string,
     *     dark_accent_from: string
     * }>
     */
    private const UNITS = [
        self::UNIT_PORTAL => [
            'text' => 'Departemen PP&P',
            'prefix' => 'Departemen',
            'file_prefix' => 'portal',
            'accent_from' => '#0054A6',
            'accent_to' => '#F47920',
            'dark_accent_from' => '#60A5FA',
        ],
        self::UNIT_PERENCANAAN => [
            'text' => 'Perencanaan PP&P',
            'prefix' => 'Perencanaan',
            'file_prefix' => 'perencanaan',
            'accent_from' => '#0054A6',
            'accent_to' => '#F47920',
            'dark_accent_from' => '#60A5FA',
        ],
        self::UNIT_RECEIVING => [
            'text' => 'Receiving PP&P',
            'prefix' => 'Receiving',
            'file_prefix' => 'receiving',
            'accent_from' => '#F47920',
            'accent_to' => '#0054A6',
            'dark_accent_from' => '#F47920',
        ],
        self::UNIT_PERGUDANGAN => [
            'text' => 'Pergudangan PP&P',
            'prefix' => 'Pergudangan',
            'file_prefix' => 'pergudangan',
            'accent_from' => '#059669',
            'accent_to' => '#0054A6',
            'dark_accent_from' => '#34D399',
        ],
    ];

    /**
     * Menormalkan alias unit/panel (termasuk Perencanaan Sparepart & Non-Sparepart) ke salah satu 3 unit PP&P.
     */
    public static function resolveUnit(?string $panelOrUnit): string
    {
        $normalized = Str::lower(trim((string) $panelOrUnit));

        return match (true) {
            $normalized === 'portal',
            $normalized === 'executive',
            str_contains($normalized, 'departemen') => self::UNIT_PORTAL,
            str_contains($normalized, 'planning'),
            str_contains($normalized, 'perencanaan') => self::UNIT_PERENCANAAN,
            str_contains($normalized, 'pergudangan'),
            str_contains($normalized, 'warehouse'),
            str_contains($normalized, 'gudang') => self::UNIT_PERGUDANGAN,
            default => self::UNIT_RECEIVING,
        };
    }

    /**
     * Mengembalikan teks merek resmi unit (`Perencanaan PP&P`, `Receiving PP&P`, `Pergudangan PP&P`).
     */
    public static function brandText(string $unit): string
    {
        $resolved = self::resolveUnit($unit);

        return self::UNITS[$resolved]['text'];
    }

    /**
     * Mencari file logo khusus unit di `public/images/logo/{unit}_{dark|white}.{png|svg|webp}`.
     * Mengembalikan `null` bila file logo unit belum tersedia sehingga sistem menampilkan teks merek.
     */
    public static function logoAssetPath(string $unit, bool $dark = false): ?string
    {
        $resolved = self::resolveUnit($unit);
        $filePrefix = self::UNITS[$resolved]['file_prefix'];
        $variants = $dark ? ['white', 'dark'] : ['dark', 'white'];
        $extensions = ['png', 'svg', 'webp'];

        foreach ($variants as $variant) {
            foreach ($extensions as $ext) {
                $relative = "images/logo/{$filePrefix}_{$variant}.{$ext}";
                if (is_file(public_path($relative))) {
                    return '/'.$relative;
                }
            }
        }

        return null;
    }

    /**
     * Memeriksa apakah unit sudah memiliki file gambar logo sendiri di `public/images/logo/`.
     */
    public static function hasLogoImage(string $unit): bool
    {
        return self::logoAssetPath($unit, dark: false) !== null
            || self::logoAssetPath($unit, dark: true) !== null;
    }

    /**
     * Mengembalikan konfigurasi `brandLogo` / `darkModeBrandLogo` untuk Filament Panel:
     * berupa path gambar bila logo unit sudah tersedia, atau teks merek terformat (HtmlString) bila belum ada.
     */
    public static function filamentBrandLogo(string $unit, bool $dark = false): string|HtmlString
    {
        $resolved = self::resolveUnit($unit);
        $logoPath = self::logoAssetPath($resolved, dark: $dark);

        if ($logoPath !== null) {
            return $logoPath;
        }

        $meta = self::UNITS[$resolved];
        $barFrom = $dark ? $meta['dark_accent_from'] : $meta['accent_from'];
        $barTo = $meta['accent_to'];
        $textColorClass = $dark ? 'text-white' : 'text-[#10141A]';

        return new HtmlString(
            '<span class="inline-flex items-center gap-1.5 sm:gap-2 min-w-0 max-w-full select-none whitespace-nowrap leading-none h-full">'
            .'<span class="w-1 sm:w-1.5 h-4 sm:h-5 rounded-full shrink-0" style="background: linear-gradient(180deg, '.$barFrom.' 0%, '.$barTo.' 100%);"></span>'
            .'<span class="text-[13px] sm:text-base font-extrabold tracking-tight truncate '.$textColorClass.'">'
            .e($meta['prefix']).' <span class="text-[#F47920]">PP&amp;P</span>'
            .'</span>'
            .'</span>'
        );
    }

    /**
     * Merender mark logo unit untuk Blade (Tirai Login, Kartu Beranda, Navbar Frontend, dsb.):
     * otomatis menampilkan gambar light/dark jika tersedia, atau teks merek korporat jika belum ada.
     */
    public static function renderBrandMark(string $unit, string $size = 'md'): HtmlString
    {
        $resolved = self::resolveUnit($unit);
        $meta = self::UNITS[$resolved];
        $lightPath = self::logoAssetPath($resolved, dark: false);
        $darkPath = self::logoAssetPath($resolved, dark: true);

        $imgHeight = match ($size) {
            'xs' => 'h-6',
            'sm' => 'h-7',
            'lg' => 'h-10 sm:h-11',
            default => 'h-8 md:h-9',
        };

        if ($lightPath !== null || $darkPath !== null) {
            $lightSrc = asset(ltrim($lightPath ?? (string) $darkPath, '/'));
            $darkSrc = asset(ltrim($darkPath ?? (string) $lightPath, '/'));
            $alt = e($meta['text']);

            return new HtmlString(
                '<img src="'.e($lightSrc).'" alt="'.$alt.'" class="'.$imgHeight.' w-auto object-contain dark:hidden" />'
                .'<img src="'.e($darkSrc).'" alt="'.$alt.'" class="'.$imgHeight.' w-auto object-contain hidden dark:block" />'
            );
        }

        $textSize = match ($size) {
            'xs' => 'text-sm',
            'sm' => 'text-base',
            'lg' => 'text-2xl sm:text-3xl',
            default => 'text-lg sm:text-xl',
        };

        $barHeight = match ($size) {
            'xs' => 'h-4 w-1',
            'sm' => 'h-5 w-1.5',
            'lg' => 'h-8 w-2',
            default => 'h-6 w-1.5',
        };

        return new HtmlString(
            '<span class="inline-flex items-center gap-2 select-none whitespace-nowrap leading-none">'
            .'<span class="'.$barHeight.' rounded-full shrink-0" style="background: linear-gradient(180deg, '.$meta['accent_from'].' 0%, '.$meta['accent_to'].' 100%);"></span>'
            .'<span class="'.$textSize.' font-extrabold tracking-tight text-slate-900 dark:text-white">'
            .e($meta['prefix']).' <span class="text-[#F47920]">PP&amp;P</span>'
            .'</span>'
            .'</span>'
        );
    }
}
