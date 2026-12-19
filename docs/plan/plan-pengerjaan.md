# Plan Pengerjaan

Asumsi: 1 developer (dibantu Claude Code), hari kerja penuh, konten dan akses dari tim LPK datang tepat waktu.

**Total estimasi: 13–18 hari kerja (± 3–3,5 minggu)**, termasuk Revisi 1 dan fitur referral.

## Ringkasan fase

| Fase | Isi | Estimasi | Bergantung pada |
|---|---|---|---|
| 0 | Persiapan & scaffold | 0,5–1 hari | — |
| 1 | Autentikasi & akun | 1–1,5 hari | 0 |
| 2 | Landing page | 1,5–2 hari | 0 (konten final bisa menyusul) |
| 3 | Formulir multi-step + autosave + review + ruang tunggu | 2,5–3,5 hari | 1 |
| 4 | Upload berkas | 1,5–2 hari | 3 |
| 5 | Dashboard admin + export Excel | 2–3 hari | 3, 4 |
| R1 | Revisi 1: alamat berjenjang, asal sekolah, nomor BPJS, pendidikan min. SMA | 1 hari | 3, 4, 5 |
| R2 | Fitur referral: kode di register, menu Referral admin | 1 hari | 1, 5 |
| R4 | Seleksi: menu tempat dan jadwal, status Seleksi | 1 hari | 5 |
| 6 | QA, keamanan, polish | 1–1,5 hari | 1–5, R1, R2 |
| 7 | Deploy cPanel, UAT, go-live | 1–1,5 hari | 6 + akses cPanel |

```mermaid
gantt
    title Perkiraan jadwal (tanggal ilustratif, hari kerja)
    dateFormat  YYYY-MM-DD
    axisFormat  %d %b
    excludes    weekends
    section Fondasi
    F0 Persiapan            :f0, 2027-01-04, 1d
    F1 Auth & akun          :f1, after f0, 2d
    section Peserta
    F2 Landing page         :f2, after f0, 2d
    F3 Formulir             :f3, after f1, 3d
    F4 Berkas               :f4, after f3, 2d
    section Admin
    F5 Dashboard & export   :f5, after f4, 3d
    section Revisi
    R1 Alamat, sekolah, BPJS :r1, after f5, 1d
    R2 Referral             :r2, after r1, 1d
    section Rilis
    F6 QA & hardening       :f6, after r2, 1d
    F7 Deploy & UAT         :f7, after f6, 2d
```

Tanggal mulai di grafik hanya contoh dan akan digeser sesuai tanggal mulai sebenarnya. F2 (landing) bisa dikerjakan paralel dengan F1/F3. Konten final menyusul tanpa memblokir.

---

## Fase 0: Persiapan & scaffold

- [x] `git init` (branch `main`) + `.gitignore`. Repo remote (GitHub privat) menyusul
- [x] Scaffold Laravel 13.17 + React starter kit (Inertia 3, Fortify, Wayfinder, Pest 5)
- [x] Hubungkan ke MySQL Docker lokal (DB `lpk_pelatihan_gratis`), jalankan `php artisan migrate`
- [x] `APP_LOCALE=id`, timezone `Asia/Jakarta`, file `lang/id` (dari `laravel-lang/common`)
- [x] Design token dari banner (navy `#15406A`, kuning `#FAEF1B`, skala `navy-*`/`sun-*`/`momiji-*`), font Plus Jakarta Sans (self-host saat build)
- [x] `config/lpk.php` (nomor WA, alamat, link)
- [x] `composer test` (Pint + PHPStan + Pest) dan `npm run check` + `types:check` hijau. Workflow GitHub Actions bawaan kit (`.github/workflows/tests.yml`) siap dipakai setelah ada remote
- [x] Logo LPK dan PT Saitama diunduh dan dioptimasi (`resources/images/brand`), favicon dan apple-touch-icon diganti. Potongan banner untuk landing dikerjakan di Fase 2

**Selesai jika:** `composer run dev` menampilkan halaman starter kit dengan tema LPK, dan tes bawaan hijau.

