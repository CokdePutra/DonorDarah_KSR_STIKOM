@extends('layouts.app')
@php($title = 'QR Code Saya')
@section('content')
<div class="mx-auto max-w-md">
    <div class="card overflow-hidden">
        <div class="bg-gradient-to-br from-brand-600 to-brand-900 p-5 text-center text-white">
            <div class="text-xs uppercase tracking-widest text-white/75">QR Code Personal</div>
            <h1 class="mt-1 text-xl font-extrabold">{{ $user->name }}</h1>
            <div class="text-sm text-white/85">{{ $user->nim }} · {{ $user->prodi }}</div>
        </div>
        <div class="p-6">
            @include('partials.qr', ['payload' => $user->qrPayload(), 'filename' => 'qr-'.$user->nim.'.png', 'caption' => $user->name.' — '.$user->nim])
            <div class="mt-5 grid grid-cols-2 gap-3 text-center">
                <div class="rounded-xl bg-gray-50 p-3"><div class="text-xs text-gray-400">Gol. Darah</div><div class="text-xl font-extrabold text-brand-700">{{ $user->blood_type }}</div></div>
                <div class="rounded-xl bg-gray-50 p-3"><div class="text-xs text-gray-400">Total Donor</div><div class="text-xl font-extrabold">{{ $user->donations()->count() }}x</div></div>
            </div>
            <div class="mt-5 rounded-xl bg-blue-50 p-4 text-sm text-blue-800">
                QR ini <b>permanen</b> dan dapat digunakan berkali-kali untuk setiap event. Cukup tunjukkan kepada panitia saat datang ke lokasi donor.
            </div>
        </div>
    </div>
</div>
@endsection
