<?php

namespace App\Services;

use App\Services\LaporanMonitoringService;
use App\Models\Bku;
use App\Models\LaporanHarian;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;

class DashboardPdfService
{
    public function generate(
        User $user,
        string $startDate,
        string $endDate,
        $bkuId = null,
        $kontrakId = null,
        ?LaporanMonitoringService $monitoring = null
    ) {
        $rekapBku = $this->buildProductionRecap(
            $user,
            $startDate,
            $endDate,
            $bkuId,
            $kontrakId
        );

        $totalProduksi = $rekapBku->sum('total_produksi');
        $totalLifting = $rekapBku->sum('total_lifting');

        $dates = collect(
            CarbonPeriod::create(
                Carbon::parse($startDate)->startOfDay(),
                Carbon::parse($endDate)->startOfDay()
            )
        );

        $rekapPages = $this->paginateRecap(
            $rekapBku,
            $dates,
            28 // perkiraan jumlah baris per halaman
        );

        $data = [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'rekapPages' => $rekapPages,
            'totalProduksi' => $totalProduksi,
            'totalLifting' => $totalLifting,
            'logoSrc' => $this->watermarkSource(),
        ];

        $pdf = Pdf::loadView('pdf.dashboard', $data)
            ->setPaper('a4', 'landscape');

        // Beberapa hosting membatasi direktori sementara, chroot, atau
        // koneksi keluar. Set eksplisit agar dompdf tidak gagal diam-diam.
        $pdf->setOption([
            'chroot' => base_path(),
            'temp_dir' => $this->writableDirectory(storage_path('app/dompdf')),
            'font_dir' => $this->writableDirectory(storage_path('fonts')),
            'isRemoteEnabled' => false,
        ]);

        return $pdf;
    }

