<?php

namespace App\Services;

use App\Models\DeliveryOrderReceipt;
use App\Models\GrsRdtv;
use App\Models\GrsRdtvItem;
use App\Models\InvoicingReceipt;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GrsRdtvProcessingService
{
    /** @var array<string, array<string, mixed>> */
    protected array $parsedUploadMetaCache = [];

    public function __construct(
        public InvoicingAssignmentService $assignmentService,
        public GrsPdfParserService $pdfParser,
    ) {}

    /**
     * Mengekstrak metadata dari isi berkas PDF yang diunggah (tanpa fallback ke nama file)
     * agar pencocokan DO berbasis isi dokumen akurat dan tidak tertipu salah nama file.
     *
     * @return array<string, mixed>
     */
    public function extractUploadMetadata(UploadedFile $file): array
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            return [];
        }

        $cacheKey = $realPath.'|'.(@filesize($realPath) ?: 0).'|'.(@filemtime($realPath) ?: 0);
        if (isset($this->parsedUploadMetaCache[$cacheKey])) {
            return $this->parsedUploadMetaCache[$cacheKey];
        }

        $slip = [];
        $verif = [];

        try {
            $slip = $this->pdfParser->parse($realPath);
        } catch (\Throwable $e) {
            report($e);
        }

        if (blank($slip['no_gr_103'] ?? null) || blank($slip['no_po'] ?? null)) {
            try {
                // Wajib kirim originalFilename = null agar tidak menebak PO dari nama file yang mungkin salah
                $verif = $this->pdfParser->parseVerifikasiGrs($realPath, null);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $verifNoPo = ($verif['no_po_from_filename'] ?? false) || ($verif['detection_source'] ?? 'none') === 'filename'
            ? null
            : ($verif['no_po'] ?? null);

        $meta = [
            'no_grs' => $this->firstNonEmpty($slip['no_grs'] ?? null, $verif['no_grs'] ?? null),
            'no_rdtv' => $this->firstNonEmpty($slip['no_rdtv'] ?? null, $verif['no_rdtv'] ?? null),
            'no_gr_103' => $this->firstNonEmpty($slip['no_gr_103'] ?? null, $verif['no_gr_103'] ?? null),
            'no_po' => $this->firstNonEmpty($slip['no_po'] ?? null, $verifNoPo),
            'no_do' => $this->firstNonEmpty($slip['no_do'] ?? null, $verif['no_do'] ?? null),
            'tanggal_penerimaan' => $this->normalizeDateYmd($slip['tanggal_penerimaan'] ?? null),
            'vendor_name' => $this->firstNonEmpty($slip['vendor_name'] ?? null, $verif['vendor_name'] ?? null),
            'material_code' => $this->firstNonEmpty($slip['material_code'] ?? null),
            'nama_barang' => $this->firstNonEmpty($slip['nama_barang'] ?? null),
        ];

        $this->parsedUploadMetaCache[$cacheKey] = $meta;

        return $meta;
    }

    /**
     * Mencocokkan berkas GRS/RDTV ke DeliveryOrderReceipt yang tepat berdasarkan nama dokumen,
     * atau secara otomatis lewat metadata isi PDF (GR 103, PO + No. Surat Jalan, PO + Tanggal Penerimaan,
     * PO + kesesuaian material, PO tunggal, maupun No. SJ + Tanggal Penerimaan) apabila nama berkas
     * tidak ditemukan atau salah menunjuk DO dari PO/GR 103 lain.
     *
     * @param  array<string, mixed>  $metadata
     * @return array{
     *     do: ?DeliveryOrderReceipt,
     *     original_document_code: string,
     *     resolved_document_code: string,
     *     was_auto_renamed: bool,
     *     was_mismatched_do: bool,
     *     mismatched_document_code: ?string,
     *     mismatched_do_pos: array<int, string>,
     *     match_strategy: 'exact'|'exact_ci'|'gr_103'|'po_and_do'|'po_and_received_date'|'po_and_item_signature'|'po_unique'|'do_and_date'|'not_found'|'ambiguous',
     *     match_reason: ?string,
     *     ambiguous_candidates: array<int, string>
     * }
     */
    public function resolveDeliveryOrderForDocument(
        string $rawDocumentCode,
        array $metadata = [],
        ?string $category = null,
    ): array {
        $originalCode = $this->stripStoredFilenameSuffix(trim($rawDocumentCode));
        $noGr103 = trim((string) ($metadata['no_gr_103'] ?? ''));
        $noPo = trim((string) ($metadata['no_po'] ?? ''));
        $noDo = trim((string) ($metadata['no_do'] ?? ''));
        $tanggalPenerimaan = $this->normalizeDateYmd($metadata['tanggal_penerimaan'] ?? null);
        $vendorName = trim((string) ($metadata['vendor_name'] ?? ''));
        $materialCode = trim((string) ($metadata['material_code'] ?? ''));
        $namaBarang = trim((string) ($metadata['nama_barang'] ?? ''));
        $uploadedDocNo = trim((string) (strtoupper((string) $category) === 'RDTV'
            ? ($metadata['no_rdtv'] ?? '')
            : ($metadata['no_grs'] ?? '')));

        $relations = $this->getDoEagerRelations();
        $hasQr103Column = Schema::hasColumn('delivery_order_receipts', 'qr_103_code');

        $exactDo = null;
        $exactMatchStrategy = 'exact';
        if ($originalCode !== '') {
            $exactDo = DeliveryOrderReceipt::with($relations)
                ->where('document_code', $originalCode)
                ->first();

            if (! $exactDo) {
                $exactDo = DeliveryOrderReceipt::with($relations)
                    ->whereRaw('LOWER(TRIM(document_code)) = ?', [strtolower($originalCode)])
                    ->first();
                if ($exactDo) {
                    $exactMatchStrategy = 'exact_ci';
                }
            }
        }

        $wasMismatchedDo = false;
        $mismatchedDocumentCode = null;
        $mismatchedDoPos = [];
        $excludedDoId = null;

        if ($exactDo) {
            $exactDoPos = $this->extractDoPoNumbers($exactDo);
            $gr103Conflict = $noGr103 !== ''
                && $hasQr103Column
                && filled($exactDo->qr_103_code)
                && ! $this->qr103Matches($exactDo->qr_103_code, $noGr103);
            $poConflict = $noPo !== ''
                && $exactDoPos !== []
                && ! in_array($noPo, $exactDoPos, true);

            if ($poConflict) {
                $wasMismatchedDo = true;
                $mismatchedDocumentCode = (string) $exactDo->document_code;
                $mismatchedDoPos = $exactDoPos;
                $excludedDoId = $exactDo->id;
            } else {
                // Soft conflict GR 103: 1 DO di SAP dapat memiliki beberapa GR (103) parsial berbeda.
                // Hanya alihkan apabila ada DO LAIN yang secara eksplisit memiliki Nomor GR (103) dari PDF.
                if ($gr103Conflict) {
                    $gr103Alternatives = $this->findAlternativeDosByGr103($noGr103, $noPo, $relations, $exactDo->id);
                    if ($gr103Alternatives->count() === 1) {
                        return $this->buildResolutionResult(
                            do: $gr103Alternatives->first(),
                            originalCode: $originalCode,
                            strategy: 'gr_103',
                            reason: "Ditemukan otomatis melalui Nomor GR (103) {$noGr103} (nama file sebelumnya menunjuk {$exactDo->document_code})",
                            wasMismatchedDo: true,
                            mismatchedDocumentCode: (string) $exactDo->document_code,
                            mismatchedDoPos: $exactDoPos,
                        );
                    }
                }

                // Soft conflict: PO sama, tetapi No. Surat Jalan berbeda — hanya alihkan jika ada DO lain di PO yang sama yg cocok persis No. SJ
                $softDoConflict = $noPo !== ''
                    && $noDo !== ''
                    && filled($exactDo->delivery_order_no)
                    && ! $this->doNumbersMatch($exactDo->delivery_order_no, $noDo);

                if ($softDoConflict) {
                    $altCandidates = $this->fetchPoCandidateDos($noPo, $relations, $exactDo->id)
                        ->filter(fn (DeliveryOrderReceipt $cand): bool => $this->doNumbersMatch($cand->delivery_order_no, $noDo)
                            || $this->documentCodeContainsDoToken($cand->document_code, $noDo))
                        ->values();

                    if ($altCandidates->count() > 1) {
                        $altCandidates = $this->narrowCandidates(
                            $altCandidates,
                            $tanggalPenerimaan,
                            $materialCode,
                            $namaBarang,
                            $category,
                            $uploadedDocNo,
                        );
                    }

                    if ($altCandidates->count() === 1) {
                        $altDo = $altCandidates->first();

                        return $this->buildResolutionResult(
                            do: $altDo,
                            originalCode: $originalCode,
                            strategy: 'po_and_do',
                            reason: "Ditemukan otomatis melalui PO {$noPo} & No. Surat Jalan {$noDo} (nama file sebelumnya menunjuk {$exactDo->document_code})",
                            wasMismatchedDo: true,
                            mismatchedDocumentCode: (string) $exactDo->document_code,
                            mismatchedDoPos: $exactDoPos,
                        );
                    }
                }

                $canonical = (string) ($exactDo->document_code ?: $originalCode);

                return [
                    'do' => $exactDo,
                    'original_document_code' => $originalCode,
                    'resolved_document_code' => $canonical,
                    'was_auto_renamed' => $canonical !== $originalCode,
                    'was_mismatched_do' => false,
                    'mismatched_document_code' => null,
                    'mismatched_do_pos' => [],
                    'match_strategy' => $exactMatchStrategy,
                    'match_reason' => $canonical !== $originalCode
                        ? "Huruf/spasi nama dokumen disesuaikan dengan {$canonical}"
                        : null,
                    'ambiguous_candidates' => [],
                ];
            }
        }

        // Tier 1: Cocokkan lewat Nomor GR (103) -> qr_103_code (paling unik)
        if ($noGr103 !== '' && $hasQr103Column) {
            $gr103Candidates = $this->findAlternativeDosByGr103($noGr103, $noPo, $relations, $excludedDoId);

            if ($gr103Candidates->count() === 1) {
                return $this->buildResolutionResult(
                    do: $gr103Candidates->first(),
                    originalCode: $originalCode,
                    strategy: 'gr_103',
                    reason: "Ditemukan otomatis melalui Nomor GR (103) {$noGr103}",
                    wasMismatchedDo: $wasMismatchedDo,
                    mismatchedDocumentCode: $mismatchedDocumentCode,
                    mismatchedDoPos: $mismatchedDoPos,
                );
            }
        }

        // Pool kandidat berdasarkan PO
        $poCandidates = $noPo !== ''
            ? $this->fetchPoCandidateDos($noPo, $relations, $excludedDoId)
            : collect();

        // Tier 2: PO + No. Surat Jalan / DO
        if ($poCandidates->isNotEmpty() && $noDo !== '') {
            $byDo = $poCandidates
                ->filter(fn (DeliveryOrderReceipt $cand): bool => $this->doNumbersMatch($cand->delivery_order_no, $noDo)
                    || $this->documentCodeContainsDoToken($cand->document_code, $noDo))
                ->values();

            if ($byDo->count() === 1) {
                return $this->buildResolutionResult(
                    do: $byDo->first(),
                    originalCode: $originalCode,
                    strategy: 'po_and_do',
                    reason: "Ditemukan otomatis melalui PO {$noPo} & No. Surat Jalan {$noDo}",
                    wasMismatchedDo: $wasMismatchedDo,
                    mismatchedDocumentCode: $mismatchedDocumentCode,
                    mismatchedDoPos: $mismatchedDoPos,
                );
            }

            if ($byDo->count() > 1) {
                $narrowed = $this->narrowCandidates($byDo, $tanggalPenerimaan, $materialCode, $namaBarang, $category, $uploadedDocNo);
                if ($narrowed->count() === 1) {
                    return $this->buildResolutionResult(
                        do: $narrowed->first(),
                        originalCode: $originalCode,
                        strategy: 'po_and_do',
                        reason: "Ditemukan otomatis melalui PO {$noPo} & No. Surat Jalan {$noDo}",
                        wasMismatchedDo: $wasMismatchedDo,
                        mismatchedDocumentCode: $mismatchedDocumentCode,
                        mismatchedDoPos: $mismatchedDoPos,
                    );
                }
            }
        }

        // Tier 3: PO + Tanggal Penerimaan
        if ($poCandidates->isNotEmpty() && $tanggalPenerimaan !== null) {
            $byDate = $poCandidates
                ->filter(fn (DeliveryOrderReceipt $cand): bool => $cand->received_date?->toDateString() === $tanggalPenerimaan)
                ->values();

            if ($byDate->count() === 1) {
                return $this->buildResolutionResult(
                    do: $byDate->first(),
                    originalCode: $originalCode,
                    strategy: 'po_and_received_date',
                    reason: "Ditemukan otomatis melalui PO {$noPo} & Tanggal Penerimaan {$tanggalPenerimaan}",
                    wasMismatchedDo: $wasMismatchedDo,
                    mismatchedDocumentCode: $mismatchedDocumentCode,
                    mismatchedDoPos: $mismatchedDoPos,
                );
            }

            if ($byDate->count() > 1) {
                $narrowed = $this->narrowCandidates($byDate, null, $materialCode, $namaBarang, $category, $uploadedDocNo);
                if ($narrowed->count() === 1) {
                    return $this->buildResolutionResult(
                        do: $narrowed->first(),
                        originalCode: $originalCode,
                        strategy: 'po_and_received_date',
                        reason: "Ditemukan otomatis melalui PO {$noPo} & Tanggal Penerimaan {$tanggalPenerimaan}",
                        wasMismatchedDo: $wasMismatchedDo,
                        mismatchedDocumentCode: $mismatchedDocumentCode,
                        mismatchedDoPos: $mismatchedDoPos,
                    );
                }
            }
        }

        // Tier 4: PO + kesesuaian material
        if ($poCandidates->count() > 1 && ($materialCode !== '' || $namaBarang !== '')) {
            $byItem = $this->filterByItemSignature($poCandidates, $materialCode, $namaBarang);
            if ($byItem->count() === 1) {
                return $this->buildResolutionResult(
                    do: $byItem->first(),
                    originalCode: $originalCode,
                    strategy: 'po_and_item_signature',
                    reason: "Ditemukan otomatis melalui PO {$noPo} & kesesuaian material",
                    wasMismatchedDo: $wasMismatchedDo,
                    mismatchedDocumentCode: $mismatchedDocumentCode,
                    mismatchedDoPos: $mismatchedDoPos,
                );
            }
        }

        // Tier 5: Satu-satunya DO untuk PO tersebut (dengan pengaman anti-hijack pengiriman parsial berbeda)
        if ($poCandidates->count() === 1) {
            /** @var DeliveryOrderReceipt $single */
            $single = $poCandidates->first();
            $doDiffers = $noDo !== ''
                && filled($single->delivery_order_no)
                && ! $this->doNumbersMatch($single->delivery_order_no, $noDo);

            $isLikelyDifferentShipment = false;
            if ($doDiffers) {
                $dateDiffers = $tanggalPenerimaan !== null
                    && $single->received_date !== null
                    && $single->received_date->toDateString() !== $tanggalPenerimaan;
                $hasDifferentExistingDocNo = $this->doHasDifferentActiveDocNumber($single, $category, $uploadedDocNo);
                $isLikelyDifferentShipment = $dateDiffers || $hasDifferentExistingDocNo;
            }

            if (! $isLikelyDifferentShipment) {
                return $this->buildResolutionResult(
                    do: $single,
                    originalCode: $originalCode,
                    strategy: 'po_unique',
                    reason: "Ditemukan otomatis melalui satu-satunya DO untuk PO {$noPo}",
                    wasMismatchedDo: $wasMismatchedDo,
                    mismatchedDocumentCode: $mismatchedDocumentCode,
                    mismatchedDoPos: $mismatchedDoPos,
                );
            }
        }

        // Multi-DO PO: sebelum menyatakan ambigu, cek apakah tersisa 1 DO tanpa GRS yang tidak bertentangan dengan No. SJ / Tanggal Penerimaan
        if ($poCandidates->count() > 1) {
            $compatibleUnprocessed = $poCandidates
                ->filter(function (DeliveryOrderReceipt $cand) use ($category, $noDo, $tanggalPenerimaan): bool {
                    if ($this->doHasActiveCategoryItem($cand, $category)) {
                        return false;
                    }
                    if ($noDo !== '' && filled($cand->delivery_order_no) && ! $this->doNumbersMatch($cand->delivery_order_no, $noDo)) {
                        return false;
                    }
                    if ($tanggalPenerimaan !== null && $cand->received_date !== null && $cand->received_date->toDateString() !== $tanggalPenerimaan) {
                        return false;
                    }

                    return true;
                })
                ->values();

            if ($compatibleUnprocessed->count() === 1) {
                $picked = $compatibleUnprocessed->first();

                return $this->buildResolutionResult(
                    do: $picked,
                    originalCode: $originalCode,
                    strategy: 'po_and_item_signature',
                    reason: "Ditemukan otomatis melalui satu-satunya DO yang belum terproses pada PO {$noPo}",
                    wasMismatchedDo: $wasMismatchedDo,
                    mismatchedDocumentCode: $mismatchedDocumentCode,
                    mismatchedDoPos: $mismatchedDoPos,
                );
            }

            $candidateCodes = $poCandidates
                ->pluck('document_code')
                ->filter()
                ->values()
                ->all();

            return [
                'do' => null,
                'original_document_code' => $originalCode,
                'resolved_document_code' => $originalCode,
                'was_auto_renamed' => false,
                'was_mismatched_do' => $wasMismatchedDo,
                'mismatched_document_code' => $mismatchedDocumentCode,
                'mismatched_do_pos' => $mismatchedDoPos,
                'match_strategy' => 'ambiguous',
                'match_reason' => 'Ditemukan '.count($candidateCodes)." kandidat DO pada PO {$noPo} (".implode(', ', array_slice($candidateCodes, 0, 5)).'), perlu penyesuaian nama berkas secara manual.',
                'ambiguous_candidates' => $candidateCodes,
            ];
        }

        // Tier 6: Fallback tanpa PO menggunakan No. Surat Jalan (>= 4 karakter alfanumerik) + Tanggal Penerimaan
        $normalizedNoDo = $this->normalizeAlnum($noDo);
        if ($noPo === '' && strlen($normalizedNoDo) >= 4 && $tanggalPenerimaan !== null) {
            $byDoDate = DeliveryOrderReceipt::with($relations)
                ->whereNotNull('document_code')
                ->where('document_code', '!=', '')
                ->whereDate('received_date', $tanggalPenerimaan)
                ->when($excludedDoId !== null, fn (Builder $q) => $q->where('id', '!=', $excludedDoId))
                ->get()
                ->filter(fn (DeliveryOrderReceipt $cand): bool => $this->doNumbersMatch($cand->delivery_order_no, $noDo)
                    || $this->documentCodeContainsDoToken($cand->document_code, $noDo))
                ->values();

            if ($byDoDate->count() > 1 && $vendorName !== '') {
                $targetVendor = $this->normalizeVendorSnippet($vendorName);
                if ($targetVendor !== '') {
                    $byVendor = $byDoDate->filter(function (DeliveryOrderReceipt $cand) use ($targetVendor): bool {
                        foreach ($cand->deliveryOrderReceiptDetails as $det) {
                            $candVendor = $this->normalizeVendorSnippet((string) ($det->purchaseOrderIssued?->vendor_name ?? ''));
                            if ($candVendor !== '' && (str_contains($candVendor, $targetVendor) || str_contains($targetVendor, $candVendor))) {
                                return true;
                            }
                        }

                        return false;
                    })->values();
                    if ($byVendor->isNotEmpty()) {
                        $byDoDate = $byVendor;
                    }
                }
            }

            if ($byDoDate->count() === 1) {
                return $this->buildResolutionResult(
                    do: $byDoDate->first(),
                    originalCode: $originalCode,
                    strategy: 'do_and_date',
                    reason: "Ditemukan otomatis melalui No. Surat Jalan {$noDo} & Tanggal Penerimaan {$tanggalPenerimaan}",
                    wasMismatchedDo: $wasMismatchedDo,
                    mismatchedDocumentCode: $mismatchedDocumentCode,
                    mismatchedDoPos: $mismatchedDoPos,
                );
            }
        }

        $notFoundReason = null;
        if ($wasMismatchedDo) {
            $samePo = $noPo !== '' && $mismatchedDoPos !== [] && in_array($noPo, $mismatchedDoPos, true);
            $notFoundReason = $samePo
                ? "Nama berkas '{$originalCode}' cocok dengan PO {$noPo}, namun Nomor GR (103) {$noGr103} berbeda dari DO tersebut dan belum ditemukan pada DO lain."
                : "Nama berkas '{$originalCode}' terdaftar untuk PO ".($mismatchedDoPos !== [] ? implode(', ', $mismatchedDoPos) : 'lain')
                    .', namun isi dokumen PDF merujuk ke PO '.($noPo !== '' ? $noPo : '-').' yang belum memiliki DO di sistem.';
        }

        return [
            'do' => null,
            'original_document_code' => $originalCode,
            'resolved_document_code' => $originalCode,
            'was_auto_renamed' => false,
            'was_mismatched_do' => $wasMismatchedDo,
            'mismatched_document_code' => $mismatchedDocumentCode,
            'mismatched_do_pos' => $mismatchedDoPos,
            'match_strategy' => 'not_found',
            'match_reason' => $notFoundReason,
            'ambiguous_candidates' => [],
        ];
    }

    /**
     * @param  array<int, string>  $mismatchedDoPos
     * @return array{
     *     do: DeliveryOrderReceipt,
     *     original_document_code: string,
     *     resolved_document_code: string,
     *     was_auto_renamed: bool,
     *     was_mismatched_do: bool,
     *     mismatched_document_code: ?string,
     *     mismatched_do_pos: array<int, string>,
     *     match_strategy: 'exact'|'exact_ci'|'gr_103'|'po_and_do'|'po_and_received_date'|'po_and_item_signature'|'po_unique'|'do_and_date',
     *     match_reason: string,
     *     ambiguous_candidates: array<int, string>
     * }
     */
    protected function buildResolutionResult(
        DeliveryOrderReceipt $do,
        string $originalCode,
        string $strategy,
        string $reason,
        bool $wasMismatchedDo = false,
        ?string $mismatchedDocumentCode = null,
        array $mismatchedDoPos = [],
    ): array {
        $resolvedCode = (string) ($do->document_code ?: $originalCode);

        return [
            'do' => $do,
            'original_document_code' => $originalCode,
            'resolved_document_code' => $resolvedCode,
            'was_auto_renamed' => $resolvedCode !== $originalCode,
            'was_mismatched_do' => $wasMismatchedDo,
            'mismatched_document_code' => $mismatchedDocumentCode,
            'mismatched_do_pos' => $mismatchedDoPos,
            'match_strategy' => $strategy,
            'match_reason' => $reason,
            'ambiguous_candidates' => [],
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function getDoEagerRelations(): array
    {
        $relations = [
            'deliveryOrderReceiptDetails.purchaseOrderIssued',
            'grsRdtvItems.grsRdtv',
            'grsRdtvItems.invoicingReceipt',
            'qcHistories',
        ];

        if (Schema::hasTable('delivery_order_receipt_termins')) {
            $relations[] = 'termins';
        }

        return $relations;
    }

    /**
     * Mencari kandidat DO yang memiliki Nomor GR (103) cocok dengan isi PDF (termasuk akhiran 4 digit tahun fiskal).
     *
     * @param  array<int, string>  $relations
     * @return Collection<int, DeliveryOrderReceipt>
     */
    protected function findAlternativeDosByGr103(string $noGr103, string $noPo, array $relations, ?int $excludedDoId = null): Collection
    {
        return DeliveryOrderReceipt::with($relations)
            ->whereNotNull('document_code')
            ->where('document_code', '!=', '')
            ->where(function (Builder $q) use ($noGr103): void {
                $q->where('qr_103_code', $noGr103)
                    ->orWhere('qr_103_code', 'like', $noGr103.'%');
            })
            ->when($excludedDoId !== null, fn (Builder $q) => $q->where('id', '!=', $excludedDoId))
            ->get()
            ->filter(function (DeliveryOrderReceipt $cand) use ($noGr103, $noPo): bool {
                if (! $this->qr103Matches($cand->qr_103_code, $noGr103)) {
                    return false;
                }

                if ($noPo !== '') {
                    $candPos = $this->extractDoPoNumbers($cand);
                    if ($candPos !== [] && ! in_array($noPo, $candPos, true)) {
                        return false;
                    }
                }

                return true;
            })
            ->values();
    }

    /**
     * @param  array<int, string>  $relations
     * @return Collection<int, DeliveryOrderReceipt>
     */
    protected function fetchPoCandidateDos(string $noPo, array $relations, ?int $excludedDoId = null): Collection
    {
        return DeliveryOrderReceipt::with($relations)
            ->whereNotNull('document_code')
            ->where('document_code', '!=', '')
            ->where(function (Builder $q) use ($noPo): void {
                $q->whereHas('deliveryOrderReceiptDetails.purchaseOrderIssued', function (Builder $sub) use ($noPo): void {
                    $sub->where('purchase_order_no', $noPo);
                })->orWhere('document_code', 'like', $noPo.'-%');
            })
            ->when($excludedDoId !== null, fn (Builder $q) => $q->where('id', '!=', $excludedDoId))
            ->get()
            ->unique('id')
            ->values();
    }

    /**
     * @param  Collection<int, DeliveryOrderReceipt>  $candidates
     * @return Collection<int, DeliveryOrderReceipt>
     */
    protected function narrowCandidates(
        Collection $candidates,
        ?string $tanggalPenerimaan,
        string $materialCode,
        string $namaBarang,
        ?string $category,
        string $uploadedDocNo,
    ): Collection {
        $pool = $candidates;

        if ($tanggalPenerimaan !== null) {
            $byDate = $pool->filter(fn (DeliveryOrderReceipt $c): bool => $c->received_date?->toDateString() === $tanggalPenerimaan)->values();
            if ($byDate->count() === 1) {
                return $byDate;
            }
            if ($byDate->isNotEmpty()) {
                $pool = $byDate;
            }
        }

        if ($materialCode !== '' || $namaBarang !== '') {
            $byItem = $this->filterByItemSignature($pool, $materialCode, $namaBarang);
            if ($byItem->count() === 1) {
                return $byItem;
            }
            if ($byItem->isNotEmpty()) {
                $pool = $byItem;
            }
        }

        // Jika nomor GRS/RDTV yang diunggah belum ada di kandidat mana pun, utamakan DO yang belum punya item GRS/RDTV aktif
        if ($category !== null) {
            $matchingDocNo = $uploadedDocNo !== ''
                ? $pool->filter(fn (DeliveryOrderReceipt $c): bool => $this->doHasMatchingActiveDocNumber($c, $category, $uploadedDocNo))->values()
                : collect();

            if ($matchingDocNo->count() === 1) {
                return $matchingDocNo;
            }

            if ($matchingDocNo->isEmpty()) {
                $unprocessed = $pool->filter(fn (DeliveryOrderReceipt $c): bool => ! $this->doHasActiveCategoryItem($c, $category))->values();
                if ($unprocessed->count() === 1) {
                    return $unprocessed;
                }
            }
        }

        return $pool;
    }

    /**
     * @param  Collection<int, DeliveryOrderReceipt>  $candidates
     * @return Collection<int, DeliveryOrderReceipt>
     */
    protected function filterByItemSignature(Collection $candidates, string $materialCode, string $namaBarang): Collection
    {
        $cleanMat = strtoupper(trim($materialCode));
        $normDesc = $this->normalizeAlnum($namaBarang);
        $needleDesc = strlen($normDesc) >= 6 ? substr($normDesc, 0, 24) : '';

        return $candidates->filter(function (DeliveryOrderReceipt $cand) use ($cleanMat, $needleDesc): bool {
            foreach ($cand->deliveryOrderReceiptDetails as $det) {
                if ($cleanMat !== '') {
                    $detMat = strtoupper(trim((string) ($det->material_code ?? $det->purchaseOrderIssued?->material_code ?? '')));
                    if ($detMat !== '' && $detMat === $cleanMat) {
                        return true;
                    }
                }

                if ($needleDesc !== '') {
                    $detDesc = $this->normalizeAlnum((string) ($det->description ?? $det->purchaseOrderIssued?->description ?? ''));
                    if ($detDesc !== '' && (str_contains($detDesc, $needleDesc) || str_contains($needleDesc, substr($detDesc, 0, min(strlen($detDesc), 24))))) {
                        return true;
                    }
                }
            }

            return false;
        })->values();
    }

    /**
     * @return array<int, string>
     */
    protected function extractDoPoNumbers(DeliveryOrderReceipt $do): array
    {
        $do->loadMissing(['deliveryOrderReceiptDetails.purchaseOrderIssued']);

        return $do->deliveryOrderReceiptDetails
            ->map(fn ($det): string => trim((string) ($det->purchaseOrderIssued?->purchase_order_no ?? '')))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    protected function doHasActiveCategoryItem(DeliveryOrderReceipt $do, ?string $category): bool
    {
        $targetCat = strtoupper(trim((string) ($category ?: 'GRS')));
        $do->loadMissing(['grsRdtvItems.grsRdtv']);

        return $do->grsRdtvItems->contains(function (GrsRdtvItem $it) use ($targetCat): bool {
            return $it->grsRdtv !== null
                && strtoupper((string) $it->grsRdtv->category) === $targetCat
                && ! empty($it->file_path)
                && Storage::disk('public')->exists($it->file_path);
        });
    }

    protected function doHasDifferentActiveDocNumber(DeliveryOrderReceipt $do, ?string $category, string $uploadedDocNo): bool
    {
        $cleanTarget = trim($uploadedDocNo);
        if ($cleanTarget === '') {
            return false;
        }

        $targetCat = strtoupper(trim((string) ($category ?: 'GRS')));
        $isRdtv = $targetCat === 'RDTV';
        $do->loadMissing(['grsRdtvItems.grsRdtv', 'grsRdtvItems.invoicingReceipt']);

        foreach ($do->grsRdtvItems as $it) {
            if ($it->grsRdtv === null || strtoupper((string) $it->grsRdtv->category) !== $targetCat) {
                continue;
            }
            if (empty($it->file_path) || ! Storage::disk('public')->exists($it->file_path)) {
                continue;
            }

            $stored = $isRdtv ? $it->invoicingReceipt?->no_rdtv : $it->invoicingReceipt?->no_grs;
            if (filled($stored) && ! $this->docNoMatchesValue($stored, $cleanTarget)) {
                return true;
            }
        }

        return false;
    }

    protected function doHasMatchingActiveDocNumber(DeliveryOrderReceipt $do, ?string $category, string $uploadedDocNo): bool
    {
        $cleanTarget = trim($uploadedDocNo);
        if ($cleanTarget === '') {
            return false;
        }

        $targetCat = strtoupper(trim((string) ($category ?: 'GRS')));
        $isRdtv = $targetCat === 'RDTV';
        $do->loadMissing(['grsRdtvItems.grsRdtv', 'grsRdtvItems.invoicingReceipt']);

        foreach ($do->grsRdtvItems as $it) {
            if ($it->grsRdtv === null || strtoupper((string) $it->grsRdtv->category) !== $targetCat) {
                continue;
            }
            if (empty($it->file_path) || ! Storage::disk('public')->exists($it->file_path)) {
                continue;
            }

            $stored = $isRdtv ? $it->invoicingReceipt?->no_rdtv : $it->invoicingReceipt?->no_grs;
            if (filled($stored) && $this->docNoMatchesValue($stored, $cleanTarget)) {
                return true;
            }
        }

        return false;
    }

    protected function qr103Matches(?string $storedQr103, string $targetGr103): bool
    {
        $stored = preg_replace('/\D+/', '', (string) $storedQr103) ?? '';
        $target = preg_replace('/\D+/', '', $targetGr103) ?? '';

        if ($stored === '' || $target === '') {
            return false;
        }

        if ($stored === $target) {
            return true;
        }

        // Di database live, qr_103_code sering menyimpan 10 digit GR 103 + 4 digit tahun fiskal (contoh: 50078054712026)
        if (strlen($target) >= 8 && str_starts_with($stored, $target)) {
            $diff = strlen($stored) - strlen($target);

            return $diff === 0 || $diff === 4;
        }

        if (strlen($stored) >= 8 && str_starts_with($target, $stored)) {
            $diff = strlen($target) - strlen($stored);

            return $diff === 0 || $diff === 4;
        }

        return false;
    }

    protected function doNumbersMatch(?string $a, ?string $b): bool
    {
        $na = $this->normalizeAlnum($a);
        $nb = $this->normalizeAlnum($b);

        if ($na === '' || $nb === '') {
            return false;
        }

        if ($na === $nb) {
            return true;
        }

        if (ctype_digit($na) && ctype_digit($nb)) {
            $la = ltrim($na, '0');
            $lb = ltrim($nb, '0');

            return $la !== '' && $la === $lb;
        }

        return false;
    }

    protected function documentCodeContainsDoToken(?string $docCode, string $noDo): bool
    {
        $target = $this->normalizeAlnum($noDo);
        if (strlen($target) < 3) {
            return false;
        }

        $segments = preg_split('/[-_\/\s]+/', (string) $docCode) ?: [];
        foreach ($segments as $seg) {
            if ($this->doNumbersMatch($seg, $noDo)) {
                return true;
            }
        }

        return false;
    }

    protected function normalizeAlnum(?string $value): string
    {
        return strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', trim((string) $value)));
    }

    protected function normalizeVendorSnippet(?string $value): string
    {
        $clean = strtoupper(trim((string) $value));
        $clean = (string) preg_replace('/\b(?:PT|CV|TBK|PERSERO|UD|PD)\b\.?/i', '', $clean);

        return strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $clean));
    }

    protected function normalizeDateYmd(mixed $raw): ?string
    {
        if ($raw instanceof \DateTimeInterface) {
            return $raw->format('Y-m-d');
        }

        $val = trim((string) $raw);
        if ($val === '') {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $val, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                ? sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3])
                : null;
        }

        if (preg_match('/^(\d{1,2})[.\/-](\d{1,2})[.\/-](\d{2,4})$/', $val, $m)) {
            $year = (int) $m[3];
            if ($year < 100) {
                $year += 2000;
            }

            return checkdate((int) $m[2], (int) $m[1], $year)
                ? sprintf('%04d-%02d-%02d', $year, (int) $m[2], (int) $m[1])
                : null;
        }

        try {
            return Carbon::parse($val)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function firstNonEmpty(mixed ...$values): ?string
    {
        foreach ($values as $value) {
            $clean = trim((string) $value);
            if ($clean !== '') {
                return $clean;
            }
        }

        return null;
    }

    /**
     * Validasi daftar file GRS atau item RDTV sebelum disimpan.
     *
     * @param  array<int, mixed>  $files
     * @param  array<int, array<string, mixed>>  $items
     * @return array{
     *     has_errors: bool,
     *     error_body: ?string,
     *     uploaded_files: array<int, UploadedFile>,
     *     uploaded_items: array<int, array<string, mixed>>,
     *     auto_renamed: array<int, array{original: string, resolved: string, reason: ?string}>
     * }
     */
    public function validateUploads(string $category, array $files = [], array $items = []): array
    {
        $invalidDocuments = [];
        $alreadyProcessed = [];
        $duplicateDocuments = [];
        $unposted103Documents = [];
        $mismatchedDocuments = [];
        $ambiguousDocuments = [];
        $autoRenamedDocuments = [];
        $readyDocuments = [];
        $notFoundDocuments = [];
        $seen = [];

        $uniqueFiles = [];
        $uniqueItems = [];

        if ($category === 'GRS') {
            foreach ($files as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $rawDocumentCode = $this->extractDocumentCode($file);
                $meta = $this->extractUploadMetadata($file);
                $resolution = $this->resolveDeliveryOrderForDocument($rawDocumentCode, $meta, $category);
                $documentCode = $resolution['resolved_document_code'];
                $seenKey = strtolower($documentCode);

                if (in_array($seenKey, $seen, true)) {
                    $duplicateDocuments[] = $resolution['was_auto_renamed']
                        ? "{$resolution['original_document_code']} → {$documentCode}"
                        : $documentCode;

                    continue;
                }
                $seen[] = $seenKey;

                if ($resolution['do'] !== null && $resolution['was_auto_renamed']) {
                    $autoRenamedDocuments[] = [
                        'original' => $resolution['original_document_code'],
                        'resolved' => $documentCode,
                        'reason' => $resolution['match_reason'],
                    ];
                }

                $this->validateSingleDocument(
                    $resolution,
                    $category,
                    $file,
                    $alreadyProcessed,
                    $unposted103Documents,
                    $invalidDocuments,
                    $mismatchedDocuments,
                    $ambiguousDocuments,
                    $readyDocuments,
                    $notFoundDocuments,
                );

                $uniqueFiles[] = $file;
            }
        } elseif ($category === 'RDTV') {
            foreach ($items as $item) {
                $rawFile = $item['file'] ?? null;
                $file = is_array($rawFile) ? (array_values($rawFile)[0] ?? null) : $rawFile;

                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $rawDocumentCode = $this->extractDocumentCode($file);
                $meta = $this->extractUploadMetadata($file);
                $resolution = $this->resolveDeliveryOrderForDocument($rawDocumentCode, $meta, $category);
                $documentCode = $resolution['resolved_document_code'];
                $seenKey = strtolower($documentCode);

                if (in_array($seenKey, $seen, true)) {
                    $duplicateDocuments[] = $resolution['was_auto_renamed']
                        ? "{$resolution['original_document_code']} → {$documentCode}"
                        : $documentCode;

                    continue;
                }
                $seen[] = $seenKey;

                if ($resolution['do'] !== null && $resolution['was_auto_renamed']) {
                    $autoRenamedDocuments[] = [
                        'original' => $resolution['original_document_code'],
                        'resolved' => $documentCode,
                        'reason' => $resolution['match_reason'],
                    ];
                }

                $this->validateSingleDocument(
                    $resolution,
                    $category,
                    $file,
                    $alreadyProcessed,
                    $unposted103Documents,
                    $invalidDocuments,
                    $mismatchedDocuments,
                    $ambiguousDocuments,
                    $readyDocuments,
                    $notFoundDocuments,
                );

                $uniqueItems[] = [
                    'file' => $file,
                    'reason' => $item['reason'] ?? null,
                ];
            }
        }

        $errors = [];
        if (! empty($mismatchedDocuments)) {
            $mismatchedUnique = array_unique($mismatchedDocuments);
            $errors[] = '<b>Nama Dokumen Tidak Sesuai Isi PDF ('.count($mismatchedUnique).'):</b><br>&bull; '.implode('<br>&bull; ', $mismatchedUnique);
        }
        if (! empty($ambiguousDocuments)) {
            $ambiguousUnique = array_unique($ambiguousDocuments);
            $errors[] = '<b>Ditemukan Lebih dari 1 Kandidat DO ('.count($ambiguousUnique).'):</b><br>&bull; '.implode('<br>&bull; ', $ambiguousUnique);
        }
        if (! empty($unposted103Documents)) {
            $unposted103Unique = array_unique($unposted103Documents);
            $errors[] = '<b>Belum Post 103 ('.count($unposted103Unique).'):</b><br>&bull; '.implode('<br>&bull; ', $unposted103Unique);
        }
        if (! empty($invalidDocuments)) {
            $invalidUnique = array_unique($invalidDocuments);
            $errors[] = '<b>Belum kembali dari QC ('.count($invalidUnique).'):</b><br>&bull; '.implode('<br>&bull; ', $invalidUnique);
        }
        if (! empty($alreadyProcessed)) {
            $alreadyProcessedUnique = array_unique($alreadyProcessed);
            $errors[] = '<b>Sudah sukses diupload sebagai GRS sebelumnya ('.count($alreadyProcessedUnique).'):</b><br>&bull; '.implode('<br>&bull; ', $alreadyProcessedUnique);
        }
        if (! empty($duplicateDocuments)) {
            $duplicateUnique = array_unique($duplicateDocuments);
            $errors[] = '<b>Terdeteksi duplikat file yang sama ('.count($duplicateUnique).'):</b><br>&bull; '.implode('<br>&bull; ', $duplicateUnique);
        }

        if (! empty($errors)) {
            $infoMessages = [];
            if (! empty($autoRenamedDocuments)) {
                $renamedLines = array_map(
                    fn (array $r): string => "{$r['original']} → {$r['resolved']}".($r['reason'] ? " ({$r['reason']})" : ''),
                    $autoRenamedDocuments,
                );
                $infoMessages[] = '<b>Nama Dokumen Disesuaikan Otomatis ('.count($autoRenamedDocuments).'):</b><br>&bull; '.implode('<br>&bull; ', $renamedLines);
            }
            if (! empty($readyDocuments)) {
                $readyUnique = array_unique($readyDocuments);
                $infoMessages[] = '<b>Siap Diproses / Belum Terupload di GRS dan RDTV ('.count($readyUnique).'):</b><br>&bull; '.implode('<br>&bull; ', $readyUnique);
            }
            if (! empty($notFoundDocuments)) {
                $notFoundUnique = array_unique($notFoundDocuments);
                $infoMessages[] = '<b>Tidak Ditemukan di Sistem ('.count($notFoundUnique).'):</b><br>&bull; '.implode('<br>&bull; ', $notFoundUnique);
            }

            return [
                'has_errors' => true,
                'error_body' => implode('<br><br>', array_merge($errors, $infoMessages)),
                'uploaded_files' => [],
                'uploaded_items' => [],
                'auto_renamed' => $autoRenamedDocuments,
            ];
        }

        return [
            'has_errors' => false,
            'error_body' => null,
            'uploaded_files' => $uniqueFiles,
            'uploaded_items' => $uniqueItems,
            'auto_renamed' => $autoRenamedDocuments,
        ];
    }

    /**
     * Proses penyimpanan file fisik, pembuatan GrsRdtvItem, pembaruan status DO, dan pembuatan InvoicingReceipt.
     *
     * @param  array<int, UploadedFile>  $uploadedFiles
     * @param  array<int, array{file: UploadedFile, reason: ?string}>  $uploadedItems
     * @return array{
     *     matched: array<int, string>,
     *     not_found: array<int, string>,
     *     auto_renamed: array<int, array{original: string, resolved: string, reason: ?string}>,
     *     processed_count: int
     * }
     */
    public function processUploads(GrsRdtv $grsRdtv, array $uploadedFiles = [], array $uploadedItems = []): array
    {
        $category = $grsRdtv->category;
        $matchedDocs = [];
        $notFoundDocs = [];
        $autoRenamedDocs = [];

        if ($category === 'GRS' && ! empty($uploadedFiles)) {
            foreach ($uploadedFiles as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $rawDocumentCode = $this->extractDocumentCode($file);
                $meta = $this->extractUploadMetadata($file);
                $resolution = $this->resolveDeliveryOrderForDocument($rawDocumentCode, $meta, $category);
                $do = $resolution['do'];
                $documentCode = $resolution['resolved_document_code'];
                $uploadedNoGrs = $this->firstNonEmpty($meta['no_grs'] ?? null);

                if ($do) {
                    $updateDo = ['status' => $category];
                    if ($do->delay_reason === 'RDTV') {
                        $updateDo['delay_reason'] = null;
                        $updateDo['delay_notes'] = null;
                    }
                    $do->update($updateDo);
                    $matchedDocs[] = $documentCode;

                    if ($resolution['was_auto_renamed']) {
                        $autoRenamedDocs[] = [
                            'original' => $resolution['original_document_code'],
                            'resolved' => $documentCode,
                            'reason' => $resolution['match_reason'],
                        ];
                    }
                } else {
                    $notFoundDocs[] = $documentCode;
                }

                $reusableItem = $this->findReusableExistingItem($do, $documentCode, $category, $uploadedNoGrs);
                if ($reusableItem instanceof GrsRdtvItem) {
                    $this->replaceItemFile($reusableItem, $file);

                    continue;
                }

                $path = $this->storeDocumentFile($file, $documentCode);

                $grsRdtvItem = $grsRdtv->grsRdtvItems()->create([
                    'delivery_order_receipt_id' => $do?->id,
                    'document_code' => $documentCode,
                    'file_path' => $path,
                    'status' => $do ? 'Matched' : 'Not Found',
                    'reason' => null,
                ]);

                $this->createInvoicingReceiptFor($grsRdtvItem, $do, $category, $grsRdtv->transaction_date);
            }
        }

        if ($category === 'RDTV' && ! empty($uploadedItems)) {
            foreach ($uploadedItems as $item) {
                $rawFile = $item['file'] ?? null;
                $file = is_array($rawFile) ? (array_values($rawFile)[0] ?? null) : $rawFile;
                $reason = $item['reason'] ?? null;

                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $rawDocumentCode = $this->extractDocumentCode($file);
                $meta = $this->extractUploadMetadata($file);
                $resolution = $this->resolveDeliveryOrderForDocument($rawDocumentCode, $meta, $category);
                $do = $resolution['do'];
                $documentCode = $resolution['resolved_document_code'];

                if ($do) {
                    $do->update([
                        'status' => $category,
                        'delay_reason' => 'RDTV',
                        'delay_notes' => $reason,
                    ]);
                    $matchedDocs[] = $documentCode;

                    if ($resolution['was_auto_renamed']) {
                        $autoRenamedDocs[] = [
                            'original' => $resolution['original_document_code'],
                            'resolved' => $documentCode,
                            'reason' => $resolution['match_reason'],
                        ];
                    }
                } else {
                    $notFoundDocs[] = $documentCode;
                }

                $reusableItem = $this->findReusableExistingItem($do, $documentCode, $category);
                if ($reusableItem instanceof GrsRdtvItem) {
                    $this->replaceItemFile($reusableItem, $file, $reason);

                    continue;
                }

                $path = $this->storeDocumentFile($file, $documentCode);

                $grsRdtvItem = $grsRdtv->grsRdtvItems()->create([
                    'delivery_order_receipt_id' => $do?->id,
                    'document_code' => $documentCode,
                    'file_path' => $path,
                    'status' => $do ? 'Matched' : 'Not Found',
                    'reason' => $reason,
                ]);

                $this->createInvoicingReceiptFor($grsRdtvItem, $do, $category, $grsRdtv->transaction_date);
            }
        }

        return [
            'matched' => $matchedDocs,
            'not_found' => $notFoundDocs,
            'auto_renamed' => $autoRenamedDocs,
            'processed_count' => count($matchedDocs) + count($notFoundDocs),
        ];
    }

    /**
     * Mencari item GRS/RDTV eksisting yang dapat digunakan ulang (diganti filenya) untuk mencegah
     * duplikasi record dan berkas fisik pada penerimaan yang sama, sambil tetap mengizinkan
     * penerimaan parsial (beda No. GRS) atau mode Termin (multi-tahap).
     */
    public function findReusableExistingItem(
        ?DeliveryOrderReceipt $do,
        string $documentCode,
        string $category,
        ?string $uploadedNoGrs = null,
    ): ?GrsRdtvItem {
        $cleanCode = trim($documentCode);
        $cleanNoGrs = trim((string) $uploadedNoGrs);

        $query = GrsRdtvItem::query()
            ->with(['grsRdtv', 'invoicingReceipt'])
            ->whereHas('grsRdtv', fn (Builder $q) => $q->where('category', $category));

        if ($do instanceof DeliveryOrderReceipt) {
            $query->where('delivery_order_receipt_id', $do->id);
        } elseif ($cleanCode !== '') {
            $query->whereNull('delivery_order_receipt_id')
                ->where('document_code', $cleanCode);
        } else {
            return null;
        }

        $existingItems = $query->orderByDesc('id')->get();
        if ($existingItems->isEmpty()) {
            return null;
        }

        // Mode Termin: izinkan membuat item GRS baru selama jumlah GRS masih kurang dari jumlah termin
        if ($do instanceof DeliveryOrderReceipt && $category === 'GRS' && $do->receipt_mode === 'Termin') {
            $totalTermins = $do->termins()->count();
            if ($totalTermins > 0 && $existingItems->count() < $totalTermins) {
                return null;
            }
        }

        // GRS Parsial berbeda: jika PDF membawa No. GRS yang berbeda dari seluruh item GRS eksisting, izinkan baris baru
        if ($category === 'GRS' && $cleanNoGrs !== '') {
            $existingGrsNumbers = $existingItems
                ->flatMap(function (GrsRdtvItem $it): array {
                    $raw = trim((string) ($it->invoicingReceipt?->no_grs ?? ''));
                    if ($raw === '') {
                        return [];
                    }

                    return array_values(array_filter(array_map('trim', explode(',', $raw))));
                })
                ->unique()
                ->all();

            if ($existingGrsNumbers !== [] && ! in_array($cleanNoGrs, $existingGrsNumbers, true)) {
                return null;
            }
        }

        // Prioritaskan item kanonik yang sudah tertaut ke InvoicingReceipt, lalu item terbaru
        return $existingItems->sortByDesc(function (GrsRdtvItem $it): array {
            return [
                $it->invoicingReceipt !== null ? 1 : 0,
                filled($it->invoicingReceipt?->no_grs) ? 1 : 0,
                (int) $it->id,
            ];
        })->first();
    }

    /**
     * Mengganti file PDF pada GrsRdtvItem yang sudah ada tanpa menghapus data InvoicingReceipt terkait.
     */
    public function replaceItemFile(GrsRdtvItem $item, UploadedFile $file, ?string $reason = null): GrsRdtvItem
    {
        $item->loadMissing(['grsRdtv', 'deliveryOrderReceipt', 'invoicingReceipt']);
        $oldPath = $item->file_path;
        $targetDocumentCode = $item->document_code;
        $updateItem = [];

        if ($reason !== null) {
            $updateItem['reason'] = $reason;
        }

        // Jika sebelumnya Not Found / belum tertaut ke DO, coba cocokkan otomatis dari nama dokumen maupun isi PDF
        $linkedDo = $item->deliveryOrderReceipt;
        if (! $linkedDo) {
            $resolution = $this->resolveDeliveryOrderForDocument(
                rawDocumentCode: (string) $item->document_code,
                metadata: $this->extractUploadMetadata($file),
                category: $item->grsRdtv?->category,
            );

            if ($resolution['do'] instanceof DeliveryOrderReceipt) {
                $linkedDo = $resolution['do'];
                $targetDocumentCode = $resolution['resolved_document_code'];
                $updateItem['delivery_order_receipt_id'] = $linkedDo->id;
                $updateItem['document_code'] = $targetDocumentCode;
                $updateItem['status'] = 'Matched';
            }
        }

        $newPath = $this->storeDocumentFile($file, (string) $targetDocumentCode);
        $updateItem['file_path'] = $newPath;

        $item->update($updateItem);

        // Hapus file fisik lama secara aman (hanya jika tidak dipakai item lain)
        if (! empty($oldPath) && $oldPath !== $newPath) {
            GrsRdtvItem::deletePhysicalFileSafely($oldPath, $item->id);
        }

        // Parsing ulang PDF baru dan sinkronkan metadata ke InvoicingReceipt terkait
        $item->refresh()->loadMissing(['grsRdtv', 'deliveryOrderReceipt', 'invoicingReceipt']);
        $category = $item->grsRdtv?->category ?? 'GRS';
        $isRdtv = $category === 'RDTV';
        $parsedPdf = $this->parsePdfIfAvailable($newPath);

        if ($isRdtv && $reason !== null && $item->deliveryOrderReceipt) {
            $item->deliveryOrderReceipt->update([
                'delay_reason' => 'RDTV',
                'delay_notes' => $reason,
            ]);
        }

        $invoicingReceipt = $item->invoicingReceipt;
        if (! $invoicingReceipt && $item->deliveryOrderReceipt) {
            $this->createInvoicingReceiptFor(
                $item,
                $item->deliveryOrderReceipt,
                $category,
                $item->grsRdtv?->transaction_date,
            );

            return $item->fresh();
        }

        if ($invoicingReceipt) {
            $invUpdates = [];

            // Jika dokumen_verifikasi_grs masih mengarah ke slip lama (belum diunggah dokumen verifikasi terpisah), perbarui ke path baru
            if (empty($invoicingReceipt->dokumen_verifikasi_grs) || $invoicingReceipt->dokumen_verifikasi_grs === $oldPath) {
                $invUpdates['dokumen_verifikasi_grs'] = $newPath;
            }

            if ($parsedPdf) {
                if (! $isRdtv && ! empty($parsedPdf['no_grs'])) {
                    $invUpdates['no_grs'] = $parsedPdf['no_grs'];
                }
                if ($isRdtv && ! empty($parsedPdf['no_rdtv'])) {
                    $invUpdates['no_rdtv'] = $parsedPdf['no_rdtv'];
                }
                if (! $isRdtv && ! empty($parsedPdf['tanggal_release_gr'])) {
                    $invUpdates['tanggal_terima_grs'] = $parsedPdf['tanggal_release_gr'];
                }
                if ($isRdtv && ! empty($parsedPdf['tanggal_penolakan'])) {
                    $invUpdates['tanggal_terima_grs'] = $parsedPdf['tanggal_penolakan'];
                }
                if (! empty($parsedPdf['delivery_date'])) {
                    $invUpdates['delivery_date'] = $parsedPdf['delivery_date'];
                }
                if (! empty($parsedPdf['tanggal_penerimaan'])) {
                    $invUpdates['tanggal_penerimaan'] = $parsedPdf['tanggal_penerimaan'];
                }
                if (! empty($parsedPdf['tanggal_po'])) {
                    $invUpdates['tanggal_po'] = $parsedPdf['tanggal_po'];
                }
                if (empty($invoicingReceipt->no_do) && ! empty($parsedPdf['no_do'])) {
                    $invUpdates['no_do'] = $parsedPdf['no_do'];
                }
            }

            if ($invUpdates !== []) {
                $invoicingReceipt->update($invUpdates);
            }
        }

        return $item->fresh();
    }

    /**
     * Menyimpan berkas dengan nama unik berversi untuk mencegah tabrakan file fisik maupun cache CDN/browser.
     */
    public function storeDocumentFile(UploadedFile $file, string $documentCode): string
    {
        $safeCode = preg_replace('/[^A-Za-z0-9._-]+/', '-', trim($documentCode)) ?: 'document';
        $safeCode = trim($safeCode, '-');
        if ($safeCode === '') {
            $safeCode = 'document';
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: 'pdf');
        $uniqueName = sprintf(
            '%s__%s_%s.%s',
            $safeCode,
            now()->format('YmdHis'),
            Str::lower(Str::random(6)),
            $extension
        );

        return $file->storeAs('grs-rdtv-docs', $uniqueName, 'public');
    }

    /**
     * Menghapus akhiran unik hasil penyimpanan aplikasi (__YYYYMMDDHHMMSS_xxxxxx) pada kode dokumen
     * agar unggah ulang berkas hasil unduhan tetap cocok ke DO eksisting.
     */
    public function stripStoredFilenameSuffix(string $documentCode): string
    {
        $trimmed = trim($documentCode);
        $cleaned = preg_replace('/(?:__\d{14}_[a-z0-9]{6})+$/i', '', $trimmed);

        return trim((string) ($cleaned ?? $trimmed));
    }

    /**
     * Ekstrak kode dokumen dari nama file asli yang diunggah.
     */
    public function extractDocumentCode(UploadedFile $file): string
    {
        $baseName = trim((string) pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));

        return $this->stripStoredFilenameSuffix($baseName);
    }

    /**
     * Cari atau buat header transaksi GrsRdtv secara aman berdasarkan tanggal dan kategori.
     */
    public function findOrCreateBatch(string $transactionDate, string $category, ?int $createdBy = null): GrsRdtv
    {
        $normalizedDate = Carbon::parse($transactionDate)->toDateString();

        $existing = GrsRdtv::query()
            ->whereDate('transaction_date', $normalizedDate)
            ->where('category', $category)
            ->first();

        if ($existing) {
            return $existing;
        }

        return GrsRdtv::create([
            'transaction_date' => $normalizedDate,
            'category' => $category,
            'created_by' => $createdBy,
        ]);
    }

    /**
     * Validasi satu dokumen terhadap data DeliveryOrderReceipt, QC, Post 103, dan GRS yang aktif.
     *
     * @param  array<string, mixed>  $resolution
     * @param  array<int, string>  $alreadyProcessed
     * @param  array<int, string>  $unposted103Documents
     * @param  array<int, string>  $invalidDocuments
     * @param  array<int, string>  $mismatchedDocuments
     * @param  array<int, string>  $ambiguousDocuments
     * @param  array<int, string>  $readyDocuments
     * @param  array<int, string>  $notFoundDocuments
     */
    protected function validateSingleDocument(
        array $resolution,
        string $category,
        UploadedFile $file,
        array &$alreadyProcessed,
        array &$unposted103Documents,
        array &$invalidDocuments,
        array &$mismatchedDocuments,
        array &$ambiguousDocuments,
        array &$readyDocuments,
        array &$notFoundDocuments,
    ): void {
        /** @var ?DeliveryOrderReceipt $do */
        $do = $resolution['do'] ?? null;
        $documentCode = (string) ($resolution['resolved_document_code'] ?? '');
        $originalCode = (string) ($resolution['original_document_code'] ?? $documentCode);
        $displayLabel = ($resolution['was_auto_renamed'] ?? false) && $originalCode !== $documentCode
            ? "{$originalCode} → {$documentCode}"
            : $documentCode;

        if (! $do) {
            if (($resolution['match_strategy'] ?? '') === 'ambiguous') {
                $ambiguousDocuments[] = $originalCode.' — '.($resolution['match_reason'] ?? 'Ditemukan lebih dari satu kandidat DO.');

                return;
            }

            if ($resolution['was_mismatched_do'] ?? false) {
                $mismatchedDocuments[] = $originalCode.' — '.($resolution['match_reason'] ?? 'Isi dokumen tidak sesuai dengan DO pada nama berkas.');

                return;
            }

            $notFoundDocuments[] = $originalCode;

            return;
        }

        $hasError = false;

        // 1. Bersihkan item yatim (tanpa parent GrsRdtv) atau item yang berkas fisiknya sudah tidak ada di storage
        $allDoItems = $do->grsRdtvItems()->with('grsRdtv')->get();
        foreach ($allDoItems as $existingItem) {
            $missingParent = $existingItem->grsRdtv === null;
            $missingFile = empty($existingItem->file_path) || ! Storage::disk('public')->exists($existingItem->file_path);

            if ($missingParent || $missingFile) {
                $existingItem->delete();
            }
        }

        // 2. Hitung ulang item GRS aktif yang benar-benar valid beserta nomor GRS masing-masing
        $activeGrsItems = $do->grsRdtvItems()
            ->with(['grsRdtv', 'invoicingReceipt'])
            ->whereHas('grsRdtv', fn ($q) => $q->where('category', 'GRS'))
            ->get();

        $grsCount = $activeGrsItems->count();

        // 3. Sinkronkan status DO jika status masih GRS/RDTV padahal tidak ada item aktif
        $activeRdtvCount = $do->grsRdtvItems()
            ->whereHas('grsRdtv', fn ($q) => $q->where('category', 'RDTV'))
            ->count();

        if ($grsCount === 0 && $activeRdtvCount === 0 && in_array($do->status, ['GRS', 'RDTV'], true)) {
            GrsRdtvItem::syncDeliveryOrderStatus($do);
            $do->refresh();
        }

        $existingDatesInfo = $activeGrsItems
            ->map(fn (GrsRdtvItem $it) => $it->grsRdtv?->transaction_date ? Carbon::parse($it->grsRdtv->transaction_date)->format('d/m/Y') : null)
            ->filter()
            ->unique()
            ->implode(', ');

        $alreadyLabel = $existingDatesInfo !== ''
            ? "{$displayLabel} (Tgl: {$existingDatesInfo})"
            : $displayLabel;

        if ($do->receipt_mode === 'Termin') {
            $totalTermins = $do->termins()->count();
            $postedTermins = $do->termins()->whereNotNull('post_103')->count();

            if ($totalTermins > 0 && $grsCount >= $totalTermins) {
                $alreadyProcessed[] = $alreadyLabel;
                $hasError = true;
            } elseif ($postedTermins <= $grsCount) {
                $unposted103Documents[] = $displayLabel;
                $hasError = true;
            } else {
                if (! $this->isDoExemptFromQcKembali($do)) {
                    $qcKembaliCount = $do->qcHistories()->where('status', 'Kembali')->count();
                    if ($qcKembaliCount <= $grsCount) {
                        $invalidDocuments[] = $displayLabel;
                        $hasError = true;
                    }
                }
            }
        } else {
            if ($grsCount >= 1) {
                // Izinkan unggah GRS parsial pada DO yang sudah GRS bila PDF memiliki No. GRS yang berbeda dari seluruh GRS sebelumnya
                $isDistinctPartialGrs = false;
                if ($category === 'GRS') {
                    $uploadedNoGrs = $this->extractNoGrsFromUploadedFile($file);
                    $existingGrsNumbers = $activeGrsItems
                        ->flatMap(function (GrsRdtvItem $it): array {
                            $raw = trim((string) ($it->invoicingReceipt?->no_grs ?? ''));
                            if ($raw === '') {
                                return [];
                            }

                            return array_values(array_filter(array_map('trim', explode(',', $raw))));
                        })
                        ->unique()
                        ->all();

                    if ($uploadedNoGrs !== null && $existingGrsNumbers !== [] && ! in_array($uploadedNoGrs, $existingGrsNumbers, true)) {
                        $isDistinctPartialGrs = true;
                    }
                }

                if (! $isDistinctPartialGrs) {
                    $alreadyProcessed[] = $alreadyLabel;
                    $hasError = true;
                }
            }

            if (is_null($do->post_103)) {
                $unposted103Documents[] = $displayLabel;
                $hasError = true;
            } else {
                if (! $this->isDoExemptFromQcKembali($do)) {
                    $latestQc = $do->qcHistories()->latest('id')->first();
                    if (! $latestQc || $latestQc->status !== 'Kembali') {
                        $invalidDocuments[] = $displayLabel;
                        $hasError = true;
                    }
                }
            }
        }

        if (! $hasError) {
            $readyDocuments[] = $displayLabel;
        }
    }

    /**
     * Mengekstrak No. GRS dari file PDF yang baru diunggah (untuk mendeteksi GRS parsial berbeda pada DO/PO yang sama).
     */
    protected function extractNoGrsFromUploadedFile(UploadedFile $file): ?string
    {
        return $this->firstNonEmpty($this->extractUploadMetadata($file)['no_grs'] ?? null);
    }

    /**
     * Memeriksa kelayakan 1 kode dokumen terhadap DeliveryOrderReceipt (Post 103, QC Kembali, duplikat GRS vs parsial berbeda)
     * tanpa mengubah status database, untuk kebutuhan Pre-Check upload gabungan.
     *
     * @param  array<string, mixed>  $metadata
     * @return array{
     *     status: 'ready'|'warning'|'blocked',
     *     reason_code: ?string,
     *     message: string,
     *     do: ?DeliveryOrderReceipt,
     *     is_distinct_partial: bool,
     *     original_document_code: string,
     *     resolved_document_code: string,
     *     was_auto_renamed: bool,
     *     was_mismatched_do: bool,
     *     mismatched_document_code: ?string,
     *     match_strategy: string,
     *     match_reason: ?string,
     *     ambiguous_candidates: array<int, string>
     * }
     */
    public function inspectDocumentEligibility(
        string $documentCode,
        string $category,
        ?string $uploadedNoGrs = null,
        array $metadata = [],
    ): array {
        if (strtoupper(trim($category)) === 'GRS') {
            $uploadedNoGrs = $this->firstNonEmpty($uploadedNoGrs, $metadata['no_grs'] ?? null);
            if (filled($uploadedNoGrs) && blank($metadata['no_grs'] ?? null)) {
                $metadata['no_grs'] = trim((string) $uploadedNoGrs);
            }
        }

        $resolution = $this->resolveDeliveryOrderForDocument(
            rawDocumentCode: $documentCode,
            metadata: $metadata,
            category: $category,
        );

        $baseMeta = [
            'original_document_code' => $resolution['original_document_code'],
            'resolved_document_code' => $resolution['resolved_document_code'],
            'was_auto_renamed' => $resolution['was_auto_renamed'],
            'was_mismatched_do' => $resolution['was_mismatched_do'],
            'mismatched_document_code' => $resolution['mismatched_document_code'],
            'match_strategy' => $resolution['match_strategy'],
            'match_reason' => $resolution['match_reason'],
            'ambiguous_candidates' => $resolution['ambiguous_candidates'],
        ];

        $do = $resolution['do'];

        if (! $do) {
            if ($resolution['match_strategy'] === 'ambiguous') {
                return [
                    'status' => 'blocked',
                    'reason_code' => 'ambiguous_do',
                    'message' => (string) ($resolution['match_reason'] ?: 'Ditemukan lebih dari satu kandidat DO yang cocok.'),
                    'do' => null,
                    'is_distinct_partial' => false,
                    ...$baseMeta,
                ];
            }

            if ($resolution['was_mismatched_do']) {
                return [
                    'status' => 'blocked',
                    'reason_code' => 'mismatched_document_code',
                    'message' => (string) ($resolution['match_reason'] ?: "Kode dokumen {$documentCode} tidak sesuai dengan isi PDF."),
                    'do' => null,
                    'is_distinct_partial' => false,
                    ...$baseMeta,
                ];
            }

            return [
                'status' => 'warning',
                'reason_code' => 'not_found',
                'message' => "Kode DO {$documentCode} tidak ditemukan di Penerimaan Barang (tetap bisa tersimpan sebagai Not Found, tanpa Invoice Barang otomatis).",
                'do' => null,
                'is_distinct_partial' => false,
                ...$baseMeta,
            ];
        }

        $autoRenamePrefix = $resolution['was_auto_renamed']
            ? "Kode dokumen disesuaikan otomatis ({$resolution['original_document_code']} → {$resolution['resolved_document_code']}; {$resolution['match_reason']}). "
            : '';

        $activeGrsItems = $do->grsRdtvItems->filter(function (GrsRdtvItem $it): bool {
            if ($it->grsRdtv === null || $it->grsRdtv->category !== 'GRS') {
                return false;
            }

            return ! empty($it->file_path) && Storage::disk('public')->exists($it->file_path);
        });

        $grsCount = $activeGrsItems->count();
        $existingDatesInfo = $activeGrsItems
            ->map(fn (GrsRdtvItem $it) => $it->grsRdtv?->transaction_date ? Carbon::parse($it->grsRdtv->transaction_date)->format('d/m/Y') : null)
            ->filter()
            ->unique()
            ->implode(', ');
        $alreadyLabel = $existingDatesInfo !== ''
            ? "Sudah pernah diunggah sebagai GRS (Tgl: {$existingDatesInfo})."
            : 'Sudah pernah diunggah sebagai GRS sebelumnya.';

        $isDistinctPartial = false;

        if ($do->receipt_mode === 'Termin') {
            $totalTermins = $do->termins->count();
            $postedTermins = $do->termins->whereNotNull('post_103')->count();

            if ($totalTermins > 0 && $grsCount >= $totalTermins) {
                return [
                    'status' => 'blocked',
                    'reason_code' => 'already_processed',
                    'message' => $autoRenamePrefix.$alreadyLabel,
                    'do' => $do,
                    'is_distinct_partial' => false,
                    ...$baseMeta,
                ];
            }

            if ($postedTermins <= $grsCount) {
                return [
                    'status' => 'blocked',
                    'reason_code' => 'unposted_103',
                    'message' => $autoRenamePrefix.'Belum Post 103 untuk termin berikutnya.',
                    'do' => $do,
                    'is_distinct_partial' => false,
                    ...$baseMeta,
                ];
            }

            if (! $this->isDoExemptFromQcKembali($do)) {
                $qcKembaliCount = $do->qcHistories->where('status', 'Kembali')->count();
                if ($qcKembaliCount <= $grsCount) {
                    return [
                        'status' => 'blocked',
                        'reason_code' => 'qc_not_returned',
                        'message' => $autoRenamePrefix.'Belum kembali dari QC untuk termin berikutnya.',
                        'do' => $do,
                        'is_distinct_partial' => false,
                        ...$baseMeta,
                    ];
                }
            }
        } else {
            if ($grsCount >= 1) {
                if ($category === 'GRS' && filled($uploadedNoGrs)) {
                    $existingGrsNumbers = $activeGrsItems
                        ->flatMap(function (GrsRdtvItem $it): array {
                            $raw = trim((string) ($it->invoicingReceipt?->no_grs ?? ''));
                            if ($raw === '') {
                                return [];
                            }

                            return array_values(array_filter(array_map('trim', explode(',', $raw))));
                        })
                        ->unique()
                        ->all();

                    if ($existingGrsNumbers !== [] && ! in_array(trim((string) $uploadedNoGrs), $existingGrsNumbers, true)) {
                        $isDistinctPartial = true;
                    }
                }

                if (! $isDistinctPartial) {
                    return [
                        'status' => 'blocked',
                        'reason_code' => 'already_processed',
                        'message' => $autoRenamePrefix.$alreadyLabel,
                        'do' => $do,
                        'is_distinct_partial' => false,
                        ...$baseMeta,
                    ];
                }
            }

            if (is_null($do->post_103)) {
                return [
                    'status' => 'blocked',
                    'reason_code' => 'unposted_103',
                    'message' => $autoRenamePrefix.'Belum Post 103.',
                    'do' => $do,
                    'is_distinct_partial' => false,
                    ...$baseMeta,
                ];
            }

            if (! $this->isDoExemptFromQcKembali($do)) {
                $latestQc = $do->qcHistories->sortByDesc('id')->first();
                if (! $latestQc || $latestQc->status !== 'Kembali') {
                    return [
                        'status' => 'blocked',
                        'reason_code' => 'qc_not_returned',
                        'message' => $autoRenamePrefix.'Belum kembali dari QC.',
                        'do' => $do,
                        'is_distinct_partial' => false,
                        ...$baseMeta,
                    ];
                }
            }
        }

        return [
            'status' => 'ready',
            'reason_code' => null,
            'message' => $autoRenamePrefix.($isDistinctPartial
                ? 'Siap diproses (GRS parsial baru dengan No. GRS berbeda).'
                : 'Siap diproses.'),
            'do' => $do,
            'is_distinct_partial' => $isDistinctPartial,
            ...$baseMeta,
        ];
    }

    /**
     * Membuat atau memperbarui catatan InvoicingReceipt otomatis dari GrsRdtvItem yang berhasil diproses.
     * Jika sudah ada InvoicingReceipt eksisting (mis. hasil impor CSV Monitoring Barang) untuk No. GRS/RDTV
     * atau DO yang sama tanpa berkas Slip fisik, berkas Slip langsung ditautkan tanpa membuat duplikat.
     */
    public function createInvoicingReceiptFor(
        GrsRdtvItem $grsRdtvItem,
        ?DeliveryOrderReceipt $do,
        string $category,
        mixed $transactionDate,
        bool $attachSlipAsFallbackVerif = true,
        ?int $overridePicId = null,
        ?string $overrideDocNo = null,
        ?int $targetReceiptId = null,
    ): ?InvoicingReceipt {
        if (! $do) {
            return null;
        }

        $do->loadMissing(['deliveryOrderReceiptDetails.purchaseOrderIssued']);
        $details = $do->deliveryOrderReceiptDetails;
        $firstDetail = $details->first();
        $po = $firstDetail?->purchaseOrderIssued;

        $parsedPdf = $this->parsePdfIfAvailable($grsRdtvItem->file_path);

        $resolvedNoPo = $po?->purchase_order_no ?? ($parsedPdf['no_po'] ?? null);

        $rawMaterialType = $firstDetail?->material_type ?? $po?->material_type;

        $materialCodes = $details->isNotEmpty()
            ? $details->pluck('material_code')->filter()->values()->all()
            : array_filter([$po?->material_code]);

        $descriptions = $details->isNotEmpty()
            ? $details->pluck('description')->filter()->values()->all()
            : array_filter([$po?->description, $parsedPdf['nama_barang'] ?? null]);

        $materialType = InvoicingReceipt::resolveMaterialType(
            $rawMaterialType,
            $materialCodes,
            $descriptions,
            $resolvedNoPo,
        );

        $picId = $overridePicId ?? $this->assignmentService->determinePicId(
            $materialType,
            $materialCodes,
            $descriptions,
            $resolvedNoPo,
            $po?->id
        );

        $vendor = Vendor::findBestMatch(
            vendorNumber: $po?->vendor_id,
            nameCandidates: [$po?->vendor_name, $parsedPdf['vendor_name'] ?? null],
        );

        $qtyPenagihan = $details->isNotEmpty() ? (float) $details->sum('quantity') : (float) ($po?->qty_po ?? 0);
        $qtyPo = $details->map(fn ($d) => $d->purchaseOrderIssued)->filter()->unique('id')->sum('qty_po');
        if (! $qtyPo && $po) {
            $qtyPo = (float) $po->qty_po;
        }
        $uoi = $firstDetail?->uoi ?? $po?->uoi ?? 'PCS';

        $sumSnapshot = $details->sum('total_amount_snapshot');
        $subtotalExclude = ($details->isNotEmpty() && $sumSnapshot > 0)
            ? (float) $sumSnapshot
            : (float) ($po?->total_amount_in_lc ?? 0);

        if ($subtotalExclude <= 0 && ! empty($parsedPdf['subtotal_exclude_ppn'])) {
            $subtotalExclude = (float) $parsedPdf['subtotal_exclude_ppn'];
        }

        $subtotalInclude = round((float) $subtotalExclude + ((float) $subtotalExclude * 0.11), 2);

        $isRdtv = $category === 'RDTV';
        $cleanOverrideDocNo = filled($overrideDocNo) ? trim((string) $overrideDocNo) : null;

        $noGrs = $category === 'GRS' ? ($parsedPdf['no_grs'] ?? $cleanOverrideDocNo) : null;
        $noRdtv = $category === 'RDTV' ? ($parsedPdf['no_rdtv'] ?? $cleanOverrideDocNo) : null;

        if ($category === 'GRS') {
            $tanggalTerimaGrs = ($parsedPdf && ! empty($parsedPdf['tanggal_release_gr']))
                ? $parsedPdf['tanggal_release_gr']
                : ($transactionDate ?? now());
        } else {
            $tanggalTerimaGrs = ($parsedPdf && ! empty($parsedPdf['tanggal_penolakan']))
                ? $parsedPdf['tanggal_penolakan']
                : ($transactionDate ?? now());
        }

        $deliveryDate = $parsedPdf['delivery_date'] ?? null;
        $tanggalPenerimaan = $parsedPdf['tanggal_penerimaan'] ?? null;
        $tanggalPo = $parsedPdf['tanggal_po'] ?? null;

        if ($isRdtv && empty($grsRdtvItem->reason) && ! empty($parsedPdf['alasan_penolakan'])) {
            $grsRdtvItem->update(['reason' => $parsedPdf['alasan_penolakan']]);
            if (empty($do->delay_notes)) {
                $do->update(['delay_notes' => $parsedPdf['alasan_penolakan']]);
            }
        }

        $meaningfulDetailDescriptions = $details
            ->map(fn ($detail): ?string => InvoicingReceipt::isMeaningfulText($detail->description ?? null)
                ? trim((string) $detail->description)
                : (InvoicingReceipt::isMeaningfulText($detail->purchaseOrderIssued?->description ?? null)
                    ? trim((string) $detail->purchaseOrderIssued->description)
                    : null))
            ->filter()
            ->values();

        if ($meaningfulDetailDescriptions->count() > 1) {
            $numberedLines = [];
            foreach ($meaningfulDetailDescriptions as $idx => $desc) {
                $numberedLines[] = ($idx + 1).'. '.$desc;
            }
            $fallbackDeskripsi = implode("\n", $numberedLines);
            $fallbackNamaBarang = $meaningfulDetailDescriptions->unique()->implode(', ');
        } else {
            $singleFallback = $meaningfulDetailDescriptions->first()
                ?? ($po?->description ?: ($parsedPdf['nama_barang'] ?? null));
            $fallbackDeskripsi = $singleFallback;
            $fallbackNamaBarang = $singleFallback;
        }

        $vendorEmailString = is_array($vendor?->email) ? implode(', ', $vendor->email) : $vendor?->email;
        $resolvedNoDo = $do->delivery_order_no ?: ($parsedPdf['no_do'] ?? null);

        // Jika sudah ada InvoicingReceipt eksisting (mis. hasil impor CSV Monitoring Barang) yang belum memiliki
        // berkas Slip GRS/RDTV fisik, tautkan langsung tanpa membuat duplikat.
        $existingReceipt = $this->findExistingUnattachedReceipt(
            do: $do,
            category: $category,
            noGrs: $noGrs,
            noRdtv: $noRdtv,
            noPo: $resolvedNoPo,
            targetReceiptId: $targetReceiptId,
        );

        if ($existingReceipt !== null) {
            $existingMatTypeNormalized = InvoicingReceipt::normalizeMaterialType($existingReceipt->material_type);
            $resolvedExistingMaterialType = (
                $existingMatTypeNormalized !== InvoicingReceipt::DEFAULT_MATERIAL_TYPE
                || $materialType === InvoicingReceipt::DEFAULT_MATERIAL_TYPE
            )
                ? $existingMatTypeNormalized
                : $materialType;

            $existingReceipt->update([
                'grs_rdtv_item_id' => $grsRdtvItem->id,
                'delivery_order_receipt_id' => $existingReceipt->delivery_order_receipt_id ?? $do->id,
                'purchase_order_issued_id' => $existingReceipt->purchase_order_issued_id ?? $po?->id,
                'vendor_id' => $existingReceipt->vendor_id ?? $vendor?->id,
                'pic_id' => $overridePicId ?? $existingReceipt->pic_id ?? $picId,
                'tanggal_terima_grs' => $existingReceipt->tanggal_terima_grs ?? $tanggalTerimaGrs,
                'delivery_date' => $existingReceipt->delivery_date ?? $deliveryDate,
                'tanggal_penerimaan' => $existingReceipt->tanggal_penerimaan ?? $tanggalPenerimaan,
                'tanggal_po' => $existingReceipt->tanggal_po ?? $tanggalPo,
                'no_grs' => $isRdtv ? $existingReceipt->no_grs : ($existingReceipt->no_grs ?: $noGrs),
                'no_rdtv' => $isRdtv ? ($existingReceipt->no_rdtv ?: $noRdtv) : $existingReceipt->no_rdtv,
                'no_po' => (filled($existingReceipt->no_po) && $existingReceipt->no_po !== '-')
                    ? $existingReceipt->no_po
                    : ($resolvedNoPo ?? '-'),
                'no_do' => $existingReceipt->no_do ?: $resolvedNoDo,
                'material_type' => $resolvedExistingMaterialType,
                'vendor_name' => InvoicingReceipt::isMeaningfulText($existingReceipt->vendor_name)
                    ? $existingReceipt->vendor_name
                    : ($po?->vendor_name ?? ($vendor?->name ?? ($parsedPdf['vendor_name'] ?? null))),
                'deskripsi' => InvoicingReceipt::isMeaningfulText($existingReceipt->deskripsi)
                    ? $existingReceipt->deskripsi
                    : $fallbackDeskripsi,
                'nama_barang' => InvoicingReceipt::isMeaningfulText($existingReceipt->nama_barang)
                    ? $existingReceipt->nama_barang
                    : $fallbackNamaBarang,
                'email_vendor' => $existingReceipt->email_vendor ?: $vendorEmailString,
                'qty_penagihan' => ($existingReceipt->qty_penagihan !== null && (float) $existingReceipt->qty_penagihan > 0)
                    ? $existingReceipt->qty_penagihan
                    : ($qtyPenagihan > 0 ? $qtyPenagihan : ($parsedPdf['qty_penagihan'] ?? $existingReceipt->qty_penagihan)),
                'qty_po' => ($existingReceipt->qty_po !== null && (float) $existingReceipt->qty_po > 0)
                    ? $existingReceipt->qty_po
                    : ($qtyPo > 0 ? $qtyPo : ($parsedPdf['qty_penagihan'] ?? $existingReceipt->qty_po)),
                'uoi' => $existingReceipt->uoi ?: ($uoi ?: ($parsedPdf['uoi'] ?? 'PCS')),
                'subtotal_exclude_ppn' => ($existingReceipt->subtotal_exclude_ppn !== null && (float) $existingReceipt->subtotal_exclude_ppn > 0)
                    ? $existingReceipt->subtotal_exclude_ppn
                    : ($subtotalExclude > 0 ? $subtotalExclude : $existingReceipt->subtotal_exclude_ppn),
                'subtotal_include_ppn' => ($existingReceipt->subtotal_include_ppn !== null && (float) $existingReceipt->subtotal_include_ppn > 0)
                    ? $existingReceipt->subtotal_include_ppn
                    : ($subtotalExclude > 0 ? $subtotalInclude : $existingReceipt->subtotal_include_ppn),
                'dokumen_verifikasi_grs' => filled($existingReceipt->dokumen_verifikasi_grs)
                    ? $existingReceipt->dokumen_verifikasi_grs
                    : ($attachSlipAsFallbackVerif ? $grsRdtvItem->file_path : null),
            ]);

            return $existingReceipt->fresh();
        }

        return InvoicingReceipt::create([
            'grs_rdtv_item_id' => $grsRdtvItem->id,
            'delivery_order_receipt_id' => $do->id,
            'purchase_order_issued_id' => $po?->id,
            'vendor_id' => $vendor?->id,
            'pic_id' => $picId,
            'tanggal_terima_grs' => $tanggalTerimaGrs,
            'delivery_date' => $deliveryDate,
            'tanggal_penerimaan' => $tanggalPenerimaan,
            'tanggal_po' => $tanggalPo,
            'jenis' => $category,
            'no_grs' => $noGrs,
            'no_rdtv' => $noRdtv,
            'no_po' => $resolvedNoPo ?? '-',
            'no_do' => $resolvedNoDo,
            'material_type' => $materialType,
            'vendor_name' => $po?->vendor_name ?? ($vendor?->name ?? ($parsedPdf['vendor_name'] ?? null)),
            'deskripsi' => $fallbackDeskripsi,
            'email_vendor' => $vendorEmailString,
            'tanggal_info_grs' => $isRdtv ? null : $tanggalTerimaGrs,
            'nama_barang' => $fallbackNamaBarang,
            'qty_penagihan' => $qtyPenagihan > 0 ? $qtyPenagihan : ($parsedPdf['qty_penagihan'] ?? 0),
            'qty_po' => $qtyPo > 0 ? $qtyPo : ($parsedPdf['qty_penagihan'] ?? 0),
            'uoi' => $uoi ?: ($parsedPdf['uoi'] ?? 'PCS'),
            'subtotal_exclude_ppn' => $subtotalExclude,
            'subtotal_include_ppn' => $subtotalInclude,
            'tanggal_terima_koreksi_invoice' => null,
            'dokumen_verifikasi_grs' => $attachSlipAsFallbackVerif ? $grsRdtvItem->file_path : null,
            'keterangan' => $isRdtv && ! empty($grsRdtvItem->reason)
                ? "Auto-generate dari RDTV: {$grsRdtvItem->document_code} (Alasan: {$grsRdtvItem->reason})"
                : "Auto-generate dari {$category}: {$grsRdtvItem->document_code} (DO: {$do->delivery_order_no})",
            'status' => 'Menunggu Verifikasi',
        ]);
    }

    /**
     * Mencari InvoicingReceipt eksisting yang belum tertaut ke berkas Slip GRS/RDTV fisik
     * agar unggahan Slip GRS/RDTV (baik dari menu Penerimaan maupun Upload Gabungan) memperbarui
     * baris hasil impor CSV/Monitoring Barang eksisting tanpa membuat record duplikat.
     */
    protected function findExistingUnattachedReceipt(
        DeliveryOrderReceipt $do,
        string $category,
        ?string $noGrs,
        ?string $noRdtv,
        ?string $noPo = null,
        ?int $targetReceiptId = null,
    ): ?InvoicingReceipt {
        $isRdtv = strtoupper(trim($category)) === 'RDTV';
        $docNo = trim((string) ($isRdtv ? $noRdtv : $noGrs));

        if ($targetReceiptId !== null) {
            $explicit = InvoicingReceipt::with('grsRdtvItem')->find($targetReceiptId);
            if ($explicit && ! $this->hasActivePhysicalSlip($explicit)) {
                return $explicit;
            }
        }

        $applyJenisScope = static function (Builder $query) use ($isRdtv): Builder {
            if ($isRdtv) {
                return $query->where('jenis', 'RDTV');
            }

            return $query->where(function (Builder $q): void {
                $q->whereNull('jenis')->orWhere('jenis', '!=', 'RDTV');
            });
        };

        // 1. Kecocokan berdasarkan No. GRS atau No. RDTV (mendukung tunggal maupun multiline/koma secara ketat per token)
        if ($docNo !== '') {
            $hasItemsTable = Schema::hasTable('invoicing_receipt_items');
            $docQuery = $applyJenisScope(InvoicingReceipt::query()->with(['grsRdtvItem', ...($hasItemsTable ? ['items'] : [])]));

            if ($isRdtv) {
                $docQuery->where(function (Builder $q) use ($docNo): void {
                    $q->where('no_rdtv', $docNo)
                        ->orWhere('no_rdtv', 'like', "%{$docNo}%");
                });
            } else {
                $docQuery->where(function (Builder $q) use ($docNo, $hasItemsTable): void {
                    $q->where('no_grs', $docNo)
                        ->orWhere('no_grs', 'like', "%{$docNo}%");
                    if ($hasItemsTable) {
                        $q->orWhereHas('items', function (Builder $sub) use ($docNo): void {
                            $sub->where('no_grs', $docNo)
                                ->orWhere('no_grs', 'like', "%{$docNo}%");
                        });
                    }
                });
            }

            $unattached = $docQuery->orderByDesc('id')->get()
                ->filter(function (InvoicingReceipt $r) use ($isRdtv, $docNo, $hasItemsTable): bool {
                    if ($this->hasActivePhysicalSlip($r)) {
                        return false;
                    }

                    $headerField = $isRdtv ? $r->no_rdtv : $r->no_grs;
                    if ($this->docNoMatchesValue($headerField, $docNo)) {
                        return true;
                    }

                    if (! $isRdtv && $hasItemsTable) {
                        foreach ($r->items as $it) {
                            if ($this->docNoMatchesValue($it->no_grs, $docNo)) {
                                return true;
                            }
                        }
                    }

                    return false;
                })
                ->values();

            if ($unattached->isNotEmpty()) {
                return $unattached->first(fn (InvoicingReceipt $r): bool => $r->delivery_order_receipt_id === $do->id && $r->status === 'Menunggu Verifikasi')
                    ?? $unattached->first(fn (InvoicingReceipt $r): bool => $r->status === 'Menunggu Verifikasi')
                    ?? $unattached->first(fn (InvoicingReceipt $r): bool => $r->delivery_order_receipt_id === $do->id)
                    ?? $unattached->first();
            }
        }

        // 2a. Fallback aman: tepat 1 InvoicingReceipt pada DO yang sama tanpa berkas Slip dan tanpa No. GRS/RDTV
        $doCandidates = $applyJenisScope(InvoicingReceipt::query()->with('grsRdtvItem'))
            ->where('delivery_order_receipt_id', $do->id)
            ->where(function (Builder $q) use ($isRdtv): void {
                $col = $isRdtv ? 'no_rdtv' : 'no_grs';
                $q->whereNull($col)->orWhere($col, '');
            })
            ->get()
            ->filter(fn (InvoicingReceipt $r): bool => ! $this->hasActivePhysicalSlip($r))
            ->values();

        if ($doCandidates->count() === 1) {
            return $doCandidates->first();
        }

        // 2b. Fallback aman: tepat 1 InvoicingReceipt tanpa DO tertaut namun cocok PO + No. DO dan belum punya No. GRS/RDTV
        $cleanPo = trim((string) $noPo);
        $cleanDoNo = trim((string) $do->delivery_order_no);
        if ($cleanPo !== '' && $cleanPo !== '-' && $cleanDoNo !== '' && $cleanDoNo !== '-') {
            $normalizedDoNo = strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $cleanDoNo));
            $poDoCandidates = $applyJenisScope(InvoicingReceipt::query()->with('grsRdtvItem'))
                ->whereNull('delivery_order_receipt_id')
                ->where('no_po', $cleanPo)
                ->whereNotNull('no_do')
                ->where('no_do', '!=', '')
                ->where(function (Builder $q) use ($isRdtv): void {
                    $col = $isRdtv ? 'no_rdtv' : 'no_grs';
                    $q->whereNull($col)->orWhere($col, '');
                })
                ->get()
                ->filter(function (InvoicingReceipt $r) use ($cleanDoNo, $normalizedDoNo): bool {
                    if ($this->hasActivePhysicalSlip($r)) {
                        return false;
                    }

                    $receiptDo = trim((string) $r->no_do);
                    if (strcasecmp($receiptDo, $cleanDoNo) === 0) {
                        return true;
                    }

                    $normalizedReceiptDo = strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $receiptDo));

                    return $normalizedDoNo !== '' && $normalizedReceiptDo === $normalizedDoNo;
                })
                ->values();

            if ($poDoCandidates->count() === 1) {
                return $poDoCandidates->first();
            }
        }

        return null;
    }

    /**
     * Memeriksa kecocokan tepat nomor dokumen (GRS/RDTV) terhadap kolom teks tunggal maupun multiline/koma
     * tanpa memicu false-positive substring.
     */
    protected function docNoMatchesValue(?string $storedValue, string $docNo): bool
    {
        $cleanTarget = trim($docNo);
        $cleanStored = trim((string) $storedValue);

        if ($cleanTarget === '' || $cleanStored === '') {
            return false;
        }

        if (strcasecmp($cleanStored, $cleanTarget) === 0) {
            return true;
        }

        $tokens = preg_split('/[\r\n,;\s]+/', $cleanStored) ?: [];
        foreach ($tokens as $token) {
            if ($token !== '' && strcasecmp(trim($token), $cleanTarget) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Memeriksa apakah InvoicingReceipt sudah memiliki berkas Slip GRS/RDTV fisik yang valid di storage.
     */
    protected function hasActivePhysicalSlip(InvoicingReceipt $receipt): bool
    {
        $receipt->loadMissing('grsRdtvItem');

        return filled($receipt->grsRdtvItem?->file_path)
            && Storage::disk('public')->exists((string) $receipt->grsRdtvItem->file_path);
    }

    /**
     * Memeriksa apakah DO termasuk material ZRM/ZSM/ZPM (termasuk material Karung yang material_type PO-nya kosong)
     * sehingga dikecualikan dari kewajiban status QC Kembali sebelum proses GRS.
     */
    protected function isDoExemptFromQcKembali(DeliveryOrderReceipt $do): bool
    {
        $do->loadMissing(['deliveryOrderReceiptDetails.purchaseOrderIssued']);

        foreach ($do->deliveryOrderReceiptDetails as $detail) {
            $rawType = $detail->material_type ?? $detail->purchaseOrderIssued?->material_type;
            $resolvedType = InvoicingReceipt::resolveMaterialType(
                $rawType,
                array_filter([$detail->material_code, $detail->purchaseOrderIssued?->material_code]),
                array_filter([$detail->description, $detail->purchaseOrderIssued?->description]),
                $detail->purchaseOrderIssued?->purchase_order_no,
            );

            if (in_array(strtoupper($resolvedType), ['ZRM', 'ZSM', 'ZPM'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ekstrak metadata dari file PDF di disk public jika file tersedia.
     *
     * @return ?array<string, mixed>
     */
    protected function parsePdfIfAvailable(?string $relativePath): ?array
    {
        if (blank($relativePath) || strtolower(pathinfo($relativePath, PATHINFO_EXTENSION)) !== 'pdf') {
            return null;
        }

        $fullPath = Storage::disk('public')->path($relativePath);
        if (! file_exists($fullPath)) {
            return null;
        }

        try {
            return $this->pdfParser->parse($fullPath);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
