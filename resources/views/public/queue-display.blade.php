{{-- Layar antrean pendonor: ditampilkan di TV/monitor lokasi kegiatan (buka dalam mode layar penuh) --}}
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => 'Layar Antrean — '.$event->name])
</head>
<body class="bg-gray-950 font-sans text-white antialiased" x-data="queueBoard()">
<div class="flex min-h-screen flex-col lg:h-screen lg:overflow-hidden">
    {{-- Header --}}
    <header class="flex flex-wrap items-center justify-between gap-4 bg-brand-800 px-6 py-4 lg:px-10">
        <div class="flex items-center gap-4">
            @include('partials.logo')
            <div class="leading-tight">
                <div class="text-sm font-semibold uppercase tracking-[.2em] text-brand-100">Antrean Donor Darah</div>
                <div class="text-xl font-extrabold lg:text-[1.8vw]">{{ $event->name }}</div>
            </div>
        </div>
        <div class="text-right leading-tight">
            <div class="font-mono text-3xl font-extrabold tabular-nums lg:text-[2.6vw]" x-text="clock"></div>
            <div class="text-sm text-brand-100" x-text="today"></div>
        </div>
    </header>

    <main class="grid flex-1 gap-6 p-6 lg:min-h-0 lg:grid-cols-12 lg:p-8">
        {{-- Kiri: dipanggil & antrean --}}
        <section class="flex flex-col gap-6 lg:col-span-7 lg:min-h-0">
            <div class="rounded-3xl bg-white p-6 text-gray-900 shadow-xl lg:p-8">
                <div class="flex items-center justify-between">
                    <div class="text-sm font-extrabold uppercase tracking-[.25em] text-brand-700 lg:text-[1.1vw]">Sedang Dipanggil</div>
                    <div class="flex items-center gap-2 text-xs font-semibold text-gray-400">
                        <span class="h-2.5 w-2.5 animate-pulse rounded-full bg-green-500"></span> LIVE
                    </div>
                </div>
                <div class="mt-4 space-y-2">
                    <template x-for="p in called" :key="p.key">
                        <div class="flex items-center gap-4 rounded-2xl px-4 py-3 transition"
                             :class="flash.includes(p.key) ? 'animate-pulse bg-brand-600 text-white' : 'bg-brand-50 text-brand-800'">
                            <span class="text-3xl lg:text-[2.4vw]">📢</span>
                            <span class="min-w-0 flex-1 truncate text-4xl font-extrabold leading-snug lg:text-[3.4vw]" x-text="p.name"></span>
                            <span x-show="p.bed_no" class="shrink-0 rounded-2xl px-4 py-2 text-center lg:px-[1.2vw] lg:py-[.6vw]"
                                  :class="flash.includes(p.key) ? 'bg-white text-brand-700' : 'bg-brand-600 text-white'">
                                <span class="mb-1 block text-[11px] font-bold uppercase leading-none tracking-widest opacity-80 lg:text-[.75vw]">Menuju</span>
                                <span class="block text-3xl font-extrabold leading-none lg:text-[2.6vw]" x-text="'Bed ' + p.bed_no"></span>
                            </span>
                        </div>
                    </template>
                    <div x-show="called.length === 0" class="py-4 text-3xl font-bold text-gray-300 lg:text-[2.4vw]">Menunggu panggilan berikutnya…</div>
                </div>
            </div>

            <div class="flex flex-col rounded-3xl bg-gray-900 p-6 lg:min-h-0 lg:flex-1 lg:p-8">
                <div class="flex items-center justify-between">
                    <div class="text-sm font-extrabold uppercase tracking-[.25em] text-amber-400 lg:text-[1.1vw]">Antrean Berikutnya</div>
                    <div class="text-sm text-gray-400 lg:text-[1vw]"><span class="font-bold text-white" x-text="queue.length"></span> orang menunggu</div>
                </div>
                <ol x-ref="list" class="mt-4 grid gap-2 lg:min-h-0 lg:flex-1 lg:content-start lg:overflow-hidden">
                    <template x-for="p in queue.slice(0, maxShown)" :key="p.key">
                        <li class="flex items-center gap-4 rounded-2xl px-4 py-2.5" :class="p.position === 1 ? 'bg-amber-400 text-gray-900' : 'bg-gray-800'">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-lg font-extrabold lg:h-[2.8vw] lg:w-[2.8vw] lg:text-[1.3vw]"
                                  :class="p.position === 1 ? 'bg-gray-900 text-amber-400' : 'bg-gray-700 text-gray-200'" x-text="p.position"></span>
                            <span class="truncate text-2xl font-bold leading-snug lg:text-[2vw]" x-text="p.name"></span>
                            <span x-show="p.position === 1" class="ml-auto shrink-0 text-xs font-extrabold uppercase tracking-wider lg:text-[.9vw]">Bersiap</span>
                        </li>
                    </template>
                    <li x-show="queue.length === 0" class="py-6 text-2xl text-gray-500 lg:text-[1.8vw]">Belum ada antrean.</li>
                    <li x-show="queue.length > maxShown" class="px-4 text-lg text-gray-400 lg:text-[1.2vw]" x-text="'+ ' + (queue.length - maxShown) + ' orang lainnya'"></li>
                </ol>
            </div>
        </section>

        {{-- Kanan: status bed --}}
        <section class="flex flex-col rounded-3xl bg-gray-900 p-6 lg:col-span-5 lg:min-h-0 lg:p-8">
            <div class="flex items-end justify-between gap-3">
                <div class="text-sm font-extrabold uppercase tracking-[.25em] text-green-400 lg:text-[1.1vw]">Status Bed</div>
                <div class="text-right text-sm text-gray-400 lg:text-[1vw]"><span class="text-2xl font-extrabold text-white lg:text-[2vw]" x-text="stats.beds_free"></span> dari <span x-text="stats.beds_total"></span> bed kosong</div>
            </div>
            <div class="mt-5 grid flex-1 content-start gap-3" :class="bedCols">
                <template x-for="b in beds" :key="b.no">
                    <div class="flex aspect-[4/3] flex-col items-center justify-center rounded-2xl border-4 transition"
                         :class="b.filled ? 'border-brand-500 bg-brand-600' : 'border-green-400 bg-green-500/15'">
                        <span class="text-xs font-bold uppercase tracking-widest opacity-80 lg:text-[.8vw]">Bed</span>
                        <span class="text-5xl font-extrabold leading-none lg:text-[3.4vw]" x-text="b.no"></span>
                        <span class="mt-1 w-full truncate px-2 text-center text-sm font-extrabold lg:text-[1vw]" :class="b.filled ? 'text-white' : 'text-green-400 uppercase'" x-text="b.name ? b.name : (b.filled ? 'TERISI' : 'Kosong')"></span>
                    </div>
                </template>
            </div>
            <p x-show="beds.length === 0" class="py-6 text-xl text-gray-500">Status bed belum diatur panitia.</p>
            <div class="mt-5 grid grid-cols-2 gap-3 text-center">
                <div class="rounded-2xl bg-gray-800 p-3"><div class="text-3xl font-extrabold text-green-400 lg:text-[2.2vw]" x-text="stats.donated"></div><div class="text-xs text-gray-400 lg:text-[.85vw]">Berhasil donor hari ini</div></div>
                <div class="rounded-2xl bg-gray-800 p-3"><div class="text-3xl font-extrabold text-amber-400 lg:text-[2.2vw]" x-text="stats.queued + stats.called"></div><div class="text-xs text-gray-400 lg:text-[.85vw]">Dalam antrean & pemeriksaan</div></div>
            </div>
        </section>
    </main>

    <footer class="flex flex-wrap items-center justify-between gap-3 bg-gray-900 px-6 py-3 text-gray-300 lg:px-10">
        <div class="text-base lg:text-[1.1vw]">🩸 Silakan menunggu hingga nama Anda dipanggil. Tunjukkan QR Code kepada panitia saat tiba di lokasi.</div>
        <div class="flex items-center gap-3 text-xs text-gray-500">
            <span x-text="offline ? '⚠️ Koneksi terputus, mencoba lagi…' : 'Diperbarui ' + updatedAt"></span>
            <button @click="fullscreen()" class="rounded-lg bg-gray-800 px-3 py-1.5 font-semibold text-gray-200 hover:bg-gray-700">⛶ Layar penuh & suara</button>
        </div>
    </footer>
