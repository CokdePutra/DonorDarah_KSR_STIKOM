{{-- Tabel riwayat donor. Variabel: $registrations --}}
<div class="card overflow-x-auto">
    <table class="table">
        <thead><tr><th>Event</th><th>Tanggal</th><th>Kode</th><th>Gol. Darah</th><th>Status</th><th>Sertifikat</th></tr></thead>
        <tbody>
        @forelse ($registrations as $r)
            <tr>
                <td class="font-semibold"><a href="{{ route('admin.events.show', $r->event) }}" class="hover:text-brand-700">{{ $r->event->name }}</a></td>
                <td class="whitespace-nowrap">{{ $r->event->date->translatedFormat('d F Y') }}</td>
                <td class="font-mono text-xs">{{ $r->code }}</td>
                <td class="font-bold text-brand-700">{{ $r->participant_blood }}</td>
                <td><span class="badge {{ $r->status_color }}">{{ $r->status_label }}</span></td>
                <td>
                    @if ($r->certificate?->isGenerated())
                        <a href="{{ route('admin.certificates.download', $r->certificate) }}" class="text-sm font-semibold text-brand-600">⬇️ {{ $r->certificate->number }}</a>
                    @elseif ($r->certificate)
                        <span class="text-xs text-gray-500">{{ $r->certificate->number }} (belum digenerate)</span>
                    @else
                        <span class="text-xs text-gray-400">-</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-8 text-center text-gray-400">Belum ada riwayat.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
