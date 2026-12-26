@extends('layouts.admin')
@php($title = 'Sertifikat — '.$event->name)
@section('actions')
    <a href="{{ route('admin.certificates.index') }}" class="btn btn-light btn-sm">&larr; Semua Event</a>
@endsection
@section('content')
<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach ([['Pendonor', $summary['donors'], 'text-gray-900'], ['Punya Nomor', $summary['numbered'], 'text-blue-600'], ['Sudah Digenerate', $summary['generated'], 'text-green-600'], ['Terkirim Email', $summary['emailed'], 'text-amber-600']] as [$l, $v, $c])
        <div class="card p-4"><div class="text-sm text-gray-500">{{ $l }}</div><div class="text-2xl font-extrabold {{ $c }}">{{ $v }}</div></div>
    @endforeach
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-5">
    {{-- STEP 1 & 2: Template + layout --}}
    <div class="space-y-6 xl:col-span-3">
        <div class="card p-5">
            <h2 class="font-bold">1. Upload Template Sertifikat</h2>
            <p class="text-sm text-gray-500">Gambar desain sertifikat kosong (PNG/JPG, maks 5 MB, disarankan rasio A4 mis. 3508×2480 px).</p>
            <form method="POST" action="{{ route('admin.certificates.template', $event) }}" enctype="multipart/form-data" class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <div class="flex-1"><input type="file" name="template" accept="image/png,image/jpeg" class="input" required></div>
                <select name="orientation" class="input sm:w-40">
                    <option value="landscape" @selected(($template->orientation ?? 'landscape') === 'landscape')>Landscape</option>
                    <option value="portrait" @selected(($template->orientation ?? '') === 'portrait')>Portrait</option>
                </select>
                <button class="btn btn-dark">{{ $template ? 'Ganti Template' : 'Upload' }}</button>
            </form>
        </div>

        @if ($template)
        <form method="POST" action="{{ route('admin.certificates.layout', $event) }}" class="card p-5"
              x-data="layoutEditor(@js($layout), @js($samples), @js($template->orientation))">
            @csrf @method('PUT')
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-bold">2. Atur Posisi Teks</h2>
                    <p class="text-sm text-gray-500">Klik pada gambar untuk memindahkan field yang dipilih. Posisi dalam persen (X = kiri→kanan, Y = atas→bawah).</p>
                </div>
                <select name="orientation" x-model="orientation" class="input w-36"><option value="landscape">Landscape</option><option value="portrait">Portrait</option></select>
            </div>

            <div x-ref="stage" @click="place($event)" class="relative mt-4 w-full cursor-crosshair overflow-hidden rounded-lg border border-gray-200 bg-gray-100"
                 :style="`aspect-ratio: ${orientation === 'portrait' ? '595.28 / 841.89' : '841.89 / 595.28'}`">
                <img src="{{ route('admin.certificates.template.image', $event) }}?v={{ $template->updated_at->timestamp }}" class="absolute inset-0 h-full w-full select-none" draggable="false" alt="template">
                <template x-for="(f, key) in layout" :key="key">
                    <div x-show="f.enabled" class="pointer-events-none absolute whitespace-nowrap leading-none"
                         :class="active === key ? 'outline outline-2 outline-offset-2 outline-blue-500' : ''"
                         :style="`left:${f.x}%; top:${f.y}%; transform: translate(${f.align === 'center' ? '-50%' : '0'}, -50%); font-size:${f.size * scale}px; color:${f.color}; font-weight:${f.bold ? 700 : 400}; font-family:${css(f.font)}`"
                         x-text="(f.prefix || '') + samples[key]"></div>
                </template>
            </div>

            <div class="mt-4 space-y-2">
                @foreach ($fields as $key => $f)
                    <div class="rounded-xl border p-3" :class="active === '{{ $key }}' ? 'border-blue-400 bg-blue-50/40' : 'border-gray-200'">
                        <div class="flex flex-wrap items-center gap-3">
                            <label class="flex items-center gap-2 text-sm font-semibold">
                                <input type="checkbox" name="layout[{{ $key }}][enabled]" value="1" x-model="layout.{{ $key }}.enabled"> {{ $f['label'] }}
                            </label>
                            <button type="button" @click="active='{{ $key }}'" class="ml-auto text-xs font-semibold" :class="active === '{{ $key }}' ? 'text-blue-600' : 'text-gray-500'">
                                <span x-text="active === '{{ $key }}' ? '● Dipilih (klik gambar)' : 'Pilih untuk diposisikan'"></span></button>
                        </div>
                        <div class="mt-2 grid grid-cols-3 gap-2 sm:grid-cols-9" x-show="layout.{{ $key }}.enabled">
                            <div><label class="text-[11px] text-gray-500">X %</label><input type="number" step="0.1" min="0" max="100" name="layout[{{ $key }}][x]" x-model.number="layout.{{ $key }}.x" class="input !py-1"></div>
                            <div><label class="text-[11px] text-gray-500">Y %</label><input type="number" step="0.1" min="0" max="100" name="layout[{{ $key }}][y]" x-model.number="layout.{{ $key }}.y" class="input !py-1"></div>
                            <div><label class="text-[11px] text-gray-500">Ukuran (pt)</label><input type="number" step="0.5" min="6" max="120" name="layout[{{ $key }}][size]" x-model.number="layout.{{ $key }}.size" class="input !py-1"></div>
                            <div><label class="text-[11px] text-gray-500">Warna</label><input type="color" name="layout[{{ $key }}][color]" x-model="layout.{{ $key }}.color" class="h-[34px] w-full rounded-lg border border-gray-300"></div>
                            <div class="sm:col-span-2"><label class="text-[11px] text-gray-500">Rata</label><select name="layout[{{ $key }}][align]" x-model="layout.{{ $key }}.align" class="input !py-1"><option value="center">Tengah</option><option value="left">Kiri</option></select></div>
                            <div class="col-span-2"><label class="text-[11px] text-gray-500">Font</label><select name="layout[{{ $key }}][font]" x-model="layout.{{ $key }}.font" class="input !py-1">
                                @foreach (['DejaVu Sans', 'DejaVu Serif', 'Helvetica', 'Times-Roman', 'Courier'] as $font)<option>{{ $font }}</option>@endforeach</select></div>
                            <div><label class="text-[11px] text-gray-500">Tebal</label><label class="flex h-[34px] items-center"><input type="checkbox" name="layout[{{ $key }}][bold]" value="1" x-model="layout.{{ $key }}.bold"></label></div>
                            <div class="col-span-3 sm:col-span-9"><label class="text-[11px] text-gray-500">Teks awalan (opsional, mis. "NIM: ")</label><input name="layout[{{ $key }}][prefix]" x-model="layout.{{ $key }}.prefix" class="input !py-1"></div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <button class="btn btn-primary">💾 Simpan Tata Letak</button>
                <button name="preview" value="1" formtarget="_blank" class="btn btn-light">👁️ Simpan & Preview PDF</button>
            </div>
        </form>
        @endif
    </div>

    {{-- STEP 3 & 4 --}}
    <div class="space-y-6 xl:col-span-2">
        <div class="card p-5">
            <h2 class="font-bold">3. Nomor Sertifikat</h2>
            <p class="text-sm text-gray-500">Upload Excel berisi kolom <code class="rounded bg-gray-100 px-1">NIM</code> atau <code class="rounded bg-gray-100 px-1">KODE_PESERTA</code> (atau <code class="rounded bg-gray-100 px-1">Nama Peserta</code>) dan <code class="rounded bg-gray-100 px-1">No. Sertif</code>. Gunakan tombol di bawah untuk mengunduh format berisi daftar pendonor, isi kolom No. Sertif, lalu upload kembali.</p>
            <a href="{{ route('admin.certificates.excel-template', $event) }}" class="btn btn-light btn-sm mt-3">📥 Download Format Excel (berisi daftar pendonor)</a>
            <form method="POST" action="{{ route('admin.certificates.import', $event) }}" enctype="multipart/form-data" class="mt-3 flex gap-2">
                @csrf
                <input type="file" name="file" accept=".xlsx,.xls,.csv" class="input" required>
                <button class="btn btn-dark">Upload</button>
            </form>
            <div class="my-4 flex items-center gap-3 text-xs text-gray-400"><div class="h-px flex-1 bg-gray-200"></div>atau<div class="h-px flex-1 bg-gray-200"></div></div>
            <form method="POST" action="{{ route('admin.certificates.auto-number', $event) }}">
                @csrf
                <label class="label">Penomoran otomatis (untuk yang belum punya nomor)</label>
                <div class="flex gap-2">
                    <input name="format" value="{{ old('format', 'DD/{n}/STIKOM/{tahun}') }}" class="input font-mono">
                    <button class="btn btn-light">Buat</button>
                </div>
                <p class="mt-1 text-xs text-gray-400">Variabel: <code>{n}</code> nomor urut 5 digit, <code>{tahun}</code>, <code>{kode}</code> kode peserta.</p>
            </form>
        </div>

        <div class="card p-5">
            <h2 class="font-bold">4. Generate & Kirim</h2>
            @unless ($template)<p class="mt-2 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Upload template terlebih dahulu.</p>@endunless
            <div class="mt-3 grid gap-2">
                <form method="POST" action="{{ route('admin.certificates.generate', $event) }}">@csrf
                    <input type="hidden" name="only_missing" value="1">
                    <button class="btn btn-primary w-full" @disabled(! $template)>⚙️ Generate yang Belum Dibuat</button></form>
                <form method="POST" action="{{ route('admin.certificates.generate', $event) }}" data-confirm="Generate ulang SEMUA sertifikat event ini? File lama akan ditimpa.">@csrf
                    <button class="btn btn-light w-full" @disabled(! $template)>🔄 Generate Ulang Semua</button></form>
                <form method="POST" action="{{ route('admin.certificates.email-all', $event) }}" data-confirm="Kirim email sertifikat ke semua pendonor yang belum dikirimi?">@csrf
                    <button class="btn btn-green w-full">✉️ Kirim Email (yang belum dikirim)</button></form>
                <form method="POST" action="{{ route('admin.certificates.email-all', $event) }}" data-confirm="Kirim email sertifikat hanya ke peserta Guest yang belum dikirimi?">@csrf
                    <input type="hidden" name="target" value="guest">
                    <button class="btn btn-light w-full">✉️ Kirim Email ke Guest Saja</button></form>
                <form method="POST" action="{{ route('admin.certificates.files.destroy', $event) }}" data-confirm="Hapus semua FILE sertifikat event ini? Nomor sertifikat tetap tersimpan.">@csrf @method('DELETE')
                    <button class="w-full py-1 text-xs font-semibold text-red-600 hover:underline">Hapus semua file sertifikat</button></form>
            </div>
            <p class="mt-3 text-xs text-gray-400">User melihat sertifikat di akunnya. Guest menerima email berisi lampiran + link khusus, atau mengambil di halaman <a href="{{ route('certificate.lookup') }}" target="_blank" class="underline">Cek Sertifikat</a> (nomor peserta + email).</p>
        </div>
    </div>
