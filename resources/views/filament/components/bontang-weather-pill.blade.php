<div
    x-data="{
        temp: null,
        humidity: null,
        wind: null,
        label: 'Bontang, Kaltim',
        icon: 'partly-cloudy',
        loaded: false,
        init() {
            const cacheKey = 'pkt_weather_bontang_v1';
            try {
                const raw = localStorage.getItem(cacheKey);
                if (raw) {
                    const parsed = JSON.parse(raw);
                    if (parsed && parsed.ts && (Date.now() - parsed.ts) < 1800000) {
                        this.apply(parsed.data);
                        return;
                    }
                }
            } catch (e) {}

            fetch('https://api.open-meteo.com/v1/forecast?latitude=0.1333&longitude=117.5000&current=temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m&timezone=Asia%2FMakassar')
                .then((res) => res.ok ? res.json() : null)
                .then((json) => {
                    if (!json || !json.current) return;
                    const data = {
                        temp: Math.round(json.current.temperature_2m),
                        humidity: Math.round(json.current.relative_humidity_2m),
                        wind: Math.round(json.current.wind_speed_10m),
                        code: Number(json.current.weather_code),
                    };
                    this.apply(data);
                    try {
                        localStorage.setItem(cacheKey, JSON.stringify({ ts: Date.now(), data }));
                    } catch (e) {}
                })
                .catch(() => {});
        },
        apply(data) {
            this.temp = data.temp;
            this.humidity = data.humidity;
            this.wind = data.wind;
            this.loaded = true;
            const code = data.code;
            if (code === 0) {
                this.label = 'Cerah';
                this.icon = 'sun';
            } else if (code >= 1 && code <= 2) {
                this.label = 'Cerah Berawan';
                this.icon = 'partly-cloudy';
            } else if (code === 3 || (code >= 45 && code <= 48)) {
                this.label = 'Berawan';
                this.icon = 'cloud';
            } else if ((code >= 51 && code <= 67) || (code >= 80 && code <= 82)) {
                this.label = code >= 63 ? 'Hujan' : 'Hujan Ringan';
                this.icon = 'rain';
            } else if (code >= 95) {
                this.label = 'Hujan Petir';
                this.icon = 'storm';
            } else {
                this.label = 'Berawan';
                this.icon = 'partly-cloudy';
            }
        }
    }"
    class="pkt-glass-subcard w-full md:w-auto md:min-w-[230px] shrink-0 rounded-2xl px-3.5 py-2.5 flex items-center gap-3"
>
    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#0054A6]/12 to-[#F47920]/14 dark:from-[#0054A6]/25 dark:to-[#F47920]/20 flex items-center justify-center shrink-0 text-[#F47920]">
        <template x-if="icon === 'sun'">
            <svg class="w-6 h-6 text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
        </template>
        <template x-if="icon === 'partly-cloudy'">
            <svg class="w-6 h-6 text-[#F47920]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v2M4.93 4.93l1.41 1.41M20 12h2M19.07 4.93l-1.41 1.41M15.95 10A4 4 0 0 0 8.5 8.1"/><path d="M17 19H7a4 4 0 0 1-.5-7.97A5.5 5.5 0 0 1 17.2 12H17a3.5 3.5 0 0 1 0 7Z" class="text-[#0054A6] dark:text-sky-300"/></svg>
        </template>
        <template x-if="icon === 'cloud'">
            <svg class="w-6 h-6 text-slate-500 dark:text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z"/></svg>
        </template>
        <template x-if="icon === 'rain'">
            <svg class="w-6 h-6 text-sky-500 dark:text-sky-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"/><path d="M8 19v2M12 19v2M16 19v2"/></svg>
        </template>
        <template x-if="icon === 'storm'">
            <svg class="w-6 h-6 text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 16.326A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 .5 8.973"/><path d="m13 12-3 5h4l-3 5"/></svg>
        </template>
    </div>

    <div class="flex flex-col min-w-0 leading-tight">
        <div class="flex items-baseline gap-1.5">
            <span class="text-lg font-extrabold tracking-tight text-[#10141A] dark:text-white tabular-nums" x-text="loaded ? (temp + '°C') : 'Bontang'">Bontang</span>
            <span class="text-xs font-semibold text-slate-600 dark:text-slate-300 truncate" x-text="loaded ? label : 'WITA (UTC+8)'">WITA (UTC+8)</span>
        </div>
        <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate" x-show="loaded" x-cloak>
            Bontang &bull; Lembap <span class="font-semibold tabular-nums" x-text="humidity + '%'"></span> &bull; <span class="tabular-nums" x-text="wind + ' km/j'"></span>
        </div>
        <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate" x-show="!loaded">
            Prakiraan Cuaca Area PKT
        </div>
    </div>
</div>