## Fase 1: Autentikasi & akun → [modul/02-auth](../teknis/modul/02-auth.md)

- [x] Migrasi: `users.phone` (unique), `users.role`
- [x] `App\Support\PhoneNumber` + unit test semua contoh di riset/04
- [x] Register kustom (nama, email, HP, password) + sanitasi + rate limit. Baris `applications` draft dibuat di Fase 3 saat `/form` dibuka
- [x] Login email **atau** HP (`Fortify::authenticateUsing`) + rate limit dengan identitas yang dinormalisasi
- [x] `LoginResponse`/`RegisterResponse`: admin ke `/dashboard`, peserta ke `/form`
- [x] Middleware `role`, grup route peserta/admin
- [x] Settings: peserta hanya melihat data akun dan ganti kata sandi. Hapus akun dihapus. Verifikasi email, 2FA, dan passkey dimatikan (K-19)
- [x] Lupa kata sandi (Fortify) + teks email bahasa Indonesia (`lang/id.json`)
- [x] `AdminSeeder` (via `config('lpk.admin')`) + `app:create-admin` + `app:reset-password`
- [x] Halaman auth dan settings dalam bahasa Indonesia, dengan logo LPK

**Selesai jika:** semua tes di modul auth hijau.

## Fase 2: Landing page → [modul/01-landing](../teknis/modul/01-landing.md)

- [x] Layout publik (navbar sticky + menu HP, footer, tombol WA melayang)
- [x] Section: Hero, Kenapa ikut, Alur pendaftaran, Siapkan berkas, Tentang LPK, FAQ, CTA penutup (teks program masih `TODO-KONTEN`)
- [x] CTA berubah sesuai status login
- [x] Meta tag + Open Graph dirender di Blade, gambar OG 1200×630, `robots` noindex untuk halaman non-publik
- [x] Halaman `/kebijakan-privasi` (draf, menunggu tinjauan tim LPK)
- [x] Optimasi gambar (WebP, `srcset`), code-split layout dashboard (JS landing ± 140 KB gzip)
- [ ] Cek Lighthouse → dipindah ke Fase 6 (diukur pada build production)

**Selesai jika:** checklist di modul landing terpenuhi (kecuali konten yang menunggu Q-06).

## Fase 3: Formulir → [modul/03-formulir](../teknis/modul/03-formulir.md)

- [x] Migrasi `applications` lengkap + `application_status_logs` (+ `application_documents` dan enum `DocumentType`, dimajukan dari Fase 4 karena dipakai syarat kirim)
- [x] Enum: `ApplicationStatus` (+ aturan transisi), `Education`, `Gender`
- [x] `ApplicationPolicy` (hanya pemilik, ubah hanya saat draft)
- [x] `PATCH /form/draft` (validasi longgar per field) + `POST /form/langkah/{step}` (validasi ketat)
- [x] `NikInspector` (peringatan lunak) + unit test, dicerminkan di `lib/nik.ts`
- [x] UI: Stepper, StepPersonal, StepPhysical (YesNoField, EyeField), StepReview, BirthDateField
- [x] `useAutosave` (debounce, antrean localStorage, retry, `fetch keepalive`, sinkron saat tab aktif) + `AutosaveIndicator`
- [x] `POST /form/kirim` (lock baris, validasi total, persetujuan, log status)
- [x] WaitingRoom (pesan per status, ringkasan read-only, tombol WA)
- [x] Uji manual di browser (layar HP 375 px, mode gelap): refresh di tengah pengisian, pemulihan isian dari localStorage, error per field + fokus, kirim sampai ruang tunggu

**Selesai jika:** tes modul formulir hijau, dan uji manual refresh di tengah pengisian serta login di browser kedua berhasil melanjutkan.

## Fase 4: Berkas → [modul/04-berkas](../teknis/modul/04-berkas.md)

