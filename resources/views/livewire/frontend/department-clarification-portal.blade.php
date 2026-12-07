<div class="relative min-h-screen pt-28 pb-20 px-5 md:px-12 lg:px-24">
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="rounded-3xl bg-white/90 dark:bg-slate-900/90 border border-slate-200 dark:border-white/10 p-6 sm:p-8 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-[#0054A6]/10 text-[#0054A6] dark:text-sky-300 border border-[#0054A6]/20 mb-2">
                        Layanan Unit Perencanaan &bull; Departemen PP&amp;P
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                        Klarifikasi User Departemen
                    </h1>
                    <p class="text-sm text-slate-600 dark:text-slate-300 mt-1">
                        Akun: <strong>{{ $currentUser?->name }}</strong> &middot; Unit Kerja: <strong>{{ $unitName }}</strong>
                    </p>
                </div>
                <a href="{{ route('home') }}" class="px-4 py-2 rounded-xl text-xs font-bold border border-slate-200 dark:border-white/15 text-slate-700 dark:text-slate-200 hover:border-[#F47920]">
                    &larr; Kembali ke Beranda PP&amp;P
                </a>
            </div>
        </div>

        @if (session('clarification_saved'))
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-500/30 p-4 text-sm font-semibold text-emerald-800 dark:text-emerald-200">
                {{ session('clarification_saved') }}
            </div>
        @endif

        <div class="rounded-3xl bg-white/90 dark:bg-slate-900/90 border border-slate-200 dark:border-white/10 p-6 sm:p-8 shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-slate-900 dark:text-white">
                Daftar Surat Klarifikasi untuk Bagian Anda ({{ $clarifications->count() }})
            </h2>

            @forelse ($clarifications as $item)
                <div class="rounded-2xl border border-slate-200 dark:border-white/10 p-5 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <span class="font-mono text-xs font-bold text-[#0054A6] dark:text-sky-400">
                                {{ $item->reference_no ?? ('KL-'.$item->id) }}
                            </span>
                            <h3 class="text-base font-bold text-slate-900 dark:text-white mt-0.5">
                                {{ $item->subject }}
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                PR: {{ $item->pr_number ?: '-' }} &middot; MR/SR: {{ $item->mr_sr_number ?: '-' }} &middot; Tahap: {{ $item->stageLabel() }}
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $item->current_step === 4 ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300' }}">
                            {{ $item->current_step === 4 ? 'Menunggu Jawaban Anda' : $item->status }}
                        </span>
                    </div>

                    @if ($item->question_notes)
                        <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-3.5 text-xs text-slate-700 dark:text-slate-200 leading-relaxed">
                            <strong>Catatan Klarifikasi:</strong><br>
                            {{ $item->question_notes }}
                        </div>
                    @endif

                    @if ($item->user_response)
                        <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-500/10 p-3.5 text-xs text-emerald-900 dark:text-emerald-200 leading-relaxed">
                            <strong>Jawaban Bagian Anda:</strong><br>
                            {{ $item->user_response }}
                        </div>
                    @endif

                    @if ($item->current_step === 4)
                        <div class="pt-2 space-y-2">
                            <textarea
                                wire:model.defer="responseText"
                                rows="3"
                                placeholder="Tuliskan jawaban klarifikasi aspek teknis / biaya di sini..."
                                class="w-full rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-slate-800 p-3 text-sm text-slate-900 dark:text-white"
                            ></textarea>
                            @error('responseText')
                                <p class="text-xs font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                            <button
                                type="button"
                                wire:click="submitResponse({{ $item->id }})"
                                class="px-4 py-2 rounded-xl bg-[#0054A6] hover:bg-[#003f7d] text-white text-xs font-bold cursor-pointer"
                            >
                                Kirim Jawaban Klarifikasi
                            </button>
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
