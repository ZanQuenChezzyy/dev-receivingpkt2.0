<?php

namespace App\Filament\PlanningNonSp\GlobalSearch;

use App\Enums\PlanningCommodityGroup;
use App\Filament\Pages\EditProfile;
use App\Filament\Pages\MemberProfile;
use App\Filament\PlanningNonSp\Resources\PlanningClarifications\PlanningClarificationResource;
use App\Filament\PlanningNonSp\Resources\PlanningMaterials\PlanningMaterialResource;
use App\Filament\PlanningNonSp\Resources\PlanningMrSrRequests\PlanningMrSrRequestResource;
use App\Filament\PlanningNonSp\Resources\PlanningPoReferences\PlanningPoReferenceResource;
use App\Filament\PlanningNonSp\Resources\PlanningPurchaseRequisitions\PlanningPurchaseRequisitionResource;
use App\Filament\PlanningNonSp\Resources\PlanningUnitPemintas\PlanningUnitPemintaResource;
use App\Filament\PlanningNonSp\Resources\PlanningVendors\PlanningVendorResource;
use App\Models\PlanningClarification;
use App\Models\PlanningMaterial;
use App\Models\PlanningMrSrRequest;
use App\Models\PlanningPurchaseRequisition;
use App\Models\PurchaseOrderIssued;
use App\Models\RequestingUnit;
use App\Models\User;
use App\Models\Vendor;
use Filament\Facades\Filament;
use Filament\GlobalSearch\GlobalSearchResult;
use Filament\GlobalSearch\GlobalSearchResults;
use Filament\GlobalSearch\Providers\Contracts\GlobalSearchProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PlanningGlobalSearchProvider implements GlobalSearchProvider
{
    private const MAX_RESULTS_PER_CATEGORY = 6;

    private const MAX_MENU_RESULTS = 8;

    /**
     * @var array<string, bool>
     */
    private array $tableExistsCache = [];

    /**
     * Kata kunci alias menu khusus Portal Perencanaan Non-Sparepart & Jasa.
     *
     * @var array<string, list<string>>
     */
    private const MENU_KEYWORD_ALIASES = [
        'perencanaan-non-sp' => ['beranda', 'dashboard', 'utama', 'halaman utama', 'overview', 'ringkasan'],
        'planning-purchase-requisitions' => ['pr', 'pusat pr', 'purchase requisition', 'oe', 'spek', 'tkdn', 'teks pr', 'approval', 'folder pr'],
        'planning-materials' => ['stok', 'stock', 'rop', 'booh', 'komoditas', 'chemical', 'kemasan', 'katalis', 'bahan baku'],
        'planning-mr-sr-requests' => ['mr', 'sr', 'pr-u', 'pi', 'pupuk indonesia', 'ppbj', 'permohonan', 'jasa rutin'],
        'planning-clarifications' => ['klarifikasi', 'surat', 'sla', 'avp', 'paraf', 'tanda tangan', 'user departemen'],
        'master-unit-peminta' => ['unit kerja', 'unit peminta', 'pic unit', 'departemen', 'requisitioner', 'avp', 'vp'],
        'master-rekanan' => ['vendor', 'rekanan', 'supplier', 'mitra'],
        'referensi-po-sap' => ['po', 'last po', 'po terakhir', 'sap', 'incoterm', 'harga oe', 'referensi po'],
        'users' => ['daftar pengguna', 'daftar user', 'anggota', 'karyawan', 'npk', 'badge', 'direktori', 'rekan kerja'],
        'roles' => ['role', 'peran', 'hak akses'],
        'permissions' => ['permission', 'izin'],
    ];

    public function getResults(string $query): ?GlobalSearchResults
    {
        $cleanQuery = trim($query);
        if ($cleanQuery === '') {
            return null;
        }

        $builder = GlobalSearchResults::make();
        $terms = $this->extractTerms($cleanQuery);
        if ($terms === []) {
            return $builder;
        }

        $menuResults = $this->searchNavigationMenus($terms);
        if ($menuResults->isNotEmpty()) {
            $builder->category(__('Menu & Halaman'), $menuResults);
        }

        $prResults = $this->searchPurchaseRequisitions($terms);
        if ($prResults->isNotEmpty()) {
            $builder->category(__('Pusat PR (Purchase Requisition)'), $prResults);
        }

        $materialResults = $this->searchMaterials($terms);
        if ($materialResults->isNotEmpty()) {
            $builder->category(__('Stok 6 Komoditas & ROP'), $materialResults);
        }

        $mrSrResults = $this->searchMrSrRequests($terms);
        if ($mrSrResults->isNotEmpty()) {
            $builder->category(__('MR / SR & PR ke PI'), $mrSrResults);
        }

        $clarifResults = $this->searchClarifications($terms);
        if ($clarifResults->isNotEmpty()) {
            $builder->category(__('Klarifikasi User'), $clarifResults);
        }

        $unitResults = $this->searchRequestingUnits($terms);
        if ($unitResults->isNotEmpty()) {
            $builder->category(__('Unit Kerja Peminta & PIC'), $unitResults);
        }

        $vendorResults = $this->searchVendors($terms);
        if ($vendorResults->isNotEmpty()) {
            $builder->category(__('Data Rekanan / Vendor'), $vendorResults);
        }

        $poResults = $this->searchPoReferences($terms);
        if ($poResults->isNotEmpty()) {
            $builder->category(__('Referensi PO Terakhir (SAP)'), $poResults);
        }

        $userResults = $this->searchUsers($terms);
        if ($userResults->isNotEmpty()) {
            $builder->category(__('Daftar Pengguna & Profil'), $userResults);
        }

        return $builder;
    }

    /**
     * @param  list<string>  $terms
     * @return Collection<int, GlobalSearchResult>
     */
    private function searchNavigationMenus(array $terms): Collection
    {
        $matches = [];
        $seenUrls = [];

        foreach (Filament::getNavigation() as $group) {
            $groupLabel = trim((string) $group->getLabel());

            foreach ($group->getItems() as $item) {
                $url = (string) $item->getUrl();
                if ($url === '' || isset($seenUrls[$url])) {
                    continue;
                }

                $label = (string) $item->getLabel();
                $pathSlug = trim((string) parse_url($url, PHP_URL_PATH), '/');
                $slugSegment = Str::afterLast($pathSlug, '/');
                $aliases = self::MENU_KEYWORD_ALIASES[$slugSegment] ?? [];

                $haystack = Str::lower(implode(' ', array_filter([
                    $label,
                    $groupLabel,
                    $slugSegment,
                    implode(' ', $aliases),
                ])));

                if (! $this->matchesAllTerms($haystack, $terms)) {
                    continue;
                }

                $seenUrls[$url] = true;
                $matches[] = new GlobalSearchResult(
                    title: $label,
                    url: $url,
                    details: $groupLabel !== '' ? [__('Kategori') => $groupLabel] : [],
                );

                if (count($matches) >= self::MAX_MENU_RESULTS) {
                    return collect($matches);
                }
            }
        }

        // Sertakan Pengaturan Profil & Profil Saya
        $profileHaystack = 'pengaturan profil ubah profil foto sampul cover badge mokondo coin kata sandi password';
        if ($this->matchesAllTerms($profileHaystack, $terms) && count($matches) < self::MAX_MENU_RESULTS) {
            $profileUrl = filament()->getProfileUrl() ?? EditProfile::getUrl();
            if (! isset($seenUrls[$profileUrl])) {
                $matches[] = new GlobalSearchResult(
                    title: __('Pengaturan Profil & Badge'),
                    url: $profileUrl,
                    details: [__('Kategori') => __('Akun Saya')],
                );
            }
        }

        return collect($matches);
    }

    /**
     * @param  list<string>  $terms
     * @return Collection<int, GlobalSearchResult>
     */
    private function searchPurchaseRequisitions(array $terms): Collection
    {
        if (! $this->hasTable('planning_purchase_requisitions') || ! PlanningPurchaseRequisitionResource::canAccess()) {
            return collect();
        }

        $query = PlanningPurchaseRequisition::query();
        $this->applyTermFilter($query, $terms, ['pr_number', 'title', 'status', 'material_group', 'purchasing_group']);

        return $query->latest('updated_at')
            ->limit(self::MAX_RESULTS_PER_CATEGORY)
            ->get()
            ->map(static fn (PlanningPurchaseRequisition $pr): GlobalSearchResult => new GlobalSearchResult(
                title: ($pr->pr_number ?: 'Draft PR #'.$pr->id).' — '.Str::limit((string) $pr->title, 55),
                url: PlanningPurchaseRequisitionResource::getUrl('view', ['record' => $pr]),
                details: array_filter([
                    'Tahap' => $pr->stageLabel(),
                    'Status' => (string) $pr->status,
                    'OE (IDR)' => (float) $pr->total_oe_idr > 0 ? 'Rp '.number_format((float) $pr->total_oe_idr, 0, ',', '.') : null,
                ]),
            ));
    }

    /**
     * @param  list<string>  $terms
     * @return Collection<int, GlobalSearchResult>
     */
    private function searchMaterials(array $terms): Collection
    {
        if (! $this->hasTable('planning_materials') || ! PlanningMaterialResource::canAccess()) {
            return collect();
        }

        $query = PlanningMaterial::query();
        $this->applyTermFilter($query, $terms, ['material_code', 'name', 'commodity_group', 'material_group', 'purchasing_group']);

        return $query->orderBy('material_code')
            ->limit(self::MAX_RESULTS_PER_CATEGORY)
            ->get()
            ->map(static fn (PlanningMaterial $mat): GlobalSearchResult => new GlobalSearchResult(
                title: $mat->material_code.' — '.Str::limit((string) $mat->name, 55),
                url: PlanningMaterialResource::getUrl('edit', ['record' => $mat]),
                details: array_filter([
                    'Komoditas' => $mat->commodity_group instanceof PlanningCommodityGroup
                        ? $mat->commodity_group->shortLabel()
                        : (string) $mat->commodity_group,
                    'Status ROP' => $mat->stockLevelLabel(),
                    'BOOH' => number_format($mat->booh(), 0, ',', '.').' '.$mat->uom,
                ]),
            ));
    }

    /**
     * @param  list<string>  $terms
     * @return Collection<int, GlobalSearchResult>
     */
    private function searchMrSrRequests(array $terms): Collection
    {
        if (! $this->hasTable('planning_mr_sr_requests') || ! PlanningMrSrRequestResource::canAccess()) {
            return collect();
        }

        $query = PlanningMrSrRequest::query()->with(['requestingUnit:id,name']);
        $this->applyTermFilter($query, $terms, ['no_mr_sr', 'title', 'status', 'request_type']);

        return $query->latest('updated_at')
            ->limit(self::MAX_RESULTS_PER_CATEGORY)
            ->get()
            ->map(static fn (PlanningMrSrRequest $req): GlobalSearchResult => new GlobalSearchResult(
                title: $req->no_mr_sr.' ('.$req->request_type.') — '.Str::limit((string) $req->title, 50),
                url: PlanningMrSrRequestResource::getUrl('edit', ['record' => $req]),
                details: array_filter([
                    'Unit Pemohon' => $req->requestingUnit?->name,
                    'Status' => PlanningMrSrRequest::STATUS_OPTIONS[$req->status] ?? (string) $req->status,
                    'Jalur' => $req->is_pi_centralized ? 'Sentralisasi PI' : 'Internal PKT',
                ]),
            ));
    }

    /**
     * @param  list<string>  $terms
     * @return Collection<int, GlobalSearchResult>
     */
    private function searchClarifications(array $terms): Collection
    {
        if (! $this->hasTable('planning_clarifications') || ! PlanningClarificationResource::canAccess()) {
            return collect();
        }

        $query = PlanningClarification::query()->with(['requestingUnit:id,name']);
        $this->applyTermFilter($query, $terms, ['reference_no', 'pr_number', 'mr_sr_number', 'subject', 'status']);

        return $query->latest('updated_at')
            ->limit(self::MAX_RESULTS_PER_CATEGORY)
            ->get()
            ->map(static fn (PlanningClarification $clr): GlobalSearchResult => new GlobalSearchResult(
                title: ($clr->reference_no ?: 'Klarifikasi #'.$clr->id).' — '.Str::limit((string) $clr->subject, 50),
                url: PlanningClarificationResource::getUrl('edit', ['record' => $clr]),
                details: array_filter([
                    'No. PR' => $clr->pr_number,
                    'Unit' => $clr->requestingUnit?->name,
                    'Tahap' => $clr->stageLabel(),
                ]),
            ));
    }

    /**
     * @param  list<string>  $terms
     * @return Collection<int, GlobalSearchResult>
     */
    private function searchRequestingUnits(array $terms): Collection
    {
        if (! $this->hasTable('requesting_units') || ! PlanningUnitPemintaResource::canAccess()) {
            return collect();
        }

        $query = RequestingUnit::query();
        $this->applyTermFilter($query, $terms, ['name', 'pic_name', 'pic_email', 'avp_name']);

        return $query->orderBy('name')
            ->limit(self::MAX_RESULTS_PER_CATEGORY)
            ->get()
            ->map(static fn (RequestingUnit $unit): GlobalSearchResult => new GlobalSearchResult(
                title: (string) $unit->name,
                url: PlanningUnitPemintaResource::canEdit($unit)
                    ? PlanningUnitPemintaResource::getUrl('edit', ['record' => $unit])
                    : PlanningUnitPemintaResource::getUrl('index'),
                details: array_filter([
                    'PIC' => $unit->pic_name,
                    'Email PIC' => $unit->pic_email,
                    'AVP' => $unit->avp_name,
                ]),
            ));
    }

    /**
     * @param  list<string>  $terms
     * @return Collection<int, GlobalSearchResult>
     */
    private function searchVendors(array $terms): Collection
    {
        if (! $this->hasTable('vendors') || ! PlanningVendorResource::canAccess()) {
            return collect();
        }

        $query = Vendor::query();
        $this->applyTermFilter($query, $terms, ['name', 'vendor_number', 'city', 'salesperson']);

        return $query->orderBy('name')
            ->limit(self::MAX_RESULTS_PER_CATEGORY)
            ->get()
            ->map(static fn (Vendor $vendor): GlobalSearchResult => new GlobalSearchResult(
                title: (string) $vendor->name,
                url: PlanningVendorResource::canEdit($vendor)
                    ? PlanningVendorResource::getUrl('edit', ['record' => $vendor])
                    : PlanningVendorResource::getUrl('index'),
                details: array_filter([
                    'No. Vendor' => $vendor->vendor_number,
                    'Kota' => $vendor->city,
                    'Salesperson' => $vendor->salesperson,
                ]),
            ));
    }

    /**
     * @param  list<string>  $terms
     * @return Collection<int, GlobalSearchResult>
     */
    private function searchPoReferences(array $terms): Collection
    {
        if (! $this->hasTable('purchase_order_issueds') || ! PlanningPoReferenceResource::canAccess()) {
            return collect();
        }

        $query = PurchaseOrderIssued::query();
        $this->applyTermFilter($query, $terms, ['purchase_order_no', 'material_code', 'description', 'vendor_name']);

        return $query->latest('date_create')
            ->limit(self::MAX_RESULTS_PER_CATEGORY)
            ->get()
            ->map(static fn (PurchaseOrderIssued $po): GlobalSearchResult => new GlobalSearchResult(
                title: 'PO '.$po->purchase_order_no.' — '.Str::limit((string) $po->description, 50),
                url: PlanningPoReferenceResource::getUrl('index', ['tableSearch' => $po->purchase_order_no]),
                details: array_filter([
                    'Material' => $po->material_code,
                    'Vendor' => $po->vendor_name,
                    'Harga' => $po->net_price ? ($po->currency ?: 'IDR').' '.number_format((float) $po->net_price, 2, ',', '.') : null,
                ]),
            ));
    }

    /**
     * @param  list<string>  $terms
     * @return Collection<int, GlobalSearchResult>
     */
    private function searchUsers(array $terms): Collection
    {
        if (! $this->hasTable('users')) {
            return collect();
        }

        $query = User::query()->with('roles');
        if (Schema::hasColumn('users', 'is_active')) {
            $query->where('is_active', true);
        }

        $this->applyTermFilter($query, $terms, ['name', 'npk', 'email']);

        return $query->orderBy('name')
            ->limit(self::MAX_RESULTS_PER_CATEGORY)
            ->get()
            ->map(static fn (User $user): GlobalSearchResult => new GlobalSearchResult(
                title: (string) $user->name,
                url: MemberProfile::getUrl(['user' => $user->getKey()]),
                details: array_filter([
                    'NPK' => $user->npk ?: '-',
                    'Peran' => $user->roles->first()?->name,
                ]),
            ));
    }

    /**
     * @param  Builder<Model>  $query
     * @param  list<string>  $terms
     * @param  list<string>  $columns
     */
    private function applyTermFilter(Builder $query, array $terms, array $columns): void
    {
        foreach ($terms as $term) {
            $like = '%'.$term.'%';
            $query->where(function (Builder $sub) use ($columns, $like): void {
                foreach ($columns as $idx => $col) {
                    if ($idx === 0) {
                        $sub->where($col, 'like', $like);
                    } else {
                        $sub->orWhere($col, 'like', $like);
                    }
                }
            });
        }
    }

    /**
     * @return list<string>
     */
    private function extractTerms(string $query): array
    {
        $normalized = preg_replace('/\s+/u', ' ', trim($query)) ?? trim($query);

        return array_values(array_filter(
            explode(' ', Str::lower($normalized)),
            static fn (string $t): bool => $t !== '',
        ));
    }

    /**
     * @param  list<string>  $terms
     */
    private function matchesAllTerms(string $haystack, array $terms): bool
    {
        foreach ($terms as $term) {
            if (! str_contains($haystack, $term)) {
                return false;
            }
        }

        return true;
    }

    private function hasTable(string $table): bool
    {
        if (! array_key_exists($table, $this->tableExistsCache)) {
            $this->tableExistsCache[$table] = Schema::hasTable($table);
        }

        return $this->tableExistsCache[$table];
    }
}
