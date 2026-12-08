@extends('layouts.app')
@php($title = 'Beranda')
@section('content')
<section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-600 to-brand-900 px-6 py-12 text-white sm:px-12 sm:py-16">
    <svg class="absolute -right-10 -top-10 h-72 w-72 text-white/10" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.5c-.3 0-.6.1-.8.4C9.6 5 5 11 5 15a7 7 0 0 0 14 0c0-4-4.6-10-6.2-12.1-.2-.3-.5-.4-.8-.4Z"/></svg>
    <div class="relative max-w-2xl">
        <span class="badge bg-white/15 text-white">❤️ Setetes darah, sejuta harapan</span>
        <h1 class="mt-4 text-3xl font-extrabold leading-tight sm:text-5xl">Donor Darah<br>ITB STIKOM Bali</h1>
        <p class="mt-4 text-white/85 sm:text-lg">Daftar event donor darah, tunjukkan QR Code di lokasi, dan dapatkan sertifikat donor Anda secara digital.</p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="#event" class="btn bg-white text-brand-700 hover:bg-brand-50">Lihat Event</a>
            @guest<a href="{{ route('register') }}" class="btn border border-white/40 text-white hover:bg-white/10">Buat Akun</a>@endguest
            <a href="{{ route('certificate.lookup') }}" class="btn border border-white/40 text-white hover:bg-white/10">Cek Sertifikat</a>
        </div>
        <div class="mt-8 flex gap-8">
            <div><div class="text-3xl font-extrabold">{{ number_format($stats['donors'], 0, ',', '.') }}</div><div class="text-sm text-white/75">Kantong darah terkumpul</div></div>
            <div><div class="text-3xl font-extrabold">{{ $stats['events'] }}</div><div class="text-sm text-white/75">Event terselenggara</div></div>
        </div>
    </div>
</section>

<section id="event" class="mt-10">
    <h2 class="text-xl font-extrabold text-gray-900">Event yang Sedang Dibuka</h2>
    <p class="text-sm text-gray-500">Mahasiswa dengan akun cukup klik daftar; peserta tanpa akun dapat mengisi formulir Guest.</p>
    <div class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($events as $event)
            @include('partials.event-card', ['event' => $event])
        @empty
            <div class="card col-span-full p-10 text-center text-gray-500">Belum ada event yang dibuka. Nantikan event berikutnya!</div>
        @endforelse
    </div>
</section>

<section class="mt-10 grid gap-5 md:grid-cols-3">
    @foreach ([['1','Daftar','Buat akun atau isi formulir Guest pada halaman event.'],['2','Tunjukkan QR','Saat datang, tunjukkan QR Code kepada panitia untuk dipindai & diverifikasi.'],['3','Dapatkan Sertifikat','Setelah donor, sertifikat bisa diunduh di akun atau dikirim melalui email.']] as [$n,$h,$p])
        <div class="card p-5">
            <div class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-100 font-extrabold text-brand-700">{{ $n }}</div>
            <h3 class="mt-3 font-bold">{{ $h }}</h3>
            <p class="mt-1 text-sm text-gray-600">{{ $p }}</p>
        </div>
    @endforeach
</section>

@if ($past->isNotEmpty())
<section class="mt-10">
    <h2 class="text-xl font-extrabold text-gray-900">Event Sebelumnya</h2>
    <div class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($past as $event)
            @include('partials.event-card', ['event' => $event])
        @endforeach
    </div>
</section>
@endif
@endsection
