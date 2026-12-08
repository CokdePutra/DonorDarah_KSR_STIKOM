<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\GuestRegistrationController;
use App\Models\Event;
use App\Models\Guest;
use Illuminate\Http\Request;

class GuestController extends Controller
{
    public function index(Request $request)
    {
        $guests = Guest::withCount('donations')
            ->with(['registrations.event', 'registrations.certificate'])
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%$v%")->orWhere('nim', 'like', "%$v%")
                ->orWhere('email', 'like', "%$v%")->orWhere('phone', 'like', "%$v%")))
            ->when($request->blood_type, fn ($q, $v) => $q->where('blood_type', $v))
            ->when($request->event_id, fn ($q, $v) => $q->whereHas('registrations', fn ($r) => $r->where('event_id', $v)))
            ->latest()
            ->paginate(20)->withQueryString();

        $events = Event::orderByDesc('date')->get(['id', 'name']);

        return view('admin.guests.index', compact('guests', 'events'));
    }

    public function show(Guest $guest)
    {
        $guest->load(['registrations.event', 'registrations.certificate']);

        return view('admin.guests.show', compact('guest'));
    }

    public function edit(Guest $guest)
    {
        return view('admin.guests.form', compact('guest'));
    }

    public function update(Request $request, Guest $guest)
    {
        $rules = GuestRegistrationController::rules();
        $rules['email'][] = 'unique:guests,email,'.$guest->id;
        $guest->update($request->validate($rules));

        return redirect()->route('admin.guests.show', $guest)->with('success', 'Data guest diperbarui.');
    }

    public function destroy(Guest $guest)
    {
        $guest->delete();

        return redirect()->route('admin.guests.index')->with('success', 'Data guest dihapus.');
    }
}
