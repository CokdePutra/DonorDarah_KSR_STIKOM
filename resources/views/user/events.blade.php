@extends('layouts.app')
@php($title = 'Event Donor')
@section('content')
<h1 class="text-2xl font-extrabold text-gray-900">Event Donor Darah</h1>
<p class="text-sm text-gray-500">Pendaftaran belum otomatis tercatat sebagai donor — status donor tercatat setelah QR dipindai & diterima panitia.</p>
<div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
    @forelse ($events as $event)
        @php($reg = $myRegs->get($event->id))
        <div class="card flex flex-col overflow-hidden">
            <a href="{{ route('events.public', $event) }}" class="block bg-gradient-to-br from-brand-600 to-brand-900 p-4 text-white">
                <span class="badge {{ $event->status_color }}">{{ $event->status_label }}</span>
                <h3 class="mt-2 font-bold">{{ $event->name }}</h3>
            </a>
            <div class="flex-1 space-y-1 p-4 text-sm text-gray-600">
                <div>📅 {{ $event->date->translatedFormat('d F Y') }}</div>
                <div>⏰ {{ $event->time_range }} WITA</div>
                <div>📍 {{ $event->location }}</div>
                <div>👥 {{ $event->donors_count }} Pendonor</div>
            </div>
            <div class="border-t border-gray-100 p-4">
                @if ($reg)
                    @if ($reg->isInQueue())
                        <div class="mb-3 rounded-xl px-3 py-2 text-center {{ $reg->status === 'called' ? 'bg-purple-600 text-white' : 'bg-amber-50 text-amber-800' }}">
                            @if ($reg->status === 'called')
                                <div class="text-sm font-bold">📢 Anda dipanggil{{ $reg->bed_no ? ' — silakan menuju Bed '.$reg->bed_no : '' }}</div>
                            @else
                                <div class="text-[11px] font-semibold uppercase tracking-wide">Nomor antrean Anda</div>
                                <div class="text-2xl font-extrabold">{{ $reg->queuePosition() }}</div>
                            @endif
                        </div>
                    @endif
                    <div class="flex items-center justify-between">
                        <span class="badge {{ $reg->status_color }}">{{ $reg->status_label }}</span>
                        @if ($reg->status === 'registered')
                            <form method="POST" action="{{ route('user.events.cancel', $event) }}" data-confirm="Batalkan pendaftaran event ini?">@csrf @method('DELETE')
                                <button class="text-xs font-semibold text-gray-500 hover:text-red-600">Batalkan</button></form>
                        @endif
                    </div>
                @elseif ($event->isRegistrationOpen())
                    <form method="POST" action="{{ route('user.events.register', $event) }}">@csrf<button class="btn btn-primary btn-sm w-full">Daftar Event</button></form>
                @else
                    <div class="text-center text-xs text-gray-400">Pendaftaran ditutup</div>
                @endif
            </div>
        </div>
    @empty
        <div class="card col-span-full p-10 text-center text-gray-500">Belum ada event.</div>
    @endforelse
</div>
<div class="mt-6">{{ $events->links() }}</div>
@endsection
