<?php

/*
|--------------------------------------------------------------------------
| Banner Carousel Halaman Depan
|--------------------------------------------------------------------------
|
| Daftar foto yang tampil pada carousel di halaman welcome (/).
|
| Cara menambah / mengganti banner:
|   1. Simpan file foto di: public/images/welcome/banner/
|      Rasio disarankan 16:9 (mis. 1600x900), format WebP/JPG, < 300 KB.
|   2. Tambahkan satu entri pada array 'items' di bawah.
|   3. Tidak perlu menjalankan "npm run build" â€” file di public/ disajikan apa adanya.
|
| Field:
|   - gambar   : path dari root web (folder public/), diawali "/"
|   - judul    : judul yang tampil di atas foto
|   - subjudul : teks kecil di bawah judul (opsional)
|   - posisi   : "kiri-bawah" (default) atau "kanan-atas"
|   - alt      : teks alternatif untuk pembaca layar (opsional, default = judul)
|
| Rasio foto yang disarankan: 3:2 (mis. 1600x1066), format WebP, < 300 KB.
| Foto ditampilkan memenuhi frame (object-cover). Tinggi frame diatur pada
| kunci 'tinggi' di bawah â€” sesuaikan agar foto tidak terpotong.
|
*/

return [
    /*
    |--------------------------------------------------------------------------
    | Tinggi Area Banner (piksel)
    |--------------------------------------------------------------------------
    |
    | Ubah angka di bawah untuk membuat banner lebih tinggi atau lebih pendek.
    |   hp      : layar < 640px
    |   tablet  : layar 640px - 1023px
    |   desktop : layar >= 1024px
    |
    | Foto contoh di folder ini berukuran 1600x1066 (rasio 3:2). Agar foto
    | tampil UTUH di desktop, tinggi frame harus = lebar frame / 1.5.
    | Lebar frame desktop mengikuti container (max-w-7xl - padding):
    |   layar 1366px -> lebar frame 1216px -> tinggi pas +-810px
    |   layar 1920px -> lebar frame 1216px -> tinggi pas +-810px
    | (container berhenti melebar di 1280px, jadi 810px cukup untuk desktop)
    |
    | Semakin besar angkanya, semakin sedikit bagian foto yang terpotong.
    |
    | TIPS: kalau ingin foto SELALU utuh di semua ukuran layar tanpa menghitung
    | manual, isi 'rasio' di bawah dengan '3 / 2' (lihat penjelasan).
    |
    */
    'tinggi' => [
        'hp' => 224,
        'tablet' => 288,
        'desktop' => 600,
    ],

    /*
    |--------------------------------------------------------------------------
    | Mode Rasio (opsional)
    |--------------------------------------------------------------------------
    |
    | Kosongkan (null) untuk memakai 'tinggi' di atas.
    | Isi dengan rasio foto, contoh '3 / 2', agar tinggi banner otomatis
    | mengikuti lebar layar dan foto tidak terpotong sama sekali.
    | Konsekuensinya banner jadi lebih tinggi (di desktop +-810px).
    |
    */
    'rasio' => '16 / 4',

    'items' => [
        [
            'gambar' => '/images/welcome/banner/sumurminyak.webp',
            'judul' => 'Peninjauan Sumur Minyak Masyarakat',
            'subjudul' => 'Sumur minyak masyarakat di Kabupaten Musi Rawas, Sumatera Selatan.',
            'posisi' => 'kiri-bawah',
            'sumber' => '@pemprov_sumsel',
            'sumberUrl' => 'https://www.instagram.com/pemprov_sumateraselatan/'
        ],
        [
            'gambar' => '/images/welcome/banner/motor.webp',
            'judul' => 'Pompa Sumur Tradisional',
            'subjudul' => 'Sumur minyak masyarakat yang digerakkan dengan sepeda motor.',
            'posisi' => 'kiri-bawah',
            'sumber' => '@pemprov_sumsel',
            'sumberUrl' => 'https://www.instagram.com/pemprov_sumateraselatan/'
        ],
        [
            'gambar' => '/images/welcome/banner/sumurminyak3.webp',
            'judul' => 'Kunjungan Teknis di Lokasi Sumur',
            // 'subjudul' => 'Tim Dinas ESDM mendampingi pengelola sumur minyak masyarakat.',
            'posisi' => 'kiri-bawah',
            'sumber' => '@pemprov_sumsel',
            'sumberUrl' => 'https://www.instagram.com/pemprov_sumateraselatan/'
        ],
        [
            'gambar' => '/images/welcome/banner/pakgub.webp',
            'judul' => 'Dukungan Pemerintah Daerah',
            'subjudul' => 'Gubernur Sumatera Selatan pada kegiatan pengiriman minyak bumi.',
            'posisi' => 'kiri-bawah',
            'sumber' => '@pemprov_sumsel',
            'sumberUrl' => 'https://www.instagram.com/pemprov_sumateraselatan/'
        ],
        [
            'gambar' => '/images/welcome/banner/sumurminyak2.webp',
            // 'judul' => 'Minyak Bumi Mengalir dari Sumur',
            // 'subjudul' => 'Hasil produksi ditampung pada bak penampungan.',
            'posisi' => 'kiri-bawah',
            'sumber' => '@pemprov_sumsel',
            'sumberUrl' => 'https://www.instagram.com/pemprov_sumateraselatan/'
        ],
        [
            'gambar' => '/images/welcome/banner/pakgub2.webp',
            // 'judul' => 'Peninjauan Drum Penampung Minyak',
            // 'subjudul' => 'Pemerintah provinsi meninjau langsung hasil produksi sumur masyarakat.',
            'posisi' => 'kiri-bawah',
            'sumber' => '@pemprov_sumsel',
            'sumberUrl' => 'https://www.instagram.com/pemprov_sumateraselatan/'
        ],
        [
            'gambar' => '/images/welcome/banner/pakkadis.webp',
            'judul' => 'Koordinasi di Lapangan',
            'subjudul' => 'Gubernur Provinsi SUMSEL didampingi Kepala Dinas ESDM SUMSEL',
            'posisi' => 'kiri-bawah',
            'sumber' => '@pemprov_sumsel',
            'sumberUrl' => 'https://www.instagram.com/pemprov_sumateraselatan/'
        ],
    ],
];


