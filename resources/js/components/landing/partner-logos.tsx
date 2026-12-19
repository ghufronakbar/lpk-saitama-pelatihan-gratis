import lpkSaitama from '../../../images/brand/lpk-saitama.webp';
import ayaka from '../../../images/logos/ayaka.webp';
import imJapan from '../../../images/logos/im-japan.webp';
import kemnaker from '../../../images/logos/kemnaker.webp';
import kp2mi from '../../../images/logos/kp2mi.webp';
import ptSaitama from '../../../images/logos/pt-saitama.webp';

/** Baris atas: perusahaan induk, kementerian, dan mitra Jepang. */
const partners = [
    {
        src: ptSaitama,
        alt: 'PT Saitama Juara Mendunia',
        width: 410,
        height: 112,
    },
    {
        src: kp2mi,
        alt: 'Kementerian Pelindungan Pekerja Migran Indonesia (KP2MI)',
        width: 299,
        height: 112,
    },
    {
        src: kemnaker,
        alt: 'Kementerian Ketenagakerjaan Republik Indonesia',
        width: 195,
        height: 67,
    },
    { src: imJapan, alt: 'IM Japan', width: 280, height: 112 },
];

/** Baris bawah: lembaga pelatihan penyelenggara. */
const institutes = [
    {
        src: lpkSaitama,
        width: 256,
        height: 256,
        name: 'LPK Saitama Magelang',
        tagline: 'Spesialis dan Mitra Terbaik IM Japan No. 1 di Indonesia',
    },
    {
        src: ayaka,
        width: 115,
        height: 128,
        name: 'LPK Ayaka Jossei Center',
        tagline: 'LPK SO Resmi dan Terakreditasi',
    },
];

/**
 * Deret logo di hero, mengikuti poster resmi LPK. Kartunya selalu putih
 * (juga di mode gelap) karena logo-logo ini dibuat untuk latar terang.
 */
export default function PartnerLogos() {
    return (
        <div className="mx-auto w-full max-w-3xl rounded-2xl bg-white px-4 py-4 shadow-sm ring-1 ring-navy-100 sm:px-6 dark:ring-0">
            <ul className="grid grid-cols-2 place-items-center gap-x-4 gap-y-3 sm:flex sm:flex-wrap sm:justify-center sm:gap-x-7">
                {partners.map((logo) => (
                    <li key={logo.alt}>
                        <img
                            src={logo.src}
                            alt={logo.alt}
                            width={logo.width}
                            height={logo.height}
                            decoding="async"
                            className="h-8 w-auto sm:h-9 lg:h-10"
                        />
                    </li>
                ))}
            </ul>

            <ul className="mt-4 flex flex-col gap-3 border-t border-navy-100 pt-4 sm:flex-row sm:justify-center sm:gap-8">
                {institutes.map((institute) => (
                    <li
                        key={institute.name}
                        className="flex items-center gap-3 text-left"
                    >
                        <img
                            src={institute.src}
                            alt={`Logo ${institute.name}`}
                            width={institute.width}
                            height={institute.height}
                            decoding="async"
                            className="size-11 shrink-0 object-contain sm:size-12"
                        />
                        <span className="leading-tight">
                            <span className="block text-sm font-extrabold text-navy-800 uppercase">
                                {institute.name}
                            </span>
                            <span className="mt-0.5 block max-w-60 text-xs text-neutral-600">
                                {institute.tagline}
                            </span>
                        </span>
                    </li>
                ))}
            </ul>
        </div>
    );
}
