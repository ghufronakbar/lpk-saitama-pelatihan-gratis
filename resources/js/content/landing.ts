import type { LucideIcon } from 'lucide-react';
import {
    BookOpenText,
    ClipboardList,
    FileUp,
    Gift,
    GraduationCap,
    Plane,
    SendHorizontal,
    UserPlus,
} from 'lucide-react';

/*
|--------------------------------------------------------------------------
| Konten landing page
|--------------------------------------------------------------------------
|
| Semua teks program dikumpulkan di sini supaya mudah diganti tanpa menyentuh
| tata letak. Bagian bertanda TODO-KONTEN masih draf dan HARUS dikonfirmasi
| tim LPK sebelum go-live (docs/00-keputusan.md → Q-06). Sumber profil:
| docs/riset/05-profil-lpk-saitama.md.
|
*/

/** `label` untuk navbar, `longLabel` untuk footer. */
export type NavSection = { id: string; label: string; longLabel: string };

export const navSections: NavSection[] = [
    { id: 'keunggulan', label: 'Program', longLabel: 'Keunggulan program' },
    { id: 'alur', label: 'Alur', longLabel: 'Alur pendaftaran' },
    { id: 'berkas', label: 'Berkas', longLabel: 'Berkas yang disiapkan' },
    { id: 'tentang', label: 'Tentang', longLabel: 'Tentang LPK Saitama' },
    { id: 'faq', label: 'FAQ', longLabel: 'Pertanyaan umum' },
];

type Feature = { icon: LucideIcon; title: string; body: string };

// TODO-KONTEN: benefit program (Q-06).
export const benefits: Feature[] = [
    {
        icon: Gift,
        title: 'Gratis, tanpa biaya',
        body: 'Tidak ada biaya pendaftaran maupun biaya pelatihan bahasa Jepang dalam program ini.',
    },
    {
        icon: BookOpenText,
        title: 'Belajar dari dasar',
        body: 'Mulai dari hiragana dan katakana sampai percakapan sehari-hari. Belum bisa bahasa Jepang? Tidak masalah.',
    },
    {
        icon: GraduationCap,
        title: 'Pengajar berpengalaman',
        body: 'Dibimbing tim LPK Saitama yang sudah menyiapkan peserta ke Jepang sejak 2013.',
    },
    {
        icon: Plane,
        title: 'Langkah awal ke Jepang',
        body: 'Bahasa adalah bekal pertama untuk magang ke Jepang. LPK Saitama adalah mitra resmi IM Japan.',
    },
];

export const steps: Feature[] = [
    {
        icon: UserPlus,
        title: 'Buat akun',
        body: 'Siapkan nama lengkap, email, nomor WhatsApp yang aktif, dan kode referral.',
    },
    {
        icon: ClipboardList,
        title: 'Isi data diri & fisik',
        body: 'Data sesuai KTP, tinggi dan berat badan, serta riwayat kesehatan.',
    },
    {
        icon: FileUp,
        title: 'Upload berkas',
        body: 'Foto atau scan 5 dokumen. Langsung dari kamera HP juga bisa.',
    },
    {
        icon: SendHorizontal,
        title: 'Periksa & kirim',
        body: 'Cek ulang semua data, lalu kirim. Admin akan menghubungimu lewat WhatsApp.',
    },
];

export const documents = [
    { name: 'KTP', note: 'Kartu Tanda Penduduk milikmu' },
    { name: 'Kartu Keluarga (KK)', note: 'Yang memuat namamu' },
    {
        name: 'Akta Kelahiran',
        note: 'Halaman yang memuat nama & tanggal lahir',
    },
    { name: 'Kartu BPJS', note: 'Kartu atau tangkapan layar aplikasi' },
    {
        name: 'Ijazah terakhir',
        note: 'Sesuai pendidikan terakhir yang kamu isi',
    },
];

export const photoTips = [
    'Foto di tempat terang, tanpa flash yang memantul.',
    'Keempat sudut dokumen terlihat, tidak terpotong.',
    'Tulisan terbaca jelas, tidak buram atau miring.',
];

/** Batas berkas — samakan dengan validasi server (K-05, K-06). */
export const documentRules = 'JPG, PNG, atau PDF · maks. 5 MB per berkas';

// TODO-KONTEN: angka & klaim profil wajib dikonfirmasi tim LPK (riset/05).
export const aboutStats = (since: number) => [
    { value: String(since), label: 'Berdiri di Magelang' },
    { value: 'Ribuan', label: 'Peserta telah dilatih' },
    { value: '±90%', label: 'Tingkat kelulusan (2022)' },
    { value: 'IM Japan', label: 'Mitra resmi program magang' },
];

// TODO-KONTEN: jawaban FAQ (Q-06). Jawaban tentang alur aplikasi sudah sesuai sistem.
export const faqs: { q: string; a: string }[] = [
    {
        q: 'Apakah program ini benar-benar gratis?',
        a: 'Ya. Pendaftaran dan pelatihan bahasa Jepang dalam program ini tidak dipungut biaya. Waspadai pihak mana pun yang meminta uang atas nama program ini, dan konfirmasikan ke admin lewat WhatsApp resmi di halaman ini.',
    },
    {
        q: 'Siapa yang bisa mendaftar?',
        a: 'Warga negara Indonesia yang ingin belajar bahasa Jepang dan memiliki dokumen kependudukan lengkap (KTP, KK, akta kelahiran). Ketentuan detail akan diinformasikan tim LPK setelah pendaftaranmu diperiksa.',
    },
    {
        q: 'Berapa lama mengisi formulirnya?',
        a: 'Sekitar 10–15 menit jika foto berkas sudah siap. Data tersimpan otomatis, jadi kamu bisa berhenti dan melanjutkan nanti, bahkan dari HP lain dengan akun yang sama.',
    },
    {
        q: 'Apa yang terjadi setelah formulir dikirim?',
        a: 'Tim LPK memeriksa data dan berkasmu, lalu menghubungimu lewat WhatsApp untuk tahap berikutnya. Status pendaftaran bisa kamu lihat kapan saja dengan masuk ke akunmu.',
    },
    {
        q: 'Bisakah data diubah setelah dikirim?',
        a: 'Tidak. Karena itu ada langkah "Periksa & kirim" sebelum formulir benar-benar dikirim. Jika ternyata ada yang salah, hubungi admin lewat WhatsApp.',
    },
    {
        q: 'Saya lupa kata sandi, bagaimana?',
        a: 'Klik "Lupa kata sandi?" di halaman masuk, lalu buka tautan yang dikirim ke emailmu. Jika email tidak bisa diakses, hubungi admin lewat WhatsApp.',
    },
    {
        q: 'Di mana lokasi pelatihannya?',
        a: 'Kantor LPK Saitama berada di Mertoyudan, Kabupaten Magelang. Jadwal dan lokasi kelas diinformasikan tim LPK setelah pendaftaranmu diverifikasi.',
    },
    {
        q: 'Apakah data saya aman?',
        a: 'Data dan berkasmu disimpan di server dengan akses terbatas, hanya untuk keperluan seleksi program ini, dan tidak dijual ke pihak lain. Detailnya ada di Kebijakan Privasi.',
    },
];

export const whatsAppGreeting =
    'Halo admin LPK Saitama, saya ingin bertanya tentang Program Pelatihan Bahasa Jepang Gratis.';
