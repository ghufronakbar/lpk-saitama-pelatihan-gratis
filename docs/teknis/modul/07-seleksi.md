# Modul 7: Seleksi

**Status:** selesai dikerjakan dan diuji di lokal (2026-12-16). Keputusan: K-44 sampai K-46 di [log keputusan](../../00-keputusan.md).

Kode utama:
- Backend: `app/Models/SelectionSchedule.php`, `app/Support/SelectableSchedule.php`, `app/Http/Controllers/Admin/SelectionScheduleController.php`, `app/Http/Controllers/Admin/ApplicationSelectionController.php`, `app/Http/Controllers/Admin/ApplicationStatusController.php`, `app/Http/Requests/Admin/SelectionScheduleRequest.php`.
- Frontend: `resources/js/pages/admin/selections/index.tsx`, `resources/js/components/admin/` (`selection-dialog.tsx`, `schedule-select.tsx`, `selection-panel.tsx`, `status-panel.tsx`), `resources/js/components/form/waiting-room.tsx`.

## Alur

1. Admin menambah jadwal di menu **Seleksi**: tempat dan tanggal dalam satu data, ditambah waktu dan keterangan jika perlu.
2. Setelah peserta mengirim pendaftaran, admin mengubah statusnya menjadi **Seleksi** dan memilih jadwal dari dropdown, misalnya "Magelang, 25 Desember 2026".
3. Peserta melihat tempat, tanggal, waktu, dan keterangannya di halaman pendaftarannya.
4. Setelah seleksi, admin mengubah status menjadi Diterima atau Tidak Lolos.

Seleksi **tidak wajib**: admin tetap bisa langsung menerima atau menolak dari Menunggu Verifikasi dan Sedang Diproses.

## Data

Tabel `selection_schedules`, kolom `applications.selection_schedule_id`, dan kolom `application_status_logs.selection_label`, lihat [database](../02-database.md#selection_schedules). Migrasi `2026_12_16_140000_create_selection_schedules_table` hanya menambah tabel dan kolom nullable, jadi data lama tidak berubah dan tidak perlu backfill.

## Menu Seleksi (`/dashboard/seleksi`)

| Method | URL | Nama route | Fungsi |
|---|---|---|---|
| GET | `/dashboard/seleksi` | `dashboard.selections.index` | Daftar jadwal + jumlah pendaftar |
| POST | `/dashboard/seleksi` | `dashboard.selections.store` | Tambah |
| PUT | `/dashboard/seleksi/{id}` | `dashboard.selections.update` | Ubah |
| DELETE | `/dashboard/seleksi/{id}` | `dashboard.selections.destroy` | Hapus (hanya jika belum dipakai) |

| Isian | Aturan |
|---|---|
| Tempat | wajib, 3–100 karakter |
| Tanggal | wajib, tidak boleh sudah lewat. Jadwal lama boleh disimpan ulang dengan tanggalnya sendiri, misalnya untuk memperbaiki keterangan |
| Waktu | opsional, format `HH:MM` |
| Keterangan | opsional, maks. 500 karakter, boleh beberapa baris. Untuk alamat lengkap dan barang yang perlu dibawa |

- Semua isian **terlihat oleh peserta** yang memakai jadwal itu.
- Jadwal dengan tempat, tanggal, dan waktu yang sama persis ditolak, karena akan menjadi dua pilihan kembar di dropdown.
- Urutan: yang akan datang dulu (terdekat di atas), lalu yang sudah lewat (ditandai "Sudah lewat").
- Angka di kolom **Peserta** membuka daftar pendaftar dengan filter `?seleksi={id}`.
- Jadwal yang sudah dipakai **bisa diubah, tetapi tidak bisa dihapus**. Perubahan langsung terlihat oleh semua peserta di jadwal itu, tanpa pemberitahuan otomatis. Dialog menyebutkan jumlah pendaftar yang terdampak. Foreign key `restrictOnDelete` menjadi pengaman terakhir.

## Label jadwal

`SelectionSchedule::label()` dipakai di dropdown, toast, tabel, dan riwayat:

| Data | Label |
|---|---|
| Tanpa waktu | `Magelang, 25 Desember 2026` |
| Dengan waktu | `Magelang, 25 Desember 2026, pukul 09.00` |

## Status Seleksi

`PATCH /dashboard/pendaftar/{ulid}/status` dengan body `{ status: "selection", selection_schedule_id, note? }`.

- `selection_schedule_id` wajib jika status tujuannya `selection`, dan diabaikan untuk status lain.
- Jadwal yang boleh dipilih (`SelectableSchedule`, dipakai dropdown dan validasi): yang **belum lewat** (hari ini masih termasuk), ditambah jadwal pendaftar itu sendiri walaupun sudah lewat.
- Jika belum ada jadwal yang akan datang, panel status menampilkan tautan ke menu Seleksi dan tombol simpan dimatikan.

Nasib jadwal saat status berubah:

| Perubahan | Jadwal |
|---|---|
| Seleksi → Diterima / Tidak Lolos | Tetap disimpan, jadi terlihat siapa ikut seleksi di mana |
| Diterima / Tidak Lolos → Sedang Diproses (koreksi) | Tetap disimpan, supaya salah klik tidak menghilangkan data |
| Seleksi → Sedang Diproses (batal ikut) | **Dikosongkan**, peserta tidak lagi terhitung di jadwal itu |

## Ganti jadwal tanpa mengubah status

`PATCH /dashboard/pendaftar/{ulid}/jadwal-seleksi` (`dashboard.applications.selection`) dengan body `{ selection_schedule_id }`. UI-nya panel **Jadwal seleksi** di detail pendaftar, tombol "Ganti".

- Hanya bisa selama statusnya `selection`.
- Dicatat di riwayat sebagai "Seleksi · jadwal diganti". `status_changed_at` tidak berubah.
- Riwayat menyimpan **teks** jadwal saat itu, jadi tidak ikut berubah jika jadwalnya diubah belakangan.

## Halaman peserta

Ruang tunggu (`/form`) menampilkan kotak berisi Tempat, Tanggal, Waktu, dan Keterangan (dua terakhir hanya jika diisi), **hanya selama status Seleksi** (K-46). Dikirim sebagai prop `selection`, bernilai `null` di status lain.

Belum ada notifikasi otomatis. Peserta tahu jadwalnya saat membuka akunnya, atau dihubungi admin lewat WhatsApp.

## Tes

- `tests/Feature/Admin/SelectionTest.php`: daftar dan urutan jadwal, tambah/ubah/hapus, validasi, jadwal kembar, akses peserta ditolak, status Seleksi dengan jadwal kosong/tidak ada/sudah lewat, nasib jadwal saat status berubah, ganti jadwal dan riwayatnya, filter, ringkasan, dan halaman peserta.
- `tests/Feature/Admin/ExportTest.php`: kolom seleksi dan filter jadwal. `tests/Unit/ApplicationStatusTest.php`: transisi. `tests/Feature/DemoSeederTest.php`: 3 jadwal demo, tidak dobel saat diulang.

Uji manual di browser dengan MySQL lokal (1280 px, 375 px, mode gelap dan terang): panel status saat jadwal kosong, tambah jadwal dengan dan tanpa waktu, isi dropdown, simpan status, ganti jadwal, filter daftar, tolak jadwal kembar, dan halaman peserta.

## Backlog

- Notifikasi WhatsApp/email otomatis saat jadwal dipilih atau diubah.
- Ubah status beberapa pendaftar sekaligus ke satu jadwal.
- Kuota peserta per jadwal dan catatan kehadiran.
