@extends('layouts.app')
@php($title = 'Riwayat Donor')
@section('content')
<div class="flex items-end justify-between">
    <div>
        <h1 class="text-2xl font-extrabold text-gray-900">Riwayat Donor</h1>
        <p class="text-sm text-gray-500">Total berhasil donor: <b class="text-brand-700">{{ $total }} kali</b></p>
    </div>
</div>
<div class="card mt-6 overflow-x-auto">
    <table class="table">
        <thead><tr><th>Event</th><th>Tanggal</th><th>Lokasi</th><th>Kode</th><th>Status</th><th>Sertifikat</th></tr></thead>
        <tbody>
        @forelse ($registrations as $r)
            <tr>
                <td class="font-semibold">{{ $r->event->name }}</td>
                <td class="whitespace-nowrap">{{ $r->event->date->translatedFormat('d M Y') }}</td>
                <td>{{ $r->event->location }}</td>
                <td class="font-mono text-xs">{{ $r->code }}</td>
                <td><span class="badge {{ $r->status_color }}">{{ $r->status_label }}</span></td>
                <td>
                    @if ($r->certificate?->isGenerated())
                        <a href="{{ route('user.certificates.download', $r->certificate) }}" class="btn btn-light btn-sm">⬇️ Download</a>
                    @else
                        <span class="text-xs text-gray-400">{{ $r->status === 'donated' ? 'Belum tersedia' : '-' }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-10 text-center text-gray-400">Belum ada riwayat donor.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $registrations->links() }}</div>
@endsection
