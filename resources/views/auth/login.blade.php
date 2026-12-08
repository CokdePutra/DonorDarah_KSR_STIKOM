@extends('layouts.app')
@php($title = 'Masuk')
@section('content')
<div class="mx-auto max-w-md">
    <div class="card p-6 sm:p-8">
        <h2 class="text-2xl font-extrabold text-gray-900">Masuk Akun</h2>
        <p class="mt-1 text-sm text-gray-500">Gunakan email atau NIM / NIK yang sudah terdaftar.</p>
        <form method="POST" action="{{ route('login.submit') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="label">Email / NIM / NIK</label>
                <input name="login" value="{{ old('login') }}" class="input" required autofocus placeholder="contoh: 230030040">
            </div>
            <div x-data="{s:false}">
                <label class="label">Password</label>
                <div class="relative">
                    <input :type="s?'text':'password'" name="password" class="input pr-16" required>
                    <button type="button" @click="s=!s" class="absolute right-3 top-2.5 text-xs font-semibold text-gray-500" x-text="s?'Sembunyi':'Lihat'"></button>
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm text-gray-600"><input type="checkbox" name="remember" class="rounded text-brand-600"> Ingat saya</label>
            <button class="btn btn-primary w-full">Masuk</button>
        </form>
        <p class="mt-6 text-center text-sm text-gray-500">Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-brand-600">Daftar sekarang</a></p>
        <p class="mt-2 text-center text-xs text-gray-400">Tidak ingin membuat akun? Anda tetap bisa <a href="{{ route('home') }}" class="underline">mendaftar event sebagai Guest</a>.</p>
    </div>
</div>
@endsection
