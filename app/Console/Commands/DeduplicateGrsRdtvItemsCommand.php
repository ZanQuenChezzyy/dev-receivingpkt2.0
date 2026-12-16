<?php

namespace App\Console\Commands;

use App\Models\DeliveryOrderReceipt;
use App\Models\GrsRdtvItem;
use App\Models\InvoicingReceipt;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeduplicateGrsRdtvItemsCommand extends Command
{
    protected $signature = 'grs:deduplicate-items {--apply : Terapkan penghapusan duplikat record & file fisik yang tidak terpakai}';

    protected $description = 'Mendeteksi dan membersihkan duplikat GrsRdtvItem serta berkas fisik GRS/RDTV duplikat sambil mempertahankan penerimaan terpisah (beda DO, beda No. GRS parsial, atau multi-termin).';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $this->info($apply ? 'Mode: APPLY (menghapus duplikat secara aman)' : 'Mode: DRY-RUN (hanya simulasi, gunakan --apply untuk mengeksekusi)');

        $allItems = GrsRdtvItem::query()
            ->with(['grsRdtv', 'deliveryOrderReceipt', 'invoicingReceipt'])
            ->orderBy('id')
            ->get();

        // Kelompokkan per (category, delivery_order_receipt_id) atau (category, document_code) untuk orphan
        $groups = $allItems->groupBy(function (GrsRdtvItem $item): string {
            $cat = strtoupper((string) ($item->grsRdtv?->category ?? 'ORPHAN'));
            if ($item->delivery_order_receipt_id !== null) {
                return "{$cat}|DO:{$item->delivery_order_receipt_id}";
            }

            return "{$cat}|CODE:".strtoupper(trim((string) $item->document_code));
        });

        $duplicateGroups = 0;
        $removedItems = 0;
        $relinkedInvoices = 0;
        $deletedFiles = 0;

        foreach ($groups as $groupKey => $groupItems) {
            if ($groupItems->count() <= 1) {
                continue;
            }

            /** @var Collection<int, GrsRdtvItem> $groupItems */
            $category = strtoupper((string) ($groupItems->first()->grsRdtv?->category ?? 'ORPHAN'));
            $do = $groupItems->first()->deliveryOrderReceipt;

            // Tentukan item-item yang WAJIB dipertahankan (bisa >1 bila beda No. GRS parsial atau multi-termin beda berkas)
            $sorted = $groupItems->sortByDesc(function (GrsRdtvItem $it) use ($category): array {
                $docNo = $category === 'RDTV'
                    ? trim((string) ($it->invoicingReceipt?->no_rdtv ?? ''))
                    : trim((string) ($it->invoicingReceipt?->no_grs ?? ''));
                $hasFile = filled($it->file_path) && Storage::disk('public')->exists((string) $it->file_path);

                return [
                    $it->invoicingReceipt !== null ? 1 : 0,
                    $docNo !== '' ? 1 : 0,
                    $hasFile ? 1 : 0,
                    (int) $it->id,
                ];
            })->values();

            $keepIds = [];

            if ($category === 'GRS') {
                $distinctNoGrs = $sorted
                    ->filter(fn (GrsRdtvItem $it): bool => trim((string) ($it->invoicingReceipt?->no_grs ?? '')) !== '')
                    ->unique(fn (GrsRdtvItem $it): string => strtoupper(trim((string) $it->invoicingReceipt->no_grs)))
                    ->values();

                if ($distinctNoGrs->count() > 1) {
                    $keepIds = $distinctNoGrs->pluck('id')->all();
                } elseif ($do instanceof DeliveryOrderReceipt && $do->receipt_mode === 'Termin') {
                    $distinctFiles = $sorted
                        ->filter(fn (GrsRdtvItem $it): bool => filled($it->file_path))
                        ->unique(fn (GrsRdtvItem $it): string => (string) $it->file_path)
                        ->values();

                    if ($distinctFiles->count() > 1) {
                        $keepIds = $distinctFiles->pluck('id')->all();
                    }
                }
            }

            if ($keepIds === []) {
                $keepIds = [$sorted->first()->id];
            }

            $canonicalId = $keepIds[0];
            $toRemove = $sorted->reject(fn (GrsRdtvItem $it): bool => in_array($it->id, $keepIds, true))->values();

            if ($toRemove->isEmpty()) {
                continue;
            }

            $duplicateGroups++;
            $this->line(sprintf(
                '[%s] Simpan ID: %s | Hapus duplikat ID: %s',
                $groupKey,
                implode(',', $keepIds),
                $toRemove->pluck('id')->implode(','),
            ));

            foreach ($toRemove as $dup) {
                $removedItems++;
                $dupFile = $dup->file_path;

                if ($apply) {
                    DB::transaction(function () use ($dup, $canonicalId, &$relinkedInvoices): void {
                        $moved = InvoicingReceipt::query()
                            ->where('grs_rdtv_item_id', $dup->id)
                            ->update(['grs_rdtv_item_id' => $canonicalId]);
                        $relinkedInvoices += $moved;

                        // Hapus langsung dari DB agar event deleting pada model tidak ikut menghapus InvoicingReceipt kanonik
                        DB::table('grs_rdtv_items')->where('id', $dup->id)->delete();
                    });

                    if (filled($dupFile)) {
                        $stillUsed = DB::table('grs_rdtv_items')->where('file_path', $dupFile)->exists()
                            || DB::table('invoicing_receipts')->where('dokumen_verifikasi_grs', $dupFile)->exists();

                        if (! $stillUsed && Storage::disk('public')->exists((string) $dupFile)) {
                            Storage::disk('public')->delete((string) $dupFile);
                            $deletedFiles++;
                        }
                    }
                }
            }
        }

        $this->newLine();
        $this->info("Ringkasan: {$duplicateGroups} grup duplikat, {$removedItems} baris duplikat ".($apply ? 'dihapus' : 'terdeteksi').", {$relinkedInvoices} invoice ditautkan ulang, {$deletedFiles} berkas fisik duplikat dihapus.");

        return self::SUCCESS;
    }
}
