@extends('layouts.admin')
@php($title = 'Pencarian Data Pendonor')
@section('content')
@include('admin.partials-donor-filters', ['filters' => $filters, 'showEvent' => true, 'events' => $events, 'years' => $years])
<div class="mb-3 text-sm text-gray-500">Ditemukan <b class="text-gray-900">{{ $registrations->total() }}</b> data.</div>
<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>Nama</th><th>NIM</th><th>Tipe</th><th>Gol.</th><th>Prodi / Angk.</th><th>Event</th><th>Tanggal</th><th>Status</th><th>Kontak</th></tr></thead>
        <tbody>
        @forelse ($registrations as $r)
            <tr>
                <td class="font-semibold">
                    <a href="{{ $r->user_id ? route('admin.users.show', $r->user_id) : route('admin.guests.show', $r->guest_id) }}" class="hover:text-brand-700">{{ $r->participant_name }}</a>
                    <div class="font-mono text-[11px] text-gray-400">{{ $r->code }}</div>
                </td>
                <td class="font-mono text-xs">{{ $r->participant_nim ?? '-' }}</td>
                <td><span class="badge {{ $r->isGuest() ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' }}">{{ $r->type_label }}</span></td>
                <td class="font-bold text-brand-700">{{ $r->participant_blood }}</td>
                <td class="text-xs">{{ $r->participant_prodi ?? '-' }}{{ $r->participant_angkatan ? ' / '.$r->participant_angkatan : '' }}</td>
                <td class="text-xs"><a href="{{ route('admin.events.show', $r->event) }}" class="hover:text-brand-700">{{ $r->event->name }}</a></td>
                <td class="whitespace-nowrap text-xs">{{ $r->event->date->translatedFormat('d M Y') }}</td>
                <td><span class="badge {{ $r->status_color }}">{{ $r->status_label }}</span></td>
                <td class="text-xs">{{ $r->participant_phone }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="py-10 text-center text-gray-400">Tidak ada data yang sesuai filter.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $registrations->links() }}</div>
@endsection
