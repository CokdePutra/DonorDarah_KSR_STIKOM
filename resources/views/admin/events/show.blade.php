@extends('layouts.admin')
@php($title = $event->name)
@section('actions')
    <a href="{{ route('admin.events.queue', $event) }}" class="btn btn-dark btn-sm">🧾 Antrean & Bed</a>
    <a href="{{ route('admin.events.scan', $event) }}" class="btn btn-primary btn-sm">📷 Scan QR</a>
@endsection
@section('content')
<div class="grid gap-4 lg:grid-cols-4">
    <div class="card p-5 lg:col-span-2">
        <div class="flex items-start justify-between gap-3">
            <div>
                <span class="badge {{ $event->status_color }}">{{ $event->status_label }}</span>
                <div class="mt-2 space-y-1 text-sm text-gray-600">
                    <div>📅 {{ $event->date->translatedFormat('l, d F Y') }} · ⏰ {{ $event->time_range }} WITA</div>
                    <div>📍 {{ $event->location }}</div>
                    <div>🗓️ Batas daftar: {{ $event->registration_deadline?->translatedFormat('d M Y H:i') ?? '-' }}{{ $event->quota ? ' · Kuota '.$event->quota : '' }}</div>
                </div>
            </div>
            <div class="flex flex-col gap-2">
                <a href="{{ route('admin.events.edit', $event) }}" class="btn btn-light btn-sm">✏️ Edit</a>
                <a href="{{ route('admin.certificates.event', $event) }}" class="btn btn-light btn-sm">🏅 Sertifikat</a>
                @if ($event->status !== 'draft')<a href="{{ route('events.public', $event) }}" target="_blank" class="btn btn-light btn-sm">🔗 Halaman Publik</a>
                    <a href="{{ route('queue.display', $event) }}" target="_blank" class="btn btn-light btn-sm">🖥️ Layar Antrean</a>@endif
            </div>
        </div>
    </div>
    @foreach ([['Berhasil Donor', $counts['donated'] ?? 0, 'text-green-600'], ['Terdaftar (belum hadir)', $counts['registered'] ?? 0, 'text-blue-600']] as [$l, $v, $c])
        <div class="card p-5"><div class="text-sm text-gray-500">{{ $l }}</div><div class="mt-1 text-3xl font-extrabold {{ $c }}">{{ $v }}</div>
            @if ($loop->first && ($counts['rejected'] ?? 0))<div class="text-xs text-gray-400">{{ $counts['rejected'] }} tidak lolos screening</div>@endif</div>
    @endforeach
</div>

