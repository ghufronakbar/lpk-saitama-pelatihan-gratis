# Modul 3: Formulir Pendaftaran (`/form`)

## Ringkasan

Formulir terdiri dari 4 langkah dengan stepper di atas:

1. **Data Pribadi**
2. **Fisik**
3. **Berkas** (detail upload di [04-berkas.md](04-berkas.md))
4. **Periksa & Kirim**

Setelah dikirim, `/form` menampilkan **Ruang Tunggu**.

Syarat utama dari Overview:
- Refresh halaman **tidak** membuat isian hilang atau kembali ke awal.
- Login di perangkat lain melanjutkan dari posisi terakhir.
- Setelah dikirim, data tidak bisa diedit (K-09).

## Langkah 1: Data Pribadi

| Field | Input | Validasi ketat (saat "Lanjut") | Catatan |
|---|---|---|---|
| Nama lengkap | teks, **read-only** | — | Dari `users.name` |
| Nomor WhatsApp | teks, **read-only** | — | Dari `users.phone` |
| Email | teks, **read-only** | — | Dari `users.email` |
| NIK | teks numerik (`inputmode="numeric"`) | wajib, tepat 16 digit, unique | Peringatan lunak jika tidak cocok dengan tanggal lahir/jenis kelamin (K-18) |
| Tempat lahir | teks | wajib, maks. 100 | Trim, spasi ganda jadi satu |
| Tanggal lahir | date picker (format tampil `DD/MM/YYYY`) | wajib, tanggal valid, sebelum hari ini | Usia ditampilkan di samping field. Batas usia menunggu Q-01 |
| Alamat sesuai KTP | textarea | wajib, 10–500 karakter | — |
| Alamat domisili | checkbox "Sama dengan alamat KTP" + textarea | wajib jika checkbox tidak dicentang | Jika dicentang, nilainya disalin dari alamat KTP saat kirim |
| Jenis kelamin | radio (Laki-laki / Perempuan) | wajib | — |
| Pendidikan terakhir | select | wajib, salah satu enum `Education` | SD/MI, SMP/MTs, SMA/MA, SMK, D1, D2, D3, D4, S1, S2 (K-07) |

Di atas field read-only ada info kecil: "Data akun tidak bisa diubah. Jika ada yang salah, hubungi admin."

## Langkah 2: Fisik

| Field | Input | Validasi ketat |
|---|---|---|
| Tinggi badan (cm) | angka | wajib, bilangan bulat 100–220 |
| Berat badan (kg) | angka | wajib, 30–150, maks. 1 desimal |
| Bekas luka, tato, atau tindik? | Ya/Tidak + keterangan jika Ya | wajib. **Keterangan wajib** jika Ya (maks. 255) |
| Keloid? | Ya/Tidak (+ keterangan opsional) | wajib |
| Skoliosis, kaki X, atau kaki O? | Ya/Tidak + keterangan jika Ya | wajib. **Keterangan wajib** jika Ya |
| Riwayat patah tulang? | Ya/Tidak (+ keterangan opsional) | wajib |
| Kondisi mata | Toggle "Memakai kacamata/lensa atau punya kelainan mata?". Jika Ya, muncul 3 angka: **Minus**, **Silinder**, **Plus** | Masing-masing 0–20, kelipatan 0,25. Jika toggle Ya, minimal satu nilai > 0 |
| Penyakit berat/menular? | Ya/Tidak (+ keterangan opsional) | wajib |
| Riwayat asma/TBC? | Ya/Tidak (+ keterangan opsional) | wajib |

Ya/Tidak memakai **segmented button** besar (bukan checkbox), supaya jawaban "Tidak" tercatat eksplisit dan tidak tertukar dengan "belum diisi". Ini sesuai maksud Overview "buat 1 check saja": satu pertanyaan per kelompok kondisi.

## Langkah 3: Berkas

Lima slot upload (KTP, KK, Akta Kelahiran, BPJS, Ijazah). Tombol "Lanjut" aktif hanya jika kelima berkas sudah ada. Detail di [04-berkas.md](04-berkas.md).

## Langkah 4: Periksa & Kirim

- Menampilkan **seluruh** isian langkah 1–3 dalam bentuk ringkasan read-only, dikelompokkan per langkah, dengan thumbnail berkas (PDF ditampilkan sebagai ikon + nama file).
- Tiap kelompok punya tombol **"Ubah"** yang kembali ke langkah terkait.
- Peringatan lunak (misalnya NIK tidak cocok dengan tanggal lahir) ditampilkan di sini dengan warna kuning.
- Dua checkbox wajib:
  1. "Saya menyatakan data dan berkas yang saya isi **benar** dan dapat dipertanggungjawabkan."
  2. "Saya **menyetujui** data pribadi saya diproses oleh LPK Saitama untuk keperluan seleksi program ini sesuai [Kebijakan Privasi]." (persetujuan UU PDP)
- Tombol **"Kirim Pendaftaran"** membuka dialog konfirmasi: "Setelah dikirim, data tidak bisa diubah lagi. Lanjutkan?"
- Server (`POST /form/kirim`):
  1. Kunci baris (`lockForUpdate`) untuk mencegah klik ganda.
  2. Validasi ketat langkah 1 + 2, pastikan 5 berkas ada.
  3. Jika gagal, kembalikan error dan arahkan ke langkah pertama yang bermasalah.
  4. Jika lolos: `status = submitted`, isi `submitted_at`, `consent_at`, `status_changed_at`, lalu tulis `application_status_logs`.

