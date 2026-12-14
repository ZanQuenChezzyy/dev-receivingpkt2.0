<?php

namespace App\Services;

use App\Models\SparepartLoanReceipt;
use App\Models\SparepartStockCard;
use App\Models\SparepartWarehouse;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SparepartLoanHandoverService
{
    public function __construct(
        private readonly SparepartWarehouseAccessService $accessService,
        private readonly SparepartStockLedgerService $ledgerService,
    ) {}

    public function generateLoanNumber(): string
    {
        $prefix = 'PINJ-SP/'.now()->format('Ym').'/';
        $last = SparepartLoanReceipt::query()
            ->where('loan_no', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        $seq = 1;
        if ($last instanceof SparepartLoanReceipt && preg_match('/\/(\d+)$/', $last->loan_no, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Mencatat serah terima barang peminjaman user dari Receiving ke Pergudangan Sparepart.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handoffFromReceiving(array $payload, User $sender): SparepartLoanReceipt
    {
        return DB::transaction(function () use ($payload, $sender): SparepartLoanReceipt {
            return SparepartLoanReceipt::query()->create([
                'loan_no' => $payload['loan_no'] ?? $this->generateLoanNumber(),
                'source_type' => $payload['source_type'] ?? 'receiving_loan',
                'delivery_order_receipt_id' => $payload['delivery_order_receipt_id'] ?? null,
                'delivery_order_receipt_detail_id' => $payload['delivery_order_receipt_detail_id'] ?? null,
                'material_issue_id' => $payload['material_issue_id'] ?? null,
                'sparepart_warehouse_id' => $payload['sparepart_warehouse_id'],
                'material_code_sap' => trim((string) ($payload['material_code_sap'] ?? '')),
                'description' => $payload['description'] ?? null,
                'qty_borrowed' => (float) ($payload['qty_borrowed'] ?? 0),
                'uom' => $payload['uom'] ?? 'EA',
                'borrower_name' => $payload['borrower_name'] ?? null,
                'borrower_npk' => $payload['borrower_npk'] ?? null,
                'borrower_unit' => $payload['borrower_unit'] ?? null,
                'equipment_no' => $payload['equipment_no'] ?? null,
                'handover_date' => $payload['handover_date'] ?? now()->toDateString(),
                'return_due_date' => $payload['return_due_date'] ?? null,
                'status' => SparepartLoanReceipt::STATUS_WAITING,
                'receiving_handed_by' => $sender->id,
                'notes' => $payload['notes'] ?? null,
                'post_to_stock' => (bool) ($payload['post_to_stock'] ?? false),
                'stock_posted' => false,
            ]);
        });
    }

    /**
     * Mengonfirmasi penerimaan barang peminjaman user di gudang tujuan secara idempoten.
     */
    public function confirmReceiveAtWarehouse(
        SparepartLoanReceipt $loan,
        float $qtyReceived,
        ?string $binLokasi,
        bool $postToStock,
        User $receiver,
        ?string $notes = null,
    ): SparepartLoanReceipt {
        $warehouse = $loan->warehouse;
        if (! $warehouse instanceof SparepartWarehouse) {
            throw new RuntimeException('Gudang tujuan peminjaman tidak ditemukan.');
        }

        $this->accessService->assertCanManageWarehouse($receiver, $warehouse);

        return DB::transaction(function () use ($loan, $warehouse, $qtyReceived, $binLokasi, $postToStock, $receiver, $notes): SparepartLoanReceipt {
            $locked = SparepartLoanReceipt::query()->whereKey($loan->id)->lockForUpdate()->firstOrFail();

            // Idempotensi: bila sudah diterima gudang atau selesai, jangan memposting ulang stok
            if ($locked->status !== SparepartLoanReceipt::STATUS_WAITING) {
                return $locked;
            }

            $cleanQty = round(max(0.0, $qtyReceived), 4);
            $shouldPost = $postToStock && ! $locked->stock_posted && $cleanQty > 0;

            $locked->update([
                'qty_received_warehouse' => $cleanQty,
                'bin_lokasi' => filled($binLokasi) ? trim((string) $binLokasi) : $locked->bin_lokasi,
                'post_to_stock' => $postToStock,
                'stock_posted' => $shouldPost ? true : $locked->stock_posted,
                'status' => SparepartLoanReceipt::STATUS_RECEIVED,
                'received_at' => now(),
                'warehouse_received_by' => $receiver->id,
                'notes' => filled($notes) ? trim((string) $notes) : $locked->notes,
            ]);

            if ($shouldPost) {
                $this->ledgerService->recordIn(
                    warehouse: $warehouse,
                    materialCode: $locked->material_code_sap,
                    description: $locked->description,
                    uom: $locked->uom,
                    qty: $cleanQty,
                    referenceNo: $locked->loan_no,
                    actor: $receiver,
                    binLokasi: $locked->bin_lokasi,
                    movementType: SparepartStockCard::MOVEMENT_LOAN_IN,
                    sourceType: SparepartLoanReceipt::class,
                    sourceId: $locked->id,
                    notes: "Penerimaan peminjaman user ({$locked->borrower_name})",
                );
            }

            return $locked->fresh();
        });
    }

    public function completeLoan(SparepartLoanReceipt $loan, User $actor, ?string $notes = null): SparepartLoanReceipt
    {
        $warehouse = $loan->warehouse;
        if (! $warehouse instanceof SparepartWarehouse) {
            throw new RuntimeException('Gudang tujuan peminjaman tidak ditemukan.');
        }

        $this->accessService->assertCanManageWarehouse($actor, $warehouse);

        $loan->update([
            'status' => SparepartLoanReceipt::STATUS_COMPLETED,
            'completed_at' => now(),
            'notes' => filled($notes) ? trim((string) $notes) : $loan->notes,
        ]);

        return $loan->fresh();
    }
}
