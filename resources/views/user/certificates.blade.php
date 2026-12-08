@extends('layouts.app')
@php($title = 'Sertifikat')
@section('content')
<h1 class="text-2xl font-extrabold text-gray-900">Sertifikat Saya</h1>
<p class="text-sm text-gray-500">Sertifikat yang sudah dibuat panitia dapat diunduh kapan saja.</p>
<div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
    @forelse ($certificates as $c)
        <div class="card p-5">
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-2xl">🏅</div>
            <h3 class="mt-3 font-bold">Sertifikat {{ $c->registration->event->name }}</h3>
            <div class="mt-1 text-sm text-gray-500">📅 {{ $c->registration->event->date->translatedFormat('d F Y') }}</div>
            <div class="mt-2 text-sm">Nomor Sertifikat: <span class="font-mono font-semibold">{{ $c->number }}</span></div>
            <a href="{{ route('user.certificates.download', $c) }}" class="btn btn-primary mt-4 w-full">⬇️ Download Sertifikat</a>
        </div>
    @empty
        <div class="card col-span-full p-10 text-center text-gray-500">Belum ada sertifikat. Sertifikat muncul setelah Anda berhasil donor dan panitia membuat sertifikat.</div>
    @endforelse
</div>
@endsection