- [x] Migrasi `application_documents`, enum `DocumentType` (dikerjakan di Fase 3)
- [x] `DocumentStorage` service: validasi, encode ulang gambar (Intervention Image v4 + GD), heuristik PDF, simpan, ganti, hapus
- [x] Endpoint upload/hapus/lihat + `ApplicationPolicy` + rate limit `uploads` (20/menit)
- [x] `DocumentUploader` (kompresi di browser, progress, batal, coba lagi, thumbnail, ganti, hapus)
- [x] Integrasi ke langkah 3 dan langkah 4 (thumbnail), plus ruang tunggu
- [x] Perintah `app:prune-orphan-documents` + jadwal harian 02:00
- [x] Uji di browser (layar 375 px): foto PNG 9 MB/4000 px terkompres jadi ±200 KB di browser, PDF tampil di viewer, PDF berskrip ditolak, ganti/hapus, kirim, lalu upload ditolak 403
- [ ] Uji upload dari HP sungguhan (Android + iPhone) dengan foto kamera → dipindah ke Fase 6 (butuh URL yang bisa dibuka dari HP)
- [ ] Cek pratinjau PDF ber-CSP `sandbox` di Firefox dan Safari → Fase 6 (di Chromium sudah tampil normal)

**Selesai jika:** tes modul berkas hijau, dan uji upload dari HP sungguhan (Android + iPhone) dengan foto kamera berhasil.

## Fase 5: Dashboard admin → [modul/05-dashboard-admin](../teknis/modul/05-dashboard-admin.md)

- [x] Layout admin (sidebar) dengan tema LPK
- [x] Ringkasan: kartu statistik + grafik harian + komposisi
- [x] Daftar pendaftar: tabel server-side, cari, filter (query string), urut, paginasi, tombol WA
- [x] Detail: data read-only, peringatan otomatis, galeri berkas (lightbox/PDF), riwayat status
- [x] Ubah status (validasi transisi, konfirmasi, log)
- [x] `ApplicationsExport` (maatwebsite/excel 3.1.70): kolom sesuai modul, NIK/HP sebagai teks, anti formula injection, header beku + autofilter
- [x] `DemoSeeder` 50 pendaftar untuk uji
- [x] Uji di browser dengan data demo (1280 px, 375 px, mode gelap): grafik + tooltip, cari `+62 …`, filter multi-pendidikan, link export membawa filter, lightbox, PDF, ubah status sampai toast dan riwayat
- [x] Isi file export diperiksa otomatis (tes membaca ulang `.xlsx`): NIK 16 digit dan nomor `08…` bertipe teks, header beku, autofilter
- [ ] Buka file export di Microsoft Excel dan Google Sheets → Fase 7 (UAT bersama tim LPK, di komputer yang dipakai sehari-hari). Di mesin pengembang belum ada Excel/LibreOffice

**Selesai jika:** tes modul admin hijau, dan file Excel dibuka di Excel/LibreOffice/Google Sheets dengan NIK utuh 16 digit dan nomor diawali 0.

## Revisi 1: data alamat, sekolah, dan BPJS → [00-keputusan K-29–K-33](../00-keputusan.md)

Permintaan pemilik project setelah Fase 5: nomor BPJS wajib, SD/SMP dihapus dari pendidikan, alamat KTP dan domisili memakai dropdown wilayah + RT/RW + detail, dan tambahan kolom Asal Sekolah.

