# Modul 1: Landing Page (`/`) dan Kebijakan Privasi (`/kebijakan-privasi`)

## Tujuan

Halaman ini meyakinkan calon peserta bahwa program ini nyata, gratis, dan dikelola lembaga yang kredibel, lalu mengarahkan mereka untuk **membuat akun**. Ukuran keberhasilan: klik "Daftar Gratis Sekarang" sampai akun terbuat.

## Identitas visual (dari poster resmi, Canva "SAITAMA UMUM")

Navy dan biru adalah warna dominan. Merah hanya aksen kecil (K-53).

| Elemen | Nilai |
|---|---|
| Navy utama | `#15406A` = `navy-700` (tombol, label bagian, latar section Benefit, kotak "Gelombang 1") |
| Biru royal | `#004AAD` = `royal-600` (judul section, kepala tabel persyaratan fisik, ikon dan label kecil) |
| Kuning utama | `#FAEF1B` = `sun-400` (strip samping, tombol CTA, badge "GRATIS", sorotan benefit) |
| Merah aksen | `#FF261F` = `momiji-400` hanya di pita tiga warna dan blok kecil strip samping. `momiji-500` (lebih gelap) hanya untuk titik "Pendaftaran dibuka" dan sorotan "UANG SAKU" |
| Putih | Latar dominan. Mode gelap memakai `navy-950`, aksen kecil memakai kuning |
| Font | **Plus Jakarta Sans** 400–800, di-host sendiri lewat `bunny()` di `vite.config.ts` (diunduh saat build, tanpa request ke CDN) |
| Teks Jepang dekoratif | 「日本語を学ぼう」 dan 「頑張って」 memakai font bawaan perangkat (tidak mengunduh Noto Sans JP) |

Skala warna ada di `resources/css/app.css` (`navy-50…950`, `royal-50…700`, `sun-50…600`, `momiji-400…600`). Merah poster `#FF261F` tidak dipakai untuk teks kecil karena kontrasnya di atas putih hanya 3,8:1 (minimal 4,5:1).

Aksen dari poster:

- **Pita tiga warna** (`components/landing/brand-stripe.tsx`): navy, merah, kuning di atas header, dan urutan sebaliknya di atas footer. Navy paling lebar, merah paling sempit.
- **Strip samping hero**: kuning, dengan blok navy dan potongan merah kecil, seperti pita samping poster.
- **Label bagian**: kotak navy berhuruf putih seperti "BENEFIT PELATIHAN" di poster. Di atas latar navy, kotaknya kuning.
- **Garis bawah judul**: kuning panjang dan biru pendek, seperti pemisah di poster.

Judul hero meniru gaya banner. Huruf navy tebal diberi bayangan kuning lewat utility `text-banner`. Kata "GRATIS" tampil sebagai stiker kuning dengan outline navy. Huruf putih ber-outline seperti di banner sengaja **tidak** dipakai, karena teks putih di atas latar putih gagal cek kontras aksesibilitas.

## Struktur section

