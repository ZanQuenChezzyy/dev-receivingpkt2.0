<?php

namespace App\Services;

use App\Models\PlanningMaterial;
use App\Models\PlanningTaxRate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class PlanningChemicalPrTextService
{
    /** @var array<string, mixed>|null */
    protected ?array $dictionary = null;

    /**
     * Nama bulan resmi Indonesia untuk format teks PR SAP PKT.
     *
     * @var array<int, string>
     */
    private const BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Menyusun Header Note dan Item Text standar PR SAP PKT untuk kode material tertentu.
     *
     * @return array{
     *     material_code: string,
     *     material_name: string,
     *     header_note: string,
     *     item_text: string,
     *     warnings: list<string>,
     *     has_b3: bool,
     *     has_k3: bool,
     *     has_spec: bool
     * }
     */
    public function buildForMaterial(string $materialCode, ?Carbon $etaDate = null): array
    {
        $code = trim($materialCode);
        $dict = $this->loadDictionary();
        $material = Schema::hasTable('planning_materials')
            ? PlanningMaterial::query()->where('material_code', $code)->first()
            : null;

        $spec = is_array($material?->spec_json)
            ? $material->spec_json
            : (is_array($dict['spec'][$code] ?? null) ? $dict['spec'][$code] : null);

        $req = is_array($dict['req'][$code] ?? null) ? $dict['req'][$code] : null;
        if (is_array($material?->requirement_flags) && $material->requirement_flags !== []) {
            $req = array_merge($req ?? [], $material->requirement_flags);
        }
        if ($material !== null && filled($material->own_requirement_text)) {
            $req = array_merge($req ?? [], ['own' => $material->own_requirement_text]);
        }

        $blocks = is_array($dict['blk'] ?? null) ? $dict['blk'] : [];
        $warnings = [];

        $rawName = (string) ($spec['n'] ?? ($req['n'] ?? ($material?->name ?? "MATERIAL {$code}")));
        $upperName = mb_strtoupper(trim($rawName));

        $etaLabel = $etaDate instanceof Carbon
            ? mb_strtoupper($this->formatLongDate($etaDate))
            : '[ISI TANGGAL]';

        $kurs = $this->buildKursBlock();
        if ($kurs['warning'] !== null) {
            $warnings[] = $kurs['warning'];
        }

        $headerLines = [
            '- BAHAN KIMIA '.$upperName,
            '- SCHEDULE SUPPLY PALING LAMBAT TANGGAL '.$etaLabel,
            '- DIUTAMAKAN PRODUK BERSTANDAR SNI',
            "- KONDISI PENYERAHAN DDP GUDANG PKT BONTANG\n  INCOTERM 2020",
            '          ========RAC========',
            "- MATERIAL HARUS DIQUALITY CONTROL OLEH\n  DEPT. PPE - PT.PUPUK KALTIM",
            $kurs['text'],
        ];

        $groups = [];
        $formula = is_array($spec) && ! empty($spec['f']) && trim((string) $spec['f']) !== '-'
            ? mb_strtoupper(trim((string) $spec['f']))
            : '';

        if (is_array($spec)) {
            $specLines = [
                $upperName.($formula !== '' && ! str_contains($upperName, $formula) ? " ( {$formula} )" : ''),
            ];

            if (is_array($spec['r'] ?? null) && $spec['r'] !== []) {
                $specLines[] = 'KOMPOSISI MATERIAL :';
                $rows = [];
                foreach ($spec['r'] as $row) {
                    $param = (string) ($row[0] ?? '');
                    $unit = (string) ($row[1] ?? '');
                    $val = (string) ($row[2] ?? '');
                    $method = (string) ($row[3] ?? '');
                    $rows[] = [$param, $this->formatSpecValue($val, $unit), $method];
                }
                $maxLen = max(array_map(static fn (array $r): int => mb_strlen($r[0]), $rows));
                foreach ($rows as $r) {
                    $specLines[] = $this->mbStrPad($r[0], $maxLen).' : '.$r[1];
                }
            } elseif (is_array($spec['raw'] ?? null) && $spec['raw'] !== []) {
                $specLines[] = 'SPESIFIKASI :';
                foreach ($spec['raw'] as $rawLine) {
                    $specLines[] = (string) $rawLine;
                }
                $warnings[] = 'Tabel spesifikasi material ini berbentuk per merek atau tidak seragam. Cocokkan kembali dengan PDF spesifikasi sebelum PR dirilis.';
            }

            $packaging = trim((string) ($material?->packaging_label ?? ($req['kms'] ?? '')));
            if ($packaging !== '') {
                $specLines[] = 'KEMASAN : '.$packaging;
            } else {
                $specLines[] = 'KEMASAN : [ISI KEMASAN]';
                $warnings[] = 'Kemasan material belum diisi pada master material, sehingga bagian [ISI KEMASAN] perlu dilengkapi.';
            }

            $groups[] = implode("\n", $specLines);

            if (is_array($spec['r'] ?? null)) {
                $methodRows = [];
                foreach ($spec['r'] as $row) {
                    $m = trim((string) ($row[3] ?? ''));
                    if ($m !== '') {
                        $methodRows[] = [(string) ($row[0] ?? ''), mb_strtoupper($m)];
                    }
                }
                if ($methodRows !== []) {
                    $maxLen = max(array_map(static fn (array $r): int => mb_strlen($r[0]), $methodRows));
                    $mLines = ['METODE ANALISA'];
                    foreach ($methodRows as $mr) {
                        $mLines[] = $this->mbStrPad($mr[0], $maxLen).' : '.$mr[1];
                    }
                    $groups[] = implode("\n", $mLines);
                }
            }

            if (is_array($spec['c'] ?? null) && $spec['c'] !== []) {
                $noteLines = ['CATATAN SPESIFIKASI'];
                foreach ($spec['c'] as $cLine) {
                    $noteLines[] = mb_strtoupper((string) $cLine);
                }
                $groups[] = implode("\n", $noteLines);
            }

            if (! empty($spec['b'])) {
                $brandRaw = preg_replace('/\s+or\s+equal/i', ', OR EQUAL', (string) $spec['b']) ?? (string) $spec['b'];
                $brands = array_values(array_filter(array_map('trim', explode(',', $brandRaw))));
                if ($brands !== []) {
                    $bLines = ['MARKET BRAND :'];
                    foreach ($brands as $b) {
                        $bLines[] = '- '.mb_strtoupper($b);
                    }
                    $groups[] = implode("\n", $bLines);
                }
            }
        } elseif (is_array($req) && ! empty($req['own'])) {
            $groups[] = $this->cleanText((string) $req['own']);
        } else {
            $groups[] = $upperName."\n[ISI SPESIFIKASI]";
            $warnings[] = 'Material belum terdaftar di Buku Spesifikasi Rev 2, sehingga bagian spesifikasi perlu diisi manual.';
        }

        if (is_array($req)) {
            $reqKeys = ! empty($req['own'])
                ? ['k3', 'b3', 'kh']
                : ['coa', 'kim', 'pk', 'k3', 'b3', 'kh', 'sp', 'tol'];

            foreach ($reqKeys as $key) {
                $blockName = $req[$key] ?? null;
                if (is_string($blockName) && isset($blocks[$blockName])) {
                    $groups[] = $this->tidyBlock((string) $blocks[$blockName]);
                }
            }
        } else {
            $warnings[] = 'Material belum terdaftar di kamus kelengkapan persyaratan kimia, sehingga bagian persyaratan perlu dilengkapi manual.';
        }

        return [
            'material_code' => $code,
            'material_name' => $rawName,
            'header_note' => implode("\n", $headerLines),
            'item_text' => mb_strtoupper(implode("\n\n", $groups)),
            'warnings' => $warnings,
            'has_b3' => is_array($req) && ! empty($req['b3']),
            'has_k3' => is_array($req) && ! empty($req['k3']),
            'has_spec' => is_array($spec),
        ];
    }

    /**
     * @return array{text: string, warning: ?string}
     */
    public function buildKursBlock(): array
    {
        $rate = Schema::hasTable('planning_tax_rates') ? PlanningTaxRate::latestActive() : null;

        if (! $rate instanceof PlanningTaxRate) {
            return [
                'text' => '- PERIODE DAN KURS: [ISI KURS MINGGU BERJALAN]',
                'warning' => 'Kurs Pajak Bea Cukai mingguan belum diisi. Klik "Atur Kurs Pajak" atau lengkapi kurs secara manual.',
            ];
        }

        $start = mb_strtoupper($this->formatLongDate($rate->period_start));
        $end = mb_strtoupper($this->formatLongDate($rate->period_end));

        $fmt = static fn (float $n): string => $n > 0 ? number_format($n, 2, ',', '.') : '[ISI]';

        $text = implode("\n", [
            "- PERIODE : TGL {$start} S/D {$end}",
            '  CURRENCY 1 USD = RP. '.$fmt((float) $rate->usd_rate),
            '  CURRENCY 1 EUR = RP. '.$fmt((float) $rate->eur_rate),
            '  CURRENCY 1 JPY = RP. '.$fmt((float) $rate->jpy_rate),
            '  CURRENCY 1 SGD = RP. '.$fmt((float) $rate->sgd_rate),
        ]);

        $warning = ! $rate->isValidForDate()
            ? 'Kurs Pajak tersimpan berlaku '.$this->formatLongDate($rate->period_start).' s/d '.$this->formatLongDate($rate->period_end).' (di luar minggu berjalan). Perbarui melalui tombol Atur Kurs Pajak.'
            : null;

        return [
            'text' => $text,
            'warning' => $warning,
        ];
    }

    public function formatLongDate(Carbon $date): string
    {
        return $date->day.' '.(self::BULAN[$date->month] ?? $date->format('F')).' '.$date->year;
    }

    /**
     * @return array<string, mixed>
     */
    protected function loadDictionary(): array
    {
        if ($this->dictionary !== null) {
            return $this->dictionary;
        }

        $path = database_path('data/planning_prtext.json');
        if (! is_file($path)) {
            return $this->dictionary = ['spec' => [], 'req' => [], 'blk' => []];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return $this->dictionary = is_array($decoded) ? $decoded : ['spec' => [], 'req' => [], 'blk' => []];
    }

    protected function formatSpecValue(string $value, string $unit): string
    {
        $cleanUnit = trim($unit) === '-' ? '' : trim($unit);
        $cleanUnit = preg_replace('/%\s*-?\s*wt/i', '% WT', $cleanUnit) ?? $cleanUnit;
        $cleanUnit = preg_replace('/^ppm$/i', 'PPM', $cleanUnit) ?? $cleanUnit;
        $cleanUnit = preg_replace('/^cp$/i', 'CP', $cleanUnit) ?? $cleanUnit;

        if (preg_match('/^(Min|Max)\.?\s*(.+)$/i', trim($value), $matches)) {
            return trim($matches[2]).($cleanUnit !== '' ? ' '.$cleanUnit : '').' '.mb_strtoupper($matches[1]);
        }

        return trim($value).($cleanUnit !== '' ? ' '.$cleanUnit : '');
    }

    protected function cleanText(string $text): string
    {
        $normalized = str_replace(["\u{2013}", "\u{2014}", "\u{2018}", "\u{2019}", "\u{201C}", "\u{201D}"], ['-', '-', "'", "'", '"', '"'], $text);
        $lines = array_map(static fn (string $l): string => rtrim($l), explode("\n", $normalized));

        return trim(implode("\n", $lines));
    }

    protected function tidyBlock(string $text): string
    {
        $cleaned = $this->cleanText($text);
        $lines = array_map(
            static fn (string $l): string => preg_replace('/(\S) {2,}(?=\S)/', '$1 ', $l) ?? $l,
            explode("\n", $cleaned)
        );

        return implode("\n", $lines);
    }

    protected function mbStrPad(string $str, int $padLen): string
    {
        $diff = max(0, $padLen - mb_strlen($str));

        return $str.str_repeat(' ', $diff);
    }
}
