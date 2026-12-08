<?php

namespace App\Services;

use RuntimeException;
use setasign\Fpdi\Fpdi;

class PlanningSpekPdfService
{
    public function spekPath(string $materialCode): string
    {
        $clean = preg_replace('/[^A-Za-z0-9\-_]/', '', trim($materialCode)) ?: '';
        $bundledPath = database_path("data/planning-spek/{$clean}.pdf");

        if ($clean !== '' && is_file($bundledPath)) {
            return $bundledPath;
        }

        return storage_path("app/private/planning-spek/{$clean}.pdf");
    }

    public function hasSpekPdf(string $materialCode): bool
    {
        $path = $this->spekPath($materialCode);

        return $materialCode !== '' && is_file($path);
    }

    /**
     * Mengembalikan biner PDF spesifikasi resmi (otomatis menggabungkan beberapa file bila PR memuat multi-material).
     *
     * @param  list<string>  $materialCodes
     */
    public function buildMergedPdfBinary(array $materialCodes): string
    {
        $existingPaths = [];
        foreach (array_values(array_unique($materialCodes)) as $code) {
            $path = $this->spekPath((string) $code);
            if (is_file($path)) {
                $existingPaths[] = $path;
            }
        }

        if ($existingPaths === []) {
            throw new RuntimeException('Berkas PDF spesifikasi resmi belum tersedia untuk kode material yang dipilih.');
        }

        if (count($existingPaths) === 1) {
            return (string) file_get_contents($existingPaths[0]);
        }

        $fpdi = new Fpdi;
        foreach ($existingPaths as $path) {
            $pageCount = $fpdi->setSourceFile($path);
            for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                $tplId = $fpdi->importPage($pageNo);
                $size = $fpdi->getTemplateSize($tplId);
                $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
                $fpdi->AddPage($orientation, [$size['width'], $size['height']]);
                $fpdi->useTemplate($tplId);
            }
        }

        return (string) $fpdi->Output('S');
    }
}
