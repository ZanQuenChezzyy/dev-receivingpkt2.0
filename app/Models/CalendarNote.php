<?php

namespace App\Models;

use App\Services\PortalAccessService;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'unit_scope',
    'user_id',
    'title',
    'category',
    'start_date',
    'end_date',
    'notes',
    'created_by',
])]
class CalendarNote extends Model
{
    public const UNIT_RECEIVING = PortalAccessService::PANEL_RECEIVING;

    public const UNIT_PERGUDANGAN = PortalAccessService::PANEL_WAREHOUSE_SPAREPART;

    public const UNIT_PERENCANAAN = PortalAccessService::PANEL_PLANNING_NON_SP;

    public const UNIT_PERENCANAAN_SPAREPART = PortalAccessService::PANEL_PLANNING_SPAREPART;

    public const UNIT_EXECUTIVE = PortalAccessService::PANEL_EXECUTIVE;

    public const CATEGORY_DINAS = 'dinas';

    public const CATEGORY_CUTI = 'cuti';

    public const CATEGORY_KEGIATAN = 'kegiatan';

    public const CATEGORY_CATATAN = 'catatan';

    /**
     * Role lintas unit yang diizinkan menambah, mengubah, dan menghapus catatan kalender.
     *
     * @var list<string>
     */
    public const MANAGER_ROLES = [
        'Sekretaris',
        'Developer',
        PortalAccessService::ROLE_VP_PPP,
    ];

    /**
     * @return array<string, string>
     */
    public static function unitOptions(): array
    {
        return [
            self::UNIT_RECEIVING => 'Unit Receiving',
            self::UNIT_PERGUDANGAN => 'Unit Pergudangan Sparepart',
            self::UNIT_PERENCANAAN => 'Unit Perencanaan Non-SP & Jasa',
            self::UNIT_PERENCANAAN_SPAREPART => 'Unit Perencanaan Sparepart',
            self::UNIT_EXECUTIVE => 'Executive Dashboard PP&P',
        ];
    }

    /**
     * Menentukan kode unit aktif berdasarkan parameter eksplisit atau panel Filament yang sedang dibuka.
     */
    public static function resolveCurrentUnitScope(?string $panelId = null): string
    {
        $resolved = $panelId ?: Filament::getCurrentPanel()?->getId();

        return match ($resolved) {
            self::UNIT_PERGUDANGAN => self::UNIT_PERGUDANGAN,
            self::UNIT_PERENCANAAN => self::UNIT_PERENCANAAN,
            self::UNIT_PERENCANAAN_SPAREPART => self::UNIT_PERENCANAAN_SPAREPART,
            self::UNIT_EXECUTIVE => self::UNIT_EXECUTIVE,
            default => self::UNIT_RECEIVING,
        };
    }

    /**
     * Membatasi query catatan kalender khusus untuk satu unit kerja tertentu.
     */
    public function scopeForUnit(Builder $query, ?string $unitScope = null): Builder
    {
        if (! Schema::hasColumn($this->getTable(), 'unit_scope')) {
            return $query;
        }

        return $query->where($this->qualifyColumn('unit_scope'), self::resolveCurrentUnitScope($unitScope));
    }

    /**
     * @return array<string, string>
     */
    public static function categoryOptions(): array
    {
        return [
            self::CATEGORY_DINAS => 'Perjalanan Dinas',
            self::CATEGORY_CUTI => 'Cuti / Izin',
            self::CATEGORY_KEGIATAN => 'Kegiatan / Rapat',
            self::CATEGORY_CATATAN => 'Catatan Umum',
        ];
    }

    /**
     * Memeriksa apakah pengguna berhak mengelola catatan kalender pada unit tertentu.
     */
    public static function canUserManage(?User $user, ?string $unitScope = null): bool
    {
        if (! $user) {
            return false;
        }

        $scope = self::resolveCurrentUnitScope($unitScope);
        $allowedRoles = self::MANAGER_ROLES;

        if ($scope === self::UNIT_PERGUDANGAN) {
            $allowedRoles = [
                ...$allowedRoles,
                PortalAccessService::ROLE_AVP_GUDANG_SP,
                PortalAccessService::ROLE_ADMIN_GUDANG_SP,
            ];
        } elseif ($scope === self::UNIT_PERENCANAAN) {
            $allowedRoles = [
                ...$allowedRoles,
                PortalAccessService::ROLE_REVIEWER_NON_SP,
            ];
        } elseif ($scope === self::UNIT_PERENCANAAN_SPAREPART) {
            $allowedRoles = [
                ...$allowedRoles,
                PortalAccessService::ROLE_AVP_PERENCANAAN_SP,
                PortalAccessService::ROLE_ADMIN_PERENCANAAN_SP,
            ];
        }

        try {
            return $user->hasAnyRole($allowedRoles);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function categoryLabel(): string
    {
        return self::categoryOptions()[$this->category] ?? 'Catatan';
    }

    public function formattedDateRange(): string
    {
        if (! $this->start_date) {
            return '-';
        }

        $shortMonths = [
            1 => 'Jan',
            2 => 'Feb',
            3 => 'Mar',
            4 => 'Apr',
            5 => 'Mei',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Agu',
            9 => 'Sep',
            10 => 'Okt',
            11 => 'Nov',
            12 => 'Des',
        ];

        $start = $this->start_date;
        $end = $this->end_date ?? $this->start_date;

        $startMonth = $shortMonths[(int) $start->month] ?? $start->format('M');
        $endMonth = $shortMonths[(int) $end->month] ?? $end->format('M');

        if ($start->isSameDay($end)) {
            return "{$start->day} {$startMonth}";
        }

        if ($start->month === $end->month && $start->year === $end->year) {
            return "{$start->day}–{$end->day} {$startMonth}";
        }

        return "{$start->day} {$startMonth}–{$end->day} {$endMonth}";
    }
}
