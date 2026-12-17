<?php

namespace App\Livewire\Frontend;

use App\Models\DeliveryOrderReceiptDetail;
use App\Models\MaterialIssue;
use App\Models\MaterialIssueDetail;
use App\Models\PurchaseOrderIssued;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

class PublicMaterialIssueForm extends Component
{
    // Form Properties
    public string $diminta_oleh = '';

    public string $npk = '';

    public string $diterima_oleh = '';

    public string $no_hp = '';

    public string $departemen = '';

    public string $bagian = '';

    // Signatures
    public ?string $diminta_signature = null;

    public string $disetujui_oleh = '';

    public string $disetujui_npk = '';

    public ?string $disetujui_signature = null;

    public bool $requiresIstekSignature = false;

    public string $diserahkan_oleh = '';

    public string $diserahkan_npk = '';

    public ?string $diserahkan_signature = null;

    public string $tanggal = '';

    public string|int $purchase_order_issued_id = '';

    public string $no_reservasi = '';

    public string $no_jor_wo = '';

    public string $no_alat = '';

    public string $kode_biaya = '';

    public string $digunakan_untuk = '';

    public bool $agreement = false;

    public array $details = [];

    // Custom Options
    public string $pilihan_istek = '';

    public string $pilihan_receiving = '';

    public array $receiving_users = [];

    // Search properties
    #[Url(as: 'po')]
    public string $po_search = '';

    #[Url(as: 'draft')]
    public string $draftCodeParam = '';

    public ?int $activeDraftId = null;

    public string $activeDraftCode = '';

    public bool $showDraftListModal = false;

    public string $draftSearch = '';

    public bool $showDraftSavedModal = false;

    public string $lastSavedDraftCode = '';

    public string $lastSubmittedMirNumber = '';

    public string $search_mode = 'po'; // 'po' or 'sn'

    public mixed $available_pos = [];

    public array $available_po_items = [];

    public bool $showSuccessMessage = false;

    public bool $showConfirmModal = false;

    public function mount()
    {
        $this->tanggal = now()->format('Y-m-d');
        $this->addDetail();
        $this->searchPOs();

        $this->receiving_users = User::where('is_active', true)
            ->whereDoesntHave('roles', function ($q) {
                $q->where('name', 'AVP Receiving');
            })->get(['id', 'name', 'npk'])->toArray();

        if (! empty($this->draftCodeParam) && Schema::hasColumn('material_issues', 'status')) {
            $this->loadDraft($this->draftCodeParam);

            return;
        }

        if (! empty($this->po_search) && count($this->available_pos) > 0) {
            $matchedPo = collect($this->available_pos)->firstWhere('purchase_order_no', $this->po_search);
            if ($matchedPo) {
                $this->purchase_order_issued_id = $matchedPo->id;
                $this->updatedPurchaseOrderIssuedId($this->purchase_order_issued_id);
            }
        }
    }

    public function updatedDimintaOleh(string $value)
    {
        $this->diterima_oleh = $value;
    }

    public function updatedPilihanIstek(string $value)
    {
        if ($value === 'Pasarela') {
            $this->disetujui_oleh = 'Pasarela';
            $this->disetujui_npk = '4124213';
        } elseif ($value === 'Joko') {
            $this->disetujui_oleh = 'Joko';
            $this->disetujui_npk = 'KNEB22684';
        } else {
            $this->disetujui_oleh = '';
            $this->disetujui_npk = '';
        }
    }

    public function updatedPilihanReceiving(string $value)
    {
        if ($value && $value !== 'Lainnya') {
            $user = collect($this->receiving_users)->firstWhere('id', (int) $value);
            if ($user) {
                $this->diserahkan_oleh = $user['name'];
                $this->diserahkan_npk = $user['npk'] ?? '';
            }
        } else {
            $this->diserahkan_oleh = '';
            $this->diserahkan_npk = '';
        }
    }

    public function updatedPoSearch()
    {
        $this->searchPOs();
    }

    public function updatedSearchMode()
    {
        $this->po_search = '';
        $this->available_pos = [];
    }

    public function searchPOs()
    {
        $query = PurchaseOrderIssued::whereHas('deliveryOrderReceiptDetails');

        if (! empty($this->po_search)) {
            if ($this->search_mode === 'po') {
                $query->where('purchase_order_no', 'like', '%'.$this->po_search.'%');
            } else {
                $query->whereHas('deliveryOrderReceiptDetails', function ($q2) {
                    $q2->where('material_code', 'like', '%'.$this->po_search.'%');
                });
            }
        }

        $this->available_pos = $query->limit(20)->get()->unique('purchase_order_no');
    }