<div x-data="{addGuest: {{ $errors->any() ? 'true' : 'false' }}}" class="mt-6">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-bold">Daftar Peserta & Pendonor</h2>
        <button @click="addGuest=true" class="btn btn-dark btn-sm">+ Tambah Peserta Tanpa Akun</button>
    </div>

    @include('admin.partials-donor-filters', ['filters' => $filters, 'showEvent' => false, 'exportExtra' => ['event_id' => $event->id]])

    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Kode</th><th>Nama</th><th>NIM</th><th>Prodi / Angk.</th><th>Gol.</th><th>Tipe</th><th>Status</th><th>Waktu Donor</th><th></th></tr></thead>
            <tbody>
            @forelse ($registrations as $r)
                <tr>
                    <td class="font-mono text-xs">{{ $r->code }}</td>
                    <td class="font-semibold">
                        @if ($r->user_id)<a href="{{ route('admin.users.show', $r->user_id) }}" class="hover:text-brand-700">{{ $r->participant_name }}</a>
                        @else<a href="{{ route('admin.guests.show', $r->guest_id) }}" class="hover:text-brand-700">{{ $r->participant_name }}</a>@endif
                    </td>
                    <td>{{ $r->participant_nim ?? '-' }}</td>
                    <td class="text-xs">{{ $r->participant_prodi ?? '-' }}{{ $r->participant_angkatan ? ' / '.$r->participant_angkatan : '' }}</td>
                    <td><span class="font-bold text-brand-700">{{ $r->participant_blood }}</span></td>
                    <td><span class="badge {{ $r->isGuest() ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' }}">{{ $r->type_label }}</span></td>
                    <td><span class="badge {{ $r->status_color }}">{{ $r->status_label }}</span>@if ($r->notes)<div class="mt-0.5 text-[11px] text-gray-400">{{ $r->notes }}</div>@endif</td>
                    <td class="whitespace-nowrap text-xs">{{ $r->donated_at?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>
                        <div x-data="{o:false}" class="relative">
                            <button @click="o=!o" class="rounded-lg p-1.5 hover:bg-gray-100"><svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg></button>
                            <div x-cloak x-show="o" @click.outside="o=false" class="absolute right-0 z-20 mt-1 w-52 rounded-xl border border-gray-100 bg-white py-1 text-sm shadow-lg">
                                @foreach (\App\Models\Registration::STATUSES as $k => $v)
                                    @if ($k !== $r->status)
                                        <form method="POST" action="{{ route('admin.registrations.update', $r) }}">@csrf @method('PATCH')
                                            <input type="hidden" name="status" value="{{ $k }}">
                                            <button class="block w-full px-4 py-2 text-left hover:bg-gray-50">Tandai: {{ $v }}</button></form>
                                    @endif
                                @endforeach
                                @if ($r->isGuest())
                                    <a href="{{ route('guest.ticket', $r->token) }}" target="_blank" class="block px-4 py-2 hover:bg-gray-50">🎫 Lihat Tiket/QR</a>
                                @endif
                                <form method="POST" action="{{ route('admin.registrations.destroy', $r) }}" data-confirm="Hapus {{ $r->participant_name }} dari event ini?">@csrf @method('DELETE')
                                    <button class="block w-full px-4 py-2 text-left text-red-600 hover:bg-red-50">Hapus dari event</button></form>
                            </div>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="py-10 text-center text-gray-400">Belum ada data yang sesuai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $registrations->links() }}</div>

    {{-- Modal tambah peserta tanpa akun --}}
    <div x-cloak x-show="addGuest" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
        <form method="POST" action="{{ route('admin.events.guests.store', $event) }}" @click.outside="addGuest=false" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
            @csrf
            <h3 class="text-lg font-bold">Tambah Peserta Tanpa Akun (Guest)</h3>
            <p class="text-sm text-gray-500">Untuk peserta yang datang langsung ke lokasi. Jika email sudah pernah terdaftar, data guest akan diperbarui & riwayatnya tersambung.</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2"><label class="label">Nama *</label><input name="name" value="{{ old('name') }}" class="input" required></div>
                <div><label class="label">NIM (jika ada)</label><input name="nim" value="{{ old('nim') }}" class="input"></div>
                <div><label class="label">Email *</label><input type="email" name="email" value="{{ old('email') }}" class="input" required></div>
                <div><label class="label">Nomor HP *</label><input name="phone" value="{{ old('phone') }}" class="input" required></div>
                <div><label class="label">Gol. Darah *</label><select name="blood_type" class="input" required>@include('partials.select-options', ['items' => config('donor.blood_types'), 'selected' => old('blood_type'), 'placeholder' => '—'])</select></div>
                <div class="sm:col-span-2"><label class="label">Instansi / Asal</label><input name="institution" value="{{ old('institution') }}" class="input"></div>
                <label class="flex items-center gap-2 rounded-xl bg-green-50 p-3 text-sm font-semibold text-green-800 sm:col-span-2">
                    <input type="checkbox" name="mark_donated" value="1" checked> Langsung tandai "Berhasil Donor" (sudah diverifikasi)
                </label>
            </div>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="addGuest=false" class="btn btn-light">Batal</button>
                <button class="btn btn-primary">Simpan Peserta</button>
            </div>
        </form>
    </div>
</div>
@endsection
