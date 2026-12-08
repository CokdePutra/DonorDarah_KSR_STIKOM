@extends('layouts.admin')
@php($title = 'Scan QR — '.$event->name)
@section('actions')
    <a href="{{ route('admin.events.show', $event) }}" class="btn btn-light btn-sm">&larr; Daftar Pendonor</a>
    <a href="{{ route('admin.events.queue', $event) }}" class="btn btn-dark btn-sm">🧾 Antrean & Bed</a>
@endsection
@section('content')
<div x-data="scanner()" class="grid gap-6 lg:grid-cols-5">
    <div class="lg:col-span-2">
        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-100 p-4">
                <div>
                    <div class="font-bold">Scanner QR Code</div>
                    <div class="text-xs text-gray-500">Arahkan kamera ke QR peserta</div>
                </div>
                <div class="text-right"><div class="text-2xl font-extrabold text-green-600" x-text="total">{{ $total }}</div><div class="text-[11px] text-gray-500">Pendonor</div></div>
            </div>
            <div class="relative bg-black">
                <div id="reader" class="w-full"></div>
                <div x-show="!cameraOn" class="flex aspect-square flex-col items-center justify-center gap-3 p-6 text-center text-sm text-gray-300">
                    <div class="text-4xl">📷</div>
                    <div x-text="cameraError || 'Kamera belum aktif'"></div>
                    <button @click="start()" class="btn btn-primary btn-sm">Aktifkan Kamera</button>
                </div>
            </div>
            <div class="flex gap-2 p-3" x-show="cameraOn">
                <button @click="stop()" class="btn btn-light btn-sm flex-1">⏸ Matikan Kamera</button>
            </div>
            <form @submit.prevent="lookup(manual)" class="border-t border-gray-100 p-4">
                <label class="label">Input manual (NIM / Nomor Peserta)</label>
                <div class="flex gap-2">
                    <input x-model="manual" class="input font-mono" placeholder="230030040 / DB-2026-00125">
                    <button class="btn btn-dark">Cari</button>
                </div>
            </form>
        </div>
        <p class="mt-3 text-xs text-gray-400">Tip: kamera membutuhkan HTTPS atau localhost. Jika kamera tidak bisa dibuka, gunakan input manual atau scanner QR USB (otomatis mengetik ke kolom input).</p>
    </div>

    <div class="space-y-6 lg:col-span-3">
        {{-- Hasil scan --}}
        <div class="card p-6" x-show="loading || person || error" x-cloak>
            <div x-show="loading" class="py-10 text-center text-gray-500">Mencari data peserta...</div>

            <div x-show="error && !loading" class="text-center">
                <div class="text-4xl">❌</div>
                <div class="mt-2 font-semibold text-red-700" x-text="error"></div>
                <button @click="reset()" class="btn btn-light mt-4">Scan Lagi</button>
            </div>

            <template x-if="person && !loading">
                <div>
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <span class="badge" :class="person.type === 'Guest' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'" x-text="person.type"></span>
                            <span class="badge ml-1" :class="{'bg-green-100 text-green-700': person.status==='donated', 'bg-red-100 text-red-700': person.status==='rejected', 'bg-amber-100 text-amber-700': person.status==='queued', 'bg-purple-100 text-purple-700': person.status==='called', 'bg-gray-100 text-gray-700': !person.status || person.status==='registered'}" x-text="person.status_label"></span>
                            <h2 class="mt-2 text-2xl font-extrabold text-gray-900" x-text="person.name"></h2>
                            <div class="font-mono text-sm text-gray-500" x-text="person.code ? 'Kode: ' + person.code : ''"></div>
                        </div>
                        <div class="flex h-20 w-20 shrink-0 flex-col items-center justify-center rounded-2xl bg-brand-600 text-white">
                            <div class="text-[10px] uppercase">Gol. Darah</div>
                            <div class="text-3xl font-extrabold" x-text="person.blood_type || '?'"></div>
                        </div>
                    </div>
                    <dl class="mt-5 grid grid-cols-2 gap-3 text-sm sm:grid-cols-3">
                        <div class="rounded-xl bg-gray-50 p-3"><dt class="text-xs text-gray-400">NIM</dt><dd class="font-semibold" x-text="person.nim || '-'"></dd></div>
                        <div class="rounded-xl bg-gray-50 p-3"><dt class="text-xs text-gray-400">Program Studi</dt><dd class="font-semibold" x-text="person.prodi || '-'"></dd></div>
                        <div class="rounded-xl bg-gray-50 p-3"><dt class="text-xs text-gray-400">Angkatan</dt><dd class="font-semibold" x-text="person.angkatan || '-'"></dd></div>
                        <div class="rounded-xl bg-gray-50 p-3"><dt class="text-xs text-gray-400">No. HP</dt><dd class="font-semibold" x-text="person.phone || '-'"></dd></div>
                        <div class="rounded-xl bg-gray-50 p-3"><dt class="text-xs text-gray-400">Total Donor</dt><dd class="font-semibold" x-text="person.total_donations + 'x'"></dd></div>
                        <div class="rounded-xl bg-gray-50 p-3"><dt class="text-xs text-gray-400">Donor Terakhir</dt><dd class="font-semibold" x-text="person.last_donation || '-'"></dd></div>
                    </dl>
                    <template x-for="w in person.warnings"><div class="mt-3 rounded-xl bg-amber-50 px-4 py-2 text-sm text-amber-800">⚠️ <span x-text="w"></span></div></template>

                    <div x-show="person.status === 'donated'" class="mt-5 rounded-xl bg-green-50 p-4 text-center font-semibold text-green-700">✅ Sudah tercatat sebagai pendonor pada event ini.</div>
                    <div x-show="person.status !== 'donated'" class="mt-5">
                        <div x-show="person.status === 'queued' || person.status === 'called'" class="mb-3 rounded-xl bg-amber-50 p-3 text-center text-sm font-semibold text-amber-800"
                             x-text="person.status === 'called' ? '📢 Peserta sedang dipanggil' + (person.bed_no ? ' ke Bed ' + person.bed_no : '') + '.' : (person.auto_queued ? '✅ Otomatis masuk antrean — urutan ke-' : '⏳ Sudah dalam antrean — urutan ke-') + person.queue_position + '.'"></div>
                        <input x-model="notes" class="input mb-3" placeholder="Catatan (opsional, mis. alasan tidak lolos: Hb rendah)">
                        <div class="grid gap-2 sm:grid-cols-3">
                            <button @click="decide('accept')" :disabled="saving" class="btn btn-green py-3 text-base sm:col-span-2">✔ ACCEPT PENDONOR</button>
                            <button @click="decide('reject')" :disabled="saving" class="btn btn-light py-3">✖ Tidak Lolos</button>
                        </div>
                    </div>
                    <button @click="reset()" class="btn btn-light mt-3 w-full">Scan Peserta Berikutnya</button>
                </div>
            </template>
        </div>

        <div x-show="!loading && !person && !error" class="card flex flex-col items-center justify-center p-10 text-center text-gray-500">
            <div class="text-5xl">🔍</div>
            <div class="mt-3 font-semibold text-gray-700">Menunggu scan QR Code...</div>
            <div class="text-sm">Data peserta akan tampil di sini untuk diverifikasi.</div>
        </div>

        <div x-show="toast" x-cloak x-transition class="rounded-xl bg-green-600 px-4 py-3 text-sm font-semibold text-white" x-text="toast"></div>

        <div class="card">
            <div class="border-b border-gray-100 p-4 font-bold">Pendonor Terakhir Diterima</div>
            <ul class="divide-y divide-gray-100 text-sm">
                <template x-for="r in recent" :key="r.key">
                    <li class="flex items-center justify-between px-4 py-2.5">
                        <span><span class="font-semibold" x-text="r.name"></span> <span class="text-xs text-gray-400" x-text="'· ' + r.type"></span></span>
                        <span class="font-bold text-brand-700" x-text="r.blood_type"></span>
                    </li>
                </template>
                <li x-show="recent.length === 0" class="px-4 py-6 text-center text-gray-400">Belum ada.</li>
            </ul>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/html5-qrcode.min.js') }}"></script>
