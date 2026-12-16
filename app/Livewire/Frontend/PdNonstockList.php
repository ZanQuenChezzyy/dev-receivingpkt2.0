<?php

namespace App\Livewire\Frontend;

use App\Models\DeliveryOrderReceiptDetail;
use Livewire\Component;
use Livewire\WithPagination;

class PdNonstockList extends Component
{
    use WithPagination;

    public const array ALLOWED_TABS = ['PD', 'NONSTOCK', 'INVESTASI'];

    public string $activeTab = 'PD';

    public string $search = '';

    public string $layout = 'grid'; // 'grid' or 'table'

    protected $queryString = [
        'activeTab' => ['except' => 'PD'],
        'search' => ['except' => ''],
        'layout' => ['except' => 'grid'],
    ];

    public function mount(): void
    {
        $this->activeTab = $this->normalizeTab($this->activeTab);
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $this->normalizeTab($tab);
        $this->resetPage();
    }

    public function updatedActiveTab(): void
    {
        $this->activeTab = $this->normalizeTab($this->activeTab);
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    protected function normalizeTab(?string $tab): string
    {
        $upper = strtoupper(trim((string) $tab));

        return in_array($upper, self::ALLOWED_TABS, true) ? $upper : 'PD';
    }

    public function getItemsProperty()
    {
        $tab = $this->normalizeTab($this->activeTab);

        $query = DeliveryOrderReceiptDetail::with(['deliveryOrderReceipt', 'purchaseOrderIssued', 'locationReceiving'])
            ->where('mrp_type', $tab)
            ->when($tab === 'PD', function ($q): void {
                $q->where('material_type', 'ZSP');
            })
            ->when($tab === 'NONSTOCK', function ($q): void {
                $q->where(function ($sub): void {
                    $sub->where('material_type', 'ZSP')
                        ->orWhereNull('material_type');
                });
            })
            ->whereDoesntHave('deliveryOrderReceipt', function ($q): void {
                $q->where('status', 'RDTV');
            })
            ->whereRaw('quantity > (SELECT COALESCE(SUM(diserahkan), 0) FROM material_issue_details WHERE material_issue_details.delivery_order_receipt_detail_id = delivery_order_receipt_details.id)');

        if (! empty($this->search)) {
            $term = trim($this->search);
            $query->where(function ($q) use ($term): void {
                $q->where('description', 'like', '%'.$term.'%')
                    ->orWhere('material_code', 'like', '%'.$term.'%')
                    ->orWhereHas('purchaseOrderIssued', function ($qPo) use ($term): void {
                        $qPo->where('purchase_order_no', 'like', '%'.$term.'%')
                            ->orWhere('description', 'like', '%'.$term.'%')
                            ->orWhere('material_code', 'like', '%'.$term.'%')
                            ->orWhere('requisitioner', 'like', '%'.$term.'%');
                    });
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate(12);
    }

    public function render()
    {
        return view('livewire.frontend.pd-nonstock-list')
            ->layout('components.layouts.frontend')
            ->title(__('Daftar Material PD, Non-Stock & Investasi'));
    }
}
