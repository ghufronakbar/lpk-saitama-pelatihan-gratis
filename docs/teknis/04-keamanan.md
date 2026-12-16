# Keamanan & Perlindungan Data

Website ini menyimpan **data pribadi**: NIK, nomor BPJS Kesehatan, alamat, tanggal lahir, data kesehatan, dan scan KTP/KK/Akta/BPJS/Ijazah. Data kesehatan termasuk **data pribadi spesifik** menurut UU No. 27/2022 tentang Pelindungan Data Pribadi (UU PDP). Latar belakang ada di [riset/03](../riset/03-keamanan-berkas-dan-pdp.md).

## Checklist aplikasi

### Autentikasi & sesi
- [ ] Password di-hash dengan bcrypt (bawaan Laravel), minimal 8 karakter
- [ ] Rate limit login (5/menit/identitas+IP), register (5/menit/IP), lupa password (5/menit/IP, 5/jam/email, jeda 1 menit per email). Limit register juga membatasi percobaan menebak kode referral
- [ ] Pesan gagal login tidak membedakan "akun tidak ada" dan "password salah"
- [ ] `SESSION_SECURE_COOKIE=true`, cookie `HttpOnly`, `SameSite=Lax`
- [ ] Session di-regenerate setelah login (bawaan)
- [ ] Sesi di perangkat lain keluar setelah kata sandi diganti (`authenticateSessions`)
- [ ] Tautan reset kata sandi memakai `APP_URL`, bukan header `Host` dari request
- [ ] Password admin ≥ 12 karakter. Seeder menolak password lemah di production

### Otorisasi
- [ ] Middleware `role:admin` di seluruh `/dashboard/**` (satu grup route, dicek oleh `AdminAccessTest`)
- [ ] `ApplicationPolicy`: peserta hanya bisa melihat/mengubah miliknya sendiri, dan **mengubah hanya saat `draft`**
- [ ] Berkas: rute peserta `/form/berkas/{type}` tidak menerima ID pendaftaran (selalu milik user yang login) dan memakai `ApplicationPolicy` (`view`/`update`). Admin membuka semua berkas lewat rute `/dashboard/pendaftar/{ulid}/berkas/{type}` (`Gate view`)
- [ ] ID publik memakai ULID, bukan auto-increment
- [ ] Tes otorisasi untuk setiap route sensitif (lihat tes di tiap modul)

### Input & output
- [ ] Semua input lewat Form Request + sanitasi (trim, normalisasi)
- [ ] Mass assignment dijaga dengan `$fillable` eksplisit. `status`, `role`, `referral_id`, `selection_schedule_id`, `submitted_at` **tidak** fillable dari request peserta
- [ ] Kode referral salah dan nonaktif memakai satu pesan yang sama. Tautan `?ref=` hanya disimpan di session setelah lolos cek bentuk (`A-Z0-9`, 3–20), tidak dicek ke database, dan tidak pernah dirender sebagai HTML
- [ ] Mengelola referral dan mengubah referral pendaftar hanya oleh admin (`role:admin` + `ApplicationPolicy::changeReferral`)
- [ ] Mengelola jadwal seleksi dan memilih jadwal pendaftar hanya oleh admin (`role:admin` + `ApplicationPolicy::changeStatus`)
- [ ] React meng-escape output secara default. **Larang** `dangerouslySetInnerHTML` untuk data pengguna
- [ ] CSRF: Inertia/axios otomatis mengirim `X-XSRF-TOKEN`
- [ ] Export Excel: semua string ditulis sebagai tipe teks, dan nilai yang diawali `=`, `+`, `-`, `@`, tab, atau CR diberi *quote prefix* sel untuk mencegah **formula injection** (CSV/Excel injection). Isinya tetap utuh, tanpa tanda `'` yang ikut tersimpan
- [ ] Export dibatasi 10/menit per admin dan maksimal 5.000 baris, dan setiap export dicatat di log (tanpa kata kunci pencarian)
- [ ] Admin tidak bisa mengubah isian pendaftar, dan tidak bisa mengirim draft atas nama peserta (K-08, K-26)

