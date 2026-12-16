# Modul 6: Referral

**Status:** selesai (fitur baru setelah Revisi 1), **wajib untuk peserta** sejak 2026-12-16. Keputusan: K-34 sampai K-37, K-41, K-43, dan K-50 di [log keputusan](../../00-keputusan.md).

Kode utama:
- Backend: `app/Models/Referral.php`, `app/Support/ReferralCode.php`, `app/Http/Middleware/CaptureReferralCode.php`, `app/Actions/Fortify/CreateNewUser.php`, `app/Http/Controllers/Admin/ReferralController.php`, `app/Http/Controllers/Admin/ApplicationReferralController.php`, `app/Http/Requests/Admin/ReferralRequest.php`.
- Frontend: `resources/js/pages/admin/referrals/index.tsx`, `resources/js/components/admin/referral-dialog.tsx`, `resources/js/components/admin/referral-panel.tsx`, kolom referral di `resources/js/pages/auth/register.tsx`.

## Tujuan

Melacak dari mana seorang pendaftar datang: perekrut, alumni, sekolah, atau kampanye (misalnya Instagram). Admin membuat referral berisi **nama** dan **kode**, lalu membagikan kode atau tautannya. Kode wajib diisi saat membuat akun, dan peserta tercatat otomatis di referral itu.

> **Harus selalu ada minimal satu referral aktif.** Jika semua referral nonaktif, tidak ada calon peserta yang bisa mendaftar.

## Alur

```mermaid
flowchart LR
    A[Admin membuat referral<br/>nama + kode] --> B["Bagikan kode atau<br/>tautan /register?ref=KODE"]
    B --> C[Calon peserta membuka tautan<br/>kode disimpan di session]
    C --> D["/register: kolom kode<br/>sudah terisi, terkunci jika<br/>URL membawa ?ref=KODE"]
    B --> D
    D -->|kode valid & aktif| F[Akun tercatat<br/>users.referral_id]
    D -->|kode kosong / salah / nonaktif| G[Ditolak, muncul peringatan<br/>akun tidak dibuat]
    F --> H["/form: referral tampil<br/>read-only"]
    F --> I[Dashboard: dihitung per referral,<br/>filter, export, admin bisa mengubah]
```

## Data