## Ruang Tunggu (setelah kirim)

`/form` merender komponen `WaitingRoom`, bukan stepper:

- Ilustrasi + judul sesuai status:
  - `submitted`: "Pendaftaran kamu sudah kami terima. Tim kami sedang memeriksa data dan berkasmu."
  - `in_review`: "Pendaftaran kamu sedang diproses."
  - `accepted`: "Selamat! Kamu dinyatakan diterima. Tim kami akan menghubungimu lewat WhatsApp."
  - `rejected`: "Mohon maaf, pendaftaran kamu belum dapat kami terima." (bahasa halus, tanpa alasan, karena alasan tidak disimpan di K-08)
- Tanggal kirim dan nomor pendaftaran (ULID dipendekkan, misalnya `PG-01JF3K`).
- Tombol "Lihat data yang dikirim": ringkasan read-only yang sama dengan langkah 4.
- Tombol WhatsApp admin (Q-05).
- Semua endpoint ubah data mengembalikan 403 jika status bukan `draft` (policy `ApplicationPolicy::update`).

## Autosave & melanjutkan

### Mekanisme

```mermaid
sequenceDiagram
    participant U as Input field
    participant H as useAutosave (React)
    participant LS as localStorage
    participant S as Server

    U->>H: perubahan nilai
    H->>LS: simpan "pending" {field: nilai, ts}
    H->>H: debounce 1000 ms
    H->>S: PATCH /form/draft {field yang berubah}
    alt sukses
        S-->>H: 200 {saved_at}
        H->>LS: hapus pending
        H-->>U: indikator "Tersimpan · 10:32"
    else gagal/offline
        H-->>U: indikator "Belum tersimpan, mencoba lagi…"
        H->>H: retry (backoff 2s, 5s, 10s, lalu saat event 'online')
    end
```

- **Server adalah sumber kebenaran.** Saat `/form` dibuka, controller mengirim props `application` (semua field draft), `documents`, dan `current_step`.
- **`localStorage` hanya penampung sementara** untuk perubahan yang belum terkirim, dengan kunci per user `pg:draft:{user_id}`. Saat halaman dibuka, jika ada data pending yang lebih baru dari `updated_at` server, data itu dikirim ulang lalu dihapus dari localStorage.
- `PATCH /form/draft` memakai **validasi longgar**: setiap field `sometimes|nullable` + tipe/panjang (misalnya NIK hanya digit dan maks. 16, tinggi bilangan bulat). Nilai yang tidak valid secara tipe ditolak per field. Field lain tetap tersimpan.
- Autosave juga terjadi saat klik "Lanjut", "Kembali", saat tab ditutup (`visibilitychange` → `navigator.sendBeacon`), dan saat pindah langkah.
- `current_step` diperbarui ketika validasi ketat sebuah langkah lolos. Saat membuka `/form`, peserta langsung masuk ke `current_step`. Peserta boleh klik langkah sebelumnya di stepper, tetapi tidak bisa melompat melewati langkah yang belum lolos.

### Dua perangkat bersamaan

Strategi: **last write wins per field**. Karena autosave hanya mengirim field yang berubah, konflik nyata jarang terjadi. Saat tab kembali aktif (`visibilitychange` → visible), draft dimuat ulang dari server (`router.reload({ only: ['application','documents'] })`) supaya tampilan sinkron.

## Komponen frontend

| Komponen | Tugas |
|---|---|
| `pages/form/index.tsx` | Memilih `Stepper` atau `WaitingRoom` berdasarkan status |
| `Stepper` | Indikator 4 langkah, navigasi, aman di layar 360 px |
| `StepPersonal`, `StepPhysical`, `StepDocuments`, `StepReview` | Isi tiap langkah |
| `YesNoField` | Segmented Ya/Tidak + slot keterangan kondisional |
| `EyeField` | Toggle + 3 input angka step 0,25 |
| `AutosaveIndicator` | "Menyimpan…", "Tersimpan · jam", "Belum tersimpan" |
| `hooks/useAutosave.ts` | Debounce, antrean pending, retry, localStorage |

Form state memakai `useForm` dari Inertia untuk submit per langkah. Autosave memakai `fetch`/axios biasa dengan header XSRF, supaya tidak memicu navigasi Inertia.

## Aksesibilitas & UX

- Setiap field punya `<label>` dan pesan error di bawah field (bahasa Indonesia, spesifik, misalnya "NIK harus 16 digit angka").
- Saat "Lanjut" gagal, fokus pindah ke field error pertama dan halaman scroll ke sana.
- Input angka memakai `inputmode` yang sesuai, supaya keyboard numerik muncul di HP.
- Tombol utama berukuran minimal tinggi 44 px dan menempel di bawah layar pada mobile.

## Tes yang wajib ada

- Autosave menyimpan sebagian field. Refresh halaman mengembalikan nilai dan langkah yang sama.
- Login dari "perangkat lain" (session baru) melihat draft yang sama.
- "Lanjut" di langkah 1 dengan NIK 15 digit ditolak. Dengan 16 digit diterima dan `current_step` menjadi 2.
- Keterangan luka/tato wajib jika Ya, dan boleh kosong jika Tidak.
- Kirim tanpa 5 berkas ditolak. Kirim lengkap mengubah status menjadi `submitted` dan menulis log.
- Setelah kirim, `PATCH /form/draft`, upload berkas, dan `POST /form/kirim` mengembalikan 403.
- Kirim dua kali bersamaan hanya menghasilkan satu log.
