# Modul 2: Autentikasi & Akun (`/register`, `/login`)

Dasar: Laravel Fortify dari React starter kit. Bagian di bawah menjelaskan apa yang **diubah** dari bawaan starter kit.

## Register (`/register`)

### Field
| Field | Aturan | Sanitasi (server) |
|---|---|---|
| Nama lengkap | wajib, 3–100 karakter, hanya huruf/spasi/`'` `.` `,` `-` | trim, spasi ganda jadi satu. Huruf besar/kecil tidak diubah |
| Email | wajib, `email:rfc`, maks. 191, unique | trim, **lowercase** |
| Nomor WhatsApp | wajib, format HP Indonesia, unique | hapus selain digit, awalan `+62`/`62`/`8` jadi **`08…`**, lalu cek regex `^08[1-9][0-9]{7,10}$` |
| Password | wajib, min. 8 karakter, konfirmasi | — |
| Konfirmasi password | sama dengan password | — |
| Kode referral | **wajib** (K-41), kode referral yang ada dan aktif. Kosong: "Kode referral wajib diisi." Salah/nonaktif: "Kode referral tidak ditemukan atau sudah tidak berlaku…". Akun tidak dibuat | hapus spasi, **huruf besar** |

Rincian aturan dan contoh kasus ada di [riset/04](../../riset/04-normalisasi-validasi-data.md).

