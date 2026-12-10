<?php

namespace App\Support;

/** Grafik SVG sederhana (tanpa pustaka JS) yang meniru tampilan desain Figma. */
class Chart
{
    private const BIRU = '#477eaf';
    private const ORANYE = '#d99b49';
    private const GARIS = '#eef2f7';
    private const TEKS = '#9aa8b7';

    /** Skala sumbu-Y yang "rapi": [batasAtas, langkah]. */
    private static function skala(float $maks, int $interval): array
    {
        $mentah = max($maks * 1.05, 1) / $interval;
        $pangkat = 10 ** floor(log10($mentah));
        foreach ([1, 2, 2.5, 5, 10] as $m) {
            if ($m * $pangkat >= $mentah) {
                $langkah = $m * $pangkat;
                break;
            }
        }

        return [$langkah * $interval, $langkah];
    }

    private static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    }

    private static function angkaSumbu(float $n): string
    {
        return Fmt::angka($n, fmod($n, 1) === 0.0 ? 0 : 1);
    }

    /**
     * @param  string[]  $label
     * @param  float[]  $nilai
     */
    public static function garis(array $label, array $nilai, string $judul, bool $halus = true, int $interval = 3): string
    {
        $w = 660;
        $h = 215;
        $kiri = 34;
        $atas = 12;
        $bawah = 24;
        $kanan = 8;
        $tinggiPlot = $h - $atas - $bawah;
        $lebarPlot = $w - $kiri - $kanan;
        [$atasSkala, $langkah] = self::skala(max($nilai ?: [0]), $interval);

        $n = count($nilai);
        $titik = [];
        foreach ($nilai as $i => $v) {
            $x = $kiri + ($n > 1 ? $lebarPlot * $i / ($n - 1) : $lebarPlot / 2);
            $y = $atas + $tinggiPlot - ($atasSkala > 0 ? $tinggiPlot * $v / $atasSkala : 0);
            $titik[] = [$x, $y];
        }

        $svg = '<svg class="chart" viewBox="0 0 '.$w.' '.$h.'" role="img" aria-label="'.self::e($judul).'" xmlns="http://www.w3.org/2000/svg">';
        for ($i = 0; $i <= $interval; $i++) {
            $y = $atas + $tinggiPlot - $tinggiPlot * $i / $interval;
            $svg .= '<line x1="'.$kiri.'" x2="'.($w - $kanan).'" y1="'.round($y, 1).'" y2="'.round($y, 1).'" stroke="'.self::GARIS.'" stroke-width="1"/>';
            $svg .= '<text x="'.($kiri - 8).'" y="'.round($y + 3, 1).'" text-anchor="end" font-size="9" fill="'.self::TEKS.'">'.self::angkaSumbu($langkah * $i).'</text>';
        }

        if ($n >= 2) {
            $garis = $halus ? self::kurvaHalus($titik) : self::poligaris($titik);
            $dasar = $atas + $tinggiPlot;
            $area = $garis.' L'.round($titik[$n - 1][0], 1).' '.$dasar.' L'.round($titik[0][0], 1).' '.$dasar.' Z';
            $svg .= '<path d="'.$area.'" fill="'.self::BIRU.'" fill-opacity="0.07"/>';
            $svg .= '<path d="'.$garis.'" fill="none" stroke="'.self::BIRU.'" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>';
        }
        if (! $halus) {
            foreach ($titik as [$x, $y]) {
                $svg .= '<circle cx="'.round($x, 1).'" cy="'.round($y, 1).'" r="3.2" fill="#fff" stroke="'.self::BIRU.'" stroke-width="1.6"/>';
            }
        }
        foreach ($label as $i => $teks) {
            $svg .= '<text x="'.round($titik[$i][0], 1).'" y="'.($h - 6).'" text-anchor="middle" font-size="9" fill="'.self::TEKS.'">'.self::e($teks).'</text>';
        }

        return $svg.'</svg>';
    }

    private static function poligaris(array $t): string
    {
        $d = 'M'.round($t[0][0], 1).' '.round($t[0][1], 1);
        for ($i = 1, $n = count($t); $i < $n; $i++) {
            $d .= ' L'.round($t[$i][0], 1).' '.round($t[$i][1], 1);
        }

        return $d;
    }

    /** Kurva Catmull-Rom -> Bezier agar garis tampak mulus seperti di desain. */
    private static function kurvaHalus(array $t): string
    {
        $n = count($t);
        $d = 'M'.round($t[0][0], 1).' '.round($t[0][1], 1);
        for ($i = 0; $i < $n - 1; $i++) {
            $p0 = $t[max($i - 1, 0)];
            $p1 = $t[$i];
            $p2 = $t[$i + 1];
            $p3 = $t[min($i + 2, $n - 1)];
            $c1x = $p1[0] + ($p2[0] - $p0[0]) / 6;
            $c1y = $p1[1] + ($p2[1] - $p0[1]) / 6;
            $c2x = $p2[0] - ($p3[0] - $p1[0]) / 6;
            $c2y = $p2[1] - ($p3[1] - $p1[1]) / 6;
            $d .= ' C'.round($c1x, 1).' '.round($c1y, 1).' '.round($c2x, 1).' '.round($c2y, 1).' '.round($p2[0], 1).' '.round($p2[1], 1);
        }

        return $d;
    }

    /**
     * Batang berkelompok (dua seri: pemasukan vs pengeluaran).
     *
     * @param  string[]  $label
     * @param  array<int, float[]>  $seri
     */
    public static function batang(array $label, array $seri, string $judul, int $interval = 4): string
    {
        $w = 660;
        $h = 215;
        $kiri = 34;
        $atas = 12;
        $bawah = 24;
        $kanan = 8;
        $tinggiPlot = $h - $atas - $bawah;
        $lebarPlot = $w - $kiri - $kanan;
        $semua = array_merge(...array_map('array_values', $seri));
        [$atasSkala, $langkah] = self::skala(max($semua ?: [0]), $interval);
        $warna = [self::BIRU, self::ORANYE];

        $svg = '<svg class="chart" viewBox="0 0 '.$w.' '.$h.'" role="img" aria-label="'.self::e($judul).'" xmlns="http://www.w3.org/2000/svg">';
        for ($i = 0; $i <= $interval; $i++) {
            $y = $atas + $tinggiPlot - $tinggiPlot * $i / $interval;
            $svg .= '<line x1="'.$kiri.'" x2="'.($w - $kanan).'" y1="'.round($y, 1).'" y2="'.round($y, 1).'" stroke="'.self::GARIS.'"/>';
            $svg .= '<text x="'.($kiri - 8).'" y="'.round($y + 3, 1).'" text-anchor="end" font-size="9" fill="'.self::TEKS.'">'.self::angkaSumbu($langkah * $i).'</text>';
        }

        $n = count($label);
        $lebarGrup = $lebarPlot / max($n, 1);
        $lebarBatang = min(17, $lebarGrup / 4);
        foreach ($label as $i => $teks) {
            $pusat = $kiri + $lebarGrup * ($i + 0.5);
            $mulaiX = $pusat - ($lebarBatang * count($seri) + 4 * (count($seri) - 1)) / 2;
            foreach ($seri as $s => $data) {
                $v = (float) ($data[$i] ?? 0);
                $tinggi = $atasSkala > 0 ? $tinggiPlot * $v / $atasSkala : 0;
                $x = $mulaiX + $s * ($lebarBatang + 4);
                $svg .= '<rect x="'.round($x, 1).'" y="'.round($atas + $tinggiPlot - $tinggi, 1).'" width="'.round($lebarBatang, 1).'" height="'.round($tinggi, 1).'" rx="2.5" fill="'.$warna[$s % 2].'"/>';
            }
            $svg .= '<text x="'.round($pusat, 1).'" y="'.($h - 6).'" text-anchor="middle" font-size="9" fill="'.self::TEKS.'">'.self::e($teks).'</text>';
        }

        return $svg.'</svg>';
    }

    public const WARNA_DONUT = ['#477eaf', '#80b1dc', '#dc9a45', '#3f9272', '#9aa8b7'];

    /**
     * Donat kategori.
     *
     * @param  array<int, array{label:string, nilai:float}>  $irisan
     */
    public static function donat(array $irisan, string $tengah, string $subTengah, string $judul): string
    {
        $r = 62;
        $tebal = 24;
        $keliling = 2 * M_PI * $r;
        $total = array_sum(array_column($irisan, 'nilai')) ?: 1;
        $svg = '<svg class="chart donat" viewBox="0 0 170 170" role="img" aria-label="'.self::e($judul).'" xmlns="http://www.w3.org/2000/svg">';
        $svg .= '<circle cx="85" cy="85" r="'.$r.'" fill="none" stroke="#edf2f7" stroke-width="'.$tebal.'"/>';
        $offset = 0.0;
        foreach ($irisan as $i => $s) {
            $panjang = $keliling * $s['nilai'] / $total;
            $gap = count($irisan) > 1 ? 1.6 : 0;
            $svg .= '<circle cx="85" cy="85" r="'.$r.'" fill="none" stroke="'.self::WARNA_DONUT[$i % 5].'" stroke-width="'.$tebal.'"'
                .' stroke-dasharray="'.round(max($panjang - $gap, 0), 2).' '.round($keliling - max($panjang - $gap, 0), 2).'"'
                .' stroke-dashoffset="'.round(-$offset, 2).'" transform="rotate(-90 85 85)"/>';
            $offset += $panjang;
        }
        $svg .= '<text x="85" y="86" text-anchor="middle" font-size="20" font-weight="700" fill="#294765">'.self::e($tengah).'</text>';
        $svg .= '<text x="85" y="102" text-anchor="middle" font-size="9" fill="#8495a8">'.self::e($subTengah).'</text>';

        return $svg.'</svg>';
    }
}