- [x] Pasang `laravolt/indonesia` 0.46, publish migrasi, seed data wilayah (38 / 514 / 7.285 / 83.762) → [riset/06](../riset/06-data-wilayah.md)
- [x] Migrasi kolom baru: kode wilayah + RT/RW untuk KTP dan domisili, `school_name`, `bpjs_number`. Pendidikan SD/SMP lama dikosongkan
- [x] Endpoint `GET /form/wilayah/{kode?}` dengan cache server 24 jam dan cache browser
- [x] Validasi: kode wilayah harus ada dan cocok dengan induknya, RT/RW 3 digit, BPJS 13 digit, asal sekolah wajib
- [x] UI: combobox dengan pencarian (Popover + `cmdk`), isian alamat KTP/domisili, nomor BPJS di kartu BPJS, ringkasan alamat 3 baris
- [x] Admin: detail menampilkan asal sekolah, alamat lengkap, dan nomor BPJS. Export menjadi 48 kolom (nama wilayah per tingkat dipisah kolom)
- [x] `DemoSeeder` dan factory memakai alamat dari data wilayah. Tes memakai `RegionSampleSeeder`
- [x] Uji di browser (desktop mode gelap, 375 px mode terang): cari wilayah, ganti provinsi mengosongkan tingkat bawah, error per field, nomor BPJS, ringkasan, ruang tunggu, detail admin, unduh export
- [x] Ukur ulang export 5.000 baris: 6,1 detik, +183 MB (sebelumnya 4,6 detik, +139 MB) → [riset/02](../riset/02-export-excel.md)

**Selesai jika:** semua tes hijau, dan alur daftar → kirim → admin berjalan dengan data wilayah lengkap.

## R2: Fitur referral → [00-keputusan K-34–K-37](../00-keputusan.md), [modul/06](../teknis/modul/06-referral.md)

Permintaan pemilik project setelah Revisi 1: admin mengelola referral (nama + kode), calon peserta bisa mengisi kode referral (opsional) saat mendaftar, supaya terlihat dari referral mana seseorang mendaftar.

- [x] Tabel `referrals` + kolom `users.referral_id` (FK `restrict`)
- [x] `/register`: kolom Kode referral opsional. Kosong boleh, kode salah/nonaktif ditolak dengan peringatan, huruf kecil/spasi dirapikan
- [x] Tautan `/?ref=KODE` mengisi kolom referral otomatis (lewat session)
- [x] Formulir: referral tampil read-only di Data akun dan ringkasan
- [x] Menu Referral admin: tambah/ubah/nonaktifkan, hapus jika belum dipakai, salin tautan, hitungan akun/kirim/diterima + "Tanpa referral"
- [x] Detail pendaftar: admin bisa mengubah referral (termasuk ke nonaktif atau tanpa referral)
- [x] Daftar pendaftar: filter + kolom referral. Export: kolom Kode Referral dan Nama Referral (50 kolom)
- [x] `DemoSeeder`: 5 referral demo
- [x] Uji di browser (1024 px, 375 px): tautan → register, kode salah, data akun di formulir, dialog admin, hapus, filter dari angka, ubah referral di detail
- [x] Perbaikan tampilan yang ditemukan saat uji: ringkasan data melebar dan menimpa panel status di layar 1024 px (sekarang menyesuaikan lebar kotak)

**Revisi 2026-12-16: referral wajib (K-41)**

- [x] `/register`: kode wajib diisi, dengan tautan WhatsApp admin untuk yang belum punya kode
- [x] Database: constraint `CHECK`, peserta tanpa referral ditolak
- [x] Dashboard: pilihan dan hitungan "Tanpa referral" dihapus
- [x] Production: 3 akun lama tanpa referral diisi "Pendaftar Awal" (kode `AWAL`, nonaktif) atas persetujuan pemilik project, lalu deploy 2026-12-16

**Revisi 2026-12-16: kode dari tautan terkunci (K-50)**

- [x] `/register?ref=KODE`: kolom kode tidak bisa diubah. Tanpa `ref`, `?ref`, dan `?ref=` tetap bisa
- [x] Kode di tautan salah atau nonaktif: tautan "Pakai kode lain", isian lain tetap ada
- [x] Tes otomatis dan uji di browser dengan MySQL lokal (1024 px, 375 px)
- [x] Deploy ke production 2026-12-16 (`4e61768`, tanpa migrasi)

**Selesai jika:** semua tes hijau, kode referral tercatat dari register sampai export, dan admin bisa mengelola serta mengoreksinya.

## R4: Seleksi → [00-keputusan K-44–K-46](../00-keputusan.md), [modul/07](../teknis/modul/07-seleksi.md)

Permintaan pemilik project 2026-12-16: admin mengatur tempat dan jadwal seleksi, lalu memilihnya saat mengubah status peserta menjadi Seleksi.

