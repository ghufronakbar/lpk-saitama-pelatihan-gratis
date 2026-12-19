# Modul 5: Dashboard Admin (`/dashboard/**`)

**Status:** selesai di Fase 5, ditambah referral (K-34–K-37), seleksi (K-44–K-46), dan hapus peserta (K-49). Kode utama: `app/Http/Controllers/Admin/*`, `app/Support/ApplicationFilters.php`, `app/Presenters/AdminApplicationPresenter.php`, `app/Exports/ApplicationsExport.php`, `resources/js/pages/admin/**`, `resources/js/components/admin/*`.

Hanya untuk `role = admin`. Layout memakai sidebar dari starter kit (shadcn/ui), dengan warna navy/kuning yang sama.

## Route

Semua di dalam grup middleware `auth` + `role:admin`. Peserta yang membuka `/dashboard/**` diarahkan ke `/form`, tamu ke `/login`.

| Method | URL | Nama route | Controller |
|---|---|---|---|
| GET | `/dashboard` | `dashboard` | `Admin\DashboardController` |
| GET | `/dashboard/pendaftar` | `dashboard.applications.index` | `Admin\ApplicationController@index` |
| GET | `/dashboard/pendaftar/export` | `dashboard.applications.export` | `Admin\ApplicationExportController` (throttle 10/menit) |
| GET | `/dashboard/pendaftar/{ulid}` | `dashboard.applications.show` | `Admin\ApplicationController@show` |
| DELETE | `/dashboard/pendaftar/{ulid}` | `dashboard.applications.destroy` | `Admin\ApplicationController@destroy`, lihat [Hapus peserta](#hapus-peserta) |
| PATCH | `/dashboard/pendaftar/{ulid}/status` | `dashboard.applications.status` | `Admin\ApplicationStatusController` |
| GET | `/dashboard/pendaftar/{ulid}/berkas/{type}` | `dashboard.applications.documents.show` | `Admin\ApplicationDocumentController` |
| PATCH | `/dashboard/pendaftar/{ulid}/referral` | `dashboard.applications.referral` | `Admin\ApplicationReferralController` |
| PATCH | `/dashboard/pendaftar/{ulid}/jadwal-seleksi` | `dashboard.applications.selection` | `Admin\ApplicationSelectionController`, lihat [modul 7](07-seleksi.md) |
| GET/POST/PUT/DELETE | `/dashboard/seleksi/…` | `dashboard.selections.*` | `Admin\SelectionScheduleController`, lihat [modul 7](07-seleksi.md) |
| GET/POST/PUT/DELETE | `/dashboard/referral/…` | `dashboard.referrals.*` | `Admin\ReferralController`, lihat [modul 6](06-referral.md) |
| GET/POST/PATCH | `/dashboard/pengumuman/…` | `dashboard.announcement.*` | `Admin\AnnouncementController`, lihat [modul 8](08-pengumuman.md) |

`Application::getRouteKeyName()` = `ulid`, jadi URL admin tidak membocorkan ID berurutan (jumlah pendaftar tidak bisa ditebak dari URL).

Menu:
- **Ringkasan**
- **Pendaftar**
- **Seleksi** ([modul 7](07-seleksi.md))
- **Referral** ([modul 6](06-referral.md))
- **Pengumuman** ([modul 8](08-pengumuman.md))
- (backlog) Pengaturan

## Ringkasan (`/dashboard`)

| Kartu / grafik | Isi |
|---|---|
| Total akun terdaftar | `count(users where role = participant)` |
| Belum dikirim (draft) | Akun yang mulai mengisi tetapi belum kirim. Klik membuka daftar dengan filter Draft |
| Menunggu verifikasi | `submitted` |
| Sedang diproses | `in_review` |
| Seleksi | `selection` |
| Diterima / Tidak lolos | `accepted` / `rejected` |
| Grafik pendaftaran harian | Jumlah kirim per hari, 30 hari terakhir (bar). Hari tanpa kiriman tetap tampil sebagai 0. Tooltip per batang, dan tabel datanya bisa dibuka lewat "Lihat data sebagai tabel" |
| Komposisi | Per pendidikan terakhir dan per jenis kelamin (bar horizontal), hanya yang sudah kirim. Tooltip menampilkan persentase |
| Pendaftar terbaru | 5 kiriman terakhir, langsung ke detail |

Setiap kartu status adalah link ke daftar pendaftar dengan filter status itu. Kartu "Menunggu verifikasi" disorot karena itu antrean kerja admin.

Angka dihitung langsung dari DB. Pada skala ribuan baris tidak perlu cache, dan jika perlu cukup `Cache::remember` 60 detik. Grafik dibuat dengan HTML/CSS biasa (tanpa library chart) supaya bundle tetap kecil.

## Daftar pendaftar (`/dashboard/pendaftar`)

### Kolom tabel
Nama (+ nomor pendaftaran), No. WA (link WhatsApp), Pendidikan, JK, Usia, Status (badge berwarna + ikon, dengan jadwal seleksi di bawahnya jika ada), Kode referral (layar ≥ 1280 px), Tgl kirim, dan aksi "Detail".

Di layar sempit kolom Pendidikan/JK/Usia/Tgl kirim disembunyikan dan ringkasannya tampil di bawah nama. Di HP (< 640 px) badge status juga pindah ke bawah nama, dan seluruh baris tetap bisa diklik lewat nama.

### Cari, filter, urut
Logika filter ada di satu tempat, `App\Support\ApplicationFilters`, dan dipakai oleh tabel **dan** export.

| Parameter | Nilai | Detail |
|---|---|---|
| `q` | teks, maks. 100 karakter | Nama dan email (`LIKE`). Jika berisi ≥ 3 digit, juga nomor WA (format `62…`/`+62…` dinormalisasi ke `08…` dulu) dan awalan NIK. Karakter `%` dan `\` dibuang |
| `status` | `terkirim` (default), `semua`, `draft`, `submitted`, `in_review`, `selection`, `accepted`, `rejected` | `terkirim` = semua selain draft |
| `pendidikan[]` | nilai enum `Education` | Multi-pilih |
| `jk` | `L` / `P` | — |
| `dari`, `sampai` | `YYYY-MM-DD` | Rentang tanggal kirim. Jika terbalik, ditukar otomatis |
| `urut` | `terbaru` (default), `terlama`, `nama`, `termuda`, `tertua` | Urut usia menaruh tanggal lahir kosong (draft) di paling bawah |
| `referral` | kosong (semua) atau ID referral | Dropdown berisi semua referral, yang nonaktif ditandai "· nonaktif". Angka "Kirim formulir" di halaman Referral membuka daftar dengan filter ini |
| `seleksi` | kosong (semua) atau ID jadwal seleksi | Dropdown berisi semua jadwal, yang lama ditandai "· sudah lewat". Angka "Peserta" di halaman Seleksi membuka daftar dengan filter ini. Termasuk pendaftar yang sudah Diterima/Tidak Lolos dari jadwal itu |
| `page` | angka | 25 per halaman (server-side) |

Nilai yang tidak dikenal **diabaikan diam-diam** (kembali ke default), bukan error, karena query string bisa diketik manual atau berasal dari bookmark lama.

Semua filter tersimpan di **query string** (`?status=accepted&pendidikan[]=smk&q=budi`), sehingga bisa di-bookmark, dibagikan ke admin lain, dan dipakai langsung oleh tombol export. Kolom pencarian dikirim otomatis 400 ms setelah berhenti mengetik.

### Aksi
- **Export Excel**: tombol di atas tabel. Mengunduh data **sesuai filter aktif** (lihat bawah).
- **WhatsApp**: link `https://wa.me/62{nomor tanpa 0}` dibuka di tab baru, untuk follow-up pendaftar (termasuk yang masih draft).

## Detail pendaftar (`/dashboard/pendaftar/{ulid}`)

- **Header**: nama, nomor pendaftaran, badge status, tanggal kirim, usia, email, nomor, tombol "Chat WhatsApp".
- **Panel ubah status**: pilihan status tujuan berupa kartu radio (hanya transisi yang valid, lihat [database](../02-database.md#transisi-status)), catatan internal opsional (maks. 255 karakter, ada penghitung), tombol "Simpan status". Ada dialog konfirmasi untuk `accepted` dan `rejected` (tombol merah untuk Tidak Lolos). Memilih **Seleksi** memunculkan dropdown jadwal yang wajib dipilih.
- **Panel Jadwal seleksi** (di bawah panel status, hanya jika jadwalnya ada): tempat, jadwal, keterangan, dan tombol "Ganti" selama statusnya Seleksi.
- **Draft**: bisa dilihat, tetapi panel status diganti pesan "belum dikirim peserta" dan tombol untuk mengingatkan lewat WA. Admin **tidak bisa** mengirim draft atas nama peserta (K-26).
- **Data Pribadi**, **Fisik**, **Berkas**: ditampilkan read-only memakai komponen ringkasan yang sama dengan langkah 4 formulir peserta (admin tidak mengedit data, K-08). Jawaban "Ya" pada pertanyaan kesehatan disorot. Data Pribadi memuat asal sekolah/kampus dan alamat KTP + domisili dalam 3 baris (detail + RT/RW, desa + kecamatan, kab/kota + provinsi). Kelompok Berkas berisi nomor BPJS Kesehatan.
- **Peringatan otomatis** (`AdminApplicationPresenter::warnings()`): NIK tidak cocok dengan tanggal lahir/jenis kelamin (K-18), IMT di luar rentang 17–30 (info saja, ditulis dengan koma desimal, misalnya "IMT 33,5").
- **Berkas**: grid thumbnail (jumlah kolom mengikuti lebar panel). Gambar dibuka di lightbox (tombol/arah panah kiri-kanan untuk pindah berkas), PDF di tab baru. Tombol unduh per berkas memberi nama file rapi, misalnya `BUDI-SANTOSO-KTP.jpg`. Berkas yang belum diupload (draft) ditandai.
- **Panel Referral** (di bawah panel status): nama + kode referral akun. Tombol "Ubah" membuka dropdown semua referral, termasuk nonaktif (K-37). Referral tidak bisa dikosongkan (K-41). Baris "Kode referral" juga ada di ringkasan Data Pribadi.
- **Riwayat status**: dari `application_status_logs`, terbaru di atas (waktu, dari → ke, jadwal seleksi jika ada, oleh siapa, catatan).
- **Panel Hapus peserta** (paling bawah): lihat [Hapus peserta](#hapus-peserta).

## Hapus peserta

Untuk data percobaan atau peserta yang meminta datanya dihapus (K-49). Tersedia untuk semua status, termasuk yang belum mengirim formulir.

`DELETE /dashboard/pendaftar/{ulid}`, dikerjakan `App\Actions\DeleteParticipant`:
1. Izin: `ApplicationPolicy::delete`. Hanya admin, dan hanya jika pemilik pendaftarannya peserta, jadi akun admin tidak bisa terhapus lewat sini.
2. Dalam satu transaksi dengan `lockForUpdate`: hapus sesi login, token reset kata sandi, lalu akun. Pendaftaran, data berkas, dan riwayat status ikut terhapus (`cascadeOnDelete`).
3. Setelah transaksi berhasil, folder `berkas/{ulid}` dihapus. Jika transaksi gagal, berkas tetap ada. File yang gagal dihapus dibersihkan `app:prune-orphan-documents`.
4. Dicatat di log aplikasi (`Hapus peserta`: id admin, nomor pendaftaran, status) tanpa data pribadi. Levelnya `warning`, karena `info` tidak tersimpan di production (`LOG_LEVEL=warning`).
5. Kembali ke daftar pendaftar dengan filter yang terakhir dipakai (disimpan di session, tanpa nomor halaman).

Dialognya menampilkan nomor pendaftaran, status, dan apa saja yang dihapus. Tombol "Hapus permanen" baru aktif setelah admin mengetik `HAPUS` (huruf kecil juga diterima).

- **Tidak bisa dibatalkan.** Data hanya bisa kembali dari [backup database](../05-deploy.md#backup-database-sebelum-migrasi), dan backup itu tidak berisi berkas.
- Email, nomor WhatsApp, dan NIK-nya bisa dipakai mendaftar lagi.
- Referral dan jadwal seleksi yang dipakainya tidak ikut terhapus, tetapi hitungannya berkurang.
- Peserta yang sedang login otomatis keluar.

## Ubah status

`PATCH /dashboard/pendaftar/{ulid}/status` dengan body `{ status, note?, selection_schedule_id? }`:
1. `UpdateStatusRequest` memeriksa izin (`ApplicationPolicy::changeStatus`) dan memvalidasi bahwa transisi diperbolehkan untuk admin (`ApplicationStatus::adminCanTransitionTo()`). Dari `draft` tidak ada transisi admin sama sekali, sehingga `draft → submitted` hanya bisa dilakukan peserta lewat tombol Kirim.
2. Dalam transaksi dengan `lockForUpdate`, transisi dicek ulang (mencegah dua admin menyimpan bersamaan dari status lama), lalu update `status` dan `status_changed_at`, dan insert log (`changed_by` = admin, `note`).
3. Redirect ke halaman detail dengan toast "Status diubah menjadi Diterima.".

Field lain di body (misalnya `nik`) diabaikan. Endpoint ini hanya mengubah status dan, untuk `selection`, jadwal seleksinya ([modul 7](07-seleksi.md#status-seleksi)).

Transisi admin:

| Dari | Ke |
|---|---|
| `submitted` | `in_review`, `selection`, `accepted`, `rejected` |
| `in_review` | `selection`, `accepted`, `rejected` |
| `selection` | `accepted`, `rejected`, `in_review` (batal ikut seleksi) |
| `accepted` / `rejected` | `in_review` (koreksi jika salah klik) |

Notifikasi ke peserta (email/WA) **belum** termasuk scope. Peserta melihat status di ruang tunggu (K-10).

## Export Excel

- `GET /dashboard/pendaftar/export?{filter yang sama}` menghasilkan `pendaftar-pelatihan-gratis-YYYYMMDD-HHmm.xlsx`. Tombol "Export Excel" di atas tabel selalu membawa query filter yang sedang aktif.
- Implementasi: `App\Exports\ApplicationsExport` (`FromQuery`, `WithMapping`, `WithHeadings`, `WithColumnFormatting`, `WithColumnWidths`, `WithStyles`, `WithEvents`, `WithCustomValueBinder`, `ShouldAutoSize`, chunk 500), dijalankan **sinkron** (tanpa queue, K-03). Nama sheet: `Pendaftar`.
- Jika hasil filter lebih dari **5.000 baris** (`ApplicationsExport::MAX_ROWS`), export ditolak dengan toast yang menyarankan mempersempit rentang tanggal.
- Setiap export dicatat di log aplikasi (`Export pendaftar`, id admin, jumlah baris). Kata kunci pencarian sengaja tidak dicatat karena bisa berisi NIK.
- Satu baris per pendaftar. Kolom:

| # | Kolom | Catatan format |
|---|---|---|
| 1 (A) | No | — |
| 2 (B) | No. Pendaftaran | — |
| 3 (C) | Status | label Indonesia |
| 4 (D) | Tanggal Daftar Akun | `dd/mm/yyyy hh:mm` |
| 5 (E) | Tanggal Kirim | `dd/mm/yyyy hh:mm` |
| 6 (F) | Nama Lengkap | — |
| 7 (G) | Email | — |
| 8 (H) | No. WhatsApp | **teks**, supaya angka 0 di depan tidak hilang |
| 9–10 (I–J) | Kode Referral, Nama Referral | dua kolom terpisah supaya bisa difilter/di-pivot per kode |
| 11–13 (K–M) | Tempat Seleksi, Tanggal Seleksi, Waktu Seleksi | tanggal Excel, waktu sebagai teks `09.00`. Kosong jika tidak ada jadwal |
| 14 (N) | NIK | **teks**, supaya tidak berubah jadi `3,27E+15` |
| 15 (O) | No. BPJS Kesehatan | **teks** (13 digit, diawali 0) |
| 16–17 (P–Q) | Tempat Lahir, Tanggal Lahir | tanggal Excel |
| 18 (R) | Usia | angka |
| 19 (S) | Jenis Kelamin | — |
| 20 (T) | Pendidikan Terakhir | — |
| 21 (U) | Asal Sekolah | lebar tetap, wrap text |
| 22–26 (V–Z) | Alamat KTP, Desa/Kelurahan KTP, Kecamatan KTP, Kabupaten/Kota KTP, Provinsi KTP | Alamat = detail + `RT 001/RW 002`, lebar tetap + wrap. Nama wilayah dipisah per kolom supaya bisa difilter/di-pivot |
| 27–31 (AA–AE) | Alamat Domisili, Desa/Kelurahan Domisili, Kecamatan Domisili, Kabupaten/Kota Domisili, Provinsi Domisili | sama dengan KTP |
| 32–33 (AF–AG) | TB (cm), BB (kg) | angka |
| 34–35 | Luka/Tato/Tindik, Keterangan | Ya/Tidak |
| 36–37 | Keloid, Keterangan | — |
| 38–39 | Skoliosis/Kaki X-O, Keterangan | — |
| 40–41 | Riwayat Patah Tulang, Keterangan | — |
| 42–44 (AP–AR) | Mata Minus, Silinder, Plus | angka 2 desimal |
| 45–46 | Penyakit Berat/Menular, Keterangan | — |
| 47–48 (AU–AV) | Asma/TBC, Keterangan | — |
| 49–53 (AW–BA) | Berkas KTP, KK, Akta, BPJS, Ijazah | sel bertuliskan "Buka" dengan hyperlink ke route admin (hanya bisa dibuka saat login sebagai admin). Kosong jika belum diupload |

Daftar kolom, format, dan lebarnya didefinisikan di satu tempat, `ApplicationsExport::dataColumns()`. Format dan lebar kolom dihitung dari daftar itu, jadi menambah kolom cukup di satu tempat. Tes membaca huruf kolom lewat `ApplicationsExport::column('Nama Kolom')`.

- Baris header tebal, putih di atas navy, di-freeze (`A2`), dan diberi autofilter untuk semua kolom.
- Alamat, asal sekolah, dan kolom keterangan diberi lebar tetap dan wrap text, kolom lain auto-size.
- Kolom domisili diisi alamat KTP jika peserta memilih "sama dengan KTP" (termasuk draft yang belum dikirim).
- Nama wilayah, referral, dan jadwal seleksi diambil lewat relasi yang di-*eager load* (`Application::REGION_RELATIONS`, `user.referral`, `selectionSchedule`), jadi tidak ada query tambahan per baris.
- **Anti formula injection**: semua string ditulis sebagai tipe teks eksplisit. String yang diawali `=`, `+`, `-`, `@`, tab, atau CR juga diberi *quote prefix* (gaya sel, bukan tanda `'` yang ikut tersimpan), sehingga isian seperti `=HYPERLINK(...)` tampil apa adanya dan tidak dijalankan.
- Batas wajar export sinkron sekitar 5.000 baris (lihat [riset/02](../../riset/02-export-excel.md)). Di atas itu, gunakan filter rentang tanggal.

## Data demo (`DemoSeeder`)

```bash
php artisan db:seed --class=DemoSeeder
```

- Membuat 50 peserta `@demo.test` (Faker `id_ID`, seed tetap) dengan sebaran status: 12 draft (berhenti di langkah berbeda), 14 menunggu, 5 diproses, 4 seleksi, 8 diterima, 7 tidak lolos.
- Setiap pendaftar yang sudah kirim punya 5 berkas contoh (gambar JPEG bertuliskan "CONTOH …", sebagian ijazah berupa PDF) dan riwayat status yang masuk akal.
- Membuat 5 referral demo (kode diawali `DEMO`, satu nonaktif) dan memasangnya ke semua 50 pendaftar. Referral demo tidak dihapus saat seeder dijalankan ulang, hanya dipakai lagi.
- Membuat 3 jadwal seleksi demo (satu sudah lewat, dua akan datang) dengan keterangan diawali "Data demo.". Jadwal demo lama dihapus saat seeder diulang, kecuali yang dipakai pendaftar bukan demo.
- Beberapa pendaftar sengaja punya NIK tidak cocok, IMT di luar rentang, jawaban kesehatan "Ya", atau data mata, untuk menguji peringatan dan sorotan.
- Kata sandi akun demo acak (tidak bisa dipakai login).
- Bisa dijalankan ulang: akun `@demo.test` lama beserta folder berkasnya dihapus dulu.
- **Menolak berjalan di production.** Tidak ikut `DatabaseSeeder`.

## Backlog (di luar scope saat ini)

- Catatan untuk peserta yang terlihat di ruang tunggu.
- Kembalikan ke draft untuk revisi berkas (Q-07).
- Unduh semua berkas satu pendaftar dalam ZIP.
- Ubah status massal (bulk).
- Kelola akun admin dari UI, dan peran admin hanya-lihat (Q-11).
- Notifikasi email/WhatsApp otomatis saat status berubah.

## Tes

Semua tes di bawah sudah ada dan hijau (`tests/Feature/Admin/*`, `tests/Feature/DemoSeederTest.php`).

- **Akses**: tamu ke login, peserta ke formulir (termasuk `/dashboard/referral`), peserta tidak bisa membuka detail/berkas atau mengubah status pendaftar lain, admin bisa membuka semua halaman, URL detail memakai ULID.
- **Ringkasan**: hitungan akun, status, grafik harian (termasuk hari kosong), dan komposisi.
- **Daftar**: default hanya yang sudah kirim (terbaru di atas), filter draft/semua, cari nama/email/NIK, cari `62…`/`+62…` menemukan `08…`, karakter wildcard tidak menampilkan semua data, filter pendidikan (multi)/JK/rentang tanggal, urut usia dengan tanggal lahir kosong di bawah, nilai tak dikenal diabaikan, paginasi 25 yang membawa filter. Filter referral ada di `ReferralTest`.
- **Detail**: data, berkas versi admin, transisi, riwayat, draft tanpa pilihan status, peringatan NIK dan IMT, berkas bisa dibuka dan diunduh dengan nama rapi.
- **Ubah status**: transisi valid menulis log + catatan, koreksi diterima → diproses, transisi tidak valid ditolak tanpa log, admin tidak bisa mengirim draft, catatan maks. 255, field lain di body diabaikan.
- **Hapus peserta** (`DeleteParticipantTest`): akun, pendaftaran, riwayat, berkas, sesi, dan token terhapus, peserta lain tidak terpengaruh, draft bisa dihapus, kembali ke filter terakhir, referral bisa dihapus setelah kosong, data bisa dipakai mendaftar lagi, peserta/tamu ditolak, akun admin ditolak, berkas tetap ada jika database gagal, catatan log.
- **Export**: 53 header (kolom terakhir BA), data termasuk kode + nama referral (dan filter per referral), alamat per tingkat wilayah, asal sekolah, dan nomor BPJS, lebar kolom alamat, domisili draft "sama dengan KTP" terisi dari KTP, freeze + autofilter, NIK 16 digit dan nomor `08…` tetap teks, teks berawalan `= + - @` tidak menjadi rumus, filter sama dengan tabel, draft yang belum lengkap tetap bisa diexport.
- **DemoSeeder**: membuat 50 pendaftar beserta berkas dan 5 referral demo, bisa dijalankan ulang tanpa referral dobel, menolak di production.
- **Referral**: lihat [modul 6](06-referral.md#tes).
- **Seleksi**: lihat [modul 7](07-seleksi.md#tes).

Uji manual di browser (1280 px, 375 px, mode gelap) sudah dilakukan dengan data demo: tooltip grafik, cari `+62 …`, filter multi-pendidikan, link export membawa filter, lightbox, PDF di tab baru, ubah status dengan dialog konfirmasi sampai toast dan riwayat.
