<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Registration;

/**
 * Menyusun data antrean & bed sebuah event.
 * Versi admin berisi detail peserta, versi publik (layar antrean) hanya nama.
 */
class QueueService
{
    public function payload(Event $event, bool $forAdmin = false): array
    {
        $called = $event->registrations()->with(['user', 'guest'])
            ->where('status', Registration::CALLED)->orderBy('called_at')->get();
        $queued = $event->registrations()->with(['user', 'guest'])->inQueueOrder()->get();

        $counts = $event->registrations()->selectRaw('status, count(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        // Bed yang sedang dipakai peserta yang dipanggil ikut menampilkan nama pesertanya
        $bedNames = $called->filter(fn ($r) => $r->bed_no)->mapWithKeys(fn ($r) => [(int) $r->bed_no => $r->participant_name])->all();
        $beds = array_map(fn ($b) => ['no' => $b['no'], 'filled' => $b['filled'] || isset($bedNames[$b['no']]), 'name' => $bedNames[$b['no']] ?? null], $event->beds());
        $filled = count(array_filter($beds, fn ($b) => $b['filled']));

        $map = fn (Registration $r, ?int $position) => $forAdmin
            ? [
                'id' => $r->id,
                'key' => self::publicKey($r),
                'name' => $r->participant_name,
                'type' => $r->type_label,
                'blood_type' => $r->participant_blood,
                'code' => $r->code,
                'nim' => $r->participant_nim,
                'position' => $position,
                'bed_no' => $r->bed_no,
                'queued_at' => $r->queued_at?->format('H:i'),
                'called_at' => $r->called_at?->format('H:i'),
            ]
            : [
                'key' => self::publicKey($r),
                'name' => $r->participant_name,
                'position' => $position,
                'bed_no' => $r->bed_no,
            ];

        return [
            'event' => ['id' => $event->id, 'name' => $event->name, 'status' => $event->status],
            'called' => $called->map(fn ($r) => $map($r, 0))->values(),
            'queue' => $queued->values()->map(fn ($r, $i) => $map($r, $i + 1))->values(),
            'beds' => $beds,
            'stats' => [
                'queued' => $queued->count(),
                'called' => $called->count(),
                'donated' => (int) ($counts[Registration::DONATED] ?? 0),
                'rejected' => (int) ($counts[Registration::REJECTED] ?? 0),
                'beds_total' => count($beds),
                'beds_filled' => $filled,
                'beds_free' => count($beds) - $filled,
            ],
            'updated_at' => now()->format('H:i:s'),
        ];
    }

    /** Status satu peserta (dipakai di akun user, tiket guest, dan cek antrean). */
    public function statusOf(Registration $r): array
    {
        $position = $r->queuePosition();

        return [
            'key' => self::publicKey($r),
            'name' => $r->participant_name,
            'code' => $r->code,
            'status' => $r->status,
            'status_label' => $r->status_label,
            'position' => $position,
            'ahead' => $position ? $position - 1 : 0,
            'bed_no' => $r->bed_no,
            'message' => match (true) {
                $r->status === Registration::CALLED && $r->bed_no => "Nama Anda dipanggil. Silakan menuju Bed {$r->bed_no}.",
                $r->status === Registration::CALLED => 'Nama Anda sedang dipanggil. Silakan menuju meja pemeriksaan.',
                $r->status === Registration::QUEUED && $position === 1 => 'Anda berada di urutan berikutnya.',
                $r->status === Registration::QUEUED => 'Ada '.($position - 1).' orang di depan Anda.',
                $r->status === Registration::DONATED => 'Terima kasih, Anda telah berhasil donor.',
                $r->status === Registration::REJECTED => 'Anda belum dapat mendonorkan darah pada kegiatan ini.',
                default => 'Anda belum masuk antrean. Tunjukkan QR Code kepada panitia saat tiba di lokasi.',
            },
        ];
    }

    /** Kunci acak (bukan kode peserta) untuk menandai baris milik peserta di layar antrean. */
    public static function publicKey(Registration $r): string
    {
        return substr(hash_hmac('sha256', 'queue:'.$r->id, (string) config('app.key')), 0, 12);
    }
}
