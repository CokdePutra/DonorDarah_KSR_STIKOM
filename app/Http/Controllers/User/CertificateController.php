<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CertificateController extends Controller
{
    public function index(Request $request)
    {
        $certificates = $request->user()->certificates()
            ->whereNotNull('file_path')
            ->with('registration.event')
            ->latest('certificates.generated_at')
            ->get();

        return view('user.certificates', compact('certificates'));
    }

    public function download(Request $request, Certificate $certificate)
    {
        abort_unless($certificate->registration->user_id === $request->user()->id, 403);
        abort_unless($certificate->isGenerated() && Storage::disk('local')->exists($certificate->file_path), 404, 'File sertifikat belum tersedia.');

        return Storage::disk('local')->download($certificate->file_path, $certificate->downloadName());
    }
}
