<?php

namespace App\Filament\Livewire;

use App\Filament\Pages\AntreanPengirimanGudang;
use App\Filament\Pages\ScanWarehouseTransmittal;
use App\Filament\Resources\WarehouseDeliveryBatches\WarehouseDeliveryBatchResource;
use App\Filament\Resources\WarehouseTransmittals\WarehouseTransmittalResource;
use App\Services\PortalAccessService;
use Filament\Facades\Filament;
use Filament\Livewire\Topbar;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

class MegaMenuTopbar extends Topbar
{
    public function render(): View
    {
        return view('filament.livewire.mega-menu-topbar', [
            'megaMenu' => $this->getMegaMenuStructure(),
        ]);
    }

    /**
     * Membangun struktur 6 kategori Mega Menu terstruktur dari navigasi aktif Filament
     * sambil mempertahankan penuh hak akses role, badge dinamis, status aktif, dan terjemahan.
     *
     * @return list<array{
     *     key: string,
     *     label: string,
     *     type: 'link'|'mega',
     *     url?: string,
     *     open_in_new_tab?: bool,
     *     is_active: bool,
     *     icon: mixed,
     *     columns?: list<array{
     *         title: string,
     *         accent: 'orange'|'blue',
     *         items: list<array{
     *             label: string,
     *             url: string,
     *             icon: mixed,
     *             badge: mixed,
     *             badge_color: mixed,
     *             is_active: bool,
     *             open_in_new_tab: bool
     *         }>
     *     }>
     * }>
     */
    public function getMegaMenuStructure(): array
    {
        if (Filament::getCurrentPanel()?->getId() === PortalAccessService::PANEL_EXECUTIVE) {
            return [];
        }

        if (Filament::getCurrentPanel()?->getId() === PortalAccessService::PANEL_PLANNING_NON_SP) {
            return $this->getPlanningNonSpMegaMenuStructure();
        }

        if (Filament::getCurrentPanel()?->getId() === PortalAccessService::PANEL_PLANNING_SPAREPART) {
            return $this->getPlanningSparepartMegaMenuStructure();
        }

        if (Filament::getCurrentPanel()?->getId() === PortalAccessService::PANEL_WAREHOUSE_SPAREPART) {
            return $this->getSparepartWarehouseMegaMenuStructure();
        }

        $navigation = Filament::getNavigation();

        /** @var array<string, NavigationGroup> $groupsByNormalized */
        $groupsByNormalized = [];
        /** @var list<NavigationItem> $rootItems */
        $rootItems = [];

        foreach ($navigation as $group) {
            $label = trim((string) $group->getLabel());
            if ($label === '') {
                foreach ($group->getItems() as $item) {
                    $rootItems[] = $item;
                }

                continue;
            }

            $groupsByNormalized[strtolower($label)] = $group;
        }

        $consumedGroupKeys = [];

        $takeGroup = function (array $aliases) use ($groupsByNormalized, &$consumedGroupKeys): ?NavigationGroup {
            foreach ($aliases as $alias) {
                $candidates = [
                    strtolower(trim($alias)),
                    strtolower(trim((string) __($alias))),
                ];

                foreach ($candidates as $candidate) {
                    if ($candidate !== '' && isset($groupsByNormalized[$candidate])) {
                        $consumedGroupKeys[$candidate] = true;

                        return $groupsByNormalized[$candidate];
                    }
                }
            }

            return null;
        };

        $serializeItem = static function (NavigationItem $item): array {
            $isActive = $item->isActive();
            $badge = $item->getBadge();

            return [
                'label' => (string) $item->getLabel(),
                'url' => (string) $item->getUrl(),
                'icon' => $isActive ? ($item->getActiveIcon() ?? $item->getIcon()) : $item->getIcon(),
                'badge' => $badge,
                'badge_color' => $item->getBadgeColor($badge),
                'is_active' => $isActive,
                'open_in_new_tab' => $item->shouldOpenUrlInNewTab(),
            ];
        };

        $serializeGroupItems = function (?NavigationGroup $group, bool $expandWarehouseCluster = false) use ($serializeItem): array {
            if (! $group) {
                return [];
            }

            $items = [];
            foreach ($group->getItems() as $item) {
                $serialized = $serializeItem($item);

                // Ekspansi halaman Cluster Pengiriman Gudang langsung di Mega Menu Gudang agar 1-klik
                if ($expandWarehouseCluster && str_contains($serialized['url'], '/pengiriman-gudang')) {
                    $clusterSubItems = $this->getExpandedWarehouseClusterItems();
                    if ($clusterSubItems !== []) {
                        foreach ($clusterSubItems as $sub) {
                            $items[] = $sub;
                        }

                        continue;
                    }
                }

                $items[] = $serialized;
            }

            return $items;
        };

        $menu = [];

        // 1. Dashboard (Tautan langsung) & item root tambahan (mis. Daftar Anggota)
        $dashboardItem = null;
        /** @var list<NavigationItem> $extraRootItems */
        $extraRootItems = [];
        foreach ($rootItems as $rootItem) {
            $url = (string) $rootItem->getUrl();
            $normalizedRoot = rtrim($url, '/');
            if (
                $dashboardItem === null
                && ($url === Filament::getHomeUrl() || str_ends_with($normalizedRoot, '/receiving') || str_ends_with($normalizedRoot, '/admin'))
            ) {
                $dashboardItem = $rootItem;

                continue;
            }

            $extraRootItems[] = $rootItem;
        }

        if ($dashboardItem) {
            $menu[] = [
                'key' => 'dashboard',
                'label' => __('Dashboard'),
                'type' => 'link',
                'url' => (string) $dashboardItem->getUrl(),
                'open_in_new_tab' => $dashboardItem->shouldOpenUrlInNewTab(),
                'is_active' => $dashboardItem->isActive(),
                'icon' => $dashboardItem->isActive()
                    ? ($dashboardItem->getActiveIcon() ?? $dashboardItem->getIcon())
                    : $dashboardItem->getIcon(),
            ];
        }

        // Definisi 5 domain Mega Menu terstruktur
        $domains = [
            [
                'key' => 'penerimaan',
                'label' => __('Penerimaan'),
                'icon' => 'heroicon-o-inbox-arrow-down',
                'columns' => [
                    [
                        'title' => __('Penerimaan Receiving'),
                        'accent' => 'orange',
                        'aliases' => ['Penerimaan Receiving'],
                        'expand_warehouse' => false,
                    ],
                    [
                        'title' => __('Transaksi QC & GRS'),
                        'accent' => 'blue',
                        'aliases' => ['Transaksi'],
                        'expand_warehouse' => false,
                    ],
                ],
            ],
            [
                'key' => 'invoice',
                'label' => __('Invoice'),
                'icon' => 'heroicon-o-document-currency-dollar',
                'columns' => [
                    [
                        'title' => __('Penerimaan Jasa / Invoice'),
                        'accent' => 'orange',
                        'aliases' => ['Penerimaan Jasa / Invoice'],
                        'expand_warehouse' => false,
                    ],
                ],
            ],
            [
                'key' => 'gudang',
                'label' => __('Gudang'),
                'icon' => 'heroicon-o-building-storefront',
                'columns' => [
                    [
                        'title' => __('Pengeluaran & Pengiriman'),
                        'accent' => 'orange',
                        'aliases' => ['Pengeluaran Material'],
                        'expand_warehouse' => true,
                    ],
                    [
                        'title' => __('Monitoring Receiving'),
                        'accent' => 'blue',
                        'aliases' => ['Monitoring Receiving'],
                        'expand_warehouse' => false,
                    ],
                ],
            ],
            [
                'key' => 'laporan',
                'label' => __('Laporan'),
                'icon' => 'heroicon-o-chart-bar-square',
                'columns' => [
                    [
                        'title' => __('Laporan'),
                        'accent' => 'blue',
                        'aliases' => ['Laporan'],
                        'expand_warehouse' => false,
                    ],
                ],
            ],
            [
                'key' => 'master',
                'label' => __('Master & Sistem'),
                'icon' => 'heroicon-o-squares-2x2',
                'columns' => [
                    [
                        'title' => __('Data Master'),
                        'accent' => 'blue',
                        'aliases' => ['Data Master'],
                        'expand_warehouse' => false,
                    ],
                    [
                        'title' => __('Pengguna'),
                        'accent' => 'orange',
                        'aliases' => ['Kelola Pengguna'],
                        'expand_warehouse' => false,
                    ],
                ],
            ],
        ];

        foreach ($domains as $domain) {
            $builtColumns = [];
            $domainIsActive = false;

            foreach ($domain['columns'] as $colDef) {
                $group = $takeGroup($colDef['aliases']);
                $items = $serializeGroupItems($group, $colDef['expand_warehouse']);

                if ($items === []) {
                    continue;
                }

                foreach ($items as $it) {
                    if ($it['is_active']) {
                        $domainIsActive = true;
                    }
                }

                $builtColumns[] = [
                    'title' => $colDef['title'],
                    'accent' => $colDef['accent'],
                    'items' => $items,
                ];
            }

            if ($builtColumns === []) {
                continue;
            }

            $menu[] = [
                'key' => $domain['key'],
                'label' => $domain['label'],
                'type' => 'mega',
                'is_active' => $domainIsActive,
                'icon' => $domain['icon'],
                'columns' => $builtColumns,
            ];
        }

        // Tautan root langsung selain Dashboard (contoh: Daftar Anggota untuk seluruh user)
        foreach ($extraRootItems as $extraRootItem) {
            $label = (string) $extraRootItem->getLabel();
            $key = Str::slug($label, '_');

            $menu[] = [
                'key' => $key !== '' ? $key : 'root_'.count($menu),
                'label' => $label,
                'type' => 'link',
                'url' => (string) $extraRootItem->getUrl(),
                'open_in_new_tab' => $extraRootItem->shouldOpenUrlInNewTab(),
                'is_active' => $extraRootItem->isActive(),
                'icon' => $extraRootItem->isActive()
                    ? ($extraRootItem->getActiveIcon() ?? $extraRootItem->getIcon())
                    : $extraRootItem->getIcon(),
            ];
        }

        // Fallback aman: grup navigasi baru di masa depan yang belum masuk peta tetap ditampilkan di "Lainnya"
        $remainingColumns = [];
        $remainingActive = false;
        foreach ($groupsByNormalized as $normKey => $group) {
            if (isset($consumedGroupKeys[$normKey])) {
                continue;
            }

            $items = $serializeGroupItems($group);
            if ($items === []) {
                continue;
            }

            foreach ($items as $it) {
                if ($it['is_active']) {
                    $remainingActive = true;
                }
            }

            $remainingColumns[] = [
                'title' => (string) $group->getLabel(),
                'accent' => 'blue',
                'items' => $items,
            ];
        }

        if ($remainingColumns !== []) {
            $menu[] = [
                'key' => 'lainnya',
                'label' => __('Lainnya'),
                'type' => 'mega',
                'is_active' => $remainingActive,
                'icon' => 'heroicon-o-ellipsis-horizontal-circle',
                'columns' => $remainingColumns,
            ];
        }

        return $menu;
    }

