<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;

/** Filter periode dashboard/laporan: rentang aktif + rentang pembanding sebelumnya. */
class Periode
{
    public const PILIHAN = [
        'hari_ini' => 'Hari ini',
        'minggu_ini' => 'Minggu ini',
        'bulan_ini' => 'Bulan ini',
        'bulan_lalu' => 'Bulan lalu',
        'tahun_ini' => 'Tahun ini',
    ];

    public function __construct(
        public readonly string $kunci,
        public readonly Carbon $mulai,
        public readonly Carbon $selesai,
        public readonly Carbon $mulaiSebelumnya,
        public readonly Carbon $selesaiSebelumnya,
        public readonly string $label,
        public readonly string $labelSebelumnya,
    ) {
    }

    public static function dari(Request|string|null $sumber): self
    {
        $kunci = $sumber instanceof Request ? $sumber->query('periode') : $sumber;
        if (! array_key_exists((string) $kunci, self::PILIHAN)) {
            $kunci = 'bulan_ini';
        }
        $hariIni = Carbon::today();

        switch ($kunci) {
            case 'hari_ini':
                $mulai = $hariIni->copy();
                $selesai = $hariIni->copy()->endOfDay();
                $m0 = $hariIni->copy()->subDay();
                $s0 = $m0->copy()->endOfDay();
                $labelPrev = 'kemarin';
                break;
            case 'minggu_ini':
                $mulai = $hariIni->copy()->startOfWeek();
                $selesai = $hariIni->copy()->endOfDay();
                $m0 = $mulai->copy()->subWeek();
                $s0 = $m0->copy()->addDays((int) $mulai->diffInDays($hariIni, true))->endOfDay();
                $labelPrev = 'minggu lalu';
                break;
            case 'bulan_lalu':
                $mulai = $hariIni->copy()->subMonthNoOverflow()->startOfMonth();
                $selesai = $mulai->copy()->endOfMonth();
                $m0 = $mulai->copy()->subMonthNoOverflow()->startOfMonth();
                $s0 = $m0->copy()->endOfMonth();
                $labelPrev = Fmt::bulan($m0->month);
                break;
            case 'tahun_ini':
                $mulai = $hariIni->copy()->startOfYear();
                $selesai = $hariIni->copy()->endOfDay();
                $m0 = $mulai->copy()->subYear();
                $s0 = $m0->copy()->setDate($m0->year, $hariIni->month, $hariIni->day)->endOfDay();
                $labelPrev = 'tahun lalu';
                break;
            default: // bulan_ini
                $mulai = $hariIni->copy()->startOfMonth();
                $selesai = $hariIni->copy()->endOfDay();
                $m0 = $mulai->copy()->subMonthNoOverflow()->startOfMonth();
                $s0 = $m0->copy()->endOfMonth();
                $labelPrev = Fmt::bulan($m0->month);
        }

        return new self($kunci, $mulai, $selesai, $m0, $s0, self::PILIHAN[$kunci], $labelPrev);
    }

    public function rentangTeks(): string
    {
        return Fmt::tanggal($this->mulai).' – '.Fmt::tanggal($this->selesai);
    }
}
