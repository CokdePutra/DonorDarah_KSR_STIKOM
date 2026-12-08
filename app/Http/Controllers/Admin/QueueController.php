<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use App\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QueueController extends Controller
{
    public function __construct(private QueueService $queue) {}

    /** Halaman kelola antrean & bed untuk panitia. */
    public function show(Event $event)
    {
        $payload = $this->queue->payload($event, true);
        $routes = [
            'data' => route('admin.events.queue.data', $event),
            'next' => route('admin.events.queue.next', $event),
            'action' => route('admin.events.queue.action', [$event, '__ID__', '__ACTION__']),
            'beds' => route('admin.events.beds.update', $event),
            'bed' => route('admin.events.beds.toggle', [$event, '__NO__']),
        ];

        return view('admin.events.queue', compact('event', 'payload', 'routes'));
    }

    public function data(Event $event): JsonResponse
    {
        return response()->json($this->queue->payload($event, true));
    }

    /** Aksi pada satu peserta: panggil, kembalikan ke antrean, keluarkan, accept, atau tolak. */
    public function action(Request $request, Event $event, Registration $registration, string $action): JsonResponse
    {
        abort_unless($registration->event_id === $event->id, 404);
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:255']]);
        $name = $registration->participant_name;

        if (in_array($registration->status, [Registration::DONATED, Registration::REJECTED], true)) {
            return $this->fail("{$name} sudah selesai diproses ({$registration->status_label}).", $event);
        }

        switch ($action) {
            case 'call':
                if (! $registration->callToBed()) {
                    return $this->fail(self::BEDS_FULL, $event);
                }
                $message = $this->calledMessage($registration->fresh());
                break;
            case 'skip':
                $registration->enqueue();
                $message = "{$name} dipindahkan ke antrean paling belakang.";
                break;
            case 'remove':
                $registration->update(['status' => Registration::REGISTERED, 'queued_at' => null, 'called_at' => null]);
                $message = "{$name} dikeluarkan dari antrean.";
                break;
            case 'accept':
            case 'reject':
                $accept = $action === 'accept';
                $registration->update([
                    'status' => $accept ? Registration::DONATED : Registration::REJECTED,
                    'donated_at' => $accept ? now() : null,
                    'verified_by' => $request->user()->id,
                    'notes' => $data['notes'] ?? $registration->notes,
                ]);
                $message = $accept ? "{$name} berhasil diterima sebagai pendonor." : "{$name} ditandai tidak lolos screening.";
                break;
            default:
                abort(404);
        }

        return response()->json(['message' => $message] + $this->queue->payload($event->fresh(), true));
    }

    /** Panggil peserta paling depan di antrean. */
    public function callNext(Event $event): JsonResponse
    {
        $next = $event->registrations()->inQueueOrder()->first();
        if (! $next) {
            return $this->fail('Antrean kosong.', $event);
        }
        if (! $next->callToBed()) {
            return $this->fail(self::BEDS_FULL, $event);
        }

        return response()->json(['message' => $this->calledMessage($next->fresh())] + $this->queue->payload($event->fresh(), true));
    }

    /** Ubah jumlah bed yang tersedia pada event. */
    public function updateBeds(Request $request, Event $event): JsonResponse
    {
        $data = $request->validate(['bed_count' => ['required', 'integer', 'min:0', 'max:'.Event::MAX_BEDS]]);
        $used = array_keys($event->assignedBeds());
        if ($used && max($used) > $data['bed_count']) {
            return $this->fail('Bed '.max($used).' sedang dipakai peserta. Selesaikan atau kembalikan peserta tersebut ke antrean sebelum mengurangi jumlah bed.', $event);
        }
        $event->setBedCount($data['bed_count']);

        return response()->json(['message' => "Jumlah bed diubah menjadi {$event->bed_count}."] + $this->queue->payload($event->fresh(), true));
    }

    /** Klik bed: kosong <-> terisi. */
    public function toggleBed(Event $event, int $no): JsonResponse
    {
        $user = $event->assignedBeds()[$no] ?? null;
        if ($user) {
            return $this->fail("Bed {$no} sedang dipakai {$user}. Klik Accept / Tidak Lolos atau kembalikan peserta ke antrean untuk mengosongkannya.", $event);
        }
        $event->toggleBed($no);

        return response()->json($this->queue->payload($event->fresh(), true));
    }

    private const BEDS_FULL = 'Semua bed sedang terisi. Kosongkan bed atau selesaikan peserta yang sedang dipanggil terlebih dahulu.';

    private function calledMessage(Registration $r): string
    {
        return $r->bed_no ? "{$r->participant_name} dipanggil ke Bed {$r->bed_no}." : "{$r->participant_name} dipanggil.";
    }

    private function fail(string $message, Event $event): JsonResponse
    {
        return response()->json(['message' => $message] + $this->queue->payload($event->fresh(), true), 422);
    }
}
