<?php

return [
    // Golongan darah yang tersedia
    'blood_types' => ['A', 'B', 'AB', 'O', 'Belum Tahu'],

    // Daftar program studi (silakan sesuaikan)
    'prodi' => [
        'Sistem Informasi',
        'Teknologi Informasi',
        'Sistem Komputer',
        'Bisnis Digital',
        'Manajemen Informatika',
        'Umum',
    ],

    // Jarak minimal antar donor (hari) - hanya untuk peringatan saat scan
    'min_interval_days' => 60,

    // Prefix kode peserta, contoh: DB-2026-00125
    'code_prefix' => 'DB',

    // Nama ormawa pada format Excel nomor sertifikat
    'ormawa' => 'KSR ITB STIKOM Bali',
];
