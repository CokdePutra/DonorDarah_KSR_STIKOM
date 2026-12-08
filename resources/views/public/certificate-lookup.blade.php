@extends('layouts.app')
@php($title = 'Cek Sertifikat')
@section('content')
<div class="mx-auto max-w-lg">
    <div class="card p-6 sm:p-8">
        <h1 class="text-2xl font-extrabold text-gray-900">Ambil Sertifikat Donor</h1>
        <p class="mt-1 text-sm text-gray-500">Untuk peserta Guest: masukkan nomor peserta (contoh <span class="font-mono">DB-2026-00125</span>) dan email yang digunakan saat mendaftar.</p>

        @isset($found)
            <div class="mt-6 rounded-2xl border border-green-200 bg-green-50 p-5">
                <div class="text-sm text-green-700">Sertifikat ditemukan 🎉</div>
                <div class="mt-1 text-lg font-bold text-gray-900">{{ $found->participant_name }}</div>
                <div class="text-sm text-gray-600">{{ $found->event->name }}</div>
                <div class="text-sm text-gray-600">Nomor Sertifikat: <b>{{ $found->certificate->number }}</b></div>
                <a href="{{ route('certificate.public.download', $found->certificate->token) }}" class="btn btn-green mt-4 w-full">⬇️ Download Sertifikat</a>
            </div>
        @endisset

        <form method="POST" action="{{ route('certificate.lookup.submit') }}" class="mt-6 space-y-4">
            @csrf
            <div><label class="label">Nomor Peserta</label><input name="code" value="{{ old('code') }}" class="input font-mono uppercase" required placeholder="DB-2026-00125"></div>
            <div><label class="label">Email</label><input type="email" name="email" value="{{ old('email') }}" class="input" required></div>
            <button class="btn btn-primary w-full">Cari Sertifikat</button>
        </form>
        <p class="mt-6 text-center text-xs text-gray-400">Mahasiswa dengan akun dapat mengunduh sertifikat langsung di menu <a href="{{ route('login') }}" class="underline">Sertifikat</a>.</p>
    </div>
</div>
@endsection
