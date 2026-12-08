@extends('layouts.admin')
@php($title = $user->name.' – '.$user->nim)
@section('actions')
    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-light btn-sm">✏️ Edit</a>
@endsection
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="card p-6">
        <div class="flex items-center gap-4">
            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-600 text-2xl font-extrabold text-white">{{ $user->blood_type ?? '?' }}</div>
            <div>
                <div class="text-lg font-bold">{{ $user->name }}</div>
                <span class="badge {{ $user->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
            </div>
        </div>
        <dl class="mt-5 space-y-2 text-sm">
            @foreach (['NIM' => $user->nim, 'Email' => $user->email, 'No. HP' => $user->phone, 'Program Studi' => $user->prodi, 'Angkatan' => $user->angkatan, 'Terdaftar' => $user->created_at->translatedFormat('d M Y')] as $k => $v)
                <div class="flex justify-between gap-3 border-b border-gray-50 pb-2"><dt class="text-gray-500">{{ $k }}</dt><dd class="text-right font-semibold">{{ $v ?? '-' }}</dd></div>
            @endforeach
        </dl>
        <div class="mt-5 grid grid-cols-2 gap-3 text-center">
            <div class="rounded-xl bg-brand-50 p-3"><div class="text-2xl font-extrabold text-brand-700">{{ $registrations->where('status', 'donated')->count() }}</div><div class="text-xs text-gray-500">Total Donor</div></div>
            <div class="rounded-xl bg-amber-50 p-3"><div class="text-2xl font-extrabold text-amber-700">{{ $registrations->filter(fn ($r) => $r->certificate?->isGenerated())->count() }}</div><div class="text-xs text-gray-500">Sertifikat</div></div>
        </div>
        <div class="mt-5 flex gap-2">
            <form method="POST" action="{{ route('admin.users.toggle', $user) }}" class="flex-1" data-confirm="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $user->name }}?">@csrf @method('PATCH')
                <button class="btn {{ $user->is_active ? 'btn-light' : 'btn-green' }} w-full btn-sm">{{ $user->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}</button></form>
            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="Hapus user {{ $user->name }} beserta seluruh riwayat donornya?">@csrf @method('DELETE')
                <button class="btn btn-light btn-sm text-red-600">Hapus</button></form>
        </div>
    </div>
    <div class="lg:col-span-2">
        <h2 class="mb-3 text-lg font-bold">Riwayat Donor</h2>
        @include('admin.partials-history-table', ['registrations' => $registrations])
    </div>
</div>
@endsection
