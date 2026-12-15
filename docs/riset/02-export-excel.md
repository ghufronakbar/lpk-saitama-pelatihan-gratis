# Riset 02: Library Export Excel

**Kebutuhan:** admin mengunduh data pendaftar (± 40 kolom) ke `.xlsx`, sesuai filter, di server cPanel tanpa queue worker.

## Kandidat

| | `maatwebsite/excel` 3.1 | `spatie/simple-excel` | `openspout/openspout` langsung |
|---|---|---|---|
| Dukungan Laravel 13 | **Ya**: constraint Packagist mencakup Laravel ≤ 13.x ([Packagist](https://packagist.org/packages/maatwebsite/excel)) | Belum terverifikasi saat riset ([Packagist](https://packagist.org/packages/spatie/simple-excel)). Cek `composer.json` sebelum memakai | Tidak bergantung Laravel |
| Engine | PhpSpreadsheet | OpenSpout (streaming) | OpenSpout (streaming) |
| Memori | Lebih boros (seluruh sheet di memori) | Sangat hemat (generator) | Sangat hemat |
| Format kolom (teks/tanggal/angka), style header, freeze, autofilter | Lengkap lewat *concerns* (`WithColumnFormatting`, `WithStyles`, `WithEvents`) | Terbatas | Bisa, lebih manual |
| Hyperlink sel | Bisa (`WithEvents` / PhpSpreadsheet) | Terbatas | Bisa |
| Kemudahan kode | Tinggi: kelas `Export` deklaratif | Tinggi untuk file sederhana | Sedang |
| Lisensi | MIT (diminta "postcardware") | MIT | MIT |

## Pertimbangan skala

- Perkiraan jumlah pendaftar: ratusan hingga beberapa ribu.
- PhpSpreadsheet memakai memori kira-kira 1 KB per sel. 5.000 baris × 48 kolom = 240.000 sel, atau sekitar 240 MB di kasus terburuk. Angka ini masih dalam `memory_limit=256M`, tetapi mepet.
- Pada ≤ 3.000 baris (sekitar 120 MB) export sinkron aman dalam `max_execution_time=60`.

### Hasil ukur (Fase 5)

Diukur dengan `ApplicationsExport` versi final (38 kolom, 5 tautan berkas per baris), 5.000 pendaftar, PHP 8.4, Apple M2, SQLite in-memory:

| Versi | Waktu | Tambahan memori | Ukuran file |
|---|---|---|---|
| Gaya diterapkan per sel (garis bawah tiap link + rata atas untuk seluruh rentang) | 15,9 detik | 153 MB | ±1 MB |
| Gaya per rentang + gaya default workbook (versi yang dipakai) | **4,6 detik** | **139 MB** | ±0,9 MB |

- Penyebab lambat bukan auto-size kolom (tanpa auto-size hanya turun ke 15,0 detik), melainkan pengaturan gaya sel satu per satu di PhpSpreadsheet. Pelajaran: atur gaya per rentang atau lewat gaya default, jangan di dalam loop per sel.
- **Diukur ulang setelah Revisi 1** (48 kolom: + nomor BPJS, asal sekolah, dan 4 kolom wilayah per alamat yang dibaca lewat relasi eager load), 5.000 pendaftar, PHP 8.4, Apple M2, SQLite in-memory: **6,1 detik**, tambahan memori puncak **183 MB**, file ±1,1 MB.
- Hosting bersama bisa 2–4× lebih lambat dari laptop pengembang, jadi perkiraan export 5.000 baris di cPanel sekitar 10–20 detik. Masih jauh di bawah `max_execution_time=60`.
- Memori ±183 MB (setelah Revisi 1) ditambah Laravel (±30 MB) masih di bawah `memory_limit=256M`, tetapi sisa ruangnya tinggal ±40 MB. Batas `ApplicationsExport::MAX_ROWS` tetap 5.000. Di atasnya admin diminta mempersempit rentang tanggal. **Jika kolom bertambah lagi**, ukur ulang dan turunkan `MAX_ROWS` (misalnya ke 4.000), atau naikkan `memory_limit` ke 384M/512M di MultiPHP INI Editor.

## Keputusan

**`maatwebsite/excel` 3.1** (K-14), dengan alasan:
1. Dukungan Laravel 13 sudah terverifikasi.
2. Format sel penting untuk data ini (lihat jebakan di bawah), dan dukungannya paling lengkap.
3. Kode export rapi dan mudah dirawat.

**Rencana cadangan:** jika data melebihi sekitar 5.000 baris atau export mulai timeout, ganti ke OpenSpout streaming (khusus untuk export besar), atau wajibkan filter rentang tanggal.

## Jebakan data Indonesia di Excel

| Masalah | Contoh | Penanganan |
|---|---|---|
| NIK berubah jadi notasi ilmiah dan **kehilangan digit** (Excel hanya presisi 15 digit) | `3271234567890001` → `3,27123E+15` → `3271234567890000` | Tulis sel sebagai **string eksplisit** (`DataType::TYPE_STRING`) + format `@` |
| Angka 0 di depan nomor HP hilang | `081234567890` → `81234567890` | Sama: tulis sebagai string + format `@` |
| Formula injection | Nama `=HYPERLINK("http://jahat")` | Prefiks `'` untuk nilai yang diawali `=`, `+`, `-`, `@` |
| Tanggal terbaca sebagai teks | `"2001-05-17"` | Konversi ke serial date Excel + format `dd/mm/yyyy` |
| Desimal Indonesia memakai koma | `1,5` vs `1.5` | Simpan sebagai angka (bukan string). Excel menampilkan sesuai locale pengguna |
