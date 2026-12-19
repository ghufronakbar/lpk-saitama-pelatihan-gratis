# Website Pendaftaran Pelatihan Bahasa Jepang Gratis: Ringkasan untuk Manajemen

**Alamat website:** pelatihangratis.ptsaitama.com
**Dibuat untuk:** LPK Saitama / PT Saitama Juara Mendunia

---

## Apa ini?

Sebuah website tempat calon peserta **mendaftar program Pelatihan Bahasa Jepang Gratis secara online**: mulai dari membuat akun, mengisi data diri dan kondisi fisik, sampai mengunggah dokumen. Tim LPK memeriksa semua pendaftar dari satu halaman admin dan bisa mengunduh datanya ke Excel.

## Kenapa perlu?

| Tanpa website | Dengan website |
|---|---|
| Data dikumpulkan lewat WA atau Google Form, berkas tercecer di chat | Data dan berkas tersimpan rapi per pendaftar di satu tempat |
| Format nomor HP dan NIK tidak seragam, Excel berantakan | Data dirapikan otomatis saat diisi, Excel siap pakai |
| Pendaftar yang terputus di tengah jalan harus mengulang | Isian **tersimpan otomatis** dan bisa dilanjutkan kapan saja, di HP mana saja |
| Sulit tahu siapa yang sudah lengkap | Status setiap pendaftar terlihat jelas |

## Bagaimana calon peserta mendaftar?

1. **Buka website** → klik **"Daftar Gratis Sekarang"**.
2. **Buat akun** cukup dengan nama, email, nomor WhatsApp, dan password. **Kode referral** (dari perekrut, sekolah, atau tautan promosi) **wajib diisi** di sini dan harus benar. Jika pendaftar datang dari tautan referral, kodenya terisi otomatis dan tidak bisa diubah. Calon peserta yang belum punya kode diarahkan meminta ke admin lewat WhatsApp.
3. **Isi formulir 4 langkah:**
   - **Data Pribadi:** NIK, tempat & tanggal lahir, jenis kelamin, pendidikan terakhir (minimal SMA/sederajat), asal sekolah/kampus, serta alamat KTP dan domisili. Alamat dipilih dari daftar resmi (provinsi → kabupaten/kota → kecamatan → desa/kelurahan), lalu diisi RT, RW, dan nama jalan/dusun
   - **Fisik:** tinggi, berat, dan beberapa pertanyaan kesehatan (tato/tindik, skoliosis, mata, riwayat penyakit, dll.)
   - **Berkas:** foto/scan KTP, KK, Akta Kelahiran, BPJS, Ijazah (JPG/PNG/PDF), ditambah nomor kartu BPJS Kesehatan (13 digit)
   - **Periksa & Kirim:** cek ulang semua data, centang pernyataan, lalu kirim
4. **Ruang tunggu:** setelah dikirim, data **terkunci** dan peserta melihat status pendaftarannya (Menunggu Verifikasi, Sedang Diproses, Seleksi, Diterima, atau Tidak Lolos). Saat statusnya Seleksi, peserta juga melihat **tempat, tanggal, waktu, dan keterangan** seleksinya.

Kalau sinyal putus, HP mati, atau peserta pindah ke HP lain, **isian tidak hilang**. Peserta cukup login lagi dan melanjutkan.

## Apa yang bisa dilakukan tim LPK (admin)?

- Melihat **ringkasan**: jumlah akun, yang belum kirim, yang menunggu, yang diterima, grafik pendaftar per hari.
- Melihat **daftar pendaftar**, mencari (nama, NIK, nomor), dan memfilter (status, pendidikan, jenis kelamin, tanggal).
- Membuka **detail** pendaftar beserta semua berkasnya.
- **Mengubah status** pendaftar. Setiap perubahan tercatat (siapa dan kapan).
- **Mengatur seleksi**: menambah tempat dan jadwal seleksi (misalnya "Magelang, 25 Desember 2026", dengan waktu dan keterangan jika perlu), lalu memilih jadwal itu saat mengubah status peserta menjadi Seleksi. Jumlah peserta per jadwal terlihat di menu Seleksi, dan daftarnya bisa diunduh ke Excel. Seleksi tidak wajib: peserta tetap bisa langsung diterima. Website **belum mengirim pemberitahuan otomatis**, jadi peserta perlu dikabari lewat WhatsApp.
- **Mengelola referral**: membuat kode untuk perekrut, sekolah, atau kampanye, membagikan tautannya, lalu melihat berapa orang yang membuat akun, mengirim formulir, dan diterima dari tiap kode. Kode yang sudah tidak dipakai bisa dinonaktifkan, tetapi **minimal satu kode harus tetap aktif** supaya pendaftaran bisa berjalan. Jika peserta salah mengisi kode, admin bisa memperbaikinya di halaman detail.
- **Memasang pengumuman** berupa popup untuk peserta, misalnya "Penutupan pendaftaran tanggal 25, seleksi tanggal 28". Isinya judul, teks, poster (opsional), dan tombol (opsional, misalnya ke grup WhatsApp), dan bisa diaktifkan atau dimatikan kapan saja. Popup muncul setiap peserta login atau selesai daftar, dan muncul sekali lagi setiap isinya diubah. Peserta yang belum mengirim formulir juga melihat daftar langkah yang belum selesai beserta tombol untuk melanjutkan. Popup hanya pemberitahuan: pendaftaran **tidak tertutup otomatis** pada tanggalnya.
- **Menghapus peserta** secara permanen (akun, isian, dan berkasnya), misalnya data percobaan atau peserta yang meminta datanya dihapus. Admin harus mengetik "HAPUS" dulu karena datanya tidak bisa dikembalikan. Kode referral juga bisa dihapus, asalkan tidak ada lagi peserta yang memakainya.
- **Menghubungi** pendaftar lewat tombol WhatsApp.
- **Mengunduh Excel** sesuai filter. NIK tetap utuh 16 digit, nomor WhatsApp dan BPJS tetap diawali 0, dan setiap baris punya link "Buka" ke berkas peserta. Desa, kecamatan, kabupaten/kota, dan provinsi ada di kolom terpisah, jadi tim bisa langsung menghitung jumlah pendaftar per daerah dengan filter atau pivot Excel. Kode dan nama referral, serta tempat dan jadwal seleksi, juga punya kolom sendiri.
- Melihat **peringatan otomatis** di halaman detail, misalnya NIK yang tidak cocok dengan tanggal lahir, untuk dicek ulang dengan KTP.

