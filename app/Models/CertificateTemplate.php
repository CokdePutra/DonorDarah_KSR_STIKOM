<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificateTemplate extends Model
{
    public const FIELDS = [
        'nama' => ['label' => 'Nama [NAMA]', 'sample' => 'Cokorda Putra Widnyana'],
        'nim' => ['label' => 'NIM [NIM]', 'sample' => '230030040'],
        'nomor' => ['label' => 'Nomor Sertifikat [NO_SERTIFIKAT]', 'sample' => 'DB-2026-00125'],
        'event' => ['label' => 'Nama Event [EVENT]', 'sample' => 'DONOR DARAH STIKOM BALI 2026'],
        'tanggal' => ['label' => 'Tanggal Event [TANGGAL]', 'sample' => '20 Oktober 2026'],
    ];

    protected $fillable = ['event_id', 'file_path', 'orientation', 'layout'];

    protected function casts(): array
    {
        return ['layout' => 'array'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public static function defaultLayout(): array
    {
        return [
            'nama' => ['enabled' => true, 'x' => 50, 'y' => 45, 'size' => 32, 'color' => '#111827', 'bold' => true, 'align' => 'center', 'font' => 'DejaVu Serif', 'prefix' => ''],
            'nim' => ['enabled' => true, 'x' => 50, 'y' => 53, 'size' => 16, 'color' => '#374151', 'bold' => false, 'align' => 'center', 'font' => 'DejaVu Sans', 'prefix' => 'NIM: '],
            'nomor' => ['enabled' => true, 'x' => 50, 'y' => 20, 'size' => 13, 'color' => '#374151', 'bold' => false, 'align' => 'center', 'font' => 'DejaVu Sans', 'prefix' => 'Nomor: '],
            'event' => ['enabled' => false, 'x' => 50, 'y' => 62, 'size' => 16, 'color' => '#b91c1c', 'bold' => true, 'align' => 'center', 'font' => 'DejaVu Sans', 'prefix' => ''],
            'tanggal' => ['enabled' => false, 'x' => 50, 'y' => 70, 'size' => 13, 'color' => '#374151', 'bold' => false, 'align' => 'center', 'font' => 'DejaVu Sans', 'prefix' => ''],
        ];
    }

    public function resolvedLayout(): array
    {
        $layout = $this->layout ?? [];
        $result = [];
        foreach (self::defaultLayout() as $key => $default) {
            $result[$key] = array_merge($default, $layout[$key] ?? []);
        }

        return $result;
    }

    /** Ukuran halaman dalam point (A4). */
    public function pageSize(): array
    {
        return $this->orientation === 'portrait' ? [595.28, 841.89] : [841.89, 595.28];
    }
}
