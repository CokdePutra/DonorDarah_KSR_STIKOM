<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\GuestRegistrationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PublicCertificateController;
use App\Http\Controllers\PublicQueueController;
use App\Http\Controllers\User;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Publik (Guest / Peserta Tanpa Akun)
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/event/{event:slug}', [HomeController::class, 'show'])->name('events.public');
Route::post('/event/{event:slug}/daftar-guest', [GuestRegistrationController::class, 'store'])
    ->middleware('throttle:10,1')->name('guest.register');
Route::get('/tiket/{token}', [GuestRegistrationController::class, 'ticket'])->name('guest.ticket');
Route::get('/tiket/{token}/antrean', [PublicQueueController::class, 'ticket'])
    ->middleware('throttle:240,1')->name('guest.ticket.queue');

// Layar antrean (TV/monitor di lokasi) & cek status antrean dengan nomor peserta
Route::get('/event/{event:slug}/antrean', [PublicQueueController::class, 'display'])->name('queue.display');
Route::get('/event/{event:slug}/antrean/data', [PublicQueueController::class, 'data'])
    ->middleware('throttle:240,1')->name('queue.data');
Route::post('/event/{event:slug}/antrean/cek', [PublicQueueController::class, 'check'])
    ->middleware('throttle:20,1')->name('queue.check');

Route::get('/sertifikat', [PublicCertificateController::class, 'form'])->name('certificate.lookup');
Route::post('/sertifikat', [PublicCertificateController::class, 'lookup'])
    ->middleware('throttle:10,1')->name('certificate.lookup.submit');
Route::get('/sertifikat/unduh/{token}', [PublicCertificateController::class, 'download'])->name('certificate.public.download');

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showUser'])->name('login');
    Route::post('/login', [LoginController::class, 'loginUser'])->name('login.submit');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.submit');
    Route::get('/admin/login', [LoginController::class, 'showAdmin'])->name('admin.login');
    Route::post('/admin/login', [LoginController::class, 'loginAdmin'])->name('admin.login.submit');
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| User / Mahasiswa Terdaftar
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:user'])->prefix('akun')->name('user.')->group(function () {
    Route::get('/', User\DashboardController::class)->name('dashboard');
    Route::get('/profil', [User\ProfileController::class, 'edit'])->name('profile');
    Route::put('/profil', [User\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/password', [User\ProfileController::class, 'password'])->name('password.update');
    Route::get('/qr-code', User\QrController::class)->name('qr');
    Route::get('/event', [User\EventController::class, 'index'])->name('events');
    Route::post('/event/{event}/daftar', [User\EventController::class, 'register'])->name('events.register');
    Route::delete('/event/{event}/daftar', [User\EventController::class, 'cancel'])->name('events.cancel');
    Route::get('/event/{event}/antrean', [PublicQueueController::class, 'mine'])->name('events.queue');
    Route::get('/riwayat-donor', User\HistoryController::class)->name('history');
    Route::get('/sertifikat', [User\CertificateController::class, 'index'])->name('certificates');
    Route::get('/sertifikat/{certificate}/unduh', [User\CertificateController::class, 'download'])->name('certificates.download');
});

/*
|--------------------------------------------------------------------------
| Admin / Panitia
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    // Event
    Route::resource('events', Admin\EventController::class);
    Route::get('events/{event}/scan', [Admin\ScanController::class, 'show'])->name('events.scan');
    Route::post('events/{event}/scan/lookup', [Admin\ScanController::class, 'lookup'])->name('events.scan.lookup');
    Route::post('events/{event}/scan/decide', [Admin\ScanController::class, 'decide'])->name('events.scan.decide');

    // Antrean pendonor & status bed
    Route::get('events/{event}/antrean', [Admin\QueueController::class, 'show'])->name('events.queue');
    Route::get('events/{event}/antrean/data', [Admin\QueueController::class, 'data'])->name('events.queue.data');
    Route::post('events/{event}/antrean/panggil-berikutnya', [Admin\QueueController::class, 'callNext'])->name('events.queue.next');
    Route::post('events/{event}/antrean/{registration}/{action}', [Admin\QueueController::class, 'action'])
        ->whereIn('action', ['call', 'skip', 'remove', 'accept', 'reject'])->name('events.queue.action');
    Route::put('events/{event}/beds', [Admin\QueueController::class, 'updateBeds'])->name('events.beds.update');
    Route::post('events/{event}/beds/{no}', [Admin\QueueController::class, 'toggleBed'])->whereNumber('no')->name('events.beds.toggle');
    Route::post('events/{event}/peserta-guest', [Admin\RegistrationController::class, 'storeGuest'])->name('events.guests.store');
    Route::patch('registrations/{registration}', [Admin\RegistrationController::class, 'update'])->name('registrations.update');
    Route::delete('registrations/{registration}', [Admin\RegistrationController::class, 'destroy'])->name('registrations.destroy');

    // User & Guest
    Route::resource('users', Admin\UserController::class);
    Route::patch('users/{user}/toggle', [Admin\UserController::class, 'toggle'])->name('users.toggle');
    Route::resource('guests', Admin\GuestController::class)->except(['create', 'store']);

    // Data donor, pencarian & export
    Route::get('donors', [Admin\DonorController::class, 'index'])->name('donors.index');
    Route::get('donors/export', [Admin\DonorController::class, 'export'])->name('donors.export');

    // Sertifikat
    Route::get('certificates', [Admin\CertificateController::class, 'index'])->name('certificates.index');
    Route::prefix('events/{event}/certificates')->name('certificates.')->group(function () {
        Route::get('/', [Admin\CertificateController::class, 'event'])->name('event');
        Route::post('template', [Admin\CertificateController::class, 'uploadTemplate'])->name('template');
        Route::get('template/image', [Admin\CertificateController::class, 'templateImage'])->name('template.image');
        Route::put('layout', [Admin\CertificateController::class, 'updateLayout'])->name('layout');
        Route::get('excel-template', [Admin\CertificateController::class, 'excelTemplate'])->name('excel-template');
        Route::post('import', [Admin\CertificateController::class, 'importNumbers'])->name('import');
        Route::post('auto-number', [Admin\CertificateController::class, 'autoNumber'])->name('auto-number');
        Route::post('generate', [Admin\CertificateController::class, 'generate'])->name('generate');
        Route::post('email-all', [Admin\CertificateController::class, 'emailAll'])->name('email-all');
        Route::delete('files', [Admin\CertificateController::class, 'destroyFiles'])->name('files.destroy');
    });
    Route::get('certificates/{certificate}/download', [Admin\CertificateController::class, 'download'])->name('certificates.download');
    Route::post('certificates/{certificate}/regenerate', [Admin\CertificateController::class, 'regenerate'])->name('certificates.regenerate');
    Route::post('certificates/{certificate}/email', [Admin\CertificateController::class, 'email'])->name('certificates.email');
    Route::delete('certificates/{certificate}', [Admin\CertificateController::class, 'destroy'])->name('certificates.destroy');
});
