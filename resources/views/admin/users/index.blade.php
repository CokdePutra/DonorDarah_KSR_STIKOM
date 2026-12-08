@extends('layouts.admin')
@php($title = 'Manajemen User / Mahasiswa')
@section('actions')
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">+ Tambah User</a>
@endsection
@section('content')
<form class="card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6">
    <input name="q" value="{{ request('q') }}" class="input lg:col-span-2" placeholder="Cari nama / NIM / email...">
    <select name="prodi" class="input">@include('partials.select-options', ['items' => config('donor.prodi'), 'selected' => request('prodi'), 'placeholder' => 'Semua prodi'])</select>
    <select name="angkatan" class="input">@include('partials.select-options', ['items' => range(date('Y'), date('Y') - 8), 'selected' => request('angkatan'), 'placeholder' => 'Semua angkatan'])</select>
    <select name="blood_type" class="input">@include('partials.select-options', ['items' => config('donor.blood_types'), 'selected' => request('blood_type'), 'placeholder' => 'Gol. darah'])</select>
    <div class="flex gap-2">
        <select name="active" class="input">@include('partials.select-options', ['items' => ['1' => 'Aktif', '0' => 'Nonaktif'], 'selected' => request('active'), 'placeholder' => 'Status', 'assoc' => true])</select>
        <button class="btn btn-dark">Cari</button>
    </div>
</form>
<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>Nama</th><th>NIM</th><th>Prodi</th><th>Angk.</th><th>Gol.</th><th>Jumlah Donor</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($users as $u)
            <tr>
                <td><a href="{{ route('admin.users.show', $u) }}" class="font-semibold hover:text-brand-700">{{ $u->name }}</a><div class="text-xs text-gray-400">{{ $u->email }}</div></td>
                <td class="font-mono text-xs">{{ $u->nim }}</td>
                <td class="text-xs">{{ $u->prodi }}</td>
                <td>{{ $u->angkatan }}</td>
                <td class="font-bold text-brand-700">{{ $u->blood_type }}</td>
                <td>{{ $u->donations_count }}x</td>
                <td><span class="badge {{ $u->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="whitespace-nowrap text-right">
                    <a href="{{ route('admin.users.show', $u) }}" class="btn btn-light btn-sm">Detail</a>
                    <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-light btn-sm">Edit</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="py-10 text-center text-gray-400">Tidak ada user yang sesuai.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
