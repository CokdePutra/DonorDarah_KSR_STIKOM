{{-- Card event untuk halaman publik & user --}}
<a href="{{ route('events.public', $event) }}" class="card group block overflow-hidden transition hover:-translate-y-0.5 hover:shadow-md">
    <div class="relative h-28 bg-gradient-to-br from-brand-600 via-brand-700 to-brand-900 p-4 text-white">
        <svg class="absolute -right-4 -top-4 h-32 w-32 text-white/10" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.5c-.3 0-.6.1-.8.4C9.6 5 5 11 5 15a7 7 0 0 0 14 0c0-4-4.6-10-6.2-12.1-.2-.3-.5-.4-.8-.4Z"/></svg>
        <span class="badge {{ $event->status_color }}">{{ $event->status_label }}</span>
        <div class="mt-3 text-xs uppercase tracking-wider text-white/80">{{ $event->date->translatedFormat('l') }}</div>
        <div class="text-2xl font-extrabold">{{ $event->date->translatedFormat('d M Y') }}</div>
    </div>
    <div class="p-4">
        <h3 class="font-bold text-gray-900 group-hover:text-brand-700">{{ $event->name }}</h3>
        <div class="mt-2 space-y-1 text-sm text-gray-600">
            <div>⏰ {{ $event->time_range }} WITA</div>
            <div>📍 {{ $event->location }}</div>
            <div>👥 {{ $event->donors_count ?? $event->donors()->count() }} Pendonor</div>
        </div>
        @isset($badge){!! $badge !!}@endisset
    </div>
</a>
