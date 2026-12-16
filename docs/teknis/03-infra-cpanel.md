# Infrastruktur: Dev Lokal & Server cPanel

## Ringkasan lingkungan

| | Development (lokal) | Production |
|---|---|---|
| URL | `http://localhost:8000` | `https://pelatihangratis.ptsaitama.com` |
| PHP | 8.4 (Herd / Homebrew) | 8.4 (cPanel MultiPHP) |
| Node | 20+ (untuk `npm run dev`/`build`) | **tidak perlu** |
| DB | MySQL di Docker (milik pengguna) | MariaDB 10.11 di cPanel |
| Berkas | `storage/app/private` lokal | `storage/app/private` di home cPanel |
| Email | `MAIL_MAILER=log`, atau SMTP Gmail untuk uji kirim | SMTP Gmail dengan app password (K-48) |
| Cron | Dijalankan manual bila perlu | cron cPanel harian, memanggil perintah langsung |

## Development lokal

```bash
# 1. Dependensi
composer install
npm install

# 2. Env
cp .env.example .env
php artisan key:generate
# Sesuaikan DB_* dengan container MySQL Docker (host 127.0.0.1, port yang di-publish)

# 3. Database
php artisan migrate --seed          # data wilayah Laravolt (±7 detik) + AdminSeeder
php artisan db:seed --class=DemoSeeder   # opsional: 50 pendaftar palsu (butuh data wilayah)

# 4. Jalankan (server + vite + log, dari script starter kit)
composer run dev
```

Contoh `.env` lokal:

```dotenv
APP_NAME="Pelatihan Gratis LPK Saitama"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pelatihan_gratis
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
MAIL_MAILER=log

ADMIN_NAME="Admin LPK Saitama"
ADMIN_EMAIL=admin@example.test
ADMIN_PHONE=081200000000
ADMIN_PASSWORD=ganti-password-panjang-ini

LPK_WHATSAPP=085181883503
```

> Catatan: Laravel 13 meletakkan timezone di `config/app.php`. Jika `APP_TIMEZONE` tidak dibaca dari env, set `'timezone' => 'Asia/Jakarta'` langsung di config.

## Server production

Terpasang sejak 2026-12-15 di shared hosting Rumahweb (LiteSpeed, cPanel). **Data di sini adalah data asli**, dan tidak ada staging (K-40).

| Hal | Kondisi |
|---|---|
| Kode | `~/pelatihangratis`, di luar `public_html` |
| Document root | Symlink `~/public_html/pelatihangratis/public` → `~/pelatihangratis/public` |
| PHP | 8.4, `/usr/local/bin/ea-php84`, semua ekstensi yang dibutuhkan aktif |
| Batas PHP bawaan | `upload_max_filesize` dan `post_max_size` 10M, `memory_limit` 256M |
| Fungsi PHP yang dimatikan | `proc_open`, `exec`, `symlink`, `mail`, dan lainnya. Akibatnya `schedule:run` dan `storage:link` tidak bisa dipakai |
| Database | MariaDB 10.11, database dan user `<cpuser>_pelatihan`, `utf8mb4` |
| SSL | AutoSSL, `http://` dialihkan ke `https://` |
| Email | SMTP Gmail `smtp.gmail.com:465`, aktif sejak 2026-12-16. Login dari server sudah diuji |
| Cron | Harian pukul 02:00 |
| Backup otomatis | **Belum ada** |
| Yang tidak tersedia | `rsync`, `composer`, Node.js |

Akun cPanel ini dipakai bersama website utama dan beberapa situs lain. Pekerjaan untuk aplikasi ini hanya menyentuh `~/pelatihangratis`, `~/public_html/pelatihangratis`, `~/backups/db`, dan database `<cpuser>_pelatihan`.

### Akses SSH

Port SSH Rumahweb adalah **2223** (port 22 ditolak). Kunci publik didaftarkan di cPanel → **SSH Access → Manage SSH Keys**, lalu di-*Authorize*. Alias di `~/.ssh/config`:

```
Host saitama
    HostName ptsaitama.com
    User <cpuser>
    Port 2223
    IdentityFile ~/.ssh/saitama_cpanel
    IdentitiesOnly yes
```

Setelah itu cukup `ssh saitama`.

## Setup server cPanel

Semua langkah di bawah sudah dikerjakan. Dicatat untuk perbaikan atau pindah hosting.

### 1. Struktur folder

Kode aplikasi diletakkan **di luar** `public_html`. Di dalam `public_html` hanya ada satu symlink ke folder `public/`:

