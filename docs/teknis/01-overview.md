# Overview Teknis

## Tujuan sistem

Website ini menerima pendaftaran program Pelatihan Bahasa Jepang Gratis LPK Saitama. Isinya: landing page, akun peserta, formulir pendaftaran 4 langkah dengan upload berkas, dan panel admin untuk verifikasi serta export data.

## Stack

| Lapisan | Pilihan | Catatan |
|---|---|---|
| Bahasa server | PHP 8.4 | Sesuai server cPanel (K-01) |
| Framework | Laravel 13 | Butuh PHP ≥ 8.3 |
| Auth backend | Laravel Fortify (bawaan starter kit) | Login dikustomisasi agar menerima email atau nomor HP |
| Frontend | Inertia 3 + React 19 + TypeScript | Route bertipe dari Laravel Wayfinder (`resources/js/routes`, `actions`, hasil generate) |
| UI | Tailwind CSS 4 + shadcn/ui | Warna dan tipografi diambil dari `banner.png` |
| Build | Vite+ (`vp`) | Build di lokal atau CI. Hasilnya `public/build/` di-upload ke server. Font di-download saat build (self-host) |
| Database | MySQL (utf8mb4) | Dev: MySQL di Docker. Prod: MySQL cPanel |
| Penyimpanan berkas | Disk lokal Laravel (`local` → `storage/app/private`) | Tidak memakai S3 (K-12) |
| Excel | `maatwebsite/excel` 3.1 | K-14 |
| Data wilayah | `laravolt/indonesia` 0.46 (38 provinsi s.d. 83.762 desa) | Dropdown alamat bertingkat (K-29, [riset/06](../riset/06-data-wilayah.md)) |
| Dropdown dengan pencarian | `@radix-ui/react-popover` + `cmdk` (pola combobox shadcn) | K-33 |
| Olah gambar | `intervention/image` v3 (driver GD) | Encode ulang foto upload dan hapus metadata EXIF |
| Kompresi di browser | Canvas bawaan browser (`lib/documents.ts`) | Sebelum upload (K-06, K-25) |
| Testing | Pest (feature test) | Lihat plan Fase 6 |
| Kualitas kode | Pint, PHPStan/Larastan, `vp check` (lint + format), `tsc --noEmit` | Bawaan starter kit. Semua dijalankan oleh `composer test` dan `npm run check` |

## Arsitektur

```mermaid
flowchart LR
    subgraph Browser
        L[Landing /]
        A[Login / Register]
        F["Formulir /form<br/>(React + autosave)"]
        D["Dashboard admin<br/>/dashboard/**"]
    end

    subgraph cPanel["Server cPanel (PHP 8.4)"]
        R[Laravel 13<br/>routes + middleware]
        C[Controllers<br/>Participant / Admin]
        S[Services<br/>Sanitizer, DocumentStorage]
        X[Export Excel]
        CR[[cron harian: artisan]]
    end

    DB[(MySQL)]
    FS[("storage/app/private<br/>berkas peserta")]
    SMTP[[SMTP Gmail]]

    L & A & F & D -- "Inertia (XHR + JSON props)" --> R
    R --> C --> S
    C --> DB
    S --> FS
    D -- unduh .xlsx --> X --> DB
    A -- reset password --> SMTP
    CR --> R
```

Inertia bekerja dengan routing di sisi server. Laravel menentukan halaman dan datanya (props), lalu React merender halaman tersebut di browser. Tidak ada API publik terpisah. Autosave dan upload memakai endpoint biasa yang dilindungi session dan CSRF.

## Peran pengguna

| Peran | Cara dibuat | Akses |
|---|---|---|
| Tamu | — | `/`, `/login`, `/register`, lupa password |
| Peserta (`participant`) | Daftar sendiri di `/register` | `/form` dan turunannya, berkas miliknya sendiri, ganti password |
| Admin (`admin`) | Seeder (`AdminSeeder`) atau `php artisan app:create-admin` | `/dashboard/**` |

Peran disimpan di kolom `users.role` (enum). Middleware `role:admin` dan `role:participant` menjaga kedua area. Admin yang membuka `/form` diarahkan ke `/dashboard`, dan sebaliknya.

## Peta route

### Publik
| Method | Path | Fungsi |
|---|---|---|
| GET | `/` | Landing page. `?ref=KODE` menyimpan kode referral di session (berlaku di semua halaman GET) |
| GET/POST | `/register` | Buat akun peserta, dengan kode referral (wajib) |
| GET/POST | `/login` | Masuk dengan email atau nomor HP |
| POST | `/logout` | Keluar |
| GET/POST | `/forgot-password`, `/reset-password/{token}` | Reset password via email (Fortify) |
| GET | `/kebijakan-privasi` | Kebijakan privasi singkat (UU PDP) |

