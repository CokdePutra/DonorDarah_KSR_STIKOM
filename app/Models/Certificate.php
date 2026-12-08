<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Certificate extends Model
{
    protected $fillable = ['registration_id', 'number', 'file_path', 'token', 'generated_at', 'emailed_at'];

    protected function casts(): array
    {
            return [
            'generated_at' => 'datetime',
            'emailed_at' => 'datetime',
            'registration_id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Certificate $c) {
            $c->token ??= Str::random(48);
        });
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function isGenerated(): bool
    {
        return $this->file_path !== null;
    }

    public function downloadName(): string
    {
        return 'Sertifikat-'.Str::slug($this->registration->participant_name).'-'.Str::slug($this->number).'.pdf';
    }
}
