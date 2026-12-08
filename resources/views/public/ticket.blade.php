@extends('layouts.app')
@php($title = 'Tiket '.$registration->code)
@section('content')
<div class="mx-auto max-w-md space-y-6">
    @if ($queueInit)
        @include('partials.my-queue', ['event' => $registration->event, 'statusUrl' => route('guest.ticket.queue', $registration->token), 'initial' => $queueInit])
    @endif
    <div class="card overflow-hidden">
        <div class="bg-gradient-to-br from-brand-600 to-brand-900 p-5 text-center text-white">
            <div class="text-xs uppercase tracking-widest text-white/75">Tiket Peserta Guest</div>
            <h1 class="mt-1 text-lg font-extrabold">{{ $registration->event->name }}</h1>
            <div class="mt-1 text-sm text-white/85">📅 {{ $registration->event->date->translatedFormat('d F Y') }} · ⏰ {{ $registration->event->time_range }}</div>
            <div class="text-sm text-white/85">📍 {{ $registration->event->location }}</div>
        </div>
        <div class="p-6">
            @include('partials.qr', ['payload' => $registration->qrPayload(), 'filename' => 'tiket-'.$registration->code.'.png', 'caption' => $registration->code])
            <div class="mt-5 text-center">
                <div class="text-xs uppercase text-gray-400">Nomor Peserta</div>
                <div class="font-mono text-2xl font-extrabold tracking-wider text-gray-900">{{ $registration->code }}</div>
                <div class="mt-2 font-semibold">{{ $registration->guest->name }}</div>
                <div class="text-sm text-gray-500">Gol. Darah {{ $registration->guest->blood_type }} · {{ $registration->guest->email }}</div>
                <span class="badge mt-3 {{ $registration->status_color }}">{{ $registration->status_label }}</span>
            </div>
            <div class="mt-6 rounded-xl bg-amber-50 p-4 text-sm text-amber-800">
                <b>Penting:</b> Simpan halaman ini (bookmark / screenshot) atau catat nomor peserta. QR ini hanya berlaku untuk event ini.
            </div>
            @if ($registration->certificate?->isGenerated())
                <a href="{{ route('certificate.public.download', $registration->certificate->token) }}" class="btn btn-green mt-4 w-full">⬇️ Download Sertifikat</a>
            @else
                <p class="mt-4 text-center text-xs text-gray-400">Sertifikat dapat diambil di halaman <a class="underline" href="{{ route('certificate.lookup') }}">Cek Sertifikat</a> setelah dibuat panitia.</p>
            @endif
        </div>
    </div>
</div>
@endsection