    /**
     * Memuat daftar item material beserta BOH dan status GRS terkini dari PO terpilih.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function loadAvailablePoItems(mixed $id): array
    {
        if (! $id) {
            return [];
        }

        $poItem = PurchaseOrderIssued::find($id);
        if (! $poItem) {
            return [];
        }

        $allPoItemIds = PurchaseOrderIssued::where('purchase_order_no', $poItem->purchase_order_no)->pluck('id');
        $rawItems = DeliveryOrderReceiptDetail::with([
            'locationReceiving',
            'deliveryOrderReceipt.grsRdtvItems.grsRdtv',
        ])
            ->whereIn('purchase_order_issued_id', $allPoItemIds)
            ->get();

        return $rawItems->groupBy('item_no')->map(function ($group) {
            $first = $group->first();

            $combined_quantity = $group->sum('quantity');
            $combined_issued = $group->sum(function ($item) {
                return $item->issued_quantity;
            });
            $combined_boh = $combined_quantity - $combined_issued;

            $locations = $group->map(fn ($i) => $i->locationReceiving?->name)->filter()->unique()->implode(', ');

            $has_non_grs = $group->contains(function ($item) {
                if (! $item->deliveryOrderReceipt) {
                    return true;
                }

                $isGrs = ($item->deliveryOrderReceipt->status === 'GRS') ||
                    $item->deliveryOrderReceipt->grsRdtvItems->contains(function ($grsItem) {
                        return $grsItem->grsRdtv && $grsItem->grsRdtv->category === 'GRS';
                    });

                return ! $isGrs;
            });

            return [
                'id' => $first->item_no, // Gunakan item_no sebagai ID di frontend
                'item_no' => $first->item_no,
                'material_code' => $first->material_code,
                'description' => $first->description,
                'uoi' => $first->uoi,
                'combined_boh' => $combined_boh,
                'combined_locations' => $locations ?: 'Belum Diatur',
                'has_non_grs' => $has_non_grs,
            ];
        })->sortBy('item_no')->values()->toArray();
    }

    /**
     * Memperbarui BOH, lokasi, dan status GRS terbaru pada baris detail yang sedang dipilih.
     */
    protected function syncLiveDetailsWithAvailableItems(): void
    {
        if (! $this->purchase_order_issued_id) {
            return;
        }

        $this->available_po_items = $this->loadAvailablePoItems($this->purchase_order_issued_id);
        $itemsById = collect($this->available_po_items)->keyBy(fn (array $item): string => (string) $item['id']);

        foreach ($this->details as $index => $detail) {
            $detailId = (string) ($detail['delivery_order_receipt_detail_id'] ?? '');
            if ($detailId === '' || ! $itemsById->has($detailId)) {
                continue;
            }

            $item = $itemsById->get($detailId);
            $this->details[$index]['stock_no'] = $item['material_code'];
            $this->details[$index]['description'] = $item['description'];
            $this->details[$index]['location'] = $item['combined_locations'];
            $this->details[$index]['uoi'] = $item['uoi'];
            $this->details[$index]['boh'] = $item['combined_boh'];
            $this->details[$index]['has_non_grs'] = $item['has_non_grs'] ?? false;
        }

        $this->checkIfIstekSignatureRequired();
    }

    public function updatedPurchaseOrderIssuedId(mixed $id)
    {
        $this->available_po_items = $this->loadAvailablePoItems($id);

        // Reset details
        $this->details = [];
        $this->addDetail();

        // If there is only one item available, pre-select it
        if (count($this->available_po_items) === 1) {
            $singleItem = $this->available_po_items[0];
            $this->details[0]['delivery_order_receipt_detail_id'] = (string) $singleItem['id'];
            $this->details[0]['stock_no'] = $singleItem['material_code'];
            $this->details[0]['description'] = $singleItem['description'];
            $this->details[0]['location'] = $singleItem['combined_locations'];
            $this->details[0]['uoi'] = $singleItem['uoi'];
            $this->details[0]['boh'] = $singleItem['combined_boh'];
            $this->details[0]['has_non_grs'] = $singleItem['has_non_grs'];
        }

        $this->checkIfIstekSignatureRequired();
    }

