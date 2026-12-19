# Dokumentasi — Pendaftaran Pelatihan Bahasa Jepang Gratis (LPK Saitama)

Website pendaftaran untuk program **Pelatihan Bahasa Jepang Gratis** LPK Saitama, di `https://pelatihangratis.ptsaitama.com`.

Sumber kebutuhan awal: [`../Overview.md`](../Overview.md).

## Peta dokumen

| Kelompok | Dokumen | Untuk siapa |
|---|---|---|
| Keputusan | [00-keputusan.md](00-keputusan.md): log keputusan dan pertanyaan terbuka | Semua |
| Non-teknis | [non-teknis/ringkasan-stakeholder.md](non-teknis/ringkasan-stakeholder.md) | Manajemen / tim LPK |
| Plan | [plan/plan-pengerjaan.md](plan/plan-pengerjaan.md): fase, estimasi, checklist | Semua |
| Teknis | [teknis/01-overview.md](teknis/01-overview.md): arsitektur, stack, routing, struktur kode | Developer |
| | [teknis/02-database.md](teknis/02-database.md): skema dan relasi | Developer |
| | [teknis/03-infra-cpanel.md](teknis/03-infra-cpanel.md): dev lokal, kondisi server cPanel, akses SSH, cron, backup | Developer / pengelola hosting |
| | [teknis/04-keamanan.md](teknis/04-keamanan.md): checklist keamanan dan perlindungan data | Developer |
| | [teknis/05-deploy.md](teknis/05-deploy.md): cara deploy, aturan migrasi, penanganan masalah | Developer / pengelola hosting |
| Modul | [teknis/modul/01-landing.md](teknis/modul/01-landing.md): halaman `/` | Developer |
| | [teknis/modul/02-auth.md](teknis/modul/02-auth.md): `/register`, `/login`, lupa password, role | Developer |
| | [teknis/modul/03-formulir.md](teknis/modul/03-formulir.md): `/form` multi-step, autosave, review, ruang tunggu | Developer |
| | [teknis/modul/04-berkas.md](teknis/modul/04-berkas.md): upload dan penyajian berkas | Developer |
| | [teknis/modul/05-dashboard-admin.md](teknis/modul/05-dashboard-admin.md): `/dashboard/**`, status, export Excel | Developer |
| | [teknis/modul/06-referral.md](teknis/modul/06-referral.md): kode referral saat register, menu Referral admin | Developer |
| | [teknis/modul/07-seleksi.md](teknis/modul/07-seleksi.md): menu Seleksi (tempat dan jadwal), status Seleksi | Developer |
| | [teknis/modul/08-pengumuman.md](teknis/modul/08-pengumuman.md): popup pengumuman untuk peserta, menu Pengumuman | Developer |
| Riset | [riset/01-cpanel-laravel-inertia.md](riset/01-cpanel-laravel-inertia.md) | Developer |
| | [riset/02-export-excel.md](riset/02-export-excel.md) | Developer |
| | [riset/03-keamanan-berkas-dan-pdp.md](riset/03-keamanan-berkas-dan-pdp.md) | Developer / manajemen |
| | [riset/04-normalisasi-validasi-data.md](riset/04-normalisasi-validasi-data.md) | Developer |
| | [riset/05-profil-lpk-saitama.md](riset/05-profil-lpk-saitama.md): bahan konten landing page | Developer / tim konten |
| | [riset/06-data-wilayah.md](riset/06-data-wilayah.md): data wilayah Laravolt untuk dropdown alamat | Developer |

## Ringkasan satu paragraf

Calon peserta membuat akun (nama, email, nomor WhatsApp, password, dan kode referral), lalu mengisi formulir 4 langkah: Data Pribadi, Fisik, Berkas, Periksa & Kirim. Isian **tersimpan otomatis di server**, sehingga aman saat halaman di-refresh dan bisa dilanjutkan di perangkat lain. Setelah dikirim, data **dikunci** dan peserta melihat halaman ruang tunggu berisi status pendaftaran. Admin memantau pendaftar di `/dashboard`, membuka detail dan berkas, mengubah status, mengatur jadwal seleksi, mengelola kode referral, dan mengunduh data ke Excel. Aplikasi dibangun dengan Laravel 13 + Inertia + React dan di-hosting di cPanel (PHP 8.4, MySQL). Berkas disimpan di disk cPanel pada folder privat.
