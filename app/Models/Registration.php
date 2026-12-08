<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Registration extends Model
{
    public const REGISTERED = 'registered';
    public const QUEUED = 'queued';
    public const CALLED = 'called';
    public const DONATED = 'donated';
    public const REJECTED = 'rejected';

    public const STATUSES = [
        self::REGISTERED => 'Terdaftar',
        self::QUEUED => 'Dalam Antrean',
        self::CALLED => 'Dipanggil',
        self::DONATED => 'Berhasil Donor',
        self::REJECTED => 'Tidak Lolos Screening',
    ];

    protected $fillable = [
        'event_id', 'user_id', 'guest_id', 'code', 'token', 'status',
        'source', 'queued_at', 'called_at', 'bed_no', 'donated_at', 'verified_by', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'donated_at' => 'datetime',
            'queued_at' => 'datetime',
            'called_at' => 'datetime',
            'bed_no' => 'integer',
            'event_id' => 'integer',
            'user_id' => 'integer',
            'guest_id' => 'integer',
            'verified_by' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Bed otomatis dikosongkan saat peserta yang dipanggil selesai diproses
        // (Accept / Tidak Lolos), dikembalikan ke antrean, atau dikeluarkan dari antrean.
        static::updating(function (Registration $r) {
            if ($r->isDirty('status') && $r->getOriginal('status') === self::CALLED && $r->status !== self::CALLED) {
                if ($r->getOriginal('bed_no')) {
                    Event::find($r->event_id)?->releaseBed((int) $r->getOriginal('bed_no'));
                }
                $r->bed_no = null;
            }
        });
    }

    /** Membuat registrasi baru dengan kode unik DB-YYYY-NNNNN. */
    public static function createFor(Event $event, array $attributes): self
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                return static::create(array_merge([
                    'event_id' => $event->id,
                    'code' => static::nextCode($event),
                    'token' => Str::random(40),
                    'status' => self::REGISTERED,
                ], $attributes));
            } catch (QueryException $e) {
                // kemungkinan tabrakan kode unik -> coba lagi
                if ($attempt === 4 || ! str_contains(strtolower($e->getMessage()), 'code')) {
                    throw $e;
                }
            }
        }
        throw new \RuntimeException('Gagal membuat kode registrasi.');
    }

    public static function nextCode(Event $event): string
    {
        $prefix = config('donor.code_prefix', 'DB').'-'.$event->date->format('Y').'-';
        $last = static::where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $n, 5, '0', STR_PAD_LEFT);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    public function participant(): User|Guest|null
    {
        return $this->user_id ? $this->user : $this->guest;
    }

    public function isGuest(): bool
    {
        return $this->guest_id !== null;
    }

    public function qrPayload(): string
    {
        return 'REG:'.$this->code;
    }

    // ---- Antrean ----
    public function isInQueue(): bool
    {
        return in_array($this->status, [self::QUEUED, self::CALLED], true);
    }

    /**
     * Panggil peserta dan tentukan bed kosong secara otomatis (bed dengan nomor terkecil).
     * Mengembalikan false bila event memakai bed dan semuanya sedang terisi.
     */
    public function callToBed(): bool
    {
        if ($this->status === self::CALLED) {
            return true;
        }

        return DB::transaction(function () {
            $event = Event::whereKey($this->event_id)->lockForUpdate()->firstOrFail();
            $bed = null;
            if ($event->bed_count > 0) {
                $bed = $event->firstFreeBed();
                if ($bed === null) {
                    return false;
                }
                $event->setBedState($bed, true);
            }
            $this->update(['status' => self::CALLED, 'called_at' => now(), 'bed_no' => $bed]);

            return true;
        });
    }

    /** Masukkan peserta ke antrean paling belakang. */
    public function enqueue(): void
    {
        $this->update(['status' => self::QUEUED, 'queued_at' => now(), 'called_at' => null]);
    }

    /**
     * Posisi peserta di antrean event: 1 = berikutnya dipanggil, 0 = sedang dipanggil, null = tidak dalam antrean.
     */
    public function queuePosition(): ?int
    {
        if ($this->status === self::CALLED) {
            return 0;
        }
        if ($this->status !== self::QUEUED || ! $this->queued_at) {
            return null;
        }

        return static::where('event_id', $this->event_id)
            ->where('status', self::QUEUED)
            ->where(fn ($q) => $q->where('queued_at', '<', $this->queued_at)
                ->orWhere(fn ($w) => $w->where('queued_at', $this->queued_at)->where('id', '<', $this->id)))
            ->count() + 1;
    }

    public function scopeInQueueOrder(Builder $q): Builder
    {
        return $q->where('status', self::QUEUED)->orderBy('queued_at')->orderBy('id');
    }

    // ---- Accessor data peserta (User atau Guest) ----
    public function getParticipantNameAttribute(): string { return $this->participant()?->name ?? '-'; }
    public function getParticipantNimAttribute(): ?string { return $this->participant()?->nim; }
    public function getParticipantEmailAttribute(): ?string { return $this->participant()?->email; }
    public function getParticipantPhoneAttribute(): ?string { return $this->participant()?->phone; }
    public function getParticipantBloodAttribute(): ?string { return $this->participant()?->blood_type; }
    public function getParticipantProdiAttribute(): ?string { return $this->user?->prodi; }
    public function getParticipantAngkatanAttribute(): ?int { return $this->user?->angkatan; }
    public function getTypeLabelAttribute(): string { return $this->isGuest() ? 'Guest' : 'User'; }
    public function getStatusLabelAttribute(): string { return self::STATUSES[$this->status] ?? $this->status; }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            self::DONATED => 'bg-green-100 text-green-700',
            self::REJECTED => 'bg-red-100 text-red-700',
            self::QUEUED => 'bg-amber-100 text-amber-700',
            self::CALLED => 'bg-purple-100 text-purple-700',
            default => 'bg-blue-100 text-blue-700',
        };
    }

    /**
     * Filter umum untuk pencarian pendonor, daftar pendonor event, dan export.
     */
    public function scopeFilter(Builder $q, array $f): Builder
    {
        $q->when($f['event_id'] ?? null, fn ($q, $v) => $q->where('registrations.event_id', $v));
        $q->when($f['status'] ?? null, fn ($q, $v) => $q->where('registrations.status', $v));
        $q->when($f['type'] ?? null, fn ($q, $v) => $v === 'guest' ? $q->whereNotNull('registrations.guest_id') : $q->whereNotNull('registrations.user_id'));
        $q->when($f['year'] ?? null, fn ($q, $v) => $q->whereHas('event', fn ($e) => $e->whereYear('date', $v)));
        $q->when($f['month'] ?? null, fn ($q, $v) => $q->whereHas('event', fn ($e) => $e->whereMonth('date', $v)));
        $q->when($f['blood_type'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w
            ->whereHas('user', fn ($u) => $u->where('blood_type', $v))
            ->orWhereHas('guest', fn ($g) => $g->where('blood_type', $v))));
        $q->when($f['prodi'] ?? null, fn ($q, $v) => $q->whereHas('user', fn ($u) => $u->where('prodi', $v)));
        $q->when($f['angkatan'] ?? null, fn ($q, $v) => $q->whereHas('user', fn ($u) => $u->where('angkatan', $v)));
        $q->when(trim($f['q'] ?? ''), function ($q, $v) {
            $like = '%'.$v.'%';
            $q->where(fn ($w) => $w
                ->where('registrations.code', 'like', $like)
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('nim', 'like', $like))
                ->orWhereHas('guest', fn ($g) => $g->where('name', 'like', $like)->orWhere('nim', 'like', $like)->orWhere('email', 'like', $like)));
        });

        return $q;
    }
}