    public function updatedDetails(mixed $value, string $key)
    {
        // $key looks like "0.delivery_order_receipt_detail_id" or "0.diminta"
        $parts = explode('.', $key);
        if (count($parts) === 2) {
            $index = $parts[0];
            $field = $parts[1];

            if ($field === 'delivery_order_receipt_detail_id') {
                $detailId = $value;
                if ($detailId !== '' && $detailId !== null) {
                    $item = collect($this->available_po_items)->firstWhere('id', (int) $detailId)
                        ?? collect($this->available_po_items)->firstWhere('id', (string) $detailId);

                    if ($item) {
                        $this->details[$index]['stock_no'] = $item['material_code'];
                        $this->details[$index]['description'] = $item['description'];
                        $this->details[$index]['location'] = $item['combined_locations'];
                        $this->details[$index]['uoi'] = $item['uoi'];
                        $this->details[$index]['boh'] = $item['combined_boh'];
                        $this->details[$index]['has_non_grs'] = $item['has_non_grs'] ?? false;
                    }
                } else {
                    $this->details[$index]['stock_no'] = '';
                    $this->details[$index]['description'] = '';
                    $this->details[$index]['location'] = '';
                    $this->details[$index]['uoi'] = '';
                    $this->details[$index]['boh'] = 0;
                    $this->details[$index]['has_non_grs'] = false;
                }
            } elseif ($field === 'diminta') {
                // Auto fill diserahkan
                $this->details[$index]['diserahkan'] = $value;
            }
        }

        $this->checkIfIstekSignatureRequired();
    }

    public function addDetail($showToast = false)
    {
        if (count($this->details) < count($this->available_po_items) || empty($this->available_po_items)) {
            $this->details[] = [
                'delivery_order_receipt_detail_id' => '',
                'stock_no' => '',
                'description' => '',
                'location' => '',
                'uoi' => '',
                'diminta' => '',
                'diserahkan' => '',
                'boh' => 0,
                'has_non_grs' => false,
            ];

            if ($showToast) {
                $this->dispatch('item-added', itemIndex: count($this->details));
            }
        }
    }

    public function removeDetail(int $index)
    {
        if (count($this->details) > 1) {
            unset($this->details[$index]);
            $this->details = array_values($this->details);
            $this->checkIfIstekSignatureRequired();
            $this->dispatch('item-removed');
        }
    }

    public function fillMaxBoh(int $index): void
    {
        if (isset($this->details[$index]) && isset($this->details[$index]['boh'])) {
            $boh = (float) $this->details[$index]['boh'];
            $this->details[$index]['diminta'] = $boh;
            $this->details[$index]['diserahkan'] = $boh;
        }
    }

    public function clearSelectedPo(): void
    {
        $this->purchase_order_issued_id = '';
        $this->po_search = '';
        $this->available_po_items = [];
        $this->details = [];
        $this->addDetail();
        $this->checkIfIstekSignatureRequired();
    }

    public function checkIfIstekSignatureRequired(): void
    {
        $requires = false;
        foreach ($this->details as $detail) {
            $detailId = $detail['delivery_order_receipt_detail_id'] ?? null;
            if ($detailId !== '' && $detailId !== null) {
                $item = collect($this->available_po_items)->firstWhere('id', (int) $detailId)
                    ?? collect($this->available_po_items)->firstWhere('id', (string) $detailId);

                if ($item && ! empty($item['has_non_grs'])) {
                    $requires = true;
                    break;
                }
            }
        }
        $this->requiresIstekSignature = $requires;
    }

    public function rules()
    {
        $rules = [
            'diminta_oleh' => 'required|string',
            'npk' => 'required|string',
            'diterima_oleh' => 'required|string',
            'no_hp' => 'required|string',
            'departemen' => 'required|string',
            'bagian' => 'required|string',
            'tanggal' => 'required|date',
            'purchase_order_issued_id' => 'required',
            'digunakan_untuk' => 'required|string',
            'agreement' => 'accepted',
            'diminta_signature' => 'required|string',
            'diserahkan_oleh' => 'required|string',
            'diserahkan_npk' => 'required|string',
            'diserahkan_signature' => 'required|string',
            'details.*.delivery_order_receipt_detail_id' => ['required', 'distinct'],
            'details.*.diminta' => [
                'required',
                'numeric',
                'min:0.01',
                function ($attribute, $value, $fail) {
                    // Extract index
                    $parts = explode('.', $attribute);
                    $index = $parts[1];
                    $boh = (float) ($this->details[$index]['boh'] ?? 0);
                    if ((float) $value > $boh) {
                        $fail("Kuantitas diminta melebihi sisa stok (BOH: {$boh}).");
                    }
                },
            ],
            'details.*.diserahkan' => 'required|numeric',
        ];

        if ($this->requiresIstekSignature) {
            $rules['disetujui_oleh'] = 'required|string';
            $rules['disetujui_npk'] = 'required|string';
            $rules['disetujui_signature'] = 'required|string';
        }

        return $rules;
    }

