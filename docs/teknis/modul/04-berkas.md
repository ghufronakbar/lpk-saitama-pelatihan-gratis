# Modul 4: Upload & Penyajian Berkas

## Jenis berkas (semua wajib, K-04)

| `type` | Label | Petunjuk untuk peserta |
|---|---|---|
| `ktp` | KTP | Foto KTP asli, seluruh sisi terlihat, tidak silau |
| `kk` | Kartu Keluarga | Seluruh halaman KK terbaca |
| `akta` | Akta Kelahiran | — |
| `bpjs` | Kartu BPJS Kesehatan | Kartu fisik atau tangkapan layar Mobile JKN |
| `ijazah` | Ijazah Pendidikan Terakhir | Sesuai pendidikan terakhir yang dipilih di langkah 1 |

Format: **JPG, JPEG, PNG, PDF** (K-05). Ukuran maks. **5 MB** per file di server (K-06).

## Alur upload

```mermaid
flowchart TD
    A[Peserta pilih/foto berkas] --> B{Tipe file?}
    B -- gambar --> C[Kompres di browser<br/>sisi terpanjang ≤ 2000 px, JPEG q≈0,8]
    B -- PDF --> D[Kirim apa adanya]
    B -- lainnya --> X[Tolak di browser:<br/>"Format harus JPG, PNG, atau PDF"]
    C --> E[POST /form/berkas/&#123;type&#125;<br/>dengan progress bar]
    D --> E
    E --> F{Server: status draft & policy OK?}
    F -- tidak --> R1[403]
    F -- ya --> G{Validasi: ekstensi + MIME dari isi file + ≤ 5 MB}
    G -- gagal --> R2[422 + pesan Indonesia]
    G -- lolos --> H{Gambar?}
    H -- ya --> I[Decode & encode ulang dengan Intervention Image<br/>→ JPEG, buang EXIF, resize ≤ 2000 px]
    H -- PDF --> J[Cek header %PDF- dan tolak jika ada<br/>/JavaScript, /JS, /Launch, /EmbeddedFile]
    I --> K[Simpan: berkas/&#123;ulid&#125;/&#123;type&#125;-&#123;ulid&#125;.jpg]
    J --> K
    K --> L[Upsert application_documents<br/>hapus file lama jika ada]
    L --> M[200: metadata + URL pratinjau]
```

## Sanitasi & keamanan

| Ancaman | Penanganan |
|---|---|
| File berbahaya yang berpura-pura gambar (polyglot, PHP di dalam JPG) | MIME dicek dari **isi** file (`finfo`) dan dicocokkan dengan ekstensi. Gambar **di-decode lalu di-encode ulang**, sehingga hanya data piksel yang tersisa |
| Eksekusi file di server | File disimpan di `storage/app/private`, **di luar** document root. Nama file diacak (ULID). Ekstensi dipaksa `.jpg`/`.pdf` |
| Metadata pribadi (lokasi GPS di EXIF) | Terbuang saat encode ulang |
| PDF berisi skrip | Heuristik: tolak PDF yang mengandung `/JavaScript`, `/JS`, `/Launch`, `/EmbeddedFile`, `/OpenAction` + `/JS`. Saat disajikan, PDF diberi header `Content-Security-Policy: sandbox` |
| Akses berkas orang lain | Semua akses lewat controller + policy: peserta hanya untuk aplikasinya sendiri, admin untuk semua. Tidak ada URL statis |
| Path traversal | `type` divalidasi terhadap enum `DocumentType`. Path dibuat sepenuhnya oleh server |
| Banjir upload | Rate limit 20 upload per menit per user. Ukuran dibatasi juga di PHP (`upload_max_filesize`) |
| Zip bomb / gambar raksasa | Dimensi gambar dicek sebelum decode penuh (maks. 10.000 × 10.000 px). `memory_limit` 256M |

## Penyajian berkas

- `GET /form/berkas/{type}` (peserta) dan `GET /dashboard/pendaftar/{application}/berkas/{type}` (admin) memakai `Storage::disk('local')->response(...)` dengan header berikut:
  - `Content-Type` dari DB, `X-Content-Type-Options: nosniff`
  - `Content-Disposition: inline` untuk pratinjau, `attachment` jika `?download=1`
  - `Cache-Control: private, no-store`
- Pratinjau di UI: gambar memakai `<img>` dan PDF dibuka di tab baru.
- Nama file saat diunduh admin: `{NAMA}-{TYPE}.{ext}`, misalnya `BUDI-SANTOSO-KTP.jpg`, supaya rapi saat disimpan.

## UI `DocumentUploader`

- Kartu per berkas berisi label, petunjuk singkat, dan area tap besar "Ambil foto / Pilih file".
- Atribut `accept="image/jpeg,image/png,application/pdf"`. Di HP, browser menawarkan kamera atau galeri.
- Status kartu: kosong, mengompres, mengunggah (progress %), tersimpan (thumbnail + "Ganti" + "Hapus"), atau gagal (pesan + "Coba lagi").
- Upload langsung terjadi saat file dipilih (bukan saat "Lanjut"). Ini bagian dari syarat "refresh tidak mengulang".
- Setelah kirim (status ≠ draft), kartu menjadi read-only.

## Konfigurasi server terkait

| Setting PHP (MultiPHP INI Editor) | Nilai |
|---|---|
| `upload_max_filesize` | `10M` |
| `post_max_size` | `12M` |
| `memory_limit` | `256M` |
| `max_execution_time` | `60` |

Limit aplikasi (5 MB) sengaja lebih kecil dari limit PHP (10 MB). Dengan begitu, file yang terlalu besar ditolak oleh Laravel dengan pesan yang ramah, bukan error mentah dari PHP.

## Pembersihan

Perintah terjadwal `app:prune-orphan-documents` (harian, via `schedule:run`) menghapus file di `storage/app/private/berkas` yang tidak tercatat di `application_documents`. File seperti ini bisa muncul jika proses gagal di tengah jalan.

## Tes yang wajib ada

- Upload JPG, PNG, dan PDF valid berhasil. File gambar tersimpan sebagai JPEG tanpa EXIF.
- File `.php` yang diganti nama menjadi `.jpg` ditolak.
- PDF dengan `/JavaScript` ditolak.
- File 6 MB ditolak dengan pesan berbahasa Indonesia.
- Peserta A tidak bisa membuka berkas peserta B (403).
- Upload ulang mengganti file dan file lama terhapus dari disk.
- Upload setelah status `submitted` ditolak (403).
