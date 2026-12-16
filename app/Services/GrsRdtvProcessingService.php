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
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GrsRdtvProcessingService
{
    public function __construct(
        public InvoicingAssignmentService $assignmentService,
        public GrsPdfParserService $pdfParser,
    ) {}

    /**
     * Validasi daftar file GRS atau item RDTV sebelum disimpan.
     *
     * @param  array<int, mixed>  $files
     * @param  array<int, array<string, mixed>>  $items
     * @return array{
     *     has_errors: bool,
     *     error_body: ?string,
     *     uploaded_files: array<int, UploadedFile>,
     *     uploaded_items: array<int, array<string, mixed>>
     * }
     */
    public function validateUploads(string $category, array $files = [], array $items = []): array
    {
        $invalidDocuments = [];
        $alreadyProcessed = [];
        $duplicateDocuments = [];
        $unposted103Documents = [];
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

                $documentCode = $this->extractDocumentCode($file);
                if (in_array($documentCode, $seen, true)) {
                    $duplicateDocuments[] = $documentCode;

                    continue;
                }
                $seen[] = $documentCode;

                $this->validateSingleDocument(
                    $documentCode,
                    $category,
                    $file,
                    $alreadyProcessed,
                    $unposted103Documents,
                    $invalidDocuments,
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

                $documentCode = $this->extractDocumentCode($file);
                if (in_array($documentCode, $seen, true)) {
                    $duplicateDocuments[] = $documentCode;

                    continue;
                }
                $seen[] = $documentCode;

                $this->validateSingleDocument(
                    $documentCode,
                    $category,
                    $file,
                    $alreadyProcessed,
                    $unposted103Documents,
                    $invalidDocuments,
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
            ];
        }

        return [
            'has_errors' => false,
            'error_body' => null,
            'uploaded_files' => $uniqueFiles,
            'uploaded_items' => $uniqueItems,
        ];
    }

    /**
     * Proses penyimpanan file fisik, pembuatan GrsRdtvItem, pembaruan status DO, dan pembuatan InvoicingReceipt.
     *
     * @param  array<int, UploadedFile>  $uploadedFiles
     * @param  array<int, array{file: UploadedFile, reason: ?string}>  $uploadedItems
     * @return array{matched: array<int, string>, not_found: array<int, string>, processed_count: int}
     */
    public function processUploads(GrsRdtv $grsRdtv, array $uploadedFiles = [], array $uploadedItems = []): array
    {
        $category = $grsRdtv->category;
        $matchedDocs = [];
        $notFoundDocs = [];

        if ($category === 'GRS' && ! empty($uploadedFiles)) {
            foreach ($uploadedFiles as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $documentCode = $this->extractDocumentCode($file);
                $do = DeliveryOrderReceipt::where('document_code', $documentCode)->first();
                $uploadedNoGrs = $this->extractNoGrsFromUploadedFile($file);

                if ($do) {
                    $updateDo = ['status' => $category];
                    if ($do->delay_reason === 'RDTV') {
                        $updateDo['delay_reason'] = null;
                        $updateDo['delay_notes'] = null;
                    }
                    $do->update($updateDo);
                    $matchedDocs[] = $documentCode;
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

                $documentCode = $this->extractDocumentCode($file);
                $do = DeliveryOrderReceipt::where('document_code', $documentCode)->first();

                if ($do) {
                    $do->update([
                        'status' => $category,
                        'delay_reason' => 'RDTV',
                        'delay_notes' => $reason,
                    ]);
                    $matchedDocs[] = $documentCode;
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
        $oldPath = $item->file_path;
        $newPath = $this->storeDocumentFile($file, $item->document_code);

        $updateItem = ['file_path' => $newPath];
        if ($reason !== null) {
            $updateItem['reason'] = $reason;
        }

        // Jika sebelumnya Not Found / belum tertaut ke DO, cek ulang apakah DO kini sudah tersedia
        $linkedDo = $item->deliveryOrderReceipt;
        if (! $linkedDo) {
            $linkedDo = DeliveryOrderReceipt::where('document_code', $item->document_code)->first();
            if ($linkedDo) {
                $updateItem['delivery_order_receipt_id'] = $linkedDo->id;
                $updateItem['status'] = 'Matched';
            }
        }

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
     * @param  array<int, string>  $alreadyProcessed
     * @param  array<int, string>  $unposted103Documents
     * @param  array<int, string>  $invalidDocuments
     * @param  array<int, string>  $readyDocuments
     * @param  array<int, string>  $notFoundDocuments
     */
    protected function validateSingleDocument(
        string $documentCode,
        string $category,
        UploadedFile $file,
        array &$alreadyProcessed,
        array &$unposted103Documents,
        array &$invalidDocuments,
        array &$readyDocuments,
        array &$notFoundDocuments,
    ): void {
        $do = DeliveryOrderReceipt::where('document_code', $documentCode)->first();
        if (! $do) {
            $notFoundDocuments[] = $documentCode;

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
            ? "{$documentCode} (Tgl: {$existingDatesInfo})"
            : $documentCode;

        if ($do->receipt_mode === 'Termin') {
            $totalTermins = $do->termins()->count();
            $postedTermins = $do->termins()->whereNotNull('post_103')->count();

            if ($totalTermins > 0 && $grsCount >= $totalTermins) {
                $alreadyProcessed[] = $alreadyLabel;
                $hasError = true;
            } elseif ($postedTermins <= $grsCount) {
                $unposted103Documents[] = $documentCode;
                $hasError = true;
            } else {
                if (! $this->isDoExemptFromQcKembali($do)) {
                    $qcKembaliCount = $do->qcHistories()->where('status', 'Kembali')->count();
                    if ($qcKembaliCount <= $grsCount) {
                        $invalidDocuments[] = $documentCode;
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
                $unposted103Documents[] = $documentCode;
                $hasError = true;
            } else {
                if (! $this->isDoExemptFromQcKembali($do)) {
                    $latestQc = $do->qcHistories()->latest('id')->first();
                    if (! $latestQc || $latestQc->status !== 'Kembali') {
                        $invalidDocuments[] = $documentCode;
                        $hasError = true;
                    }
                }
            }
        }

        if (! $hasError) {
            $readyDocuments[] = $documentCode;
        }
    }

    /**
     * Mengekstrak No. GRS dari file PDF yang baru diunggah (untuk mendeteksi GRS parsial berbeda pada DO/PO yang sama).
     */
    protected function extractNoGrsFromUploadedFile(UploadedFile $file): ?string
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            return null;
        }

        try {
            $parsed = $this->pdfParser->parse($realPath);
            $noGrs = trim((string) ($parsed['no_grs'] ?? ''));

            return $noGrs !== '' ? $noGrs : null;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Memeriksa kelayakan 1 kode dokumen terhadap DeliveryOrderReceipt (Post 103, QC Kembali, duplikat GRS vs parsial berbeda)
     * tanpa mengubah status database, untuk kebutuhan Pre-Check upload gabungan.
     *
     * @return array{
     *     status: 'ready'|'warning'|'blocked',
     *     reason_code: ?string,
     *     message: string,
     *     do: ?DeliveryOrderReceipt,
     *     is_distinct_partial: bool
     * }
     */
    public function inspectDocumentEligibility(
        string $documentCode,
        string $category,
        ?string $uploadedNoGrs = null,
    ): array {
        $do = DeliveryOrderReceipt::with([
            'deliveryOrderReceiptDetails.purchaseOrderIssued',
            'grsRdtvItems.grsRdtv',
            'grsRdtvItems.invoicingReceipt',
            'qcHistories',
            'termins',
        ])->where('document_code', trim($documentCode))->first();

        if (! $do) {
            return [
                'status' => 'warning',
                'reason_code' => 'not_found',
                'message' => "Kode DO {$documentCode} tidak ditemukan di Penerimaan Barang (tetap bisa tersimpan sebagai Not Found, tanpa Invoice Barang otomatis).",
                'do' => null,
                'is_distinct_partial' => false,
            ];
        }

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
                    'message' => $alreadyLabel,
                    'do' => $do,
                    'is_distinct_partial' => false,
                ];
            }

            if ($postedTermins <= $grsCount) {
                return [
                    'status' => 'blocked',
                    'reason_code' => 'unposted_103',
                    'message' => 'Belum Post 103 untuk termin berikutnya.',
                    'do' => $do,
                    'is_distinct_partial' => false,
                ];
            }

            if (! $this->isDoExemptFromQcKembali($do)) {
                $qcKembaliCount = $do->qcHistories->where('status', 'Kembali')->count();
                if ($qcKembaliCount <= $grsCount) {
                    return [
                        'status' => 'blocked',
                        'reason_code' => 'qc_not_returned',
                        'message' => 'Belum kembali dari QC untuk termin berikutnya.',
                        'do' => $do,
                        'is_distinct_partial' => false,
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
                        'message' => $alreadyLabel,
                        'do' => $do,
                        'is_distinct_partial' => false,
                    ];
                }
            }

            if (is_null($do->post_103)) {
                return [
                    'status' => 'blocked',
                    'reason_code' => 'unposted_103',
                    'message' => 'Belum Post 103.',
                    'do' => $do,
                    'is_distinct_partial' => false,
                ];
            }

            if (! $this->isDoExemptFromQcKembali($do)) {
                $latestQc = $do->qcHistories->sortByDesc('id')->first();
                if (! $latestQc || $latestQc->status !== 'Kembali') {
                    return [
                        'status' => 'blocked',
                        'reason_code' => 'qc_not_returned',
                        'message' => 'Belum kembali dari QC.',
                        'do' => $do,
                        'is_distinct_partial' => false,
                    ];
                }
            }
        }

        return [
            'status' => 'ready',
            'reason_code' => null,
            'message' => $isDistinctPartial
                ? 'Siap diproses (GRS parsial baru dengan No. GRS berbeda).'
                : 'Siap diproses.',
            'do' => $do,
            'is_distinct_partial' => $isDistinctPartial,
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