### Peserta (`auth`, `role:participant`)
| Method | Path | Fungsi |
|---|---|---|
| GET | `/form` | Formulir di langkah terakhir yang dikerjakan, **atau** ruang tunggu jika sudah dikirim |
| PATCH | `/form/draft` | Autosave sebagian field (validasi longgar) |
| POST | `/form/langkah/{step}` | Validasi penuh satu langkah, lalu lanjut ke langkah berikutnya |
| POST | `/form/berkas/{type}` | Upload atau ganti satu berkas |
| DELETE | `/form/berkas/{type}` | Hapus berkas (hanya selama draft) |
| GET | `/form/berkas/{type}` | Lihat berkas milik sendiri |
| POST | `/form/kirim` | Kirim final: validasi semua langkah, lalu status menjadi `submitted` dan data terkunci |
| GET | `/form/wilayah/{kode?}` | Daftar wilayah untuk dropdown alamat (provinsi, atau anak dari kode 2/4/6 digit), JSON |
| POST | `/pengumuman/tutup` | Peserta menutup popup pengumuman (dicatat di session) |
| GET | `/pengumuman/gambar` | Gambar popup pengumuman (juga untuk pratinjau admin) |
| GET/PUT | `/pengaturan/password` | Ganti password |

### Admin (`auth`, `role:admin`, prefix `/dashboard`)
| Method | Path | Fungsi |
|---|---|---|
| GET | `/dashboard` | Ringkasan statistik |
| GET | `/dashboard/pendaftar` | Daftar pendaftar dengan cari, filter, dan paginasi |
| GET | `/dashboard/pendaftar/export` | Unduh `.xlsx` sesuai filter aktif |
| GET | `/dashboard/pendaftar/{ulid}` | Detail pendaftar dan pratinjau berkas |
| DELETE | `/dashboard/pendaftar/{ulid}` | Hapus permanen peserta, akun, dan berkasnya |
| PATCH | `/dashboard/pendaftar/{ulid}/status` | Ubah status (dicatat di log) |
| GET | `/dashboard/pendaftar/{ulid}/berkas/{type}` | Lihat atau unduh berkas (`?download=1`) |
| PATCH | `/dashboard/pendaftar/{ulid}/referral` | Ubah referral pendaftar |
| PATCH | `/dashboard/pendaftar/{ulid}/jadwal-seleksi` | Ganti jadwal seleksi pendaftar |
| GET/POST | `/dashboard/seleksi` | Daftar dan tambah jadwal seleksi |
| PUT/DELETE | `/dashboard/seleksi/{id}` | Ubah atau hapus jadwal seleksi (hapus hanya jika belum dipakai) |
| GET/POST | `/dashboard/referral` | Daftar dan tambah referral |
| PUT/DELETE | `/dashboard/referral/{id}` | Ubah atau hapus referral (hapus hanya jika belum dipakai) |
| GET/POST | `/dashboard/pengumuman` | Lihat dan simpan isi popup pengumuman (judul, isi, gambar, tombol) |
| PATCH | `/dashboard/pengumuman/status` | Aktifkan atau nonaktifkan popup pengumuman |

