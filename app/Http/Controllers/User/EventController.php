<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $events = Event::published()->withCount('donors')
            ->orderByRaw("CASE status WHEN 'ongoing' THEN 0 WHEN 'open' THEN 1 ELSE 2 END")
            ->orderByDesc('date')
            ->paginate(9);

        $myRegs = $request->user()->registrations()->get()->keyBy('event_id');

        return view('user.events', compact('events', 'myRegs'));
    }

    /** Pendaftaran event (belum otomatis berarti donor). */
    public function register(Request $request, Event $event)
    {
        $user = $request->user();

        if ($event->registrations()->where('user_id', $user->id)->exists()) {
            return back()->with('info', 'Anda sudah terdaftar pada event ini.');
        }
        if (! $event->isRegistrationOpen()) {
            return back()->withErrors(['event' => 'Pendaftaran untuk event ini sudah ditutup.']);
        }

        Registration::createFor($event, ['user_id' => $user->id, 'source' => 'online']);

        return back()->with('success', 'Berhasil mendaftar event. Tunjukkan QR Code personal Anda kepada panitia saat datang.');
    }

    public function cancel(Request $request, Event $event)
    {
        $reg = $event->registrations()->where('user_id', $request->user()->id)->firstOrFail();

        if ($reg->status !== Registration::REGISTERED) {
            return back()->withErrors(['event' => 'Pendaftaran yang sudah diverifikasi panitia tidak dapat dibatalkan.']);
        }

        $reg->delete();

        return back()->with('success', 'Pendaftaran event dibatalkan.');
    }
}
