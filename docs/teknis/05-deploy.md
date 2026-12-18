# Panduan Deploy

Cara menaikkan perubahan ke `https://pelatihangratis.ptsaitama.com`. Kondisi server, akses SSH, dan `.env` dijelaskan di [03-infra-cpanel.md](03-infra-cpanel.md).

> **Tidak ada staging.** Perubahan diuji di lokal, lalu langsung tayang di production. Data di production adalah **data asli** peserta (K-40).

## Ringkasan

1. Kerjakan dan uji di lokal.
2. Cek apakah ada migrasi baru. Jika ada, ikuti [aturan migrasi](#migrasi-database).
3. Commit dan push ke `main`.
4. Jalankan `./deploy.sh`.
5. Cek situs dan log.

## Langkah rinci

### 1. Uji di lokal

```bash
composer test
```

```bash
npm run check && npm run types:check
```

Pastikan tidak ada celah keamanan yang sudah diketahui di paket. Kedua perintah harus berakhir tanpa temuan:

```bash
composer audit --locked && npm audit
```

Jika ada temuan, jalankan `composer update` (atau `npm audit fix`), lalu ulangi tes. Paket abandoned yang muncul dari `laravel-lang` hanya dipakai saat pengembangan dan tidak ikut ke server.

Coba juga perubahannya di browser (`composer run dev`). Tes otomatis memakai SQLite, jadi migrasi wajib dicoba juga di MySQL lokal.

### 2. Cek migrasi baru

Perintah ini membandingkan commit yang sedang tayang dengan commit terakhir di lokal:

```bash
git diff --stat "$(ssh saitama 'tail -1 pelatihangratis/.deploy/history.log' | sed 's/.*-//')" HEAD -- database/migrations
```

Tidak ada keluaran berarti tidak ada migrasi baru, lanjut ke langkah 3. Jika ada, baca [Migrasi database](#migrasi-database) dulu.

### 3. Commit dan push

`deploy.sh` hanya mengirim isi **commit terakhir**. Perubahan yang belum di-commit tidak ikut.

### 4. Deploy

```bash
./deploy.sh
```

| Opsi | Fungsi |
|---|---|
| `--dry-run` | Build dan kemas saja, server tidak disentuh |
| `--yes` | Tanpa pertanyaan konfirmasi |
| `--seed` | Isi data wilayah dan akun admin. **Hanya untuk server baru**, lihat [di bawah](#memasang-di-server-baru) |

Yang dilakukan script:

1. Build di folder sementara. `vendor/` dan `node_modules/` kerja tidak berubah.
2. Mengirim satu arsip lewat SSH (±12 MB) dan mencocokkan checksum-nya.
3. Menyalakan mode pemeliharaan, menukar folder kode, lalu menjalankan `migrate --force` dan `optimize`.
4. Membuka situs lagi, lalu mengecek `/up` (harus 200) dan `/.env` (tidak boleh 200).

Yang tidak pernah ditimpa: `.env`, `storage/` (berkas peserta dan log), serta file milik cPanel di `public/` (`.htaccess` bagian cPanel, `.user.ini`, `php.ini`, `cgi-bin`, `.well-known`).

### 5. Cek setelah deploy

- [ ] Script berakhir dengan "Selesai. Commit … sudah tayang"
- [ ] Halaman yang diubah sudah benar di production
- [ ] Tidak ada error baru di log (file baru ada jika terjadi error):

```bash
ssh saitama 'tail -50 pelatihangratis/storage/logs/laravel-$(date +%F).log'
```

Jangan membuat pendaftar palsu di production untuk menguji. Uji alur lengkap di lokal.

## Migrasi database

### Yang harus ditanyakan dulu

Berhenti dan tanyakan ke pemilik project **sebelum deploy** jika migrasi bisa bentrok dengan data yang sudah ada:

| Perubahan | Masalah pada data lama |
|---|---|
| Kolom baru atau lama menjadi wajib (`NOT NULL`) | Baris lama tidak punya nilai, perlu *backfill* |
| Kolom menjadi unik | Nilai ganda yang sudah ada membuat migrasi gagal |
| Tipe, panjang, atau pilihan enum diubah | Nilai lama terpotong atau tidak dikenali |
| Kolom atau tabel dihapus atau diganti nama | Data hilang, atau kode lama gagal membacanya |
| Isian formulir menjadi wajib (tanpa migrasi) | Pendaftaran yang sudah dikirim tetap kosong, dan peserta tidak bisa mengisinya lagi karena data terkunci |

Yang dilaporkan saat bertanya: perubahan apa, **berapa baris yang terdampak**, dan pilihan backfill beserta akibatnya. Backfill baru dijalankan setelah ada jawaban.

Hitung baris terdampak tanpa mengambil isi datanya. Contoh:

```bash
ssh saitama 'cd pelatihangratis && /usr/local/bin/ea-php84 artisan tinker --execute="echo App\Models\Application::whereNull(\"school_name\")->count();"'
```

### Cara menulis migrasi yang aman

1. **Tambah dulu, wajibkan belakangan.** Buat kolom `nullable`, deploy, backfill setelah disetujui, lalu buat migrasi kedua yang mewajibkannya.
2. **Jangan mengubah migrasi yang sudah pernah jalan di production.** Buat migrasi baru.
3. **Uji di MySQL lokal yang sudah berisi data** dengan `php artisan migrate`. Jangan memakai `migrate:fresh` untuk pengujian ini, karena tabel kosong menyembunyikan bentroknya.

### Backup database sebelum migrasi

```bash
ssh saitama 'set -o pipefail; umask 077; mkdir -p ~/backups/db; F=~/backups/db/$(date +%F_%H%M).sql.gz; DB=$(whoami)_pelatihan; export MYSQL_PWD=$(sed -n "s/^DB_PASSWORD=\"\(.*\)\"$/\1/p" ~/pelatihangratis/.env); mysqldump --single-transaction --no-tablespaces -u $DB $DB | gzip > $F && ls -lh $F'
```

File backup berisi data pribadi. Simpan di luar `public_html` dan hapus setelah tidak diperlukan.

### Dilarang di production

`migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe`, `DemoSeeder`, dan `./deploy.sh --seed`. Empat perintah pertama menghapus seluruh data. `--seed` menyetel ulang password admin ke nilai di `.env`.

## Jika terjadi masalah

| Gejala | Yang terjadi dan tindakan |
|---|---|
| "Migrasi atau persiapan aplikasi gagal" | Kode versi sebelumnya sudah dipasang lagi otomatis. **Perubahan database tidak dibatalkan**: cek `artisan migrate:status` di server sebelum mencoba lagi |
| Koneksi putus di tengah jalan | Situs bisa tertahan di mode pemeliharaan. Jalankan `./deploy.sh` lagi |
| "Deploy lain sedang berjalan" | Pastikan tidak ada deploy lain, lalu hapus folder `~/pelatihangratis/.deploy/lock` |
| "Arsip rusak saat dikirim" | Situs tidak berubah. Ulangi deploy |
| `/up` bukan 200 | Baca log Laravel hari ini, lalu `~/logs/php.error.log` |
| Versi baru bermasalah setelah tayang | `git revert <commit>`, lalu `./deploy.sh`. Ini hanya mengembalikan kode, bukan data |

Memulihkan database dari backup **menimpa data yang masuk setelah backup dibuat**, jadi tanyakan ke pemilik project dulu. Prosedur restore belum pernah diuji (lihat [plan Fase 7](../plan/plan-pengerjaan.md)).

Riwayat deploy ada di `~/pelatihangratis/.deploy/history.log`.

## Memasang di server baru

Hanya jika pindah hosting. Server sekarang sudah dipasang pada 2026-12-15.

1. Siapkan subdomain, database, dan SSL sesuai [Setup server](03-infra-cpanel.md#setup-server-cpanel).
2. Jalankan `./deploy.sh`. Script memasang kode, membuat `.env`, lalu berhenti dengan daftar nilai yang harus diisi. Situs tetap dalam mode pemeliharaan.
3. Isi `.env` di server.
4. Jalankan `./deploy.sh --seed` untuk migrasi, data wilayah (±84 ribu baris, ±12 detik), dan akun admin.

Data wilayah wajib ada sebelum formulir dibuka: tanpa data ini dropdown alamat kosong dan langkah 1 tidak bisa dilanjutkan. Cara memperbaruinya ada di [riset/06](../riset/06-data-wilayah.md#5-memperbarui-data-wilayah).
