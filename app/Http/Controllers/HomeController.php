<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use App\Services\QueueService;

class HomeController extends Controller
{
    public function index()
    {
        $events = Event::published()
            ->whereIn('status', ['open', 'ongoing'])
            ->withCount('donors')
            ->orderBy('date')
            ->get();

        $past = Event::where('status', 'finished')->withCount('donors')->orderByDesc('date')->take(3)->get();

        $stats = [
            'donors' => Registration::where('status', Registration::DONATED)->count(),
            'events' => Event::published()->count(),
        ];

        return view('public.home', compact('events', 'past', 'stats'));
    }

    public function show(Event $event, QueueService $queue)
    {
        abort_if($event->status === 'draft', 404);

        $event->loadCount('donors');
        $myRegistration = auth()->check() && ! auth()->user()->isAdmin()
            ? $event->registrations()->where('user_id', auth()->id())->first()
            : null;

        $queueInit = $myRegistration && ($myRegistration->isInQueue() || in_array($event->status, ['open', 'ongoing']))
            ? $queue->statusOf($myRegistration->loadMissing('user')) + ['board' => $queue->payload($event)]
            : null;

        return view('public.event', compact('event', 'myRegistration', 'queueInit'));
    }
}
