<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name', 'nim', 'email', 'phone', 'prodi', 'angkatan',
        'blood_type', 'role', 'is_active', 'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'angkatan' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->qr_token ??= (string) Str::uuid();
        });
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Isi QR code personal (permanen). */
    public function qrPayload(): string
    {
        return 'USR:'.$this->qr_token;
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function donations(): HasMany
    {
        return $this->registrations()->where('status', Registration::DONATED);
    }

    public function certificates(): HasManyThrough
    {
        return $this->hasManyThrough(Certificate::class, Registration::class);
    }

    public function scopeStudents($q)
    {
        return $q->where('role', 'user');
    }
}
