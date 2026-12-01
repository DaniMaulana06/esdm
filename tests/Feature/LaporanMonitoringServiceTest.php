<?php

use App\Models\Bku;
use App\Models\BkuKontrak;
use App\Models\Kontrak;
use App\Models\LaporanHarian;
use App\Services\LaporanMonitoringService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    // Senin, 9 November 2026. Akhir pekan yang diperiksa: 7 & 8 November.
    Carbon::setTestNow(Carbon::parse('2026-11-09 08:00:00'));
});

afterEach(function () {
    Carbon::setTestNow();
});

/**
 * BKU dengan satu kontrak yang aktif sejak Kamis, 5 November 2026.
 * Tanggal 6 (Jumat), 7 (Sabtu), dan 8 (Minggu) seharusnya wajib lapor.
 *
 * @return array<string, mixed>
 */
function siapkanBkuAkhirPekan(): array
{
    $bku = Bku::create([
        'nama' => 'BKU Akhir Pekan',
        'penetapan' => 100,
    ]);

    $kontrak = Kontrak::create([
        'nama' => 'Kontrak Akhir Pekan',
    ]);

    $bkuKontrak = BkuKontrak::create([
        'bku_id' => $bku->id,
        'kontrak_id' => $kontrak->id,
        'jumlah_sumur' => 2,
    ]);

    DB::table('bku_kontrak')
        ->where('id', $bkuKontrak->id)
        ->update(['created_at' => '2026-11-05 00:00:00']);

    $bkuKontrak->refresh();

    return compact('bku', 'kontrak', 'bkuKontrak');
}

test('getBkuBelumLapor menghitung Sabtu dan Minggu sebagai hari wajib lapor', function () {
    $setup = siapkanBkuAkhirPekan();

    $hasil = app(LaporanMonitoringService::class)->getBkuBelumLapor();

    $tanggal = collect($hasil)
        ->where('bku_id', $setup['bku']->id)
        ->pluck('tanggal')
        ->all();

    expect($tanggal)->toBe([
        '2026-11-06', // Jumat
        '2026-11-07', // Sabtu
        '2026-11-08', // Minggu
    ]);
});

test('getMissingDatesForBku menghitung Sabtu dan Minggu sebagai tanggal terlewat', function () {
    $setup = siapkanBkuAkhirPekan();

    $hasil = app(LaporanMonitoringService::class)
        ->getMissingDatesForBku($setup['bku']->id, 0);

    $tanggal = collect($hasil)->pluck('tanggal')->all();

    expect($tanggal)->toBe([
        '2026-11-06',
        '2026-11-07',
        '2026-11-08',
    ]);
});

test('laporan pada hari Sabtu membuat tanggal tersebut tidak dianggap terlewat', function () {
    $setup = siapkanBkuAkhirPekan();

    LaporanHarian::create([
        'bku_kontrak_id' => $setup['bkuKontrak']->id,
        'tanggal' => '2026-11-07',
        'total_produksi' => 10,
        'total_lifting' => 9,
    ]);

    $hasil = app(LaporanMonitoringService::class)
        ->getMissingDatesForBku($setup['bku']->id, 0);

    $tanggal = collect($hasil)->pluck('tanggal')->all();

    expect($tanggal)->toBe([
        '2026-11-06',
        '2026-11-08',
    ]);
});
