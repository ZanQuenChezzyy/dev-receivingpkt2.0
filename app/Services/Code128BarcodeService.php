<?php

namespace App\Services;

class Code128BarcodeService
{
    /**
     * Pola lebar bar/space standar ISO/IEC 15417 Code 128 (kode 0–106).
     * Setiap string 6 digit (7 digit untuk Stop code 106) mewakili lebar bar-space bergantian.
     *
     * @var array<int, string>
     */
    private const PATTERNS = [
        0 => '212222', 1 => '222122', 2 => '222221', 3 => '121223', 4 => '121322',
        5 => '131222', 6 => '122213', 7 => '122312', 8 => '132212', 9 => '221213',
        10 => '221312', 11 => '231212', 12 => '112232', 13 => '122132', 14 => '122231',
        15 => '113222', 16 => '123122', 17 => '123221', 18 => '223211', 19 => '221132',
        20 => '221231', 21 => '213212', 22 => '223112', 23 => '312131', 24 => '311222',
        25 => '321122', 26 => '321221', 27 => '312212', 28 => '322112', 29 => '322211',
        30 => '212123', 31 => '212321', 32 => '232121', 33 => '111323', 34 => '131123',
        35 => '131321', 36 => '112313', 37 => '132113', 38 => '132311', 39 => '211313',
        40 => '231113', 41 => '231311', 42 => '112133', 43 => '112331', 44 => '132131',
        45 => '113123', 46 => '113321', 47 => '133121', 48 => '313121', 49 => '211331',
        50 => '231131', 51 => '213113', 52 => '213311', 53 => '213131', 54 => '311123',
        55 => '311321', 56 => '331121', 57 => '312113', 58 => '312311', 59 => '332111',
        60 => '314111', 61 => '221411', 62 => '431111', 63 => '111224', 64 => '111422',
        65 => '121124', 66 => '121421', 67 => '141122', 68 => '141221', 69 => '112214',
        70 => '112412', 71 => '122114', 72 => '122411', 73 => '142112', 74 => '142211',
        75 => '241211', 76 => '221114', 77 => '413111', 78 => '241112', 79 => '134111',
        80 => '111242', 81 => '121142', 82 => '121241', 83 => '114212', 84 => '124112',
        85 => '124211', 86 => '411212', 87 => '421112', 88 => '421211', 89 => '212141',
        90 => '214121', 91 => '412121', 92 => '111143', 93 => '111341', 94 => '131141',
        95 => '114113', 96 => '114311', 97 => '411113', 98 => '411311', 99 => '113141',
        100 => '114131', 101 => '311141', 102 => '411131', 103 => '211412', 104 => '211214',
        105 => '211232', 106 => '2331112',
    ];

    /**
     * Menghasilkan barcode 1D Code 128B dalam format data URI (`image/png` bila GD aktif, fallback `image/svg+xml`).
     */
    public function toDataUri(string $text, int $heightPx = 56, int $moduleWidth = 2): string
    {
        $sanitized = $this->sanitizeCode128B($text);
        $bars = $this->encodeModules($sanitized);

        if (extension_loaded('gd') && function_exists('imagecreatetruecolor')) {
            return $this->renderPngDataUri($bars, $heightPx, $moduleWidth);
        }

        return $this->renderSvgDataUri($bars, $heightPx, $moduleWidth);
    }

    /**
     * Menghasilkan array bit biner (1 = bar hitam, 0 = ruang putih) lengkap dengan quiet zone kiri/kanan.
     *
     * @return list<int>
     */
    public function encodeModules(string $text): array
    {
        $sanitized = $this->sanitizeCode128B($text);

        // Start Code B = 104
        $codes = [104];
        $checksum = 104;
        $length = strlen($sanitized);

        for ($i = 0; $i < $length; $i++) {
            $code = ord($sanitized[$i]) - 32;
            $codes[] = $code;
            $checksum += $code * ($i + 1);
        }

        $codes[] = $checksum % 103;
        $codes[] = 106; // Stop Code

        // Quiet zone 10 modul di kiri & kanan agar scanner laser/CCD membaca presisi
        $modules = array_fill(0, 10, 0);

        foreach ($codes as $code) {
            $pattern = self::PATTERNS[$code] ?? self::PATTERNS[0];
            $isBar = true;
            $patternLength = strlen($pattern);

            for ($j = 0; $j < $patternLength; $j++) {
                $width = (int) $pattern[$j];
                for ($k = 0; $k < $width; $k++) {
                    $modules[] = $isBar ? 1 : 0;
                }
                $isBar = ! $isBar;
            }
        }

        for ($q = 0; $q < 10; $q++) {
            $modules[] = 0;
        }

        return $modules;
    }

    private function sanitizeCode128B(string $text): string
    {
        $trimmed = trim($text);
        $clean = preg_replace('/[^\x20-\x7E]/', '', $trimmed) ?? '';

        return $clean !== '' ? $clean : '0000000';
    }

    /**
     * @param  list<int>  $modules
     */
    private function renderPngDataUri(array $modules, int $heightPx, int $moduleWidth): string
    {
        $widthPx = max(1, count($modules) * $moduleWidth);
        $heightPx = max(16, $heightPx);

        $img = imagecreatetruecolor($widthPx, $heightPx);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);

        imagefilledrectangle($img, 0, 0, $widthPx - 1, $heightPx - 1, $white);

        foreach ($modules as $idx => $bit) {
            if ($bit === 1) {
                $x1 = $idx * $moduleWidth;
                $x2 = $x1 + $moduleWidth - 1;
                imagefilledrectangle($img, $x1, 0, $x2, $heightPx - 1, $black);
            }
        }

        ob_start();
        imagepng($img, null, 9);
        $binary = (string) ob_get_clean();
        imagedestroy($img);

        return 'data:image/png;base64,'.base64_encode($binary);
    }

    /**
     * @param  list<int>  $modules
     */
    private function renderSvgDataUri(array $modules, int $heightPx, int $moduleWidth): string
    {
        $widthPx = max(1, count($modules) * $moduleWidth);
        $heightPx = max(16, $heightPx);

        $rects = [];
        $count = count($modules);
        $i = 0;
        while ($i < $count) {
            if ($modules[$i] === 1) {
                $start = $i;
                while ($i < $count && $modules[$i] === 1) {
                    $i++;
                }
                $x = $start * $moduleWidth;
                $w = ($i - $start) * $moduleWidth;
                $rects[] = "<rect x=\"{$x}\" y=\"0\" width=\"{$w}\" height=\"{$heightPx}\" fill=\"#000\"/>";
            } else {
                $i++;
            }
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$widthPx.'" height="'.$heightPx.'" viewBox="0 0 '.$widthPx.' '.$heightPx.'">'
            .'<rect width="100%" height="100%" fill="#fff"/>'
            .implode('', $rects)
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
