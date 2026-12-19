# Skema Database

MySQL 8, charset `utf8mb4`, collation `utf8mb4_unicode_ci`. Nama tabel dan kolom memakai bahasa Inggris (konvensi Laravel). Label tampilan berbahasa Indonesia diatur lewat enum di `app/Enums`.

## ERD

```mermaid
erDiagram
    users ||--o| applications : "memiliki (1 akun = 1 pendaftaran)"
    applications ||--o{ application_documents : "berkas (maks. 1 per jenis)"
    applications ||--o{ application_status_logs : "riwayat status"
    users ||--o{ application_status_logs : "diubah oleh (admin)"
    indonesia_villages ||--o{ applications : "desa KTP / domisili (kode)"
    selection_schedules |o--o{ applications : "jadwal seleksi (opsional)"
    referrals |o--o{ users : "referral akun (wajib untuk peserta)"
    users |o--o{ announcements : "terakhir diubah oleh (admin)"

    users {
        bigint id PK
        string name
        string email UK "lowercase"
        string phone UK "format 08…"
        string password
        enum role "admin|participant"
        bigint referral_id FK "wajib kecuali admin"
        timestamp email_verified_at "nullable"
        string remember_token
        timestamps
    }
    referrals {
        bigint id PK
        string name "maks. 100"
        string code UK "A-Z0-9, 3-20, huruf besar"
        boolean is_active "default true"
        timestamps
    }
    selection_schedules {
        bigint id PK
        string place "maks. 100"
        date date
        time time "nullable"
        string description "nullable, maks. 500, terlihat peserta"
        timestamps
    }
    announcements {
        bigint id PK
        boolean is_active "default false"
        string title "maks. 120"
        text body "nullable, maks. 1000"
        string image_path "nullable, relatif ke disk local"
        smallint image_width "nullable"
        smallint image_height "nullable"
        string cta_label "nullable, maks. 40"
        string cta_url "nullable, http/https"
        int revision "naik setiap isi berubah atau diaktifkan"
        bigint updated_by FK "nullable"
        timestamps
    }
    applications {
        bigint id PK
        char ulid UK "ID publik di URL/folder"
        bigint user_id FK,UK
        enum status "draft|submitted|in_review|selection|accepted|rejected"
        bigint selection_schedule_id FK "nullable"
        tinyint current_step "1..4"
        string nik "16 digit, nullable, index"
        string submitted_nik UK "generated: nik jika status bukan draft"
        string birth_place
        date birth_date
        string ktp_province_code "2, kode Laravolt"
        string ktp_city_code "4"
        string ktp_district_code "6-7"
        string ktp_village_code "10"
        string ktp_rt "3 digit"
        string ktp_rw "3 digit"
        text ktp_address "detail: jalan, dusun, no. rumah"
        bool domicile_same_as_ktp
        string domicile_province_code "dst., sama dengan ktp_*"
        text domicile_address
        enum gender "L|P"
        enum education
        string school_name "150"
        smallint height_cm
        decimal weight_kg "5,1"
        bool has_scar_tattoo_piercing
        string scar_tattoo_piercing_note
        bool has_keloid
        string keloid_note
        bool has_scoliosis_xo_legs
        string scoliosis_xo_legs_note
        bool has_fracture_history
        string fracture_history_note
        bool has_eye_condition
        decimal eye_minus "4,2"
        decimal eye_cylinder "4,2"
        decimal eye_plus "4,2"
        bool has_serious_disease
        string serious_disease_note
        bool has_asthma_tb
        string asthma_tb_note
        string bpjs_number "13 digit"
        timestamp consent_at
        timestamp submitted_at
        timestamp status_changed_at
        timestamps
    }
    application_documents {
        bigint id PK
        bigint application_id FK
        enum type "ktp|kk|akta|bpjs|ijazah"
        string path "relatif ke disk local"
        string original_name
        string mime
        int size_bytes
        timestamps
    }
    application_status_logs {
        bigint id PK
        bigint application_id FK
        enum from_status "nullable"
        enum to_status
        string selection_label "nullable, teks jadwal saat itu"
        bigint changed_by FK "nullable = sistem"
        string note "nullable, internal"
        timestamp created_at
    }
```

