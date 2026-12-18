<?php

namespace App\Http\Controllers;

use App\Http\Requests\FilterDashboardRequest;
use App\Models\Bku;
use App\Models\BkuKontrak;
use App\Models\Kontrak;
use App\Models\LaporanHarian;
use App\Models\Sumur;
use App\Models\User;
use App\Services\DashboardPdfService;
use App\Services\LaporanMonitoringService;
use App\Services\LaporanTerlambatService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /** Laporan terlewat baru ditampilkan ke operator setelah melewati N hari. */
    private const HARI_MASA_TENGGANG_LAPORAN = 7;

    public function index(
        FilterDashboardRequest $request,
        LaporanMonitoringService $monitoring,
        LaporanTerlambatService $disiplinPelaporan,
    ): Response {
        $user = $request->user();

        $startDate = $request->validated('start_date')
            ?? now()->startOfMonth()->toDateString();

        $endDate = $request->validated('end_date')
            ?? now()->toDateString();

        $bkuId = $request->validated('bku_id');
        $kontrakId = $request->validated('kontrak_id');

        $laporanQuery = $this->buildLaporanQuery($user, $startDate, $endDate, $bkuId, $kontrakId);

        $reporting = $this->buildReportingStatus($user);

        return Inertia::render('Dashboard', [
            'stats' => $this->buildStats($laporanQuery, $user, $bkuId, $kontrakId),

            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'bku_id' => $bkuId,
                'kontrak_id' => $kontrakId,
            ],

            'bkus' => $this->getBkus($user),
            'kontraks' => $this->getKontraks($user, $bkuId),
            'bkuBelumLapor' => $monitoring->getBkuBelumLapor(),

            'disiplinPelaporan' => $disiplinPelaporan->hitung(
                $user,
                $startDate,
                $endDate,
                $bkuId ? (int) $bkuId : null,
                $kontrakId ? (int) $kontrakId : null,
            ),

            'productionChart' => $this->getProductionChart($laporanQuery),
            'productionLiftingChart' => $this->getProductionLiftingChart($laporanQuery),
            'productionMonthlyChart' => $this->getProductionMonthlyChart($user, $bkuId, $kontrakId),
            'productionByBku' => $this->getProductionByBku($laporanQuery),

            'reportingStatus' => $reporting['status'],
            'missingReports' => $reporting['missing'],

            'latestReports' => $this->getLatestReports($laporanQuery),
            'missingDatesForOperator' => $this->getMissingDatesForOperator($user, $monitoring),

            'total_sumur' => $this->getTotalSumur(),
        ]);
    }

    /**
     * Scope laporan: operator BKU hanya BKU miliknya, plus filter BKU & kontrak.
     */
    private function applyLaporanScope(Builder $query, User $user, $bkuId, $kontrakId): void
    {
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

    /**
     * Query dasar laporan (rentang tanggal + scope user + filter).
     */
    private function buildLaporanQuery(User $user, string $startDate, string $endDate, $bkuId, $kontrakId): Builder
    {
        $query = LaporanHarian::query()
            ->whereBetween('tanggal', [$startDate, $endDate]);

        $this->applyLaporanScope($query, $user, $bkuId, $kontrakId);

        return $query;
    }

    /**
     * KPI: total BKU, total kontrak, rata-rata produksi & lifting.
     */
    private function buildStats(Builder $laporanQuery, User $user, $bkuId, $kontrakId): array
    {
        $totalProduksi = (clone $laporanQuery)->sum('total_produksi');
        $totalLifting = (clone $laporanQuery)->sum('total_lifting');

        $jumlahHari = (clone $laporanQuery)
            ->select('tanggal')
            ->distinct()
            ->count();

        $averageProduksi = $jumlahHari > 0
            ? $totalProduksi / $jumlahHari
            : 0;

        $averageLifting = $jumlahHari > 0
            ? $totalLifting / $jumlahHari
            : 0;

        // Total BKU
        $bkuQuery = Bku::query();

        if ($user->isOperatorBku()) {
            $bkuQuery->where('id', $user->bku_id);
        }

        if ($bkuId) {
            $bkuQuery->where('id', $bkuId);
        }

        $totalBku = $bkuQuery->count();

        // Total kontrak
        $bkuKontrakQuery = BkuKontrak::query();

        if ($user->isOperatorBku()) {
            $bkuKontrakQuery->where('bku_id', $user->bku_id);
        }

        if ($bkuId) {
            $bkuKontrakQuery->where('bku_id', $bkuId);
        }

        if ($kontrakId) {
            $bkuKontrakQuery->where('kontrak_id', $kontrakId);
        }

        $totalKontrak = $bkuKontrakQuery
            ->distinct('kontrak_id')
            ->count('kontrak_id');

        return [
            'total_bku' => $totalBku,
            'total_kontrak' => $totalKontrak,
            'average_produksi' => round($averageProduksi, 2),
            'average_lifting' => round($averageLifting, 2),
        ];
    }

    /**
     * Grafik produksi harian.
     */
    private function getProductionChart(Builder $laporanQuery): Collection
    {
        return (clone $laporanQuery)
            ->selectRaw('DATE(tanggal) as tanggal')
            ->selectRaw('SUM(total_produksi) as total_produksi')
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get()
            ->map(fn($item) => [
                'tanggal' => $item->tanggal,
                'total_produksi' => (float) $item->total_produksi,
            ])
            ->values();
    }

    /**
     * Data produksi vs lifting per tanggal dan kontrak.
     */
    private function getProductionLiftingChart(Builder $laporanQuery): Collection
    {
        return (clone $laporanQuery)
            ->join('bku_kontrak', 'laporan_harian.bku_kontrak_id', '=', 'bku_kontrak.id')
            ->join('kontrak', 'bku_kontrak.kontrak_id', '=', 'kontrak.id')
            ->selectRaw('DATE(laporan_harian.tanggal) as tanggal')
            ->addSelect('kontrak.id as kontrak_id', 'kontrak.nama as kontrak')
            ->selectRaw('SUM(laporan_harian.total_produksi) as total_produksi')
            ->selectRaw('SUM(laporan_harian.total_lifting) as total_lifting')
            ->groupBy('tanggal', 'kontrak.id', 'kontrak.nama')
            ->orderBy('tanggal')
            ->orderBy('kontrak.nama')
            ->get()
            ->map(fn($item) => [
                'tanggal' => $item->tanggal,
                'kontrak_id' => (int) $item->kontrak_id,
                'kontrak' => $item->kontrak,
                'total_produksi' => (float) $item->total_produksi,
                'total_lifting' => (float) $item->total_lifting,
            ])
            ->values();
    }

    /**
     * Grafik produksi vs lifting per bulan (12 bulan, total semua BKU).
     */
    private function getProductionMonthlyChart(User $user, $bkuId, $kontrakId): Collection
    {
        $chartStart = now()->startOfMonth()->subMonthNoOverflow(11);
        $chartEnd = now()->endOfMonth();

        $monthlyQuery = LaporanHarian::query()
            ->whereBetween('tanggal', [$chartStart->toDateString(), $chartEnd->toDateString()]);

        $this->applyLaporanScope($monthlyQuery, $user, $bkuId, $kontrakId);

        $driver = DB::connection()->getDriverName();

        $yearExpression = $driver === 'sqlite'
            ? "CAST(strftime('%Y', tanggal) AS INTEGER)"
            : 'YEAR(tanggal)';

        $monthExpression = $driver === 'sqlite'
            ? "CAST(strftime('%m', tanggal) AS INTEGER)"
            : 'MONTH(tanggal)';

        $monthlyRows = $monthlyQuery
            ->selectRaw("$yearExpression as tahun")
            ->selectRaw("$monthExpression as bulan")
            ->selectRaw('SUM(total_produksi) as total_produksi')
            ->selectRaw('SUM(total_lifting) as total_lifting')
            ->groupBy('tahun', 'bulan')
            ->get()
            ->keyBy(fn($row) => sprintf(
                '%04d-%02d',
                $row->tahun,
                $row->bulan
            ));

        // Isi semua bulan (bulan tanpa data = 0) agar grafik tidak bolong
        return collect(range(0, 11))
            ->map(function ($i) use ($chartStart, $monthlyRows) {
                $month = $chartStart->copy()->addMonths($i);
                $key = $month->format('Y-m');
                $row = $monthlyRows->get($key);

                return [
                    'bulan' => $key,
                    'total_produksi' => (float) ($row->total_produksi ?? 0),
                    'total_lifting' => (float) ($row->total_lifting ?? 0),
                ];
            })
            ->values();
    }

    /**
     * Produksi berdasarkan BKU.
     */
    private function getProductionByBku(Builder $laporanQuery): Collection
    {
        return (clone $laporanQuery)
            ->join(
                'bku_kontrak',
                'laporan_harian.bku_kontrak_id',
                '=',
                'bku_kontrak.id'
            )
            ->join(
                'bku',
                'bku_kontrak.bku_id',
                '=',
                'bku.id'
            )
            ->select(
                'bku.id',
                'bku.nama'
            )
            ->selectRaw(
                'SUM(laporan_harian.total_produksi) as total_produksi'
            )
            ->groupBy(
                'bku.id',
                'bku.nama'
            )
            ->orderByDesc('total_produksi')
            ->get()
            ->map(fn($item) => [
                'id' => $item->id,
                'nama' => $item->nama,
                'total_produksi' => (float) $item->total_produksi,
            ])
            ->values();
    }

    /**
     * Data BKU untuk filter.
     */
    private function getBkus(User $user): Collection
    {
        $bkusQuery = Bku::query()
            ->select('id', 'nama')
            ->orderBy('nama');

        if ($user->isOperatorBku()) {
            $bkusQuery->where('id', $user->bku_id);
        }

        return $bkusQuery->get();
    }

    /**
     * Data kontrak untuk filter.
     */
    private function getKontraks(User $user, $bkuId): Collection
    {
        $kontraksQuery = Kontrak::query()
            ->select('id', 'nama')
            ->orderBy('nama');

        if ($user->isOperatorBku()) {
            $kontraksQuery->whereHas(
                'bkuKontraks',
                fn(Builder $query) =>
                    $query->where('bku_id', $user->bku_id)
            );
        }

        if ($bkuId) {
            $kontraksQuery->whereHas(
                'bkuKontraks',
                fn(Builder $query) =>
                    $query->where('bku_id', $bkuId)
            );
        }

        return $kontraksQuery->get();
    }

    /**
     * Status pelaporan hari ini.
     *
     * Satu BKU dianggap "sudah melapor" apabila SEMUA kontraknya
     * sudah memiliki laporan untuk hari ini.
     *
     * @return array{status: array, missing: Collection}
     */
    private function buildReportingStatus(User $user): array
    {
        $today = now()->toDateString();

        $reportingBkusQuery = Bku::query()
            ->withCount([
                'bkuKontraks as total_kontrak' => function ($query) use ($today) {
                    $query->whereDate('created_at', '<', $today);
                },
                'bkuKontraks as kontrak_sudah_melapor' => function ($query) use ($today) {
                    $query->whereDate('created_at', '<', $today)
                        ->whereHas(
                            'laporanHarians',
                            fn($reportQuery) =>
                                $reportQuery->whereDate('tanggal', $today)
                        );
                },
            ])
            ->with([
                'bkuKontraks' => function ($query) use ($today) {
                    $query
                        ->whereDate('created_at', '<', $today)
                        ->with('kontrak')
                        ->whereDoesntHave(
                            'laporanHarians',
                            fn($reportQuery) =>
                                $reportQuery->whereDate('tanggal', $today)
                        );
                },
            ])
            ->orderBy('nama');

        if ($user->isOperatorBku()) {
            $reportingBkusQuery->where('id', $user->bku_id);
        }

        $reportingBkus = $reportingBkusQuery->get();

        $totalReportingBku = $reportingBkus->count();

        $sudahMelapor = $reportingBkus
            ->filter(
                fn($bku) =>
                    $bku->total_kontrak > 0 &&
                    $bku->kontrak_sudah_melapor >= $bku->total_kontrak
            )
            ->count();

        $belumMelapor = $totalReportingBku - $sudahMelapor;

        $reportingPercentage = $totalReportingBku > 0
            ? round(($sudahMelapor / $totalReportingBku) * 100, 1)
            : 0;

        $missingReports = $reportingBkus
            ->filter(
                fn($bku) =>
                    $bku->total_kontrak > $bku->kontrak_sudah_melapor
            )
            ->map(fn($bku) => [
                'id' => $bku->id,
                'nama' => $bku->nama,
                'missing_count' =>
                    $bku->total_kontrak -
                    $bku->kontrak_sudah_melapor,
                'contracts' => $bku->bkuKontraks
                    ->map(fn($bkuKontrak) => [
                        'id' => $bkuKontrak->id,
                        'nama' => $bkuKontrak->kontrak->nama,
                    ])
                    ->values(),
            ])
            ->values();

        return [
            'status' => [
                'total_bku' => $totalReportingBku,
                'sudah_melapor' => $sudahMelapor,
                'belum_melapor' => $belumMelapor,
                'percentage' => $reportingPercentage,
            ],
            'missing' => $missingReports,
        ];
    }

    /**
     * 10 laporan terbaru.
     */
    private function getLatestReports(Builder $laporanQuery): Collection
    {
        return (clone $laporanQuery)
            ->with([
                'bkuKontrak.bku',
                'bkuKontrak.kontrak',
            ])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn($laporan) => [
                'id' => $laporan->id,
                'tanggal' => $laporan->tanggal->toDateString(),
                'bku' => $laporan->bkuKontrak->bku->nama,
                'kontrak' => $laporan->bkuKontrak->kontrak->nama,
                'total_produksi' => (float) $laporan->total_produksi,
                'total_lifting' => (float) $laporan->total_lifting,
            ]);
    }

    /**
     * Tanggal terlewat khusus untuk operator BKU.
     */
    private function getMissingDatesForOperator(User $user, LaporanMonitoringService $monitoring): array|Collection
    {
        if ($user->isOperatorBku() && $user->bku_id) {
            return $monitoring->getMissingDatesForBku($user->bku_id, self::HARI_MASA_TENGGANG_LAPORAN);
        }

        return [];
    }

    public function exportPdf(FilterDashboardRequest $request, DashboardPdfService $pdfService)
    {
        // Rendering PDF butuh memori & waktu jauh lebih besar dari request biasa.
        // Dibungkus function_exists karena sebagian hosting menonaktifkan ini_set/set_time_limit.
        if (function_exists('ini_set')) {
            @ini_set('memory_limit', '512M');
            @ini_set('max_execution_time', '300');
        }

        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        $user = $request->user();

        $filters = $request->validated();

        try {
            $pdf = $pdfService->generate(
                $user,
                $filters['start_date'] ?? now()->startOfMonth()->toDateString(),
                $filters['end_date'] ?? now()->toDateString(),
                $filters['bku_id'] ?? null,
                $filters['kontrak_id'] ?? null,
            );

            return $pdf->stream('laporan-dashboard.pdf');
        } catch (\Throwable $e) {
            // Tanpa log ini, error 500 di hosting hanya tampil sebagai
            // "Internal Server Error" tanpa petunjuk apa pun.
            Log::error('Gagal membuat PDF dashboard', [
                'user_id' => $user?->id,
                'filters' => $filters,
                'exception' => $e::class . ': ' . $e->getMessage(),
                'location' => $e->getFile() . ':' . $e->getLine(),
                'memory_limit' => ini_get('memory_limit'),
                'memory_peak' => round(memory_get_peak_usage(true) / 1048576, 1) . ' MB',
            ]);

            $message = 'Gagal membuat PDF laporan. Silakan coba lagi atau hubungi administrator.';

            if (config('app.debug')) {
                $message .= "\n\n" . $e::class . ': ' . $e->getMessage()
                    . "\n" . $e->getFile() . ':' . $e->getLine();
            }

            return response($message, 500)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }
    }

    private function getTotalSumur(): int
    {
        $user = auth()->user();

        if ($user->role !== 'operator_bku' || !$user->bku_id) {
            return 0;
        }

        return Sumur::whereHas('bkuKontrak', function ($query) use ($user) {
            $query->where('bku_id', $user->bku_id);
        })->count();
    }
}