<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\CertificateMail;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Event;
use App\Models\Registration;
use App\Services\CertificateService;
use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;

class CertificateController extends Controller
{
    public function __construct(private CertificateService $service)
    {
    }

    /** Ringkasan sertifikat per event. */
    public function index()
    {
        $events = Event::withCount([
            'donors',
            'registrations as certificates_count' => fn ($q) => $q->whereHas('certificate', fn ($c) => $c->whereNotNull('file_path')),
        ])->with('certificateTemplate')->orderByDesc('date')->paginate(15);

        return view('admin.certificates.index', compact('events'));
    }

    /** Halaman kelola sertifikat untuk satu event. */
    public function event(Request $request, Event $event)
    {
        $template = $event->certificateTemplate;
        $donors = $event->donors()->with(['user', 'guest', 'certificate'])
            ->filter($request->only('q'))
            ->orderBy('id')->paginate(30)->withQueryString();

        $summary = [
            'donors' => $event->donors()->count(),
            'numbered' => $event->donors()->whereHas('certificate')->count(),
            'generated' => $event->donors()->whereHas('certificate', fn ($q) => $q->whereNotNull('file_path'))->count(),
            'emailed' => $event->donors()->whereHas('certificate', fn ($q) => $q->whereNotNull('emailed_at'))->count(),
        ];

        return view('admin.certificates.event', [
            'event' => $event,
            'template' => $template,
            'layout' => $template?->resolvedLayout() ?? CertificateTemplate::defaultLayout(),
            'fields' => CertificateTemplate::FIELDS,
            'samples' => $this->service->sampleValues(),
            'donors' => $donors,
            'summary' => $summary,
        ]);
    }

    /** 1. Upload template sertifikat (gambar PNG/JPG). */
    public function uploadTemplate(Request $request, Event $event)
    {
        $request->validate([
            'template' => ['required', 'image', 'mimes:png,jpg,jpeg', 'max:5120'],
            'orientation' => ['required', Rule::in(['landscape', 'portrait'])],
        ]);

        $old = $event->certificateTemplate;
        $path = $request->file('template')->store('templates/'.$event->id, 'local');
        if ($old) {
            Storage::disk('local')->delete($old->file_path);
        }

        CertificateTemplate::updateOrCreate(
            ['event_id' => $event->id],
            ['file_path' => $path, 'orientation' => $request->orientation, 'layout' => $old?->layout ?? CertificateTemplate::defaultLayout()]
        );

        return back()->with('success', 'Template sertifikat berhasil diunggah. Atur posisi teks lalu simpan.');
    }

    public function templateImage(Event $event)
    {
        $template = $event->certificateTemplate;
        abort_unless($template && Storage::disk('local')->exists($template->file_path), 404);

        return response()->file(Storage::disk('local')->path($template->file_path));
    }

    /** Simpan posisi placeholder [NAMA], [NIM], [NO_SERTIFIKAT], dst. */
    public function updateLayout(Request $request, Event $event)
    {
        $template = $event->certificateTemplate ?? abort(404);
        $rules = ['orientation' => ['required', Rule::in(['landscape', 'portrait'])]];
        foreach (array_keys(CertificateTemplate::FIELDS) as $key) {
            $rules["layout.$key.x"] = ['required', 'numeric', 'between:0,100'];
            $rules["layout.$key.y"] = ['required', 'numeric', 'between:0,100'];
            $rules["layout.$key.size"] = ['required', 'numeric', 'between:6,120'];
            $rules["layout.$key.color"] = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
            $rules["layout.$key.align"] = ['required', Rule::in(['center', 'left'])];
            $rules["layout.$key.font"] = ['required', Rule::in(['DejaVu Sans', 'DejaVu Serif', 'Helvetica', 'Times-Roman', 'Courier'])];
            $rules["layout.$key.prefix"] = ['nullable', 'string', 'max:50'];
        }
        $data = $request->validate($rules);

        $layout = [];
        foreach (array_keys(CertificateTemplate::FIELDS) as $key) {
            $in = $data['layout'][$key];
            $layout[$key] = [
                'enabled' => $request->boolean("layout.$key.enabled"),
                'bold' => $request->boolean("layout.$key.bold"),
                'x' => (float) $in['x'], 'y' => (float) $in['y'], 'size' => (float) $in['size'],
                'color' => $in['color'], 'align' => $in['align'], 'font' => $in['font'],
                'prefix' => $in['prefix'] ?? '',
            ];
        }
        $template->update(['layout' => $layout, 'orientation' => $data['orientation']]);

        if ($request->input('preview')) {
            return response($this->service->render($template->fresh(), $this->service->sampleValues()), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="preview-sertifikat.pdf"',
            ]);
        }

