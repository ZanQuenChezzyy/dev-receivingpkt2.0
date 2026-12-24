<x-filament-panels::page>
    <div class="space-y-5">
        {{-- 1. Bento Header 8+4 (Identik dengan Receiving & Perencanaan Non-SP) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <div class="lg:col-span-8">
                <div class="pkt-bento-card pkt-bento-welcome relative h-full rounded-[24px] overflow-hidden p-4 sm:p-5 flex flex-col gap-4">
                    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.08),transparent_48%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.09),transparent_48%)] dark:bg-[radial-gradient(circle_at_0%_0%,rgba(0,84,166,0.20),transparent_52%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.16),transparent_50%)]"></div>
                    <div class="pointer-events-none absolute -top-10 -right-10 w-48 h-48 select-none overflow-hidden">
                        <img src="{{ asset('images/pattern/pkt-pattern-dark.png') }}" alt="" class="w-full h-full object-contain dark:hidden opacity-[0.065]" />
                        <img src="{{ asset('images/pattern/pkt-pattern-white.png') }}" alt="" class="w-full h-full object-contain hidden dark:block opacity-[0.055]" />
                    </div>

                    {{-- Row 1: Sapaan & Cuaca Bontang --}}
                    <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div class="flex flex-col min-w-0 gap-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                                    Perencanaan Sparepart &bull; Departemen PP&amp;P
                                </span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#F47920]/12 text-[#F47920] dark:text-orange-300 border border-[#F47920]/25">
                                    {{ $roleSummary }}
                                </span>
                            </div>

                            <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#10141A] dark:text-white leading-snug">
                                {{ $greeting ?? 'Selamat Datang' }}, {{ $currentUser?->name ?? 'Pengguna' }}
                            </h2>

                            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                                Ringkasan eksekutif Ramon D3: Balansitas Sparepart, SLA PR, Pelayanan Material, Investasi Rutin RKAP {{ $fiscalYear }}, serta progres ROL &amp; MMM.
                            </p>
                        </div>

                        @include('filament.components.bontang-weather-pill')
                    </div>

                    {{-- Row 2: Tugas Saya --}}
                    <div class="relative z-10 flex flex-col gap-2.5 pt-1 border-t border-black/[0.05] dark:border-white/[0.06] flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">
                                Antrean Prioritas Unit
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] tabular-nums">
                                {{ count($myTasks) }} fokus kerja
                            </span>
                        </div>

                        @if (empty($myTasks))
                            <div class="pkt-glass-subcard rounded-2xl px-4 py-3 text-xs text-slate-500 dark:text-slate-400">
                                Tidak ada antrean prioritas yang tertahan saat ini.
                            </div>
                        @else
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                                @foreach ($myTasks as $task)
                                    <a href="{{ $task['url'] }}" wire:navigate class="pkt-glass-subcard group flex flex-col justify-between p-3 rounded-2xl hover:border-[#F47920]/60 hover:-translate-y-0.5 transition-all duration-200">
                                        <div>
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wider text-[#F47920] truncate">{{ $task['tag'] }}</span>
                                                <x-heroicon-m-arrow-right class="w-3.5 h-3.5 text-slate-400 group-hover:text-[#F47920] group-hover:translate-x-0.5 transition-all shrink-0" />
                                            </div>
                                            <strong class="text-xs sm:text-sm font-bold text-[#10141A] dark:text-white block mt-1 leading-snug">{{ $task['title'] }}</strong>
                                        </div>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 block mt-1.5 truncate">{{ $task['subtitle'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Row 3: 3 Pintasan Cepat --}}
                    <div class="relative z-10 mt-auto pt-3 border-t border-black/[0.06] dark:border-white/[0.08] flex flex-col gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">Pintasan Cepat</span>
                            <button type="button" x-on:click="$dispatch('open-left-rail-settings')" class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-500 hover:text-[#F47920] dark:text-slate-400 transition-colors cursor-pointer">
                                <x-heroicon-m-adjustments-horizontal class="w-3.5 h-3.5" />
                                Atur Pintasan
                            </button>
                        </div>

                        @if (! empty($shortcuts))
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                @foreach ($shortcuts as $item)
                                    <a href="{{ $item['url'] }}" wire:navigate class="pkt-bento-shortcut pkt-glass-subcard group flex items-center gap-2.5 p-2.5 rounded-2xl hover:border-[#F47920]/45 transition-all duration-200">
                                        <span class="w-8 h-8 rounded-xl bg-[#0054A6]/10 dark:bg-[#83A2DB]/15 text-[#0054A6] dark:text-[#93C5FD] group-hover:bg-[#F47920] group-hover:text-white inline-flex items-center justify-center shrink-0 transition-colors duration-200">
                                            <x-filament::icon :icon="$item['icon']" class="w-4 h-4" />
                                        </span>
                                        <div class="flex flex-col min-w-0 flex-1 leading-tight">
                                            <span class="text-xs font-bold text-[#10141A] dark:text-white truncate group-hover:text-[#F47920] transition-colors">{{ $item['label'] }}</span>
                                            <span class="text-[10px] text-slate-500 dark:text-slate-400 truncate mt-0.5">{{ $item['group'] ?? 'Pintasan' }}</span>
                                        </div>
                                        <x-heroicon-m-chevron-right class="w-3.5 h-3.5 text-slate-300 dark:text-slate-600 group-hover:text-[#F47920] shrink-0" />
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="lg:col-span-4 h-full [&>div]:h-full">
                @livewire(\App\Filament\Widgets\DashboardCalendarClockWidget::class, [
                    'showPeriodBadge' => false,
                    'unitScope' => \App\Models\CalendarNote::UNIT_PERENCANAAN_SPAREPART,
                ])
            </div>
        </div>

        {{-- 2. Bar Filter Periode Ramon D3 & ROL --}}
        <div class="pkt-bento-card rounded-[20px] p-3.5 sm:px-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24] flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-xs">
                <span class="w-2 h-2 rounded-full bg-[#0054A6]"></span>
                <span class="font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Referensi Ramon D3:</span>
                <span class="font-extrabold text-[#10141A] dark:text-white">{{ $activeRamon?->label ?? 'Belum ada snapshot' }}</span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($rolPeriods->isNotEmpty())
                    <select wire:model.live="selectedRolPeriodId" class="rounded-full text-xs font-semibold px-3 py-1.5 border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-white/[0.06] text-slate-700 dark:text-slate-100">
                        @foreach ($rolPeriods as $p)
                            <option value="{{ $p->id }}">ROL: {{ $p->name }}</option>
                        @endforeach
                    </select>
                @endif

                <div class="flex gap-1">
                    @foreach (['all' => 'Semua', 'Pabrik' => 'Pabrik', 'Non-Pabrik' => 'Non-Pabrik'] as $catKey => $catLabel)
                        <button type="button" wire:click="setInvestmentCategory('{{ $catKey }}')"
                            class="px-3 py-1 rounded-full text-xs font-semibold border transition cursor-pointer {{ $investmentCategory === $catKey ? 'bg-[#F47920] text-white border-[#F47920]' : 'bg-slate-50 dark:bg-white/[0.04] text-slate-600 dark:text-slate-300 border-black/[0.07] dark:border-white/[0.09]' }}">
                            {{ $catLabel }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 3. Empat Kartu KPI Eksekutif Ramon D3 --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            {{-- Balansitas Sparepart --}}
            <div class="pkt-bento-card rounded-[24px] p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24] flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#0054A6] dark:text-[#93C5FD]">Balansitas Sparepart</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#0054A6]/10 text-[#0054A6] dark:text-[#93C5FD]">
                        {{ number_format((float) ($activeRamon?->balance_realization_pct ?? 0), 0) }}%
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#10141A] dark:text-white tabular-nums">
                        Rp {{ number_format((float) ($activeRamon?->balance_actual_billion ?? 0), 0, ',', '.') }} M
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        Target: Rp {{ number_format((float) ($activeRamon?->balance_target_billion ?? 917), 0, ',', '.') }} M &bull; D1: Rp {{ number_format((float) ($activeRamon?->balance_d1_target_billion ?? 800), 0, ',', '.') }} M
                    </p>
                </div>
                <div class="mt-3 pt-3 border-t border-slate-100 dark:border-white/[0.06] flex items-center justify-between text-[11px] font-semibold tabular-nums">
                    <span class="text-emerald-600 dark:text-emerald-400">Turun: Rp {{ number_format((float) ($activeRamon?->balance_decrease_billion ?? 0), 0, ',', '.') }} M</span>
                    <span class="text-amber-600 dark:text-amber-400">Tambah: Rp {{ number_format((float) ($activeRamon?->balance_increase_billion ?? 0), 0, ',', '.') }} M</span>
                </div>
            </div>

            {{-- SLA Penerbitan PR --}}
            <div class="pkt-bento-card rounded-[24px] p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24] flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#F47920]">SLA Penerbitan PR</span>
                    @php($slaOk = ($activeRamon?->pr_lead_time_avg_days ?? 0) <= ($activeRamon?->pr_sla_target_days ?? 7))
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $slaOk ? 'bg-emerald-500/12 text-emerald-600 dark:text-emerald-400' : 'bg-rose-500/12 text-rose-600 dark:text-rose-400' }}">
                        {{ $slaOk ? 'Memenuhi SLA' : 'Di Atas SLA' }}
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#10141A] dark:text-white tabular-nums">
                        {{ number_format((float) ($activeRamon?->pr_lead_time_avg_days ?? 0), 1, ',', '.') }} <span class="text-base font-bold text-slate-400">Hari</span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        Rata-rata lead time vs Target SLA {{ number_format((float) ($activeRamon?->pr_sla_target_days ?? 7), 0) }} hari kerja
                    </p>
                </div>
                <div class="mt-3 h-2 w-full rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                    @php($slaRatio = ($activeRamon?->pr_sla_target_days ?? 7) > 0 ? min(100, (($activeRamon?->pr_lead_time_avg_days ?? 0) / ($activeRamon?->pr_sla_target_days ?? 7)) * 100) : 0)
                    <div class="h-full rounded-full {{ $slaOk ? 'bg-emerald-500' : 'bg-rose-500' }}" style="width: {{ $slaRatio }}%"></div>
                </div>
            </div>

            {{-- Pelayanan Material --}}
            <div class="pkt-bento-card rounded-[24px] p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24] flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-[0.12em] text-emerald-600 dark:text-emerald-400">Pelayanan Material</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-300">
                        Target {{ number_format((float) ($activeRamon?->material_service_target_pct ?? 90), 0) }}%
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#10141A] dark:text-white tabular-nums">
                        {{ number_format((float) ($activeRamon?->material_service_monthly_pct ?? 0), 2, ',', '.') }}%
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        Capaian bulanan &bull; YTD {{ number_format((float) ($activeRamon?->material_service_ytd_pct ?? 0), 2, ',', '.') }}%
                    </p>
                </div>
                <div class="mt-3 h-2 w-full rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                    <div class="h-full rounded-full bg-gradient-to-r from-[#0054A6] to-emerald-500" style="width: {{ min(100, (float) ($activeRamon?->material_service_monthly_pct ?? 0)) }}%"></div>
                </div>
            </div>

            {{-- Realisasi Investasi Rutin RKAP 2026 (Live DB) --}}
            <div class="pkt-bento-card rounded-[24px] p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24] flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#0054A6] dark:text-[#93C5FD]">Investasi Rutin {{ $fiscalYear }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#F47920]/12 text-[#F47920] tabular-nums">
                        {{ number_format($investment['total_items'], 0, ',', '.') }} Item
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[#10141A] dark:text-white tabular-nums">
                        Rp {{ number_format($investment['total_rkap'] / 1_000_000_000, 1, ',', '.') }} M
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                        Carry Over {{ $investment['carryover_count'] }} &bull; Baru {{ $investment['baru_count'] }}
                    </p>
                </div>
                <div class="mt-3 pt-3 border-t border-slate-100 dark:border-white/[0.06] flex items-center justify-between text-[11px] font-semibold tabular-nums">
                    <span class="text-[#0054A6] dark:text-[#93C5FD]">Real: {{ number_format($investment['realization_pct'], 1, ',', '.') }}%</span>
                    <span class="text-[#F47920]">Prog: {{ number_format($investment['prognosa_pct'], 1, ',', '.') }}%</span>
                </div>
            </div>
        </div>

        {{-- 4. Blok Analitik Investasi Rutin RKAP 2026 (Ramon Slide 14–16) --}}
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            {{-- Grafik Bulanan Target RKAP vs Realisasi Kumulatif --}}
            <div class="xl:col-span-7 pkt-bento-card rounded-[24px] p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24]">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB] block">Realisasi RKAP {{ $fiscalYear }}</span>
                        <h3 class="text-base font-extrabold text-[#10141A] dark:text-white">Kurva Kumulatif Target vs Realisasi (Rp Miliar)</h3>
                    </div>
                    <div class="flex items-center gap-3 text-[11px] font-semibold">
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#0054A6]/35 dark:bg-[#60A5FA]/40"></span> Target RKAP</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#F47920]"></span> Realisasi</span>
                    </div>
                </div>

                <div class="grid grid-cols-12 gap-1.5 items-end h-52 pt-4">
                    @php($maxB = max(1.0, (float) ($investment['monthly_max_billion'] ?? 1)))
                    @foreach ($investment['monthly_series'] as $pt)
                        @php($tH = min(100, max(2, round(($pt['target_billion'] / $maxB) * 100))))
                        @php($rH = min(100, max($pt['real_billion'] > 0 ? 3 : 0, round(($pt['real_billion'] / $maxB) * 100))))
                        <div class="flex flex-col items-center h-full justify-end group" title="{{ $pt['month'] }} — Target: Rp {{ number_format($pt['target_billion'], 1, ',', '.') }} M | Realisasi: Rp {{ number_format($pt['real_billion'], 1, ',', '.') }} M">
                            <div class="w-full flex items-end justify-center gap-0.5 flex-1">
                                <div class="w-2.5 sm:w-3 rounded-t bg-[#0054A6]/30 dark:bg-[#60A5FA]/35 transition-all group-hover:bg-[#0054A6]/60" style="height: {{ $tH }}%"></div>
                                <div class="w-2.5 sm:w-3 rounded-t bg-[#F47920] transition-all group-hover:opacity-85" style="height: {{ $rH }}%"></div>
                            </div>
                            <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400 mt-1.5">{{ $pt['month'] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 dark:border-white/[0.06] grid grid-cols-3 gap-3 text-center">
                    <div>
                        <span class="text-[10.5px] uppercase text-slate-400 font-semibold block">Total PO</span>
                        <span class="text-sm font-extrabold tabular-nums text-[#10141A] dark:text-white">Rp {{ number_format($investment['total_po'] / 1_000_000_000, 1, ',', '.') }} M</span>
                    </div>
                    <div>
                        <span class="text-[10.5px] uppercase text-slate-400 font-semibold block">Realisasi</span>
                        <span class="text-sm font-extrabold tabular-nums text-[#0054A6] dark:text-[#93C5FD]">Rp {{ number_format($investment['total_realization'] / 1_000_000_000, 1, ',', '.') }} M</span>
                    </div>
                    <div>
                        <span class="text-[10.5px] uppercase text-slate-400 font-semibold block">Prognosa</span>
                        <span class="text-sm font-extrabold tabular-nums text-[#F47920]">Rp {{ number_format($investment['total_prognosa'] / 1_000_000_000, 1, ',', '.') }} M</span>
                    </div>
                </div>
            </div>

            {{-- Funnel 7 Tahap Progress Pengadaan --}}
            <div class="xl:col-span-5 pkt-bento-card rounded-[24px] p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24]">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#F47920] block">Progress Pengadaan</span>
                        <h3 class="text-base font-extrabold text-[#10141A] dark:text-white">Distribusi per Tahap</h3>
                    </div>
                    <a href="{{ \App\Filament\PlanningSparepart\Pages\InvestmentRecapPage::getUrl() }}" wire:navigate class="text-xs font-bold text-[#0054A6] dark:text-[#93C5FD] hover:underline">Lihat Rekap →</a>
                </div>

                <div class="space-y-3">
                    @foreach ($investment['stages'] as $stage)
                        <a href="{{ \App\Filament\PlanningSparepart\Resources\InvestmentItems\InvestmentItemResource::getUrl('index', ['tableFilters' => ['status_internal' => ['value' => $stage['label']]]]) }}" wire:navigate class="block group">
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-semibold text-[#10141A] dark:text-slate-100 group-hover:text-[#F47920] transition-colors truncate pr-2">{{ $stage['label'] }}</span>
                                <span class="tabular-nums font-bold text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $stage['count'] }} item • {{ number_format($stage['rkap_billion'], 1, ',', '.') }} M</span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-[#0054A6] to-[#F47920]" style="width: {{ min(100, $stage['pct']) }}%"></div>
                            </div>
                        </a>
                    @endforeach
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 dark:border-white/[0.06] flex items-center justify-between text-xs font-semibold">
                    <span class="text-amber-600 dark:text-amber-400">PI: {{ $investment['pi_count'] }} item</span>
                    <span class="text-emerald-600 dark:text-emerald-400">PKT: {{ $investment['pkt_count'] }} item</span>
                </div>
            </div>
        </div>

        {{-- Tabel Ringkas 9 UKPA --}}
        @if (! empty($investment['ukpas']))
            <div class="pkt-bento-card rounded-[24px] p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24]">
                <h3 class="text-base font-extrabold text-[#10141A] dark:text-white mb-3">Ringkasan Investasi Rutin per UKPA</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-white/10 text-[10.5px] uppercase text-slate-500 dark:text-slate-400">
                                <th class="text-left py-2 pr-3">UKPA</th>
                                <th class="text-right py-2 px-2">Item</th>
                                <th class="text-right py-2 px-2">PI / PKT</th>
                                <th class="text-right py-2 px-2">RKAP (Rp M)</th>
                                <th class="text-right py-2 px-2">GRS/SA</th>
                                <th class="py-2 pl-3 w-40">Penyelesaian</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                            @foreach ($investment['ukpas'] as $u)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-white/[0.03]">
                                    <td class="py-2 pr-3 font-bold text-[#10141A] dark:text-white whitespace-nowrap">
                                        <a href="{{ \App\Filament\PlanningSparepart\Resources\InvestmentItems\InvestmentItemResource::getUrl('index', ['tableFilters' => ['ukpa' => ['value' => $u['ukpa']]]]) }}" wire:navigate class="hover:text-[#F47920]">
                                            {{ $u['ukpa'] }}
                                        </a>
                                    </td>
                                    <td class="py-2 px-2 text-right tabular-nums font-bold">{{ $u['total'] }}</td>
                                    <td class="py-2 px-2 text-right tabular-nums text-slate-500">{{ $u['pi'] }} / {{ $u['pkt'] }}</td>
                                    <td class="py-2 px-2 text-right tabular-nums font-semibold">{{ number_format($u['rkap_billion'], 2, ',', '.') }}</td>
                                    <td class="py-2 px-2 text-right tabular-nums text-emerald-600 dark:text-emerald-400 font-bold">{{ $u['grs_sa'] }}</td>
                                    <td class="py-2 pl-3">
                                        <div class="flex items-center gap-2">
                                            <div class="h-2 flex-1 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                                                <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, $u['completion_pct']) }}%"></div>
                                            </div>
                                            <span class="text-[10.5px] font-bold tabular-nums w-9 text-right">{{ number_format($u['completion_pct'], 0) }}%</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- 5. Blok Operasional ROL Mingguan, MMM & Progress PIC --}}
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            <div class="xl:col-span-6 pkt-bento-card rounded-[24px] p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24]">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#F47920] block">Progress PIC Mingguan</span>
                        <h3 class="text-base font-extrabold text-[#10141A] dark:text-white">
                            {{ $rol['pic_latest_label'] ?: 'Belum Ada Data PIC' }}
                        </h3>
                    </div>
                    <a href="{{ \App\Filament\PlanningSparepart\Pages\PicProgressPage::getUrl() }}" wire:navigate class="text-xs font-bold text-[#0054A6] dark:text-[#93C5FD] hover:underline">Matriks Lengkap →</a>
                </div>

                <div class="space-y-3">
                    @forelse ($rol['pic_rows'] as $pic)
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-bold text-[#10141A] dark:text-white">{{ $pic['pic'] }} <span class="text-[10.5px] font-normal text-slate-400">(Rutin {{ $pic['rutin'] }} • TA {{ $pic['ta_p4'] }})</span></span>
                                <span class="tabular-nums font-bold {{ $pic['shortfall'] > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                    {{ $pic['realisasi'] }} / {{ $pic['target'] }}
                                    @if ($pic['shortfall'] > 0)
                                        <span class="text-[10px]">(-{{ $pic['shortfall'] }})</span>
                                    @endif
                                </span>
                            </div>
                            <div class="h-2.5 w-full rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                                <div class="h-full rounded-full {{ $pic['shortfall'] > 0 ? 'bg-[#F47920]' : 'bg-emerald-500' }}" style="width: {{ min(100, $pic['pct']) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada data progress PIC.</p>
                    @endforelse
                </div>

                @if ($rol['pic_sisa_rol'] > 0)
                    <div class="mt-4 pt-3 border-t border-slate-100 dark:border-white/[0.06] flex items-center justify-between text-xs">
                        <span class="text-slate-500 dark:text-slate-400">Sisa Antrean ROL Periode Tersebut</span>
                        <span class="font-extrabold text-[#F47920] tabular-nums">{{ number_format($rol['pic_sisa_rol'], 0, ',', '.') }} Item</span>
                    </div>
                @endif
            </div>

            <div class="xl:col-span-6 pkt-bento-card rounded-[24px] p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24]">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB] block">ROL &amp; MMM Aktif</span>
                        <h3 class="text-base font-extrabold text-[#10141A] dark:text-white">{{ $activeRolPeriod?->name ?? '-' }}</h3>
                    </div>
                    <a href="{{ \App\Filament\PlanningSparepart\Resources\RolItems\RolItemResource::getUrl('index') }}" wire:navigate class="text-xs font-bold text-[#F47920] hover:underline">Buka ROL →</a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mb-4">
                    <div class="pkt-glass-subcard rounded-2xl p-3">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Total ROL</span>
                        <strong class="text-lg font-extrabold tabular-nums text-[#10141A] dark:text-white">{{ number_format($rol['total_rol'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="pkt-glass-subcard rounded-2xl p-3">
                        <span class="text-[10px] font-bold uppercase text-rose-500 block">Critical YES</span>
                        <strong class="text-lg font-extrabold tabular-nums text-rose-600 dark:text-rose-400">{{ number_format($rol['critical_count'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="pkt-glass-subcard rounded-2xl p-3">
                        <span class="text-[10px] font-bold uppercase text-amber-500 block">TA / Rutin</span>
                        <strong class="text-sm font-extrabold tabular-nums text-[#10141A] dark:text-white">{{ number_format($rol['ta_count'], 0, ',', '.') }} / {{ number_format($rol['rutin_count'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="pkt-glass-subcard rounded-2xl p-3">
                        <span class="text-[10px] font-bold uppercase text-emerald-600 block">Sudah PR</span>
                        <strong class="text-lg font-extrabold tabular-nums text-emerald-600 dark:text-emerald-400">{{ number_format($rol['created_pr_count'], 0, ',', '.') }}</strong>
                    </div>
                </div>

                <div class="grid grid-cols-6 gap-2 mb-4">
                    @foreach ($rol['priorities'] as $prio)
                        <div class="rounded-xl p-2 text-center bg-slate-50 dark:bg-white/[0.04] border border-black/[0.05] dark:border-white/[0.07]">
                            <span class="text-[10px] font-bold text-slate-400 block">{{ $prio['label'] }}</span>
                            <span class="text-sm font-extrabold tabular-nums text-[#10141A] dark:text-white">{{ number_format($prio['count'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-3 gap-2.5 text-xs pt-3 border-t border-slate-100 dark:border-white/[0.06]">
                    <div>
                        <span class="text-slate-400 block text-[10.5px]">MMM Urgent</span>
                        <strong class="text-rose-600 dark:text-rose-400 font-extrabold tabular-nums">{{ number_format($rol['mmm_urgent'], 0, ',', '.') }} / {{ number_format($rol['mmm_total'], 0, ',', '.') }}</strong>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10.5px]">Asset ABC-D Bebas</span>
                        <strong class="text-emerald-600 dark:text-emerald-400 font-extrabold tabular-nums">{{ number_format($rol['asset_unused'], 0, ',', '.') }} / {{ number_format($rol['asset_total'], 0, ',', '.') }}</strong>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10.5px]">Rotor (ORDER)</span>
                        <strong class="text-[#0054A6] dark:text-[#93C5FD] font-extrabold tabular-nums">{{ number_format($rol['rotor_order'], 0, ',', '.') }} / {{ number_format($rol['rotor_total'], 0, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
        </div>

        {{-- 6. Blok Kesehatan Inventori Sparepart (Live 6 SLoc + SHP + Kataloging Ramon D3) --}}
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            <div class="xl:col-span-7 pkt-bento-card rounded-[24px] p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24]">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB] block">Data Langsung Gudang 6 SLoc</span>
                        <h3 class="text-base font-extrabold text-[#10141A] dark:text-white">Nilai Inventori ABC — V1 vs PD</h3>
                    </div>
                    <span class="text-xs font-extrabold text-[#F47920] tabular-nums">
                        Total: {{ number_format($inventory['grand_items'], 0, ',', '.') }} item • Rp {{ number_format($inventory['grand_value'] / 1_000_000_000, 1, ',', '.') }} M
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="pkt-glass-subcard rounded-2xl p-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-extrabold text-[#0054A6] dark:text-[#93C5FD]">MRP Type: V1</span>
                            <span class="text-xs font-bold tabular-nums">{{ number_format($inventory['v1_items'], 0, ',', '.') }} item • Rp {{ number_format($inventory['v1_value'] / 1_000_000_000, 1, ',', '.') }} M</span>
                        </div>
                        <table class="w-full text-xs">
                            <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                                @foreach ($inventory['v1'] as $row)
                                    <tr>
                                        <td class="py-1.5 font-bold">{{ $row['abc'] }}</td>
                                        <td class="py-1.5 text-right tabular-nums text-slate-500">{{ number_format($row['items'], 0, ',', '.') }} item</td>
                                        <td class="py-1.5 text-right tabular-nums font-semibold">Rp {{ number_format($row['value_billion'], 1, ',', '.') }} M</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="pkt-glass-subcard rounded-2xl p-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-extrabold text-[#F47920]">MRP Type: PD</span>
                            <span class="text-xs font-bold tabular-nums">{{ number_format($inventory['pd_items'], 0, ',', '.') }} item • Rp {{ number_format($inventory['pd_value'] / 1_000_000_000, 1, ',', '.') }} M</span>
                        </div>
                        <table class="w-full text-xs">
                            <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                                @foreach ($inventory['pd'] as $row)
                                    <tr>
                                        <td class="py-1.5 font-bold">{{ $row['abc'] }}</td>
                                        <td class="py-1.5 text-right tabular-nums text-slate-500">{{ number_format($row['items'], 0, ',', '.') }} item</td>
                                        <td class="py-1.5 text-right tabular-nums font-semibold">Rp {{ number_format($row['value_billion'], 1, ',', '.') }} M</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="xl:col-span-5 pkt-bento-card rounded-[24px] p-5 border border-black/[0.06] dark:border-white/[0.08] bg-white dark:bg-[#151B24] space-y-4">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#F47920] block">Program Strategis Ramon D3</span>
                    <h3 class="text-base font-extrabold text-[#10141A] dark:text-white">SHP, Non-Stock/ND &amp; Kataloging</h3>
                </div>

                @if ($activeRamon)
                    <div class="space-y-2.5 text-xs">
                        <div>
                            <div class="flex justify-between mb-1">
                                <span class="font-semibold">Stock Holding Policy (SHP)</span>
                                <span class="font-bold tabular-nums">{{ number_format($activeRamon->shp_evaluated_items, 0, ',', '.') }} / {{ number_format($activeRamon->shp_total_items, 0, ',', '.') }} ({{ $activeRamon->shpProgressPercentage() }}%)</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                                <div class="h-full rounded-full bg-[#0054A6]" style="width: {{ min(100, $activeRamon->shpProgressPercentage()) }}%"></div>
                            </div>
                            <div class="flex justify-between text-[10.5px] text-slate-500 mt-1 tabular-nums">
                                <span>V1→PD: {{ number_format($activeRamon->shp_v1_to_pd_count, 0, ',', '.') }} (Hemat {{ number_format((float) $activeRamon->shp_v1_to_pd_saving_billion, 1, ',', '.') }} M)</span>
                                <span>Obsolete: {{ number_format($activeRamon->shp_to_obsolete_count, 0, ',', '.') }} ({{ number_format((float) $activeRamon->shp_to_obsolete_value_billion, 1, ',', '.') }} M)</span>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between mb-1">
                                <span class="font-semibold">Kataloging Harmonisasi PI</span>
                                <span class="font-bold tabular-nums">{{ $activeRamon->catalogProgressPercentage() }}% ({{ number_format($activeRamon->catalog_final_items, 0, ',', '.') }} final)</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                                <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, $activeRamon->catalogProgressPercentage()) }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between mb-1">
                                <span class="font-semibold">Pengecekan Duplikasi Material</span>
                                <span class="font-bold tabular-nums">{{ number_format($activeRamon->duplication_reviewed_items, 0, ',', '.') }} / {{ number_format($activeRamon->duplication_total_items, 0, ',', '.') }} ({{ $activeRamon->duplicationProgressPercentage() }}%)</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                                <div class="h-full rounded-full bg-[#F47920]" style="width: {{ min(100, $activeRamon->duplicationProgressPercentage()) }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 pt-3 border-t border-slate-100 dark:border-white/[0.06]">
                        <div class="pkt-glass-subcard rounded-2xl p-3">
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Turun Non-Stock</span>
                            <strong class="text-base font-extrabold text-emerald-600 dark:text-emerald-400 tabular-nums">Rp {{ number_format((float) $activeRamon->non_stock_decrease_billion, 1, ',', '.') }} M</strong>
                        </div>
                        <div class="pkt-glass-subcard rounded-2xl p-3">
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Turun ND</span>
                            <strong class="text-base font-extrabold text-[#0054A6] dark:text-[#93C5FD] tabular-nums">Rp {{ number_format((float) $activeRamon->nd_decrease_billion, 1, ',', '.') }} M</strong>
                        </div>
                    </div>
                @else
                    <p class="text-xs text-slate-500">Belum ada Snapshot Ramon D3 aktif. Tambahkan melalui menu <strong>Ramon D3</strong>.</p>
                @endif
            </div>
        </div>

        {{-- 7. Grafik Interaktif Ramon D3 (Chart.js) --}}
        @if (! empty($ramonData))
            <div class="pt-2 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#0054A6] dark:text-[#83A2DB] block">Visualisasi Interaktif Ramon D3</span>
                        <h3 class="text-base font-extrabold text-[#10141A] dark:text-white">
                            Balansitas, SLA Penerbitan PR, Kurva Investasi &amp; Realisasi PIC
                        </h3>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
                    <div class="lg:col-span-6">
                        <x-ramon.widget-card widget-key="sp_balansitas" :ramon-data="$ramonData" key-suffix="psp" />
                    </div>
                    <div class="lg:col-span-6">
                        <x-ramon.widget-card widget-key="sp_sla_pr" :ramon-data="$ramonData" key-suffix="psp" />
                    </div>
                    <div class="lg:col-span-12">
                        <x-ramon.widget-card widget-key="sp_investasi_curve" :ramon-data="$ramonData" key-suffix="psp" />
                    </div>
                    <div class="lg:col-span-6">
                        <x-ramon.widget-card widget-key="sp_rol_pic" :ramon-data="$ramonData" key-suffix="psp" />
                    </div>
                    <div class="lg:col-span-6">
                        <x-ramon.widget-card widget-key="sp_shp_kataloging" :ramon-data="$ramonData" key-suffix="psp" />
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
