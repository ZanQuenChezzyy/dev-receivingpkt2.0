<?php

namespace App\Services;

use App\Models\PlanningPrDocument;
use App\Models\PlanningPurchaseRequisition;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class PlanningPrFolderGeneratorService
{
    /**
     * Menghasilkan berkas PDF standar Folder PR (OE, SPEK, TEKS_PR, serta FORM_TKDN otomatis bila nilai OE > Rp1 Miliar).
     *
     * @return list<PlanningPrDocument>
     */
    public function generateFolderDocuments(
        PlanningPurchaseRequisition $pr,
        ?User $actor = null,
        string $disk = 'local',
    ): array {
        $pr->recalculateTotals();
        $pr->loadMissing(['items', 'pic']);

        $folderKey = preg_replace('/[^A-Za-z0-9\-_]/', '_', $pr->folderIdentifier()) ?: ('PR_'.$pr->id);
        $baseDir = "planning-folders/{$folderKey}";

        $templates = [
            'OE' => [
                'view' => 'pdf.planning.oe',
                'file_name' => "01_OE_{$folderKey}.pdf",
            ],
            'SPEK' => [
                'view' => 'pdf.planning.spek',
                'file_name' => "02_SPEK_{$folderKey}.pdf",
            ],
            'TEKS_PR' => [
                'view' => 'pdf.planning.teks_pr',
                'file_name' => "03_TEKS_PR_{$folderKey}.pdf",
            ],
        ];

        if ($pr->requires_tkdn) {
            $templates['FORM_TKDN'] = [
                'view' => 'pdf.planning.form_tkdn',
                'file_name' => "04_FORM_TKDN_{$folderKey}.pdf",
            ];
        } else {
            $pr->documents()
                ->where('doc_type', 'FORM_TKDN')
                ->where('is_auto_generated', true)
                ->delete();
        }

        $generated = [];

        foreach ($templates as $docType => $config) {
            $pdfBinary = Pdf::loadView($config['view'], ['pr' => $pr])
                ->setPaper('a4', 'portrait')
                ->output();

            $filePath = "{$baseDir}/{$config['file_name']}";
            Storage::disk($disk)->put($filePath, $pdfBinary);

            $generated[] = PlanningPrDocument::query()->updateOrCreate(
                [
                    'planning_purchase_requisition_id' => $pr->id,
                    'doc_type' => $docType,
                ],
                [
                    'file_name' => $config['file_name'],
                    'file_path' => $filePath,
                    'disk' => $disk,
                    'is_auto_generated' => true,
                    'generated_by' => $actor?->id,
                ],
            );
        }

        return $generated;
    }
}
