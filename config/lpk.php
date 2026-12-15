<?php

/*
|--------------------------------------------------------------------------
| Identitas & kontak LPK Saitama
|--------------------------------------------------------------------------
|
| Nilai yang tampil di landing page, footer, ruang tunggu, dan email.
| Sumber: ptsaitama.com (lihat docs/riset/05-profil-lpk-saitama.md).
| Nomor WhatsApp masih menunggu konfirmasi tim LPK (Q-05).
|
*/

return [

    'name' => 'LPK Saitama',

    'legal_name' => 'PT Saitama Juara Mendunia',

    'since' => 2013,

    // Format 08… (lihat App\Support\PhoneNumber). Link wa.me dibuat dari nilai ini.
    'whatsapp' => env('LPK_WHATSAPP', '082189948297'),

    'address' => 'Jl. Pahlawan, Jl. Prajenan No. 9, Mangunan, Mertoyudan, Kab. Magelang, Jawa Tengah 56172',

    'links' => [
        'company' => 'https://ptsaitama.com',
        'lpk' => 'https://www.lpksaitama.com',
    ],

    /*
    | Meta tag & Open Graph yang dirender di server (resources/views/app.blade.php).
    | Tanpa SSR, crawler WhatsApp/Facebook tidak menjalankan JavaScript, jadi
    | judul & deskripsi untuk preview link harus ada di HTML awal.
    */
    'meta' => [
        'title' => 'Pelatihan Bahasa Jepang Gratis - LPK Saitama Magelang',
        'description' => 'Daftar online Program Pelatihan Bahasa Jepang Gratis dari LPK Saitama Magelang, mitra IM Japan sejak 2013. Buat akun, isi formulir, upload berkas, semua dari HP.',
        'image' => 'og-image.jpg',
        'image_alt' => 'Program Pelatihan Bahasa Jepang Gratis - LPK Saitama Magelang',
    ],

    /*
    | Akun admin awal untuk Database\Seeders\AdminSeeder (dipakai di lokal).
    | Di production lebih aman memakai `php artisan app:create-admin` (interaktif),
    | lalu kosongkan ADMIN_PASSWORD di .env.
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin LPK Saitama'),
        'email' => env('ADMIN_EMAIL'),
        'phone' => env('ADMIN_PHONE'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
