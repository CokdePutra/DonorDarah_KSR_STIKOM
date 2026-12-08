<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use App\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicQueueController extends Controller
{
    public function __construct(private QueueService $queue) {}

    /** Layar antrean (ditampilkan di TV/monitor lokasi donor). */
    public function display(Event $event)
    {
        abort_if($event->status === 'draft', 404);

        return view('public.queue-display', ['event' => $event, 'payload' => $this->queue->payload($event)]);
    }

    public function data(Event $event): JsonResponse
    {
        abort_if($event->status === 'draft', 404);

        return response()->json($this->queue->payload($event));
    }

    /** Cek status antrean dengan nomor peserta (untuk guest maupun user). */
    public function check(Request $request, Event $event): JsonResponse
    {
        abort_if($event->status === 'draft', 404);
        $data = $request->validate(['code' => ['required', 'string', 'max:30']]);

        $registration = $event->registrations()->with(['user', 'guest'])
            ->where('code', strtoupper(trim($data['code'])))->first();

        if (! $registration) {
            return response()->json(['message' => 'Nomor peserta tidak ditemukan pada event ini.'], 404);
        }

        return response()->json($this->queue->statusOf($registration));
    }

    /** Status antrean milik user yang sedang login. */
    public function mine(Request $request, Event $event): JsonResponse
    {
        $registration = $event->registrations()->with(['user', 'guest'])
            ->where('user_id', $request->user()->id)->firstOrFail();

        return response()->json($this->queue->statusOf($registration) + ['board' => $this->queue->payload($event)]);
    }

    /** Status antrean guest melalui token tiket. */
    public function ticket(string $token): JsonResponse
    {
        $registration = Registration::with(['user', 'guest', 'event'])->where('token', $token)->firstOrFail();

        return response()->json($this->queue->statusOf($registration) + ['board' => $this->queue->payload($registration->event)]);
    }
}
