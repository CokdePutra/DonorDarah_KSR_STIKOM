@extends('layouts.admin')
@php($title = 'Manajemen Event')
@section('actions')
    <a href="{{ route('admin.events.create') }}" class="btn btn-primary btn-sm">+ Buat Event</a>
@endsection
@section('content')
<form class="card mb-6 flex flex-col gap-3 p-4 sm:flex-row">
    <input name="q" value="{{ request('q') }}" class="input sm:max-w-xs" placeholder="Cari nama event...">
    <select name="status" class="input sm:max-w-[220px]">@include('partials.select-options', ['items' => \App\Models\Event::STATUSES, 'selected' => request('status'), 'placeholder' => 'Semua status', 'assoc' => true])</select>
    <button class="btn btn-dark">Filter</button>
    @if ($filtered)<a href="{{ route('admin.events.index') }}" class="btn btn-light">Reset</a>@endif
</form>


@if ($total === 0)
    <div class="card p-10 text-center text-gray-500">
        @if ($filtered) Tidak ada event yang cocok dengan filter.
        @else Belum ada event. <a class="font-semibold text-brand-600" href="{{ route('admin.events.create') }}">Buat event pertama</a>.@endif
    </div>
@else
    @foreach ($sections as [$label, $desc, $items, $dot, $empty])
        @continue($filtered && $items->isEmpty())
        <section class="mb-10">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-2 border-b border-gray-200 pb-3">
                <div>
                    <h2 class="flex items-center gap-2 text-lg font-bold text-gray-900">
                        <span class="h-2.5 w-2.5 rounded-full {{ $dot }}"></span>{{ $label }}
                        <span class="badge bg-gray-100 text-gray-600">{{ $items instanceof \Illuminate\Pagination\LengthAwarePaginator ? $items->total() : $items->count() }}</span>
                    </h2>
                    <p class="text-sm text-gray-500">{{ $desc }}</p>
                </div>
            </div>
            @if ($items->isEmpty())
                <div class="rounded-2xl border border-dashed border-gray-300 p-6 text-center text-sm text-gray-400">{{ $empty }}</div>
            @else
                <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($items as $event)
                        @include('admin.partials-event-card', ['event' => $event])
                    @endforeach
                </div>
            @endif
            @if ($items instanceof \Illuminate\Pagination\LengthAwarePaginator && $items->hasPages())
                <div class="mt-5">{{ $items->links() }}</div>
            @endif
        </section>
    @endforeach
@endif
@endsection
