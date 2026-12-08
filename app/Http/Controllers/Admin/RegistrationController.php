<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\GuestRegistrationController;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class RegistrationController extends Controller
{
    /** Panitia menambahkan peserta tanpa akun (guest) secara langsung di lokasi. */
    public function storeGuest(Request $request, Event $event)
    {
        $data = $request->validate(GuestRegistrationController::rules());
        $guest = GuestRegistrationController::upsertGuest($data);

        $registration = $event->registrations()->where('guest_id', $guest->id)->first()
            ?? Registration::createFor($event, ['guest_id' => $guest->id, 'source' => 'onsite']);

        if ($request->boolean('mark_donated')) {
            $registration->update([
                'status' => Registration::DONATED,
                'donated_at' => now(),
                'verified_by' => $request->user()->id,
            ]);
        }

        return back()->with('success', "Peserta {$guest->name} ditambahkan dengan kode {$registration->code}.");
    }

    public function update(Request $request, Registration $registration)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Registration::STATUSES))],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $status = $data['status'];
        $registration->update([
            'status' => $status,
            'notes' => $data['notes'] ?? $registration->notes,
            'donated_at' => $status === Registration::DONATED ? ($registration->donated_at ?? now()) : null,
            'queued_at' => in_array($status, [Registration::QUEUED, Registration::CALLED], true) ? ($registration->queued_at ?? now()) : $registration->queued_at,
            'called_at' => $status === Registration::CALLED ? ($registration->called_at ?? now()) : ($status === Registration::QUEUED ? null : $registration->called_at),
            'verified_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Status peserta diperbarui.');
    }

    public function destroy(Registration $registration)
    {
        if ($registration->certificate?->file_path) {
            Storage::disk('local')->delete($registration->certificate->file_path);
        }
        $registration->delete();

        return back()->with('success', 'Data peserta dihapus dari event.');
    }
}
