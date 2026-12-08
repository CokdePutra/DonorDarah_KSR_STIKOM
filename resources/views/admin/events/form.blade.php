@extends('layouts.admin')
@php($title = $event->exists ? 'Edit Event' : 'Buat Event Baru')
@section('content')
<form method="POST" action="{{ $event->exists ? route('admin.events.update', $event) : route('admin.events.store') }}" class="card max-w-3xl p-6">
    @csrf
    @if ($event->exists) @method('PUT') @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2"><label class="label">Nama Event *</label>
            <input name="name" value="{{ old('name', $event->name) }}" class="input" required placeholder="DONOR DARAH STIKOM BALI 2026"></div>
        <div class="sm:col-span-2"><label class="label">Deskripsi</label>
            <textarea name="description" rows="5" class="input">{{ old('description', $event->description) }}</textarea></div>
        <div><label class="label">Tanggal *</label>
            <input type="date" name="date" value="{{ old('date', $event->date?->format('Y-m-d')) }}" class="input" required></div>
        <div><label class="label">Lokasi *</label>
            <input name="location" value="{{ old('location', $event->location ?? 'Aula ITB STIKOM Bali') }}" class="input" required></div>
        <div><label class="label">Waktu Mulai *</label>
            <input type="time" name="start_time" value="{{ old('start_time', substr($event->start_time ?? '', 0, 5)) }}" class="input" required></div>
        <div><label class="label">Waktu Selesai *</label>
            <input type="time" name="end_time" value="{{ old('end_time', substr($event->end_time ?? '', 0, 5)) }}" class="input" required></div>
        <div><label class="label">Batas Pendaftaran</label>
            <input type="datetime-local" name="registration_deadline" value="{{ old('registration_deadline', $event->registration_deadline?->format('Y-m-d\TH:i')) }}" class="input"></div>
        <div><label class="label">Kuota Peserta (opsional)</label>
            <input type="number" min="1" name="quota" value="{{ old('quota', $event->quota) }}" class="input" placeholder="Tanpa batas"></div>
        <div class="sm:col-span-2"><label class="label">Status Event *</label>
            @php($statusChoice = old('status', $event->status === 'draft' ? 'draft' : 'publish'))
            <div class="grid gap-2 sm:grid-cols-2">
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 p-3 text-sm has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                    <input type="radio" name="status" value="draft" @checked($statusChoice === 'draft') class="mt-0.5 text-brand-600">
                    <span><span class="block font-semibold text-gray-900">Draft</span>
                        <span class="text-xs text-gray-500">Disimpan dulu dan belum tampil di halaman publik.</span></span>
                </label>
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 p-3 text-sm has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                    <input type="radio" name="status" value="publish" @checked($statusChoice === 'publish') class="mt-0.5 text-brand-600">
                    <span><span class="block font-semibold text-gray-900">Publikasikan</span>
                        <span class="text-xs text-gray-500">Status otomatis mengikuti tanggal event.</span></span>
                </label>
            </div>
            <p class="mt-2 text-xs text-gray-400">Setelah dipublikasikan: sebelum hari H = <b>Pendaftaran Dibuka</b>, pada hari H = <b>Berlangsung</b>, setelah tanggal lewat = <b>Selesai</b>.
                @if ($event->exists && $event->status !== 'draft') Status saat ini: <b>{{ $event->status_label }}</b>.@endif</p>
        </div>
    </div>
    <div class="mt-6 flex gap-2">
        <button class="btn btn-primary">{{ $event->exists ? 'Simpan Perubahan' : 'Buat Event' }}</button>
        <a href="{{ $event->exists ? route('admin.events.show', $event) : route('admin.events.index') }}" class="btn btn-light">Batal</a>
    </div>
</form>
@endsection