    public function messages()
    {
        return [
            'purchase_order_issued_id.required' => 'PO wajib dipilih.',
            'details.*.delivery_order_receipt_detail_id.required' => 'Material wajib dipilih.',
            'details.*.diminta.required' => 'Qty wajib diisi.',
            'details.*.diminta.numeric' => 'Qty harus berupa angka.',
            'details.*.diminta.min' => 'Qty harus lebih dari 0.',
            'agreement.accepted' => 'Anda harus menyetujui pernyataan ini sebelum mengirim form.',
            'diminta_signature.required' => 'Tanda tangan peminta wajib diisi.',
            'disetujui_oleh.required' => 'Nama pihak ISTEK wajib diisi karena material belum GRS.',
            'disetujui_npk.required' => 'NPK pihak ISTEK wajib diisi.',
            'disetujui_signature.required' => 'Tanda tangan ISTEK wajib diisi karena material belum GRS.',
            'diserahkan_oleh.required' => 'Nama pihak Receiving wajib diisi.',
            'diserahkan_npk.required' => 'NPK pihak Receiving wajib diisi.',
            'diserahkan_signature.required' => 'Tanda tangan pihak Receiving wajib diisi.',
        ];
    }

    public function openDraftListModal(): void
    {
        $this->showDraftListModal = true;
    }

    public function saveDraft(): void
    {
        if (! Schema::hasColumn('material_issues', 'status')) {
            $this->addError('draft', 'Fitur draft belum siap karena migrasi database belum dijalankan.');

            return;
        }

        $this->resetErrorBag();
        $this->diterima_oleh = $this->diminta_oleh;
        $this->checkIfIstekSignatureRequired();

        $this->validate([
            'purchase_order_issued_id' => 'required',
            'tanggal' => 'nullable|date',
        ], [
            'purchase_order_issued_id.required' => 'Pilih Nomor PO terlebih dahulu sebelum menyimpan draft MIR.',
        ]);

        if (trim($this->diminta_oleh) === '' && trim($this->disetujui_oleh) === '') {
            $this->addError('diminta_oleh', 'Isi minimal Nama Peminta atau Pihak ISTEK agar draft mudah dikenali.');
            $this->dispatch('validation-failed');

            return;
        }

        $poModel = PurchaseOrderIssued::find($this->purchase_order_issued_id);
        $poNumber = $poModel?->purchase_order_no;

        $normalizedDetails = array_values(array_map(function (array $row): array {
            return [
                'delivery_order_receipt_detail_id' => (string) ($row['delivery_order_receipt_detail_id'] ?? ''),
                'stock_no' => (string) ($row['stock_no'] ?? ''),
                'description' => (string) ($row['description'] ?? ''),
                'location' => (string) ($row['location'] ?? ''),
                'uoi' => (string) ($row['uoi'] ?? ''),
                'diminta' => $row['diminta'] ?? '',
                'diserahkan' => $row['diserahkan'] ?? ($row['diminta'] ?? ''),
                'boh' => (float) ($row['boh'] ?? 0),
                'has_non_grs' => (bool) ($row['has_non_grs'] ?? false),
            ];
        }, $this->details));

        $payload = [
            'po_search' => $poNumber ?: $this->po_search,
            'search_mode' => $this->search_mode,
            'pilihan_istek' => $this->pilihan_istek,
            'pilihan_receiving' => $this->pilihan_receiving,
            'agreement' => $this->agreement,
            'details' => $normalizedDetails,
        ];

        $attributes = [
            'jenis_mir' => 'digital',
            'status' => MaterialIssue::STATUS_DRAFT,
            'mir_number' => null,
            'tanggal' => $this->tanggal ?: now()->format('Y-m-d'),
            'purchase_order_issued_id' => $this->purchase_order_issued_id ?: null,
            'po_number' => $poNumber,
            'no_hp' => $this->no_hp ?: null,
            'no_reservasi' => $this->no_reservasi ?: null,
            'departemen' => $this->departemen ?: null,
            'bagian' => $this->bagian ?: null,
            'no_jor_wo' => $this->no_jor_wo ?: null,
            'digunakan_untuk' => $this->digunakan_untuk ?: null,
            'no_alat' => $this->no_alat ?: null,
            'kode_biaya' => $this->kode_biaya ?: null,
            'diminta_oleh' => $this->diminta_oleh ?: null,
            'npk' => $this->npk ?: null,
            'diminta_signature' => $this->diminta_signature ?: null,
            'diterima_oleh' => $this->diterima_oleh ?: ($this->diminta_oleh ?: null),
            'disetujui_oleh' => $this->disetujui_oleh ?: null,
            'disetujui_npk' => $this->disetujui_npk ?: null,
            'disetujui_signature' => $this->disetujui_signature ?: null,
            'diserahkan_oleh' => $this->diserahkan_oleh ?: null,
            'diserahkan_npk' => $this->diserahkan_npk ?: null,
            'diserahkan_signature' => $this->diserahkan_signature ?: null,
            'draft_payload' => $payload,
            'draft_saved_at' => now(),
        ];

        $draft = null;
        if ($this->activeDraftId !== null) {
            $draft = MaterialIssue::query()->drafts()->find($this->activeDraftId);
        }

        if ($draft instanceof MaterialIssue) {
            $draft->update($attributes);
        } else {
            $attributes['draft_code'] = MaterialIssue::generateDraftCode();
            $attributes['created_by'] = null;
            $draft = MaterialIssue::create($attributes);
        }

        $this->activeDraftId = $draft->id;
        $this->activeDraftCode = (string) $draft->draft_code;
        $this->draftCodeParam = $this->activeDraftCode;
        $this->lastSavedDraftCode = $this->activeDraftCode;
        $this->showDraftSavedModal = true;

        $this->dispatch('draft-saved', draftCode: $this->activeDraftCode);
    }