### Berkas
- [ ] Lihat [modul/04-berkas.md](modul/04-berkas.md#sanitasi--keamanan): MIME dari isi file, encode ulang gambar, heuristik PDF, penyimpanan privat, nama acak, header `nosniff`/`no-store`

### Header HTTP
Middleware `SecurityHeaders` untuk semua respons:
- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: DENY` (atau CSP `frame-ancestors 'none'`)
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy: camera=(self), geolocation=(), microphone=()`
- `Strict-Transport-Security: max-age=31536000` (setelah SSL dipastikan stabil)
- Content-Security-Policy dasar (`default-src 'self'; img-src 'self' data: blob:; …`). Uji dulu dengan `Content-Security-Policy-Report-Only`

### Server & konfigurasi
- [ ] `APP_DEBUG=false` di production (stack trace bisa membocorkan isi `.env`)
- [ ] Document root = `public/`, sehingga `.env`, `storage/`, dan `vendor/` tidak bisa diakses dari web
- [ ] `.env` memakai `chmod 600` dan tidak pernah di-commit
- [ ] Dependensi diperiksa dengan `composer audit` dan `npm audit` sebelum setiap deploy

### Log & privasi
- [ ] Jangan log NIK, password, atau isi berkas. Laravel sudah menyembunyikan `password` di exception. Tambahkan `nik` ke `$dontFlash`
- [ ] Log status (audit) disimpan di `application_status_logs`
- [ ] Log aplikasi dirotasi harian dan disimpan 14 hari (`LOG_DAILY_DAYS=14`)

## Kewajiban UU PDP yang tercermin di aplikasi

| Kewajiban | Implementasi |
|---|---|
| Dasar pemrosesan: persetujuan yang jelas | Checkbox persetujuan di langkah 4, dengan waktu tercatat di `consent_at` |
| Transparansi tujuan | Halaman `/kebijakan-privasi`: data apa yang dikumpulkan, untuk apa, berapa lama disimpan, kontak |
| Pembatasan tujuan & minimisasi | Hanya field yang dibutuhkan seleksi. Tidak ada pelacak iklan pihak ketiga di halaman formulir |
| Keamanan pemrosesan | Seluruh checklist di atas |
| Hak subjek data (akses, koreksi, hapus) | Akses: ringkasan di ruang tunggu. Koreksi: lewat admin (manual). Hapus: tombol "Hapus peserta" di detail pendaftar ([modul 5](modul/05-dashboard-admin.md#hapus-peserta)). Salinan di backup database dan file Excel yang sudah diunduh tidak ikut terhapus |
| Retensi | Menunggu Q-08. Rencana: perintah `app:purge-applications --before=YYYY-MM-DD` untuk menghapus data dan berkas lama sesuai kebijakan |
| Pemberitahuan kegagalan pelindungan | Prosedur insiden (di bawah) |

> Dokumen ini adalah panduan teknis, bukan nasihat hukum. Kebijakan privasi final sebaiknya ditinjau oleh pihak legal/manajemen LPK.

## Prosedur insiden (ringkas)

1. **Batasi**: `php artisan down`, ganti password admin dan DB, cabut akses yang mencurigakan.
2. **Telusuri**: periksa log server cPanel (Raw Access, Errors), log Laravel, dan `application_status_logs`.
3. **Pulihkan** dari backup bersih jika data rusak.
4. **Beri tahu**: UU PDP mewajibkan pemberitahuan tertulis kepada subjek data dan lembaga terkait paling lambat **3 × 24 jam** sejak kegagalan pelindungan diketahui. Keputusan dan isi pemberitahuan ada di tangan manajemen LPK.
5. **Catat** kronologi dan perbaikan.
