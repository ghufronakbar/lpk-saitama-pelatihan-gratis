# Infrastruktur: Dev Lokal & Server cPanel

## Ringkasan lingkungan

| | Development (lokal) | Production |
|---|---|---|
| URL | `http://localhost:8000` | `https://pelatihangratis.ptsaitama.com` |
| PHP | 8.4 (Herd / Homebrew) | 8.4 (cPanel MultiPHP) |
| Node | 20+ (untuk `npm run dev`/`build`) | **tidak perlu** |
| DB | MySQL di Docker (milik pengguna) | MySQL cPanel |
| Berkas | `storage/app/private` lokal | `storage/app/private` di home cPanel |
| Email | `MAIL_MAILER=log` | SMTP cPanel |
| Cron | `php artisan schedule:work` (manual) | cron cPanel `schedule:run` tiap menit |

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

LPK_WHATSAPP=082189948297
```

> Catatan: Laravel 13 meletakkan timezone di `config/app.php`. Jika `APP_TIMEZONE` tidak dibaca dari env, set `'timezone' => 'Asia/Jakarta'` langsung di config.

## Setup server cPanel (sekali)

### 1. Struktur folder

Kode aplikasi diletakkan **di luar** `public_html`. Hanya folder `public/` yang menjadi document root:

```
/home/<cpuser>/
├── pelatihangratis/            ← root aplikasi Laravel (berisi .env, app/, storage/, vendor/ …)
│   └── public/                 ← DOCUMENT ROOT subdomain
└── public_html/                ← website utama ptsaitama.com (tidak disentuh)
```

### 2. Subdomain
cPanel → **Domains** (atau **Subdomains** di versi lama) → buat `pelatihangratis.ptsaitama.com` dengan document root `/home/<cpuser>/pelatihangratis/public`.

> Jika DNS ptsaitama.com tidak dikelola di cPanel yang sama, tambahkan record `A`/`CNAME` untuk `pelatihangratis` di pengelola DNS.

### 3. PHP
- **MultiPHP Manager**: set subdomain ke **PHP 8.4** (`ea-php84`).
- Pastikan ekstensi aktif (cek via **Select PHP Version** di CloudLinux, atau `php -m` via SSH): `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- **MultiPHP INI Editor**: `upload_max_filesize=10M`, `post_max_size=12M`, `memory_limit=256M`, `max_execution_time=60`.

### 4. Database
cPanel → **MySQL Databases**: buat DB `<cpuser>_pelatihan` dan user `<cpuser>_pelatihan` dengan password kuat, lalu beri **ALL PRIVILEGES** ke DB tersebut. Gunakan collation `utf8mb4_unicode_ci`.

### 5. Email pengirim
cPanel → **Email Accounts**: buat `no-reply@ptsaitama.com` (Q-04). Data SMTP ada di "Connect Devices".

### 6. SSL
cPanel → **SSL/TLS Status** → jalankan **AutoSSL** untuk subdomain. Pastikan sertifikat aktif sebelum go-live.

### 7. `.env` production

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://pelatihangratis.ptsaitama.com
APP_LOCALE=id

DB_HOST=localhost
DB_DATABASE=<cpuser>_pelatihan
DB_USERNAME=<cpuser>_pelatihan
DB_PASSWORD=********

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_LIFETIME=240
CACHE_STORE=database
QUEUE_CONNECTION=sync
LOG_CHANNEL=daily
LOG_LEVEL=warning

MAIL_MAILER=smtp
MAIL_HOST=mail.ptsaitama.com
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=no-reply@ptsaitama.com
MAIL_PASSWORD=********
MAIL_FROM_ADDRESS=no-reply@ptsaitama.com
MAIL_FROM_NAME="LPK Saitama"
```

Hak akses: `chmod 600 .env`, sedangkan `storage/` dan `bootstrap/cache/` writable oleh user cPanel (umumnya `755`/`644` sudah cukup karena PHP berjalan sebagai user cPanel).

### 8. Cron
cPanel → **Cron Jobs** → setiap menit:

```bash
cd /home/<cpuser>/pelatihangratis && /usr/local/bin/ea-php84 artisan schedule:run >> /dev/null 2>&1
```

Path binary PHP bisa berbeda antar server. Cek dengan `ls /usr/local/bin/ea-php*` atau `/opt/cpanel/ea-php84/root/usr/bin/php`.

Jadwal yang didaftarkan aplikasi:
| Perintah | Frekuensi |
|---|---|
| `app:prune-orphan-documents` | harian 02:00 |
| `auth:clear-resets` (hapus token reset password kedaluwarsa) | harian |
| Backup DB, jika memakai opsi di bawah | harian 01:00 |

Session kedaluwarsa di tabel `sessions` dibersihkan otomatis oleh driver `database` (mekanisme *lottery* bawaan Laravel), jadi tidak perlu jadwal khusus.

## Deploy

React di-build **sebelum** upload, sehingga server hanya menerima file PHP + `public/build`.

### Opsi A: rsync via SSH (rekomendasi, jika SSH tersedia)

Script `deploy.sh` di lokal/CI:

```bash
set -euo pipefail
composer install --no-dev --optimize-autoloader
npm ci && npm run build

