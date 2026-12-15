# Skema Database

MySQL 8, charset `utf8mb4`, collation `utf8mb4_unicode_ci`. Nama tabel dan kolom memakai bahasa Inggris (konvensi Laravel). Label tampilan berbahasa Indonesia diatur lewat enum di `app/Enums`.

## ERD

```mermaid
erDiagram
    users ||--o| applications : "memiliki (1 akun = 1 pendaftaran)"
    applications ||--o{ application_documents : "berkas (maks. 1 per jenis)"
    applications ||--o{ application_status_logs : "riwayat status"
    users ||--o{ application_status_logs : "diubah oleh (admin)"

    users {
        bigint id PK
        string name
        string email UK "lowercase"
        string phone UK "format 08…"
        string password
        enum role "admin|participant"
        timestamp email_verified_at "nullable"
        string remember_token
        timestamps
    }
    applications {
        bigint id PK
        char ulid UK "ID publik di URL/folder"
        bigint user_id FK,UK
        enum status "draft|submitted|in_review|accepted|rejected"
        tinyint current_step "1..4"
        char nik UK "16 digit, nullable saat draft"
        string birth_place
        date birth_date
        text ktp_address
        bool domicile_same_as_ktp
        text domicile_address
        enum gender "L|P"
        enum education
        smallint height_cm
        decimal weight_kg "5,1"
        bool has_scar_tattoo_piercing
        string scar_tattoo_piercing_note
        bool has_keloid
        bool has_scoliosis_xo_legs
        string scoliosis_xo_legs_note
        bool has_fracture_history
        string fracture_history_note
        decimal eye_minus "4,2"
        decimal eye_cylinder "4,2"
        decimal eye_plus "4,2"
        bool has_serious_disease
        string serious_disease_note
        bool has_asthma_tb
        string asthma_tb_note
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
        bigint changed_by FK "nullable = sistem"
        string note "nullable, internal"
        timestamp created_at
    }
```

## Catatan per tabel

### `users`
- Tabel bawaan Laravel, ditambah `phone` (unique) dan `role` (default `participant`).
- `email` disimpan lowercase dan `phone` disimpan dalam format `08…`. Karena sudah dinormalisasi, index unique cukup untuk mencegah duplikat (lihat [riset/04](../riset/04-normalisasi-validasi-data.md)).
- Tabel `sessions`, `password_reset_tokens`, `cache`, dan `jobs` bawaan Laravel tetap dipakai (session dan cache memakai driver `database`).

### `applications`
- Satu baris per peserta. Dibuat otomatis saat register dengan `status = draft` dan `current_step = 1`.
- Nama, email, dan nomor **tidak diduplikasi** ke tabel ini. Nilainya dibaca dari `users`, karena peserta tidak bisa mengubahnya (K-17).
- Semua field isian bersifat `nullable`, karena draft boleh belum lengkap. Kelengkapan dicek oleh validasi ketat saat "Lanjut" dan "Kirim".
- `nik` unique (nullable). Jika NIK sudah dipakai akun lain, peserta mendapat pesan "NIK sudah terdaftar, hubungi admin".
- `ulid` dipakai sebagai ID di URL dan nama folder berkas, supaya ID berurutan (jumlah pendaftar) tidak terlihat.
- Data mata disimpan sebagai **besaran positif** per kolom (`eye_minus = 1.50` berarti minus 1,5). Nilai `0` berarti tidak ada. Data per mata kanan/kiri menunggu Q-02.
- Kolom `*_note` wajib diisi jika boolean pasangannya `true`, untuk luka/tato/tindik dan skoliosis/kaki X-O (sesuai Overview). Untuk boolean lain, keterangan bersifat opsional.
- `status_changed_at` mempercepat sort/filter di dashboard tanpa join ke log.

Index tambahan: `(status, submitted_at)`, `education`, `gender`.

### `application_documents`
- Unique `(application_id, type)`, sehingga satu jenis berkas hanya punya satu file. Upload ulang mengganti file lama, dan file lama dihapus dari disk setelah file baru tersimpan.
- `path` contoh: `berkas/01JF3K…/ktp-01JF3M….jpg` di disk `local` (root `storage/app/private`).

### `application_status_logs`
- Ditulis setiap status berubah, termasuk `draft → submitted` oleh peserta (`changed_by` = id peserta).
- Dipakai sebagai jejak audit: siapa mengubah, dari status apa ke status apa, dan kapan.

## Enum

| Enum | Nilai (disimpan) → Label |
|---|---|
| `ApplicationStatus` | `draft` → Belum Dikirim, `submitted` → Menunggu Verifikasi, `in_review` → Sedang Diproses, `accepted` → Diterima, `rejected` → Tidak Lolos |
| `Education` | `sd` → SD/MI, `smp` → SMP/MTs, `sma` → SMA/MA, `smk` → SMK, `d1`, `d2`, `d3`, `d4`, `s1`, `s2` |
| `Gender` | `L` → Laki-laki, `P` → Perempuan |
| `DocumentType` | `ktp` → KTP, `kk` → Kartu Keluarga, `akta` → Akta Kelahiran, `bpjs` → Kartu BPJS Kesehatan, `ijazah` → Ijazah Pendidikan Terakhir |

Kolom enum di MySQL dibuat sebagai `string` + validasi `Rule::enum()`, bukan tipe `ENUM` MySQL, supaya menambah nilai tidak perlu migrasi `ALTER`.

## Transisi status

```mermaid
stateDiagram-v2
    [*] --> draft: register
    draft --> submitted: peserta klik Kirim
    submitted --> in_review: admin
    submitted --> accepted: admin
    submitted --> rejected: admin
    in_review --> accepted: admin
    in_review --> rejected: admin
    accepted --> in_review: admin (koreksi)
    rejected --> in_review: admin (koreksi)
```

Admin **tidak bisa** mengembalikan status ke `draft` (Q-07, backlog). Semua transisi admin dicatat di `application_status_logs`.

## Seeder

- `AdminSeeder` membuat 1 admin dari `.env`: `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PHONE`, `ADMIN_PASSWORD`. Seeder menolak jalan di production jika `ADMIN_PASSWORD` kosong atau kurang dari 12 karakter.
- `DemoSeeder` (hanya `local`) membuat sekitar 50 peserta palsu dengan berbagai status, untuk mencoba dashboard dan export.
