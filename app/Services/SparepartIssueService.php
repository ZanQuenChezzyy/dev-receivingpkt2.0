<?php

namespace App\Services;

use App\Models\SparepartIssue;
use App\Models\SparepartIssueItem;
use App\Models\SparepartStockCard;
use App\Models\SparepartWarehouse;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class SparepartIssueService
{
    public function __construct(
        private readonly SparepartWarehouseAccessService $accessService,
        private readonly SparepartStockLedgerService $ledgerService,
    ) {}

    public function generateMirNumber(): string
    {
        $prefix = 'MIR-SP/'.now()->format('Ym').'/';
        $last = SparepartIssue::query()
            ->where('mir_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        $seq = 1;
        if ($last instanceof SparepartIssue && preg_match('/\/(\d+)$/', $last->mir_number, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Membuat MIR / Pengambilan Material per Gudang (Rutin atau TA) secara atomik.
     * Pengambilan saat `qty_boh < qty_issued` tetap diizinkan dengan penanda audit BOH negatif.
     *
     * @param  array<string, mixed>  $header
     * @param  list<array<string, mixed>>  $items
     */
    public function createIssue(
        array $header,
        array $items,
        ?User $actor = null,
        bool $enforceWarehouseScope = true,
    ): SparepartIssue {
        $validItems = array_values(array_filter($items, static function (array $rawItem): bool {
            $materialCode = trim((string) ($rawItem['material_code_sap'] ?? ''));
            $qty = (float) ($rawItem['qty_issued'] ?? $rawItem['qty_requested'] ?? 0);

            return $materialCode !== '' && $qty > 0;
        }));

        if ($validItems === []) {
            throw new InvalidArgumentException('Minimal satu item material valid (qty > 0) harus diisi untuk membuat MIR.');
        }

        $warehouse = SparepartWarehouse::query()->find($header['sparepart_warehouse_id'] ?? null);
        if (! $warehouse instanceof SparepartWarehouse) {
            throw new RuntimeException('Gudang / SLoc tujuan MIR tidak ditemukan.');
        }

        if ($enforceWarehouseScope && $actor instanceof User) {
            $this->accessService->assertCanManageWarehouse($actor, $warehouse);
        }

        return DB::transaction(function () use ($header, $validItems, $warehouse, $actor): SparepartIssue {
            $issueType = in_array($header['issue_type'] ?? 'rutin', [SparepartIssue::TYPE_RUTIN, SparepartIssue::TYPE_TA], true)
                ? (string) $header['issue_type']
                : SparepartIssue::TYPE_RUTIN;

            $mirNumber = filled($header['mir_number'] ?? null)
                ? trim((string) $header['mir_number'])
                : $this->generateMirNumber();

            $issue = SparepartIssue::query()->create([
                'mir_number' => $mirNumber,
                'issue_type' => $issueType,
                'sparepart_warehouse_id' => $warehouse->id,
                'reservation_no' => $header['reservation_no'] ?? null,
                'inspect_reservasi' => (bool) ($header['inspect_reservasi'] ?? false),
                'inspect_ci' => (bool) ($header['inspect_ci'] ?? false),
                'status' => SparepartIssue::STATUS_PENDING_INSPECTION,
                'has_negative_stock_override' => false,
                'requester_npk' => $header['requester_npk'] ?? null,
                'requester_name' => $header['requester_name'] ?? null,
                'unit_kerja' => $header['unit_kerja'] ?? null,
                'no_hp' => $header['no_hp'] ?? null,
                'equipment_no' => $header['equipment_no'] ?? null,
                'pabrik' => $header['pabrik'] ?? null,
                'area' => $header['area'] ?? null,
                'planner_name' => $header['planner_name'] ?? null,
                'requester_signature' => $header['requester_signature'] ?? null,
                'issuer_signature' => $header['issuer_signature'] ?? null,
                'requested_at' => $header['requested_at'] ?? now(),
                'notes' => $header['notes'] ?? null,
                'created_by' => $actor?->id,
            ]);

            $hasNegativeOverride = false;

            foreach ($validItems as $rawItem) {
                $materialCode = trim((string) ($rawItem['material_code_sap'] ?? ''));
                $qtyRequested = round((float) ($rawItem['qty_requested'] ?? $rawItem['qty_issued'] ?? 0), 4);
                $qtyIssued = round((float) ($rawItem['qty_issued'] ?? $qtyRequested), 4);

                if ($materialCode === '' || $qtyIssued <= 0) {
                    continue;
                }

                $out = $this->ledgerService->recordOut(
                    warehouse: $warehouse,
                    materialCode: $materialCode,
                    description: $rawItem['description'] ?? null,
                    uom: $rawItem['uom'] ?? 'EA',
                    qty: $qtyIssued,
                    referenceNo: filled($issue->reservation_no) ? (string) $issue->reservation_no : $mirNumber,
                    actor: $actor,
                    allowNegative: true,
                    movementType: SparepartStockCard::MOVEMENT_OUT,
                    sourceType: SparepartIssue::class,
                    sourceId: $issue->id,
                    notes: 'Pengambilan '.strtoupper($issueType)." {$mirNumber} ({$issue->requester_name})",
                );

                if ($out['is_negative_stock']) {
                    $hasNegativeOverride = true;
                }

                SparepartIssueItem::query()->create([
                    'sparepart_issue_id' => $issue->id,
                    'sparepart_stock_id' => $out['stock']->id,
                    'material_code_sap' => $materialCode,
                    'description' => $rawItem['description'] ?: $out['stock']->description,
                    'uom' => $rawItem['uom'] ?: $out['stock']->uom,
                    'qty_requested' => $qtyRequested,
                    'qty_issued' => $qtyIssued,
                    'boh_before' => $out['boh_before'],
                    'boh_after' => $out['boh_after'],
                    'is_negative_stock_override' => $out['is_negative_stock'],
                    'bin_lokasi' => $out['stock']->bin_lokasi,
                ]);
            }

            if ($hasNegativeOverride) {
                $issue->update(['has_negative_stock_override' => true]);
            }

            if ($issue->inspect_reservasi && $issue->inspect_ci) {
                $issue->update([
                    'status' => SparepartIssue::STATUS_ISSUED,
                    'issued_at' => now(),
                ]);
            }

            return $issue->fresh(['items', 'warehouse']);
        });
    }

    public function toggleInspectReservasi(SparepartIssue $issue, bool $checked, User $actor): SparepartIssue
    {
        $warehouse = $issue->warehouse;
        if (! $warehouse instanceof SparepartWarehouse) {
            throw new RuntimeException('Data gudang MIR tidak ditemukan.');
        }

        $this->accessService->assertCanManageWarehouse($actor, $warehouse);

        $issue->update([
            'inspect_reservasi' => $checked,
            'inspect_reservasi_at' => $checked ? now() : null,
            'inspect_reservasi_by' => $checked ? $actor->id : null,
        ]);

        return $this->syncIssuedTransition($issue->fresh());
    }

    public function toggleInspectCi(SparepartIssue $issue, bool $checked, User $actor): SparepartIssue
    {
        $warehouse = $issue->warehouse;
        if (! $warehouse instanceof SparepartWarehouse) {
            throw new RuntimeException('Data gudang MIR tidak ditemukan.');
        }

        $this->accessService->assertCanManageWarehouse($actor, $warehouse);

        $issue->update([
            'inspect_ci' => $checked,
            'inspect_ci_at' => $checked ? now() : null,
            'inspect_ci_by' => $checked ? $actor->id : null,
        ]);

        return $this->syncIssuedTransition($issue->fresh());
    }

    protected function syncIssuedTransition(SparepartIssue $issue): SparepartIssue
    {
        if ($issue->status === SparepartIssue::STATUS_CANCELLED) {
            return $issue;
        }

        if ($issue->inspect_reservasi && $issue->inspect_ci) {
            $issue->update([
                'status' => SparepartIssue::STATUS_ISSUED,
                'issued_at' => $issue->issued_at ?? now(),
            ]);
        } else {
            $issue->update([
                'status' => SparepartIssue::STATUS_PENDING_INSPECTION,
                'issued_at' => null,
            ]);
        }

        return $issue->fresh();
    }
}
