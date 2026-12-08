<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScanController extends Controller
{
    public function show(Event $event)
    {
        $recent = $event->registrations()->with(['user', 'guest'])
            ->where('status', Registration::DONATED)->latest('donated_at')->take(10)->get();

        $recentData = $recent->map(fn ($r) => [
            'key' => $r->id,
            'name' => $r->participant_name,
            'type' => $r->type_label,
            'blood_type' => $r->participant_blood,
        ])->values();
        $total = $event->donors()->count();

        return view('admin.events.scan', compact('event', 'recentData', 'total'));
    }

    /**
     * Mencari peserta dari isi QR:
     *  - "USR:<uuid>"  -> QR personal mahasiswa (permanen)
     *  - "REG:<kode>" atau "DB-2026-00125" -> QR guest/registrasi event
     *  - NIM (input manual)
     */
    public function lookup(Request $request, Event $event): JsonResponse
    {
        $raw = trim((string) $request->validate(['code' => ['required', 'string', 'max:100']])['code']);
        $user = null;
        $registration = null;

        if (str_starts_with($raw, 'USR:')) {
            $user = User::students()->where('qr_token', substr($raw, 4))->first();
        } else {
            $code = strtoupper(str_starts_with($raw, 'REG:') ? substr($raw, 4) : $raw);
            $registration = Registration::with(['user', 'guest'])->where('code', $code)->first();

            if ($registration && $registration->event_id !== $event->id) {
                if ($registration->user_id) {
                    // kode user dari event lain -> tetap cari user-nya
                    $user = $registration->user;
                    $registration = null;
                } else {
                    return response()->json(['message' => 'QR guest ini terdaftar untuk event lain ('.$registration->event->name.').'], 422);
                }
            }

            if ($registration && $registration->user_id) {
                $user = $registration->user;
            }

            if (! $registration && ! $user) {
                $user = User::students()->where('nim', $raw)->first();
            }
        }

        if ($user) {
            $registration = $event->registrations()->where('user_id', $user->id)->first();
        }

        if (! $user && ! $registration) {
            return response()->json(['message' => 'Data peserta tidak ditemukan. Pastikan QR Code valid.'], 404);
        }

        $person = $user ?? $registration->participant();
        $lastDonation = Registration::where('status', Registration::DONATED)
            ->where($user ? 'user_id' : 'guest_id', $person->id)
            ->when($registration, fn ($q) => $q->where('id', '!=', $registration->id))
            ->latest('donated_at')->first();

        $daysSince = $lastDonation?->donated_at ? (int) $lastDonation->donated_at->diffInDays(now()) : null;
        $warnings = [];
        if ($user && ! $user->is_active) {
            $warnings[] = 'Akun mahasiswa ini sedang NONAKTIF.';
        }
        if ($daysSince !== null && $daysSince < config('donor.min_interval_days', 60)) {
            $warnings[] = "Donor terakhir baru {$daysSince} hari yang lalu.";
        }
        // Peserta yang QR Code-nya dipindai saat kegiatan otomatis masuk antrean
        $autoQueued = false;
        if ($user && ! $registration && $user->is_active) {
            $registration = Registration::createFor($event, ['user_id' => $user->id, 'source' => 'onsite']);
            $warnings[] = 'Mahasiswa belum mendaftar online — otomatis didaftarkan di lokasi.';
        }
        if ($registration && $registration->status === Registration::REGISTERED) {
            $registration->enqueue();
            $autoQueued = true;
        }

        return response()->json([
            'type' => $user ? 'User' : 'Guest',
            'user_id' => $user?->id,
            'registration_id' => $registration?->id,
            'code' => $registration?->code,
            'status' => $registration?->status,
            'status_label' => $registration?->status_label ?? 'Belum Terdaftar',
            'queue_position' => $registration?->queuePosition(),
            'auto_queued' => $autoQueued,
            'bed_no' => $registration?->bed_no,
            'name' => $person->name,
            'nim' => $person->nim,
            'prodi' => $user?->prodi,
            'angkatan' => $user?->angkatan,
            'blood_type' => $person->blood_type,
            'phone' => $person->phone,
            'email' => $person->email,
            'total_donations' => $user ? $user->donations()->count() : $person->donations()->count(),
            'last_donation' => $lastDonation?->donated_at?->translatedFormat('d F Y'),
            'warnings' => $warnings,
        ]);
    }

    /** Panitia menekan "Masukkan ke Antrean", "Accept Pendonor", atau "Tolak". */
    public function decide(Request $request, Event $event): JsonResponse
    {
        $data = $request->validate([
            'registration_id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer', 'required_without:registration_id'],
            'action' => ['required', 'in:accept,reject,queue'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        if (! empty($data['registration_id'])) {
            $registration = $event->registrations()->findOrFail($data['registration_id']);
        } else {
            $user = User::students()->findOrFail($data['user_id']);
            if (! $user->is_active) {
                return response()->json(['message' => 'Akun mahasiswa nonaktif tidak dapat diterima.'], 422);
            }
            $registration = $event->registrations()->where('user_id', $user->id)->first()
                ?? Registration::createFor($event, ['user_id' => $user->id, 'source' => 'onsite']);
        }

        if ($registration->status === Registration::DONATED && $data['action'] !== 'reject') {
            return response()->json(['message' => 'Peserta ini sudah tercatat sebagai pendonor pada event ini.'], 422);
        }

        if ($data['action'] === 'queue') {
            if ($registration->status === Registration::REJECTED) {
                return response()->json(['message' => 'Peserta ini sudah ditandai tidak lolos screening pada event ini.'], 422);
            }
            if (! $registration->isInQueue()) {
                $registration->enqueue();
            }
            $position = $registration->fresh()->queuePosition();

            return response()->json([
                'message' => $position === 0 ? 'Peserta sedang dipanggil.' : "Masuk antrean (urutan ke-{$position}).",
                'name' => $registration->participant_name,
                'blood_type' => $registration->participant_blood,
                'type' => $registration->type_label,
                'accepted' => false,
                'queued' => true,
                'total_donors' => $event->donors()->count(),
            ]);
        }

        $accept = $data['action'] === 'accept';
        $registration->update([
            'status' => $accept ? Registration::DONATED : Registration::REJECTED,
            'donated_at' => $accept ? now() : null,
            'verified_by' => $request->user()->id,
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json([
            'message' => $accept
                ? 'Pendonor berhasil ditambahkan ke event.'
                : 'Peserta ditandai tidak lolos screening.',
            'name' => $registration->participant_name,
            'blood_type' => $registration->participant_blood,
            'type' => $registration->type_label,
            'accepted' => $accept,
            'total_donors' => $event->donors()->count(),
        ]);
    }
}
