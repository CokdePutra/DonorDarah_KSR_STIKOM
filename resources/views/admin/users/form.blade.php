@extends('layouts.admin')
@php($title = $user->exists ? 'Edit User' : 'Tambah User')
@section('content')
<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card max-w-3xl p-6">
    @csrf
    @if ($user->exists) @method('PUT') @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2"><label class="label">Nama *</label><input name="name" value="{{ old('name', $user->name) }}" class="input" required></div>
        <div><label class="label">NIM *</label><input name="nim" value="{{ old('nim', $user->nim) }}" class="input" required></div>
        <div><label class="label">Email *</label><input type="email" name="email" value="{{ old('email', $user->email) }}" class="input" required></div>
        <div><label class="label">Nomor HP</label><input name="phone" value="{{ old('phone', $user->phone) }}" class="input"></div>
        <div><label class="label">Golongan Darah *</label><select name="blood_type" class="input" required>@include('partials.select-options', ['items' => config('donor.blood_types'), 'selected' => old('blood_type', $user->blood_type), 'placeholder' => '—'])</select></div>
        <div><label class="label">Program Studi *</label><select name="prodi" class="input" required>@include('partials.select-options', ['items' => config('donor.prodi'), 'selected' => old('prodi', $user->prodi), 'placeholder' => '—'])</select></div>
        <div><label class="label">Angkatan</label><select name="angkatan" class="input">@include('partials.select-options', ['items' => range(date('Y'), date('Y') - 10), 'selected' => old('angkatan', $user->angkatan), 'placeholder' => '—'])</select></div>
        <div><label class="label">{{ $user->exists ? 'Password Baru (kosongkan jika tidak diubah)' : 'Password *' }}</label>
            <input type="password" name="password" class="input" {{ $user->exists ? '' : 'required' }} minlength="8"></div>
        <label class="flex items-center gap-2 self-end pb-2 text-sm font-semibold"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))> Akun aktif</label>
    </div>
    <div class="mt-6 flex gap-2">
        <button class="btn btn-primary">Simpan</button>
        <a href="{{ $user->exists ? route('admin.users.show', $user) : route('admin.users.index') }}" class="btn btn-light">Batal</a>
    </div>
</form>
@endsection
