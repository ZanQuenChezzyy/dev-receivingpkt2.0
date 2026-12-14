<?php

namespace App\Livewire\Frontend;

use App\Models\SparepartIssue;
use App\Models\SparepartMasterPlanner;
use App\Models\SparepartMasterPlantArea;
use App\Models\SparepartMasterUser;
use App\Models\SparepartStock;
use App\Models\SparepartWarehouse;
use App\Services\SparepartIssueService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Component;

class PublicSparepartMirForm extends Component
{
    public ?int $sparepart_warehouse_id = null;

    public string $issue_type = SparepartIssue::TYPE_RUTIN;

    public string $reservation_no = '';

    public string $requester_npk = '';

    public string $requester_name = '';

    public string $unit_kerja = '';

    public string $no_hp = '';

    public string $equipment_no = '';

    public string $pabrik = '';

    public string $area = '';

    public string $planner_name = '';

    public string $notes = '';

    /**
     * @var list<array{material_code_sap: string, description: string, uom: string, qty_requested: float|int|string, current_boh: ?float}>
     */
    public array $items = [];

    public ?string $submittedMirNumber = null;

    public bool $submittedWithNegativeWarning = false;

    public function mount(): void
    {
        if (Schema::hasTable('sparepart_warehouses')) {
            $this->sparepart_warehouse_id = SparepartWarehouse::query()
                ->where('is_active', true)
                ->orderBy('storage_location')
                ->value('id');
        }

        $this->items = [$this->blankItemRow()];
    }

    public function addItem(): void
    {
        $this->items[] = $this->blankItemRow();
    }

    public function removeItem(int $index): void
    {
        if (count($this->items) <= 1) {
            return;
        }

        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function updatedSparepartWarehouseId(): void
    {
        foreach (array_keys($this->items) as $index) {
            if (trim((string) ($this->items[$index]['material_code_sap'] ?? '')) !== '') {
                $this->lookupMaterial($index);
            }
        }
    }

    public function updatedRequesterNpk(string $value): void
    {
        $clean = trim($value);
        if ($clean === '' || ! Schema::hasTable('sparepart_master_users')) {
            return;
        }

        $master = SparepartMasterUser::query()->where('npk', $clean)->first();
        if ($master instanceof SparepartMasterUser) {
            $this->requester_name = $master->name;
            $this->unit_kerja = (string) ($master->unit_kerja ?? $this->unit_kerja);
            $this->no_hp = (string) ($master->no_hp ?? $this->no_hp);
        }
    }

    public function lookupMaterial(int $index): void
    {
        if (! isset($this->items[$index]) || ! $this->sparepart_warehouse_id || ! Schema::hasTable('sparepart_stocks')) {
            return;
        }

        $code = trim((string) ($this->items[$index]['material_code_sap'] ?? ''));
        if ($code === '') {
            return;
        }

        $stock = SparepartStock::query()
            ->where('sparepart_warehouse_id', $this->sparepart_warehouse_id)
            ->where('material_code_sap', $code)
            ->first();

        if ($stock instanceof SparepartStock) {
            $this->items[$index]['description'] = (string) $stock->description;
            $this->items[$index]['uom'] = (string) $stock->uom;
            $this->items[$index]['current_boh'] = (float) $stock->qty_boh;
        } else {
            $this->items[$index]['current_boh'] = 0.0;
        }
    }

    public function hasAnyNegativeStockWarning(): bool
    {
        foreach ($this->items as $row) {
            $qty = (float) ($row['qty_requested'] ?? 0);
            $boh = $row['current_boh'] ?? null;
            if ($boh !== null && $qty > (float) $boh) {
                return true;
            }
        }

        return false;
    }

    public function submit(): void
    {
        $validated = $this->validate([
            'sparepart_warehouse_id' => ['required', 'integer', 'exists:sparepart_warehouses,id'],
            'issue_type' => ['required', 'in:rutin,ta'],
            'reservation_no' => ['nullable', 'string', 'max:100'],
            'requester_npk' => ['required', 'string', 'max:64'],
            'requester_name' => ['required', 'string', 'max:180'],
            'unit_kerja' => ['required', 'string', 'max:180'],
            'no_hp' => ['nullable', 'string', 'max:60'],
            'equipment_no' => ['nullable', 'string', 'max:120'],
            'pabrik' => ['nullable', 'string', 'max:120'],
            'area' => ['nullable', 'string', 'max:180'],
            'planner_name' => ['nullable', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.material_code_sap' => ['required', 'string', 'max:64'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.uom' => ['required', 'string', 'max:32'],
            'items.*.qty_requested' => ['required', 'numeric', 'gt:0'],
        ]);

        $issue = app(SparepartIssueService::class)->createIssue(
            header: [
                'sparepart_warehouse_id' => $validated['sparepart_warehouse_id'],
                'issue_type' => $validated['issue_type'],
                'reservation_no' => $validated['reservation_no'] ?: null,
                'requester_npk' => $validated['requester_npk'],
                'requester_name' => $validated['requester_name'],
                'unit_kerja' => $validated['unit_kerja'],
                'no_hp' => $validated['no_hp'] ?: null,
                'equipment_no' => $validated['equipment_no'] ?: null,
                'pabrik' => $validated['pabrik'] ?: null,
                'area' => $validated['area'] ?: null,
                'planner_name' => $validated['planner_name'] ?: null,
                'notes' => $validated['notes'] ?: null,
            ],
            items: array_map(static fn (array $row): array => [
                'material_code_sap' => $row['material_code_sap'],
                'description' => $row['description'],
                'uom' => $row['uom'],
                'qty_requested' => (float) $row['qty_requested'],
                'qty_issued' => (float) $row['qty_requested'],
            ], $validated['items']),
            actor: auth()->user(),
            enforceWarehouseScope: false,
        );

        $this->submittedMirNumber = $issue->mir_number;
        $this->submittedWithNegativeWarning = (bool) $issue->has_negative_stock_override;
        $this->items = [$this->blankItemRow()];
        $this->reservation_no = '';
        $this->notes = '';
    }

    /**
     * @return array{material_code_sap: string, description: string, uom: string, qty_requested: int, current_boh: ?float}
     */
    protected function blankItemRow(): array
    {
        return [
            'material_code_sap' => '',
            'description' => '',
            'uom' => 'EA',
            'qty_requested' => 1,
            'current_boh' => null,
        ];
    }

    #[Layout('components.layouts.frontend')]
    public function render(): View
    {
        $warehouses = Schema::hasTable('sparepart_warehouses')
            ? SparepartWarehouse::query()->where('is_active', true)->orderBy('storage_location')->get()
            : collect();

        $planners = Schema::hasTable('sparepart_master_planners')
            ? SparepartMasterPlanner::query()->where('is_active', true)->orderBy('name')->pluck('name')->all()
            : [];

        $plantAreas = Schema::hasTable('sparepart_master_plant_areas')
            ? SparepartMasterPlantArea::query()->where('is_active', true)->orderBy('pabrik')->get()
            : collect();

        return view('livewire.frontend.public-sparepart-mir-form', [
            'warehouses' => $warehouses,
            'planners' => $planners,
            'pabrikOptions' => $plantAreas->pluck('pabrik')->unique()->values()->all(),
            'areaOptions' => $plantAreas->pluck('area')->unique()->values()->all(),
            'hasNegativeWarning' => $this->hasAnyNegativeStockWarning(),
        ])->title(__('Formulir Pengambilan Material Gudang Sparepart (MIR)'));
    }
}