- [x] Tabel `selection_schedules`, kolom `applications.selection_schedule_id` dan `application_status_logs.selection_label` (nullable, tanpa backfill)
- [x] Menu Seleksi: tambah/ubah/hapus jadwal (tempat, tanggal, waktu opsional, keterangan), jumlah peserta per jadwal
- [x] Status Seleksi dengan dropdown jadwal, ganti jadwal tanpa mengubah status, tercatat di riwayat
- [x] Ruang tunggu peserta: tempat, tanggal, waktu, keterangan
- [x] Ringkasan, filter daftar, dan 3 kolom Excel (53 kolom)
- [x] Tes otomatis dan uji di browser dengan MySQL lokal (1280 px, 375 px)
- [x] Deploy ke production 2026-12-16 (satu migrasi, data lama tidak berubah)

## R5: Hapus peserta → [00-keputusan K-49](../00-keputusan.md), [modul/05](../teknis/modul/05-dashboard-admin.md#hapus-peserta)

Permintaan pemilik project 2026-12-16: membersihkan data percobaan di production, termasuk referralnya.

- [x] Hapus permanen peserta dari halaman detail, dengan konfirmasi ketik HAPUS
- [x] Referral yang masih dipakai: dialog penjelasan dan tautan ke pesertanya
- [x] Pendaftaran dibuat bersama akun, supaya semua akun terlihat di daftar
- [x] Tes otomatis dan uji di browser dengan MySQL lokal (1280 px, 1024 px, 375 px)
- [x] Deploy ke production 2026-12-16 (`3acc60c`, tanpa migrasi)

## R6: Popup pengumuman → [00-keputusan K-52](../00-keputusan.md), [modul/08](../teknis/modul/08-pengumuman.md)

Permintaan pemilik project 2026-12-19: popup untuk peserta setelah login atau daftar, bisa diubah dan diaktifkan/dinonaktifkan admin. Contoh isi: penutupan pendaftaran tanggal 25, seleksi tanggal 28.

- [x] Tabel `announcements` (tabel baru, tanpa backfill)
- [x] Menu Pengumuman: judul, isi, gambar/poster, tombol CTA, aktif/nonaktif, pratinjau
- [x] Popup peserta: muncul setelah login/daftar dan setiap isi berubah, checklist langkah untuk yang belum kirim
- [x] Tes otomatis dan uji di browser dengan MySQL lokal (1211 px, 375 px)
- [x] Deploy ke production 2026-12-19 (`945d08b`, satu migrasi yang hanya menambah tabel, backup database dibuat sebelumnya)

## Fase 6: QA, keamanan, polish → [teknis/04-keamanan](../teknis/04-keamanan.md)

- [ ] Jalankan seluruh checklist keamanan
- [ ] Middleware `SecurityHeaders` + CSP (mulai dengan report-only)
- [x] `composer audit`, `npm audit` (2026-12-18): 35 celah di Symfony 8.2.1, Guzzle 8.7.0, dan paket terkait. Ditutup dengan pembaruan kecil ke Symfony 8.2.2, Guzzle 8.8.1, dan Laravel 13.48.0. npm bersih
- [x] Deploy pembaruan paket ke production 2026-12-18 (`e5ff03e`, tanpa migrasi). Backup database sebelum deploy: `~/backups/db/2026-12-18_0834-sebelum-update-paket.sql.gz`. Jumlah baris, 49 berkas, dan checksum tabel data sama persis sebelum dan sesudah deploy
- [ ] Uji lintas perangkat: Android Chrome (HP kelas bawah), iPhone Safari, desktop Chrome/Firefox
- [ ] Uji koneksi lambat (DevTools throttling "Slow 4G") untuk autosave dan upload
- [ ] Aksesibilitas: label, fokus, kontras, navigasi keyboard
- [ ] Lighthouse mobile untuk `/`: Performance ≥ 85, Accessibility ≥ 95
- [ ] Review semua teks UI (bahasa Indonesia konsisten, ramah, jelas)

