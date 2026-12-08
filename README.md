# Sistem Informasi Event Donor Darah — ITB STIKOM Bali

Aplikasi web Laravel 11 + MySQL untuk mengelola event donor darah: registrasi mahasiswa, peserta guest, scan QR Code di lokasi, riwayat donor, export data, hingga pembuatan & distribusi sertifikat otomatis.

## Kebutuhan

- PHP 8.2+ dengan ekstensi: `pdo_mysql`, `mbstring`, `gd`, `zip`, `xml`, `fileinfo`, `intl` (opsional)
- Composer 2
- MySQL 5.7+ / MariaDB 10.3+ (XAMPP / Laragon juga bisa)
- (Opsional) Node.js — hanya jika ingin mengubah/menambah class Tailwind

## Instalasi

```bash
cd donor-darah
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
```

Buat database `donor_darah` di MySQL (phpMyAdmin), lalu sesuaikan `.env`:

```
DB_DATABASE=donor_darah
DB_USERNAME=root
DB_PASSWORD=
```

Jalankan migrasi + data contoh, lalu server:

```bash
php artisan migrate --seed
php artisan serve
```

Buka http://localhost:8000

> Hanya ingin akun admin tanpa data contoh? Tambahkan `SEED_DEMO=false` di `.env` sebelum `migrate --seed`.

### Akun default

| Peran | Login | Password |
|---|---|---|
| Admin / Panitia | `admin@donor.test` (di `/admin/login`) | `password` |
| Mahasiswa (demo) | `cokde@student.test` atau NIM `230030040` | `password` |

**Segera ganti password admin setelah instalasi.**

## Fitur

### User / Mahasiswa (`/akun`)
- Registrasi, login (email **atau** NIM), logout
- Dashboard: total donor, event diikuti, sertifikat, donor terakhir, event mendatang
- Manajemen profil (NIM terkunci, hanya admin yang bisa ubah) + ubah password
- **QR Code personal permanen** (bisa di-download PNG) — dipakai untuk semua event
- Melihat & mendaftar event (pendaftaran ≠ donor; donor baru tercatat setelah di-*Accept* panitia)
- Riwayat donor, total donor, riwayat & download sertifikat

### Guest / Peserta tanpa akun
- Daftar langsung di halaman event → mendapat **QR khusus event** + nomor peserta (mis. `DB-2026-00125`)
- Tidak punya login/dashboard; data tetap tersimpan (guest dengan email sama otomatis tersambung riwayatnya)
- Sertifikat via **email** (lampiran + link khusus), **link khusus**, atau halaman **Cek Sertifikat** (`/sertifikat`, nomor peserta + email)

### Admin / Panitia (`/admin`)
- Login admin terpisah; halaman admin terlindungi middleware `role:admin`
- Dashboard: total mahasiswa, guest, event, pendonor; event akan datang/berlangsung/selesai; grafik per golongan darah & per event; card event aktif
- Manajemen event: card dengan menu ⋮ (Edit, Sertifikat, Export, Hapus + konfirmasi), status Draft / Pendaftaran Dibuka / Berlangsung / Selesai, batas pendaftaran, kuota
- **Scan QR** (kamera HP/laptop, input manual NIM/kode, atau scanner USB) → data peserta tampil → **ACCEPT PENDONOR** / Tidak Lolos Screening. Peringatan otomatis: akun nonaktif, donor terakhir < 60 hari, belum daftar online (didaftarkan otomatis)
- Tambah peserta tanpa akun langsung di lokasi
- Daftar pendonor per event + filter (nama, NIM, gol. darah, prodi, angkatan, user/guest, status)
- Pencarian seluruh database donor: filter event, tahun, bulan, gol. darah, prodi, angkatan, tipe, status
- Manajemen user (cari, detail + riwayat, edit, aktif/nonaktif, hapus) & guest
- **Export Excel / CSV** sesuai filter apa pun
- **Sertifikat**: upload template PNG/JPG → atur posisi `[NAMA]`, `[NIM]`, `[NO_SERTIFIKAT]`, `[EVENT]`, `[TANGGAL]` secara visual (klik pada gambar) → upload Excel nomor sertifikat (dicocokkan via NIM / kode peserta / nama) atau penomoran otomatis → generate PDF → kirim email massal / per peserta

## Alur Sertifikat

1. Menu **Sertifikat** → pilih event → upload template (desain sertifikat kosong).
2. Klik field, lalu klik posisi di gambar. Klik **Simpan & Preview PDF** untuk cek hasil.
3. Klik **Download Format Excel** — berisi daftar pendonor + kolom `NO_SERTIFIKAT` kosong. Isi, lalu upload.
   Kolom yang dikenali: `NIM`, `KODE_PESERTA`, `NAMA`, `NO_SERTIFIKAT`.
4. **Generate** → sertifikat langsung muncul di akun mahasiswa.
5. **Kirim Email** untuk mengirim ke peserta (terutama guest).

## Konfigurasi Email

Default `MAIL_MAILER=log` (email hanya ditulis ke `storage/logs/laravel.log`, cocok untuk uji coba). Untuk kirim sungguhan, contoh Gmail (pakai *App Password*):

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=akunpanitia@gmail.com
MAIL_PASSWORD=app-password-16-digit
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=akunpanitia@gmail.com
```

## Catatan Scan QR

- Browser hanya mengizinkan kamera di **HTTPS** atau `localhost`. Saat hosting, pastikan pakai HTTPS. Untuk uji di HP dalam jaringan lokal, gunakan tunnel HTTPS (mis. ngrok / Cloudflare Tunnel) atau input manual.
- Isi QR: mahasiswa `USR:<uuid>` (permanen), guest `REG:<kode peserta>`.

## Kustomisasi

- Daftar prodi, golongan darah, prefix kode peserta, jarak minimal donor: `config/donor.php`
- Tampilan: `resources/views`. CSS sudah dibangun di `public/css/app.css`. Jika menambah class Tailwind baru:
  ```bash
  npm install
  npm run build:css
  ```
- Semua library JS (Alpine, Chart.js, html5-qrcode, qrcodejs) sudah disertakan di `public/vendor` — aplikasi tetap berjalan tanpa internet di lokasi event (kecuali font Google, yang akan otomatis fallback).

## Struktur Database

| Tabel | Isi |
|---|---|
| `users` | Admin & mahasiswa (`role`), NIM, prodi, angkatan, gol. darah, `qr_token`, `is_active` |
| `guests` | Peserta tanpa akun |
| `events` | Event donor darah |
| `registrations` | Peserta per event (user **atau** guest), kode `DB-YYYY-NNNNN`, status `registered` / `donated` / `rejected` — sumber riwayat donor |
| `certificate_templates` | Template gambar + tata letak per event |
| `certificates` | Nomor, file PDF, token link khusus, status email |

## Deploy ke Hosting (cPanel)

1. Upload semua file (termasuk folder `vendor` hasil `composer install`) ke luar `public_html`, lalu arahkan domain ke folder `public` (atau salin isi `public` ke `public_html` dan sesuaikan path di `index.php`).
2. Set `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domainanda`.
3. Pastikan folder `storage` dan `bootstrap/cache` dapat ditulis.
4. `php artisan migrate --force --seed` dan `php artisan config:cache`.
