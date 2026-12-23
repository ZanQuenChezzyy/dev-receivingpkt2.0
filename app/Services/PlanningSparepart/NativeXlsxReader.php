<?php

namespace App\Services\PlanningSparepart;

use Carbon\CarbonImmutable;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Pembaca XLSX ringan berbasis ekstensi bawaan PHP (ZipArchive + SimpleXML)
 * tanpa memerlukan library pihak ketiga seperti PhpSpreadsheet.
 */
class NativeXlsxReader
{
    private ZipArchive $zip;

    /** @var list<string> */
    private array $sharedStrings = [];

    /** @var array<string, array{name: string, target: string, state: string}> */
    private array $sheetsByName = [];

    public function __construct(string $path)
    {
        if (! is_file($path)) {
            throw new RuntimeException("Berkas Excel tidak ditemukan: {$path}");
        }

        $this->zip = new ZipArchive;
        if ($this->zip->open($path) !== true) {
            throw new RuntimeException("Gagal membuka berkas Excel: {$path}");
        }

        $this->loadSharedStrings();
        $this->loadWorkbookSheets();
    }

    public function __destruct()
    {
        try {
            $this->zip->close();
        } catch (\Throwable) {
            // Abaikan jika sudah tertutup.
        }
    }

    /**
     * @return list<string>
     */
    public function sheetNames(): array
    {
        return array_keys($this->sheetsByName);
    }

    public function hasSheet(string $name): bool
    {
        return isset($this->sheetsByName[$name]);
    }

    /**
     * Membaca seluruh baris sebuah sheet beserta daftar mergeCells.
     *
     * @return array{
     *     rows: array<int, array<string, string>>,
     *     merges: list<array{startCol: string, startRow: int, endCol: string, endRow: int}>
     * }
     */
    public function readSheet(string $name): array
    {
        $meta = $this->sheetsByName[$name] ?? null;
        if ($meta === null) {
            throw new RuntimeException("Sheet tidak ditemukan: {$name}");
        }

        $rawXml = $this->zip->getFromName($meta['target']);
        if ($rawXml === false) {
            return ['rows' => [], 'merges' => []];
        }

        $xml = $this->loadXml($rawXml);
        if ($xml === null) {
            return ['rows' => [], 'merges' => []];
        }

        $rows = [];
        if (isset($xml->sheetData->row)) {
            foreach ($xml->sheetData->row as $row) {
                $rowIndex = (int) ($row['r'] ?? 0);
                if ($rowIndex <= 0) {
                    continue;
                }

                $cells = [];
                foreach ($row->c as $cell) {
                    $ref = (string) $cell['r'];
                    $col = preg_replace('/[0-9]+/', '', $ref) ?? '';
                    if ($col === '') {
                        continue;
                    }

                    $type = (string) $cell['t'];
                    $value = '';

                    if ($type === 's' && isset($cell->v)) {
                        $idx = (int) $cell->v;
                        $value = $this->sharedStrings[$idx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        if (isset($cell->is->t)) {
                            $value = (string) $cell->is->t;
                        } elseif (isset($cell->is->r)) {
                            foreach ($cell->is->r as $run) {
                                $value .= (string) $run->t;
                            }
                        }
                    } elseif (isset($cell->v)) {
                        $value = (string) $cell->v;
                    }

                    $cells[$col] = trim($value);
                }

                $rows[$rowIndex] = $cells;
            }
        }

        $merges = [];
        if (isset($xml->mergeCells->mergeCell)) {
            foreach ($xml->mergeCells->mergeCell as $mergeCell) {
                $ref = (string) $mergeCell['ref'];
                if (preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $ref, $matches) === 1) {
                    $merges[] = [
                        'startCol' => $matches[1],
                        'startRow' => (int) $matches[2],
                        'endCol' => $matches[3],
                        'endRow' => (int) $matches[4],
                    ];
                }
            }
        }

        return ['rows' => $rows, 'merges' => $merges];
    }

