# Modul 8: Popup pengumuman

**Status:** selesai, tayang di production sejak 2026-12-19 (`945d08b`). Popup belum diisi dan belum diaktifkan di production. Keputusan: K-52 di [log keputusan](../../00-keputusan.md).

Kode utama:
- Backend: `app/Models/Announcement.php`, `app/Presenters/AnnouncementPresenter.php`, `app/Http/Controllers/Admin/AnnouncementController.php`, `app/Http/Controllers/AnnouncementPopupController.php`, `app/Http/Requests/Admin/AnnouncementRequest.php`, `app/Services/AnnouncementImageStorage.php`. Props bersama ditambahkan di `app/Http/Middleware/HandleInertiaRequests.php`.
- Frontend: `resources/js/pages/admin/announcement/edit.tsx`, `resources/js/components/announcement/` (`announcement-view.tsx` untuk isi popup, `announcement-popup.tsx` untuk dialog peserta). Popup dipasang di `resources/js/layouts/app-layout.tsx`.

## Alur

1. Admin membuka menu **Pengumuman**, lalu mengisi judul, isi, gambar/poster (opsional), dan tombol CTA (opsional). Pratinjau di samping form ikut berubah saat admin mengetik.
2. Admin klik **Simpan**, lalu **Aktifkan**.
3. Peserta melihat popup setelah login atau selesai daftar. Peserta yang formulirnya belum dikirim juga melihat **checklist langkah** dan tombol **Lanjutkan pendaftaran**.
4. Peserta menutup popup, dan popup tidak muncul lagi sampai peserta login lagi atau admin mengubah isinya.
5. Admin klik **Nonaktifkan** jika pengumuman sudah tidak berlaku. Isinya tetap tersimpan.

Hanya ada **satu** pengumuman (baris pertama tabel `announcements`). Untuk pengumuman baru, admin mengganti isinya.

## Kapan popup muncul

| Kejadian | Popup |
|---|---|
| Peserta login atau selesai daftar | Muncul |
| Peserta menutup popup | Tidak muncul lagi di sesi login itu |
| Admin mengubah isi (judul, isi, gambar, atau tombol) | Muncul lagi sekali, termasuk untuk peserta yang sedang login (di halaman berikutnya yang mereka buka) |
| Admin menonaktifkan lalu mengaktifkan lagi | Muncul lagi sekali |
| Admin menyimpan tanpa perubahan | Tidak berubah |
| Peserta logout lalu login lagi | Muncul lagi |
| Sesi peserta habis dan peserta masuk lagi lewat "Ingat saya" | Muncul lagi (dianggap login baru) |
| Admin | Tidak pernah melihat popup, hanya pratinjau |

Cara kerjanya:
- Kolom `announcements.revision` naik setiap isi berubah atau popup diaktifkan.
- Saat peserta menutup popup, browser mengirim `POST /pengumuman/tutup` dengan revisinya. Server menyimpannya di session (`announcement.seen`). Popup muncul jika revisi di session berbeda dari revisi sekarang.
- Logout menghapus session, jadi popup muncul lagi saat login berikutnya. Tidak ada kolom tambahan di tabel `users`.
- Props `announcementPopup.key` berisi revisi dan penanda acak per session. Browser mencatat kunci popup yang sudah ditutup di tab itu, supaya tombol **Back** (yang memulihkan props lama dari riwayat) tidak membuka popup lagi.

## Props bersama `announcementPopup`

Dihitung di `AnnouncementPresenter::forParticipant()` lewat closure, jadi hanya dijalankan saat halaman dirender, dan dilewati pada partial reload yang tidak memintanya. Untuk tamu, admin, popup nonaktif, atau yang sudah ditutup, nilainya `null`.

Namanya sengaja bukan `announcement`, karena halaman admin memakai props halaman `announcement`. Props halaman menimpa props bersama dengan nama yang sama.

```json
{
  "revision": 3,
  "key": "3-Xa81kQ0pLm2Z",
  "title": "Jadwal penting Gelombang 1",
  "body": "Penutupan pendaftaran: tanggal 25\nSeleksi: tanggal 28",
  "image": { "url": "/pengumuman/gambar?v=3", "width": 1080, "height": 1350 },
  "cta": { "label": "Tanya admin via WhatsApp", "url": "https://wa.me/62…" },
  "progress": { "current_step": 2, "documents_uploaded": 0, "documents_total": 5 }
}
```

