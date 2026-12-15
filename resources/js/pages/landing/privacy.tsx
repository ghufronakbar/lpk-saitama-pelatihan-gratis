import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { whatsAppGreeting } from '@/content/landing';
import PublicLayout from '@/layouts/public-layout';
import { formatPhone, whatsAppUrl } from '@/lib/phone';
import type { Contact } from '@/types';

type Props = { contact: Contact; legalName: string; updatedAt: string };

/*
 * TODO-KONTEN: draf kebijakan privasi. WAJIB ditinjau manajemen/legal LPK
 * sebelum go-live (docs/teknis/04-keamanan.md). Bagian yang masih menunggu
 * keputusan: masa retensi (Q-08) dan apakah data diteruskan ke mitra.
 */
export default function Privacy({ contact, legalName, updatedAt }: Props) {
    const wa = whatsAppUrl(contact.whatsapp, whatsAppGreeting);

    return (
        <PublicLayout contact={contact}>
            <Head title="Kebijakan Privasi" />
            <article className="mx-auto max-w-3xl px-6 py-14 sm:px-10 sm:py-20">
                <p className="text-sm font-bold tracking-[0.2em] text-momiji-500 uppercase dark:text-sun-400">
                    Kebijakan privasi
                </p>
                <h1 className="mt-2 text-3xl font-extrabold tracking-tight text-navy-800 sm:text-4xl dark:text-white">
                    Bagaimana kami menjaga datamu
                </h1>
                <p className="mt-3 text-sm text-muted-foreground">
                    Terakhir diperbarui: {updatedAt}
                </p>
                <p className="mt-6 leading-relaxed text-muted-foreground">
                    Kebijakan ini menjelaskan data apa yang dikumpulkan saat
                    kamu mendaftar Program Pelatihan Bahasa Jepang Gratis, untuk
                    apa data itu dipakai, dan apa hakmu, sesuai Undang-Undang
                    Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU
                    PDP).
                </p>

                <Block title="1. Siapa kami">
                    <p>
                        Website ini dikelola oleh <strong>{legalName}</strong>{' '}
                        (LPK Saitama), {contact.address}. Kami adalah pengendali
                        data pribadi yang kamu kirim lewat website ini.
                    </p>
                </Block>

                <Block title="2. Data yang kami kumpulkan">
                    <ul>
                        <li>
                            <strong>Data akun:</strong> nama lengkap, email,
                            nomor WhatsApp, dan kata sandi (disimpan dalam
                            bentuk acak/hash, tidak bisa dibaca siapa pun).
                        </li>
                        <li>
                            <strong>Data diri:</strong> NIK, tempat dan tanggal
                            lahir, alamat sesuai KTP, alamat domisili, jenis
                            kelamin, pendidikan terakhir, dan asal sekolah.
                        </li>
                        <li>
                            <strong>Data fisik dan kesehatan:</strong> tinggi
                            dan berat badan, bekas luka/tato/tindik, keloid,
                            skoliosis atau kaki X/O, riwayat patah tulang,
                            kondisi mata, penyakit berat/menular, serta riwayat
                            asma/TBC. Data kesehatan termasuk{' '}
                            <em>data pribadi spesifik</em> menurut UU PDP, jadi
                            kami perlakukan dengan perlindungan ekstra.
                        </li>
                        <li>
                            <strong>Berkas:</strong> foto atau scan KTP, Kartu
                            Keluarga, akta kelahiran, kartu BPJS beserta
                            nomornya, dan ijazah terakhir.
                        </li>
                        <li>
                            <strong>Data teknis:</strong> cookie sesi login dan
                            alamat IP, dipakai untuk keamanan akun (misalnya
                            membatasi percobaan login).
                        </li>
                    </ul>
                </Block>

                <Block title="3. Untuk apa data dipakai">
                    <ul>
                        <li>
                            Memeriksa dan menyeleksi pendaftaran program ini.
                        </li>
                        <li>
                            Menghubungimu lewat WhatsApp atau email tentang
                            status pendaftaran dan tahap berikutnya.
                        </li>
                        <li>Menjaga keamanan akun dan website.</li>
                    </ul>
                    <p>
                        Datamu <strong>tidak dijual</strong> dan tidak dipakai
                        untuk iklan. Kami memproses data berdasarkan{' '}
                        <strong>persetujuanmu</strong>, yang kamu berikan saat
                        mengirim formulir pendaftaran.
                    </p>
                </Block>

                <Block title="4. Siapa yang bisa melihat datamu">
                    <p>
                        Hanya admin LPK Saitama yang berwenang. Kami tidak
                        membagikan datamu kepada pihak lain, kecuali diwajibkan
                        oleh hukum atau dengan persetujuanmu terlebih dahulu.
                    </p>
                </Block>

                <Block title="5. Penyimpanan dan keamanan">
                    <ul>
                        <li>Koneksi ke website dilindungi HTTPS.</li>
                        <li>
                            Berkas disimpan di folder privat server yang tidak
                            bisa dibuka lewat link publik, hanya oleh admin yang
                            sudah login.
                        </li>
                        <li>
                            Akses admin dibatasi dan setiap perubahan status
                            pendaftaran tercatat.
                        </li>
                    </ul>
                    <p>
                        Data disimpan selama dibutuhkan untuk program ini dan
                        sesuai kebijakan retensi LPK Saitama. Setelah itu, data
                        dan berkas dihapus.
                    </p>
                </Block>

                <Block title="6. Hak-hakmu">
                    <p>Sesuai UU PDP, kamu berhak untuk:</p>
                    <ul>
                        <li>mengetahui dan meminta salinan datamu,</li>
                        <li>memperbaiki data yang salah,</li>
                        <li>meminta datamu dihapus, dan</li>
                        <li>
                            menarik persetujuan. Akibatnya, pendaftaranmu tidak
                            dapat diproses lebih lanjut.
                        </li>
                    </ul>
                    <p>
                        Ajukan permintaan lewat WhatsApp admin di bawah. Kami
                        akan memastikan identitasmu sebelum memproses
                        permintaan.
                    </p>
                </Block>

                <Block title="7. Jika terjadi insiden">
                    <p>
                        Jika terjadi kegagalan pelindungan data pribadi, kami
                        akan memberi tahu kamu secara tertulis paling lambat 3 ×
                        24 jam sejak insiden diketahui, sesuai UU PDP.
                    </p>
                </Block>

                <Block title="8. Cookie">
                    <p>
                        Kami hanya memakai cookie yang diperlukan agar website
                        berfungsi: sesi login, token keamanan, dan pilihan
                        tampilan (terang/gelap). Tidak ada cookie iklan atau
                        pelacak pihak ketiga.
                    </p>
                </Block>

                <Block title="9. Perubahan kebijakan">
                    <p>
                        Kebijakan ini bisa diperbarui. Tanggal pembaruan
                        terakhir selalu tercantum di bagian atas halaman ini.
                    </p>
                </Block>

                <Block title="10. Hubungi kami">
                    <p>
                        Pertanyaan atau permintaan terkait data pribadi:{' '}
                        <a
                            href={wa}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="font-semibold text-navy-700 underline underline-offset-4 dark:text-sun-400"
                        >
                            WhatsApp {formatPhone(contact.whatsapp)}
                        </a>
                        .
                    </p>
                </Block>
            </article>
        </PublicLayout>
    );
}

function Block({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="mt-10">
            <h2 className="text-xl font-bold text-navy-800 dark:text-white">
                {title}
            </h2>
            <div className="mt-3 space-y-3 leading-relaxed text-muted-foreground [&_li]:pl-1 [&_strong]:text-foreground [&_ul]:list-disc [&_ul]:space-y-2 [&_ul]:pl-5">
                {children}
            </div>
        </section>
    );
}
