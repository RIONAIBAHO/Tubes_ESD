<?php

namespace App\Support;

use Carbon\Carbon;

/** Pemformat angka, rupiah, dan tanggal berbahasa Indonesia. */
class Fmt
{
    private const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    private const BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    private const BULAN_PENDEK = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public static function angka(int|float $n, int $desimal = 0): string
    {
        return number_format($n, $desimal, ',', '.');
    }

    /** Rp189.000 */
    public static function rupiah(int|float $n): string
    {
        return ($n < 0 ? '-' : '').'Rp'.self::angka(abs($n));
    }

    /** Rp184,6 jt / Rp301,6 rb / Rp1,2 M */
    public static function ringkas(int|float $n): string
    {
        $abs = abs($n);
        $tanda = $n < 0 ? '-' : '';
        if ($abs >= 1_000_000_000) {
            return $tanda.'Rp'.self::angka($abs / 1_000_000_000, 1).' M';
        }
        if ($abs >= 1_000_000) {
            return $tanda.'Rp'.self::angka($abs / 1_000_000, 1).' jt';
        }
        if ($abs >= 1_000) {
            return $tanda.'Rp'.self::angka($abs / 1_000, 1).' rb';
        }

        return $tanda.'Rp'.self::angka($abs);
    }

    public static function persen(int|float $n, int $desimal = 1): string
    {
        return self::angka($n, $desimal).'%';
    }

    /** 18 Nov 2026 */
    public static function tanggal(Carbon $d): string
    {
        return $d->day.' '.self::BULAN_PENDEK[$d->month].' '.$d->year;
    }

    /** Rabu, 18 November 2026 */
    public static function tanggalPanjang(Carbon $d): string
    {
        return self::HARI[$d->dayOfWeek].', '.$d->day.' '.self::BULAN[$d->month].' '.$d->year;
    }

    /** 1 Nov 2026, 09.14 */
    public static function tanggalJam(Carbon $d): string
    {
        return self::tanggal($d).', '.$d->format('H.i');
    }

    public static function jam(Carbon $d): string
    {
        return $d->format('H.i').' WIB';
    }

    public static function bulanPendek(int $bulan): string
    {
        return self::BULAN_PENDEK[$bulan];
    }

    public static function bulan(int $bulan): string
    {
        return self::BULAN[$bulan];
    }

    public static function sapaan(?Carbon $waktu = null): string
    {
        $jam = ($waktu ?? Carbon::now())->hour;

        return match (true) {
            $jam < 11 => 'Selamat pagi',
            $jam < 15 => 'Selamat siang',
            $jam < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }

    /** "Naik 9,8%" / "Turun 3,0%" */
    public static function perubahan(float $persen): string
    {
        return ($persen >= 0 ? 'Naik ' : 'Turun ').self::persen(abs($persen));
    }
}
