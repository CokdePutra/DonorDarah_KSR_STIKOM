<?php

namespace App\Services;

use App\Models\Registration;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportService
{
    public const HEADERS = [
        'No', 'Kode Peserta', 'Nama', 'NIM', 'Tipe', 'Email', 'No. HP', 'Program Studi',
        'Angkatan', 'Gol. Darah', 'Event', 'Tanggal Event', 'Status', 'Waktu Donor', 'No. Sertifikat',
    ];

    public function rows(array $filters): \Generator
    {
        $query = Registration::with(['user', 'guest', 'event', 'certificate'])
            ->filter($filters)
            ->orderBy('event_id')->orderBy('id');

        $i = 1;
        foreach ($query->lazy(500) as $r) {
            yield [
                $i++,
                $r->code,
                $r->participant_name,
                $r->participant_nim ?? '',
                $r->type_label,
                $r->participant_email ?? '',
                $r->participant_phone ?? '',
                $r->participant_prodi ?? '',
                $r->participant_angkatan ?? '',
                $r->participant_blood ?? '',
                $r->event->name,
                $r->event->date->format('d/m/Y'),
                $r->status_label,
                $r->donated_at?->format('d/m/Y H:i') ?? '',
                $r->certificate?->number ?? '',
            ];
        }
    }

    public function download(array $filters, string $format, string $filename): StreamedResponse
    {
        if ($format === 'csv') {
            return response()->streamDownload(function () use ($filters) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF"); // BOM agar terbaca benar di Excel
                fputcsv($out, self::HEADERS);
                foreach ($this->rows($filters) as $row) {
                    fputcsv($out, $row);
                }
                fclose($out);
            }, $filename.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return $this->xlsx(self::HEADERS, $this->rows($filters), $filename.'.xlsx', 'Data Pendonor',
            fn (Spreadsheet $book) => $this->addRekapSheet($book, $filters));
    }

    /**
     * Rekapitulasi per event (tanpa data pribadi) untuk diserahkan kepada unit pelayanan darah mitra.
     * Filter status diabaikan agar jumlah pendaftar, pendonor, dan yang tidak lolos tetap lengkap.
     */
    public function rekapRows(array $filters): array
    {
        unset($filters['status']);
        $bloodTypes = config('donor.blood_types');
        $perEvent = [];

        $query = Registration::with(['user', 'guest', 'event'])->filter($filters)->orderBy('event_id');
        foreach ($query->lazy(500) as $r) {
            $id = $r->event_id;
            $perEvent[$id] ??= [
                'event' => $r->event->name,
                'tanggal' => $r->event->date->format('d/m/Y'),
                'lokasi' => (string) $r->event->location,
                'pendaftar' => 0, 'donor' => 0, 'tolak' => 0, 'belum' => 0,
                'gol' => array_fill_keys($bloodTypes, 0),
            ];
            $row = &$perEvent[$id];
            $row['pendaftar']++;
            if ($r->status === Registration::DONATED) {
                $row['donor']++;
                $bt = $r->participant_blood;
                if ($bt !== null && array_key_exists($bt, $row['gol'])) {
                    $row['gol'][$bt]++;
                }
            } elseif ($r->status === Registration::REJECTED) {
                $row['tolak']++;
            } else {
                $row['belum']++;
            }
            unset($row);
        }

        $rows = [];
        $total = ['pendaftar' => 0, 'donor' => 0, 'tolak' => 0, 'belum' => 0, 'gol' => array_fill_keys($bloodTypes, 0)];
        $i = 1;
        foreach ($perEvent as $e) {
            $rows[] = array_merge(
                [$i++, $e['event'], $e['tanggal'], $e['lokasi'], $e['pendaftar'], $e['donor'], $e['tolak'], $e['belum']],
                array_values($e['gol'])
            );
            foreach (['pendaftar', 'donor', 'tolak', 'belum'] as $k) {
                $total[$k] += $e[$k];
            }
            foreach ($e['gol'] as $k => $v) {
                $total['gol'][$k] += $v;
            }
        }
        if (count($perEvent) > 1) {
            $rows[] = array_merge(
                ['', 'TOTAL', '', '', $total['pendaftar'], $total['donor'], $total['tolak'], $total['belum']],
                array_values($total['gol'])
            );
        }

        return $rows;
    }

    public function rekapHeaders(): array
    {
        return array_merge(
            ['No', 'Event', 'Tanggal', 'Lokasi', 'Pendaftar', 'Diterima (Kantong)', 'Tidak Lolos', 'Belum Diproses'],
            array_map(fn ($bt) => 'Gol. '.$bt, config('donor.blood_types'))
        );
    }

    private function addRekapSheet(Spreadsheet $book, array $filters): void
    {
        $sheet = $book->createSheet();
        $sheet->setTitle('Rekap Kegiatan');
        $sheet->setCellValue('A1', 'Rekapitulasi Kegiatan Donor Darah UKM KSR ITB STIKOM Bali');
        $sheet->setCellValue('A2', 'Dicetak: '.now()->format('d/m/Y H:i').' - tanpa data pribadi, untuk diserahkan kepada unit pelayanan darah mitra.');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $headers = $this->rekapHeaders();
        $sheet->fromArray($headers, null, 'A4');
        $rowNum = 5;
        foreach ($this->rekapRows($filters) as $row) {
            $sheet->fromArray($row, null, 'A'.$rowNum, true);
            if ($row[1] === 'TOTAL') {
                $sheet->getStyle("A{$rowNum}:".\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers)).$rowNum)->getFont()->setBold(true);
            }
            $rowNum++;
        }

        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A4:{$lastCol}4")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A4:{$lastCol}4")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('B91C1C');
        foreach (range(1, count($headers)) as $c) {
            $sheet->getColumnDimensionByColumn($c)->setAutoSize(true);
        }
    }

    /** Membuat file xlsx sederhana dengan header tebal. Nilai teks disimpan eksplisit sebagai string. */
    public function xlsx(array $headers, iterable $rows, string $filename, string $title = 'Sheet1', ?callable $extend = null): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($title, 0, 31));
        $sheet->fromArray($headers, null, 'A1');

        $rowNum = 2;
        foreach ($rows as $row) {
            foreach (array_values($row) as $col => $value) {
                if (is_int($value)) {
                    $sheet->setCellValue([$col + 1, $rowNum], $value);
                } else {
                    // simpan sebagai teks agar NIM/nomor tidak berubah format
                    $sheet->setCellValueExplicit([$col + 1, $rowNum], (string) $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
            }
            $rowNum++;
        }

        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastCol}1")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A1:{$lastCol}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('B91C1C');
        foreach (range(1, count($headers)) as $c) {
            $sheet->getColumnDimensionByColumn($c)->setAutoSize(true);
        }
        $sheet->freezePane('A2');

        if ($extend) {
            $extend($spreadsheet);
            $spreadsheet->setActiveSheetIndex(0);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
