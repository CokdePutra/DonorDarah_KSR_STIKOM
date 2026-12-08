<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Registration;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $stats = [
            'users' => User::students()->count(),
            'guests' => Guest::count(),
            'events' => Event::count(),
            'donors' => Registration::where('status', Registration::DONATED)->count(),
            'upcoming' => Event::where('status', 'open')->count(),
            'ongoing' => Event::where('status', 'ongoing')->count(),
            'finished' => Event::where('status', 'finished')->count(),
        ];

        // Statistik pendonor per golongan darah (gabungan user & guest)
        $byBlood = collect(config('donor.blood_types'))->mapWithKeys(fn ($bt) => [
            $bt => Registration::filter(['status' => Registration::DONATED, 'blood_type' => $bt])->count(),
        ]);

        // Statistik pendonor per event (10 event terakhir)
        $byEvent = Event::withCount('donors')->orderByDesc('date')->take(10)->get()->reverse()->values();

        $activeEvents = Event::whereIn('status', ['open', 'ongoing'])->withCount(['donors', 'registrations'])->orderBy('date')->get();

        $eventChart = $byEvent->map(fn ($e) => ['name' => \Illuminate\Support\Str::limit($e->name, 28), 'n' => $e->donors_count])->values();

        return view('admin.dashboard', compact('stats', 'byBlood', 'eventChart', 'activeEvents'));
    }
}
