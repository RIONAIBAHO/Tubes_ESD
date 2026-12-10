<?php

namespace App\Services;

use App\Models\Pelanggan;
use App\Models\StokProduk;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CrmService
{
    public const UKURAN_URUT = ['S', 'M', 'L', 'XL', 'XXL'];

    /** Simpan pelanggan baru dengan normalisasi +62 & pencegahan duplikasi (PRD 5.5). */
    public function simpan(array $data): Pelanggan
    {
        $wa = Pelanggan::normalisasiWa($data['no_wa']);
        if (Pelanggan::where('no_wa', $wa)->exists()) {
            throw ValidationException::withMessages([
                'no_wa' => "Nomor WhatsApp {$wa} sudah terdaftar pada profil pelanggan lain.",
            ]);
        }

        $uname = isset($data['username_marketplace']) && trim((string) $data['username_marketplace']) !== ''
            ? trim((string) $data['username_marketplace'])
            : null;

        if ($uname !== null && Pelanggan::where('username_marketplace', $uname)->exists()) {
            throw ValidationException::withMessages([
                'username_marketplace' => "Username marketplace {$uname} sudah terdaftar.",
            ]);
        }

        return Pelanggan::create([
            'nama_pelanggan' => trim($data['nama_pelanggan']),
            'no_wa' => $wa,
            'tipe_pembeli' => $data['tipe_pembeli'] ?? 'Ritel',
            'kanal_asal' => $data['kanal_asal'] ?? 'Offline',
            'username_marketplace' => $uname,
            'total_poin' => (int) ($data['total_poin'] ?? 0),
        ]);
    }

    /**
     * Smart Restock & Promo Broadcast Trigger (PRD 4.6) + batasan 1x/minggu (PRD 5.5).
     *
     * @return array{rekomendasi:array, wa_url:string}
     */
    public function siapkanBroadcast(Pelanggan $pelanggan): array
    {
        if ($pelanggan->last_broadcast_at && $pelanggan->last_broadcast_at->gt(Carbon::now()->subDays(7))) {
            throw ValidationException::withMessages([
                'broadcast' => 'Pelanggan ini sudah menerima pesan broadcast dalam 7 hari terakhir (batas maksimal 1x/minggu).',
            ]);
        }

        $ukuranTerakhir = DB::table('detail_penjualan as d')
            ->join('transaksi_penjualan as t', 't.id_penjualan', '=', 'd.id_penjualan')
            ->join('stok_produk as s', 's.id_stok', '=', 'd.id_stok')
            ->where('t.id_pelanggan', $pelanggan->id_pelanggan)
            ->orderByDesc('t.tgl_transaksi')
            ->value('s.ukuran') ?? 'M';

        $idx = array_search($ukuranTerakhir, self::UKURAN_URUT, true);
        $ukuranTarget = $idx !== false && isset(self::UKURAN_URUT[$idx + 1])
            ? [self::UKURAN_URUT[$idx], self::UKURAN_URUT[$idx + 1]]
            : [$ukuranTerakhir];

        $stokBaru = StokProduk::with('produk')
            ->whereIn('ukuran', $ukuranTarget)
            ->where('jumlah_stok', '>', 0)
            ->orderByDesc('tgl_masuk_terakhir')
            ->limit(5)
            ->get()
            ->map(fn ($s) => [
                'produk' => $s->produk->nama_produk,
                'ukuran' => $s->ukuran,
                'harga_jual' => (float) $s->produk->harga_jual,
                'jumlah_stok' => $s->jumlah_stok,
            ])->values()->all();

        $pelanggan->update(['last_broadcast_at' => Carbon::now()]);

        $pesan = urlencode("Halo {$pelanggan->nama_pelanggan}, ada koleksi baru Bels Fashion Distro Kids ukuran ".implode('/', $ukuranTarget).' yang baru datang!');
        $nomor = ltrim($pelanggan->no_wa, '+');

        return [
            'rekomendasi' => $stokBaru,
            'wa_url' => "https://wa.me/{$nomor}?text={$pesan}",
        ];
    }

    /** KPI CRM: Retention Rate 60 hari, CLV teratas, akuisisi per kanal (PRD 4.6). */
    public function kpi(): array
    {
        $totalPelanggan = Pelanggan::count();
        $batas60 = Carbon::now()->subDays(60);

        $repeat60 = DB::table('transaksi_penjualan')
            ->whereNotNull('id_pelanggan')
            ->where('tgl_transaksi', '>=', $batas60)
            ->groupBy('id_pelanggan')
            ->havingRaw('COUNT(*) >= 2')
            ->pluck('id_pelanggan')
            ->count();

        $clvTeratas = DB::table('pelanggan as p')
            ->leftJoin('transaksi_penjualan as t', 't.id_pelanggan', '=', 'p.id_pelanggan')
            ->groupBy('p.id_pelanggan', 'p.nama_pelanggan', 'p.tipe_pembeli', 'p.kanal_asal')
            ->selectRaw('p.id_pelanggan, p.nama_pelanggan, p.tipe_pembeli, p.kanal_asal, COALESCE(SUM(t.total_omset), 0) as clv, COUNT(t.id_penjualan) as jumlah_order')
            ->orderByDesc('clv')
            ->limit(5)
            ->get();

        $perKanal = Pelanggan::selectRaw('kanal_asal, COUNT(*) as total')
            ->groupBy('kanal_asal')
            ->pluck('total', 'kanal_asal');

        return [
            'total_pelanggan' => $totalPelanggan,
            'retention_rate_60d' => $totalPelanggan > 0 ? round($repeat60 / $totalPelanggan * 100, 1) : 0.0,
            'clv_teratas' => $clvTeratas,
            'akuisisi_per_kanal' => $perKanal,
        ];
    }
}