```
/home/<cpuser>/
├── pelatihangratis/            ← root aplikasi Laravel (berisi .env, app/, storage/, vendor/ …)
│   └── public/                 ← isi yang boleh diakses web
└── public_html/                ← website utama ptsaitama.com (tidak disentuh)
    └── pelatihangratis/
        └── public → /home/<cpuser>/pelatihangratis/public   ← DOCUMENT ROOT subdomain (symlink)
```

> **Jangan memindahkan kode ke dalam `public_html`.** Folder itu adalah document root ptsaitama.com, sehingga berkas KTP peserta di `storage/` bisa terbuka lewat `ptsaitama.com/pelatihangratis/...` (K-39). Server memang memblokir `.env` dan `*.log` (403), tetapi tidak memblokir gambar dan PDF.

### 2. Subdomain
Hosting ini memaksa document root berada di dalam `public_html`: isian `pelatihangratis/public` otomatis menjadi `public_html/pelatihangratis/public`. Karena itu folder tersebut diganti symlink. Yang dijalankan pada 2026-12-15:

```bash
uapi SubDomain addsubdomain domain=pelatihangratis rootdomain=ptsaitama.com dir=pelatihangratis/public
mkdir -p ~/pelatihangratis
mv ~/public_html/pelatihangratis/public ~/pelatihangratis/public
ln -s ~/pelatihangratis/public ~/public_html/pelatihangratis/public
```

Zona DNS dikelola cPanel yang sama, jadi record subdomain dibuat otomatis (aktif dalam ±2 menit).

### 3. PHP
- **MultiPHP Manager**: set subdomain ke **PHP 8.4** (`ea-php84`).
- Pastikan ekstensi aktif (cek via **Select PHP Version** di CloudLinux, atau `php -m` via SSH): `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- Batas bawaan server (upload 10M, memori 256M) sudah cukup untuk batas aplikasi 5 MB per berkas, jadi tidak diubah. Jika perlu, ubah lewat **MultiPHP INI Editor**.

### 4. Database
cPanel → **MySQL Databases**: buat DB `<cpuser>_pelatihan` dan user `<cpuser>_pelatihan` dengan password kuat, lalu beri **ALL PRIVILEGES** ke DB tersebut. Default server adalah `latin1`, jadi ubah: `ALTER DATABASE ... CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`.

### 5. Email pengirim
Email lupa kata sandi dikirim lewat **SMTP Gmail** milik LPK dengan *app password* (K-48). Terpasang di server sejak 2026-12-16.

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME=alamat-gmail-lpk
MAIL_PASSWORD="app password 16 karakter"
MAIL_FROM_ADDRESS=alamat-gmail-lpk
MAIL_FROM_NAME="${APP_NAME}"
```

- `smtps` harus dengan port **465**. Pasangan `smtps` + `587` gagal tersambung (587 memakai `MAIL_SCHEME=smtp`).
- App password dibuat di akun Google → Security → **App passwords** (perlu verifikasi 2 langkah). Jika password akun Google diganti, app password ikut dicabut dan harus dibuat ulang.
- `MAIL_FROM_ADDRESS` harus sama dengan akun Gmail-nya. Gmail mengganti alamat pengirim lain.
- Gmail membatasi ±500 email per hari.
- **Email terkirim tersimpan di folder Terkirim akun Gmail itu, termasuk tautan reset yang masih berlaku 60 menit.** Siapa pun yang bisa membuka kotak email itu bisa mengambil alih akun peserta maupun admin, jadi batasi aksesnya.

Jika nilainya diubah, perbarui cache: `ssh saitama 'cd pelatihangratis && /usr/local/bin/ea-php84 artisan optimize'`. Uji kirim ke alamat sendiri (ganti `EMAIL_TUJUAN`), tanpa pesan error berarti terkirim:

```bash
ssh saitama 'cd pelatihangratis && /usr/local/bin/ea-php84 artisan tinker --execute="Mail::raw(\"Tes email\", fn (\$m) => \$m->to(\"EMAIL_TUJUAN\")->subject(\"Tes email\"));"'
```

Alternatif jika ingin memakai alamat `@ptsaitama.com`: buat akun di cPanel → **Email Accounts**, lalu pakai `MAIL_HOST=mail.ptsaitama.com` port 465. MX, SPF, dan DKIM domain sudah ada. `sendmail` dan `mail` tidak bisa dipakai, karena hosting mematikan `proc_open` dan `mail`.

### 6. SSL
cPanel → **SSL/TLS Status** → jalankan **AutoSSL** untuk subdomain. Pastikan sertifikat aktif sebelum go-live. Lalu nyalakan **Force HTTPS Redirect** di cPanel → **Domains**, karena cookie login hanya dikirim lewat https (`SESSION_SECURE_COOKIE=true`).