    /**
     * Struktur Pill Navigation & Mega Menu khusus Portal Perencanaan Non-Sparepart & Jasa
     * agar konsisten 100% dengan gaya Topbar Receiving PKT.
     *
     * @return list<array<string, mixed>>
     */
    protected function getPlanningNonSpMegaMenuStructure(): array
    {
        $navigation = Filament::getNavigation();
        $groupsByNormalized = [];
        $allDirectItems = [];

        foreach ($navigation as $group) {
            $label = trim((string) $group->getLabel());
            if ($label === '') {
                foreach ($group->getItems() as $item) {
                    $allDirectItems[] = $item;
                }

                continue;
            }

            $groupsByNormalized[strtolower($label)] = $group;
        }

        $serializeItem = static function (NavigationItem $item): array {
            $isActive = $item->isActive();
            $badge = $item->getBadge();

            return [
                'label' => (string) $item->getLabel(),
                'url' => (string) $item->getUrl(),
                'icon' => $isActive ? ($item->getActiveIcon() ?? $item->getIcon()) : $item->getIcon(),
                'badge' => $badge,
                'badge_color' => $item->getBadgeColor($badge),
                'is_active' => $isActive,
                'open_in_new_tab' => $item->shouldOpenUrlInNewTab(),
            ];
        };

        $menu = [];

        // 1. Item utama langsung di Topbar (Dashboard & Pusat PR dari grup Ringkasan atau root)
        $ringkasanGroup = $groupsByNormalized['ringkasan'] ?? null;
        $primaryItems = [
            ...$allDirectItems,
            ...($ringkasanGroup ? $ringkasanGroup->getItems() : []),
        ];

        foreach ($primaryItems as $item) {
            $label = (string) $item->getLabel();
            $menu[] = [
                'key' => Str::slug($label, '_') ?: 'item_'.count($menu),
                'label' => $label,
                'type' => 'link',
                'url' => (string) $item->getUrl(),
                'open_in_new_tab' => $item->shouldOpenUrlInNewTab(),
                'is_active' => $item->isActive(),
                'icon' => $item->isActive()
                    ? ($item->getActiveIcon() ?? $item->getIcon())
                    : $item->getIcon(),
            ];
        }

        // 2. Domain Mega Menu Operasional (Stok 6 Komoditas & ROP, MR / SR & PR ke PI)
        if (isset($groupsByNormalized['operasional'])) {
            $opItems = [];
            $opActive = false;
            foreach ($groupsByNormalized['operasional']->getItems() as $item) {
                $serialized = $serializeItem($item);
                if ($serialized['is_active']) {
                    $opActive = true;
                }
                $opItems[] = $serialized;
            }

            if ($opItems !== []) {
                $menu[] = [
                    'key' => 'operasional',
                    'label' => __('Operasional'),
                    'type' => 'mega',
                    'is_active' => $opActive,
                    'icon' => 'heroicon-o-beaker',
                    'columns' => [
                        [
                            'title' => __('Evaluasi Stok & Permohonan'),
                            'accent' => 'orange',
                            'items' => $opItems,
                        ],
                    ],
                ];
            }
        }

        // 3. Domain Mega Menu Dokumen & Kontrol (Klarifikasi User)
        if (isset($groupsByNormalized['dokumen & kontrol'])) {
            $docItems = [];
            $docActive = false;
            foreach ($groupsByNormalized['dokumen & kontrol']->getItems() as $item) {
                $serialized = $serializeItem($item);
                if ($serialized['is_active']) {
                    $docActive = true;
                }
                $docItems[] = $serialized;
            }

            if (count($docItems) === 1) {
                $single = $docItems[0];
                $menu[] = [
                    'key' => 'klarifikasi',
                    'label' => $single['label'],
                    'type' => 'link',
                    'url' => $single['url'],
                    'open_in_new_tab' => $single['open_in_new_tab'],
                    'is_active' => $single['is_active'],
                    'icon' => $single['icon'],
                ];
            } elseif ($docItems !== []) {
                $menu[] = [
                    'key' => 'dokumen_kontrol',
                    'label' => __('Dokumen & Kontrol'),
                    'type' => 'mega',
                    'is_active' => $docActive,
                    'icon' => 'heroicon-o-envelope-open',
                    'columns' => [
                        [
                            'title' => __('Dokumen & Kontrol'),
                            'accent' => 'blue',
                            'items' => $docItems,
                        ],
                    ],
                ];
            }
        }

        // 4. Master & Pengguna (2 Kolom selaras Receiving: Data Master Perencanaan + Pengguna & Hak Akses)
        $masterColumns = [];
        $masterActive = false;

        $dataMasterKey = strtolower(trim((string) __('Data Master')));
        $dataMasterGroup = $groupsByNormalized['data master'] ?? ($groupsByNormalized[$dataMasterKey] ?? null);
        if ($dataMasterGroup !== null) {
            $dmItems = [];
            foreach ($dataMasterGroup->getItems() as $item) {
                $serialized = $serializeItem($item);
                if ($serialized['is_active']) {
                    $masterActive = true;
                }
                $dmItems[] = $serialized;
            }

            if ($dmItems !== []) {
                $masterColumns[] = [
                    'title' => __('Data Master Perencanaan'),
                    'accent' => 'blue',
                    'items' => $dmItems,
                ];
            }
        }

        $userMgmtKey = strtolower(trim((string) __('Kelola Pengguna')));
        $userMgmtGroup = $groupsByNormalized['kelola pengguna'] ?? ($groupsByNormalized[$userMgmtKey] ?? null);
        if ($userMgmtGroup !== null) {
            $mgmtItems = [];
            foreach ($userMgmtGroup->getItems() as $item) {
                $serialized = $serializeItem($item);
                if ($serialized['is_active']) {
                    $masterActive = true;
                }
                $mgmtItems[] = $serialized;
            }

            if ($mgmtItems !== []) {
                $masterColumns[] = [
                    'title' => __('Pengguna & Sistem'),
                    'accent' => 'orange',
                    'items' => $mgmtItems,
                ];
            }
        }

        if ($masterColumns !== []) {
            $menu[] = [
                'key' => 'master',
                'label' => __('Master & Sistem'),
                'type' => 'mega',
                'is_active' => $masterActive,
                'icon' => 'heroicon-o-squares-2x2',
                'columns' => $masterColumns,
            ];
        }

        return $menu;
    }

