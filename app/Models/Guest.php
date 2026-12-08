<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Guest extends Model
{
    protected $fillable = ['name', 'nim', 'email', 'phone', 'blood_type', 'institution', 'address'];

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
}
