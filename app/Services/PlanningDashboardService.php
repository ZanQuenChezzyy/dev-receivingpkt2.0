<?php

namespace App\Services;

use App\Enums\PlanningCommodityGroup;
use App\Models\PlanningMaterial;
use App\Models\PlanningMrSrRequest;
use App\Models\PlanningPurchaseRequisition;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PlanningDashboardService
{
    public function __construct(
        public PlanningMrSrService $mrSrService,
    ) {}

    /**
     * Menyusun data lengkap untuk Dashboard Perencanaan Non-Sparepart & Jasa sesuai role dan filter komoditas aktif.
     *
     * @return array<string, mixed>
     */
    public function buildDashboardData(
        ?User $user,
        string $commodity = 'chemical_methanol',
        ?string $drilldownKey = null,
    ): array {
        $commodities = PlanningCommodityGroup::options();
        if (! array_key_exists($commodity, $commodities)) {
            $commodity = PlanningCommodityGroup::ChemicalMethanol->value;
        }

        $hasPrTable = Schema::hasTable('planning_purchase_requisitions');
        $hasMatTable = Schema::hasTable('planning_materials');
        $hasMrSrTable = Schema::hasTable('planning_mr_sr_requests');
        $hasClarifTable = Schema::hasTable('planning_clarifications');
        $hasLettersTable = Schema::hasTable('planning_clarification_letters');

        $allPrs = $hasPrTable
            ? PlanningPurchaseRequisition::query()->with('pic')->latest('id')->get()
            : collect();

        $commodityPrs = $allPrs->where('commodity_group', $commodity)->values();

        $commodityMaterials = $hasMatTable
            ? PlanningMaterial::query()
                ->where('commodity_group', $commodity)
                ->get()
            : collect();

        $criticalMaterials = $commodityMaterials
            ->filter(fn (PlanningMaterial $m): bool => $m->needsNewPr())
            ->values();

        $activeMrSr = $hasMrSrTable
            ? PlanningMrSrRequest::query()
                ->with('pic')
                ->whereIn('status', ['IN PROGRESS', 'HOLD', 'PROCUREX', 'PR-U'])
                ->latest('id')
                ->get()
            : collect();

        $openClarifications = $hasClarifTable
            ? DB::table('planning_clarifications')
                ->where('current_step', '<', 9)
                ->orderByDesc('id')
                ->get()
            : collect();

        $piPrs = $allPrs->filter(fn (PlanningPurchaseRequisition $pr): bool => $pr->procurement_channel === 'PI' && (int) $pr->current_stage < 8)->values();
        $runningPrs = $commodityPrs->filter(fn (PlanningPurchaseRequisition $pr): bool => (int) $pr->current_stage < 8)->values();

        $kpis = [
            [
                'key' => 'pr_berjalan',
                'label' => 'PR Berjalan (Komoditas)',
                'value' => $runningPrs->count(),
                'subtitle' => 'Belum terbit PO (Tahap 1–7)',
                'tone' => 'neutral',
            ],
            [
                'key' => 'stok_perlu_pr',
                'label' => 'Material Perlu PR Baru',
                'value' => $criticalMaterials->count(),
                'subtitle' => 'BOH + BOO di bawah ROP',
                'tone' => $criticalMaterials->isNotEmpty() ? 'danger' : 'neutral',
            ],
            [
                'key' => 'mr_sr_aktif',
                'label' => 'MR / SR Aktif',
                'value' => $activeMrSr->count(),
                'subtitle' => 'In Progress, Hold, & PR-U',
                'tone' => $activeMrSr->isNotEmpty() ? 'warning' : 'neutral',
            ],
            [
                'key' => 'klarifikasi_terbuka',
                'label' => 'Klarifikasi User Aktif',
                'value' => $openClarifications->count(),
                'subtitle' => 'Tahap 1–8 belum selesai',
                'tone' => $openClarifications->isNotEmpty() ? 'warning' : 'neutral',
            ],
            [
                'key' => 'pr_ke_pi',
                'label' => 'PR Sentralisasi ke PI',
                'value' => $piPrs->count(),
                'subtitle' => 'Menunggu tender / PO PI',
                'tone' => 'neutral',
            ],
        ];

        $drilldown = $this->buildDrilldown($drilldownKey, $runningPrs, $criticalMaterials, $activeMrSr, $openClarifications, $piPrs);

        $maxStageCount = max(1, (int) collect(array_keys(PlanningPurchaseRequisition::STAGE_LABELS))
            ->map(fn (int $s): int => $commodityPrs->where('current_stage', $s)->count())
            ->max());

        $stages = [];
        foreach (PlanningPurchaseRequisition::STAGE_LABELS as $stageNo => $label) {
            $count = $commodityPrs->where('current_stage', $stageNo)->count();
            $stages[] = [
                'stage' => $stageNo,
                'label' => $label,
                'count' => $count,
                'width_percent' => $count > 0 ? max(8, (int) round(($count / $maxStageCount) * 100)) : 0,
            ];
        }

        $nearestDepletedMaterials = $commodityMaterials
            ->filter(fn (PlanningMaterial $m): bool => $m->stockLevel() !== 'green')
            ->sortBy(fn (PlanningMaterial $m): float => (float) $m->rop > 0 ? ((float) $m->boh / (float) $m->rop) : 999.0)
            ->take(6)
            ->map(function (PlanningMaterial $m): array {
                $ratio = (float) $m->rop > 0 ? min(100, max(4, (int) round(((float) $m->boh / (float) $m->rop) * 100))) : 100;
                $bohDate = $m->estimatedDepletionDateBoh()?->translatedFormat('d M Y') ?? '-';
                $boohDate = $m->estimatedDepletionDateBooh()?->translatedFormat('d M Y') ?? '-';

                return [
                    'material_code' => $m->material_code,
                    'name' => $m->name,
                    'level' => $m->stockLevel(),
                    'status_label' => $m->stockLevelLabel(),
                    'ratio_percent' => $ratio,
                    'summary' => 'BOH '.number_format((float) $m->boh, 0, ',', '.')." {$m->uom} · Habis BOH: {$bohDate} · BOOH: {$boohDate}",
                ];
            })
            ->values()
            ->all();

        $drafters = User::query()
            ->where('is_active', true)
            ->role(PortalAccessService::ROLE_DRAFTER_NON_SP)
            ->orderBy('name')
            ->get();

        $picWorkloads = $drafters->map(function (User $drafter) use ($allPrs, $hasMatTable): array {
            $picPrs = $allPrs->where('pic_user_id', $drafter->id);
            $commodityNames = $hasMatTable
                ? PlanningMaterial::query()
                    ->where('pic_user_id', $drafter->id)
                    ->pluck('commodity_group')
                    ->map(fn (mixed $c): string => $c instanceof PlanningCommodityGroup ? $c->shortLabel() : (PlanningCommodityGroup::tryFrom((string) $c)?->shortLabel() ?? (string) $c))
                    ->unique()
                    ->implode(', ')
                : '';

            return [
                'name' => $drafter->name,
                'commodities' => $commodityNames !== '' ? $commodityNames : 'Drafter Non-SP & Jasa',
                'draft_count' => $picPrs->whereIn('current_stage', [1, 2])->count(),
                'review_count' => $picPrs->whereIn('current_stage', [3, 4, 5])->count(),
                'clarification_count' => $picPrs->where('current_stage', 6)->count(),
            ];
        })->values()->all();

        $recentClarificationLetters = $hasLettersTable
            ? DB::table('planning_clarification_letters')
                ->orderByDesc('letter_date')
                ->orderByDesc('id')
                ->limit(6)
                ->get()
                ->map(fn (object $row): array => [
                    'sender' => (string) ($row->sender ?? 'VP PP&P'),
                    'recipient' => (string) ($row->recipient ?? '-'),
                    'subject' => (string) ($row->subject ?? '-'),
                    'letter_date' => (string) ($row->letter_date ?? '-'),
                    'pr_number' => (string) ($row->pr_number ?? '-'),
                ])
                ->all()
            : [];

        return [
            'currentUser' => $user,
            'roleSummary' => $user?->getRoleNames()->implode(', ') ?: '-',
            'myTasks' => $this->buildMyTasks($user, $allPrs, $activeMrSr, $openClarifications),
            'commodities' => $commodities,
            'kpis' => $kpis,
            'drilldown' => $drilldown,
            'stages' => $stages,
            'nearestDepletedMaterials' => $nearestDepletedMaterials,
            'picWorkloads' => $picWorkloads,
            'nextRoutineSrPic' => $this->mrSrService->resolveNextRoutineSrDrafter()?->name,
            'recentClarificationLetters' => $recentClarificationLetters,
        ];
    }

    /**
     * @param  Collection<int, PlanningPurchaseRequisition>  $allPrs
     * @param  Collection<int, PlanningMrSrRequest>  $activeMrSr
     * @param  Collection<int, object>  $openClarifications
     * @return list<array{tag: string, title: string, subtitle: string, url: string}>
     */
    protected function buildMyTasks(
        ?User $user,
        $allPrs,
        $activeMrSr,
        $openClarifications,
    ): array {
        if (! $user instanceof User) {
            return [];
        }

        $tasks = [];
        $prBaseUrl = url('/perencanaan-non-sp/planning-purchase-requisitions');

        if ($user->hasAnyRole([PortalAccessService::ROLE_VP_PPP, PortalAccessService::ROLE_DEVELOPER])) {
            foreach ($allPrs->where('current_stage', 5)->where('is_on_hold', false) as $pr) {
                $code = $pr->pr_number ?: ('DRAFT-'.$pr->id);
                $tasks[] = [
                    'tag' => 'Tahap 5 · Menunggu Rilis VP PP&P',
                    'title' => "{$code} · {$pr->title}",
                    'subtitle' => 'OE Rp '.number_format((float) $pr->total_oe_idr, 0, ',', '.')." · Jalur {$pr->procurement_channel}",
                    'url' => "{$prBaseUrl}/{$pr->id}",
                ];
            }
        }

        if ($user->hasAnyRole([PortalAccessService::ROLE_AVP_NON_SP, PortalAccessService::ROLE_DEVELOPER])) {
            foreach ($allPrs->where('current_stage', 4)->where('is_on_hold', false) as $pr) {
                $code = $pr->pr_number ?: ('DRAFT-'.$pr->id);
                $tasks[] = [
                    'tag' => 'Tahap 4 · Persetujuan AVP',
                    'title' => "{$code} · {$pr->title}",
                    'subtitle' => 'PIC: '.($pr->pic?->name ?? '-').' · OE Rp '.number_format((float) $pr->total_oe_idr, 0, ',', '.'),
                    'url' => "{$prBaseUrl}/{$pr->id}",
                ];
            }
        }

        if ($user->hasAnyRole([PortalAccessService::ROLE_REVIEWER_NON_SP, PortalAccessService::ROLE_DEVELOPER])) {
            foreach ($allPrs->where('current_stage', 3)->where('is_on_hold', false) as $pr) {
                $code = $pr->pr_number ?: ('DRAFT-'.$pr->id);
                $tasks[] = [
                    'tag' => 'Tahap 3 · Menunggu Review',
                    'title' => "{$code} · {$pr->title}",
                    'subtitle' => 'PIC: '.($pr->pic?->name ?? '-'),
                    'url' => "{$prBaseUrl}/{$pr->id}",
                ];
            }
        }

        if ($user->hasAnyRole([PortalAccessService::ROLE_DRAFTER_NON_SP])) {
            foreach ($allPrs->where('pic_user_id', $user->id)->whereIn('current_stage', [1, 2]) as $pr) {
                $code = $pr->pr_number ?: 'Pra-PR SAP';
                $tasks[] = [
                    'tag' => 'Draft PR & OE',
                    'title' => "{$code} · {$pr->title}",
                    'subtitle' => $pr->hasUnfilledSapPlaceholders() ? 'Teks PR masih memuat [ISI]' : 'Siap dilengkapi & diajukan ke Review',
                    'url' => "{$prBaseUrl}/{$pr->id}/edit",
                ];
            }

            foreach ($activeMrSr->where('pic_user_id', $user->id)->where('status', 'IN PROGRESS') as $mrSr) {
                $tasks[] = [
                    'tag' => "MR/SR Masuk · {$mrSr->request_type}",
                    'title' => "{$mrSr->no_mr_sr} · {$mrSr->title}",
                    'subtitle' => 'Diterima PPBJ: '.($mrSr->received_at_ppbj?->format('d/m/Y') ?? '-'),
                    'url' => url('/perencanaan-non-sp/planning-mr-sr-requests/'.$mrSr->id.'/edit'),
                ];
            }
        }

        if ($user->hasAnyRole([PortalAccessService::ROLE_ADMIN_SURAT])) {
            foreach ($openClarifications->whereIn('current_step', [1, 3, 9]) as $cl) {
                $tasks[] = [
                    'tag' => 'Klarifikasi User · Admin Surat',
                    'title' => ($cl->reference_no ?? ('KL-'.$cl->id)).' · '.$cl->subject,
                    'subtitle' => 'Langkah '.$cl->current_step.' menunggu tindak lanjut surat/email',
                    'url' => url('/perencanaan-non-sp/planning-clarifications/'.$cl->id.'/edit'),
                ];
            }
        }

        return array_slice($tasks, 0, 9);
    }

    /**
     * @param  Collection<int, PlanningPurchaseRequisition>  $runningPrs
     * @param  Collection<int, PlanningMaterial>  $criticalMaterials
     * @param  Collection<int, PlanningMrSrRequest>  $activeMrSr
     * @param  Collection<int, object>  $openClarifications
     * @param  Collection<int, PlanningPurchaseRequisition>  $piPrs
     * @return ?array{title: string, rows: list<array{code: string, title: string, meta: string, badge: string}>}
     */
    protected function buildDrilldown(
        ?string $key,
        $runningPrs,
        $criticalMaterials,
        $activeMrSr,
        $openClarifications,
        $piPrs,
    ): ?array {
        if ($key === null || $key === '') {
            return null;
        }

        return match ($key) {
            'pr_berjalan' => [
                'title' => 'Rincian PR Berjalan (Tahap 1–7)',
                'rows' => $runningPrs->map(fn (PlanningPurchaseRequisition $pr): array => [
                    'code' => $pr->pr_number ?: ('DRAFT-'.$pr->id),
                    'title' => $pr->title,
                    'meta' => 'PIC: '.($pr->pic?->name ?? '-').' · OE Rp '.number_format((float) $pr->total_oe_idr, 0, ',', '.'),
                    'badge' => $pr->stageLabel(),
                ])->values()->all(),
            ],
            'stok_perlu_pr' => [
                'title' => 'Material Perlu Pembuatan PR Baru (BOH + BOO < ROP)',
                'rows' => $criticalMaterials->map(fn (PlanningMaterial $m): array => [
                    'code' => $m->material_code,
                    'title' => $m->name,
                    'meta' => 'BOOH '.number_format($m->booh(), 0, ',', '.').' vs ROP '.number_format((float) $m->rop, 0, ',', '.')." {$m->uom}",
                    'badge' => 'Perlu PR Baru',
                ])->values()->all(),
            ],
            'mr_sr_aktif' => [
                'title' => 'Permohonan MR / SR Aktif',
                'rows' => $activeMrSr->map(fn (PlanningMrSrRequest $r): array => [
                    'code' => $r->no_mr_sr,
                    'title' => $r->title,
                    'meta' => "Jenis: {$r->request_type} · PIC: ".($r->pic?->name ?? '-'),
                    'badge' => $r->status,
                ])->values()->all(),
            ],
            'klarifikasi_terbuka' => [
                'title' => 'Klarifikasi User yang Sedang Berjalan',
                'rows' => $openClarifications->map(fn (object $c): array => [
                    'code' => (string) ($c->reference_no ?? ('KL-'.$c->id)),
                    'title' => (string) $c->subject,
                    'meta' => 'PR: '.($c->pr_number ?: '-').' · Langkah '.$c->current_step.'/9',
                    'badge' => (string) ($c->status ?? 'Aktif'),
                ])->values()->all(),
            ],
            'pr_ke_pi' => [
                'title' => 'Daftar PR Sentralisasi ke Pupuk Indonesia (PI)',
                'rows' => $piPrs->map(fn (PlanningPurchaseRequisition $pr): array => [
                    'code' => $pr->pr_number ?: ('DRAFT-'.$pr->id),
                    'title' => $pr->title,
                    'meta' => 'PIC: '.($pr->pic?->name ?? '-').' · OE Rp '.number_format((float) $pr->total_oe_idr, 0, ',', '.'),
                    'badge' => $pr->status,
                ])->values()->all(),
            ],
            default => null,
        };
    }
}