    /**
     * Struktur Pill Navigation & Mega Menu khusus Portal Unit Pergudangan Sparepart.
     *
     * @return list<array<string, mixed>>
     */
    protected function getSparepartWarehouseMegaMenuStructure(): array
    {
        $navigation = Filament::getNavigation();
        $groupsByNormalized = [];
        $allDirectItems = [];

        foreach ($navigation as $group) {
            $label = trim((string) $group->getLabel());
            if ($label === '') {
                foreach ($group->getItems() as $item) {
                    $allDirectItems[] = $item;
                }

                continue;
            }

            $groupsByNormalized[strtolower($label)] = $group;
        }

        $serializeItem = static function (NavigationItem $item): array {
            $isActive = $item->isActive();
            $badge = $item->getBadge();

            return [
                'label' => (string) $item->getLabel(),
                'url' => (string) $item->getUrl(),
                'icon' => $isActive ? ($item->getActiveIcon() ?? $item->getIcon()) : $item->getIcon(),
                'badge' => $badge,
                'badge_color' => $item->getBadgeColor($badge),
                'is_active' => $isActive,
                'open_in_new_tab' => $item->shouldOpenUrlInNewTab(),
            ];
        };

        $serializeGroup = static function (?NavigationGroup $group) use ($serializeItem): array {
            if (! $group) {
                return ['items' => [], 'active' => false];
            }

            $items = [];
            $active = false;
            foreach ($group->getItems() as $item) {
                $serialized = $serializeItem($item);
                if ($serialized['is_active']) {
                    $active = true;
                }
                $items[] = $serialized;
            }

            return ['items' => $items, 'active' => $active];
        };

        $menu = [];

        // 1. Ringkasan (Dashboard langsung)
        $ringkasanGroup = $groupsByNormalized['ringkasan'] ?? null;
        $primaryItems = [
            ...$allDirectItems,
            ...($ringkasanGroup ? $ringkasanGroup->getItems() : []),
        ];

        foreach ($primaryItems as $item) {
            $label = (string) $item->getLabel();
            $menu[] = [
                'key' => Str::slug($label, '_') ?: 'item_'.count($menu),
                'label' => $label,
                'type' => 'link',
                'url' => (string) $item->getUrl(),
                'open_in_new_tab' => $item->shouldOpenUrlInNewTab(),
                'is_active' => $item->isActive(),
                'icon' => $item->isActive()
                    ? ($item->getActiveIcon() ?? $item->getIcon())
                    : $item->getIcon(),
            ];
        }

        // 2. Penerimaan & Serah Terima
        $penerimaan = $serializeGroup($groupsByNormalized['penerimaan & serah terima'] ?? null);
        if ($penerimaan['items'] !== []) {
            $menu[] = [
                'key' => 'penerimaan_serah_terima',
                'label' => __('Penerimaan'),
                'type' => 'mega',
                'is_active' => $penerimaan['active'],
                'icon' => 'heroicon-o-qr-code',
                'columns' => [
                    [
                        'title' => __('Penerimaan & Serah Terima'),
                        'accent' => 'orange',
                        'items' => $penerimaan['items'],
                    ],
                ],
            ];
        }

        // 3. Stok & Inventaris
        $stok = $serializeGroup($groupsByNormalized['stok & inventaris'] ?? null);
        if ($stok['items'] !== []) {
            $menu[] = [
                'key' => 'stok_inventaris',
                'label' => __('Stok & Kartu Stok'),
                'type' => 'mega',
                'is_active' => $stok['active'],
                'icon' => 'heroicon-o-archive-box',
                'columns' => [
                    [
                        'title' => __('Stok & Inventaris 6 SLoc'),
                        'accent' => 'blue',
                        'items' => $stok['items'],
                    ],
                ],
            ];
        }

        // 4. Pengeluaran (MIR)
        $mir = $serializeGroup($groupsByNormalized['pengeluaran (mir)'] ?? null);
        if ($mir['items'] !== []) {
            $menu[] = [
                'key' => 'pengeluaran_mir',
                'label' => __('Pengeluaran (MIR)'),
                'type' => 'mega',
                'is_active' => $mir['active'],
                'icon' => 'heroicon-o-arrow-right-start-on-rectangle',
                'columns' => [
                    [
                        'title' => __('MIR Gudang & MIR Receiving'),
                        'accent' => 'orange',
                        'items' => $mir['items'],
                    ],
                ],
            ];
        }

        // 5. Master & Pengguna
        $masterColumns = [];
        $masterActive = false;

        $dm = $serializeGroup($groupsByNormalized['data master'] ?? null);
        if ($dm['items'] !== []) {
            $masterActive = $masterActive || $dm['active'];
            $masterColumns[] = [
                'title' => __('Data Master Gudang'),
                'accent' => 'blue',
                'items' => $dm['items'],
            ];
        }

        $usr = $serializeGroup($groupsByNormalized['kelola pengguna'] ?? null);
        if ($usr['items'] !== []) {
            $masterActive = $masterActive || $usr['active'];
            $masterColumns[] = [
                'title' => __('Pengguna & Sistem'),
                'accent' => 'orange',
                'items' => $usr['items'],
            ];
        }

        if ($masterColumns !== []) {
            $menu[] = [
                'key' => 'master',
                'label' => __('Master & Sistem'),
                'type' => 'mega',
                'is_active' => $masterActive,
                'icon' => 'heroicon-o-squares-2x2',
                'columns' => $masterColumns,
            ];
        }

        return $menu;
    }