        return back()->with('success', 'Tata letak sertifikat disimpan.');
    }

    /** Download format Excel nomor sertifikat berisi daftar pendonor (kolom No. Sertif tinggal diisi). */
    public function excelTemplate(Event $event, ExportService $export)
    {
        $ormawa = config('donor.ormawa', 'KSR ITB STIKOM Bali');
        $tanggalPelaksanaan = $event->date?->format('m/d/Y') ?? '';
        $tanggalPengajuan = now()->format('m/d/Y'); // tanggal Excel di-export
        $keterangan = 'Peserta Internal '.$event->name;

        $rows = $event->donors()->with(['user', 'guest', 'certificate'])->orderBy('id')->get()
            ->values()
            ->map(fn (Registration $r, int $i) => [
                $i + 1,
                $ormawa,
                $event->name,
                $r->participant_nim ?? '',
                $r->code,
                $r->participant_name,
                $tanggalPelaksanaan,
                $tanggalPengajuan,
                $keterangan,
                $r->certificate?->number ?? '',
            ]);

        return $export->xlsx([
            'NO', 'Nama Ormawa', 'Nama Kegiatan', 'NIM', 'KODE_PESERTA', 'Nama Peserta',
            'Tanggal Pelaksanaan (MM/DD/YYYY)', 'Tanggal Pengajuan (MM/DD/YYYY)', 'Keterangan', 'No. Sertif',
        ], $rows, 'nomor-sertifikat-'.$event->slug.'.xlsx', 'Nomor Sertifikat');
    }

    /** 2. Upload Excel nomor sertifikat -> dicocokkan dengan NIM / kode peserta. */
    public function importNumbers(Request $request, Event $event)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120']]);

        $rows = IOFactory::load($request->file('file')->getRealPath())->getActiveSheet()->toArray(null, true, true, false);
        if (count($rows) < 2) {
            return back()->withErrors(['file' => 'File Excel kosong.']);
        }

        // "No. Sertif" -> NO_SERTIF, "Nama Peserta" -> NAMA_PESERTA, dst.
        $header = array_map(fn ($h) => trim(preg_replace('/[^A-Z0-9]+/', '_', strtoupper(trim((string) $h))), '_'), $rows[0]);
        $find = function (array $names) use ($header) {
            foreach ($names as $n) {
                $i = array_search($n, $header, true);
                if ($i !== false) {
                    return $i;
                }
            }

            return null;
        };
        $cNim = $find(['NIM']);
        $cCode = $find(['KODE_PESERTA', 'KODE', 'NOMOR_PESERTA', 'NO_PESERTA']);
        $cName = $find(['NAMA_PESERTA', 'NAMA']);
        $cNumber = $find(['NO_SERTIF', 'NO_SERTIFIKAT', 'NOMOR_SERTIF', 'NOMOR_SERTIFIKAT', 'NOMOR']);

        if ($cNumber === null || ($cNim === null && $cCode === null && $cName === null)) {
            return back()->withErrors(['file' => 'Kolom wajib: No. Sertif dan minimal salah satu dari NIM / KODE_PESERTA / Nama Peserta.']);
        }

        // Peta pencocokan
        $donors = $event->donors()->with(['user', 'guest', 'certificate'])->get();
        $byNim = $donors->filter(fn ($r) => $r->participant_nim)->keyBy(fn ($r) => strtolower(trim($r->participant_nim)));
        $byCode = $donors->keyBy(fn ($r) => strtolower($r->code));
        $nameGroups = $donors->groupBy(fn ($r) => strtolower(trim($r->participant_name)));

        $matched = 0;
        $unmatched = [];
        foreach (array_slice($rows, 1) as $i => $row) {
            $number = trim((string) ($row[$cNumber] ?? ''));
            if ($number === '') {
                continue;
            }
            $reg = null;
            if ($cCode !== null && ($v = strtolower(trim((string) $row[$cCode])))) {
                $reg = $byCode->get($v);
            }
            if (! $reg && $cNim !== null && ($v = strtolower(trim((string) $row[$cNim])))) {
                $reg = $byNim->get($v);
            }
            if (! $reg && $cName !== null && ($v = strtolower(trim((string) $row[$cName])))) {
                $group = $nameGroups->get($v);
                $reg = $group && $group->count() === 1 ? $group->first() : null;
            }

            if (! $reg) {
                $unmatched[] = 'Baris '.($i + 2).' ('.$number.')';
                continue;
            }

            $conflict = Certificate::where('number', $number)->where('registration_id', '!=', $reg->id)->exists();
            if ($conflict) {
                $unmatched[] = 'Baris '.($i + 2).': nomor '.$number.' sudah dipakai';
                continue;
            }

            $cert = $reg->certificate ?? new Certificate(['registration_id' => $reg->id]);
            if ($cert->exists && $cert->number !== $number) {
                $cert->file_path && Storage::disk('local')->delete($cert->file_path);
                $cert->file_path = null;
                $cert->generated_at = null;
            }
            $cert->number = $number;
            $cert->save();
            $matched++;
        }

        $msg = "$matched nomor sertifikat berhasil dicocokkan.";
        if ($unmatched) {
            return back()->with('success', $msg)->with('import_errors', $unmatched);
        }

        return back()->with('success', $msg);
    }

    /** Alternatif: penomoran otomatis untuk pendonor yang belum memiliki nomor. */
    public function autoNumber(Request $request, Event $event)
    {
        $data = $request->validate(['format' => ['required', 'string', 'max:80']]);
        if (! str_contains($data['format'], '{n}')) {
            return back()->withErrors(['format' => 'Format harus mengandung {n}.']);
        }

        $count = 0;
        $n = 1;
        foreach ($event->donors()->doesntHave('certificate')->orderBy('donated_at')->orderBy('id')->get() as $reg) {
            do {
                $number = strtr($data['format'], [
                    '{n}' => str_pad((string) $n++, 5, '0', STR_PAD_LEFT),
                    '{tahun}' => $event->date->format('Y'),
                    '{kode}' => $reg->code,
                ]);
            } while (Certificate::where('number', $number)->exists());

            Certificate::create(['registration_id' => $reg->id, 'number' => $number]);
            $count++;
        }

        return back()->with('success', "$count nomor sertifikat dibuat otomatis.");
    }

    /** 3. Generate PDF sertifikat untuk semua pendonor yang sudah punya nomor. */
    public function generate(Request $request, Event $event)
    {
        $template = $event->certificateTemplate;
        if (! $template) {
            return back()->withErrors(['template' => 'Upload template sertifikat terlebih dahulu.']);
        }

        @set_time_limit(0);
        $onlyMissing = $request->boolean('only_missing');
        $certs = Certificate::with('registration.event', 'registration.user', 'registration.guest')
            ->whereHas('registration', fn ($q) => $q->where('event_id', $event->id)->where('status', Registration::DONATED))
            ->when($onlyMissing, fn ($q) => $q->whereNull('file_path'))
            ->get();

        foreach ($certs as $cert) {
            $this->service->generate($cert, $template);
        }

        return back()->with('success', $certs->count().' sertifikat berhasil digenerate.');
    }

    public function regenerate(Certificate $certificate)
    {
        $template = $certificate->registration->event->certificateTemplate;
        if (! $template) {
            return back()->withErrors(['template' => 'Template sertifikat belum diunggah.']);
        }
        $this->service->generate($certificate, $template);

        return back()->with('success', 'Sertifikat digenerate ulang.');
    }

    public function download(Certificate $certificate)
    {
        abort_unless($certificate->isGenerated() && Storage::disk('local')->exists($certificate->file_path), 404);

        return Storage::disk('local')->download($certificate->file_path, $certificate->downloadName());
    }

    public function email(Certificate $certificate)
    {
        $email = $certificate->registration->participant_email;
        if (! $certificate->isGenerated() || ! $email) {
            return back()->withErrors(['email' => 'Sertifikat belum digenerate atau email peserta kosong.']);
        }

        Mail::to($email)->send(new CertificateMail($certificate));
        $certificate->update(['emailed_at' => now()]);

        return back()->with('success', 'Sertifikat dikirim ke '.$email.'.');
    }

    public function emailAll(Request $request, Event $event)
    {
        @set_time_limit(0);
        $certs = Certificate::with('registration.user', 'registration.guest', 'registration.event')
            ->whereNotNull('file_path')
            ->whereHas('registration', fn ($q) => $q->where('event_id', $event->id))
            ->when(! $request->boolean('resend'), fn ($q) => $q->whereNull('emailed_at'))
            ->when($request->input('target') === 'guest', fn ($q) => $q->whereHas('registration', fn ($r) => $r->whereNotNull('guest_id')))
            ->get();

        $sent = 0;
        $failed = 0;
        foreach ($certs as $cert) {
            $email = $cert->registration->participant_email;
            if (! $email) {
                continue;
            }
            try {
                Mail::to($email)->send(new CertificateMail($cert));
                $cert->update(['emailed_at' => now()]);
                $sent++;
            } catch (\Throwable $e) {
                report($e);
                $failed++;
            }
        }

        return back()->with('success', "$sent email sertifikat terkirim".($failed ? ", $failed gagal (cek konfigurasi MAIL)." : '.'));
    }

    public function destroy(Certificate $certificate)
    {
        if ($certificate->file_path) {
            Storage::disk('local')->delete($certificate->file_path);
        }
        $certificate->delete();

        return back()->with('success', 'Sertifikat dihapus.');
    }

    /** Hapus file PDF saja (nomor tetap). */
    public function destroyFiles(Event $event)
    {
        Storage::disk('local')->deleteDirectory('certificates/'.$event->id);
        Certificate::whereHas('registration', fn ($q) => $q->where('event_id', $event->id))
            ->update(['file_path' => null, 'generated_at' => null]);

        return back()->with('success', 'Semua file sertifikat event ini dihapus (nomor tetap tersimpan).');
    }
}
