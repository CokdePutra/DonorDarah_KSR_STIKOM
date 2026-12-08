<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PublicCertificateController extends Controller
{
    public function form()
    {
        return view('public.certificate-lookup');
    }

    /** Guest mengambil sertifikat dengan Nomor Peserta + Email (verifikasi). */
    public function lookup(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email'],
        ]);

        $registration = Registration::with(['certificate', 'event', 'guest', 'user'])
            ->where('code', strtoupper(trim($data['code'])))->first();

        if (! $registration || strcasecmp((string) $registration->participant_email, $data['email']) !== 0) {
            return back()->withErrors(['code' => 'Data tidak ditemukan. Periksa kembali nomor peserta dan email.'])->withInput();
        }

        if (! $registration->certificate?->isGenerated()) {
            return back()->withErrors(['code' => 'Sertifikat untuk peserta ini belum tersedia. Silakan cek kembali nanti.'])->withInput();
        }

        return view('public.certificate-lookup', ['found' => $registration]);
    }

    /** Link khusus sertifikat (dikirim lewat email). */
    public function download(string $token)
    {
        $certificate = Certificate::with('registration.event')->where('token', $token)->firstOrFail();
        abort_unless($certificate->isGenerated() && Storage::disk('local')->exists($certificate->file_path), 404, 'Sertifikat belum tersedia.');

        return Storage::disk('local')->download($certificate->file_path, $certificate->downloadName());
    }
}