Nama route dan rinciannya ada di [modul/05](modul/05-dashboard-admin.md#route), [modul/06](modul/06-referral.md), [modul/07](modul/07-seleksi.md), dan [modul/08](modul/08-pengumuman.md).

## Struktur kode

```
app/
  Actions/Fortify/            CreateNewUser (+ sanitasi), AuthenticateUser (email|HP)
  Console/Commands/           CreateAdmin, ResetUserPassword, PruneOrphanDocuments
  Enums/                      UserRole, ApplicationStatus, Education, Gender, DocumentType
  Exports/                    ApplicationsExport
  Http/
    Controllers/
      Auth/                   PasswordResetLinkController (menggantikan milik Fortify)
      PublicPageController.php  (landing + kebijakan privasi)
      AnnouncementPopupController.php  (gambar + tutup popup pengumuman)
      Participant/            FormController, DraftController, StepController, SubmitController,
                              DocumentController, RegionController
      Admin/                  DashboardController, ApplicationController (index/show),
                              ApplicationStatusController, ApplicationDocumentController,
                              ApplicationExportController, ApplicationReferralController,
                              ApplicationSelectionController, ReferralController,
                              SelectionScheduleController, AnnouncementController
    Middleware/               EnsureRole, CaptureReferralCode (?ref= ke session)
    Requests/                 Admin/UpdateStatusRequest, Admin/ReferralRequest,
                              Admin/SelectionScheduleRequest, Admin/AnnouncementRequest
  Models/                     User, Application, ApplicationDocument, ApplicationStatusLog, Referral,
                              SelectionSchedule, Announcement
  Notifications/              ResetPasswordNotification (email lupa kata sandi)
  Policies/                   ApplicationPolicy (juga dipakai untuk berkas)
  Http/Responses/             LoginResponse, RegisterResponse (redirect per peran)
  Presenters/                 ApplicationPresenter (Application → props Inertia),
                              AdminApplicationPresenter (baris tabel, detail, peringatan),
                              AnnouncementPresenter (popup pengumuman untuk peserta)
  Support/                    PhoneNumber, Sanitizer, NikInspector,
                              ApplicationInput (rapikan input), ApplicationRules (validasi longgar/ketat),
                              ApplicationFilters (cari/filter/urut untuk tabel dan export),
                              Region (data wilayah + format nama), AddressFormatter,
                              ReferralCode (format kode referral),
                              SelectableSchedule (jadwal seleksi yang boleh dipilih)
  Services/                   DocumentStorage (validasi, encode ulang, simpan, sajikan),
                              AnnouncementImageStorage (gambar popup pengumuman)
database/
  migrations/                 (termasuk 4 migrasi wilayah Laravolt 2016_08_03_*)
  seeders/                    DatabaseSeeder (wilayah + admin), AdminSeeder, DemoSeeder,
                              RegionSampleSeeder (wilayah contoh untuk tes)
  factories/
resources/js/
  content/landing.ts          (semua teks landing; bagian TODO-KONTEN)
  layouts/public-layout.tsx   (navbar, footer, tombol WA untuk halaman publik)
  components/landing/         PrimaryCta, Reveal, WhatsAppFab
  pages/
    landing/index.tsx, privacy.tsx
    auth/login.tsx, register.tsx, ...
    form/index.tsx            (stepper + 4 langkah + ruang tunggu)
    admin/dashboard.tsx, admin/applications/index.tsx, admin/applications/show.tsx,
    admin/referrals/index.tsx, admin/selections/index.tsx
  components/form/            Stepper, StepPersonal, StepPhysical, StepDocuments, StepReview,
                              ApplicationSummary, WaitingRoom, YesNoField, EyeField, BirthDateField,
                              AutosaveIndicator, DocumentUploader, AddressFields, RegionCombobox
  components/admin/           StatusBadge, DailyChart, BarList, ApplicationFilters, Pagination,
                              DocumentGallery (lightbox), StatusPanel, StatusHistory,
                              ReferralDialog, ReferralPanel, SelectionDialog,
                              SelectionPanel, ScheduleSelect
  hooks/use-autosave.ts
  lib/phone.ts, lib/nik.ts    (cermin aturan server, untuk UX)
  lib/application-form.ts     (daftar field per langkah, pertanyaan kondisi fisik)
  lib/documents.ts            (kompres foto, upload XHR dengan progress, hapus)
  lib/regions.ts              (ambil daftar wilayah + cache di memori)
  lib/chart.ts                (tick sumbu Y, persentase)
tests/Feature/                Auth, Form, Admin (akses, ringkasan, daftar, detail, status, export, referral, seleksi)
```

## Alur utama

```mermaid
sequenceDiagram
    actor P as Peserta
    participant W as Web (React)
    participant L as Laravel
    participant DB as MySQL
    participant FS as Disk privat

    P->>W: Register (nama, email, HP, password)
    W->>L: POST /register
    L->>L: sanitasi (email lowercase, HP jadi 08…)
    L->>DB: insert users (+ applications status=draft)
    L-->>W: redirect /form (langkah 1)

    loop Mengisi formulir
        P->>W: ketik field
        W->>L: PATCH /form/draft (debounce 1 detik)
        L->>DB: update applications
    end

    P->>W: pilih file KTP
    W->>W: kompres foto (jika gambar)
    W->>L: POST /form/berkas/ktp
    L->>L: validasi MIME/ukuran, encode ulang gambar
    L->>FS: simpan berkas/{app}/{type}-{ulid}.jpg
    L->>DB: upsert application_documents

    P->>W: Langkah 4 "Periksa & Kirim" + centang pernyataan
    W->>L: POST /form/kirim
    L->>L: validasi semua langkah + 5 berkas ada
    L->>DB: status=submitted, submitted_at, consent_at
    L-->>W: ruang tunggu
```

## Prinsip desain

1. **Server adalah sumber kebenaran.** State formulir ada di DB, bukan di browser. `localStorage` hanya menampung perubahan sementara saat koneksi putus.
2. **Validasi dua tingkat.** Autosave memakai validasi longgar (tipe dan panjang saja, field boleh kosong). Tombol "Lanjut" dan "Kirim" memakai validasi ketat (wajib diisi dan konsisten).
3. **Sanitasi di server.** Normalisasi di frontend hanya untuk kenyamanan. Server selalu menormalisasi ulang.
4. **Data terkunci setelah kirim.** Semua endpoint ubah data menolak jika `status != draft` (dijaga oleh policy).
5. **Berkas tidak pernah publik.** Semua akses berkas lewat controller yang mengecek policy.
6. **Ramah HP.** Mayoritas pendaftar memakai HP dengan sinyal yang belum tentu stabil. Layout mobile-first, tombol besar, kompresi foto, dan pesan error berbahasa Indonesia yang jelas.

Detail per modul ada di folder [modul/](modul/).
