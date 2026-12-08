@extends('layouts.admin')
@php($title = 'Manajemen Guest')
@section('content')
<form class="card mb-5 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
    <input name="q" value="{{ request('q') }}" class="input lg:col-span-2" placeholder="Cari nama / NIM / email / HP...">
    <select name="event_id" class="input"><option value="">Semua event</option>
        @foreach ($events as $e)<option value="{{ $e->id }}" @selected(request('event_id') == $e->id)>{{ $e->name }}</option>@endforeach</select>
    <select name="blood_type" class="input">@include('partials.select-options', ['items' => config('donor.blood_types'), 'selected' => request('blood_type'), 'placeholder' => 'Gol. darah'])</select>
    <button class="btn btn-dark">Cari</button>
</form>
<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>Nama</th><th>NIM</th><th>Kontak</th><th>Gol.</th><th>Event Diikuti</th><th>Status Donor</th><th>Sertifikat</th><th></th></tr></thead>
        <tbody>
        @forelse ($guests as $g)
            @php($last = $g->registrations->sortByDesc('id')->first())
            <tr>
                <td><a href="{{ route('admin.guests.show', $g) }}" class="font-semibold hover:text-brand-700">{{ $g->name }}</a><div class="text-xs text-gray-400">{{ $g->institution }}</div></td>
                <td class="font-mono text-xs">{{ $g->nim ?? '-' }}</td>
                <td class="text-xs">{{ $g->email }}<br>{{ $g->phone }}</td>
                <td class="font-bold text-brand-700">{{ $g->blood_type }}</td>
                <td class="text-xs">{{ $g->registrations->map(fn ($r) => $r->event->name)->implode(', ') ?: '-' }}</td>
                <td>@if ($last)<span class="badge {{ $last->status_color }}">{{ $last->status_label }}</span>@endif
                    <div class="text-[11px] text-gray-400">{{ $g->donations_count }}x donor</div></td>
                <td class="text-xs">{{ $g->registrations->filter(fn ($r) => $r->certificate?->isGenerated())->count() }} file</td>
                <td class="whitespace-nowrap text-right"><a href="{{ route('admin.guests.show', $g) }}" class="btn btn-light btn-sm">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="py-10 text-center text-gray-400">Belum ada data guest.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $guests->links() }}</div>
@endsection