rsync -az --delete \
  --exclude='.env' --exclude='storage/' --exclude='node_modules/' \
  --exclude='.git/' --exclude='tests/' \
  ./ <cpuser>@<host>:~/pelatihangratis/

ssh <cpuser>@<host> 'cd ~/pelatihangratis && \
  /usr/local/bin/ea-php84 artisan down --retry=15 && \
  /usr/local/bin/ea-php84 artisan migrate --force && \
  /usr/local/bin/ea-php84 artisan optimize && \
  /usr/local/bin/ea-php84 artisan up'
```

`storage/` dikecualikan dari rsync supaya berkas peserta dan log tidak terhapus. Saat deploy pertama, buat strukturnya dulu (`storage/app/private`, `storage/framework/{cache,sessions,views}`, `storage/logs`).

Nantinya script ini bisa dijalankan dari **GitHub Actions** saat push ke `main` (simpan SSH key di secrets).

### Deploy pertama dan data wilayah

Setelah migrasi pertama, isi data wilayah dan akun admin **sekali**:

```bash
/usr/local/bin/ea-php84 artisan db:seed --force   # wilayah Laravolt (upsert, ±84 ribu baris) + AdminSeeder
```

- Data wilayah (±20 MB di MySQL) wajib ada sebelum formulir dibuka: tanpa data ini dropdown alamat kosong dan langkah 1 tidak bisa dilanjutkan.
- Seeder wilayah memakai upsert, jadi aman dijalankan ulang. Di laptop selesai ±7 detik. Di shared hosting perkirakan 15–30 detik.
- Deploy berikutnya **tidak perlu** seeding ulang, kecuali saat memperbarui data wilayah (lihat [riset/06](../riset/06-data-wilayah.md#5-memperbarui-data-wilayah)). Setelah seeding ulang, jalankan `artisan cache:clear`.
- **Tanpa SSH/Terminal**: ekspor 4 tabel `indonesia_*` dari database lokal (`mysqldump ... indonesia_provinces indonesia_cities indonesia_districts indonesia_villages | gzip`, ±3 MB setelah gzip), lalu impor lewat **phpMyAdmin → Import** di cPanel. Tabelnya sendiri dibuat oleh migrasi.

### Opsi B: Upload manual (jika tidak ada SSH)

1. Di lokal: jalankan `composer install --no-dev -o` dan `npm run build`, lalu zip project **tanpa** `.env`, `storage/`, `node_modules/`, `.git/`.
2. cPanel **File Manager**: upload zip ke `~/pelatihangratis`, lalu Extract (timpa).
3. Migrasi tanpa SSH: lewat **Terminal** cPanel jika tersedia. Jika tidak, buat route darurat sekali pakai yang dilindungi token. Ini tidak direkomendasikan, jadi minta akses SSH/Terminal ke penyedia hosting.

### Checklist setelah deploy
- [ ] `https://pelatihangratis.ptsaitama.com` terbuka dengan SSL valid
- [ ] Dropdown alamat menampilkan 38 provinsi (data wilayah sudah di-seed)
- [ ] Register, autosave, upload, dan kirim berjalan
- [ ] Admin bisa login, melihat detail, membuka berkas, dan export
- [ ] `https://pelatihangratis.ptsaitama.com/.env` menghasilkan 404 (bukti document root sudah benar)
- [ ] Log `storage/logs/laravel-*.log` tidak berisi error baru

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

Kuota hosting perlu dicek (Q-03). Pantau lewat cPanel → **Disk Usage**.

## Backup

| Data | Cara | Frekuensi |
|---|---|---|
| Database | cPanel **Backup** / JetBackup (jika ada). Tambahan: `mysqldump` via cron ke `~/backups/db/` dengan retensi 14 hari | harian |
| Berkas peserta | Ikut backup home directory cPanel | harian/mingguan (sesuai hosting) |
| Salinan di luar server | Unduh backup secara berkala ke penyimpanan milik LPK yang aman (terenkripsi) | mingguan |

Backup berisi data pribadi, sehingga diperlakukan sama ketatnya dengan data utama (lihat [keamanan](04-keamanan.md)).

## Monitoring sederhana

- Uptime: layanan gratis (misalnya UptimeRobot) yang mengecek `/up` (health route bawaan Laravel) setiap 5 menit.
- Error: `LOG_CHANNEL=daily` + cek berkala. Opsional: notifikasi error ke email admin teknis.