    /**
     * Struktur Pill Navigation & Mega Menu khusus Portal Unit Perencanaan Sparepart.
     *
     * @return list<array<string, mixed>>
     */
    protected function getPlanningSparepartMegaMenuStructure(): array
    {
        $navigation = Filament::getNavigation();
        $groupsByNormalized = [];
        $allDirectItems = [];

        foreach ($navigation as $group) {
            $label = trim((string) $group->getLabel());
            if ($label === '') {
                foreach ($group->getItems() as $item) {
                    $allDirectItems[] = $item;
                }

                continue;
            }

            $groupsByNormalized[strtolower($label)] = $group;
        }

        $serializeItem = static function (NavigationItem $item): array {
            $isActive = $item->isActive();
            $badge = $item->getBadge();

            return [
                'label' => (string) $item->getLabel(),
                'url' => (string) $item->getUrl(),
                'icon' => $isActive ? ($item->getActiveIcon() ?? $item->getIcon()) : $item->getIcon(),
                'badge' => $badge,
                'badge_color' => $item->getBadgeColor($badge),
                'is_active' => $isActive,
                'open_in_new_tab' => $item->shouldOpenUrlInNewTab(),
            ];
        };

        $serializeGroup = static function (?NavigationGroup $group) use ($serializeItem): array {
            if (! $group) {
                return ['items' => [], 'active' => false];
            }

            $items = [];
            $active = false;
            foreach ($group->getItems() as $item) {
                $serialized = $serializeItem($item);
                if ($serialized['is_active']) {
                    $active = true;
                }
                $items[] = $serialized;
            }

            return ['items' => $items, 'active' => $active];
        };

        $menu = [];

        // 1. Dashboard (tautan langsung)
        $ringkasanGroup = $groupsByNormalized['ringkasan'] ?? null;
        $primaryItems = [
            ...$allDirectItems,
            ...($ringkasanGroup ? $ringkasanGroup->getItems() : []),
        ];

        foreach ($primaryItems as $item) {
            $label = (string) $item->getLabel();
            $menu[] = [
                'key' => Str::slug($label, '_') ?: 'item_'.count($menu),
                'label' => $label,
                'type' => 'link',
                'url' => (string) $item->getUrl(),
                'open_in_new_tab' => $item->shouldOpenUrlInNewTab(),
                'is_active' => $item->isActive(),
                'icon' => $item->isActive()
                    ? ($item->getActiveIcon() ?? $item->getIcon())
                    : $item->getIcon(),
            ];
        }

        // 2. ROL & MMM (2 kolom: Operasional Mingguan & Kontrol Cross-Check)
        $rolColumns = [];
        $rolActive = false;

        $op = $serializeGroup($groupsByNormalized['operasional mingguan'] ?? null);
        if ($op['items'] !== []) {
            $rolActive = $rolActive || $op['active'];
            $rolColumns[] = [
                'title' => __('Operasional Mingguan'),
                'accent' => 'orange',
                'items' => $op['items'],
            ];
        }

        $kontrol = $serializeGroup($groupsByNormalized['kontrol & cross-check'] ?? null);
        if ($kontrol['items'] !== []) {
            $rolActive = $rolActive || $kontrol['active'];
            $rolColumns[] = [
                'title' => __('Kontrol & Cross-Check'),
                'accent' => 'blue',
                'items' => $kontrol['items'],
            ];
        }

        if ($rolColumns !== []) {
            $menu[] = [
                'key' => 'rol_mmm',
                'label' => __('ROL & MMM'),
                'type' => 'mega',
                'is_active' => $rolActive,
                'icon' => 'heroicon-o-wrench-screwdriver',
                'columns' => $rolColumns,
            ];
        }

        // 3. Investasi Rutin
        $inv = $serializeGroup($groupsByNormalized['investasi rutin'] ?? null);
        if ($inv['items'] !== []) {
            $menu[] = [
                'key' => 'investasi_rutin',
                'label' => __('Investasi Rutin'),
                'type' => 'mega',
                'is_active' => $inv['active'],
                'icon' => 'heroicon-o-banknotes',
                'columns' => [
                    [
                        'title' => __('Monitoring Investasi Rutin'),
                        'accent' => 'orange',
                        'items' => $inv['items'],
                    ],
                ],
            ];
        }

        // 4. Ramon D3 (tautan langsung bila 1 item)
        $ramon = $serializeGroup($groupsByNormalized['laporan bulanan'] ?? $groupsByNormalized['ramon d3'] ?? null);
        if (count($ramon['items']) === 1) {
            $single = $ramon['items'][0];
            $menu[] = [
                'key' => 'ramon_d3',
                'label' => __('Laporan Bulanan'),
                'type' => 'link',
                'url' => $single['url'],
                'open_in_new_tab' => $single['open_in_new_tab'],
                'is_active' => $single['is_active'],
                'icon' => $single['icon'],
            ];
        } elseif ($ramon['items'] !== []) {
            $menu[] = [
                'key' => 'ramon_d3',
                'label' => __('Laporan Bulanan'),
                'type' => 'mega',
                'is_active' => $ramon['active'],
                'icon' => 'heroicon-o-presentation-chart-bar',
                'columns' => [
                    [
                        'title' => __('Laporan Bulanan'),
                        'accent' => 'blue',
                        'items' => $ramon['items'],
                    ],
                ],
            ];
        }

        // 5. Master & Sistem (2 kolom selaras Receiving)
        $masterColumns = [];
        $masterActive = false;

        $dm = $serializeGroup($groupsByNormalized['data master'] ?? null);
        if ($dm['items'] !== []) {
            $masterActive = $masterActive || $dm['active'];
            $masterColumns[] = [
                'title' => __('Data Master Perencanaan SP'),
                'accent' => 'blue',
                'items' => $dm['items'],
            ];
        }

        $usr = $serializeGroup($groupsByNormalized['kelola pengguna'] ?? null);
        if ($usr['items'] !== []) {
            $masterActive = $masterActive || $usr['active'];
            $masterColumns[] = [
                'title' => __('Pengguna & Sistem'),
                'accent' => 'orange',
                'items' => $usr['items'],
            ];
        }

        if ($masterColumns !== []) {
            $menu[] = [
                'key' => 'master',
                'label' => __('Master & Sistem'),
                'type' => 'mega',
                'is_active' => $masterActive,
                'icon' => 'heroicon-o-squares-2x2',
                'columns' => $masterColumns,
            ];
        }

        return $menu;
    }