`progress` bernilai `null` jika formulir sudah dikirim (status selain `draft`).

## Checklist "Lengkapi pendaftaranmu"

Hanya untuk peserta yang belum mengirim formulir. Isinya dibaca dari `applications.current_step` (langkah terjauh yang sudah dicapai) dan jumlah berkas.

| Langkah | Selesai jika |
|---|---|
| Isi data pribadi | `current_step` > 1 |
| Isi data fisik | `current_step` > 2 |
| Upload berkas, dengan keterangan "2 dari 5 berkas sudah diupload" | `current_step` > 3 |
| Periksa & kirim formulir | Tidak pernah, karena peserta yang sudah mengirim tidak melihat checklist |

Tombol **Lanjutkan pendaftaran** menutup popup. Jika peserta tidak sedang di `/form`, tombol ini juga membuka `/form`. Formulir sudah otomatis terbuka di langkah terakhir yang dikerjakan.

## Menu Pengumuman (`/dashboard/pengumuman`)

| Method | URL | Nama route | Fungsi |
|---|---|---|---|
| GET | `/dashboard/pengumuman` | `dashboard.announcement.edit` | Form, status, dan pratinjau |
| POST | `/dashboard/pengumuman` | `dashboard.announcement.update` | Simpan isi. POST, bukan PUT, karena form bisa membawa file (multipart) |
| PATCH | `/dashboard/pengumuman/status` | `dashboard.announcement.status` | Body `{ active: true\|false }` |

| Isian | Aturan |
|---|---|
| Judul | wajib, maks. 120 karakter, spasi dirapikan |
| Isi | maks. 1000 karakter, baris baru dipertahankan (`Sanitizer::multiline`). Wajib jika tidak ada gambar |
| Gambar/poster | opsional, JPG/PNG maks. 5 MB. Bisa diganti atau dihapus |
| Teks tombol + link | opsional, tetapi harus diisi berdua. Teks maks. 40 karakter. Link wajib diawali `http://` atau `https://`, jadi `javascript:` dan sejenisnya ditolak |

- Popup tidak bisa diaktifkan sebelum isinya pernah disimpan.
- Tombol Aktifkan/Nonaktifkan hanya mengubah status. Isian yang belum disimpan tetap ada di form, dan ada peringatan jika form belum disimpan.
- Pratinjau bisa ditampilkan sebagai peserta yang **belum kirim** (dengan contoh checklist) atau **sudah kirim**.
- Link ke situs lain dibuka di tab baru (`rel="noopener noreferrer"`).
- Kolom `updated_by` mencatat admin terakhir yang mengubah isi atau status, dan ditampilkan di halaman ini.

## Gambar

- Sama seperti berkas peserta ([modul 4](04-berkas.md)): gambar di-decode lalu di-encode ulang ke JPEG (kualitas 85, sisi terpanjang maks. 1600 px, tanpa metadata), disimpan di disk `local` dengan nama buatan server (`pengumuman/{ulid}.jpg`).
- Disajikan lewat `GET /pengumuman/gambar?v={revisi}` (`announcement.image`), karena `storage:link` tidak bisa dipakai di cPanel. Hanya untuk pengguna yang login: peserta selama popup aktif, admin kapan saja (untuk pratinjau).
- Header `Cache-Control: private, max-age=604800`. Aman disimpan lama karena `?v=` berubah setiap revisi.
- Gambar lama dihapus setelah gambar baru tersimpan, atau saat admin menghapus gambar.
- Poster ditampilkan utuh (`object-contain`, tinggi maks. 45% layar). Tombol di bawah popup menempel, jadi tetap terlihat walau poster panjang. Info penting sebaiknya juga ditulis di kolom Isi.

## Data

Tabel `announcements`, lihat [database](../02-database.md#announcements). Migrasi `2026_12_19_090000_create_announcements_table` hanya menambah tabel baru, jadi data lama tidak berubah dan tidak perlu backfill.

## Tes

`tests/Feature/Admin/AnnouncementTest.php` (halaman admin, validasi, gambar, revisi, status) dan `tests/Feature/Form/AnnouncementPopupTest.php` (kapan popup muncul, checklist, tutup, logout-login, gambar).
