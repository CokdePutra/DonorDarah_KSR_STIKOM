@extends('layouts.app')
@php($title = 'Registrasi')
@section('content')
<div class="mx-auto max-w-2xl">
    <div class="card p-6 sm:p-8">
        <h2 class="text-2xl font-extrabold text-gray-900">Registrasi Akun</h2>
        <p class="mt-1 text-sm text-gray-500">Dengan akun, Anda mendapat QR Code personal permanen, riwayat donor, dan sertifikat yang bisa diunduh kapan saja.</p>
        <form method="POST" action="{{ route('register.submit') }}" class="mt-6 grid gap-4 sm:grid-cols-2">
            @csrf
            <div class="sm:col-span-2">
                <label class="label">Nama Lengkap</label>
                <input name="name" value="{{ old('name') }}" class="input" required>
            </div>
            <div>
                <label class="label">NIM / NIK</label>
                <input name="nim" value="{{ old('nim') }}" class="input" required inputmode="numeric" placeholder="NIM untuk mahasiswa, NIK untuk umum">
                <p class="mt-1 text-xs text-gray-400">NIM / NIK tidak dapat diubah setelah registrasi.</p>
            </div>
            <div>
                <label class="label">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" class="input" required>
            </div>
            <div>
                <label class="label">Nomor HP</label>
                <input name="phone" value="{{ old('phone') }}" class="input" required placeholder="08xxxxxxxxxx">
            </div>
            <div>
                <label class="label">Golongan Darah</label>
                <select name="blood_type" class="input" required>
                    @include('partials.select-options', ['items' => config('donor.blood_types'), 'selected' => old('blood_type'), 'placeholder' => '— Pilih —'])
                </select>
            </div>
            <div>
                <label class="label">Program Studi / Umum</label>
                <select name="prodi" class="input" required>
                    @include('partials.select-options', ['items' => config('donor.prodi'), 'selected' => old('prodi'), 'placeholder' => '— Pilih —'])
                </select>
            </div>
            <div>
                <label class="label">Angkatan <span class="font-normal text-gray-400">(opsional)</span></label>
                <select name="angkatan" class="input">
                    @include('partials.select-options', ['items' => range(date('Y'), date('Y') - 8), 'selected' => old('angkatan'), 'placeholder' => '— Kosongkan jika umum —'])
                </select>
            </div>
            <div>
                <label class="label">Password</label>
                <input type="password" name="password" class="input" required minlength="8">
            </div>
            <div>
                <label class="label">Konfirmasi Password</label>
                <input type="password" name="password_confirmation" class="input" required>
            </div>
            <div class="sm:col-span-2">
                <button class="btn btn-primary w-full">Buat Akun</button>
            </div>
        </form>
        <p class="mt-6 text-center text-sm text-gray-500">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-brand-600">Masuk</a></p>
    </div>
</div>
@endsection
