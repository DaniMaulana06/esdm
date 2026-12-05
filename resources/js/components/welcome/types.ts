export interface WelcomeBanner {
    gambar: string;
    judul: string;
    subjudul?: string | null;
    posisi?: 'kiri-bawah' | 'kanan-atas' | null;
    alt?: string | null;
    sumber?: string | null;   
    sumberUrl?: string | null;
}

export interface BannerTinggi {
    hp: number;
    tablet: number;
    desktop: number;
}

/**
 * Rasio banner. Bisa satu nilai untuk semua layar ('3 / 2'),
 * atau per breakpoint: { hp, tablet, desktop }.
 */
export type BannerRasio = string | Partial<Record<'hp' | 'tablet' | 'desktop', string>>;