### 7. `.env` production

Templatnya ada di [`.env.production.example`](../../.env.production.example). Saat deploy pertama, `deploy.sh` menyalinnya menjadi `.env` di server (hak akses `600`) dan membuat `APP_KEY`. Setelah itu isi semua nilai `ISI_DI_SERVER` **langsung di server**:

```bash
ssh -t saitama nano pelatihangratis/.env
```

- Rahasia (password DB, admin, SMTP) tidak masuk git. Salinan `.env` server disimpan di laptop pengelola sebagai `.env.production` (diabaikan git). Jika `.env` server diubah, perbarui salinannya: `scp saitama:pelatihangratis/.env .env.production`.
- Nilai yang memuat spasi atau `#` harus diapit tanda kutip.
- Email lupa kata sandi hanya terkirim jika `MAIL_*` benar, lihat [bagian 5](#5-email-pengirim).
- Setelah mengubah `.env`, perbarui cache konfigurasi: `ssh saitama 'cd pelatihangratis && /usr/local/bin/ea-php84 artisan optimize'`.

### 8. Cron
cPanel → **Cron Jobs** → sekali sehari pukul 02:00 (`0 2 * * *`):

```bash
cd ~/pelatihangratis && { /usr/local/bin/ea-php84 artisan app:prune-orphan-documents; /usr/local/bin/ea-php84 artisan auth:clear-resets; } >> storage/logs/cron.log 2>&1
```

Terpasang sejak 2026-12-15. Hasilnya bisa dilihat di `storage/logs/cron.log`. Akun cPanel ini juga memuat cron milik situs lain, jadi jangan menimpa seluruh crontab.

| Perintah | Fungsi |
|---|---|
| `app:prune-orphan-documents` | Hapus berkas yang tidak tercatat di database |
| `auth:clear-resets` | Hapus token reset password kedaluwarsa |

**Jangan memakai `schedule:run`.** Hosting mematikan fungsi PHP `proc_open`, sehingga `Schedule::command()` gagal dengan *"The Process class relies on proc_open"* (K-38). Pekerjaan terjadwal baru ditambahkan sebagai perintah di cron, bukan di `routes/console.php`.

Session kedaluwarsa di tabel `sessions` dibersihkan otomatis oleh driver `database` (mekanisme *lottery* bawaan Laravel), jadi tidak perlu jadwal khusus.

## Deploy

Lihat [05-deploy.md](05-deploy.md): langkah deploy, aturan migrasi, backup sebelum migrasi, dan penanganan masalah.

## Kapasitas disk

Setelah kompresi, perkiraannya adalah sebagai berikut.

| Komponen | Perkiraan per pendaftar |
|---|---|
| 4 foto berkas (JPEG ≤ 2000 px, q80) | 4 × 0,3–0,6 MB |
| 1 berkas PDF (jika ada) | 0,5–3 MB |
| **Total** | **≈ 2–5 MB** |

| Jumlah pendaftar | Perkiraan disk berkas |
|---|---|
| 500 | 1–2,5 GB |
| 1.000 | 2–5 GB |
| 5.000 | 10–25 GB |

Menurut cPanel (2026-12-16) kuota disk akun tidak dibatasi, tetapi **jumlah file (inode) dibatasi 250.000** untuk semua situs di akun ini, dengan sisa ±73.000. Aplikasi memakai ±12.000, dan tiap pendaftar menambah ±5 file. Pantau lewat cPanel → **Disk Usage** dan **Statistics**.

## Backup

> Tabel ini masih **rencana**. Sampai 2026-12-16 belum ada backup otomatis. Yang ada hanya backup penuh cPanel tanggal 2026-12-15, dibuat **sebelum** aplikasi ini dipasang, jadi tidak memuat data pendaftar.

| Data | Cara | Frekuensi |
|---|---|---|
| Database | `mysqldump` via cron ke `~/backups/db/` dengan retensi 14 hari. Backup manual: [05-deploy.md](05-deploy.md#backup-database-sebelum-migrasi) | harian |
| Berkas peserta | Backup **Home Directory** di cPanel (manual) | mingguan |
| Salinan di luar server | Unduh backup secara berkala ke penyimpanan milik LPK yang aman (terenkripsi) | mingguan |

Backup berisi data pribadi, sehingga diperlakukan sama ketatnya dengan data utama (lihat [keamanan](04-keamanan.md)).

## Monitoring sederhana

- Uptime: layanan gratis (misalnya UptimeRobot) yang mengecek `/up` (health route bawaan Laravel) setiap 5 menit.
- Error: `LOG_CHANNEL=daily` + cek berkala. Opsional: notifikasi error ke email admin teknis.
