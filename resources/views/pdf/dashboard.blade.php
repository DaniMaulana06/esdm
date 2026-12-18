
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Produksi Minyak Bumi</title>

    @php
        $cssPath = public_path('css/dashboard.pdf.css');
    @endphp

    <style>
        {!! is_readable($cssPath) ? @file_get_contents($cssPath) : '' !!}
    </style>
</head>

<body>

    @if (!empty($logoSrc))
        <img src="{{ $logoSrc }}" class="watermark">
    @endif

    @php
        $formatAngka = fn($angka) => number_format($angka ?? 0, 2, ',', '.');

        $tanggalAwal = \Carbon\Carbon::parse($startDate);
        $tanggalAkhir = \Carbon\Carbon::parse($endDate);

        if ($tanggalAwal->format('Y-m') === $tanggalAkhir->format('Y-m')) {
            $periode = $tanggalAwal->translatedFormat('F Y');
        } elseif ($tanggalAwal->format('Y') === $tanggalAkhir->format('Y')) {
            $periode = $tanggalAwal->translatedFormat('F')
                . ' - ' .
                $tanggalAkhir->translatedFormat('F Y');
        } else {
            $periode = $tanggalAwal->translatedFormat('F Y')
                . ' - ' .
                $tanggalAkhir->translatedFormat('F Y');
        }
    @endphp

    <h2 class="report-title">
        REKAPITULASI HARIAN PRODUKSI MINYAK BUMI DARI SUMUR MASYARAKAT
    </h2>

    <div class="report-period">
        Periode {{ $periode }}
    </div>

    @foreach ($rekapPages as $pageIndex => $page)

        <table class="recap-table">

            <thead>
                <tr>
                    <th rowspan="3">NO</th>
                    <th rowspan="3">BKU</th>
                    <th colspan="4">TOTAL SUMUR MINYAK</th>
                    <th colspan="5">TOTAL PRODUKSI</th>
                    <th colspan="4">TOTAL LIFTING (BARREL)</th>
                    <th rowspan="3">TOTAL<br>(BARREL)</th>
                </tr>

                <tr>
                    <th rowspan="2">PENETAPAN</th>
                    <th colspan="3">KONTRAK</th>

                    <th rowspan="2">TANGGAL</th>
                    <th rowspan="2">PERTAMINA</th>
                    <th rowspan="2">MEDCO</th>
                    <th rowspan="2">SRMD</th>
                    <th rowspan="2">BARREL</th>

                    <th rowspan="2">TANGGAL</th>
                    <th rowspan="2">PERTAMINA</th>
                    <th rowspan="2">MEDCO</th>
                    <th rowspan="2">SRMD</th>
                </tr>

                <tr>
                    <th>PERTAMINA</th>
                    <th>MEDCO</th>
                    <th>SRMD</th>
                </tr>
            </thead>

            <tbody>

                @foreach ($page as $segment)

                    @php
                        $bku = $segment['bku'];
                        $segmentDates = $segment['dates'];
                        $rowspan = $segmentDates->count();
                    @endphp

                    @foreach ($segmentDates as $dateIndex => $date)

                        @php
                            $tanggalKey = $date->format('Y-m-d');
                            $harian = $bku['harian'][$tanggalKey] ?? [];

                            $produksiPertamina = $harian['produksi_pertamina'] ?? 0;
                            $produksiMedco = $harian['produksi_medco'] ?? 0;
                            $produksiSeleraya = $harian['produksi_seleraya'] ?? 0;

                            $liftingPertamina = $harian['lifting_pertamina'] ?? 0;
                            $liftingMedco = $harian['lifting_medco'] ?? 0;
                            $liftingSeleraya = $harian['lifting_seleraya'] ?? 0;
                        @endphp

                        <tr>

                            @if ($dateIndex === 0)

                                <td rowspan="{{ $rowspan }}" class="center">
                                    {{ $segment['nomor'] }}
                                </td>

                                <td rowspan="{{ $rowspan }}" class="bku-name">
                                    {{ $bku['nama'] }}
                                </td>

                                <td rowspan="{{ $rowspan }}" class="center">
                                    {{ number_format($bku['penetapan'], 0, ',', '.') }}
                                </td>

                                <td rowspan="{{ $rowspan }}" class="center">
                                    {{ number_format($bku['sumur_pertamina'], 0, ',', '.') }}
                                </td>

                                <td rowspan="{{ $rowspan }}" class="center">
                                    {{ number_format($bku['sumur_medco'], 0, ',', '.') }}
                                </td>

                                <td rowspan="{{ $rowspan }}" class="center">
                                    {{ number_format($bku['sumur_seleraya'], 0, ',', '.') }}
                                </td>

                            @endif

                            {{-- PRODUKSI --}}

                            <td class="center">
                                {{ $date->translatedFormat('j F') }}
                            </td>

                            <td class="number">
                                {{ $formatAngka($produksiPertamina) }}
                            </td>

                            <td class="number">
                                {{ $formatAngka($produksiMedco) }}
                            </td>

                            <td class="number">
                                {{ $formatAngka($produksiSeleraya) }}
                            </td>

                            <td class="number">
                                {{ $formatAngka(
                                    $produksiPertamina
                                    + $produksiMedco
                                    + $produksiSeleraya
                                ) }}
                            </td>

                            {{-- LIFTING --}}

                            <td class="center">
                                {{ $date->translatedFormat('j F') }}
                            </td>

                            <td class="number">
                                {{ $formatAngka($liftingPertamina) }}
                            </td>

                            <td class="number">
                                {{ $formatAngka($liftingMedco) }}
                            </td>

                            <td class="number">
                                {{ $formatAngka($liftingSeleraya) }}
                            </td>

                            @if ($dateIndex === 0)

                                <td rowspan="{{ $rowspan }}" class="number total-cell">
                                    {{ $formatAngka($bku['total_lifting']) }}
                                </td>

                            @endif

                        </tr>

                    @endforeach

                @endforeach

                {{-- TOTAL KESELURUHAN --}}

                <tr class="grand-total">

                    <td colspan="6" class="center">
                        TOTAL KESELURUHAN
                    </td>

                    <td colspan="5" class="number">
                        {{ $formatAngka($totalProduksi) }}
                    </td>

                    <td colspan="5" class="number">
                        {{ $formatAngka($totalLifting) }}
                    </td>

                </tr>

            </tbody>

        </table>

        @if (!$loop->last)
            <div class="page-break"></div>
        @endif

    @endforeach

    <div class="footer">
        Dicetak pada {{ now()->translatedFormat('d F Y H:i') }}
    </div>

</body>

</html>