## Catatan per tabel

### `users`
- Tabel bawaan Laravel, ditambah `phone` (unique) dan `role` (default `participant`).
- `email` disimpan lowercase dan `phone` disimpan dalam format `08…`. Karena sudah dinormalisasi, index unique cukup untuk mencegah duplikat (lihat [riset/04](../riset/04-normalisasi-validasi-data.md)).
- `referral_id` (FK ke `referrals`, `restrictOnDelete`): referral yang dipakai saat register (K-34). **Wajib untuk peserta** (K-41): kolomnya nullable karena akun admin tidak punya referral, tetapi constraint `users_participant_referral_check` menolak baris selain admin yang kosong. Migrasi: `2026_12_16_090000_require_referral_for_participants`. Tidak termasuk `$fillable`, hanya diisi oleh `CreateNewUser`, aksi admin, dan seeder.
- Tabel `sessions`, `password_reset_tokens`, `cache`, dan `jobs` bawaan Laravel tetap dipakai (session dan cache memakai driver `database`).

### `referrals`
- Dikelola admin di `/dashboard/referral` ([modul 6](modul/06-referral.md)). Migrasi: `2026_12_15_160000_create_referrals_table` (sekaligus menambah `users.referral_id`).
- `code` unik, disimpan huruf besar tanpa spasi (`App\Support\ReferralCode`). Karena sudah dinormalisasi, index unique cukup untuk mencegah duplikat beda huruf.
- `is_active = false`: kode ditolak saat register, akun yang sudah tercatat tetap terhubung.
- Referral yang masih dipakai akun tidak bisa dihapus (dicek di controller, dan dijaga foreign key `restrict`).

### `selection_schedules`
- Dikelola admin di `/dashboard/seleksi` ([modul 7](modul/07-seleksi.md)). Migrasi: `2026_12_16_140000_create_selection_schedules_table` (sekaligus menambah `applications.selection_schedule_id` dan `application_status_logs.selection_label`, keduanya nullable).
- Jadwal kembar (tempat, tanggal, dan waktu sama) dicegah di validasi, bukan dengan index unique, karena `time` boleh kosong.
- Jadwal yang masih dipakai pendaftar tidak bisa dihapus (dicek di controller, dan dijaga foreign key `restrict`).

### `announcements`
- Popup pengumuman untuk peserta, dikelola admin di `/dashboard/pengumuman` ([modul 8](modul/08-pengumuman.md)). Migrasi: `2026_12_19_090000_create_announcements_table` (tabel baru saja).
- Hanya **satu baris** yang dipakai (`Announcement::current()` = baris pertama).
- `revision` naik setiap judul, isi, gambar, atau tombol berubah, dan setiap popup diaktifkan. Peserta yang sudah menutup popup dicatat di **session** (revisi terakhir yang ditutup), bukan di tabel, jadi popup muncul lagi setelah login atau setelah revisi naik.
- `updated_by` memakai `nullOnDelete`: jika akun admin dihapus, pengumumannya tetap ada.

