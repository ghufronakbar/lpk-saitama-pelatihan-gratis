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
- PhpSpreadsheet memakai memori kira-kira 1 KB per sel. 5.000 baris × 40 kolom = 200.000 sel, atau sekitar 200 MB di kasus terburuk. Angka ini masih dalam `memory_limit=256M`, tetapi mepet.
- Pada ≤ 3.000 baris (sekitar 120 MB) export sinkron aman dalam `max_execution_time=60`.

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