</div>

<script>
function queueBoard() {
    const url = @json(route('queue.data', $event));
    return {
        called: [], queue: [], beds: [], stats: {}, updatedAt: '-', offline: false,
        flash: [], known: null, clock: '', today: '', sound: false, maxShown: 8,

        init() {
            this.apply(@json($payload));
            this.tick(); setInterval(() => this.tick(), 1000);
            setInterval(() => this.refresh(), 4000);
            window.addEventListener('resize', () => this.fit());
        },
        get bedCols() {
            const n = this.beds.length;
            return n <= 4 ? 'grid-cols-2' : n <= 9 ? 'grid-cols-3' : n <= 16 ? 'grid-cols-4' : 'grid-cols-5';
        },
        apply(d) {
            if (!d || !d.stats) return;
            const keys = d.called.map(p => p.key);
            if (this.known !== null) {
                const fresh = keys.filter(k => !this.known.includes(k));
                if (fresh.length) {
                    this.flash = fresh; this.chime();
                    setTimeout(() => this.flash = [], 6000);
                }
            }
            this.known = keys;
            this.called = d.called; this.queue = d.queue; this.beds = d.beds;
            this.stats = d.stats; this.updatedAt = d.updated_at;
            this.$nextTick(() => this.fit());
        },
        async refresh() {
            try {
                const r = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!r.ok) throw new Error();
                this.apply(await r.json()); this.offline = false;
            } catch (e) { this.offline = true; }
        },
        tick() {
            const d = new Date();
            this.clock = d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }).replaceAll('.', ':');
            this.today = d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        },
        // Hitung berapa nama yang muat di layar (mode TV/desktop), sisanya ditampilkan sebagai "+N orang lainnya"
        fit() {
            const ol = this.$refs.list, li = ol && ol.querySelector('li');
            if (window.innerWidth < 1024 || !li || !li.offsetHeight) { this.maxShown = 8; return; }
            const row = li.offsetHeight + 8;
            const fits = Math.max(2, Math.floor((ol.clientHeight - 36) / row));
            if (fits !== this.maxShown) this.maxShown = fits;
        },
        fullscreen() {
            this.sound = true; this.chime();
            const el = document.documentElement;
            if (!document.fullscreenElement && el.requestFullscreen) el.requestFullscreen().catch(() => {});
        },
        chime() {
            if (!this.sound) return;
            try {
                const ctx = this._ctx || (this._ctx = new (window.AudioContext || window.webkitAudioContext)());
                [880, 660].forEach((f, i) => {
                    const o = ctx.createOscillator(), g = ctx.createGain();
                    o.frequency.value = f; o.connect(g); g.connect(ctx.destination);
                    const t = ctx.currentTime + i * 0.35;
                    g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(0.4, t + 0.03);
                    g.gain.exponentialRampToValueAtTime(0.0001, t + 0.3);
                    o.start(t); o.stop(t + 0.32);
                });
            } catch (e) {}
        },
    }
}
</script>
</body>
</html>
