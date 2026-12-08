<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $registrations = $user->registrations()
            ->with(['event', 'certificate'])
            ->join('events', 'events.id', '=', 'registrations.event_id')
            ->orderByDesc('events.date')
            ->select('registrations.*')
            ->paginate(15);

        $total = $user->donations()->count();

        return view('user.history', compact('registrations', 'total'));
    }
}
