@extends('layouts.app')
@php($title = $event->name)
@section('content')
<a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>
<div class="mt-3 grid gap-6 lg:grid-cols-5">
    <div class="lg:col-span-3 space-y-6">
        @if ($queueInit)
            @include('partials.my-queue', ['event' => $event, 'statusUrl' => route('user.events.queue', $event), 'initial' => $queueInit])
        @endif
        <div class="card overflow-hidden">
            <div class="bg-gradient-to-br from-brand-600 to-brand-900 p-6 text-white">
                <span class="badge {{ $event->status_color }}">{{ $event->status_label }}</span>
                <h1 class="mt-3 text-2xl font-extrabold sm:text-3xl">{{ $event->name }}</h1>
            </div>
            <div class="grid gap-4 p-6 sm:grid-cols-2">
                <div><div class="text-xs font-semibold uppercase text-gray-400">Tanggal</div><div class="font-semibold">📅 {{ $event->date->translatedFormat('l, d F Y') }}</div></div>
                <div><div class="text-xs font-semibold uppercase text-gray-400">Waktu</div><div class="font-semibold">⏰ {{ $event->time_range }} WITA</div></div>
                <div><div class="text-xs font-semibold uppercase text-gray-400">Lokasi</div><div class="font-semibold">📍 {{ $event->location }}</div></div>
                <div><div class="text-xs font-semibold uppercase text-gray-400">Batas Pendaftaran</div><div class="font-semibold">🗓️ {{ $event->registration_deadline?->translatedFormat('d F Y, H:i') ?? 'Sampai hari H' }}</div></div>
                <div><div class="text-xs font-semibold uppercase text-gray-400">Pendonor</div><div class="font-semibold">👥 {{ $event->donors_count }} orang{{ $event->quota ? ' (kuota '.$event->quota.')' : '' }}</div></div>
                <div><div class="text-xs font-semibold uppercase text-gray-400">Status Pendaftaran</div>
                    <div class="font-semibold {{ $event->isRegistrationOpen() ? 'text-green-600' : 'text-gray-500' }}">{{ $event->isRegistrationOpen() ? '🟢 Dibuka' : '⚪ Ditutup' }}</div></div>
            </div>
        </div>
        @if ($event->description)
            <div class="card p-6">
                <h2 class="font-bold text-gray-900">Deskripsi</h2>
                <div class="prose mt-2 whitespace-pre-line text-sm leading-relaxed text-gray-700">{{ $event->description }}</div>
            </div>
        @endif

        @if (in_array($event->status, ['open', 'ongoing']))
            {{-- Cek status antrean dengan nomor peserta (untuk guest maupun user) --}}
            <div x-data="queueCheck()" class="card p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-gray-900">Cek Status Antrean</h2>
                        <p class="text-sm text-gray-500">Masukkan nomor peserta yang tertera pada tiket Anda.</p>
                    </div>
                    <a href="{{ route('queue.display', $event) }}" target="_blank" class="btn btn-light btn-sm">🖥️ Layar Antrean</a>
                </div>
                <form @submit.prevent="check()" class="mt-4 flex gap-2">
                    <input x-model="code" class="input font-mono uppercase" placeholder="DB-2026-00125" required>
                    <button class="btn btn-dark" :disabled="loading">Cek</button>
                </form>
                <div x-show="error" x-cloak class="mt-3 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700" x-text="error"></div>
                <div x-show="result" x-cloak class="mt-3 rounded-xl bg-gray-50 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="font-bold text-gray-900" x-text="result?.name"></div>
                        <span class="badge bg-amber-100 text-amber-700" x-text="result?.status_label"></span>
                    </div>
                    <div x-show="result?.status === 'queued'" class="mt-2 text-sm text-gray-600">Urutan Anda: <b class="text-lg text-amber-600" x-text="result?.position"></b></div>
                    <div class="mt-1 text-sm text-gray-600" x-text="result?.message"></div>
                </div>
            </div>
        @endif
    </div>

    <div class="lg:col-span-2">
        <div class="card sticky top-20 p-6">
            @auth
                @if (auth()->user()->isAdmin())
                    <p class="text-sm text-gray-600">Anda login sebagai panitia.</p>
                    <a href="{{ route('admin.events.show', $event) }}" class="btn btn-dark mt-3 w-full">Kelola Event</a>
                @elseif ($myRegistration)
                    <div class="text-center">
                        <div class="text-4xl">🎉</div>
                        <h3 class="mt-2 font-bold">Anda terdaftar di event ini</h3>
                        <span class="badge mt-2 {{ $myRegistration->status_color }}">{{ $myRegistration->status_label }}</span>
                        <p class="mt-3 text-sm text-gray-600">Tunjukkan QR Code personal Anda kepada panitia saat datang.</p>
                        <a href="{{ route('user.qr') }}" class="btn btn-primary mt-4 w-full">Tampilkan QR Code</a>
                        @if ($myRegistration->status === 'registered')
                            <form method="POST" action="{{ route('user.events.cancel', $event) }}" data-confirm="Batalkan pendaftaran event ini?" class="mt-2">
                                @csrf @method('DELETE')
                                <button class="btn btn-light w-full">Batalkan Pendaftaran</button>
                            </form>
                        @endif
                    </div>
                @elseif ($event->isRegistrationOpen())
                    <h3 class="font-bold">Daftar sebagai Mahasiswa</h3>
                    <p class="mt-1 text-sm text-gray-600">Data diambil dari profil Anda. Status donor tercatat setelah QR dipindai panitia.</p>
                    <form method="POST" action="{{ route('user.events.register', $event) }}" class="mt-4">@csrf
                        <button class="btn btn-primary w-full">Daftar Event</button>
                    </form>
                @else
                    <p class="text-center text-sm text-gray-500">Pendaftaran untuk event ini sudah ditutup.</p>
                @endif
            @else
                @if ($event->isRegistrationOpen())
                    <div x-data="{tab: @js($errors->any() ? 'guest' : 'akun')}">
                        <div class="mb-4 grid grid-cols-2 rounded-xl bg-gray-100 p-1 text-sm font-semibold">
                            <button @click="tab='akun'" :class="tab==='akun' ? 'bg-white shadow text-gray-900' : 'text-gray-500'" class="rounded-lg py-2">Punya Akun</button>
                            <button @click="tab='guest'" :class="tab==='guest' ? 'bg-white shadow text-gray-900' : 'text-gray-500'" class="rounded-lg py-2">Tanpa Akun (Guest)</button>
                        </div>
                        <div x-show="tab==='akun'">
                            <p class="text-sm text-gray-600">Masuk dengan akun Anda untuk mendaftar dan menggunakan QR Code personal permanen.</p>
                            <a href="{{ route('login') }}" class="btn btn-primary mt-4 w-full">Masuk & Daftar</a>
                            <a href="{{ route('register') }}" class="btn btn-light mt-2 w-full">Buat Akun Baru</a>
                        </div>
                        <form x-cloak x-show="tab==='guest'" method="POST" action="{{ route('guest.register', $event) }}" class="space-y-3">
                            @csrf
                            <div><label class="label">Nama Lengkap *</label><input name="name" value="{{ old('name') }}" class="input" required></div>
                            <div><label class="label">NIM (jika ada)</label><input name="nim" value="{{ old('nim') }}" class="input"></div>
                            <div><label class="label">Email *</label><input type="email" name="email" value="{{ old('email') }}" class="input" required>
                                <p class="mt-1 text-xs text-gray-400">Sertifikat akan dikirim ke email ini.</p></div>
                            <div class="grid grid-cols-2 gap-3">
                                <div><label class="label">Nomor HP *</label><input name="phone" value="{{ old('phone') }}" class="input" required></div>
                                <div><label class="label">Gol. Darah *</label>
                                    <select name="blood_type" class="input" required>@include('partials.select-options', ['items' => config('donor.blood_types'), 'selected' => old('blood_type'), 'placeholder' => '—'])</select></div>
                            </div>
                            <div><label class="label">Instansi / Asal</label><input name="institution" value="{{ old('institution') }}" class="input" placeholder="Umum / nama kampus / instansi"></div>
                            <button class="btn btn-primary w-full">Daftar sebagai Guest</button>
                            <p class="text-xs text-gray-400">Setelah mendaftar Anda mendapat QR Code khusus event ini.</p>
                        </form>
                    </div>
                @else
                    <p class="text-center text-sm text-gray-500">Pendaftaran untuk event ini sudah ditutup.</p>
                @endif
            @endauth
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function queueCheck() {
    const csrf = document.querySelector('meta[name=csrf-token]').content;
    return {
        code: '', loading: false, result: null, error: '',
        async check() {
            this.loading = true; this.error = ''; this.result = null;
            const r = await fetch(@json(route('queue.check', $event)), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ code: this.code }),
            });
            const d = await r.json().catch(() => ({}));
            this.loading = false;
            if (r.ok) this.result = d;
            else this.error = d.message || 'Nomor peserta tidak ditemukan.';
        },
    }
}
</script>
@endpush
