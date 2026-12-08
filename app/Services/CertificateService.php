<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\CertificateTemplate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class CertificateService
{
    /** Nilai placeholder untuk satu sertifikat. */
    public function values(Certificate $certificate): array
    {
        $r = $certificate->registration->loadMissing(['event', 'user', 'guest']);

        return [
            'nama' => $r->participant_name,
            'nim' => $r->participant_nim ?? '',
            'nomor' => $certificate->number,
            'event' => $r->event->name,
            'tanggal' => $r->event->date->translatedFormat('d F Y'),
        ];
    }

    public function sampleValues(): array
    {
        return collect(CertificateTemplate::FIELDS)->map(fn ($f) => $f['sample'])->all();
    }

    /** Render PDF (binary string) dari template + nilai. */
    public function render(CertificateTemplate $template, array $values): string
    {
        [$w, $h] = $template->pageSize();
        $disk = Storage::disk('local');
        $mime = $disk->mimeType($template->file_path) ?: 'image/png';
        $background = 'data:'.$mime.';base64,'.base64_encode($disk->get($template->file_path));

        $items = [];
        foreach ($template->resolvedLayout() as $key => $cfg) {
            $value = trim((string) ($values[$key] ?? ''));
            if (! $cfg['enabled'] || $value === '') {
                continue;
            }
            $size = (float) $cfg['size'];
            $x = $w * ((float) $cfg['x']) / 100;
            $y = $h * ((float) $cfg['y']) / 100;
            $boxW = $w; // area teks
            $items[] = [
                'text' => ($cfg['prefix'] ?? '').$value,
                'top' => round($y - $size * 0.6, 2),
                'left' => round($cfg['align'] === 'center' ? $x - $boxW / 2 : $x, 2),
                'width' => $boxW,
                'size' => $size,
                'color' => $cfg['color'],
                'bold' => (bool) $cfg['bold'],
                'align' => $cfg['align'] === 'center' ? 'center' : 'left',
                'font' => $cfg['font'] ?? 'DejaVu Sans',
            ];
        }

        $html = view('pdf.certificate', compact('background', 'items', 'w', 'h'))->render();

        return Pdf::loadHTML($html)
            ->setPaper('a4', $template->orientation)
            ->setOption(['dpi' => 150, 'defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false])
            ->output();
    }

    /** Generate & simpan file sertifikat. */
    public function generate(Certificate $certificate, CertificateTemplate $template): void
    {
        $pdf = $this->render($template, $this->values($certificate));
        $path = 'certificates/'.$template->event_id.'/'.$certificate->registration_id.'-'.$certificate->token.'.pdf';

        if ($certificate->file_path && $certificate->file_path !== $path) {
            Storage::disk('local')->delete($certificate->file_path);
        }
        Storage::disk('local')->put($path, $pdf);

        $certificate->update(['file_path' => $path, 'generated_at' => now()]);
    }
}
