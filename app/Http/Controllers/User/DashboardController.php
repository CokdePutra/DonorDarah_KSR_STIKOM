<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use App\Services\QueueService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, QueueService $queue)
    {
        $user = $request->user();

        $stats = [
            'total_donor' => $user->donations()->count(),
            'events' => $user->registrations()->count(),
            'certificates' => $user->certificates()->whereNotNull('file_path')->count(),
            'last_donor' => $user->donations()->latest('donated_at')->value('donated_at'),
        ];

        $myEventIds = $user->registrations()->pluck('event_id');
        $upcoming = Event::whereIn('status', ['open', 'ongoing'])->withCount('donors')->orderBy('date')->take(4)->get();
        $history = $user->registrations()->with('event', 'certificate')->latest()->take(5)->get();
        $certificates = $user->certificates()->whereNotNull('file_path')->with('registration.event')->latest('certificates.created_at')->take(3)->get();

        // Kartu antrean untuk setiap event yang diikuti: sedang mengantre/dipanggil,
        // atau sudah terdaftar pada event yang pendaftarannya dibuka / sedang berlangsung
        $queueCards = $user->registrations()->with(['event', 'user'])
            ->where(fn ($q) => $q->whereIn('status', [Registration::QUEUED, Registration::CALLED])
                ->orWhere(fn ($w) => $w->where('status', Registration::REGISTERED)
                    ->whereHas('event', fn ($e) => $e->whereIn('status', ['open', 'ongoing']))))
            ->get()
            ->sortBy(fn ($r) => [match ($r->status) { Registration::CALLED => 0, Registration::QUEUED => 1, default => 2 }, $r->event->date->timestamp])
            ->values()
            ->map(fn ($r) => ['reg' => $r, 'init' => $queue->statusOf($r) + ['board' => $queue->payload($r->event)]]);

        return view('user.dashboard', compact('user', 'stats', 'upcoming', 'history', 'certificates', 'myEventIds', 'queueCards'));
    }
}
