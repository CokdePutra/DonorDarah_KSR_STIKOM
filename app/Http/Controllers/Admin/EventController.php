<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $base = fn () => Event::withCount(['donors', 'registrations'])
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->q, fn ($q, $v) => $q->where('name', 'like', "%$v%"));

        // Dikelompokkan: pendaftaran dibuka / berlangsung, akan datang (draft), dan selesai
        $open = $base()->whereIn('status', ['open', 'ongoing'])
            ->orderByRaw("CASE status WHEN 'ongoing' THEN 0 ELSE 1 END")->orderBy('date')->get();
        $upcoming = $base()->where('status', 'draft')->orderBy('date')->get();
        $finished = $base()->where('status', 'finished')->orderByDesc('date')->paginate(9)->withQueryString();
        $filtered = $request->filled('q') || $request->filled('status');
        $total = $open->count() + $upcoming->count() + $finished->total();
        $sections = [
            ['Pendaftaran Dibuka', 'Event yang sedang membuka pendaftaran atau sedang berlangsung.', $open, 'bg-green-500', 'Belum ada event yang membuka pendaftaran.'],
            ['Akan Datang', 'Event yang sudah dibuat tetapi pendaftarannya belum dibuka (draft).', $upcoming, 'bg-blue-500', 'Belum ada event yang dijadwalkan.'],
            ['Selesai', 'Riwayat event donor darah yang telah selesai.', $finished, 'bg-gray-400', 'Belum ada event yang selesai.'],
        ];

        return view('admin.events.index', compact('sections', 'total', 'filtered'));
    }

    public function create()
    {
        return view('admin.events.form', ['event' => new Event(['status' => 'draft', 'start_time' => '09:00', 'end_time' => '15:00'])]);
    }

    public function store(Request $request)
    {
        $event = Event::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('admin.events.show', $event)->with('success', 'Event berhasil dibuat.');
    }

    /** Detail event + daftar pendonor/peserta dengan filter. */
    public function show(Request $request, Event $event)
    {
        $filters = $request->only(['q', 'blood_type', 'prodi', 'angkatan', 'type', 'status']);
        $registrations = Registration::with(['user', 'guest', 'certificate'])
            ->where('event_id', $event->id)
            ->filter($filters)
            ->orderByRaw("CASE status WHEN 'donated' THEN 0 WHEN 'registered' THEN 1 ELSE 2 END")
            ->latest('donated_at')->latest()
            ->paginate(25)->withQueryString();

        $counts = $event->registrations()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.events.show', compact('event', 'registrations', 'filters', 'counts'));
    }

    public function edit(Event $event)
    {
        return view('admin.events.form', compact('event'));
    }

    public function update(Request $request, Event $event)
    {
        $event->update($this->validated($request));

        return redirect()->route('admin.events.show', $event)->with('success', 'Event berhasil diperbarui.');
    }

    public function destroy(Event $event)
    {
        // hapus file sertifikat & template terkait
        Storage::disk('local')->deleteDirectory('certificates/'.$event->id);
        Storage::disk('local')->deleteDirectory('templates/'.$event->id);
        $event->delete();

        return redirect()->route('admin.events.index')->with('success', 'Event berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'location' => ['required', 'string', 'max:255'],
            'registration_deadline' => ['nullable', 'date'],
            'quota' => ['nullable', 'integer', 'min:1'],
            'status' => ['required', Rule::in(['draft', 'publish'])],
        ]);

        // Draft = belum tampil di publik. Publikasikan = status otomatis mengikuti tanggal event.
        $data['status'] = $data['status'] === 'draft' ? 'draft' : 'open';

        return $data;
    }
}