    public function loadDraft(int|string $idOrCode): void
    {
        if (! Schema::hasColumn('material_issues', 'status')) {
            return;
        }

        $query = MaterialIssue::query()->drafts()->with('purchaseOrderIssued');
        $draft = is_numeric($idOrCode)
            ? $query->find((int) $idOrCode)
            : $query->where('draft_code', trim((string) $idOrCode))->first();

        if (! $draft instanceof MaterialIssue) {
            $this->draftCodeParam = '';
            $this->dispatch('draft-not-found', message: 'Draft MIR tidak ditemukan atau sudah diselesaikan.');

            return;
        }

        $payload = is_array($draft->draft_payload) ? $draft->draft_payload : [];

        $this->resetErrorBag();
        $this->activeDraftId = $draft->id;
        $this->activeDraftCode = (string) ($draft->draft_code ?? '');
        $this->draftCodeParam = $this->activeDraftCode;

        $this->tanggal = $draft->tanggal ? $draft->tanggal->format('Y-m-d') : now()->format('Y-m-d');
        $this->diminta_oleh = (string) ($draft->diminta_oleh ?? '');
        $this->npk = (string) ($draft->npk ?? '');
        $this->diterima_oleh = (string) ($draft->diterima_oleh ?? $this->diminta_oleh);
        $this->no_hp = (string) ($draft->no_hp ?? '');
        $this->departemen = (string) ($draft->departemen ?? '');
        $this->bagian = (string) ($draft->bagian ?? '');
        $this->no_reservasi = (string) ($draft->no_reservasi ?? '');
        $this->no_jor_wo = (string) ($draft->no_jor_wo ?? '');
        $this->no_alat = (string) ($draft->no_alat ?? '');
        $this->kode_biaya = (string) ($draft->kode_biaya ?? '');
        $this->digunakan_untuk = (string) ($draft->digunakan_untuk ?? '');

        $this->diminta_signature = $draft->diminta_signature ?: null;
        $this->disetujui_oleh = (string) ($draft->disetujui_oleh ?? '');
        $this->disetujui_npk = (string) ($draft->disetujui_npk ?? '');
        $this->disetujui_signature = $draft->disetujui_signature ?: null;
        $this->diserahkan_oleh = (string) ($draft->diserahkan_oleh ?? '');
        $this->diserahkan_npk = (string) ($draft->diserahkan_npk ?? '');
        $this->diserahkan_signature = $draft->diserahkan_signature ?: null;

        $this->pilihan_istek = (string) ($payload['pilihan_istek'] ?? '');
        if ($this->pilihan_istek === '' && $this->disetujui_oleh !== '') {
            $this->pilihan_istek = in_array($this->disetujui_oleh, ['Pasarela', 'Joko'], true)
                ? $this->disetujui_oleh
                : 'Lainnya';
        }

        $this->pilihan_receiving = (string) ($payload['pilihan_receiving'] ?? '');
        if ($this->pilihan_receiving === '' && $this->diserahkan_oleh !== '') {
            $matchedUser = collect($this->receiving_users)->firstWhere('name', $this->diserahkan_oleh);
            $this->pilihan_receiving = $matchedUser ? (string) $matchedUser['id'] : 'Lainnya';
        }

        $this->agreement = (bool) ($payload['agreement'] ?? false);
        $this->search_mode = (string) ($payload['search_mode'] ?? 'po');
        $this->purchase_order_issued_id = $draft->purchase_order_issued_id ?: '';

        if ($this->purchase_order_issued_id) {
            $poItem = $draft->purchaseOrderIssued ?? PurchaseOrderIssued::find($this->purchase_order_issued_id);
            $this->po_search = (string) ($poItem?->purchase_order_no ?? $draft->po_number ?? $payload['po_search'] ?? '');
            $this->searchPOs();

            if ($poItem instanceof PurchaseOrderIssued && ! collect($this->available_pos)->contains('id', $poItem->id)) {
                $this->available_pos = collect($this->available_pos)->prepend($poItem)->unique('purchase_order_no');
            }

            $this->available_po_items = $this->loadAvailablePoItems($this->purchase_order_issued_id);
        } else {
            $this->available_po_items = [];
        }

        $savedDetails = is_array($payload['details'] ?? null) ? $payload['details'] : [];
        if ($savedDetails !== []) {
            $itemsById = collect($this->available_po_items)->keyBy(fn (array $item): string => (string) $item['id']);
            $this->details = array_values(array_map(function (array $row) use ($itemsById): array {
                $detailId = (string) ($row['delivery_order_receipt_detail_id'] ?? '');
                $liveItem = $detailId !== '' ? $itemsById->get($detailId) : null;

                return [
                    'delivery_order_receipt_detail_id' => $detailId,
                    'stock_no' => $liveItem ? $liveItem['material_code'] : (string) ($row['stock_no'] ?? ''),
                    'description' => $liveItem ? $liveItem['description'] : (string) ($row['description'] ?? ''),
                    'location' => $liveItem ? $liveItem['combined_locations'] : (string) ($row['location'] ?? ''),
                    'uoi' => $liveItem ? $liveItem['uoi'] : (string) ($row['uoi'] ?? ''),
                    'diminta' => $row['diminta'] ?? '',
                    'diserahkan' => $row['diserahkan'] ?? ($row['diminta'] ?? ''),
                    'boh' => $liveItem ? (float) $liveItem['combined_boh'] : (float) ($row['boh'] ?? 0),
                    'has_non_grs' => $liveItem ? (bool) ($liveItem['has_non_grs'] ?? false) : (bool) ($row['has_non_grs'] ?? false),
                ];
            }, $savedDetails));
        } else {
            $this->details = [];
            $this->addDetail();
        }

        $this->checkIfIstekSignatureRequired();
        $this->showDraftListModal = false;

        $this->dispatch(
            'draft-loaded',
            draftCode: $this->activeDraftCode,
            diminta_oleh: $this->diminta_oleh,
            npk: $this->npk,
            no_hp: $this->no_hp,
            departemen: $this->departemen,
            bagian: $this->bagian,
            hasDimintaSig: ! empty($this->diminta_signature),
            hasDisetujuiSig: ! empty($this->disetujui_signature),
            hasDiserahkanSig: ! empty($this->diserahkan_signature),
        );

        $this->dispatch('draft-signatures-sync', signatures: [
            'diminta_signature' => $this->diminta_signature,
            'disetujui_signature' => $this->disetujui_signature,
            'diserahkan_signature' => $this->diserahkan_signature,
        ]);
    }

