@extends('layouts.app')
@php($title = 'Profil')
@section('content')
<h1 class="text-2xl font-extrabold text-gray-900">Profil Saya</h1>
<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <div class="card p-6 lg:col-span-2">
        <h2 class="font-bold">Data Pribadi</h2>
        <form method="POST" action="{{ route('user.profile.update') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
            @csrf @method('PUT')
            <div class="sm:col-span-2"><label class="label">Nama</label><input name="name" value="{{ old('name', $user->name) }}" class="input" required></div>
            <div>
                <label class="label">NIM</label>
                <input value="{{ $user->nim }}" class="input bg-gray-100 text-gray-500" disabled>
                <p class="mt-1 text-xs text-gray-400">NIM adalah identitas utama dan hanya dapat diubah oleh panitia.</p>
            </div>
            <div><label class="label">Email</label><input type="email" name="email" value="{{ old('email', $user->email) }}" class="input" required></div>
            <div><label class="label">Nomor HP</label><input name="phone" value="{{ old('phone', $user->phone) }}" class="input" required></div>
            <div><label class="label">Golongan Darah</label>
                <select name="blood_type" class="input">@include('partials.select-options', ['items' => config('donor.blood_types'), 'selected' => old('blood_type', $user->blood_type)])</select></div>
            <div><label class="label">Program Studi</label>
                <select name="prodi" class="input">@include('partials.select-options', ['items' => config('donor.prodi'), 'selected' => old('prodi', $user->prodi)])</select></div>
            <div><label class="label">Angkatan</label>
                <select name="angkatan" class="input">@include('partials.select-options', ['items' => range(date('Y'), date('Y') - 8), 'selected' => old('angkatan', $user->angkatan), 'placeholder' => '— Kosongkan jika umum —'])</select></div>
            <div class="sm:col-span-2"><button class="btn btn-primary">Simpan Perubahan</button></div>
        </form>
    </div>
    <div class="card p-6">
        <h2 class="font-bold">Ubah Password</h2>
        <form method="POST" action="{{ route('user.password.update') }}" class="mt-4 space-y-4">
            @csrf @method('PUT')
            <div><label class="label">Password Saat Ini</label><input type="password" name="current_password" class="input" required></div>
            <div><label class="label">Password Baru</label><input type="password" name="password" class="input" required minlength="8"></div>
            <div><label class="label">Konfirmasi Password Baru</label><input type="password" name="password_confirmation" class="input" required></div>
            <button class="btn btn-dark w-full">Ubah Password</button>
        </form>
    </div>
</div>
@endsection
