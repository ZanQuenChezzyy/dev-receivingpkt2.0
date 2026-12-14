<?php

namespace App\Filament\SparepartWarehouse\GlobalSearch;

use App\Filament\Pages\EditProfile;
use App\Filament\Pages\MemberProfile;
use App\Filament\SparepartWarehouse\Resources\SparepartStocks\SparepartStockResource;
use App\Models\SparepartIssue;
use App\Models\SparepartStock;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\GlobalSearch\GlobalSearchResult;
use Filament\GlobalSearch\GlobalSearchResults;
use Filament\GlobalSearch\Providers\Contracts\GlobalSearchProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SparepartGlobalSearchProvider implements GlobalSearchProvider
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
        'pergudangan-sparepart' => ['dashboard', 'beranda', 'utama', 'ringkasan', 'pergudangan', 'sparepart'],
        'scan-terima-transmittal' => ['scan', 'qr', 'transmittal', 'receiving', 'terima', 'boh'],
        'sparepart-stocks' => ['stok', 'stock', 'boh', 'bin', 'rak', '3b01', '3b02', '3c01', '3h01', '3b04', '3c02', 'material'],
        'sparepart-stock-cards' => ['kartu stok', 'mutasi', 'ledger', 'in', 'out', 'sisa stok'],
        'sparepart-receipts' => ['penerimaan', 'grs', 'po', 'dokumen'],
        'sparepart-loan-receipts' => ['peminjaman', 'pinjam', 'loan', 'user'],
        'sparepart-routine-issues' => ['mir', 'rutin', 'pengambilan rutin', 'reservasi', 'inspect'],
        'sparepart-ta-issues' => ['mir', 'ta', 'turn around', 'pengambilan ta', 'reservasi', 'inspect'],
        'sparepart-issued-histories' => ['riwayat', 'issued', 'arsip', 'pdf'],
        'sparepart-warehouses' => ['gudang', 'sloc', 'storage location', 'master gudang'],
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

        $stockResults = $this->searchStocks($terms);
        if ($stockResults->isNotEmpty()) {
            $builder->category(__('Stok Barang per Gudang (6 SLoc)'), $stockResults);
        }

        $issueResults = $this->searchIssues($terms);
        if ($issueResults->isNotEmpty()) {
            $builder->category(__('MIR / Pengambilan Sparepart'), $issueResults);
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
    private function searchStocks(array $terms): Collection
    {
        if (! $this->hasTable('sparepart_stocks') || ! SparepartStockResource::canAccess()) {
            return collect();
        }

        $query = SparepartStock::query()->with('warehouse:id,storage_location,name');
        $this->applyTermFilter($query, $terms, ['material_code_sap', 'description', 'bin_lokasi', 'old_stock_no']);

        return $query->orderBy('material_code_sap')
            ->limit(self::MAX_RESULTS_PER_CATEGORY)
            ->get()
            ->map(static fn (SparepartStock $stock): GlobalSearchResult => new GlobalSearchResult(
                title: $stock->material_code_sap.' — '.Str::limit((string) $stock->description, 55),
                url: SparepartStockResource::canEdit($stock)
                    ? SparepartStockResource::getUrl('edit', ['record' => $stock])
                    : SparepartStockResource::getUrl('index', ['tableSearch' => $stock->material_code_sap]),
                details: array_filter([
                    'SLoc' => $stock->warehouse?->storage_location,
                    'BOH' => number_format((float) $stock->qty_boh, 2, ',', '.').' '.$stock->uom,
                    'Bin' => $stock->bin_lokasi,
                ]),
            ));
    }

    /**
     * @param  list<string>  $terms
     * @return Collection<int, GlobalSearchResult>
     */
    private function searchIssues(array $terms): Collection
    {
        if (! $this->hasTable('sparepart_issues') || ! Auth::user()?->can('View Any Sparepart Issue')) {
            return collect();
        }

        $query = SparepartIssue::query()->with('warehouse:id,storage_location');
        $this->applyTermFilter($query, $terms, ['mir_number', 'reservation_no', 'requester_name', 'requester_npk', 'unit_kerja']);

        return $query->latest('id')
            ->limit(self::MAX_RESULTS_PER_CATEGORY)
            ->get()
            ->map(static fn (SparepartIssue $issue): GlobalSearchResult => new GlobalSearchResult(
                title: $issue->mir_number.' — '.($issue->requester_name ?: 'Tanpa Nama'),
                url: route('filament.warehouse_sparepart.issues.print', $issue),
                details: array_filter([
                    'SLoc' => $issue->warehouse?->storage_location,
                    'Kategori' => strtoupper((string) $issue->issue_type),
                    'Reservasi' => $issue->reservation_no,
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
