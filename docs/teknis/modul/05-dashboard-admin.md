# Modul 5: Dashboard Admin (`/dashboard/**`)

Hanya untuk `role = admin`. Layout memakai sidebar dari starter kit (shadcn/ui), dengan warna navy/kuning yang sama.

Menu:
- **Ringkasan**
- **Pendaftar**
- (backlog) Pengaturan

## Ringkasan (`/dashboard`)

| Kartu / grafik | Isi |
|---|---|
| Total akun terdaftar | `count(users where role = participant)` |
| Belum dikirim (draft) | Akun yang mulai mengisi tetapi belum kirim. Klik membuka daftar dengan filter Draft |
| Menunggu verifikasi | `submitted` |
| Sedang diproses | `in_review` |
| Diterima / Tidak lolos | `accepted` / `rejected` |
| Grafik pendaftaran harian | Jumlah kirim per hari, 30 hari terakhir (bar) |
| Komposisi | Per pendidikan terakhir dan per jenis kelamin (bar horizontal), hanya yang sudah kirim |

Angka dihitung langsung dari DB. Pada skala ribuan baris tidak perlu cache, dan jika perlu cukup `Cache::remember` 60 detik.

## Daftar pendaftar (`/dashboard/pendaftar`)

### Kolom tabel
Nama, No. WA (tombol ikon WhatsApp), Pendidikan, JK, Usia, Status (badge berwarna), Tgl kirim, dan aksi "Detail".

### Cari, filter, urut
| Kontrol | Detail |
|---|---|
| Cari | Nama, email, nomor (dinormalisasi dulu), NIK |
| Filter status | Semua yang sudah kirim (default), Draft, Menunggu, Diproses, Diterima, Tidak lolos |
| Filter pendidikan | Multi-pilih |
| Filter jenis kelamin | L / P |
| Rentang tanggal kirim | Dari–sampai |
| Urutkan | Tgl kirim (default: terbaru), nama, usia |
| Paginasi | 25 per halaman (server-side) |

Semua filter tersimpan di **query string** (`?status=submitted&pendidikan[]=smk&q=budi`), sehingga bisa di-bookmark dan dipakai langsung oleh tombol export.

### Aksi
- **Export Excel**: tombol di atas tabel. Mengunduh data **sesuai filter aktif** (lihat bawah).
- **WhatsApp**: link `https://wa.me/62{nomor tanpa 0}` dibuka di tab baru, untuk follow-up pendaftar (termasuk yang masih draft).

## Detail pendaftar (`/dashboard/pendaftar/{ulid}`)

- **Header**: nama, nomor pendaftaran, badge status, tanggal kirim, tombol WA.
- **Panel ubah status**: select status tujuan (hanya transisi yang valid, lihat [database](../02-database.md#transisi-status)), catatan internal opsional, tombol "Simpan". Ada dialog konfirmasi untuk `accepted` dan `rejected`.
- **Data Pribadi**, **Fisik**: ditampilkan read-only (admin tidak mengedit data, K-08). Jawaban "Ya" pada pertanyaan kesehatan disorot.
- **Peringatan otomatis**: NIK tidak cocok dengan tanggal lahir/jenis kelamin (K-18), IMT di luar rentang 17–30 (info saja).
- **Berkas**: grid 5 thumbnail. Klik untuk melihat (gambar dalam lightbox, PDF di tab baru), dengan tombol unduh per berkas.
- **Riwayat status**: dari `application_status_logs` (waktu, dari → ke, oleh siapa, catatan).

## Ubah status

`PATCH /dashboard/pendaftar/{ulid}/status` dengan body `{ status, note? }`:
1. `UpdateStatusRequest` memvalidasi bahwa transisi diperbolehkan (`ApplicationStatus::canTransitionTo()`).
2. Dalam transaksi: update `status` dan `status_changed_at`, lalu insert log (`changed_by` = admin).
3. Redirect kembali dengan flash "Status diubah menjadi Diterima".

Notifikasi ke peserta (email/WA) **belum** termasuk scope. Peserta melihat status di ruang tunggu (K-10).

## Export Excel

- `GET /dashboard/pendaftar/export?{filter yang sama}` menghasilkan `pendaftar-pelatihan-gratis-YYYYMMDD-HHmm.xlsx`.
- Implementasi: `App\Exports\ApplicationsExport` (`FromQuery`, `WithMapping`, `WithHeadings`, `WithColumnFormatting`, `WithStyles`, `ShouldAutoSize`), dijalankan **sinkron** (tanpa queue, K-03).
- Satu baris per pendaftar. Kolom:

| # | Kolom | Catatan format |
|---|---|---|
| 1 | No | — |
| 2 | No. Pendaftaran | — |
| 3 | Status | label Indonesia |
| 4 | Tanggal Daftar Akun | `dd/mm/yyyy hh:mm` |
| 5 | Tanggal Kirim | `dd/mm/yyyy hh:mm` |
| 6 | Nama Lengkap | — |
| 7 | Email | — |
| 8 | No. WhatsApp | **teks**, supaya angka 0 di depan tidak hilang |
| 9 | NIK | **teks**, supaya tidak berubah jadi `3,27E+15` |
| 10–11 | Tempat Lahir, Tanggal Lahir | tanggal Excel |
| 12 | Usia | angka |
| 13 | Jenis Kelamin | — |
| 14 | Pendidikan Terakhir | — |
| 15–16 | Alamat KTP, Alamat Domisili | wrap text |
| 17–18 | TB (cm), BB (kg) | angka |
| 19–20 | Luka/Tato/Tindik, Keterangan | Ya/Tidak |
| 21–22 | Keloid, Keterangan | — |
| 23–24 | Skoliosis/Kaki X-O, Keterangan | — |
| 25–26 | Riwayat Patah Tulang, Keterangan | — |
| 27–29 | Mata Minus, Silinder, Plus | angka 2 desimal |
| 30–31 | Penyakit Berat/Menular, Keterangan | — |
| 32–33 | Asma/TBC, Keterangan | — |
| 34–38 | Link KTP, KK, Akta, BPJS, Ijazah | hyperlink ke route admin (hanya bisa dibuka saat login sebagai admin) |

- Baris header dibuat tebal, di-freeze, dan diberi autofilter.
- Batas wajar export sinkron sekitar 5.000 baris (lihat [riset/02](../../riset/02-export-excel.md)). Di atas itu, gunakan filter rentang tanggal.

## Backlog (di luar scope saat ini)

- Catatan untuk peserta yang terlihat di ruang tunggu.
- Kembalikan ke draft untuk revisi berkas (Q-07).
- Unduh semua berkas satu pendaftar dalam ZIP.
- Ubah status massal (bulk).
- Kelola akun admin dari UI, dan peran admin hanya-lihat (Q-11).
- Notifikasi email/WhatsApp otomatis saat status berubah.

## Tes yang wajib ada

- Peserta mendapat redirect atau 403 di semua route `/dashboard/**`.
- Filter dan pencarian mengembalikan baris yang benar. Pencarian `6281…` menemukan nomor `081…`.
- Transisi status tidak valid (misalnya ke `draft`) ditolak, dan transisi valid menulis log.
- Export menghasilkan `.xlsx` dengan header yang benar. Sel NIK dan nomor bertipe teks.
- Export memakai filter yang sama dengan tabel.