    /**
     * Siapkan logo watermark berukuran kecil sebagai data URI.
     *
     * Logo asli berukuran 1080x1080 dipakai dompdf di setiap halaman
     * (position: fixed) sehingga memori dan waktu render membengkak.
     * Versi kecil ini dipakai ulang lewat cache di storage.
     */
    private function watermarkSource(): ?string
    {
        $source = public_path('images/logo_sumsel.png');

        if (!is_file($source) || !is_readable($source)) {
            return null;
        }

        $cached = storage_path('app/dompdf/watermark.png');

        if (!function_exists('imagecreatefrompng') || !function_exists('imagepng')) {
            // Tanpa GD, dompdf masih bisa membaca PNG apa adanya.
            return $this->imageDataUri($source);
        }

        $sourceModified = @filemtime($source);
        $cacheModified = is_file($cached) ? @filemtime($cached) : false;

        if ($cacheModified === false || $sourceModified === false || $cacheModified < $sourceModified) {
            $this->writableDirectory(dirname($cached));

            $image = @imagecreatefrompng($source);

            if ($image !== false) {
                $maxSize = 600;
                $width = imagesx($image);
                $height = imagesy($image);
                $ratio = min($maxSize / max($width, 1), $maxSize / max($height, 1), 1);

                $newWidth = max(1, (int) round($width * $ratio));
                $newHeight = max(1, (int) round($height * $ratio));

                $resized = imagecreatetruecolor($newWidth, $newHeight);
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 0, 0, 0, 127));
                imagealphablending($resized, true);
                imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                @imagepng($resized, $cached, 9);

                imagedestroy($image);
                imagedestroy($resized);
            }
        }

        return $this->imageDataUri(is_file($cached) ? $cached : $source);
    }

    private function imageDataUri(string $path): ?string
    {
        $contents = @file_get_contents($path);

        if ($contents === false) {
            return null;
        }

        return 'data:image/png;base64,' . base64_encode($contents);
    }

    private function writableDirectory(string $path): string
    {
        if (!is_dir($path)) {
            @mkdir($path, 0775, true);
        }

        return $path;
    }

    private function paginateRecap($rekapBku, $dates, int $rowsPerPage = 18): array
    {
        $pages = [];
        $currentPage = [];
        $remainingRows = $rowsPerPage;
        $bkuIndex = 0;

        foreach ($rekapBku->values() as $bkuIndex => $bku) {
            $remainingDates = $dates->values();

            while ($remainingDates->isNotEmpty()) {
                $take = min($remainingRows, $remainingDates->count());

                $currentPage[] = [
                    'bku' => $bku,
                    'nomor' => $bkuIndex + 1,
                    'dates' => $remainingDates->take($take)->values(),
                ];

                $remainingDates = $remainingDates->slice($take)->values();
                $remainingRows -= $take;

                if ($remainingRows === 0) {
                    $pages[] = $currentPage;

                    $currentPage = [];
                    $remainingRows = $rowsPerPage;
                }
            }
        }

        if (!empty($currentPage)) {
            $pages[] = $currentPage;
        }

        return $pages;
    }

    private function buildProductionRecap(
        User $user,
        string $startDate,
        string $endDate,
        $bkuId = null,
        $kontrakId = null
    ) {
        // ambil data bku beserta kontrak dan jumlah sumur
        $bkuQuery = Bku::query()
            ->with([
                'bkuKontraks' => function ($query) use ($kontrakId) {
                    if ($kontrakId) {
                        $query->where('kontrak_id', $kontrakId);
                    }

                    $query->with([
                        'kontrak',
                        'sumurs',
                    ]);
                },
            ])
            ->orderBy('nama');

        if ($user->isOperatorBku()) {
            $bkuQuery->where('id', $user->bku_id);
        }

        if ($bkuId) {
            $bkuQuery->where('id', $bkuId);
        }

        $bkus = $bkuQuery->get();

        //ambil rekap laporan berdasarkan bku, kontrak dan tanggal
        $laporanQuery = LaporanHarian::query()
            ->whereBetween('tanggal', [$startDate, $endDate]);

        $this->applyLaporanScope(
            $laporanQuery,
            $user,
            $bkuId,
            $kontrakId
        );

        $laporan = $laporanQuery
            ->join(
                'bku_kontrak',
                'laporan_harian.bku_kontrak_id',
                '=',
                'bku_kontrak.id'
            )
            ->join(
                'kontrak',
                'bku_kontrak.kontrak_id',
                '=',
                'kontrak.id'
            )
            ->selectRaw('
                bku_kontrak.bku_id as bku_id,
                bku_kontrak.kontrak_id as kontrak_id,
                kontrak.nama as nama_kontrak,
                DATE(laporan_harian.tanggal) as tanggal,
                SUM(laporan_harian.total_produksi) as total_produksi,
                SUM(laporan_harian.total_lifting) as total_lifting
            ')
            ->groupBy(
                'bku_kontrak.bku_id',
                'bku_kontrak.kontrak_id',
                'kontrak.nama',
                'tanggal'
            )
            ->get();

        //susun data rekapitulasi setiap bku
        return $bkus->map(function ($bku) use ($laporan) {

            $sumurPertamina = 0;
            $sumurMedco = 0;
            $sumurSeleraya = 0;

            foreach ($bku->bkuKontraks as $bkuKontrak) {
                $namaKontrak = strtolower(
                    $bkuKontrak->kontrak?->nama ?? ''
                );

                if (str_contains($namaKontrak, 'pertamina')) {
                    $sumurPertamina += $bkuKontrak->sumurs->count();
                }

                if (str_contains($namaKontrak, 'medco')) {
                    $sumurMedco += $bkuKontrak->sumurs->count();
                }

                if (str_contains($namaKontrak, 'seleraya')) {
                    $sumurSeleraya += $bkuKontrak->sumurs->count();
                }
            }

            // ambil laporan milik bku
            $laporanBku = $laporan->where('bku_id', $bku->id);

            //kelompokan laporan berdasarkan tanggal
            $harian = [];

            foreach ($laporanBku as $item) {
                $tanggal = Carbon::parse($item->tanggal)->format('Y-m-d');

                $namaKontrak = strtolower($item->nama_kontrak);

                if (!isset($harian[$tanggal])) {
                    $harian[$tanggal] = [
                        'produksi_pertamina' => 0,
                        'produksi_medco' => 0,
                        'produksi_seleraya' => 0,

                        'lifting_pertamina' => 0,
                        'lifting_medco' => 0,
                        'lifting_seleraya' => 0,
                    ];
                }

                if (str_contains($namaKontrak, 'pertamina')) {
                    $harian[$tanggal]['produksi_pertamina'] +=
                        (float) $item->total_produksi;

                    $harian[$tanggal]['lifting_pertamina'] +=
                        (float) $item->total_lifting;
                }

                if (str_contains($namaKontrak, 'medco')) {
                    $harian[$tanggal]['produksi_medco'] +=
                        (float) $item->total_produksi;

                    $harian[$tanggal]['lifting_medco'] +=
                        (float) $item->total_lifting;
                }

                if (str_contains($namaKontrak, 'seleraya')) {
                    $harian[$tanggal]['produksi_seleraya'] +=
                        (float) $item->total_produksi;
                
                    $harian[$tanggal]['lifting_seleraya'] +=
                        (float) $item->total_lifting;
                }
            }

            //hitung total produksi dan lifting

            $totalProduksi = $laporanBku->sum('total_produksi');
            $totalLifting = $laporanBku->sum('total_lifting');

            return [
                'id' => $bku->id,
                'nama' => $bku->nama,
                'penetapan' => $bku->penetapan,

                'sumur_pertamina' => $sumurPertamina,
                'sumur_medco' => $sumurMedco,
                'sumur_seleraya' => $sumurSeleraya,

                'total_produksi' => $totalProduksi,
                'total_lifting' => $totalLifting,

                'harian' => $harian,
            ];
        });
    }

    private function applyLaporanScope(
        Builder $query,
        User $user,
        $bkuId,
        $kontrakId
    ): void {
        if ($user->isOperatorBku()) {
            $query->whereHas(
                'bkuKontrak',
                fn(Builder $q) => $q->where('bku_id', $user->bku_id)
            );
        }

        if ($bkuId) {
            $query->whereHas(
                'bkuKontrak',
                fn(Builder $q) => $q->where('bku_id', $bkuId)
            );
        }

        if ($kontrakId) {
            $query->whereHas(
                'bkuKontrak',
                fn(Builder $q) => $q->where('kontrak_id', $kontrakId)
            );
        }
    }
}
