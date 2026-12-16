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

LPK_WHATSAPP=082189948297
```

> Catatan: Laravel 13 meletakkan timezone di `config/app.php`. Jika `APP_TIMEZONE` tidak dibaca dari env, set `'timezone' => 'Asia/Jakarta'` langsung di config.

## Setup server cPanel (sekali)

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
- **MultiPHP INI Editor**: `upload_max_filesize=10M`, `post_max_size=12M`, `memory_limit=256M`, `max_execution_time=60`.

### 4. Database
cPanel → **MySQL Databases**: buat DB `<cpuser>_pelatihan` dan user `<cpuser>_pelatihan` dengan password kuat, lalu beri **ALL PRIVILEGES** ke DB tersebut. Default server adalah `latin1`, jadi ubah: `ALTER DATABASE ... CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`.

### 5. Email pengirim
cPanel → **Email Accounts**: buat `no-reply@ptsaitama.com` (Q-04). Data SMTP ada di "Connect Devices".

### 6. SSL
cPanel → **SSL/TLS Status** → jalankan **AutoSSL** untuk subdomain. Pastikan sertifikat aktif sebelum go-live. Lalu nyalakan **Force HTTPS Redirect** di cPanel → **Domains**, karena cookie login hanya dikirim lewat https (`SESSION_SECURE_COOKIE=true`).

### 7. `.env` production

Templatnya ada di [`.env.production.example`](../../.env.production.example). Saat deploy pertama, `deploy.sh` menyalinnya menjadi `.env` di server (hak akses `600`) dan membuat `APP_KEY`. Setelah itu isi semua nilai `ISI_DI_SERVER` **langsung di server**:

```bash
ssh -t saitama nano pelatihangratis/.env
```

- Rahasia (password DB, admin, SMTP) tidak masuk git. Salinan `.env` server disimpan di laptop pengelola sebagai `.env.production` (diabaikan git). Jika `.env` server diubah, perbarui salinannya: `scp saitama:pelatihangratis/.env .env.production`.
- Nilai yang memuat spasi atau `#` harus diapit tanda kutip.
- Selama `MAIL_MAILER=log`, email lupa kata sandi **tidak terkirim**. Nilai SMTP-nya tertulis sebagai komentar di templat.
- Setelah mengubah `.env`, jalankan `/usr/local/bin/ea-php84 artisan optimize` di server, karena konfigurasi di-cache.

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

React di-build **sebelum** upload, sehingga server hanya menerima file PHP + `public/build`.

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

Kondisi server (dicek 2026-12-15): PHP 8.4 di `/usr/local/bin/ea-php84` dengan semua ekstensi, `mysqldump` dan `uapi` tersedia, **tanpa** `rsync`, `composer`, dan Node.js. Fungsi PHP `proc_open`, `exec`, `symlink`, dan `mail` dimatikan, jadi `storage:link` juga tidak bisa dipakai (aplikasi ini memang tidak membutuhkannya).

### Opsi A: `deploy.sh` (rekomendasi)

```bash
./deploy.sh
```

| Opsi | Fungsi |
|---|---|
| `--seed` | Sekaligus isi data wilayah dan akun admin. Hanya untuk deploy pertama |
| `--dry-run` | Build dan kemas saja, server tidak disentuh |
| `--yes` | Tanpa pertanyaan konfirmasi |

Yang dilakukan:

1. Mengambil isi **commit terakhir** (perubahan yang belum di-commit tidak ikut), lalu build di folder sementara. `vendor/` dan `node_modules/` kerja tidak berubah.
2. Mengirim satu arsip lewat SSH (±12 MB) dan mencocokkan checksum-nya.
3. Menyalakan mode pemeliharaan, menukar folder kode, lalu menjalankan `migrate --force` dan `optimize`.
4. Membuka situs lagi, lalu mengecek `/up` (harus 200) dan `/.env` (tidak boleh 200).

Yang dijaga:

- `.env` dan `storage/` (berkas peserta, log) tidak pernah ditimpa.
- File milik cPanel di `public/` dipertahankan: blok versi PHP di `.htaccess`, `.user.ini`, `php.ini`, `cgi-bin`, dan `.well-known` (validasi SSL).
- Jika migrasi gagal, kode versi sebelumnya dipasang lagi otomatis. **Perubahan database tidak dibatalkan**, jadi backup database dulu sebelum deploy yang memuat migrasi berisiko.
- Jika koneksi putus di tengah jalan, jalankan `./deploy.sh` lagi. Jika muncul "Deploy lain sedang berjalan", hapus folder `~/pelatihangratis/.deploy/lock` setelah yakin tidak ada deploy lain.

Riwayat deploy dicatat di `~/pelatihangratis/.deploy/history.log`.

### Deploy pertama dan data wilayah

1. Siapkan subdomain, PHP, dan database (bagian [Setup server](#setup-server-cpanel-sekali)).
2. Jalankan `./deploy.sh`. Script memasang kode, membuat `.env`, lalu berhenti dengan daftar nilai yang harus diisi. Situs tetap dalam mode pemeliharaan.
3. Isi `.env` di server (lihat [bagian 7](#7-env-production)).
4. Jalankan `./deploy.sh --seed` untuk migrasi, mengisi data wilayah (±84 ribu baris), dan membuat akun admin.

`--seed` menyetel ulang password admin ke nilai di `.env`, jadi jangan dipakai lagi setelah password admin diganti lewat aplikasi.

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
- [ ] `/.env` dan `/composer.json` menghasilkan 403 atau 404, baik di subdomain maupun lewat `https://ptsaitama.com/pelatihangratis/...` (bukti document root sudah benar)
- [ ] `http://` dialihkan ke `https://`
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

Menurut cPanel (2026-12-15) kuota disk akun tidak dibatasi, tetapi **jumlah file (inode) dibatasi 250.000** dengan sisa ±85.000. Aplikasi memakai ±12.000, dan tiap pendaftar menambah ±5 file. Pantau lewat cPanel → **Disk Usage** dan **Statistics**.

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
