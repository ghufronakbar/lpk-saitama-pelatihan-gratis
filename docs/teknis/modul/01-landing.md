# Modul 1: Landing Page (`/`)

## Tujuan

Halaman ini meyakinkan calon peserta bahwa program ini nyata, gratis, dan dikelola lembaga yang kredibel, lalu mengarahkan mereka untuk **membuat akun**. Ukuran keberhasilan: klik "Daftar Gratis Sekarang" sampai akun terbuat.

## Identitas visual (dari `banner.png`)

| Elemen | Nilai awal (disesuaikan saat implementasi) |
|---|---|
| Kuning utama | `#FFEB00` (aksen, latar CTA, garis samping) |
| Navy utama | `#1B3F6B` (judul, teks tebal, tombol utama) |
| Putih | latar dominan |
| Merah/oranye aksen | dari pagoda dan daun momiji, dipakai hemat (badge "GRATIS") |
| Font judul | **Plus Jakarta Sans** ExtraBold/Black (mirip huruf tebal di banner) |
| Font isi | Plus Jakarta Sans Regular/Medium |
| Aksen Jepang | Noto Sans JP untuk teks kana kecil dekoratif, misalnya 「日本語」 |

Font di-host sendiri via `@fontsource`, bukan Google Fonts CDN (lebih cepat dan tanpa pelacakan pihak ketiga). Judul besar meniru gaya banner: huruf putih tebal dengan outline navy dan bayangan.

## Struktur section

| # | Section | Isi | CTA |
|---|---|---|---|
| 1 | Navbar sticky | Logo LPK Saitama, menu anchor (Program, Alur, Syarat, Tentang, FAQ) | **Daftar** (utama), Masuk |
| 2 | Hero | Judul "Program Pelatihan Bahasa Jepang **GRATIS**", subjudul satu kalimat, ilustrasi kastil/pagoda dari banner, deret logo mitra (PT Saitama, Kemnaker, IM Japan) | **Daftar Gratis Sekarang**, "Sudah punya akun? Masuk" |
| 3 | Kenapa ikut | 3–4 kartu benefit (gratis, pengajar berpengalaman, persiapan jalur magang IM Japan, dll.) `TODO-KONTEN` | — |
| 4 | Alur pendaftaran | 4 langkah bergambar: Buat akun → Isi data diri & fisik → Upload berkas → Tunggu verifikasi | Daftar |
| 5 | Siapkan berkas | Daftar 5 berkas (KTP, KK, Akta, BPJS, Ijazah). Format JPG/PNG/PDF, maks. 5 MB. Tips foto: terang, tidak terpotong, tidak buram | — |
| 6 | Tentang LPK Saitama | Sejak 2013 di Magelang, mitra resmi IM Japan, penghargaan "LPK Mitra IM Japan Terbaik", angka (ribuan peserta dilatih). Lihat [riset/05](../../riset/05-profil-lpk-saitama.md) | Link ke ptsaitama.com |
| 7 | FAQ | Accordion, misalnya: Apakah benar gratis? Siapa yang bisa daftar? Berapa lama prosesnya? Bagaimana jika lupa password? `TODO-KONTEN` | — |
| 8 | CTA penutup | Banner kuning besar "Kursi terbatas, daftar sekarang" (hanya jika kuota memang terbatas, Q-06) | **Daftar Gratis Sekarang** |
| 9 | Footer | Alamat, tombol WhatsApp, link ptsaitama.com dan lpksaitama.com, link kebijakan privasi, © PT Saitama Juara Mendunia | — |

Tambahan: tombol **WhatsApp melayang** di pojok kanan bawah (wa.me ke nomor Q-05) di semua halaman publik.

## Perilaku CTA

- Pengunjung belum login → `/register`.
- Peserta sudah login → tombol berubah menjadi **"Lanjutkan Pendaftaran"** (ke `/form`).
- Admin sudah login → "Buka Dashboard".

## Teknis

- Controller `LandingController` merender `Inertia::render('landing/index', [...])` dengan props `auth.user` (sudah dibagikan global) dan `contact` (nomor WA, alamat) dari `config/lpk.php`, supaya konten kontak tidak di-hardcode di React.
- **Meta tag dan Open Graph dirender di server** (`resources/views/app.blade.php` + `->withViewData(['meta' => ...])`). Alasannya: tanpa SSR, crawler WhatsApp/Facebook tidak menjalankan JavaScript, jadi tag `<Head>` dari React tidak terbaca saat link dibagikan. Gambar OG berukuran 1200×630 dibuat dari `banner.png`.
- Gambar: `banner.png` (675 KB) dipecah dan dikonversi ke WebP/AVIF dengan `<picture>`, lebar responsif 640/1280/1920. Logo disimpan di `resources/images/` (di-bundle Vite).
- Animasi ringan (fade/slide saat masuk viewport) dengan CSS + `IntersectionObserver`, dan menghormati `prefers-reduced-motion`.
- Target performa (HP kelas menengah, 4G): LCP < 2,5 s, total JS halaman landing < 200 KB gzip. Halaman landing di-*code-split* dari bundle dashboard.

## Aset

| Aset | Sumber |
|---|---|
| Banner, ilustrasi kastil & pagoda, logo mitra | `banner.png` di root repo |
| Logo LPK Saitama kecil | `https://ptsaitama.com/wp-content/uploads/2025/08/Logo-LPK-Saitama-kecil.png` |
| Logo gabungan PT Saitama | `https://ptsaitama.com/wp-content/uploads/2025/07/pt-saitama-lpk-saitama-ayaka-josei-center-scaled.png` |
| Foto kegiatan (opsional) | Halaman company profile ptsaitama.com (lihat riset/05) |

Logo diunduh sekali dan disimpan di repo (tidak di-*hotlink*). Versi resolusi tinggi diminta ke tim LPK (Q-09).

## Checklist selesai

- [ ] Semua section tampil rapi di lebar 360 px, 768 px, dan 1280 px
- [ ] CTA berubah sesuai status login
- [ ] Preview link di WhatsApp menampilkan judul, deskripsi, dan gambar
- [ ] Lighthouse mobile: Performance ≥ 85, Accessibility ≥ 95
- [ ] Semua `TODO-KONTEN` sudah diganti konten yang disetujui tim LPK
