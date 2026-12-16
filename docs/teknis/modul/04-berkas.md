# Modul 4: Upload & Penyajian Berkas

**Status:** selesai di Fase 4. Kode utama: `app/Services/DocumentStorage.php`, `app/Http/Controllers/Participant/DocumentController.php`, `resources/js/lib/documents.ts`, `resources/js/components/form/document-uploader.tsx`.

## Jenis berkas (semua wajib, K-04)

| `type` | Label | Petunjuk untuk peserta |
|---|---|---|
| `ktp` | KTP | Foto KTP asli, seluruh sisi terlihat, tidak silau |
| `kk` | Kartu Keluarga | Seluruh halaman KK terbaca, termasuk namamu |
| `akta` | Akta Kelahiran | Halaman yang memuat nama dan tanggal lahir |
| `bpjs` | Kartu BPJS Kesehatan | Kartu fisik atau tangkapan layar aplikasi Mobile JKN |
| `ijazah` | Ijazah Pendidikan Terakhir | Sesuai pendidikan terakhir yang dipilih di langkah 1 |

Format: **JPG, JPEG, PNG, PDF** (K-05). Ukuran maks. **5 MB** per file di server (K-06).

### Nomor kartu BPJS Kesehatan (Revisi 1, K-31)

Kartu BPJS punya isian tambahan di dalam kartunya: **Nomor kartu BPJS Kesehatan** (`applications.bpjs_number`). Isian ini adalah bagian dari data formulir, bukan berkas, jadi ikut autosave (`PATCH /form/draft`) dan divalidasi saat "Lanjut" di langkah 3 dan saat "Kirim" (wajib, tepat 13 digit). Komponen `DocumentUploader` menerima `children` untuk menaruh isian seperti ini di dalam kartu upload.

## Alur upload

```mermaid
flowchart TD
    A[Peserta pilih/foto berkas] --> B{Tipe file?}
    B -- gambar --> C[Kompres di browser<br/>sisi terpanjang ≤ 2000 px, JPEG q≈0,82]
    B -- PDF --> D[Kirim apa adanya]
    B -- lainnya --> X[Tolak di browser:<br/>"Format harus JPG, PNG, atau PDF"]
    C --> E[POST /form/berkas/&#123;type&#125;<br/>dengan progress bar]
    D --> E
    E --> F{Server: status draft & policy OK?}
    F -- tidak --> R1[403]
    F -- ya --> G{Validasi: ekstensi + MIME dari isi file + ≤ 5 MB}
    G -- gagal --> R2[422 + pesan Indonesia]
    G -- lolos --> H{Gambar?}
    H -- ya --> I[Decode & encode ulang dengan Intervention Image v4 + GD<br/>→ JPEG q82, buang EXIF, resize ≤ 2000 px]
    H -- PDF --> J[Cek header %PDF- dan tolak jika ada<br/>/JavaScript, /JS, /Launch, /EmbeddedFile, /RichMedia]
    I --> K[Simpan: berkas/&#123;ulid&#125;/&#123;type&#125;-&#123;ulid&#125;.jpg]
    J --> K
    K --> L[Upsert application_documents<br/>hapus file lama jika ada]
    L --> M[200 JSON: slot berkas + URL pratinjau]
```

## Sanitasi & keamanan