### Perilaku
- Sanitasi dijalankan **sebelum validasi** (di `CreateNewUser` / `prepareForValidation`). Dengan begitu `628123…` dan `08123…` dianggap nomor yang sama oleh aturan `unique`.
- Field nomor di frontend menampilkan hasil normalisasi saat kolom ditinggalkan (blur), misalnya peserta mengetik `+62 812-3456-7890` dan kolom berubah menjadi `081234567890`. Ini hanya kenyamanan, karena server tetap menormalisasi ulang.
- Teks bantu di bawah field nomor: "Pastikan nomor aktif di WhatsApp. Admin akan menghubungi lewat nomor ini."
- Setelah berhasil: login otomatis, lalu redirect ke `/form`. Baris `applications` (status `draft`) dibuat bersama akunnya dalam satu transaksi, jadi setiap akun langsung muncul di daftar Pendaftar (K-49). `/form` tetap memanggil `ensureApplication()` untuk akun lama yang belum punya.
- Field `role` dan `referral_id` dari request diabaikan, karena keduanya tidak termasuk `$fillable`. Referral hanya bisa dipilih lewat `referral_code`.
- Kolom kode referral terisi otomatis dari tautan `/register?ref=KODE` atau `/?ref=KODE` (K-36, K-43, lihat [modul 6](06-referral.md#tautan-referral)). Jika URL `/register` itu sendiri membawa `?ref=KODE`, kolomnya terkunci (K-50). Selain itu peserta tetap bisa mengubahnya.
- Verifikasi email **tidak diwajibkan** (sesuai Overview: cukup nama, email, nomor, password).
- Rate limit: 5 register per menit per IP (dicek di `CreateNewUser`, karena route register milik Fortify tidak punya limiter bawaan).

## Login (`/login`)

- Satu field **"Email atau nomor WhatsApp"** bernama `login` (`config/fortify.php` → `'username' => 'login'`), ditambah kata sandi dan "Ingat saya".
- Logika di `Fortify::authenticateUsing()`:
  1. Input mengandung `@`: diperlakukan sebagai email (trim, lowercase), cari berdasarkan `email`.
  2. Selain itu: dinormalisasi sebagai nomor HP, cari berdasarkan `phone`.
  3. Cocokkan password dengan `Hash::check`.
- Pesan gagal bersifat umum: "Email/nomor WhatsApp atau kata sandi salah." (`lang/id/auth.php`). Pesan ini tidak membocorkan apakah akun ada. Jika akun tidak ditemukan, server tetap melakukan hashing supaya waktu responsnya setara.
- Rate limit: 5 percobaan per menit per kombinasi (identitas + IP). Ini bawaan Fortify, dengan kunci yang memakai identitas yang sudah dinormalisasi.
- Redirect setelah login: admin ke `/dashboard`, peserta ke `/form` (`App\Http\Responses\LoginResponse`/`RegisterResponse`, `UserRole::homePath()`). User yang sudah login lalu membuka `/login` juga diarahkan ke halaman perannya (`redirectUsersTo` di `bootstrap/app.php`).

## Lupa password

Alur: `/login` → "Lupa kata sandi?" → `/forgot-password` (isi **email**) → email berisi tautan → `/reset-password/{token}` → kata sandi baru → kembali ke `/login`. Berlaku untuk peserta dan admin.

- Dasarnya Fortify, email dikirim lewat SMTP Gmail (K-16, K-48). Nilai `.env` ada di [infra bagian 5](../03-infra-cpanel.md#5-email-pengirim).
- Tautan berlaku **60 menit**, sekali pakai, dan hanya tautan terbaru yang berlaku (`config/auth.php`).
- Email: `App\Notifications\ResetPasswordNotification`, tema di `resources/views/vendor/mail/html/`. Dikirim langsung tanpa antrean, karena tidak ada queue worker di hosting.
- Alamat tautan selalu memakai `APP_URL`, bukan header `Host`, supaya token tidak bisa dibelokkan ke domain lain.
- Email yang belum terdaftar **diberi tahu** (K-47).
- Batas permintaan (`App\Http\Controllers\Auth\PasswordResetLinkController`): 5 per menit per IP, 5 per jam per email, dan jeda 1 menit untuk email yang sama.
- Jika server email bermasalah (batas tunggu 15 detik), peserta melihat pesan "Email gagal dikirim…" dan bisa langsung mencoba lagi. Error dicatat di log Laravel.
- Setelah kata sandi diganti dengan cara apa pun, **semua perangkat lain otomatis keluar** (`authenticateSessions` di `bootstrap/app.php`).
- Di lokal dengan `MAIL_MAILER=log`, isi email dan tautannya ada di `storage/logs/laravel.log`.
- Jika peserta tidak punya akses ke email, jalur cadangannya adalah menghubungi admin via WA. Admin mereset lewat `php artisan app:reset-password {email|hp}` (fitur reset di UI masuk backlog).

## Peran & middleware

- `users.role`: `admin` | `participant` (enum `UserRole`).
- Middleware `EnsureRole` dengan alias `role`:
  - `role:participant` di grup `/form/**`. Admin yang mengakses diarahkan ke `/dashboard`.
  - `role:admin` di grup `/dashboard/**`. Peserta yang mengakses diarahkan ke `/form` (bukan 403, supaya tidak membingungkan).
- Route `dashboard` bawaan starter kit (untuk semua user) **diganti** oleh dashboard admin.

## Penyesuaian dari starter kit

| Bawaan starter kit | Perubahan |
|---|---|
| Register: name, email, password | + `phone`, + kode referral, + sanitasi, + membuat `applications` |
| Login: email | Email **atau** nomor HP |
| Settings: profil (ubah nama/email), password, appearance, hapus akun, 2FA, passkey | Peserta: **hanya ganti password** (K-17). Hapus akun dimatikan (data pendaftaran tidak boleh hilang sepihak). 2FA dan passkey dimatikan untuk peserta. Untuk admin bisa diaktifkan (opsional, backlog) |
| Verifikasi email | Dimatikan |
| Dashboard `/dashboard` untuk semua user | Khusus admin |
| Teks bahasa Inggris | Diterjemahkan ke bahasa Indonesia (`lang/id`, `APP_LOCALE=id`) |

## Akun admin

- Seeder: `php artisan db:seed --class=AdminSeeder` membaca `config('lpk.admin')` (dari `ADMIN_*` di `.env`). Seeder bisa dijalankan ulang tanpa membuat duplikat.
- **Production:** pakai `php artisan app:create-admin` (interaktif), lalu kosongkan `ADMIN_PASSWORD` di `.env`. Seeder membaca lewat config, sehingga tetap berfungsi saat config di-cache.
- Reset kata sandi oleh admin teknis: `php artisan app:reset-password {email|nomor}` (opsi `--generate` membuat kata sandi acak).

## Tes yang wajib ada

- Register dengan `+62 812-3456-7890` tersimpan sebagai `081234567890`.
- Register dengan `Budi@Gmail.COM ` tersimpan sebagai `budi@gmail.com`.
- Register kedua dengan nomor yang sama dalam format lain (`6281234567890`) ditolak (unique).
- Kode referral: kosong ditolak, ` budi 01 ` cocok dengan `BUDI01`, kode tidak ada/nonaktif/berkarakter aneh ditolak tanpa membuat akun, tautan `?ref=` mengisi kolom (lihat [modul 6](06-referral.md#tes)).
- Login berhasil memakai email (huruf besar/kecil apa pun) dan memakai nomor (format apa pun).
- Peserta tidak bisa membuka `/dashboard`, dan admin tidak bisa membuka `/form`.
- Percobaan login ke-6 dalam 1 menit kena throttle.
- Lupa kata sandi (`PasswordResetTest`): isi email, tautan sekali pakai dan kedaluwarsa, batas permintaan, SMTP gagal, header `Host` palsu, dan sesi perangkat lain keluar.