    public function deleteDraft(int $draftId): void
    {
        if (! Schema::hasColumn('material_issues', 'status')) {
            return;
        }

        MaterialIssue::query()->drafts()->whereKey($draftId)->delete();

        if ($this->activeDraftId === $draftId) {
            $this->cancelActiveDraft();
        }

        $this->dispatch('draft-deleted');
    }

    public function cancelActiveDraft(): void
    {
        $this->activeDraftId = null;
        $this->activeDraftCode = '';
        $this->draftCodeParam = '';
        $this->resetErrorBag();
        $this->purchase_order_issued_id = '';
        $this->po_search = '';
        $this->no_reservasi = '';
        $this->no_jor_wo = '';
        $this->no_alat = '';
        $this->kode_biaya = '';
        $this->digunakan_untuk = '';
        $this->diminta_signature = null;
        $this->pilihan_istek = '';
        $this->disetujui_oleh = '';
        $this->disetujui_npk = '';
        $this->disetujui_signature = null;
        $this->pilihan_receiving = '';
        $this->diserahkan_oleh = '';
        $this->diserahkan_npk = '';
        $this->diserahkan_signature = null;
        $this->agreement = false;
        $this->available_po_items = [];
        $this->details = [];
        $this->addDetail();
        $this->checkIfIstekSignatureRequired();
        $this->searchPOs();

        $this->dispatch('draft-signatures-sync', signatures: [
            'diminta_signature' => null,
            'disetujui_signature' => null,
            'diserahkan_signature' => null,
        ]);
    }

