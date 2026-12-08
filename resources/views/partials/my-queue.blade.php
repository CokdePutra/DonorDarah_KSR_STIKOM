{{--
    Kartu status antrean milik peserta (user/guest), diperbarui otomatis.
    Variabel: $event, $statusUrl (JSON status + papan antrean), $initial (data awal)
--}}
<div x-data="myQueue(@js($statusUrl), @js($initial))" class="card overflow-hidden {{ $class ?? '' }}">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 bg-amber-50 px-5 py-3">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-amber-700">Antrean Donor</div>
            <div class="font-bold text-gray-900">{{ $event->name }}</div>
        </div>
        <span class="badge" :class="badge" x-text="me.status_label"></span>
    </div>
    <div class="p-5">
        <div class="rounded-xl p-4 text-center" :class="me.status === 'called' ? 'bg-purple-600 text-white' : 'bg-gray-50 text-gray-800'">
            <div class="text-xs font-semibold uppercase tracking-wide" :class="me.status === 'called' ? 'text-purple-100' : 'text-gray-500'">Nomor Antrean Anda Saat Ini</div>
            <div class="my-1 text-5xl font-extrabold leading-tight"
                 :class="{'text-amber-600': me.status === 'queued', 'text-white': me.status === 'called', 'text-green-600': me.status === 'donated', 'text-red-500': me.status === 'rejected', 'text-gray-300': me.status === 'registered'}"
                 x-text="{queued: me.position, called: (me.bed_no ? 'Bed ' + me.bed_no : '📢'), donated: '✔', rejected: '✖'}[me.status] ?? '–'"></div>
            <div class="text-sm font-semibold" x-text="me.message"></div>
        </div>

        <div x-show="board.called.length || board.queue.length" class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <div class="mb-1.5 text-xs font-semibold uppercase tracking-wide text-gray-400">Sedang Dipanggil</div>
                <ul class="space-y-1 text-sm">
                    <template x-for="p in board.called" :key="p.key">
                        <li class="rounded-lg px-3 py-1.5 font-semibold" :class="p.key === me.key ? 'bg-purple-600 text-white' : 'bg-purple-50 text-purple-800'" x-text="p.name + (p.key === me.key ? ' (Anda)' : '') + (p.bed_no ? ' → Bed ' + p.bed_no : '')"></li>
                    </template>
                    <li x-show="board.called.length === 0" class="text-gray-400">—</li>
                </ul>
            </div>
            <div>
                <div class="mb-1.5 text-xs font-semibold uppercase tracking-wide text-gray-400">Antrean</div>
                <ol class="space-y-1 text-sm">
                    <template x-for="p in board.queue.slice(0, 8)" :key="p.key">
                        <li class="flex items-center gap-2 rounded-lg px-3 py-1.5" :class="p.key === me.key ? 'bg-amber-400 font-bold text-gray-900' : 'bg-gray-50'">
                            <span class="w-5 text-xs text-gray-500" x-text="p.position + '.'"></span>
                            <span class="truncate" x-text="p.name + (p.key === me.key ? ' (Anda)' : '')"></span>
                        </li>
                    </template>
                    <li x-show="board.queue.length > 8" class="px-3 text-xs text-gray-400" x-text="'+ ' + (board.queue.length - 8) + ' orang lainnya'"></li>
                </ol>
            </div>
        </div>
        <a href="{{ route('queue.display', $event) }}" target="_blank" class="btn btn-light btn-sm mt-4 w-full">🖥️ Lihat Layar Antrean & Status Bed</a>
    </div>
</div>

@once
@push('scripts')
<script>
function myQueue(url, initial) {
    return {
        me: initial, board: initial.board || { called: [], queue: [] },
        init() { setInterval(() => this.refresh(), 6000); },
        get badge() {
            return {
                queued: 'bg-amber-100 text-amber-700', called: 'bg-purple-100 text-purple-700',
                donated: 'bg-green-100 text-green-700', rejected: 'bg-red-100 text-red-700',
            }[this.me.status] || 'bg-blue-100 text-blue-700';
        },
        async refresh() {
            if (document.hidden) return;
            try {
                const r = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!r.ok) return;
                const d = await r.json();
                this.me = d; this.board = d.board || this.board;
            } catch (e) {}
        },
    }
}
</script>
@endpush
@endonce
