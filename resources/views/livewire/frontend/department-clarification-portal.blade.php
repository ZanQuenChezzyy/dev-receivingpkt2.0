<div class="relative min-h-screen pt-28 pb-20 px-5 md:px-12 lg:px-24">
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="glass-panel rounded-3xl border border-black/[0.06] dark:border-white/10 p-6 sm:p-8 shadow-sm relative overflow-hidden">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_0%_0%,rgba(10,79,134,0.08),transparent_48%),radial-gradient(circle_at_100%_100%,rgba(244,121,32,0.09),transparent_48%)]"></div>
            <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-3 mb-2.5">
                        {!! \App\Support\UnitBrandCatalog::renderBrandMark(\App\Support\UnitBrandCatalog::UNIT_PERENCANAAN, 'sm') !!}
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-[#F47920]/12 text-[#F47920] border border-[#F47920]/25">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#F47920]"></span>
                            Layanan Unit Perencanaan &bull; Departemen PP&amp;P
                        </span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                        Klarifikasi User Departemen
                    </h1>
                    <p class="text-sm text-slate-600 dark:text-slate-300 mt-1">
                        Akun: <strong>{{ $currentUser?->name }}</strong> &middot; Unit Kerja: <strong>{{ $unitName }}</strong>
                    </p>
                </div>
                <a href="{{ route('home') }}" wire:navigate class="uiverse-outline-btn px-4 py-2.5 rounded-full text-xs font-bold text-slate-700 dark:text-slate-200">
                    &larr; Kembali ke Beranda PP&amp;P
                </a>
            </div>
        </div>

        @if (session('clarification_saved'))
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-500/30 p-4 text-sm font-semibold text-emerald-800 dark:text-emerald-200">
                {{ session('clarification_saved') }}
            </div>
        @endif

        <div class="glass-panel rounded-3xl border border-black/[0.06] dark:border-white/10 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-slate-900 dark:text-white">
                    Daftar Surat Klarifikasi untuk Bagian Anda
                </h2>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#0A4F86]/10 dark:bg-sky-500/15 text-[#0A4F86] dark:text-sky-300 tabular-nums">
                    {{ $clarifications->count() }} surat
                </span>
            </div>

            @forelse ($clarifications as $item)
                <div class="rounded-2xl bg-white/80 dark:bg-[#151B24]/85 border border-black/[0.06] dark:border-white/10 p-5 space-y-3 shadow-xs">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <span class="font-mono text-xs font-bold text-[#0A4F86] dark:text-sky-400">
                                {{ $item->reference_no ?? ('KL-'.$item->id) }}
                            </span>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white mt-0.5">
                                {{ $item->subject }}
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                PR: {{ $item->pr_number ?: '-' }} &middot; MR/SR: {{ $item->mr_sr_number ?: '-' }} &middot; Tahap: {{ $item->stageLabel() }}
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $item->current_step === 4 ? 'bg-[#F47920]/15 text-[#F47920] dark:text-orange-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300' }}">
                            {{ $item->current_step === 4 ? 'Menunggu Jawaban Anda' : $item->status }}
                        </span>
                    </div>

                    @if ($item->question_notes)
                        <div class="rounded-xl bg-slate-50 dark:bg-white/5 border border-black/[0.04] dark:border-white/[0.06] p-3.5 text-xs text-slate-700 dark:text-slate-200 leading-relaxed">
                            <strong>Catatan Klarifikasi:</strong><br>
                            {{ $item->question_notes }}
                        </div>
                    @endif

                    @if ($item->user_response)
                        <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-500/10 border border-emerald-500/20 p-3.5 text-xs text-emerald-900 dark:text-emerald-200 leading-relaxed">
                            <strong>Jawaban Bagian Anda:</strong><br>
                            {{ $item->user_response }}
                        </div>
                    @endif

                    @if ($item->current_step === 4)
                        <div class="pt-3 border-t border-black/[0.05] dark:border-white/[0.07] space-y-3">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                                Formulir Jawaban Klarifikasi Unit Kerja
                            </label>
                            <textarea
                                wire:model.defer="responseText"
                                rows="4"
                                placeholder="Tuliskan jawaban klarifikasi aspek teknis, spesifikasi, jadwal, atau biaya di sini..."
                                class="w-full rounded-2xl border border-slate-200 dark:border-white/15 bg-white/80 dark:bg-[#0B1627]/70 backdrop-blur-md p-3.5 text-sm text-slate-900 dark:text-white shadow-inner focus:border-[#F47920] focus:ring-4 focus:ring-[#F47920]/15 focus:outline-none transition-all"
                            ></textarea>
                            @error('responseText')
                                <p class="text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                            <div class="flex justify-end">
                                <button
                                    type="button"
                                    wire:click="submitResponse({{ $item->id }})"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-br from-[#FF8A34] to-[#F47920] hover:brightness-105 text-white text-xs font-bold shadow-md shadow-[#F47920]/30 transition-all cursor-pointer active:scale-95"
                                >
                                    <span>Kirim Jawaban Klarifikasi</span>
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500 dark:text-slate-400 py-4">
                    Saat ini belum ada surat klarifikasi yang ditujukan ke unit kerja Anda.
                </p>
            @endforelse
        </div>
    </div>
</div>
