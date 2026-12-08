{{-- Filter pendonor. Variabel: $filters, $showEvent (bool), $events, $years --}}
<form class="card mb-5 p-4" x-data>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6">
        <input name="q" value="{{ $filters['q'] ?? '' }}" class="input sm:col-span-2" placeholder="Cari nama / NIM / kode / email...">
        @if (!empty($showEvent))
            <select name="event_id" class="input">
                <option value="">Semua event</option>
                @foreach ($events as $e)<option value="{{ $e->id }}" @selected(($filters['event_id'] ?? '') == $e->id)>{{ $e->name }}</option>@endforeach
            </select>
            <select name="year" class="input">
                <option value="">Semua tahun</option>
                @foreach ($years as $y)<option value="{{ $y }}" @selected(($filters['year'] ?? '') == $y)>{{ $y }}</option>@endforeach
            </select>
            <select name="month" class="input">
                <option value="">Semua bulan</option>
                @foreach (range(1, 12) as $m)<option value="{{ $m }}" @selected(($filters['month'] ?? '') == $m)>{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}</option>@endforeach
            </select>
        @endif
        <select name="blood_type" class="input">@include('partials.select-options', ['items' => config('donor.blood_types'), 'selected' => $filters['blood_type'] ?? '', 'placeholder' => 'Semua gol. darah'])</select>
        <select name="prodi" class="input">@include('partials.select-options', ['items' => config('donor.prodi'), 'selected' => $filters['prodi'] ?? '', 'placeholder' => 'Semua prodi'])</select>
        <select name="angkatan" class="input">@include('partials.select-options', ['items' => range(date('Y'), date('Y') - 8), 'selected' => $filters['angkatan'] ?? '', 'placeholder' => 'Semua angkatan'])</select>
        <select name="type" class="input">@include('partials.select-options', ['items' => ['user' => 'User', 'guest' => 'Guest'], 'selected' => $filters['type'] ?? '', 'placeholder' => 'User & Guest'])</select>
        <select name="status" class="input">
            <option value="" @selected(($filters['status'] ?? '') === '')>Semua status</option>
            @foreach (\App\Models\Registration::STATUSES as $k => $v)<option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $v }}</option>@endforeach
        </select>
    </div>
    <div class="mt-3 flex flex-wrap gap-2">
        <button class="btn btn-dark btn-sm">🔎 Terapkan Filter</button>
        <a href="{{ url()->current() }}" class="btn btn-light btn-sm">Reset</a>
        <div class="flex-1"></div>
        @php($exportParams = array_filter($filters, fn ($v) => $v !== null && $v !== '') + (($filters['status'] ?? null) === '' ? ['status' => ''] : []))
        <a href="{{ route('admin.donors.export', $exportParams + ($exportExtra ?? []) + ['format' => 'xlsx']) }}" class="btn btn-green btn-sm">📥 Export Excel</a>
        <a href="{{ route('admin.donors.export', $exportParams + ($exportExtra ?? []) + ['format' => 'csv']) }}" class="btn btn-light btn-sm">📄 Export CSV</a>
    </div>
</form>
