{{-- Card event admin dengan menu titik tiga --}}
<div class="card relative flex flex-col overflow-hidden">
    <div class="relative bg-gradient-to-br from-brand-600 to-brand-900 p-4 text-white">
        <div class="flex items-start justify-between gap-2">
            <span class="badge {{ $event->status_color }}">{{ $event->status_label }}</span>
            <div x-data="{o:false}" class="relative">
                <button @click="o=!o" class="-mr-1 -mt-1 rounded-lg p-1.5 hover:bg-white/15" aria-label="Menu">
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>
                </button>
                <div x-cloak x-show="o" @click.outside="o=false" class="absolute right-0 z-20 mt-1 w-44 rounded-xl border border-gray-100 bg-white py-1 text-sm text-gray-700 shadow-lg">
                    <a href="{{ route('admin.events.edit', $event) }}" class="block px-4 py-2 hover:bg-gray-50">✏️ Edit Event</a>
                    <a href="{{ route('admin.certificates.event', $event) }}" class="block px-4 py-2 hover:bg-gray-50">🏅 Sertifikat</a>
                    <a href="{{ route('admin.donors.export', ['event_id' => $event->id]) }}" class="block px-4 py-2 hover:bg-gray-50">📥 Export Excel</a>
                    <form method="POST" action="{{ route('admin.events.destroy', $event) }}"
                          data-confirm="Hapus event &quot;{{ $event->name }}&quot;? Seluruh data pendaftar, pendonor, dan sertifikat event ini akan ikut terhapus dan tidak dapat dikembalikan.">
                        @csrf @method('DELETE')
                        <button class="block w-full px-4 py-2 text-left text-red-600 hover:bg-red-50">🗑️ Hapus Event</button>
                    </form>
                </div>
            </div>
        </div>
        <a href="{{ route('admin.events.show', $event) }}" class="mt-2 block text-lg font-extrabold leading-snug hover:underline">{{ $event->name }}</a>
    </div>
    <div class="flex-1 space-y-1 p-4 text-sm text-gray-600">
        <div>📅 {{ $event->date->translatedFormat('d F Y') }} · {{ $event->time_range }}</div>
        <div>📍 {{ $event->location }}</div>
        <div>👥 <b class="text-gray-900">{{ $event->donors_count }}</b> Pendonor
            @isset($event->registrations_count)<span class="text-gray-400">/ {{ $event->registrations_count }} terdaftar</span>@endisset</div>
    </div>
    <div class="grid grid-cols-3 gap-2 border-t border-gray-100 p-3">
        <a href="{{ route('admin.events.show', $event) }}" class="btn btn-light btn-sm">Detail</a>
        <a href="{{ route('admin.events.queue', $event) }}" class="btn btn-dark btn-sm">🧾 Antrean</a>
        <a href="{{ route('admin.events.scan', $event) }}" class="btn btn-primary btn-sm">📷 Scan</a>
    </div>
</div>