| # | Section | Isi | CTA |
|---|---|---|---|
| 1 | Navbar sticky | Logo, menu anchor (Benefit, Syarat, Alur, Berkas, Tentang, FAQ). Tombol ganti tema. Di HP: tombol menu → panel samping | **Daftar** dan Masuk (tamu), atau CTA sesuai peran |
| 2 | Hero | Kartu logo putih (`components/landing/partner-logos.tsx`): baris atas PT Saitama, KP2MI, Kemnaker, IM Japan; baris bawah LPK Saitama Magelang dan LPK Ayaka Jossei Center beserta taglinenya. Lalu label "Pendaftaran dibuka", judul "Program Pelatihan Bahasa Jepang GRATIS", ringkasan program (setara N5, budaya, pengenalan karier), kotak navy **"Gelombang 1 dimulai Bulan Januari 2027"**, 3 poin singkat, ilustrasi kastil & pagoda, strip kuning kiri | **Daftar Gratis Sekarang**, "Sudah punya akun? Masuk" |
| 3 | Benefit (`#keunggulan`) | Latar navy penuh. 7 benefit dari poster: tempat tinggal, makan 3x sehari, snack 2x sehari, modul dan buku gratis, alat tulis gratis, uang transport, dan **uang saku pelatihan** (kartu kuning paling besar). Di HP tampil 2 kolom | — |
| 4 | Persyaratan (`#persyaratan`) | Kartu kuning pendidikan terakhir (SMA sederajat), lalu tabel persyaratan fisik laki-laki/perempuan: usia, tinggi, berat, tato & tindik, penglihatan, catatan kriminal. Syarat yang sama untuk keduanya digabung satu sel. Di HP tiap baris jadi kartu dengan label "Laki-laki"/"Perempuan" | CTA kuning |
| 5 | Alur (`#alur`) | 4 langkah: Buat akun → Isi data diri & fisik → Upload berkas → Periksa & kirim. Kotak info "progres tersimpan otomatis" | CTA navy |
| 6 | Berkas (`#berkas`, eyebrow "Persyaratan administrasi") | 5 berkas + aturan format (JPG/PNG/PDF, maks. 5 MB), kartu tips foto, dan kotak "Bawa fotokopinya saat proses rekrutmen" (KTP, KK, BPJS Kesehatan, ijazah SMA/SMK/MA, transkrip nilai; masing-masing 1 lembar, dari poster) | — |
| 7 | Tentang (`#tentang`) | 2 foto kegiatan, profil singkat, 4 angka `TODO-KONTEN` | Link ke ptsaitama.com |
| 8 | FAQ (`#faq`) | 9 pertanyaan (`<details>`, tanpa JS), termasuk "Kapan pelatihan dimulai?". Sebagian masih `TODO-KONTEN` | Link WhatsApp admin |
| 9 | CTA penutup | Kotak kuning "Mulai langkah pertamamu ke Jepang". Kalimat "kursi terbatas" tidak dipakai sampai kuota dikonfirmasi (Q-06) | CTA navy |
| 10 | Footer | Logo LPK + PT Saitama, alamat, link section, kebijakan privasi, WhatsApp, ptsaitama.com, lpksaitama.com, © PT Saitama Juara Mendunia | — |

Tambahan: tombol **WhatsApp melayang** di pojok kanan bawah semua halaman publik, dengan pesan pembuka otomatis.

Semua teks program dikumpulkan di `resources/js/content/landing.ts`, jadi bisa diganti tanpa menyentuh tata letak. Bagian bertanda `TODO-KONTEN` wajib disetujui tim LPK sebelum go-live.

Benefit, persyaratan, fotokopi rekrutmen, dan jadwal gelombang disalin dari **poster resmi LPK** di Canva (K-51). Saat gelombang berikutnya dibuka, cukup ganti `intake` di `landing.ts`.

## Perilaku CTA

Logika ada di `useCtaTarget()` (`resources/js/components/landing/primary-cta.tsx`):

- Pengunjung belum login → `/register`, label "Daftar Gratis Sekarang".
- Peserta sudah login → `/form`, label **"Lanjutkan Pendaftaran"**.
- Admin sudah login → `/dashboard`, label "Buka Dashboard".

## Teknis

- **Controller:** `PublicPageController@home` merender `landing/index` dengan props `contact` (WhatsApp, alamat, link) dan `since`. `PublicPageController@privacy` merender `landing/privacy`. Semua nilai diambil dari `config/lpk.php`, tidak di-hardcode di React.
- **Layout:** `resources/js/layouts/public-layout.tsx` (navbar, footer, tombol WA). Halaman `landing/*` merender layout ini sendiri, sehingga `app.tsx` mengembalikan `null` untuk prefix `landing/`.
- **Meta tag & Open Graph dirender di server** (`resources/views/app.blade.php`). Tanpa SSR, crawler WhatsApp/Facebook tidak menjalankan JavaScript, jadi tag `<Head>` dari React tidak terbaca saat link dibagikan.
  - Default ada di `config('lpk.meta')`. Per halaman bisa ditimpa lewat `->withViewData(['meta' => [...]])` dengan kunci `title`, `og_title`, `description`, dan `robots`.
  - Landing dan kebijakan privasi memakai `robots: index, follow`. Halaman lain default `noindex, nofollow`. `public/robots.txt` juga menutup `/form`, `/dashboard`, dan `/settings`.
  - Gambar OG `public/og-image.jpg` (1200×630, ±100 KB) dipotong dari `banner.png`. Letaknya di `public/` agar URL-nya tetap (tidak ber-hash).
- **Animasi:** komponen `Reveal` (IntersectionObserver + transisi CSS) hanya aktif dengan `motion-safe`, sehingga pengguna yang memilih "kurangi gerakan" melihat konten langsung. Hero tidak dianimasikan supaya LCP tidak tertunda.
- **Tema terang/gelap:** default mengikuti perangkat. Tombol `ThemeToggle` (`resources/js/components/theme-toggle.tsx`) ada di navbar halaman publik, pojok kanan atas halaman login/daftar, dan header area login (`/form`, `/dashboard/**`, `/settings/**`).
  - Pilihan disimpan per browser (localStorage + cookie `appearance`), bukan per akun.
  - Kalau tema yang dipilih sama dengan tema perangkat, yang disimpan adalah `system`, sehingga pengguna kembali mengikuti perangkat. Pilihan eksplisit (Terang/Gelap/Ikuti perangkat) ada di `/settings/appearance`.
