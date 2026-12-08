<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use App\Services\ExportService;
use Illuminate\Http\Request;

class DonorController extends Controller
{
    private const FILTERS = ['q', 'event_id', 'year', 'month', 'blood_type', 'prodi', 'angkatan', 'type', 'status'];

    /** Pencarian & filter seluruh database donor. */
    public function index(Request $request)
    {
        $filters = $request->only(self::FILTERS);
        // default: hanya yang berhasil donor
        if (! $request->has('status')) {
            $filters['status'] = Registration::DONATED;
        }

        $registrations = Registration::with(['user', 'guest', 'event', 'certificate'])
            ->filter($filters)
            ->join('events', 'events.id', '=', 'registrations.event_id')
            ->orderByDesc('events.date')->select('registrations.*')
            ->paginate(25)->withQueryString();

        $events = Event::orderByDesc('date')->get(['id', 'name', 'date']);
        $years = $events->map(fn ($e) => $e->date->format('Y'))->unique()->sortDesc()->values();

        return view('admin.donors.index', compact('registrations', 'filters', 'events', 'years'));
    }

    public function export(Request $request, ExportService $export)
    {
        $filters = $request->only(self::FILTERS);
        if (! $request->has('status')) {
            $filters['status'] = Registration::DONATED;
        }
        $format = $request->input('format') === 'csv' ? 'csv' : 'xlsx';

        $name = 'data-pendonor';
        if (! empty($filters['event_id']) && $event = Event::find($filters['event_id'])) {
            $name .= '-'.$event->slug;
        }
        $name .= '-'.now()->format('Ymd-His');

        return $export->download($filters, $format, $name);
    }
}
