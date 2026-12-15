# Riset 01: Laravel + Inertia (React) di cPanel

**Pertanyaan:** Apakah cPanel bisa menjalankan Laravel dengan Inertia (React)?
**Jawaban singkat:** **Bisa**, dengan catatan tidak memakai fitur yang butuh proses yang terus berjalan (SSR, queue worker).

## Temuan

### 1. React tidak dijalankan di server
Inertia memakai routing di sisi server. Laravel mengembalikan HTML awal + JSON props, lalu React merender di browser. Kode React di-compile oleh Vite (`npm run build`) menjadi file JS/CSS statis di `public/build/`. Artinya:
- Server cPanel **tidak perlu Node.js** saat aplikasi berjalan.
- Yang dibutuhkan server hanya PHP + MySQL, sama seperti Laravel biasa.

### 2. Versi PHP & Laravel
- Server sudah **PHP 8.4** (dikonfirmasi pengguna).
- **Laravel 13** (rilis 17 Maret 2026) butuh PHP ≥ 8.3 dan mendukung 8.3–8.5. Bug fix sampai Q3 2027, security fix sampai Q1 2028. Sumber: [Laravel 13 release notes](https://laravel.com/docs/13.x/releases), [Laravel News](https://laravel-news.com/laravel-13-released).
- PHP 8.4 aman untuk Laravel 13.

### 3. Starter kit React resmi
- Komponen: React 19, TypeScript, Tailwind, shadcn/ui, dengan autentikasi lewat **Laravel Fortify**. Sumber: [Starter Kits (13.x)](https://laravel.com/docs/13.x/starter-kits).
- Dokumentasi Laravel tidak konsisten soal versi Inertia (dokumen master menyebut Inertia 2, sementara beberapa kit komunitas memakai Inertia v3). **Versi final mengikuti apa yang terpasang saat scaffold.** Ini tidak memengaruhi kelayakan di cPanel.

### 4. Yang tidak bisa / tidak disarankan di cPanel

| Fitur | Masalah | Solusi |
|---|---|---|
| Inertia SSR | Butuh proses Node yang terus berjalan | Tidak dipakai. Meta tag/OG dirender di Blade (lihat poin 5) |
| `queue:work` permanen | Shared hosting membunuh proses lama | `QUEUE_CONNECTION=sync`. Pekerjaan berat (export) dibatasi ukurannya |
| Laravel Reverb / websocket | Butuh proses permanen dan port | Tidak dibutuhkan |
| `npm` di server | Umumnya tidak tersedia, atau ada lewat "Setup Node.js App" tetapi tidak perlu | Build di lokal/CI |
| Symlink `storage:link` | Kadang dibatasi | Tidak dibutuhkan, karena berkas privat disajikan lewat controller |

### 5. Dampak tanpa SSR: SEO & preview link
- Tanpa SSR, isi landing page dirender oleh JavaScript. Google masih bisa mengindeks (Googlebot menjalankan JS), tetapi **crawler WhatsApp/Facebook/Telegram tidak menjalankan JS**.
- Karena kampanye pendaftaran kemungkinan besar disebar lewat WhatsApp/Instagram, **preview link harus benar**. Solusinya, tag `<title>`, `<meta name="description">`, dan `og:*` ditulis di `resources/views/app.blade.php` (server-side) dengan data dari controller (`Inertia::render(...)->withViewData([...])`).

### 6. Penempatan file di cPanel
- Root aplikasi di `/home/<user>/pelatihangratis`, dengan document root subdomain diarahkan ke `.../public`. cPanel mengizinkan document root subdomain di mana saja di dalam home directory.
- Pola ini lebih aman daripada menaruh seluruh Laravel di `public_html` dan memindahkan `index.php`, karena `.env` dan `storage/` tidak pernah berada di bawah document root.

### 7. Cron
cPanel Cron Jobs cukup untuk pekerjaan harian (pembersihan file yatim, token reset, backup). Di hosting ini perintahnya dipanggil langsung, bukan lewat `schedule:run`, karena `proc_open` dimatikan (K-38).

## Kesimpulan

Stack **Laravel 13 + Inertia + React + MySQL** layak di cPanel dengan PHP 8.4, dengan aturan berikut:
1. Build aset di lokal/CI.
2. Tanpa SSR. Meta tag dirender di Blade.
3. Queue `sync` + cron.
4. Document root diarahkan ke `public/`.
5. Akses SSH/Terminal cPanel **sangat disarankan** untuk deploy dan migrasi.

Keputusan terkait: K-01, K-02, K-03 di [00-keputusan.md](../00-keputusan.md).