- **Code-split:** `AppLayout` (sidebar, dropdown, tooltip, toast) dan `SettingsLayout` dimuat lazy di `app.tsx`. Akibatnya halaman landing tidak ikut mengunduh kode dashboard.
  - `app.blade.php` mem-*preload* chunk layout untuk halaman area login, jadi halaman tersebut tidak menunggu.
  - `AuthLayout` mengunduh layout dashboard di belakang layar 1,5 detik setelah halaman login/daftar terbuka.

### Ukuran (build 2026-12-15)

| Item | Ukuran gzip |
|---|---|
| JS yang dimuat landing (vendor React/Inertia 111 KB + app 4 KB + utils 9 KB + layout publik 6 KB + halaman 7 KB + kecil-kecil) | ± 140 KB (target < 200 KB) |
| CSS | 17 KB |
| Font (5 ketebalan, woff2) | ± 12 KB per ketebalan |
| Gambar hero (kastil 39 KB + pagoda 31 KB, WebP) | ± 70 KB |
| Logo di hero (5 logo WebP + logo LPK yang sudah dipakai navbar), sejak 2026-12-19 | ± 67 KB |
| Foto "Tentang" (lazy, `srcset` 768/1280) | 25–55 KB per foto |

## Aset

| Aset | Sumber | File |
|---|---|---|
| Ilustrasi kastil & pagoda (latar transparan) | Dipotong dari `banner.png`, latar putih dibuang | `resources/images/landing/castle.webp`, `pagoda.webp` |
| Logo PT Saitama (horizontal, berwarna) | Logo putih dari ptsaitama.com, tulisan diwarnai abu-abu resmi `#4C5353` seperti versi berwarnanya | `resources/images/logos/pt-saitama.webp` |
| Logo KP2MI | Wikimedia Commons (`Logo Kementerian Pelindungan Pekerja Migran Indonesia - BP2MI v1 (2024).svg`, domain publik), tata letaknya sama dengan logo di kp2mi.go.id | `resources/images/logos/kp2mi.webp` |
| Logo Kemnaker | Dipotong dari `banner.png` (versi horizontal 3 baris), latar putih dibuat transparan | `resources/images/logos/kemnaker.webp` |
| Logo IM Japan | Header imm.or.jp (`/common/img/logo.png`), warna asli biru muda | `resources/images/logos/im-japan.webp` |
| Logo LPK Ayaka Jossei Center | ptsaitama.com (`Ayaka-Jossei-Center-924x1024.png`) | `resources/images/logos/ayaka.webp` |
| Foto peserta & tim | ptsaitama.com (company profile), dikompres ke WebP 768/1280 px | `resources/images/landing/peserta-*.webp`, `tim-*.webp` |
| Logo LPK & logo PT Saitama putih | ptsaitama.com | `resources/images/brand/` |
| Gambar Open Graph | Dipotong dari `banner.png` | `public/og-image.jpg` |

Ilustrasi dari `banner.png` resolusinya terbatas (lebar kastil 476 px). Versi resolusi tinggi atau file desain asli diminta ke tim LPK (Q-09).

## Checklist selesai

- [x] Semua section tampil rapi di lebar 375 px, 768 px, dan 1280 px (dicek di browser, tanpa scroll horizontal), mode terang dan gelap
- [x] CTA berubah sesuai status login (tamu → daftar, peserta → lanjutkan pendaftaran)
- [x] Meta tag dan Open Graph ada di HTML server (dites di `tests/Feature/PublicPagesTest.php`)
- [ ] Preview link di WhatsApp menampilkan judul, deskripsi, dan gambar. **Baru bisa dicek setelah deploy** (butuh URL publik). Pakai juga Facebook Sharing Debugger
- [ ] Lighthouse mobile: Performance ≥ 85, Accessibility ≥ 95. Dijalankan di Fase 6 terhadap build production
- [ ] Semua `TODO-KONTEN` di `resources/js/content/landing.ts`, `pages/landing/index.tsx`, dan `pages/landing/privacy.tsx` sudah diganti konten yang disetujui tim LPK
- [ ] Kebijakan privasi ditinjau manajemen/legal LPK, terutama masa retensi (Q-08) dan apakah data diteruskan ke mitra