    /**
     * Mengambil daftar sub-halaman aktif di dalam Cluster Pengiriman Gudang (sesuai izin user)
     * agar dapat diakses langsung 1-klik dari Mega Menu Gudang.
     *
     * @return list<array{
     *     label: string,
     *     url: string,
     *     icon: mixed,
     *     badge: mixed,
     *     badge_color: mixed,
     *     is_active: bool,
     *     open_in_new_tab: bool
     * }>
     */
    protected function getExpandedWarehouseClusterItems(): array
    {
        $entries = [
            [
                'class' => ScanWarehouseTransmittal::class,
                'label' => ScanWarehouseTransmittal::getNavigationLabel(),
                'icon' => 'heroicon-o-qr-code',
                'is_resource' => false,
            ],
            [
                'class' => WarehouseTransmittalResource::class,
                'label' => WarehouseTransmittalResource::getNavigationLabel(),
                'icon' => 'heroicon-o-document-text',
                'is_resource' => true,
            ],
            [
                'class' => WarehouseDeliveryBatchResource::class,
                'label' => WarehouseDeliveryBatchResource::getNavigationLabel(),
                'icon' => 'heroicon-o-table-cells',
                'is_resource' => true,
            ],
            [
                'class' => AntreanPengirimanGudang::class,
                'label' => AntreanPengirimanGudang::getNavigationLabel(),
                'icon' => 'heroicon-o-queue-list',
                'is_resource' => false,
            ],
        ];

        $currentUrl = rtrim(url()->current(), '/');
        $items = [];

        foreach ($entries as $entry) {
            $class = $entry['class'];
            if (! class_exists($class)) {
                continue;
            }

            try {
                $canAccess = $entry['is_resource']
                    ? $class::canAccess()
                    : $class::canAccess();

                if (! $canAccess) {
                    continue;
                }

                $url = (string) $class::getUrl();
                $normalizedUrl = rtrim($url, '/');
                $isActive = $currentUrl === $normalizedUrl || str_starts_with($currentUrl, $normalizedUrl.'/');

                $items[] = [
                    'label' => (string) $entry['label'],
                    'url' => $url,
                    'icon' => $entry['icon'],
                    'badge' => null,
                    'badge_color' => null,
                    'is_active' => $isActive,
                    'open_in_new_tab' => false,
                ];
            } catch (\Throwable) {
                continue;
            }
        }

        return $items;
    }
}
