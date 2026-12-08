@extends('layouts.admin')
@php($title = 'Dashboard Admin')
@section('content')
<div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
    @foreach ([
        ['Total Mahasiswa', $stats['users'], '🎓', 'bg-blue-50 text-blue-700', route('admin.users.index')],
        ['Total Guest', $stats['guests'], '🧑', 'bg-purple-50 text-purple-700', route('admin.guests.index')],
        ['Total Event', $stats['events'], '📅', 'bg-amber-50 text-amber-700', route('admin.events.index')],
        ['Total Pendonor', $stats['donors'], '🩸', 'bg-brand-50 text-brand-700', route('admin.donors.index')],
    ] as [$label, $value, $icon, $color, $link])
        <a href="{{ $link }}" class="card p-5 transition hover:shadow-md">
            <div class="flex items-center justify-between">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl text-xl {{ $color }}">{{ $icon }}</div>
            </div>
            <div class="mt-3 text-3xl font-extrabold text-gray-900">{{ number_format($value, 0, ',', '.') }}</div>
            <div class="text-sm text-gray-500">{{ $label }}</div>
        </a>
    @endforeach
</div>

<div class="mt-4 grid grid-cols-3 gap-4">
    @foreach ([['Akan Datang', $stats['upcoming'], 'text-green-600', 'open'], ['Berlangsung', $stats['ongoing'], 'text-amber-600', 'ongoing'], ['Selesai', $stats['finished'], 'text-slate-600', 'finished']] as [$l, $v, $c, $s])
        <a href="{{ route('admin.events.index', ['status' => $s]) }}" class="card flex items-center justify-between p-4 hover:shadow-md">
            <span class="text-sm text-gray-500">Event {{ $l }}</span>
            <span class="text-2xl font-extrabold {{ $c }}">{{ $v }}</span>
        </a>
    @endforeach
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-5">
    <div class="card p-5 lg:col-span-2">
        <h2 class="font-bold">Pendonor per Golongan Darah</h2>
        <div class="relative mx-auto mt-4 h-64"><canvas id="bloodChart"></canvas></div>
        <div class="mt-4 grid grid-cols-4 gap-2 text-center">
            @foreach ($byBlood as $bt => $n)
                <a href="{{ route('admin.donors.index', ['blood_type' => $bt]) }}" class="rounded-xl bg-gray-50 p-2 hover:bg-gray-100">
                    <div class="text-lg font-extrabold text-brand-700">{{ $bt }}</div><div class="text-xs text-gray-500">{{ $n }}</div>
                </a>
            @endforeach
        </div>
    </div>
    <div class="card p-5 lg:col-span-3">
        <h2 class="font-bold">Pendonor per Event</h2>
        <div class="relative mt-4 h-80"><canvas id="eventChart"></canvas></div>
    </div>
</div>

<div class="mt-8">
    <div class="mb-3 flex items-center justify-between">
        <h2 class="text-lg font-bold">Event Donor yang Tersedia</h2>
        <a href="{{ route('admin.events.create') }}" class="btn btn-primary btn-sm">+ Buat Event</a>
    </div>
    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($activeEvents as $event)
            @include('admin.partials-event-card', ['event' => $event])
        @empty
            <div class="card col-span-full p-10 text-center text-gray-500">Tidak ada event yang sedang dibuka / berlangsung.</div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chart.umd.min.js') }}"></script>
<script>
    const blood = @json($byBlood);
    new Chart(document.getElementById('bloodChart'), {
        type: 'doughnut',
        data: { labels: Object.keys(blood).map(b => 'Gol. ' + b), datasets: [{ data: Object.values(blood), backgroundColor: ['#dc2626', '#2563eb', '#9333ea', '#f59e0b'], borderWidth: 2, borderColor: '#fff' }] },
        options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } }
    });
    const ev = @json($eventChart);
    new Chart(document.getElementById('eventChart'), {
        type: 'bar',
        data: { labels: ev.map(e => e.name), datasets: [{ label: 'Pendonor', data: ev.map(e => e.n), backgroundColor: '#dc2626', borderRadius: 6, maxBarThickness: 40 }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { ticks: { maxRotation: 45, minRotation: 0 } } } }
    });
</script>
@endpush
