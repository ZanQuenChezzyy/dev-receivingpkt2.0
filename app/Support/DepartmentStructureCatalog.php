<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class DepartmentStructureCatalog
{
    public const SETTING_KEY = 'ppp_department_structure_v1';

    private const CACHE_KEY = 'pkt_ppp_department_structure_v1';

    /**
     * Struktur bawaan Departemen PP&P berbasis jabatan (tanpa nama pejabat yang di-hardcode
     * agar tetap relevan ketika terjadi mutasi jabatan). Nama pejabat & nomor SKD dapat diubah
     * kapan saja melalui menu Pengaturan Struktur Organisasi PP&P di Dashboard.
     *
     * @return array{
     *     compartment: string,
     *     department_title: string,
     *     vp_name: string,
     *     skd_number: string,
     *     show_official_names: bool,
     *     units: array{
     *         perencanaan: list<array{title: string, scope: string, official_name: string}>,
     *         receiving: list<array{title: string, scope: string, official_name: string}>,
     *         pergudangan: list<array{title: string, scope: string, official_name: string}>
     *     },
     *     support_roles: list<string>
     * }
     */
    public static function defaults(): array
    {
        return [
            'compartment' => 'Kompartemen Manajemen Logistik',
            'department_title' => 'VP Perencanaan, Penerimaan & Pergudangan',
            'vp_name' => '',
            'skd_number' => 'SKD No. 55/DIR/X.24',
            'show_official_names' => false,
            'units' => [
                'perencanaan' => [
                    [
                        'title' => 'AVP Perencanaan Spareparts',
                        'scope' => 'ROP, ABC Analysis, MR/MCR & PR Suku Cadang',
                        'official_name' => '',
                    ],
                    [
                        'title' => 'AVP Perencanaan Non Spareparts & Jasa',
                        'scope' => 'PR Komoditas & Jasa, HPS/OE & Klarifikasi User',
                        'official_name' => '',
                    ],
                ],
                'receiving' => [
                    [
                        'title' => 'AVP Receiving',
                        'scope' => 'Penerimaan Fisik PO, QC, GRS/RDTV, Mitraku & SA Jasa',
                        'official_name' => '',
                    ],
                ],
                'pergudangan' => [
                    [
                        'title' => 'AVP Pergudangan Spareparts',
                        'scope' => 'Storage Suku Cadang, Reservasi & Peminjaman Pihak Ketiga',
                        'official_name' => '',
                    ],
                    [
                        'title' => 'AVP Pergudangan Bahan Baku & Bahan Penolong',
                        'scope' => 'Gudang Bahan Baku/Penolong, Good Issued (MIR) & Refurbishment',
                        'official_name' => '',
                    ],
                ],
            ],
            'support_roles' => [
                'Sekretaris',
                'Staff Administrasi',
                'Staff Identifikasi & Standarisasi Material (ISM)',
                'Staff Vendor Management',
            ],
        ];
    }

    /**
     * Mengambil konfigurasi Struktur Organisasi PP&P aktif dari tabel settings (dengan fallback aman).
     *
     * @return array{
     *     compartment: string,
     *     department_title: string,
     *     vp_name: string,
     *     skd_number: string,
     *     show_official_names: bool,
     *     units: array{
     *         perencanaan: list<array{title: string, scope: string, official_name: string}>,
     *         receiving: list<array{title: string, scope: string, official_name: string}>,
     *         pergudangan: list<array{title: string, scope: string, official_name: string}>
     *     },
     *     support_roles: list<string>
     * }
     */
    public static function get(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, now()->addMinutes(15), static function (): array {
                if (! Schema::hasTable('settings')) {
                    return self::defaults();
                }

                $raw = Setting::query()
                    ->where('key', self::SETTING_KEY)
                    ->value('value');

                if (! is_string($raw) || trim($raw) === '') {
                    return self::defaults();
                }

                $decoded = json_decode($raw, true);

                if (! is_array($decoded)) {
                    return self::defaults();
                }

                return self::normalize($decoded);
            });
        } catch (Throwable) {
            return self::defaults();
        }
    }

    /**
     * Menyimpan perubahan Struktur Organisasi PP&P ke tabel settings dan membersihkan cache.
     *
     * @param  array<string, mixed>  $data
     */
    public static function save(array $data): void
    {
        $normalized = self::normalize($data);

        Setting::query()->updateOrCreate(
            ['key' => self::SETTING_KEY],
            ['value' => json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)],
        );

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Mengembalikan konfigurasi Struktur Organisasi PP&P ke nilai bawaan berbasis jabatan.
     */
    public static function resetToDefaults(): void
    {
        if (Schema::hasTable('settings')) {
            Setting::query()->where('key', self::SETTING_KEY)->delete();
        }

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Memetakan struktur yang disimpan ke format form Filament (field flat untuk Repeater per unit).
     *
     * @return array<string, mixed>
     */
    public static function toFormData(): array
    {
        $data = self::get();

        return [
            'compartment' => $data['compartment'],
            'department_title' => $data['department_title'],
            'vp_name' => $data['vp_name'],
            'skd_number' => $data['skd_number'],
            'show_official_names' => $data['show_official_names'],
            'perencanaan_positions' => $data['units']['perencanaan'],
            'receiving_positions' => $data['units']['receiving'],
            'pergudangan_positions' => $data['units']['pergudangan'],
            'support_roles' => $data['support_roles'],
        ];
    }

    /**
     * Mengubah payload form Filament kembali ke format penyimpanan kanonis.
     *
     * @param  array<string, mixed>  $formData
     * @return array<string, mixed>
     */
    public static function fromFormData(array $formData): array
    {
        return self::normalize([
            'compartment' => $formData['compartment'] ?? null,
            'department_title' => $formData['department_title'] ?? null,
            'vp_name' => $formData['vp_name'] ?? null,
            'skd_number' => $formData['skd_number'] ?? null,
            'show_official_names' => (bool) ($formData['show_official_names'] ?? false),
            'units' => [
                'perencanaan' => $formData['perencanaan_positions'] ?? [],
                'receiving' => $formData['receiving_positions'] ?? [],
                'pergudangan' => $formData['pergudangan_positions'] ?? [],
            ],
            'support_roles' => $formData['support_roles'] ?? [],
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{
     *     compartment: string,
     *     department_title: string,
     *     vp_name: string,
     *     skd_number: string,
     *     show_official_names: bool,
     *     units: array{
     *         perencanaan: list<array{title: string, scope: string, official_name: string}>,
     *         receiving: list<array{title: string, scope: string, official_name: string}>,
     *         pergudangan: list<array{title: string, scope: string, official_name: string}>
     *     },
     *     support_roles: list<string>
     * }
     */
    private static function normalize(array $input): array
    {
        $defaults = self::defaults();

        $compartment = trim((string) ($input['compartment'] ?? ''));
        $departmentTitle = trim((string) ($input['department_title'] ?? ''));
        $vpName = trim((string) ($input['vp_name'] ?? ''));
        $skdNumber = trim((string) ($input['skd_number'] ?? ''));
        $showOfficialNames = (bool) ($input['show_official_names'] ?? false);

        $rawUnits = is_array($input['units'] ?? null) ? $input['units'] : [];

        $units = [
            'perencanaan' => self::normalizePositions($rawUnits['perencanaan'] ?? null, $defaults['units']['perencanaan']),
            'receiving' => self::normalizePositions($rawUnits['receiving'] ?? null, $defaults['units']['receiving']),
            'pergudangan' => self::normalizePositions($rawUnits['pergudangan'] ?? null, $defaults['units']['pergudangan']),
        ];

        $rawSupport = is_array($input['support_roles'] ?? null) ? $input['support_roles'] : $defaults['support_roles'];
        $supportRoles = array_values(array_filter(
            array_map(static fn (mixed $item): string => trim((string) $item), $rawSupport),
            static fn (string $role): bool => $role !== '',
        ));

        return [
            'compartment' => $compartment !== '' ? $compartment : $defaults['compartment'],
            'department_title' => $departmentTitle !== '' ? $departmentTitle : $defaults['department_title'],
            'vp_name' => $vpName,
            'skd_number' => $skdNumber,
            'show_official_names' => $showOfficialNames,
            'units' => $units,
            'support_roles' => $supportRoles !== [] ? $supportRoles : $defaults['support_roles'],
        ];
    }

    /**
     * @param  list<array{title: string, scope: string, official_name: string}>  $fallback
     * @return list<array{title: string, scope: string, official_name: string}>
     */
    private static function normalizePositions(mixed $items, array $fallback): array
    {
        if (! is_array($items)) {
            return $fallback;
        }

        $normalized = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = trim((string) ($item['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $normalized[] = [
                'title' => $title,
                'scope' => trim((string) ($item['scope'] ?? '')),
                'official_name' => trim((string) ($item['official_name'] ?? '')),
            ];
        }

        return $normalized !== [] ? $normalized : $fallback;
    }
}