    /**
     * Membersihkan teks sel dari error rumus Excel (#N/A, #NAME?, #REF!, #VALUE!, #DIV/0!).
     */
    public static function cleanString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? $value);
        if ($trimmed === '') {
            return null;
        }

        $upper = strtoupper($trimmed);
        if (in_array($upper, ['#N/A', '#NAME?', '#REF!', '#VALUE!', '#DIV/0!', '#NUM!', '#NULL!', '-', '--'], true)) {
            return null;
        }

        return $trimmed;
    }

    /**
     * Mengubah nilai sel angka (format Excel / string bertitik-koma) menjadi float.
     */
    public static function parseNumber(?string $value): float
    {
        $clean = self::cleanString($value);
        if ($clean === null) {
            return 0.0;
        }

        $normalized = str_replace(['Rp', 'RP', 'IDR', ' ', "\u{00A0}"], '', $clean);

        if (is_numeric($normalized)) {
            return (float) $normalized;
        }

        if (preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', $normalized) === 1) {
            return (float) str_replace(',', '', $normalized);
        }

        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $normalized) === 1) {
            return (float) str_replace(['.', ','], ['', '.'], $normalized);
        }

        $fallback = str_replace(',', '.', $normalized);

        return is_numeric($fallback) ? (float) $fallback : 0.0;
    }

    /**
     * Mengubah serial date Excel atau teks tanggal menjadi format Y-m-d.
     */
    public static function parseDate(?string $value): ?string
    {
        $clean = self::cleanString($value);
        if ($clean === null) {
            return null;
        }

        if (is_numeric($clean)) {
            $serial = (float) $clean;
            if ($serial >= 25000 && $serial <= 70000) {
                $days = (int) floor($serial);

                return CarbonImmutable::create(1899, 12, 30)->addDays($days)->format('Y-m-d');
            }

            return null;
        }

        $formats = ['d/m/Y', 'd/m/y', 'd-m-Y', 'd-m-y', 'Y-m-d', 'd.m.Y', 'd.m.y', 'm/d/Y'];
        foreach ($formats as $format) {
            try {
                $parsed = CarbonImmutable::createFromFormat('!'.$format, $clean);
                if ($parsed !== false && $parsed->year >= 1990 && $parsed->year <= 2100) {
                    return $parsed->format('Y-m-d');
                }
            } catch (\Throwable) {
                continue;
            }
        }

        try {
            $parsed = CarbonImmutable::parse($clean);

            return ($parsed->year >= 1990 && $parsed->year <= 2100) ? $parsed->format('Y-m-d') : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function colIndexToLetter(int $index): string
    {
        $letter = '';
        $n = $index;
        while ($n >= 0) {
            $letter = chr(($n % 26) + 65).$letter;
            $n = intdiv($n, 26) - 1;
        }

        return $letter;
    }

    public static function colLetterToIndex(string $letter): int
    {
        $upper = strtoupper($letter);
        $length = strlen($upper);
        $index = 0;

        for ($i = 0; $i < $length; $i++) {
            $index = $index * 26 + (ord($upper[$i]) - 64);
        }

        return $index - 1;
    }

    private function loadSharedStrings(): void
    {
        $raw = $this->zip->getFromName('xl/sharedStrings.xml');
        if ($raw === false) {
            return;
        }

        $xml = $this->loadXml($raw);
        if ($xml === null || ! isset($xml->si)) {
            return;
        }

        foreach ($xml->si as $item) {
            $text = '';
            if (isset($item->t)) {
                $text = (string) $item->t;
            } elseif (isset($item->r)) {
                foreach ($item->r as $run) {
                    $text .= (string) $run->t;
                }
            }
            $this->sharedStrings[] = $text;
        }
    }

    private function loadWorkbookSheets(): void
    {
        $wbRaw = $this->zip->getFromName('xl/workbook.xml');
        $relsRaw = $this->zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wbRaw === false || $relsRaw === false) {
            throw new RuntimeException('Struktur XML workbook Excel tidak lengkap.');
        }

        $wbXml = $this->loadXml($wbRaw);
        $relsXml = $this->loadXml($relsRaw);
        if ($wbXml === null || $relsXml === null) {
            throw new RuntimeException('Gagal membaca metadata sheet Excel.');
        }

        $relMap = [];
        foreach ($relsXml->Relationship as $rel) {
            $id = (string) $rel['Id'];
            $target = ltrim((string) $rel['Target'], '/');
            if (! str_starts_with($target, 'xl/')) {
                $target = 'xl/'.$target;
            }
            $relMap[$id] = $target;
        }

        foreach ($wbXml->sheets->sheet as $sheet) {
            $name = (string) $sheet['name'];
            $state = ((string) $sheet['state']) ?: 'visible';
            $rid = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            if (! isset($relMap[$rid])) {
                continue;
            }

            $this->sheetsByName[$name] = [
                'name' => $name,
                'target' => $relMap[$rid],
                'state' => $state,
            ];
        }
    }

    private function loadXml(string $raw): ?SimpleXMLElement
    {
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($raw, SimpleXMLElement::class, LIBXML_COMPACT | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        return $xml instanceof SimpleXMLElement ? $xml : null;
    }
}
