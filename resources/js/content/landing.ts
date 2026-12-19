import type { LucideIcon } from 'lucide-react';
import {
    BookOpenText,
    BusFront,
    Cake,
    ClipboardList,
    Cookie,
    FileUp,
    Glasses,
    HandCoins,
    House,
    PencilLine,
    Ruler,
    ScrollText,
    SendHorizontal,
    ShieldCheck,
    UserPlus,
    UtensilsCrossed,
    Weight,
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
    { id: 'keunggulan', label: 'Benefit', longLabel: 'Benefit pelatihan' },
    { id: 'persyaratan', label: 'Syarat', longLabel: 'Persyaratan peserta' },
    { id: 'alur', label: 'Alur', longLabel: 'Alur pendaftaran' },
    { id: 'berkas', label: 'Berkas', longLabel: 'Berkas yang disiapkan' },
    { id: 'tentang', label: 'Tentang', longLabel: 'Tentang LPK Saitama' },
    { id: 'faq', label: 'FAQ', longLabel: 'Pertanyaan umum' },
];

type Feature = { icon: LucideIcon; title: string; body: string };

/** Jadwal gelombang yang sedang dibuka. Ganti di sini saat gelombang berikutnya. */
export const intake = {
    label: 'Gelombang 1 dimulai',
    date: 'Bulan Januari 2027',
};

/** Ringkasan program, dari poster resmi LPK. */
export const programSummary =
    'Pelatihan bahasa Jepang setara N5, budaya, dan pengenalan karier kerja ke Jepang';

/**
 * Benefit pelatihan, sesuai poster resmi LPK. Teks tampil sebagai
 * `lead` + `strong` (disorot) + `tail`. Item `featured` tampil paling menonjol.
 */
export type Benefit = {
    icon: LucideIcon;
    lead: string;
    strong: string;
    tail?: string;
    featured?: boolean;
};

export const benefits: Benefit[] = [
    { icon: House, lead: 'Disediakan', strong: 'tempat tinggal' },
    { icon: UtensilsCrossed, lead: 'Makan', strong: '3x sehari' },
    { icon: Cookie, lead: 'Snack', strong: '2x sehari' },
    { icon: BookOpenText, lead: 'Modul dan buku', strong: 'gratis' },
    { icon: PencilLine, lead: 'Alat tulis', strong: 'gratis' },
    { icon: BusFront, lead: 'Mendapat', strong: 'uang transport' },
    {
        icon: HandCoins,
        lead: 'Mendapat',
        strong: 'uang saku',
        tail: 'pelatihan',
        featured: true,
    },
];

/** Persyaratan calon peserta, sesuai poster resmi LPK. */
export const educationRequirement = 'SMA sederajat (SMA, SMK, atau MA)';

/** `both` dipakai jika syarat laki-laki dan perempuan sama. */
export type PhysicalRequirement = {
    icon: LucideIcon;
    label: string;
} & ({ male: string; female: string } | { both: string });

export const physicalRequirements: PhysicalRequirement[] = [
    { icon: Cake, label: 'Usia', both: '18–28 tahun' },
    {
        icon: Ruler,
        label: 'Tinggi badan',
        male: 'Minimal 160 cm (toleransi 2 cm)',
        female: 'Minimal 155 cm (toleransi 3 cm)',
    },
    {
        icon: Weight,
        label: 'Berat badan',
        male: 'Minimal 50 kg (toleransi 5 kg)',
        female: 'Minimal 40 kg (toleransi 5 kg)',
    },
    {
        icon: ShieldCheck,
        label: 'Tato & tindik',
        male: 'Tidak bertato dan tidak bertindik',
        female: 'Tidak bertato dan tidak bertindik. Hanya boleh tindik anting telinga yang wajar',
    },
    {
        icon: Glasses,
        label: 'Penglihatan',
        both: 'Boleh berkacamata, maksimal minus 3, dan bebas buta warna',
    },
    {
        icon: ScrollText,
        label: 'Catatan kriminal',
        both: 'Tidak memiliki catatan kriminal',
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

/** Fotokopi yang dibawa saat proses rekrutmen (poster resmi LPK). */
export const recruitmentCopies = [
    'KTP',
    'Kartu Keluarga (KK)',
    'Kartu BPJS Kesehatan',
    'Ijazah SMA/SMK/MA',
    'Transkrip nilai terakhir',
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
        a: 'Ya. Pendaftaran dan pelatihan bahasa Jepang dalam program ini tidak dipungut biaya. Selama pelatihan, peserta juga mendapat tempat tinggal, makan 3x sehari, modul, uang transport, dan uang saku. Waspadai pihak mana pun yang meminta uang atas nama program ini, dan konfirmasikan ke admin lewat WhatsApp resmi di halaman ini.',
    },
    {
        q: 'Siapa yang bisa mendaftar?',
        a: 'Lulusan SMA sederajat (SMA, SMK, atau MA) berusia 18–28 tahun yang memenuhi persyaratan fisik di bagian Persyaratan, serta memiliki dokumen kependudukan lengkap (KTP, KK, akta kelahiran).',
    },
    {
        q: 'Kapan pelatihan dimulai?',
        a: 'Gelombang 1 dimulai bulan Januari 2027. Jadwal dan lokasi kelas yang pasti diinformasikan tim LPK setelah pendaftaranmu diverifikasi.',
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
