@extends('layouts.admin')
@php($title = 'Manajemen Sertifikat')
@section('content')
<div class="mb-5 rounded-2xl border border-blue-100 bg-blue-50 p-4 text-sm text-blue-900">
    <b>Alur pembuatan sertifikat:</b> 1) Upload template (PNG/JPG) → 2) Atur posisi [NAMA], [NIM], [NO_SERTIFIKAT] → 3) Upload Excel nomor sertifikat (atau penomoran otomatis) → 4) Generate → 5) Sertifikat otomatis muncul di akun User & dapat dikirim via email/link ke Guest.
</div>
<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>Event</th><th>Tanggal</th><th>Status</th><th>Template</th><th>Pendonor</th><th>Sertifikat Dibuat</th><th></th></tr></thead>
        <tbody>
        @forelse ($events as $e)
            <tr>
                <td class="font-semibold">{{ $e->name }}</td>
                <td class="whitespace-nowrap">{{ $e->date->translatedFormat('d M Y') }}</td>
                <td><span class="badge {{ $e->status_color }}">{{ $e->status_label }}</span></td>
                <td>{!! $e->certificateTemplate ? '<span class="badge bg-green-100 text-green-700">Ada</span>' : '<span class="badge bg-gray-100 text-gray-500">Belum</span>' !!}</td>
                <td>{{ $e->donors_count }}</td>
                <td>
                    <div class="flex items-center gap-2">
                        <div class="h-2 w-24 overflow-hidden rounded-full bg-gray-100"><div class="h-full bg-green-500" style="width: {{ $e->donors_count ? round($e->certificates_count / $e->donors_count * 100) : 0 }}%"></div></div>
                        <span class="text-xs">{{ $e->certificates_count }}/{{ $e->donors_count }}</span>
                    </div>
                </td>
                <td class="text-right"><a href="{{ route('admin.certificates.event', $e) }}" class="btn btn-primary btn-sm">Kelola</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="py-10 text-center text-gray-400">Belum ada event.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $events->links() }}</div>
@endsection