    public function confirmSubmit()
    {
        $this->diterima_oleh = $this->diminta_oleh;
        $this->syncLiveDetailsWithAvailableItems();
        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->dispatch('validation-failed');
            throw $e;
        }
        $this->showConfirmModal = true;
    }

    public function submit()
    {
        $this->diterima_oleh = $this->diminta_oleh;
        $this->syncLiveDetailsWithAvailableItems();
        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->dispatch('validation-failed');
            throw $e;
        }

        DB::beginTransaction();
        try {
            $mirNumber = 'MIR-'.date('Ymd').'-'.Str::upper(Str::random(4));
            $parentPoItem = PurchaseOrderIssued::find($this->purchase_order_issued_id);
            $poNo = $parentPoItem ? $parentPoItem->purchase_order_no : null;
            $keepIstekApproval = $this->requiresIstekSignature || ! empty($this->disetujui_signature);

            $issueAttributes = [
                'jenis_mir' => 'digital',
                'status' => MaterialIssue::STATUS_SUBMITTED,
                'mir_number' => $mirNumber,
                'tanggal' => $this->tanggal,
                'purchase_order_issued_id' => $this->purchase_order_issued_id,
                'po_number' => $poNo,
                'no_hp' => $this->no_hp,
                'no_reservasi' => $this->no_reservasi,
                'departemen' => $this->departemen,
                'bagian' => $this->bagian,
                'no_jor_wo' => $this->no_jor_wo,
                'digunakan_untuk' => $this->digunakan_untuk,
                'no_alat' => $this->no_alat,
                'kode_biaya' => $this->kode_biaya,
                'diminta_oleh' => $this->diminta_oleh,
                'npk' => $this->npk,
                'diminta_signature' => $this->diminta_signature,
                'diterima_oleh' => $this->diterima_oleh,
                'disetujui_oleh' => $keepIstekApproval ? ($this->disetujui_oleh ?: null) : null,
                'disetujui_npk' => $keepIstekApproval ? ($this->disetujui_npk ?: null) : null,
                'disetujui_signature' => $keepIstekApproval ? ($this->disetujui_signature ?: null) : null,
                'diserahkan_oleh' => $this->diserahkan_oleh,
                'diserahkan_npk' => $this->diserahkan_npk,
                'diserahkan_signature' => $this->diserahkan_signature,
                'draft_payload' => null,
                'draft_saved_at' => null,
            ];

            if (! Schema::hasColumn('material_issues', 'status')) {
                unset($issueAttributes['status'], $issueAttributes['draft_payload'], $issueAttributes['draft_saved_at']);
            }

            if ($this->activeDraftId !== null && Schema::hasColumn('material_issues', 'status')) {
                $issue = MaterialIssue::query()
                    ->drafts()
                    ->lockForUpdate()
                    ->find($this->activeDraftId);

                if (! $issue instanceof MaterialIssue) {
                    DB::rollBack();
                    $this->showConfirmModal = false;
                    $this->addError('submit', 'Draft MIR ini sudah diselesaikan atau dihapus di perangkat lain.');

                    return;
                }

                $issue->update($issueAttributes);
            } else {
                $issueAttributes['created_by'] = null;
                $issue = MaterialIssue::create($issueAttributes);
            }

            $allPoItemIds = $poNo ? PurchaseOrderIssued::where('purchase_order_no', $poNo)->pluck('id') : collect([]);

            foreach ($this->details as $detailData) {
                $itemNo = $detailData['delivery_order_receipt_detail_id']; // ini berisi item_no sekarang
                $diminta = (float) $detailData['diminta'];

                // Ambil semua DO receipts untuk PO item ini, prioritaskan yang BOH-nya lebih dari 0
                $receipts = DeliveryOrderReceiptDetail::whereIn('purchase_order_issued_id', $allPoItemIds)
                    ->where('item_no', $itemNo)
                    ->orderBy('id', 'asc')
                    ->get();

                foreach ($receipts as $receipt) {
                    if ($diminta <= 0) {
                        break;
                    }

                    $receiptBoh = (float) $receipt->quantity - (float) $receipt->issued_quantity;
                    if ($receiptBoh <= 0) {
                        continue;
                    }

                    $take = min($receiptBoh, $diminta);

                    MaterialIssueDetail::create([
                        'material_issue_id' => $issue->id,
                        'delivery_order_receipt_detail_id' => $receipt->id,
                        'diminta' => $take,
                        'diserahkan' => $take, // Default diserahkan = diminta
                        'boh' => $receiptBoh,
                    ]);

                    $diminta -= $take;
                }
            }

            DB::commit();

            // Reset specific fields
            $this->activeDraftId = null;
            $this->activeDraftCode = '';
            $this->draftCodeParam = '';
            $this->lastSubmittedMirNumber = $mirNumber;
            $this->diterima_oleh = '';
            $this->purchase_order_issued_id = '';
            $this->po_search = '';
            $this->no_reservasi = '';
            $this->no_jor_wo = '';
            $this->no_alat = '';
            $this->kode_biaya = '';
            $this->digunakan_untuk = '';
            $this->diminta_signature = null;
            $this->pilihan_istek = '';
            $this->disetujui_oleh = '';
            $this->disetujui_npk = '';
            $this->disetujui_signature = null;
            $this->pilihan_receiving = '';
            $this->diserahkan_oleh = '';
            $this->diserahkan_npk = '';
            $this->diserahkan_signature = null;
            $this->agreement = false;
            $this->available_po_items = [];
            $this->details = [];
            $this->addDetail();
            $this->checkIfIstekSignatureRequired();

            $this->showConfirmModal = false;
            $this->showSuccessMessage = true;
            $this->dispatch('mir-submitted');
            $this->dispatch('draft-signatures-sync', signatures: [
                'diminta_signature' => null,
                'disetujui_signature' => null,
                'diserahkan_signature' => null,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            $this->addError('submit', 'Gagal menyimpan pengajuan: '.$e->getMessage());
        }
    }

    #[Layout('components.layouts.frontend')]
    public function render()
    {
        $hasDraftSupport = Schema::hasColumn('material_issues', 'status');
        $draftCount = 0;
        $savedDrafts = collect();

        if ($hasDraftSupport) {
            $draftCount = MaterialIssue::query()->drafts()->count();

            if ($this->showDraftListModal) {
                $search = trim($this->draftSearch);
                $savedDrafts = MaterialIssue::query()
                    ->drafts()
                    ->with('purchaseOrderIssued')
                    ->when($search !== '', function (Builder $query) use ($search): void {
                        $query->where(function (Builder $sub) use ($search): void {
                            $sub->where('draft_code', 'like', "%{$search}%")
                                ->orWhere('po_number', 'like', "%{$search}%")
                                ->orWhere('diminta_oleh', 'like', "%{$search}%")
                                ->orWhere('npk', 'like', "%{$search}%")
                                ->orWhere('departemen', 'like', "%{$search}%")
                                ->orWhere('disetujui_oleh', 'like', "%{$search}%")
                                ->orWhereHas('purchaseOrderIssued', function (Builder $poQuery) use ($search): void {
                                    $poQuery->where('purchase_order_no', 'like', "%{$search}%");
                                });
                        });
                    })
                    ->orderByDesc('draft_saved_at')
                    ->orderByDesc('updated_at')
                    ->limit(30)
                    ->get();
            }
        }

        return view('livewire.frontend.public-material-issue-form', [
            'hasDraftSupport' => $hasDraftSupport,
            'draftCount' => $draftCount,
            'savedDrafts' => $savedDrafts,
        ])->title(__('Formulir Pengambilan Barang (MIR)'));
    }
}
