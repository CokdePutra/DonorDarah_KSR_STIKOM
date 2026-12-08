<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Event extends Model
{
    public const STATUSES = [
        'draft' => 'Draft',
        'open' => 'Pendaftaran Dibuka',
        'ongoing' => 'Berlangsung',
        'finished' => 'Selesai',
    ];

    protected $fillable = [
        'name', 'slug', 'description', 'date', 'start_time', 'end_time',
        'location', 'registration_deadline', 'quota', 'status', 'created_by',
        'bed_count', 'bed_states',
    ];

    public const MAX_BEDS = 30;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'registration_deadline' => 'datetime',
            'quota' => 'integer',
            'bed_count' => 'integer',
            'bed_states' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Event yang sudah dipublikasikan (bukan draft) statusnya selalu mengikuti tanggal
        static::saving(function (Event $event) {
            if ($event->status !== 'draft' && $event->date) {
                $event->status = $event->statusFromDate();
            }
        });

        static::saving(function (Event $event) {
            if (! $event->slug || $event->isDirty('name')) {
                $base = Str::slug($event->name) ?: 'event';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->where('id', '!=', $event->id ?? 0)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $event->slug = $slug;
            }
        });
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function donors(): HasMany
    {
        return $this->registrations()->where('status', Registration::DONATED);
    }

    public function certificateTemplate(): HasOne
    {
        return $this->hasOne(CertificateTemplate::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePublished($q)
    {
        return $q->where('status', '!=', 'draft');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'bg-gray-100 text-gray-700',
            'open' => 'bg-green-100 text-green-700',
            'ongoing' => 'bg-amber-100 text-amber-700',
            'finished' => 'bg-slate-200 text-slate-700',
            default => 'bg-gray-100 text-gray-700',
        };
    }

    public function getTimeRangeAttribute(): string
    {
        return substr($this->start_time, 0, 5).'–'.substr($this->end_time, 0, 5);
    }

    // ---- Status otomatis berdasarkan tanggal ----

    /** Sebelum hari H = pendaftaran dibuka, hari H = berlangsung, setelah hari H = selesai. */
    public function statusFromDate(): string
    {
        $today = now()->startOfDay();
        $day = $this->date->copy()->startOfDay();

        return $today->lt($day) ? 'open' : ($today->eq($day) ? 'ongoing' : 'finished');
    }

    /** Menyesuaikan status semua event yang sudah dipublikasikan dengan tanggal hari ini. */
    public static function syncStatuses(): void
    {
        $today = now()->toDateString();
        static::whereIn('status', ['open', 'ongoing'])->whereDate('date', '<', $today)->update(['status' => 'finished']);
        static::whereIn('status', ['open', 'finished'])->whereDate('date', '=', $today)->update(['status' => 'ongoing']);
        static::whereIn('status', ['ongoing', 'finished'])->whereDate('date', '>', $today)->update(['status' => 'open']);
    }

    // ---- Bed (hanya tampilan, diubah manual oleh admin) ----

    /** @return array<int, array{no:int, filled:bool}> */
    public function beds(): array
    {
        $states = $this->bed_states ?? [];
        $beds = [];
        for ($i = 1; $i <= (int) $this->bed_count; $i++) {
            $beds[] = ['no' => $i, 'filled' => (bool) ($states[$i] ?? false)];
        }

        return $beds;
    }

    /** @return array<int, string> nomor bed => nama peserta yang sedang memakainya */
    public function assignedBeds(): array
    {
        return $this->registrations()->with(['user', 'guest'])
            ->where('status', Registration::CALLED)->whereNotNull('bed_no')->get()
            ->mapWithKeys(fn ($r) => [(int) $r->bed_no => $r->participant_name])->all();
    }

    /** Bed kosong dengan nomor terkecil, atau null bila semua terisi. */
    public function firstFreeBed(): ?int
    {
        $assigned = array_keys($this->assignedBeds());
        $states = $this->bed_states ?? [];
        for ($i = 1; $i <= (int) $this->bed_count; $i++) {
            if (empty($states[$i]) && ! in_array($i, $assigned, true)) {
                return $i;
            }
        }

        return null;
    }

    public function setBedState(int $no, bool $filled): void
    {
        $states = $this->bed_states ?? [];
        $states[$no] = $filled;
        $this->update(['bed_states' => $states]);
    }

    public function releaseBed(int $no): void
    {
        if ($no >= 1 && $no <= (int) $this->bed_count) {
            $this->setBedState($no, false);
        }
    }

    public function toggleBed(int $no): void
    {
        abort_unless($no >= 1 && $no <= $this->bed_count, 404);
        $states = $this->bed_states ?? [];
        $states[$no] = ! ($states[$no] ?? false);
        $this->update(['bed_states' => $states]);
    }

    public function setBedCount(int $count): void
    {
        $count = max(0, min(self::MAX_BEDS, $count));
        $states = array_filter($this->bed_states ?? [], fn ($v, $k) => (int) $k <= $count, ARRAY_FILTER_USE_BOTH);
        $this->update(['bed_count' => $count, 'bed_states' => $states]);
    }

    public function isRegistrationOpen(): bool
    {
        if (! in_array($this->status, ['open', 'ongoing'])) {
            return false;
        }
        if ($this->registration_deadline && now()->greaterThan($this->registration_deadline)) {
            return false;
        }
        if ($this->quota && $this->registrations()->where('status', '!=', Registration::REJECTED)->count() >= $this->quota) {
            return false;
        }

        return true;
    }
}
