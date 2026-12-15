# Riset 03: Keamanan Upload Berkas & UU Pelindungan Data Pribadi

## A. Risiko upload berkas di shared hosting

| Risiko | Penjelasan | Mitigasi yang dipilih |
|---|---|---|
| **Eksekusi kode** | Di cPanel (Apache + PHP), file `.php` atau `.phtml` yang masuk ke folder publik bisa dieksekusi. Ekstensi ganda (`ktp.php.jpg`) dan konfigurasi `.htaccess` juga bisa disalahgunakan | Simpan **di luar document root** (`storage/app/private`), nama file dibuat server (ULID + ekstensi tetap) |
| **Polyglot file** | File yang valid sebagai JPEG sekaligus berisi HTML/JS/PHP | Validasi MIME dari isi (`finfo`) + **encode ulang gambar** (hanya piksel yang dipertahankan) |
| **XSS lewat file** | Browser bisa "menebak" tipe file dan menjalankan HTML di dalamnya | `X-Content-Type-Options: nosniff`, `Content-Type` dari DB, CSP `sandbox` + `default-src 'none'` untuk semua berkas |
| **PDF aktif** | PDF bisa memuat JavaScript, aksi `/Launch`, atau file tersemat | Heuristik penolakan kata kunci + PDF dibuka di viewer browser (pdf.js/Chromium), yang tidak menjalankan aksi berbahaya |
| **Kebocoran metadata** | EXIF foto HP bisa berisi koordinat GPS rumah | Terbuang saat encode ulang |
| **IDOR** (menebak URL berkas orang lain) | `/berkas/123` → `/berkas/124` | ULID + policy per request |
| **Kehabisan disk / DoS** | Upload berulang file besar | Batas 5 MB, rate limit 20/menit, satu file per jenis (upload ulang menimpa), pembersihan file yatim |

Kenapa tidak cukup "cek ekstensi"? Ekstensi dan header `Content-Type` dari browser sepenuhnya dikendalikan pengirim. Satu-satunya sinyal yang dapat dipercaya adalah **isi file**, dan cara paling aman untuk gambar adalah membuat ulang file tersebut.

### Library
- **Intervention Image v4** + driver **GD**. GD hampir selalu tersedia di cPanel, sedangkan Imagick tidak selalu ada. (Riset awal menyebut v3; saat Fase 4 dikerjakan, v4 sudah stabil dan mendukung PHP 8.4.)
- Kompresi di browser: **kode sendiri** (`createImageBitmap` + `<canvas>` → JPEG, `resources/js/lib/documents.ts`), bukan `browser-image-compression` yang tidak diperbarui sejak 2023. Ini murni optimasi, bukan kontrol keamanan (K-25).

## B. UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP)

> Ringkasan untuk kebutuhan desain sistem, **bukan nasihat hukum**. Untuk kepastian, konsultasikan ke legal.

- Disahkan 17 Oktober 2022, berlaku penuh setelah masa transisi 2 tahun (Oktober 2024).
- **Data pribadi umum** di sistem ini: nama, jenis kelamin, kontak, NIK (bagian dari data kependudukan), alamat, tanggal lahir.
- **Data pribadi spesifik** di sistem ini: **data dan informasi kesehatan** (riwayat penyakit, asma/TBC, kondisi fisik). Kategori ini menuntut perlindungan lebih ketat.
- Kewajiban pengendali data yang relevan:
  1. Dasar pemrosesan yang sah. Di sini **persetujuan eksplisit** yang terekam (`consent_at`).
  2. Pemrosesan sesuai tujuan yang disampaikan (seleksi program pelatihan).
  3. Menjaga keamanan dan kerahasiaan (teknis + organisasi).
  4. Memenuhi hak subjek data: akses, pembaruan/koreksi, penghapusan, penarikan persetujuan.
  5. **Memberitahukan kegagalan pelindungan data** secara tertulis kepada subjek data dan lembaga terkait paling lambat **3 × 24 jam**.
  6. Menghapus atau memusnahkan data ketika masa retensi berakhir atau tujuan sudah tercapai.
  7. Pemrosesan berisiko tinggi, termasuk data spesifik, memerlukan **penilaian dampak pelindungan data** (DPIA). Perlu dikonfirmasi ke legal apakah skala program ini termasuk.

### Rekomendasi organisasi (di luar kode)
- Batasi siapa yang memegang akun admin, dan jangan berbagi satu akun ke banyak orang (Q-11).
- Laptop yang dipakai mengunduh export Excel/berkas sebaiknya terenkripsi, dan file export dihapus setelah dipakai.
- Tetapkan masa retensi (Q-08), misalnya data pendaftar yang tidak lolos dihapus X bulan setelah periode seleksi selesai.
- Siapkan kontak untuk permintaan hak subjek data (WA/email LPK) dan cantumkan di kebijakan privasi.
