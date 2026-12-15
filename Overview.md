pendaftaran gratis bahasa jepang

LPK Saitama - Pelatihan Gratis Bahasa Jepang


Infrastructure: CPanel
Domain: pelatihangratis.ptsaitama.com
Database: mysql (untuk dev bisa pakai mysql yang saya hidupkan di docker)
Framework: Laravel

Pertanyaan mengenai tech stack, apakah cpanel bisa Laravel Inertia (React)?
Upload file nanti akan ditaruh di folder cpanel langsung (bukan pakai s3 dan semacamnya)

Garis besar website:
Landing page dengan CTA menarik untuk login/register. tujuan dari website ini adalah sebagai form pendaftaran dari LPK Saitama untuk pendaftaran pelatihan bahasa jepang gratis. Setelah registrasi (nama email password), nanti akan mengisi form yang diperlukan. lalu nanti akan ada admin panel untuk kontrol data termasuk seperti mendownload data dalam format excel.


“/“
landing page, yang menarik, menampilkan tentang program ini, ada tentang LPK saitama juga. pastikan CTA juga menarik

boleh mengambil asset pt saitama dari internet

cek folder ini untuk bannernya

“/login”
untuk masuk ke akun (email/nomor, dan password)

“/register”
untuk membuat akun (cukup nama lengkap, email, nomor (whatsapp aktif), password)

pastikan form tersanitasi (seperti sesuaikan nomor harus awalan 08 bukan 628, email to lower case)

“/form”
berisi form sebagai berikut (3 step)
Informasi Pribadi:
- nama lengkap (tidak editable, diambil dari akun yang dibuat)
- nomor (tidak editable)
- email (tidak editable)
- NIK
- tempat lahir
- tanggal lahir
- alamat sesuai KTP
- alamat domisili
- Jenis Kelamin
- Pendidikan terakhir
Fisik:
- TB
- BB
- Memiliki bekas luka, tato, tindik (buat 1 check saja, jika iya nanti sebutkan alasan)
- memiliki keloid
- memiliki skoliosis, kaki x atau o (buat 1 check saja, jika iya nanti sebutkan alasan)
- riwayat patah tulang
- mata minus, silinder, plus (isi angka untuk tiap minus silinder plus)
- penyakit berat/menular
- riwayat asma/tbc
Berkas (Upload foto, sanitasi, limit file):
- KTP
- KK
- Akta Kelahiran
- BPJS
- Ijazah Pendidikan Terakhir


Pastikan jika ada refresh saat mengisi form itu tidak mengisi kembali dari awal (sehingga jika ada yang memiliki kendala tidak merasa kesusahan saat mengisi form)


jika pengguna sudah submit, maka tampilkan ruang tunggu saja bahwa sedang di proses atau semacamnya. 

semisal pengguna sudah mengisi setengah, dan login lagi di device lain maka melanjutkan mengisi form.

“/dashboard/**”
berisi dashboard yang terproteksi untuk admin mengkontrol data, buat 1 akun seed admin untuk login.

berikan dokumentasi untuk:
teknis (overview, per module, infra), research (jika ada riset tentang sesuatu), non teknis (untuk menjelaskan ke stakeholder), plan pengerjaan dan yang lainnya jika diperlukan