Tabel `referrals` dan kolom `users.referral_id`, lihat [database](../02-database.md#referrals).

- Referral dicatat di **akun**, bukan di pendaftaran (K-34). Akun yang belum menyelesaikan formulir tetap terhitung.
- Satu akun peserta punya tepat satu referral. Akun admin tidak punya referral.
- `referral_id` **tidak** termasuk `$fillable` di `User`. Nilainya hanya diisi oleh `CreateNewUser` (dari kode), `ApplicationReferralController` (admin), dan seeder.

### Wajib di database

Migrasi `2026_12_16_090000_require_referral_for_participants` menambah constraint (K-41):

```sql
CHECK (role = 'admin' OR referral_id IS NOT NULL)
```

- Kolom `users.referral_id` tetap nullable karena akun admin berada di tabel yang sama.
- SQLite (dipakai tes) tidak bisa menambah `CHECK` ke tabel yang sudah ada, jadi di sana aturannya dijaga dua trigger.
- Migrasi **berhenti** jika masih ada akun peserta tanpa referral, dan menyebut jumlahnya. Akun lama harus diisi dulu ([aturan migrasi](../05-deploy.md#migrasi-database)).

## Kode referral

`App\Support\ReferralCode`:

| Aturan | Nilai |
|---|---|
| Karakter | huruf A–Z dan angka 0–9 saja |
| Panjang | 3–20 |
| Penyimpanan | huruf besar, unik |
| Input peserta/admin | spasi dihapus, huruf kecil dijadikan besar, jadi ` budi 01 ` cocok dengan `BUDI01` |

Di form register dan dialog admin, kolom kode tampil huruf besar (CSS) dan dirapikan saat kolom ditinggalkan. Server tetap merapikan ulang.

## Register (`/register`)

Kolom **Kode referral** wajib dan ada setelah konfirmasi kata sandi (K-41). Di bawahnya ada tautan WhatsApp admin untuk calon peserta yang belum punya kode.

| Isian | Hasil |
|---|---|
| Kosong (atau hanya spasi) | **Ditolak.** Pesan: "Kode referral wajib diisi." |
| Kode yang ada dan aktif | Akun dibuat, `referral_id` diisi |
| Kode tidak ada, nonaktif, atau berkarakter selain huruf/angka | **Ditolak.** Pesan: "Kode referral tidak ditemukan atau sudah tidak berlaku. Periksa lagi, atau minta kode ke admin." Isian lain tetap ada, peserta tinggal membetulkan |

Kode tidak ada dan kode nonaktif memakai **satu pesan yang sama**, jadi form tidak membedakan kode yang pernah ada. Menebak kode juga dibatasi rate limit register (5 per menit per IP).

### Tautan referral

- Format yang dibagikan dari halaman admin: `https://pelatihangratis.ptsaitama.com/register?ref=KODE` (K-43), langsung ke halaman daftar. Tautan `/?ref=KODE` ke landing page juga berlaku.
- Middleware `CaptureReferralCode` (grup `web`) menyimpan kode ke session (`referral_code`) jika: request `GET`, ada `?ref=`, pengunjung belum login, dan bentuk kodenya valid. Kode **tidak** dicek ke database di sini.
- Halaman `/register` mengisi kolom kode dari session. Jadi calon peserta boleh membaca landing page dulu, lalu menekan "Daftar", dan kodenya tetap terisi.
- Kode di session dihapus setelah akun berhasil dibuat.
- Kode dari tautan tetap dicek saat tombol "Buat akun" ditekan.

### Kolom terkunci

Kolom kode dikunci (`readonly`) hanya jika URL `/register` yang sedang dibuka membawa `?ref=` berisi kode (K-50). Server menentukannya lewat prop `referralLocked` di `FortifyServiceProvider`.

| URL | Kolom kode |
|---|---|
| `/register?ref=BUDI01` | Terisi `BUDI01`, **terkunci** |
| `/register`, `/register?ref`, `/register?ref=` | Bisa diubah. Kosong, atau terisi kode dari tautan yang dibuka sebelumnya |
| `/?ref=BUDI01`, lalu tombol "Daftar" | Terisi `BUDI01`, bisa diubah (URL-nya menjadi `/register` tanpa `ref`) |
| `/register?ref=<bentuk tidak valid>` | Bisa diubah, supaya kolom wajib ini tidak terkunci dalam keadaan kosong |

- Kode yang tidak ada atau nonaktif tetap terkunci saat halaman dibuka, karena kode tidak dicek ke database di tahap ini. Setelah ditolak, muncul tautan **"Pakai kode lain"** yang membuka `/register` tanpa `ref` tanpa menghapus isian lain.
- Kunci ini hanya di tampilan, bukan pengaman: siapa pun bisa membuka `/register` tanpa `ref` dan mengetik kode lain. Server tetap menerima kode aktif mana pun.

## Formulir peserta (`/form`)

Referral ditampilkan **read-only** (K-36):
- Langkah 1, kotak "Data akun": "Kode referral: DEMOIG (Instagram LPK Saitama)".
- Ringkasan (langkah 4, ruang tunggu): baris "Kode referral".

Data dikirim sebagai `options.referral` (`ApplicationPresenter::options()`), sama dengan yang dipakai dashboard admin. Peserta tidak bisa mengubah referral, termasuk lewat simpan draft (field `referral_id`/`referral_code` di body diabaikan).

Nama referral ikut terlihat oleh peserta, jadi dialog admin memberi catatan "Nama ini juga terlihat oleh peserta yang memakai kodenya."

## Menu Referral admin (`/dashboard/referral`)

| Method | URL | Nama route | Fungsi |
|---|---|---|---|
| GET | `/dashboard/referral` | `dashboard.referrals.index` | Daftar referral + hitungan |
| POST | `/dashboard/referral` | `dashboard.referrals.store` | Tambah |
| PUT | `/dashboard/referral/{id}` | `dashboard.referrals.update` | Ubah nama, kode, aktif |
| DELETE | `/dashboard/referral/{id}` | `dashboard.referrals.destroy` | Hapus (hanya jika belum dipakai) |

Tabel:

| Kolom | Isi |
|---|---|
| Referral | nama + kode |
| Status | Aktif / Nonaktif (ikon + label) |
| Akun | jumlah akun peserta dengan referral ini. Angkanya membuka daftar pendaftar dengan filter `?status=semua&referral={id}`, termasuk yang belum mengirim |
| Kirim formulir | yang sudah menekan Kirim (status selain draft). Angkanya membuka daftar pendaftar dengan filter `?referral={id}` |
| Diterima | status `accepted` |
| Aksi | Salin tautan, Ubah, Hapus |

- Urutan: aktif dulu, lalu nama.
- **Tambah/Ubah** lewat dialog: Nama (3–100 karakter), Kode (unik, tidak peka huruf besar/kecil), Aktif (checkbox, default dicentang). Saat mengubah kode referral yang sudah dipakai, dialog mengingatkan bahwa kode dan tautan lama tidak berlaku lagi. Akun yang sudah tercatat tetap terhubung karena relasinya memakai ID, bukan kode.
- **Nonaktif**: kode ditolak saat register. Akun yang sudah tercatat tidak berubah dan tetap terhitung.
- **Hapus** hanya untuk referral yang tidak dipakai satu akun pun, dengan dialog konfirmasi. Jika masih dipakai, ikon hapusnya abu-abu dan dialognya menjelaskan bahwa pesertanya harus [dihapus](05-dashboard-admin.md#hapus-peserta) atau dipindahkan dulu (K-49), dengan tombol "Lihat pesertanya". Jika dipaksa lewat request, server menolak dengan toast "…masih dipakai N akun, jadi tidak bisa dihapus. Hapus pesertanya dulu, atau nonaktifkan saja." Foreign key `restrictOnDelete` menjadi pengaman terakhir.
- **Salin tautan** menyalin `/register?ref=KODE` ke clipboard dan menampilkan toast berisi tautannya (jika clipboard ditolak browser, tautan tetap terlihat di toast untuk disalin manual).
- Di layar < 1280 px tombol aksi hanya berupa ikon (dengan `aria-label` dan `title`). Di HP kolom Status/Kirim/Diterima disembunyikan dan ringkasannya tampil di bawah nama.

## Ubah referral pendaftar (K-37)

`PATCH /dashboard/pendaftar/{ulid}/referral` dengan body `{ referral_id: number }`:
- Izin: `ApplicationPolicy::changeReferral` (admin saja).
- `referral_id` boleh referral mana pun yang ada, **termasuk yang nonaktif**. Kosong ditolak ("Referral wajib dipilih."), begitu juga ID yang tidak ada ("Referral tidak ditemukan.").
- Yang diubah adalah `users.referral_id` milik pendaftar, jadi hitungan di halaman Referral, filter, export, dan tampilan peserta ikut berubah.
- Toast: "Referral diubah menjadi Budi Santoso (BUDI01)."
- Perubahan **belum dicatat** di riwayat. Yang tersimpan hanya nilai terakhir.

UI-nya panel **Referral** di kolom kanan detail pendaftar (di bawah panel status): tampilan nama + kode, tombol "Ubah" membuka dropdown dan tombol Simpan/Batal.

## Daftar pendaftar & export

- Filter `referral` di daftar pendaftar: semua / ID referral. Nilai lain diabaikan (kembali ke semua). Filter ini ikut dipakai export.
- Kolom "Referral" (kode) di tabel pendaftar pada layar ≥ 1280 px.
- Export Excel: kolom **Kode Referral** (I) dan **Nama Referral** (J), lihat [modul 5](05-dashboard-admin.md#export-excel).

## Tes

`tests/Feature/Auth/RegistrationTest.php`:
- kode kosong/spasi/tidak dikirim ditolak tanpa membuat akun;
- ` budi 01 ` tercatat ke `BUDI01`;
- kode tidak ada, nonaktif, berkarakter aneh, dan terlalu panjang ditolak tanpa membuat akun;
- `referral_id` dari request diabaikan;
- tautan `/?ref=` lalu `/register` mengisi kolom, `/register?ref=` menimpa kode sebelumnya, kode berbentuk tidak valid diabaikan;
- kolom terkunci hanya untuk `/register?ref=KODE`, tidak untuk tanpa query, `?ref`, `?ref=`, spasi, bentuk tidak valid, atau kode yang tersimpan dari tautan sebelumnya;
- kode di session dihapus setelah register, dan user yang sudah login tidak menyimpan kode.

`tests/Feature/Admin/ReferralTest.php`:
- halaman Referral: urutan, tautan, hitungan akun/kirim/diterima per referral;
- tambah (kode dirapikan), checkbox tidak dicentang = nonaktif, validasi (nama kosong, kode kosong, duplikat beda huruf, tanda baca, terlalu pendek);
- ubah nama/kode/aktif, akun tetap terhubung setelah kode diganti;
- hapus referral yang belum dipakai, tolak hapus yang sudah dipakai;
- peserta tidak bisa mengelola referral atau mengubah referral (termasuk miliknya sendiri lewat draft);
- admin mengubah referral pendaftar (ke aktif, nonaktif), kosong dan ID tidak ada ditolak, detail membawa referral + pilihan;
- database menolak peserta tanpa referral (admin boleh), dan migrasi berhenti jika masih ada peserta tanpa referral;
- filter daftar per referral, opsi filter;
- formulir peserta menerima `options.referral`.

`tests/Feature/Admin/ExportTest.php`: kolom kode + nama referral dan filter per referral. `tests/Feature/Admin/AdminAccessTest.php`: `/dashboard/referral` khusus admin. `tests/Feature/DemoSeederTest.php`: 5 referral demo, tidak dobel saat dijalankan ulang.

Uji manual di browser (1024 px, 375 px): tautan `/?ref=demoig` lalu tombol Daftar mengisi `DEMOIG`, kolom terkunci di `/register?ref=KODE` menolak ketikan, kode nonaktif dari tautan memunculkan "Pakai kode lain" yang membuka kuncinya, kode salah memunculkan peringatan tanpa menghapus isian lain, kode huruf kecil diterima, Data akun di formulir menampilkan referral, tambah referral dengan kode duplikat ditolak di dialog, hapus referral, angka "Kirim formulir" membuka daftar terfilter, ubah referral dari detail pendaftar.

## Backlog

- Catat riwayat perubahan referral oleh admin (siapa, kapan, dari → ke).
- Grafik/kartu "Referral teratas" di Ringkasan dashboard.
- Kode QR untuk tautan referral (untuk brosur/pameran).
