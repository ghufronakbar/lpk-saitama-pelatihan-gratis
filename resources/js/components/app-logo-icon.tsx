import type { ImgHTMLAttributes } from 'react';

import lpkLogo from '../../images/brand/lpk-saitama.webp';

/**
 * Logo LPK Saitama (persegi). Menggantikan ikon SVG bawaan starter kit.
 * Sumber: ptsaitama.com — lihat docs/riset/05-profil-lpk-saitama.md.
 */
export default function AppLogoIcon({
    alt = 'Logo LPK Saitama',
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            src={lpkLogo}
            alt={alt}
            width={256}
            height={256}
            decoding="async"
            {...props}
        />
    );
}
