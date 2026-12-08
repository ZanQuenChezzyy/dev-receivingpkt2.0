<?php

namespace App\Services;

use App\Models\PlanningPurchaseRequisition;
use App\Models\PlanningTkdnForm;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PlanningTkdnFormService
{
    /** @var array<int, string> */
    private const ROMAN_MONTHS = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    /**
     * Mengambil template isian TKDN terakhir untuk kode material yang sama (Manufacture, Ref, TKDN, BMP, Kategori, Min).
     *
     * @return ?array<string, string>
     */
    public function resolvePreviousItemTemplate(string $materialCode): ?array
    {
        if (! Schema::hasTable('planning_tkdn_forms')) {
            return null;
        }

        $code = trim($materialCode);
        $forms = PlanningTkdnForm::query()->latest('id')->limit(100)->get();

        foreach ($forms as $form) {
            foreach ((array) $form->items_json as $item) {
                if (trim((string) ($item['code'] ?? '')) === $code) {
                    return [
                        'manuf' => (string) ($item['manuf'] ?? ''),
                        'spec' => (string) ($item['spec'] ?? ''),
                        'ref' => (string) ($item['ref'] ?? ''),
                        'tkdn' => (string) ($item['tkdn'] ?? ''),
                        'bmp' => (string) ($item['bmp'] ?? '-'),
                        'kat' => (string) ($item['kat'] ?? ''),
                        'min' => (string) ($item['min'] ?? ''),
                        'notes' => (string) ($form->notes ?? ''),
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Membuat Form TKDN resmi bernomor urut otomatis per tahun (001/TKDN/D28600/ROM/TAHUN) + menerbitkan PDF-nya.
     *
     * @param  array<string, mixed>  $input
     */
    public function createForm(User $actor, array $input, string $disk = 'local'): PlanningTkdnForm
    {
        $items = array_values((array) ($input['items'] ?? []));
        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => 'Minimal satu item material wajib tercantum pada Form TKDN.',
            ]);
        }

        foreach ($items as $it) {
            if (trim((string) ($it['cek'] ?? '')) === '') {
                throw ValidationException::withMessages([
                    'items' => 'Tanggal cek database P3DN Kemenperin wajib diisi pada setiap item.',
                ]);
            }
        }

        $formDate = ! empty($input['form_date']) ? Carbon::parse((string) $input['form_date']) : now();
        $year = (int) $formDate->year;
        $roman = self::ROMAN_MONTHS[(int) $formDate->month] ?? 'I';

        $totalValue = 0.0;
        foreach ($items as $it) {
            $totalValue += (float) ($it['total'] ?? 0);
        }

        $prNumber = trim((string) ($input['pr_number'] ?? ''));
        $pr = ($prNumber !== '' && Schema::hasTable('planning_purchase_requisitions'))
            ? PlanningPurchaseRequisition::query()->where('pr_number', $prNumber)->first()
            : null;

        /** @var PlanningTkdnForm $form */
        $form = DB::transaction(function () use ($actor, $input, $items, $formDate, $year, $roman, $totalValue, $prNumber, $pr): PlanningTkdnForm {
            $maxSeq = (int) PlanningTkdnForm::query()
                ->where('sequence_year', $year)
                ->max('sequence_no');
            $nextSeq = $maxSeq + 1;

            $formNumber = str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT)."/TKDN/D28600/{$roman}/{$year}";

            return PlanningTkdnForm::query()->create([
                'form_number' => $formNumber,
                'sequence_year' => $year,
                'sequence_no' => $nextSeq,
                'form_date' => $formDate->toDateString(),
                'planning_purchase_requisition_id' => $pr?->id,
                'pr_number' => $prNumber !== '' ? $prNumber : null,
                'procurement_name' => trim((string) ($input['procurement_name'] ?? 'Pengadaan Bahan Kimia')),
                'requesting_unit_name' => trim((string) ($input['requesting_unit_name'] ?? 'PP&P')),
                'estimated_need_label' => trim((string) ($input['estimated_need_label'] ?? '')),
                'total_value_idr' => round($totalValue, 2),
                'items_json' => $items,
                'notes' => $input['notes'] ?? null,
                'created_by' => $actor->id,
            ]);
        });

        $pdfBinary = $this->renderPdfBinary($form);
        $safeFileName = 'Form_TKDN_'.str_replace('/', '-', $form->form_number).'.pdf';
        $relativePath = "planning-folders/tkdn/{$safeFileName}";
        Storage::disk($disk)->put($relativePath, $pdfBinary);

        $form->forceFill(['pdf_path' => $relativePath])->save();

        return $form;
    }

    public function renderPdfBinary(PlanningTkdnForm $form): string
    {
        $logoDataUri = null;
        $logoPath = public_path('images/planning/tkdn-logo.png');
        if (is_file($logoPath)) {
            $logoDataUri = 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath));
        }

        return Pdf::loadView('pdf.planning.tkdn_official', [
            'form' => $form,
            'logoDataUri' => $logoDataUri,
            'items' => (array) $form->items_json,
        ])->setPaper('letter', 'landscape')->output();
    }
}