| Ancaman | Penanganan |
|---|---|
| File berbahaya yang berpura-pura gambar (polyglot, PHP di dalam JPG) | MIME dicek dari **isi** file (`finfo`) dan dicocokkan dengan ekstensi. Gambar **di-decode lalu di-encode ulang**, sehingga hanya data piksel yang tersisa |
| Eksekusi file di server | File disimpan di `storage/app/private`, **di luar** document root. Nama file diacak (ULID). Ekstensi dipaksa `.jpg`/`.pdf` |
| Metadata pribadi (lokasi GPS di EXIF) | Terbuang saat encode ulang. Orientasi EXIF diterapkan dulu ke piksel, jadi foto tidak terbalik |
| PDF berisi skrip | Heuristik (`DocumentStorage::containsActiveContent`): tolak PDF yang mengandung nama `/JavaScript`, `/JS`, `/Launch`, `/EmbeddedFile(s)`, atau `/RichMedia`. Nama yang disamarkan dengan escape heksadesimal (`/J#61vaScript`) didekode dulu, dan stream terkompresi (Flate, termasuk object stream PDF 1.5+) ikut diperiksa dengan batas dekompresi 30 MB. `/OpenAction` saja tidak ditolak karena sering dipakai untuk mengatur zoom. Saat disajikan, semua berkas diberi header `Content-Security-Policy: sandbox; default-src 'none'; …` |
| Akses berkas orang lain | Semua akses lewat controller + `ApplicationPolicy`. Rute peserta (`/form/berkas/{type}`) **tidak menerima ID pendaftaran**, jadi selalu memakai milik user yang login. Admin memakai rute dashboard (Fase 5). Disk `local` diset `serve => false`, jadi tidak ada URL statis/bertanda tangan bawaan Laravel |
| Path traversal | `type` divalidasi terhadap enum `DocumentType` (route binding, nilai lain menjadi 404). Path dibuat sepenuhnya oleh server |
| Banjir upload | Rate limiter `uploads`: 20 upload/hapus per menit per user. Ukuran dibatasi juga di PHP (`upload_max_filesize`) |
| Zip bomb / gambar raksasa | Dimensi gambar dicek dengan `getimagesize` sebelum decode (maks. 10.000 px per sisi dan 40 megapiksel). `memory_limit` 256M |

## Endpoint (peserta)

| Method & rute | Tugas | Respons |
|---|---|---|
| `POST /form/berkas/{type}` | Upload atau ganti (field `file`) | `200 {document: slot}`, `422 {errors.file}`, `403` jika sudah dikirim, `429` jika melewati batas |
| `DELETE /form/berkas/{type}` | Hapus | `200 {document: slot kosong}`, `404` jika belum ada, `403` jika sudah dikirim |
| `GET /form/berkas/{type}` | Pratinjau (`inline`) atau unduh (`?download=1`, nama `KTP.jpg`) | File, atau `404` |

Upload dan hapus mengunci baris `applications` (`lockForUpdate`), sama seperti `POST /form/kirim`. Jadi upload yang bersamaan dengan klik "Kirim" tidak bisa lolos setelah status berubah.

- File baru ditulis dulu ke disk. Jika transaksi database gagal, file baru dihapus.
- File lama baru dihapus setelah transaksi berhasil.
- Setiap upload/hapus juga memperbarui `applications.updated_at`.

`original_name` hanya untuk tampilan. Karakter selain huruf, angka, spasi, dan `._()-` diganti, panjangnya dibatasi 80, dan ekstensinya mengikuti file yang benar-benar disimpan (foto PNG menjadi `.jpg`).

## Penyajian berkas

- `GET /form/berkas/{type}` (peserta) dan `GET /dashboard/pendaftar/{application}/berkas/{type}` (admin, Fase 5) memakai `DocumentStorage::response()` (`Storage::disk('local')->response(...)`) dengan header berikut:
  - `Content-Type` dari DB, `X-Content-Type-Options: nosniff`
  - `Content-Disposition: inline` untuk pratinjau, `attachment` jika `?download=1`
  - `Cache-Control: private, no-store`
  - `Content-Security-Policy: sandbox; default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; object-src 'self'`. Viewer PDF Chromium tetap menampilkan PDF dengan header ini (diuji di Fase 4). Firefox dan Safari dicek di Fase 6.
- URL pratinjau di props memakai `?v={timestamp}` supaya thumbnail berganti setelah berkas diganti.
- Pratinjau di UI: gambar memakai `<img>` (thumbnail di langkah 3, langkah 4, dan ruang tunggu), sedangkan PDF dibuka di tab baru.
- Nama file saat diunduh admin: `{NAMA}-{TYPE}.{ext}`, misalnya `BUDI-SANTOSO-KTP.jpg`, supaya rapi saat disimpan.

## UI `DocumentUploader`

- Kartu per berkas berisi label, petunjuk singkat, dan area tap besar "Ambil foto / pilih file" (JPG, PNG, atau PDF · maks. 5 MB).
- Atribut `accept="image/jpeg,image/png,application/pdf"` tanpa `capture`, jadi di HP browser menawarkan kamera atau galeri. iPhone otomatis mengubah foto HEIC menjadi JPEG karena HEIC tidak ada di `accept`.
- Kompresi di browser memakai kode sendiri (`lib/documents.ts`, K-25):
  - `createImageBitmap` (orientasi EXIF dipakai) → canvas berlatar putih → JPEG 0,82, sisi terpanjang 2000 px.
  - Jika gagal, file asli yang dikirim.
  - Uji di browser: PNG 9 MB berukuran 4000 px menjadi ±200 KB.
