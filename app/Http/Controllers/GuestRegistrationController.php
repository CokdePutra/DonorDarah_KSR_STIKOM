<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Guest;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GuestRegistrationController extends Controller
{
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'blood_type' => ['required', Rule::in(config('donor.blood_types'))],
            'institution' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Mencari guest berdasarkan email (agar riwayat guest tersambung) lalu memperbarui datanya.
     */
    public static function upsertGuest(array $data): Guest
    {
        $guest = Guest::where('email', $data['email'])->first() ?? new Guest;
        $guest->fill($data)->save();

        return $guest;
    }

    public function store(Request $request, Event $event)
    {
        abort_if($event->status === 'draft', 404);

        if (! $event->isRegistrationOpen()) {
            return back()->withErrors(['guest' => 'Pendaftaran untuk event ini sudah ditutup.'])->withInput();
        }

        $data = $request->validate(self::rules());
        $guest = self::upsertGuest($data);

        $registration = $event->registrations()->where('guest_id', $guest->id)->first()
            ?? Registration::createFor($event, ['guest_id' => $guest->id, 'source' => 'online']);

        return redirect()->route('guest.ticket', $registration->token)
            ->with('success', 'Pendaftaran berhasil! Simpan QR Code ini dan tunjukkan kepada panitia saat datang.');
    }

    public function ticket(string $token)
    {
        $registration = Registration::with(['event', 'guest', 'certificate'])
            ->where('token', $token)->whereNotNull('guest_id')->firstOrFail();

        $queueInit = $registration->isInQueue() || $registration->event->status === 'ongoing'
            ? app(\App\Services\QueueService::class)->statusOf($registration)
                + ['board' => app(\App\Services\QueueService::class)->payload($registration->event)]
            : null;

        return view('public.ticket', compact('registration', 'queueInit'));
    }
}