Untuk tahap ini admin **tidak mengubah isi data peserta**. Admin hanya mengubah status, atau menghapus pesertanya. Pendaftar yang belum menekan "Kirim" tidak bisa dikirimkan oleh admin; mereka diingatkan lewat WhatsApp.

## Keamanan data

Website ini menyimpan data pribadi (NIK, KTP, KK, data kesehatan). Data tersebut dilindungi **UU No. 27/2022 tentang Pelindungan Data Pribadi**. Yang disiapkan:

- Dokumen peserta **tidak bisa dibuka publik**. Dokumen hanya bisa dibuka oleh peserta pemiliknya dan admin yang login.
- Koneksi terenkripsi (HTTPS).
- Peserta memberi **persetujuan** pemrosesan data sebelum mengirim.
- Ada halaman **Kebijakan Privasi**.
- Setiap perubahan status tercatat.

**Yang perlu diputuskan manajemen:** berapa lama data disimpan, siapa saja yang boleh memegang akun admin, dan siapa yang bertanggung jawab jika ada insiden data. UU PDP mewajibkan pemberitahuan kepada peserta paling lambat 3 × 24 jam jika terjadi kebocoran.

## Jadwal (perkiraan)

| Tahap | Perkiraan |
|---|---|
| Persiapan & akun (daftar/masuk) | Minggu 1 |
| Landing page + formulir pendaftaran + upload berkas | Minggu 1–2 |
| Halaman admin + export Excel | Minggu 2–3 |
| Uji coba menyeluruh, pemasangan di server, uji coba oleh tim LPK | Minggu 3 |
| **Go-live** | **± 3 minggu kerja** sejak konten dan akses lengkap |

Rincian ada di [plan pengerjaan](../plan/plan-pengerjaan.md). Jadwal bisa mundur jika konten atau akses server terlambat.

## Yang dibutuhkan dari tim LPK

| # | Kebutuhan | Kapan |
|---|---|---|
| 1 | **Akses cPanel** (dan SSH/Terminal jika ada), serta info kuota disk hosting | Minggu 1 |
| 2 | **Konten program:** lokasi & jadwal pelatihan, durasi, kuota, syarat peserta, benefit, FAQ | Minggu 1 |
| 3 | **Nomor WhatsApp** resmi untuk tombol kontak | Minggu 1 |
| 4 | **Logo resolusi tinggi** (PNG transparan/SVG) dan file desain banner jika ada | Minggu 1 |
| 5 | Konfirmasi angka di bagian "Tentang LPK" (sejak 2013, ribuan peserta, kelulusan ±90%, penghargaan IM Japan) | Minggu 2 |
| 6 | Alamat email pengirim (misalnya no-reply@ptsaitama.com) untuk fitur lupa password | Minggu 2 |
| 7 | Keputusan: batas usia peserta (jika ada), masa simpan data, jumlah akun admin | Sebelum go-live |
| 8 | 2–3 orang untuk **uji coba** sebelum go-live | Minggu 3 |

## Setelah go-live

- **Biaya:** tidak ada biaya layanan tambahan (S3, server Node, dll.), karena semua berjalan di hosting cPanel yang sudah ada.
- **Kapasitas:** setiap pendaftar memakai sekitar 2–5 MB untuk dokumen. 1.000 pendaftar ≈ 2–5 GB. Kuota disk hosting perlu dipastikan cukup.
- **Perawatan:** backup harian, pemantauan website menyala, dan pembaruan keamanan berkala.
- **Pengembangan berikutnya (opsional):** notifikasi WhatsApp/email otomatis saat status berubah, unduh semua berkas dalam ZIP, catatan admin untuk peserta, revisi berkas setelah dikirim.