## Fase 7: Deploy & UAT → [teknis/05-deploy](../teknis/05-deploy.md), [teknis/03-infra-cpanel](../teknis/03-infra-cpanel.md)

- [x] Setup cPanel: subdomain + document root, PHP 8.4, DB, AutoSSL, cron
- [x] Kode lupa kata sandi: template email, batas permintaan, penanganan SMTP gagal (2026-12-16)
- [x] SMTP Gmail dan `MAIL_*` di `.env` server ([rincian](../teknis/03-infra-cpanel.md#5-email-pengirim)), 2026-12-16
- [x] Deploy kode lupa kata sandi (`844662e`), 2026-12-16
- [ ] Uji satu email lupa kata sandi dari production sampai ke kotak masuk (bukan spam)
- [x] Akses SSH cPanel dan `deploy.sh` (arsip lewat SSH)
- [x] Deploy pertama, `migrate --force`, `db:seed --force` (data wilayah + admin), 2026-12-15
- [ ] Checklist pasca-deploy (termasuk `/.env` → 404)
- [ ] Cek preview link di WhatsApp dan Facebook Sharing Debugger (judul, deskripsi, gambar OG)
- [ ] Semua `TODO-KONTEN` sudah diganti dan kebijakan privasi sudah disetujui tim LPK
- [ ] Backup harian aktif + uji restore sekali
- [ ] Monitoring uptime `/up`
- [ ] **UAT** bersama 2–3 orang tim LPK: daftar dari HP masing-masing, admin memproses dan export
- [ ] Perbaikan hasil UAT, lalu **go-live** (link disebar)

---

## Strategi testing

| Jenis | Alat | Cakupan |
|---|---|---|
| Unit | Pest | `PhoneNumber`, `NikInspector`, transisi `ApplicationStatus`, sanitasi nama |
| Feature | Pest (HTTP) | Semua route: auth, otorisasi, autosave, langkah, kirim, upload, admin, export |
| Manual | HP sungguhan | Alur penuh peserta, kamera, sinyal lemah, pindah perangkat |
| UAT | Tim LPK | Skenario nyata sebelum go-live |

Target: semua route sensitif punya tes otorisasi (positif dan negatif).

## Risiko & mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Tidak ada akses SSH di hosting | Deploy dan migrasi lebih repot | Minta Terminal cPanel. Jika tidak ada, pakai alur zip manual (infra Opsi B) |
| Kuota disk kecil | Upload gagal saat pendaftar banyak | Kompresi agresif, pantau Disk Usage, minta upgrade kuota (Q-03) |
| Konten program terlambat | Landing belum bisa tayang | Placeholder `TODO-KONTEN`. Formulir dan admin tetap jalan |
| Lonjakan pendaftar saat link viral | Shared hosting melambat | Landing ringan, query terindeks, tanpa proses berat saat request. Pantau dan siapkan upgrade paket |
| Export Excel timeout untuk data besar | Admin tidak bisa unduh | Filter tanggal. Rencana cadangan OpenSpout streaming (riset/02) |
| Email reset masuk spam, batas harian Gmail habis, atau app password dicabut | Email reset tidak sampai | Pantau log Laravel. Jalur cadangan reset via admin |
| Data pribadi bocor | Hukum dan reputasi | Checklist keamanan, akses admin terbatas, prosedur insiden |

## Backlog (setelah go-live)

1. Notifikasi WhatsApp/email otomatis saat status berubah
2. Admin: catatan untuk peserta, kembalikan ke draft untuk revisi berkas (Q-07)
3. Unduh semua berkas satu pendaftar (ZIP)
4. Ubah status massal
5. Kelola admin dari UI + peran admin hanya-lihat (Q-11)
6. Verifikasi nomor WhatsApp (OTP)
7. 2FA untuk akun admin
8. Perintah purge data sesuai kebijakan retensi (Q-08)
9. Grafik sebaran pendaftar per provinsi/kabupaten di dashboard (datanya sudah terstruktur sejak Revisi 1)