</div>

{{-- Daftar sertifikat --}}
<div class="mt-8">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-bold">Daftar Sertifikat Pendonor</h2>
        <form class="flex gap-2"><input name="q" value="{{ request('q') }}" class="input" placeholder="Cari nama / NIM / kode"><button class="btn btn-dark">Cari</button></form>
    </div>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Nama</th><th>NIM</th><th>Tipe</th><th>Kode Peserta</th><th>No. Sertifikat</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($donors as $r)
                @php($c = $r->certificate)
                <tr>
                    <td class="font-semibold">{{ $r->participant_name }}<div class="text-xs font-normal text-gray-400">{{ $r->participant_email }}</div></td>
                    <td class="font-mono text-xs">{{ $r->participant_nim ?? '-' }}</td>
                    <td><span class="badge {{ $r->isGuest() ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' }}">{{ $r->type_label }}</span></td>
                    <td class="font-mono text-xs">{{ $r->code }}</td>
                    <td class="font-mono text-xs">{{ $c->number ?? '—' }}</td>
                    <td class="text-xs">
                        @if (! $c)<span class="badge bg-gray-100 text-gray-500">Belum ada nomor</span>
                        @elseif (! $c->isGenerated())<span class="badge bg-blue-100 text-blue-700">Siap digenerate</span>
                        @else<span class="badge bg-green-100 text-green-700">Tersedia</span>
                            @if ($c->emailed_at)<div class="mt-0.5 text-[11px] text-gray-400">✉️ {{ $c->emailed_at->format('d/m H:i') }}</div>@endif
                        @endif
                    </td>
                    <td class="whitespace-nowrap text-right">
                        @if ($c)
                            @if ($c->isGenerated())
                                <a href="{{ route('admin.certificates.download', $c) }}" class="btn btn-light btn-sm" title="Download">⬇️</a>
                                <form method="POST" action="{{ route('admin.certificates.email', $c) }}" class="inline">@csrf<button class="btn btn-light btn-sm" title="Kirim email">✉️</button></form>
                                <button type="button" x-data @click="navigator.clipboard.writeText(@js(route('certificate.public.download', $c->token))); $el.textContent='✔'" class="btn btn-light btn-sm" title="Salin link khusus">🔗</button>
                            @endif
                            @if ($template)
                                <form method="POST" action="{{ route('admin.certificates.regenerate', $c) }}" class="inline">@csrf<button class="btn btn-light btn-sm" title="Generate">⚙️</button></form>
                            @endif
                            <form method="POST" action="{{ route('admin.certificates.destroy', $c) }}" class="inline" data-confirm="Hapus sertifikat {{ $c->number }}?">@csrf @method('DELETE')<button class="btn btn-light btn-sm text-red-600" title="Hapus">🗑️</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-10 text-center text-gray-400">Belum ada pendonor yang berhasil donor di event ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $donors->links() }}</div>
</div>
@endsection

@push('scripts')
<script>
function layoutEditor(layout, samples, orientation) {
    return {
        layout, samples, orientation, active: 'nama', scale: 1,
        init() {
            const ro = new ResizeObserver(() => this.resize());
            ro.observe(this.$refs.stage);
            this.$watch('orientation', () => this.$nextTick(() => this.resize()));
        },
        resize() {
            const pageW = this.orientation === 'portrait' ? 595.28 : 841.89;
            this.scale = this.$refs.stage.clientWidth / pageW;
        },
        place(e) {
            const r = this.$refs.stage.getBoundingClientRect();
            const f = this.layout[this.active];
            f.enabled = true;
            f.x = Math.round(((e.clientX - r.left) / r.width) * 1000) / 10;
            f.y = Math.round(((e.clientY - r.top) / r.height) * 1000) / 10;
        },
        css(font) {
            return { 'DejaVu Serif': 'Georgia, serif', 'Times-Roman': '"Times New Roman", serif', 'Courier': '"Courier New", monospace' }[font] || 'Arial, "DejaVu Sans", sans-serif';
        },
    }
}
</script>
@endpush
