@extends('layouts.app')
@php($title = 'Dashboard')
@section('content')
<div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        <h1 class="text-2xl font-extrabold text-gray-900">Halo, {{ \Illuminate\Support\Str::words($user->name, 2, '') }} 👋</h1>
        <p class="text-sm text-gray-500">{{ $user->nim }} · {{ $user->prodi }} · Angkatan {{ $user->angkatan }} · Gol. Darah <b>{{ $user->blood_type }}</b></p>
    </div>
    <a href="{{ route('user.qr') }}" class="btn btn-primary">📱 Tampilkan QR Code Saya</a>
</div>

@if ($queueCards->isNotEmpty())
    <div class="mt-6 grid items-start gap-4 {{ $queueCards->count() > 1 ? 'lg:grid-cols-2' : '' }}">
        @foreach ($queueCards as $qc)
            @include('partials.my-queue', ['event' => $qc['reg']->event, 'statusUrl' => route('user.events.queue', $qc['reg']->event_id), 'initial' => $qc['init']])
        @endforeach
    </div>
@endif

<div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach ([
        ['Total Donor', $stats['total_donor'], '🩸', 'bg-brand-50 text-brand-700'],
        ['Event Diikuti', $stats['events'], '📅', 'bg-blue-50 text-blue-700'],
        ['Sertifikat', $stats['certificates'], '🏅', 'bg-amber-50 text-amber-700'],
        ['Donor Terakhir', $stats['last_donor'] ? \Carbon\Carbon::parse($stats['last_donor'])->translatedFormat('d M Y') : '-', '⏱️', 'bg-green-50 text-green-700'],
    ] as [$label, $value, $icon, $color])
        <div class="card p-5">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl text-lg {{ $color }}">{{ $icon }}</div>
            <div class="mt-3 text-2xl font-extrabold text-gray-900">{{ $value }}</div>
            <div class="text-sm text-gray-500">{{ $label }}</div>
        </div>
    @endforeach
</div>

<div class="mt-8 grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-lg font-bold">Event Donor Mendatang</h2>
            <a href="{{ route('user.events') }}" class="text-sm font-semibold text-brand-600">Lihat semua &rarr;</a>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            @forelse ($upcoming as $event)
                @include('partials.event-card', ['event' => $event, 'badge' => $myEventIds->contains($event->id) ? '<span class="badge mt-3 bg-green-100 text-green-700">✔ Anda terdaftar</span>' : null])
            @empty
                <div class="card col-span-full p-8 text-center text-sm text-gray-500">Belum ada event yang dibuka.</div>
            @endforelse
        </div>
    </div>
    <div class="space-y-6">
        <div class="card p-5">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-bold">Riwayat Donor Terbaru</h2>
                <a href="{{ route('user.history') }}" class="text-xs font-semibold text-brand-600">Semua</a>
            </div>
            <ul class="divide-y divide-gray-100">
                @forelse ($history as $r)
                    <li class="py-2.5">
                        <div class="text-sm font-semibold">{{ $r->event->name }}</div>
                        <div class="flex items-center justify-between text-xs text-gray-500">
                            <span>{{ $r->event->date->translatedFormat('d M Y') }}</span>
                            <span class="badge {{ $r->status_color }}">{{ $r->status_label }}</span>
                        </div>
                    </li>
                @empty
                    <li class="py-4 text-center text-sm text-gray-400">Belum ada riwayat.</li>
                @endforelse
            </ul>
        </div>
        <div class="card p-5">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-bold">Sertifikat Terbaru</h2>
                <a href="{{ route('user.certificates') }}" class="text-xs font-semibold text-brand-600">Semua</a>
            </div>
            @forelse ($certificates as $c)
                <div class="flex items-center justify-between border-b border-gray-100 py-2.5 last:border-0">
                    <div>
                        <div class="text-sm font-semibold">{{ $c->registration->event->name }}</div>
                        <div class="font-mono text-xs text-gray-500">{{ $c->number }}</div>
                    </div>
                    <a href="{{ route('user.certificates.download', $c) }}" class="btn btn-light btn-sm">⬇️</a>
                </div>
            @empty
                <p class="py-4 text-center text-sm text-gray-400">Belum ada sertifikat.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
