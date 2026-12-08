@extends('layouts.admin')
@php($title = 'Antrean & Bed — '.$event->name)
@section('actions')
    <a href="{{ route('admin.events.show', $event) }}" class="btn btn-light btn-sm hidden sm:inline-flex">&larr; Detail Event</a>
    <a href="{{ route('queue.display', $event) }}" target="_blank" class="btn btn-dark btn-sm">🖥️ Layar Antrean</a>
    <a href="{{ route('admin.events.scan', $event) }}" class="btn btn-primary btn-sm">📷 Scan QR</a>
@endsection
@section('content')
<div x-data="queueAdmin()" class="space-y-6">
    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card p-5"><div class="text-sm text-gray-500">Dalam Antrean</div><div class="mt-1 text-3xl font-extrabold text-amber-600" x-text="stats.queued"></div></div>
        <div class="card p-5"><div class="text-sm text-gray-500">Sedang Dipanggil</div><div class="mt-1 text-3xl font-extrabold text-purple-600" x-text="stats.called"></div></div>
        <div class="card p-5"><div class="text-sm text-gray-500">Berhasil Donor</div><div class="mt-1 text-3xl font-extrabold text-green-600" x-text="stats.donated"></div>
            <div class="text-xs text-gray-400" x-show="stats.rejected > 0" x-text="stats.rejected + ' tidak lolos screening'"></div></div>
        <div class="card p-5"><div class="text-sm text-gray-500">Bed Kosong</div><div class="mt-1 text-3xl font-extrabold text-gray-900"><span x-text="stats.beds_free"></span><span class="text-lg font-semibold text-gray-400"> / <span x-text="stats.beds_total"></span></span></div></div>
    </div>

    <div x-show="toast" x-cloak x-transition class="rounded-xl px-4 py-3 text-sm font-semibold text-white" :class="toastError ? 'bg-red-600' : 'bg-green-600'" x-text="toast"></div>

    <div class="grid gap-6 xl:grid-cols-5">
        <div class="space-y-6 xl:col-span-3">
            {{-- Sedang dipanggil --}}
            <div class="card">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 p-4">
                    <div>
                        <div class="font-bold">Sedang Dipanggil</div>
                        <div class="text-xs text-gray-500">Peserta yang sedang menjalani pemeriksaan oleh petugas.</div>
                    </div>
                    <div class="flex flex-col items-end gap-1">
                        <button @click="callNext()" :disabled="busy || queue.length === 0 || bedsFull" class="btn btn-primary btn-sm">📢 Panggil Berikutnya</button>
                        <span x-show="bedsFull" class="text-[11px] font-semibold text-red-600">Semua bed terisi</span>
                    </div>
                </div>
                <ul class="divide-y divide-gray-100">
                    <template x-for="p in called" :key="p.id">
                        <li class="p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="flex items-start gap-3">
                                    <div x-show="p.bed_no" class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl bg-brand-600 text-white">
                                        <span class="text-[9px] font-bold uppercase tracking-wider opacity-80">Bed</span>
                                        <span class="text-2xl font-extrabold leading-none" x-text="p.bed_no"></span>
                                    </div>
                                <div>
                                    <div class="text-lg font-extrabold text-gray-900" x-text="p.name"></div>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-gray-500">
                                        <span class="badge" :class="p.type === 'Guest' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'" x-text="p.type"></span>
                                        <span class="badge bg-brand-50 text-brand-700" x-text="'Gol. ' + (p.blood_type || '?')"></span>
                                        <span class="font-mono" x-text="p.code"></span>
                                        <span x-text="'· dipanggil ' + (p.called_at || '-')"></span>
                                    </div>
                                </div>
                                </div>
                                <button @click="act(p, 'skip')" :disabled="busy" class="text-xs font-semibold text-gray-500 hover:text-gray-800">↩ Kembalikan ke antrean</button>
                            </div>
                            <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                                <input x-model="notes[p.id]" class="input sm:flex-1" placeholder="Catatan (opsional, mis. Hb rendah)">
                                <div class="grid grid-cols-2 gap-2 sm:w-72">
                                    <button @click="act(p, 'accept')" :disabled="busy" class="btn btn-green">✔ Accept</button>
                                    <button @click="act(p, 'reject')" :disabled="busy" class="btn btn-light">✖ Tidak Lolos</button>
                                </div>
                            </div>
                        </li>
                    </template>
                    <li x-show="called.length === 0" class="p-6 text-center text-sm text-gray-400">Belum ada peserta yang dipanggil.</li>
                </ul>
            </div>

            {{-- Antrean --}}
            <div class="card">
                <div class="flex items-center justify-between border-b border-gray-100 p-4">
                    <div>
                        <div class="font-bold">Antrean <span class="text-gray-400" x-text="'(' + queue.length + ')'"></span></div>
                        <div class="text-xs text-gray-500">Urutan berdasarkan waktu peserta dipindai saat tiba.</div>
                    </div>
                    <div class="text-[11px] text-gray-400" x-text="'Diperbarui ' + updatedAt"></div>
                </div>
                <ul class="divide-y divide-gray-100">
                    <template x-for="p in queue" :key="p.id">
                        <li class="flex items-center gap-3 px-4 py-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-100 text-sm font-extrabold text-amber-700" x-text="p.position"></div>
                            <div class="min-w-0 flex-1">
                                <div class="truncate font-semibold text-gray-900" x-text="p.name"></div>
                                <div class="flex flex-wrap items-center gap-1.5 text-xs text-gray-500">
                                    <span x-text="p.type"></span><span>·</span>
                                    <span class="font-semibold text-brand-700" x-text="'Gol. ' + (p.blood_type || '?')"></span><span>·</span>
                                    <span x-text="'masuk ' + (p.queued_at || '-')"></span>
                                </div>
                            </div>
                            <button @click="act(p, 'call')" :disabled="busy || bedsFull" class="btn btn-primary btn-sm">Panggil</button>
                            <div x-data="{o:false}" class="relative">
                                <button @click="o=!o" class="rounded-lg p-1.5 hover:bg-gray-100" aria-label="Menu"><svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg></button>
                                <div x-cloak x-show="o" @click.outside="o=false" class="absolute right-0 z-20 mt-1 w-52 rounded-xl border border-gray-100 bg-white py-1 text-sm shadow-lg">
                                    <button @click="o=false; act(p, 'skip')" class="block w-full px-4 py-2 text-left hover:bg-gray-50">⤵ Pindah ke paling belakang</button>
                                    <button @click="o=false; act(p, 'remove')" class="block w-full px-4 py-2 text-left text-red-600 hover:bg-red-50">✖ Keluarkan dari antrean</button>
                                </div>
                            </div>
                        </li>
                    </template>
                    <li x-show="queue.length === 0" class="p-6 text-center text-sm text-gray-400">Antrean kosong. Peserta masuk antrean setelah QR Code-nya dipindai di halaman <a href="{{ route('admin.events.scan', $event) }}" class="font-semibold text-brand-600">Scan QR</a>.</li>
                </ul>
            </div>
        </div>

        {{-- Bed --}}
        <div class="xl:col-span-2">
            <div class="card p-5 xl:sticky xl:top-20">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="font-bold">Status Bed</div>
                        <div class="text-xs text-gray-500">Saat peserta dipanggil, sistem otomatis memilih bed kosong dengan nomor terkecil. Bed kosong kembali setelah Accept / Tidak Lolos. Klik bed untuk menandai bed terisi atau kosong secara manual (mis. bed sedang dibersihkan).</div>
                    </div>
                </div>
                <form @submit.prevent="saveBedCount()" class="mt-4 flex items-end gap-2">
                    <div class="flex-1">
                        <label class="label">Jumlah bed</label>
                        <input type="number" min="0" max="{{ \App\Models\Event::MAX_BEDS }}" x-model.number="bedCount" class="input">
                    </div>
                    <button class="btn btn-dark" :disabled="busy">Simpan</button>
                </form>
                <div class="mt-5 grid grid-cols-3 gap-3 sm:grid-cols-4">
                    <template x-for="b in beds" :key="b.no">
                        <button type="button" @click="toggleBed(b)"
                                class="flex aspect-square flex-col items-center justify-center rounded-2xl border-2 transition active:scale-95"
                                :class="b.filled ? 'border-brand-700 bg-brand-600 text-white' : 'border-green-300 bg-green-50 text-green-700 hover:bg-green-100'">
                            <span class="text-[10px] font-semibold uppercase tracking-wider opacity-80">Bed</span>
                            <span class="text-3xl font-extrabold leading-none" x-text="b.no"></span>
                            <span class="mt-1 w-full truncate px-1 text-center text-[11px] font-bold" :class="b.name ? '' : 'uppercase'" x-text="b.name ? b.name : (b.filled ? 'Terisi' : 'Kosong')"></span>
                        </button>
                    </template>
                </div>
                <p x-show="beds.length === 0" class="mt-4 rounded-xl bg-gray-50 p-4 text-center text-sm text-gray-500">Belum ada bed. Isi jumlah bed lalu klik Simpan.</p>
                <div class="mt-4 flex items-center gap-4 text-xs text-gray-500">
                    <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border-2 border-green-300 bg-green-50"></span> Kosong</span>
                    <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-brand-600"></span> Terisi</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function queueAdmin() {
    const csrf = document.querySelector('meta[name=csrf-token]').content;
    const send = (method, url, body) => fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: body ? JSON.stringify(body) : undefined,
    }).then(async r => ({ ok: r.ok, data: await r.json().catch(() => ({ message: 'Terjadi kesalahan server.' })) }));
    const routes = @json($routes);

    return {
        called: [], queue: [], beds: [], stats: {}, updatedAt: '-',
        bedCount: {{ (int) $event->bed_count }},
        get bedsFull() { return this.stats.beds_total > 0 && this.stats.beds_free === 0; },
        notes: {}, busy: false, toast: '', toastError: false, timer: null,

        init() {
            this.apply(@json($payload));
            this.timer = setInterval(() => this.refresh(), 5000);
        },
        apply(d) {
            if (!d || !d.stats) return;
            this.called = d.called; this.queue = d.queue; this.beds = d.beds;
            this.stats = d.stats; this.updatedAt = d.updated_at;
        },
        async refresh() {
            if (this.busy || document.hidden) return;
            const { ok, data } = await send('GET', routes.data);
            if (ok) this.apply(data);
        },
        async run(method, url, body) {
            this.busy = true;
            const { ok, data } = await send(method, url, body);
            this.busy = false;
            this.apply(data);
            if (data.message) this.showToast(data.message, !ok);
            return ok;
        },
        callNext() { this.run('POST', routes.next); },
        act(p, action) {
            const url = routes.action.replace('__ID__', p.id).replace('__ACTION__', action);
            this.run('POST', url, { notes: this.notes[p.id] || null }).then(ok => { if (ok) delete this.notes[p.id]; });
        },
        toggleBed(b) {
            if (b.name) { this.showToast('Bed ' + b.no + ' sedang dipakai ' + b.name + '. Klik Accept / Tidak Lolos atau kembalikan ke antrean untuk mengosongkannya.', true); return; }
            b.filled = !b.filled; // langsung berubah di layar admin
            send('POST', routes.bed.replace('__NO__', b.no)).then(({ ok, data }) => ok ? this.apply(data) : this.refresh());
        },
        saveBedCount() { this.run('PUT', routes.beds, { bed_count: this.bedCount }); },
        showToast(msg, error = false) {
            this.toast = msg; this.toastError = error;
            clearTimeout(this._t); this._t = setTimeout(() => this.toast = '', 3500);
        },
    }
}
</script>
@endpush