### `applications`
- Satu baris per peserta. Dibuat **bersama akunnya** saat register (`CreateNewUser` → `User::ensureApplication()`, `firstOrCreate`) dengan `status = draft` dan `current_step = 1`. Admin tidak pernah punya baris ini.
- Nama, email, dan nomor **tidak diduplikasi** ke tabel ini. Nilainya dibaca dari `users`, karena peserta tidak bisa mengubahnya (K-17).
- Semua field isian bersifat `nullable`, karena draft boleh belum lengkap. Kelengkapan dicek oleh validasi ketat saat "Lanjut" dan "Kirim".
- Kolom Ya/Tidak (`has_*`) bernilai `null` selama belum dijawab, supaya "Tidak" berbeda dari "belum diisi".
- **NIK unik hanya di antara pendaftaran yang sudah dikirim** (K-23). Kolom `submitted_nik` adalah *stored generated column* (`case when status <> 'draft' then nik end`) dengan index unique. Draft boleh menyimpan NIK yang belum lengkap atau sama dengan draft lain, sehingga autosave tidak pernah gagal karena NIK. Saat "Lanjut" dan "Kirim", NIK yang sudah dipakai pendaftaran terkirim ditolak dengan pesan "NIK ini sudah terdaftar. Hubungi admin jika ini NIK milikmu."
- `ulid` dipakai sebagai ID di URL dan nama folder berkas, supaya ID berurutan (jumlah pendaftar) tidak terlihat. **Nomor pendaftaran** yang ditampilkan ke peserta adalah `PG-` + 8 karakter terakhir ULID (bagian acak), misalnya `PG-7QX2M4KD`.
- Data mata disimpan sebagai **besaran positif** per kolom (`eye_minus = 1.50` berarti minus 1,5). Jika `has_eye_condition = true`, kolom yang dikosongkan disimpan `0`. Jika `false`, ketiganya `null`. Data per mata kanan/kiri menunggu Q-02.
- **Alamat** (K-29) terdiri dari 7 kolom per prefix `ktp_`/`domicile_`: 4 kode wilayah, `rt`, `rw`, dan `address` (detail jalan/dusun/nomor rumah, maks. 200 karakter). Yang disimpan adalah **kode** wilayah Laravolt. Nama dibaca lewat relasi `ktpProvince()`, `ktpCity()`, … `domicileVillage()` (`belongsTo` ke kolom `code`, daftar di `Application::REGION_RELATIONS`). Tidak ada foreign key ke tabel `indonesia_*` supaya seeding ulang data wilayah tidak terhalang. Kecocokan kode dicek oleh validasi.
- RT/RW disimpan 3 digit (`001`). `bpjs_number` disimpan tanpa spasi/titik.
- Saat "Lanjut" di langkah Fisik, keterangan (`*_note`) untuk jawaban "Tidak" dikosongkan. Saat "Lanjut" di langkah 1 dengan `domicile_same_as_ktp = true`, kolom domisili dikosongkan. Saat dikirim, ketujuh kolom alamat KTP disalin ke kolom domisili, supaya export Excel dan tampilan admin tidak perlu logika tambahan.
- Kolom `*_note` wajib diisi jika boolean pasangannya `true`, untuk luka/tato/tindik dan skoliosis/kaki X-O (sesuai Overview). Untuk boolean lain, keterangan bersifat opsional.
- `selection_schedule_id` diisi saat status menjadi `selection`, dan tetap disimpan setelah ada hasil. Dikosongkan hanya saat `selection → in_review` (K-45). Tidak termasuk `$fillable`.
- `status_changed_at` mempercepat sort/filter di dashboard tanpa join ke log.

Index tambahan: `(status, submitted_at)`, `education`, `gender`, `nik`.

> *Generated column* `submitted_nik` butuh MySQL ≥ 5.7 atau MariaDB ≥ 10.2. Cek versi database di cPanel sebelum deploy (Fase 7). Tes otomatis memakai SQLite, yang juga mendukungnya.

### `application_documents`
- Unique `(application_id, type)`, sehingga satu jenis berkas hanya punya satu file. Upload ulang mengganti file lama, dan file lama dihapus dari disk setelah file baru tersimpan.
- `path` contoh: `berkas/01JF3K…/ktp-01JF3M….jpg` di disk `local` (root `storage/app/private`).

### `application_status_logs`
- Ditulis setiap status berubah, termasuk `draft → submitted` oleh peserta (`changed_by` = id peserta).
- Dipakai sebagai jejak audit: siapa mengubah, dari status apa ke status apa, dan kapan.
- Penggantian jadwal seleksi tanpa perubahan status ditulis sebagai `selection → selection`. `selection_label` berisi teks jadwal saat itu, supaya riwayat tidak berubah jika jadwalnya diubah.

## Enum

| Enum | Nilai (disimpan) → Label |
|---|---|
| `ApplicationStatus` | `draft` → Belum Dikirim, `submitted` → Menunggu Verifikasi, `in_review` → Sedang Diproses, `selection` → Seleksi, `accepted` → Diterima, `rejected` → Tidak Lolos |
| `Education` | `sma` → SMA/MA, `smk` → SMK, `d1`, `d2`, `d3`, `d4`, `s1`, `s2` (K-30; `sd` dan `smp` dihapus di Revisi 1, dan nilai lama dikosongkan oleh migrasi) |
| `Gender` | `L` → Laki-laki, `P` → Perempuan |
| `DocumentType` | `ktp` → KTP, `kk` → Kartu Keluarga, `akta` → Akta Kelahiran, `bpjs` → Kartu BPJS Kesehatan, `ijazah` → Ijazah Pendidikan Terakhir |

