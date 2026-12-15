# Riset 06: Data Wilayah untuk Alamat (Laravolt Indonesia)

Kebutuhan dari Revisi 1: alamat KTP dan domisili diisi lewat dropdown **Provinsi → Kabupaten/Kota → Kecamatan → Desa/Kelurahan**, ditambah RT, RW, dan detail alamat. Pemilik project meminta Laravolt dicek lebih dulu. Keputusan yang diambil: K-29 dan K-33 di [00-keputusan](../00-keputusan.md).

## 1. Paket `laravolt/indonesia`

| Hal | Isi |
|---|---|
| Versi | **v0.46** (rilis 7 November 2026). Butuh Laravel 12.68+ atau 13.29+, dan project ini memakai Laravel 13.46 |
| Lisensi | MIT |
| Sumber data | Kepmendagri No. 300.2.2-2138 Tahun 2025, dicek silang dengan [cahyadsn/wilayah](https://github.com/cahyadsn/wilayah) (menurut README paket) |
| Jumlah | 38 provinsi, 514 kabupaten/kota, 7.285 kecamatan, 83.762 desa/kelurahan |
| Tabel | `indonesia_provinces`, `indonesia_cities`, `indonesia_districts`, `indonesia_villages`. Masing-masing berisi `code`, kode induk, `name`, `meta` |
| Ukuran di MySQL | ±20 MB (data + indeks) |
| Seeder | `php artisan laravolt:indonesia:seed` membaca CSV di dalam paket dan menjalankan **upsert per kode**, jadi aman dijalankan ulang. Di laptop pengembang selesai ±7 detik |

### Struktur kode

Kode anak selalu diawali kode induknya, sehingga tingkat wilayah bisa ditebak dari panjangnya.

| Tingkat | Panjang | Contoh |
|---|---|---|
| Provinsi | 2 | `33` Jawa Tengah |
| Kabupaten/Kota | 4 | `3308` Kabupaten Magelang |
| Kecamatan | 6 | `330810` Mertoyudan |
| Desa/Kelurahan | 10 | `3308101009` Sumberrejo |

Kolom kode kecamatan di tabel Laravolt bertipe `char(7)`, jadi validasi kita menerima 6–7 digit. Isi data saat ini selalu 6 digit.

### Ukuran daftar

Daftar terpanjang yang pernah dikirim ke browser cukup kecil, sehingga semuanya bisa dimuat sekaligus tanpa paginasi.

| Daftar | Jumlah terbanyak | Contoh ukuran JSON |
|---|---|---|
| Provinsi | 38 | 1,4 KB |
| Kab/kota dalam 1 provinsi | 38 (Jawa Timur) | 1,6 KB |
| Kecamatan dalam 1 kab/kota | 51 | — |
| Desa dalam 1 kecamatan | 108 | — |

## 2. Alternatif yang dipertimbangkan

| Pilihan | Kelebihan | Kekurangan | Hasil |
|---|---|---|---|
| **Laravolt Indonesia** | Data resmi terbaru, migrasi + seeder siap pakai, upsert aman diulang, MIT | Menambah ±20 MB tabel di database. Mendaftarkan macro `whereLike` global (lihat jebakan) | **Dipakai** |
| API wilayah publik pihak ketiga | Tidak perlu tabel sendiri | Formulir ikut mati jika API itu lambat atau tutup. Tidak ada jaminan layanan. Validasi di server tetap butuh data lokal | Ditolak |
| File JSON statis di frontend | Tanpa request ke server | 83 ribu desa terlalu berat untuk HP kelas bawah. Server tetap butuh data untuk validasi | Ditolak |
| Teks bebas seperti sebelumnya | Paling sederhana | Ejaan nama daerah berantakan, sebaran pendaftar tidak bisa dihitung. Tidak sesuai permintaan revisi | Ditolak |

## 3. Cara pakai di project ini

- **Yang disimpan: kode, bukan nama.** Tabel `applications` punya `{ktp,domicile}_{province,city,district,village}_code`, `_rt`, `_rw`, dan `_address` (detail: jalan, dusun, nomor rumah). Nama dibaca lewat relasi saat ditampilkan, jadi jika nama wilayah dikoreksi di data resmi, tampilan ikut benar.
- **Endpoint** `GET /form/wilayah/{kode?}` (`form.regions`, hanya peserta yang login, throttle 120/menit). Tanpa kode, isinya daftar provinsi. Dengan kode 2/4/6 digit, isinya daftar anaknya. Kode dengan panjang lain menghasilkan 404.
- **Cache dua lapis.** Di server memakai `Cache::remember` 24 jam (`wilayah:v1:{kode}`), dan di browser `Cache-Control: private, max-age=86400` ditambah cache `Map` di `resources/js/lib/regions.ts`. Membuka dropdown yang sama dua kali tidak memicu request baru.
- **Format nama.** Data Laravolt ditulis kapital semua ("KABUPATEN MAGELANG"). `App\Support\Region::format` mengubahnya menjadi "Kabupaten Magelang". Angka Romawi tetap kapital ("Sukamaju II"), dan tanda `-`, `/`, `(`, `.` ikut jadi batas kata ("Oro-Oro Ombo", "P.O. Manduamas").
- **Validasi hierarki.** Setiap kode dicek ada di tabelnya *dan* induknya cocok, misalnya kecamatan harus milik kab/kota yang dipilih (`Rule::exists(...)->where('city_code', ...)`). Kombinasi kode yang tidak nyambung ditolak dengan pesan "Pilihan wilayah tidak valid. Pilih ulang."
- **Nama untuk tampilan awal.** Saat halaman `/form` dibuka, server mengirim `options.regionNames` (peta kode → nama) dari relasi, sehingga dropdown yang sudah terisi langsung tampil tanpa menunggu daftar dimuat.

## 4. Jebakan

| Masalah | Dampak | Penanganan |
|---|---|---|
| Paket mendaftarkan **macro `whereLike` global** di Eloquent Builder, menimpa `whereLike` bawaan Laravel (beda parameter) | Kode yang memakai `whereLike` bawaan Laravel bisa berperilaku lain | Kode project tidak memakai `whereLike`. Pakai `where(..., 'like', ...)` biasa untuk pencarian |
| Seeder hanya **upsert**, tidak menghapus | Wilayah yang dihapus atau digabung di data baru tetap ada di tabel | Tidak masalah untuk pendaftar lama (kodenya tetap valid). Jika perlu dibersihkan, lakukan manual setelah membaca catatan rilis |
| Nama hasil format tersimpan di cache 24 jam | Setelah data wilayah diperbarui, nama lama masih tampil sampai cache habis | Jalankan `php artisan cache:clear` setelah seeding ulang, atau naikkan `Region::CACHE_VERSION` jika format nama berubah |
| Data wilayah tidak ikut di tes | Seeder penuh terlalu lama untuk setiap tes | Tes memakai `RegionSampleSeeder` (Jawa Tengah dan DIY, 3 desa). `DemoSeeder` butuh data penuh dan berhenti dengan pesan jelas jika belum ada |

## 5. Memperbarui data wilayah

Kemendagri memperbarui kode wilayah kira-kira setahun sekali (misalnya saat ada pemekaran).

1. `composer update laravolt/indonesia`, lalu baca catatan rilis paket.
2. Deploy, lalu jalankan `php artisan laravolt:indonesia:seed` di server (±7 detik, aman diulang).
3. `php artisan cache:clear` supaya daftar dropdown memakai data baru.

Kode wilayah yang sudah tersimpan di data pendaftar tidak berubah.
