@extends('layouts.admin')
@php($title = 'Guest: '.$guest->name)
@section('actions')
    <a href="{{ route('admin.guests.edit', $guest) }}" class="btn btn-light btn-sm">✏️ Edit</a>
@endsection
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="card p-6">
        <div class="flex items-center gap-4">
            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-purple-600 text-2xl font-extrabold text-white">{{ $guest->blood_type ?? '?' }}</div>
            <div><div class="text-lg font-bold">{{ $guest->name }}</div><span class="badge bg-purple-100 text-purple-700">Guest</span></div>
        </div>
        <dl class="mt-5 space-y-2 text-sm">
            @foreach (['NIM' => $guest->nim, 'Email' => $guest->email, 'No. HP' => $guest->phone, 'Instansi' => $guest->institution, 'Alamat' => $guest->address] as $k => $v)
                <div class="flex justify-between gap-3 border-b border-gray-50 pb-2"><dt class="text-gray-500">{{ $k }}</dt><dd class="text-right font-semibold">{{ $v ?: '-' }}</dd></div>
            @endforeach
        </dl>
        <form method="POST" action="{{ route('admin.guests.destroy', $guest) }}" class="mt-5" data-confirm="Hapus guest {{ $guest->name }} beserta riwayatnya?">@csrf @method('DELETE')
            <button class="btn btn-light btn-sm w-full text-red-600">Hapus Guest</button></form>
    </div>
    <div class="lg:col-span-2">
        <h2 class="mb-3 text-lg font-bold">Riwayat Event & Donor</h2>
        @include('admin.partials-history-table', ['registrations' => $guest->registrations->sortByDesc(fn ($r) => $r->event->date)])
        <div class="mt-4 flex flex-wrap gap-2">
            @foreach ($guest->registrations as $r)
                <a href="{{ route('guest.ticket', $r->token) }}" target="_blank" class="btn btn-light btn-sm">🎫 Tiket {{ $r->code }}</a>
            @endforeach
        </div>
    </div>
</div>
@endsection
