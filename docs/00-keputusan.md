# Log Keputusan & Pertanyaan Terbuka

Dokumen ini mencatat keputusan yang sudah diambil beserta alasannya, supaya tidak dibahas ulang. Keputusan baru ditambahkan di bawah dengan nomor berikutnya. Jangan menghapus keputusan lama: jika berubah, tandai "Diganti oleh K-xx".

Status: **Disepakati** = sudah dikonfirmasi pemilik project. **Usulan** = default dari developer, berlaku sampai ada keputusan lain.

## Keputusan

| No | Tanggal | Keputusan | Status | Alasan / catatan |
|---|---|---|---|---|
| K-01 | 2026-12-15 | Server cPanel memakai **PHP 8.4**. Framework: **Laravel 13** | Disepakati | Laravel 13 butuh PHP ≥ 8.3 dan mendukung 8.3–8.5 ([release notes](https://laravel.com/docs/13.x/releases)). Rilis 17 Maret 2026; bug fix sampai Q3 2027, security fix sampai Q1 2028 |
| K-02 | 2026-12-15 | Frontend: **Inertia + React** dari Laravel React starter kit (React 19, TypeScript, Tailwind 4, shadcn/ui, auth dengan Fortify) | Disepakati | React di-build sekali (`npm run build`) menjadi file statis, jadi server cPanel tidak perlu Node.js. Lihat [riset/01](riset/01-cpanel-laravel-inertia.md) |
| K-03 | 2026-12-15 | Tidak memakai Inertia SSR, queue worker permanen, atau proses Node di server | Disepakati | cPanel shared hosting tidak menyediakan proses yang jalan terus. Pekerjaan terjadwal lewat cron `schedule:run` |
| K-04 | 2026-12-15 | **Semua 5 berkas wajib**: KTP, KK, Akta Kelahiran, BPJS, Ijazah Pendidikan Terakhir | Disepakati | — |
| K-05 | 2026-12-15 | Format semua berkas: **JPG, JPEG, PNG, PDF** | Disepakati | — |
| K-06 | 2026-12-15 | Batas ukuran **5 MB per berkas** di server. Foto dikompres di browser sebelum upload (sisi terpanjang maks. 2000 px) | Usulan | Foto dari HP biasanya 3–6 MB. Kompresi di browser mempercepat upload di sinyal lemah dan menghemat kuota disk hosting |
| K-07 | 2026-12-15 | Pilihan **Pendidikan terakhir**: SD/MI, SMP/MTs, SMA/MA, SMK, D1, D2, D3, D4, S1, S2 | Diganti oleh K-30 | Usul pengguna (tambah D2/D4) diterima, ditambah D1 dan S2 agar lengkap. **SMA/MA dan SMK sengaja dipisah** karena latar kejuruan berguna untuk penempatan kerja di Jepang. Disimpan sebagai enum, jadi mudah diubah |
| K-08 | 2026-12-15 | Admin **hanya mengubah status** pendaftar. Admin tidak mengedit data peserta | Disepakati | Fitur lain (catatan untuk peserta, kembalikan ke draft) masuk backlog |
| K-09 | 2026-12-15 | Setelah dikirim, **data peserta terkunci** (tidak bisa diedit). Sebelum kirim ada langkah ke-4 **"Periksa & Kirim"** | Disepakati | Formulir menjadi 4 langkah: Data Pribadi, Fisik, Berkas, Periksa & Kirim |
| K-10 | 2026-12-15 | Status pendaftaran: `draft`, `submitted` (Menunggu Verifikasi), `in_review` (Sedang Diproses), `accepted` (Diterima), `rejected` (Tidak Lolos). **Status terlihat oleh peserta** di ruang tunggu | Usulan | Label bisa diganti tanpa mengubah kode logika |
| K-11 | 2026-12-15 | Draft formulir **disimpan otomatis ke database** (autosave), bukan hanya di browser | Disepakati | Memenuhi syarat "refresh tidak mengulang" dan "lanjut di device lain" sekaligus |
| K-12 | 2026-12-15 | Berkas disimpan di **disk cPanel, folder privat** `storage/app/private/berkas/...`, tidak di `public/`. Berkas hanya bisa dibuka lewat route yang mengecek login | Usulan | KTP/KK/Akta adalah data pribadi (UU PDP). File di `public/` bisa diakses siapa saja yang tahu URL-nya |
| K-13 | 2026-12-15 | Panel admin dibangun dengan **Inertia React** (bukan Filament) | Usulan | Satu stack dan satu design system. Kebutuhan admin cukup sederhana (tabel, filter, detail, status, export) |
| K-14 | 2026-12-15 | Export Excel memakai **`maatwebsite/excel` 3.1** | Usulan | Mendukung Laravel 13 ([Packagist](https://packagist.org/packages/maatwebsite/excel)). Kolom NIK dan nomor HP bisa diformat sebagai teks. Lihat [riset/02](riset/02-export-excel.md) |
| K-15 | 2026-12-15 | Login memakai **email atau nomor HP** di satu kolom. Nomor disimpan dalam format `08…` dan email dalam huruf kecil | Disepakati | Dari Overview. Aturan rinci di [riset/04](riset/04-normalisasi-validasi-data.md) |
| K-16 | 2026-12-15 | Lupa password lewat **email reset** (SMTP cPanel) | Usulan | Tanpa fitur ini, peserta yang lupa password tidak bisa melanjutkan formulir |
| K-17 | 2026-12-15 | Peserta **tidak bisa mengubah** nama, email, dan nomor di akunnya. Halaman profil dari starter kit dibatasi hanya untuk ganti password | Usulan | Ketiga data itu ikut terkirim di formulir. Jika perlu koreksi, peserta menghubungi admin |
| K-18 | 2026-12-15 | Pemeriksaan kecocokan **NIK dengan tanggal lahir dan jenis kelamin** hanya berupa peringatan, tidak memblokir | Usulan | Kesalahan ketik NIK sering terjadi, tetapi data KTP lama kadang memang tidak konsisten |
| K-19 | 2026-12-15 | Fitur Fortify **verifikasi email, 2FA, dan passkey dinonaktifkan** untuk semua akun. Fitur **hapus akun** dihapus | Usulan | Sesuai Overview (register cukup nama/email/nomor/password). 2FA untuk admin masuk backlog. Hapus akun dihapus agar data pendaftaran tidak hilang sepihak |
| K-20 | 2026-12-15 | Aturan kata sandi: **minimal 8 karakter** untuk semua lingkungan. Akun admin (seeder/command) minimal 12 karakter | Usulan | Aturan default starter kit di production (12 karakter, huruf besar-kecil, simbol, dan cek kebocoran ke layanan eksternal) terlalu berat untuk pendaftar dari HP |
| K-21 | 2026-12-15 | UI memakai sapaan **"kamu"** dan istilah **"kata sandi"** (bukan "password") | Usulan | Ramah untuk calon peserta muda dan konsisten dengan pesan validasi bahasa Indonesia dari `laravel-lang` |
| K-22 | 2026-12-15 | Landing memakai **ilustrasi dari `banner.png`** dan **2 foto kegiatan dari ptsaitama.com** (peserta di aula, tim saat grand opening). Teks program ditulis sebagai draf `TODO-KONTEN` | Usulan | Sesuai izin di Overview untuk memakai aset PT Saitama. Foto asli lebih meyakinkan daripada ilustrasi stok. Foto dan teks bisa diganti jika tim LPK punya yang lebih baru |
| K-23 | 2026-12-15 | **NIK unik hanya untuk pendaftaran yang sudah dikirim** (kolom generated `submitted_nik`), bukan untuk semua draft | Usulan | Draft sering berisi NIK setengah jadi. Jika semua draft wajib unik, autosave bisa gagal dan satu orang yang salah ketik bisa "mengunci" NIK orang lain. Bentrok tetap ditolak saat "Lanjut" dan "Kirim" |
| K-24 | 2026-12-15 | Tanggal lahir diisi dengan **3 pilihan (tanggal, bulan, tahun)**, bukan kalender | Usulan | Di HP, kalender harus digulir mundur 20 tahun lebih. Select native lebih cepat dan formatnya tidak bergantung pengaturan bahasa perangkat |
| K-25 | 2026-12-15 | Kompresi foto di browser memakai **kode sendiri** (`createImageBitmap` + canvas → JPEG, sisi terpanjang 2000 px), bukan library `browser-image-compression` | Usulan | Library tersebut tidak diperbarui sejak 2023, sedangkan kebutuhan di sini cukup ±60 baris. Jika browser gagal memproses, file asli tetap dikirim dan server yang mengecil-kan |
| K-26 | 2026-12-15 | Admin **tidak bisa mengirim draft** atas nama peserta. Draft hanya bisa dilihat dan peserta diingatkan lewat WA | Usulan | Tombol Kirim peserta memuat persetujuan data dan cek kelengkapan berkas. Jika admin bisa melompatinya, pendaftaran bisa masuk tanpa persetujuan peserta |
| K-27 | 2026-12-15 | Export Excel mencegah formula injection dengan **tipe teks + *quote prefix* sel**, bukan menambahkan tanda `'` ke isi | Usulan | Isi sel tetap sama persis dengan yang diketik peserta (bisa dicari dan dibandingkan), tetapi tidak dijalankan sebagai rumus di Excel, LibreOffice, atau Google Sheets |
| K-28 | 2026-12-15 | Grafik dashboard dibuat dengan **HTML/CSS sendiri**, tanpa library chart | Usulan | Hanya ada 1 grafik batang dan 2 bar horizontal. Library chart menambah puluhan KB (gzip) ke bundle admin tanpa manfaat berarti, dan tooltip, mode gelap, serta tabel data tetap bisa dibuat dengan komponen yang sudah ada |
| K-29 | 2026-12-15 | Alamat KTP dan domisili diisi lewat **dropdown bertingkat Provinsi → Kabupaten/Kota → Kecamatan → Desa/Kelurahan** dari data [Laravolt Indonesia](https://github.com/laravolt/indonesia), ditambah **RT, RW, dan detail alamat** (jalan, dusun, nomor rumah). Yang disimpan adalah **kode wilayah**, bukan nama | Disepakati | Revisi 1 dari pemilik project. Kode wilayah membuat data sebaran pendaftar bisa dihitung dan tidak ada salah ketik nama daerah. Data Kepmendagri 2025, lisensi MIT. Lihat [riset/06](riset/06-data-wilayah.md) |
| K-30 | 2026-12-15 | Pilihan **Pendidikan terakhir** minimal SMA/sederajat: SMA/MA, SMK, D1, D2, D3, D4, S1, S2. **SD dan SMP dihapus** | Disepakati | Revisi 1. Menggantikan K-07. Draft lama yang sempat memilih SD/SMP dikosongkan oleh migrasi, jadi peserta diminta memilih ulang |
| K-31 | 2026-12-15 | Selain foto kartu, peserta wajib mengisi **nomor kartu BPJS Kesehatan (13 digit)** di kartu upload BPJS (langkah 3) | Disepakati | Revisi 1. Nomor kartu JKN selalu 13 digit angka. Dicek panjangnya saja, tidak dicek ke BPJS |
| K-32 | 2026-12-15 | Kolom **Asal sekolah/kampus** wajib, berupa **teks bebas** (bukan pilihan dari daftar sekolah) dan diletakkan setelah Pendidikan terakhir | Disepakati | Revisi 1. Daftar sekolah resmi (Dapodik/PDDikti) terlalu besar dan tidak lengkap untuk madrasah/kampus swasta. Teks bebas cukup untuk dibaca admin |
| K-33 | 2026-12-15 | Dropdown wilayah memakai **combobox dengan kolom cari** (Popover + `cmdk`, pola shadcn), bukan `<select>` biasa | Usulan | Satu kecamatan bisa punya 75 desa dan ada 514 kabupaten/kota. Mengetik "magel" jauh lebih cepat daripada menggulir. Di HP keyboard tidak langsung muncul saat dropdown dibuka |

## Pertanyaan terbuka

Selama belum dijawab, yang berlaku adalah default di kolom kanan.

| No | Pertanyaan | Default sementara |
|---|---|---|
| Q-01 | Apakah ada **batas usia** yang perlu divalidasi saat mendaftar? | Tidak ada batas. Usia hanya ditampilkan ke admin. Syarat pendidikan sudah dijawab di K-30 (minimal SMA/sederajat) |
| Q-02 | Data mata (minus/silinder/plus): satu nilai, atau **per mata (kanan/kiri)**? | Satu nilai untuk masing-masing minus, silinder, plus, sesuai Overview |
| Q-03 | Berapa **kuota disk** hosting cPanel? (perkiraan 2–5 MB per pendaftar, lihat [infra](teknis/03-infra-cpanel.md#kapasitas-disk)) | Diasumsikan ≥ 10 GB |
| Q-04 | Alamat **email pengirim** untuk reset password (misalnya `no-reply@ptsaitama.com`)? | Dibuat di cPanel Email Accounts |
| Q-05 | **Nomor WhatsApp kontak** untuk landing page dan ruang tunggu? | 0821-8994-8297 (kontak HRD di ptsaitama.com/kontak). Perlu konfirmasi |
| Q-06 | Konten program: lokasi dan jadwal pelatihan, kuota peserta, durasi, benefit, syarat peserta, FAQ | Ditulis sebagai placeholder yang ditandai `TODO-KONTEN` |
| Q-07 | Jika berkas buram atau salah setelah dikirim, apakah admin boleh **mengembalikan ke draft** supaya peserta upload ulang? | Belum ada (backlog). Sementara peserta dihubungi lewat WA |
| Q-08 | Berapa lama data dan berkas pendaftar **disimpan** (retensi)? | Disimpan sampai ada kebijakan. Dibahas sebelum go-live |
| Q-09 | Apakah ada **file logo resolusi tinggi** (SVG/PNG transparan) dan ilustrasi banner terpisah (kastil, pagoda)? | Memakai `banner.png` dan logo dari ptsaitama.com |
| Q-10 | Target tanggal **go-live**? | — |
| Q-11 | Apakah perlu lebih dari 1 akun admin, atau pembagian peran (misalnya admin hanya-lihat)? | 1 admin dari seeder. Admin tambahan dibuat lewat perintah artisan |
