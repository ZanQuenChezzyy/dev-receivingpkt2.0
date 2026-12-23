<?php

namespace App\Filament\PlanningSparepart\GlobalSearch;

use App\Filament\Pages\EditProfile;
use App\Filament\Pages\MemberProfile;
use App\Filament\PlanningSparepart\Resources\InvestmentItems\InvestmentItemResource;
use App\Filament\PlanningSparepart\Resources\MmmRequests\MmmRequestResource;
use App\Filament\PlanningSparepart\Resources\RolItems\RolItemResource;
use App\Models\SpPlanInvestmentItem;
use App\Models\SpPlanMmmRequest;
use App\Models\SpPlanRolItem;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\GlobalSearch\GlobalSearchResult;
use Filament\GlobalSearch\GlobalSearchResults;
use Filament\GlobalSearch\Providers\Contracts\GlobalSearchProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PlanningSparepartGlobalSearchProvider implements GlobalSearchProvider
{
    private const MAX_RESULTS_PER_CATEGORY = 6;

    private const MAX_MENU_RESULTS = 8;

    /**
     * @var array<string, bool>
     */
    private array $tableExistsCache = [];

    /**
     * @var array<string, list<string>>
     */
    private const MENU_KEYWORD_ALIASES = [
        'perencanaan-sparepart' => ['dashboard', 'beranda', 'ramon', 'ramon d3', 'utama', 'ringkasan'],
        'rol-items' => ['rol', 'reorder', 'sparepart', 'pr', 'pic', 'critical', 'ta', 'rutin'],
        'mmm-requests' => ['mmm', 'wo', 'work order', 'urgent', 'validitas', 'maintenance'],
        'pic-progress' => ['progress', 'target', 'realisasi', 'pic', 'anis', 'aser', 'rahmat', 'raihan', 'ting'],
        'rotor-evaluations' => ['rotor', 'rotating', 'tim rotor', 'no surat'],
        'asset-numbers' => ['asset', 'no asset', 'abc-d', 'scp', 'fund', 'dof'],
        'investment-items' => ['investasi', 'rkap', 'carryover', 'baru', 'mr', 'sr', 'po', 'ukpa'],
        'investment-recap' => ['rekap', 'ukpa', 'matriks', 'progress investasi'],
        'ramon-snapshots' => ['ramon', 'snapshot', 'sla', 'balansitas', 'pelayanan', 'shp', 'kataloging'],
        'rol-periods' => ['periode', 'snapshot rol', 'impor'],
        'scp-funds' => ['fund', 'scp', 'pabrik'],
        'sparepart-inventory-overview' => ['stok', 'gudang', 'sloc', 'boh', 'abc', 'v1', 'pd'],
        'users' => ['pengguna', 'user', 'anggota', 'karyawan', 'npk'],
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

        $rolResults = $this->searchRolItems($terms);
        if ($rolResults->isNotEmpty()) {
            $builder->category(__('ROL Sparepart'), $rolResults);
        }

        $mmmResults = $this->searchMmmRequests($terms);
        if ($mmmResults->isNotEmpty()) {
            $builder->category(__('Pengajuan MMM (WO)'), $mmmResults);
        }

        $investmentResults = $this->searchInvestmentItems($terms);
        if ($investmentResults->isNotEmpty()) {
            $builder->category(__('Monitoring Investasi Rutin'), $investmentResults);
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

        $profileHaystack = 'pengaturan profil ubah profil foto sampul cover badge kata sandi password';
        if ($this->matchesAllTerms($profileHaystack, $terms) && count($matches) < self::MAX_MENU_RESULTS) {
            $profileUrl = filament()->getProfileUrl() ?? EditProfile::getUrl();
            if (! isset($seenUrls[$profileUrl])) {
                $matches[] = new GlobalSearchResult(
                    title: __('Pengaturan Profil'),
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
    private function searchRolItems(array $terms): Collection
    {
        if (! $this->hasTable('sp_plan_rol_items') || ! class_exists(RolItemResource::class)) {
            return collect();
        }

        $query = SpPlanRolItem::query()->with('period:id,name');
        $this->applyTermFilter($query, $terms, ['material_code', 'description', 'draft_pr', 'created_pr_number', 'pic_name']);

        return $query->orderBy('priority')
            ->limit(self::MAX_RESULTS_PER_CATEGORY)
            ->get()
            ->map(static fn (SpPlanRolItem $item): GlobalSearchResult => new GlobalSearchResult(
                title: $item->material_code.' — '.Str::limit((string) $item->description, 52),
                url: RolItemResource::getUrl('index', ['tableSearch' => $item->material_code]),
                details: array_filter([
                    'Periode' => $item->period?->name,
                    'Mvt' => $item->mvt_type,
                    'Prioritas' => $item->priority ? 'P'.$item->priority : null,
                    'PR' => $item->created_pr_number ?: $item->draft_pr,
                ]),
            ));
    }

    /**
     * @param  list<string>  $terms
     * @return Collection<int, GlobalSearchResult>
     */
    private function searchMmmRequests(array $terms): Collection
    {
        if (! $this->hasTable('sp_plan_mmm_requests') || ! class_exists(MmmRequestResource::class)) {
            return collect();
        }

        $query = SpPlanMmmRequest::query();
        $this->applyTermFilter($query, $terms, ['material_code', 'description', 'wo_number', 'plant_name', 'pr_po_number']);

        return $query->latest('id')
            ->limit(self::MAX_RESULTS_PER_CATEGORY)
            ->get()
            ->map(static fn (SpPlanMmmRequest $mmm): GlobalSearchResult => new GlobalSearchResult(
                title: ($mmm->wo_number ?: 'WO').' — '.$mmm->material_code,
                url: MmmRequestResource::getUrl('index', ['tableSearch' => $mmm->wo_number ?: $mmm->material_code]),
                details: array_filter([
                    'Pabrik' => $mmm->plant_name,
                    'Prioritas' => $mmm->priority,
                    'Validitas' => $mmm->validity_status,
                ]),
            ));
    }

    /**
     * @param  list<string>  $terms
     * @return Collection<int, GlobalSearchResult>
     */
    private function searchInvestmentItems(array $terms): Collection
    {
        if (! $this->hasTable('sp_plan_investment_items') || ! class_exists(InvestmentItemResource::class)) {
            return collect();
        }

        $query = SpPlanInvestmentItem::query();
        $this->applyTermFilter($query, $terms, ['item_name', 'item_code', 'ukpa', 'status_ramon', 'pic_names']);

        $orMatchedByLines = [];
        if ($this->hasTable('sp_plan_investment_lines')) {
            $firstTerm = $terms[0] ?? '';
            if (strlen($firstTerm) >= 5) {
                $orMatchedByLines = DB::table('sp_plan_investment_lines')
                    ->where('mr_sr_number', 'like', '%'.$firstTerm.'%')
                    ->orWhere('pr_number', 'like', '%'.$firstTerm.'%')
                    ->orWhere('po_number', 'like', '%'.$firstTerm.'%')
                    ->limit(self::MAX_RESULTS_PER_CATEGORY)
                    ->pluck('investment_item_id')
                    ->all();
            }
        }

        $items = $query->orderBy('item_no')->limit(self::MAX_RESULTS_PER_CATEGORY)->get();
        if ($items->isEmpty() && $orMatchedByLines !== []) {
            $items = SpPlanInvestmentItem::query()->whereIn('id', $orMatchedByLines)->limit(self::MAX_RESULTS_PER_CATEGORY)->get();
        }

        return $items->map(static fn (SpPlanInvestmentItem $inv): GlobalSearchResult => new GlobalSearchResult(
            title: '#'.$inv->item_no.' — '.Str::limit((string) $inv->item_name, 52),
            url: InvestmentItemResource::getUrl('edit', ['record' => $inv]),
            details: array_filter([
                'UKPA' => $inv->ukpa,
                'Asal' => $inv->origin_type,
                'Status' => $inv->status_ramon,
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