- Pemeriksaan di browser (hanya untuk kenyamanan): format, dan ukuran > 5 MB setelah kompresi.
- Upload memakai `XMLHttpRequest` (fetch belum punya progress upload) dengan header `X-XSRF-TOKEN`.
- Status kartu:
  - kosong
  - "Menyiapkan foto…" (kompresi)
  - "Mengunggah… n%" dengan progress bar dan tombol **Batal**
  - tersimpan: thumbnail, nama, ukuran, **Lihat**, **Ganti**, **Hapus** (konfirmasi dua langkah)
  - gagal: pesan dari server. Tombol **Coba lagi** hanya muncul untuk gangguan jaringan/server, bukan untuk file yang ditolak
- Upload langsung terjadi saat file dipilih (bukan saat "Lanjut"). Ini bagian dari syarat "refresh tidak mengulang".
- Respons 403 (sudah dikirim dari perangkat lain) memuat ulang halaman ke ruang tunggu. Setelah dikirim, berkas hanya tampil di ringkasan read-only.

## Konfigurasi server terkait

| Setting PHP (MultiPHP INI Editor) | Nilai |
|---|---|
| `upload_max_filesize` | `10M` |
| `post_max_size` | `12M` |
| `memory_limit` | `256M` |
| `max_execution_time` | `60` |

Limit aplikasi (5 MB) sengaja lebih kecil dari limit PHP (10 MB). Dengan begitu, file yang terlalu besar ditolak oleh Laravel dengan pesan yang ramah, bukan error mentah dari PHP.

Ekstensi PHP yang dibutuhkan: `gd` (dengan dukungan JPEG dan PNG), `fileinfo`, dan `zlib` (untuk memeriksa stream PDF terkompresi).

## Pembersihan

Perintah terjadwal `app:prune-orphan-documents` (harian pukul 02:00, dipanggil langsung oleh cron cPanel) menghapus file di `storage/app/private/berkas` yang tidak tercatat di `application_documents`, lalu menghapus folder yang kosong. File seperti ini muncul jika proses gagal di tengah jalan, atau jika file gagal terhapus saat pesertanya dihapus. Hapus peserta dari dashboard langsung menghapus folder berkasnya ([modul 5](05-dashboard-admin.md#hapus-peserta)).

- File yang lebih muda dari 60 menit dilewati, supaya upload yang sedang berjalan tidak ikut terhapus (`--min-age=N` untuk mengubah).
- `--dry-run` hanya menampilkan daftar file tanpa menghapus.

## Tes

Semua tes di bawah sudah ada dan hijau (`tests/Feature/Form/DocumentTest.php`, `tests/Feature/PruneOrphanDocumentsTest.php`). File uji dibuat sebagai `UploadedFile` asli sehingga MIME dideteksi dari isi, sama seperti di production.

- Upload JPG, PNG, dan PDF valid berhasil. Gambar tersimpan sebagai JPEG baru tanpa EXIF dan tanpa isi sisipan (komentar berisi `<?php`), dan diperkecil ke maksimal 2000 px.
- File `.php` yang diganti nama menjadi `.jpg` ditolak.
- PDF dengan `/JavaScript`, escape heksadesimal, `/Launch`, `/EmbeddedFiles`, atau skrip di stream terkompresi ditolak.
- File 6 MB ditolak dengan pesan berbahasa Indonesia. Gambar beresolusi raksasa ditolak sebelum di-decode.
- Upload ulang mengganti file dan file lama terhapus dari disk. Hapus menghapus data dan file.
- Jenis berkas tidak dikenal menghasilkan 404.
- Header aman (`nosniff`, `no-store`, CSP `sandbox`, `inline`/`attachment`).
- Peserta lain tidak bisa membuka berkas (404), admin diarahkan ke dashboard, tamu ke login.
- Upload dan hapus setelah status `submitted` ditolak (403).
- Batas 20 upload per menit.
- Perintah prune hanya menghapus file yatim yang sudah lama, dan `--dry-run` tidak menghapus apa pun.
