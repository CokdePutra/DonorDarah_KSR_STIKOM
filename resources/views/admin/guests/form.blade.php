@extends('layouts.admin')
@php($title = 'Edit Guest')
@section('content')
<form method="POST" action="{{ route('admin.guests.update', $guest) }}" class="card max-w-3xl p-6">
    @csrf @method('PUT')
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2"><label class="label">Nama *</label><input name="name" value="{{ old('name', $guest->name) }}" class="input" required></div>
        <div><label class="label">NIM</label><input name="nim" value="{{ old('nim', $guest->nim) }}" class="input"></div>
        <div><label class="label">Email *</label><input type="email" name="email" value="{{ old('email', $guest->email) }}" class="input" required></div>
        <div><label class="label">Nomor HP *</label><input name="phone" value="{{ old('phone', $guest->phone) }}" class="input" required></div>
        <div><label class="label">Gol. Darah *</label><select name="blood_type" class="input" required>@include('partials.select-options', ['items' => config('donor.blood_types'), 'selected' => old('blood_type', $guest->blood_type)])</select></div>
        <div class="sm:col-span-2"><label class="label">Instansi</label><input name="institution" value="{{ old('institution', $guest->institution) }}" class="input"></div>
        <div class="sm:col-span-2"><label class="label">Alamat</label><textarea name="address" class="input" rows="2">{{ old('address', $guest->address) }}</textarea></div>
    </div>
    <div class="mt-6 flex gap-2"><button class="btn btn-primary">Simpan</button><a href="{{ route('admin.guests.show', $guest) }}" class="btn btn-light">Batal</a></div>
</form>
@endsection
