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