Kolom enum di MySQL dibuat sebagai `string` + validasi `Rule::enum()`, bukan tipe `ENUM` MySQL, supaya menambah nilai tidak perlu migrasi `ALTER`.

## Transisi status

```mermaid
stateDiagram-v2
    [*] --> draft: akun dibuat
    draft --> submitted: peserta klik Kirim
    submitted --> in_review: admin
    submitted --> selection: admin (pilih jadwal)
    submitted --> accepted: admin
    submitted --> rejected: admin
    in_review --> selection: admin (pilih jadwal)
    in_review --> accepted: admin
    in_review --> rejected: admin
    selection --> accepted: admin
    selection --> rejected: admin
    selection --> in_review: admin (batal seleksi)
    accepted --> in_review: admin (koreksi)
    rejected --> in_review: admin (koreksi)
```

Admin **tidak bisa** mengembalikan status ke `draft` (Q-07, backlog), dan **tidak bisa** melakukan `draft → submitted` atas nama peserta (K-26, `ApplicationStatus::adminTransitions()`). Semua transisi dicatat di `application_status_logs`.

## Data wilayah (Laravolt)

Tabel `indonesia_provinces`, `indonesia_cities`, `indonesia_districts`, dan `indonesia_villages` berasal dari paket `laravolt/indonesia`. Migrasinya sudah di-*publish* ke `database/migrations/2016_08_03_*`. Isinya diisi oleh seeder paket (±84 ribu baris, ±20 MB). Detail dan cara memperbarui ada di [riset/06](../riset/06-data-wilayah.md).

| Tabel | Kunci | Induk |
|---|---|---|
| `indonesia_provinces` | `code` (2) | — |
| `indonesia_cities` | `code` (4) | `province_code` |
| `indonesia_districts` | `code` (6) | `city_code` |
| `indonesia_villages` | `code` (10) | `district_code` |

## Seeder

- `DatabaseSeeder` mengisi data wilayah Laravolt (`Laravolt\Indonesia\Seeds\DatabaseSeeder`, upsert, aman diulang), lalu `AdminSeeder`.
- `AdminSeeder` membuat 1 admin dari `.env`: `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PHONE`, `ADMIN_PASSWORD`. Seeder menolak jalan di production jika `ADMIN_PASSWORD` kosong atau kurang dari 12 karakter.
- `DemoSeeder` membuat 50 peserta palsu (`@demo.test`) dengan berbagai status, berkas contoh, dan riwayat status, untuk mencoba dashboard dan export. Alamatnya dipilih acak dari data wilayah (±70% Jawa Tengah), jadi **data wilayah harus sudah di-seed**. Jika belum, seeder berhenti dengan pesan yang menyebut `php artisan laravolt:indonesia:seed`. Dijalankan terpisah (`php artisan db:seed --class=DemoSeeder`), bisa diulang, dan menolak berjalan di production.
- `DemoSeeder` juga membuat 5 referral demo (kode `DEMO…`, satu nonaktif) dan memasangnya ke semua 50 pendaftar demo. Referral demo dipakai ulang saat seeder diulang (tidak dobel). Ada juga 3 jadwal seleksi demo (satu sudah lewat), dikenali dari keterangan yang diawali "Data demo.". Production tidak punya referral bawaan: admin membuatnya sendiri, dan minimal satu harus aktif supaya peserta bisa mendaftar.
- `RegionSampleSeeder` hanya untuk tes: 2 provinsi (Jawa Tengah, DIY), 2 kab/kota, 2 kecamatan, dan 3 desa. Dijalankan sebelum setiap tes Feature (`tests/Pest.php`), sehingga tes tidak perlu memuat 84 ribu baris. Rincian di [modul/05](modul/05-dashboard-admin.md#data-demo-demoseeder).