<script>
function scanner() {
    const csrf = document.querySelector('meta[name=csrf-token]').content;
    const post = (url, body) => fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify(body),
    }).then(async r => ({ ok: r.ok, data: await r.json().catch(() => ({ message: 'Terjadi kesalahan server.' })) }));

    return {
        qr: null, cameraOn: false, cameraError: '', busy: false,
        loading: false, saving: false, person: null, error: '', manual: '', notes: '', toast: '',
        total: {{ $total }},
        recent: @json($recentData),

        init() { this.start(); },
        async start() {
            this.cameraError = '';
            try {
                this.qr = this.qr || new Html5Qrcode('reader');
                await this.qr.start({ facingMode: 'environment' }, { fps: 10, qrbox: { width: 240, height: 240 } }, (text) => this.onScan(text));
                this.cameraOn = true;
            } catch (e) {
                this.cameraOn = false;
                this.cameraError = 'Kamera tidak dapat diakses. Izinkan akses kamera atau gunakan input manual.';
            }
        },
        async stop() { try { await this.qr.stop(); } catch (e) {} this.cameraOn = false; },
        onScan(text) {
            if (this.busy) return;
            this.busy = true;
            try { this.qr.pause(true); } catch (e) {}
            this.lookup(text);
        },
        async lookup(code) {
            code = (code || '').trim();
            if (!code) { this.busy = false; return; }
            if (!this.busy) { this.busy = true; try { if (this.cameraOn) this.qr.pause(true); } catch (e) {} }
            this.loading = true; this.error = ''; this.person = null; this.notes = '';
            const { ok, data } = await post(@json(route('admin.events.scan.lookup', $event)), { code });
            this.loading = false;
            if (ok) { this.person = data; if (navigator.vibrate) navigator.vibrate(80); }
            else { this.error = data.message || 'Data tidak ditemukan.'; }
            this.manual = '';
        },
        async decide(action) {
            this.saving = true;
            const { ok, data } = await post(@json(route('admin.events.scan.decide', $event)), {
                action, notes: this.notes, registration_id: this.person.registration_id, user_id: this.person.user_id,
            });
            this.saving = false;
            if (!ok) { this.error = data.message || 'Gagal menyimpan.'; this.person = null; return; }
            this.total = data.total_donors;
            if (data.accepted) this.recent.unshift({ key: Date.now(), name: data.name, type: data.type, blood_type: data.blood_type });
            this.recent = this.recent.slice(0, 10);
            this.showToast((data.queued ? '⏳ ' : data.accepted ? '✅ ' : '⚠️ ') + data.message + ' — ' + data.name);
            this.reset();
        },
        showToast(msg) { this.toast = msg; setTimeout(() => this.toast = '', 3500); },
        reset() {
            this.person = null; this.error = ''; this.loading = false; this.busy = false;
            try { if (this.cameraOn) this.qr.resume(); } catch (e) {}
        },
    }
}
</script>
@endpush
