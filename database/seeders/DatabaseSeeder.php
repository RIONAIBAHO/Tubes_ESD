<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data simulasi Bels Fashion Distro Kids (sesuai catatan "Data simulasi" pada desain).
 * Semua tanggal relatif terhadap hari ini sehingga grafik 6 bulan & dead stock selalu terisi.
 *
 * Akun demo: owner / password  |  kasir.medankota / password  (dst.)
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);
        $now = Carbon::now();
        $today = Carbon::today();
        $ts = $now->toDateTimeString();

        DB::transaction(function () use ($now, $today, $ts) {
            // ---------------------------------------------------------------- cabang & user
            $cabang = [
                1 => ['Pusat', true, 'Gudang pusat Bels Fashion, Medan'],
                2 => ['Medan Kota', false, 'Jl. Sisingamangaraja, Medan Kota'],
                3 => ['Setia Budi', false, 'Jl. Setia Budi, Medan Selayang'],
                4 => ['Marelan', false, 'Jl. Marelan Raya, Medan Marelan'],
            ];
            foreach ($cabang as $id => [$nama, $pusat, $alamat]) {
                DB::table('cabang')->insert([
                    'id_cabang' => $id, 'nama_cabang' => $nama, 'tipe_kanal' => 'Offline', 'alamat' => $alamat,
                    'is_pusat' => $pusat, 'created_at' => $ts, 'updated_at' => $ts,
                ]);
            }

            $sandi = Hash::make('password');
            $pin = Hash::make('123456');
            $users = [
                [1, null, 'Ibu Wulan', 'owner', 'Owner', 0, $pin],
                [2, 2, 'Kasir Medan Kota', 'kasir.medankota', 'Admin_Cabang', 2_500_000, null],
                [3, 3, 'Kasir Setia Budi', 'kasir.setiabudi', 'Admin_Cabang', 2_500_000, null],
                [4, 4, 'Kasir Marelan', 'kasir.marelan', 'Admin_Cabang', 2_500_000, null],
                [5, 2, 'Supervisor Medan Kota', 'spv.medankota', 'Supervisor_Cabang', 3_500_000, $pin],
                [6, 3, 'Supervisor Setia Budi', 'spv.setiabudi', 'Supervisor_Cabang', 3_500_000, $pin],
                [7, 4, 'Supervisor Marelan', 'spv.marelan', 'Supervisor_Cabang', 3_500_000, $pin],
            ];
            foreach ($users as [$id, $cab, $nama, $uname, $role, $gaji, $pinHash]) {
                DB::table('users')->insert([
                    'id_user' => $id, 'id_cabang' => $cab, 'nama_lengkap' => $nama, 'username' => $uname,
                    'password' => $sandi, 'role' => $role, 'pin_otorisasi' => $pinHash, 'gaji_pokok' => $gaji,
                    'created_at' => $ts, 'updated_at' => $ts,
                ]);
            }

            DB::table('supplier')->insert([
                'id_supplier' => 1, 'nama_supplier' => 'Konveksi Kids Bandung', 'kota' => 'Bandung',
                'no_wa' => '+6281234567890', 'no_rekening' => 'BCA 1234567890', 'created_at' => $ts, 'updated_at' => $ts,
            ]);

            // ---------------------------------------------------------------- kategori & produk
            $kategori = ['Setelan', 'Dress', 'Kaos', 'Kemeja', 'Jaket', 'Rok', 'Topi', 'Celana'];
            foreach ($kategori as $i => $nama) {
                DB::table('kategori_barang')->insert(['id_kategori' => $i + 1, 'nama_kategori' => $nama, 'created_at' => $ts, 'updated_at' => $ts]);
            }

            // [nama, sku, id_kategori, ukuran, harga_beli, harga_jual, batas_min, warna, bobot_penjualan]
            $katalog = [
                1 => ['Setelan Little Explorer', 'BL-SET-012', 1, ['S', 'M', 'L', 'XL'], 105000, 189000, 8, 'Biru muda', 10],
                2 => ['Dress Lily Pastel', 'BL-DRS-024', 2, ['S', 'M', 'L'], 88000, 159000, 8, 'Kuning pastel', 8.5],
                3 => ['Kaos Dino Adventure', 'BL-KAO-031', 3, ['M', 'L', 'XL'], 48000, 89000, 10, 'Abu-abu', 7],
                4 => ['Kemeja Linen Junior', 'BL-KMJ-018', 4, ['S', 'M', 'L', 'XL'], 70000, 129000, 6, 'Krem', 6],
                5 => ['Jaket Parka Mini', 'BL-JKT-007', 5, ['M', 'L', 'XL'], 120000, 219000, 6, 'Hijau army', 3],
                6 => ['Rok Tutu Bunga', 'BL-ROK-015', 6, ['S', 'M', 'L'], 52000, 99000, 5, 'Merah muda', 3],
                7 => ['Topi Bucket Anak', 'BL-TPI-022', 7, ['S', 'M'], 34000, 69000, 5, 'Beige', 2],
                8 => ['Celana Jogger Kids', 'BL-CLN-009', 8, ['S', 'M', 'L', 'XL'], 65000, 119000, 6, 'Hitam', 4],
            ];
            foreach ($katalog as $id => [$nama, $sku, $kat, , $beli, $jual, $batas, $warna]) {
                DB::table('produk')->insert([
                    'id_produk' => $id, 'id_kategori' => $kat, 'kode_produk' => $sku, 'nama_produk' => $nama, 'warna' => $warna,
                    'harga_beli' => $beli, 'harga_jual' => $jual, 'batas_minimum' => $batas, 'created_at' => $ts, 'updated_at' => $ts,
                ]);
            }

            // ---------------------------------------------------------------- stok per ukuran per cabang
            // baris khusus: dead stock (>= 90 hari tanpa penjualan), menipis, habis
            $mati = ['6|L|2' => [22, 112], '7|M|4' => [17, 98], '5|XL|4' => [14, 105], '8|S|3' => [11, 120]];
            $manual = ['3|M|2' => 4, '2|L|4' => 3, '3|L|3' => 6, '5|M|3' => 0];
            $faktor = [2 => 1.2, 3 => 1.0, 4 => 0.85];

            $stok = []; // kunci "produk|ukuran|cabang" => baris
            $idStok = 1;
            foreach ($katalog as $idProduk => $p) {
                foreach ($p[3] as $uk) {
                    foreach ([1, 2, 3, 4] as $cab) {
                        $kunci = "$idProduk|$uk|$cab";
                        $jumlah = $cab === 1 ? mt_rand(8, 30) : (int) round(mt_rand(18, 45) * $faktor[$cab]);
                        $masuk = $today->copy()->subDays(mt_rand(10, 60));
                        if (isset($mati[$kunci])) {
                            [$jumlah, $umur] = $mati[$kunci];
                            $masuk = $today->copy()->subDays($umur);
                        }
                        if (isset($manual[$kunci])) {
                            $jumlah = $manual[$kunci];
                        }
                        $stok[$kunci] = [
                            'id_stok' => $idStok++, 'id_produk' => $idProduk, 'id_cabang' => $cab, 'ukuran' => $uk,
                            'jumlah_stok' => $jumlah, 'tgl_masuk_terakhir' => $masuk->toDateString(), 'tgl_terjual_terakhir' => null,
                            'created_at' => $ts, 'updated_at' => $ts,
                        ];
                    }
                }
            }

            // ---------------------------------------------------------------- riwayat penjualan 6 bulan
            $bobotCabang = [2 => 0.42, 3 => 0.33, 4 => 0.25];
            $kanalOnline = ['Facebook', 'Instagram', 'TikTok', 'Shopee', 'Tokopedia'];
            $pilih = function (array $bobot) {
                $r = mt_rand() / mt_getrandmax() * array_sum($bobot);
                foreach ($bobot as $k => $b) {
                    if (($r -= $b) <= 0) {
                        return $k;
                    }
                }

                return array_key_last($bobot);
            };
            $bobotProduk = array_map(fn ($p) => $p[8], $katalog);

            $mulai = $today->copy()->startOfMonth()->subMonthsNoOverflow(5);
            $hari = (int) $mulai->diffInDays($today);
            $trx = [];
            $detail = [];
            $harian = []; // "tanggal|cabang" => nominal (hanya yang Lunas)
            $urut = [];
            $idTrx = 1;
            $idDetail = 1;

            for ($d = 0; $d <= $hari; $d++) {
                $tgl = $mulai->copy()->addDays($d);
                $jumlahTrx = (int) round((12 + 12 * $d / max($hari, 1)) * (0.75 + mt_rand(0, 50) / 100));
                if ($tgl->isSameDay($today)) {
                    $jumlahTrx = (int) round($jumlahTrx * max($now->hour - 8, 1) / 12);
                }
                for ($i = 0; $i < $jumlahTrx; $i++) {
                    $cab = $pilih($bobotCabang);
                    $idProduk = $pilih($bobotProduk);
                    $uk = $katalog[$idProduk][3][array_rand($katalog[$idProduk][3])];
                    $kunci = "$idProduk|$uk|$cab";
                    if (isset($mati[$kunci]) || (isset($manual[$kunci]) && $manual[$kunci] === 0 && $tgl->gt($today->copy()->subDays(27)))) {
                        continue; // baris dead stock / habis tidak laku pada rentang terkait
                    }
                    $qty = 1 + (mt_rand(0, 99) < 35 ? 1 : 0) + (mt_rand(0, 99) < 12 ? 1 : 0);
                    $jam = $tgl->isSameDay($today) ? mt_rand(8, max($now->hour - 1, 8)) : mt_rand(9, 20);
                    $waktu = $tgl->copy()->setTime($jam, mt_rand(0, 59), mt_rand(0, 59));
                    $online = mt_rand(0, 99) < 30;
                    $kanal = $online ? $kanalOnline[array_rand($kanalOnline)] : 'Offline';
                    $status = $online && $tgl->gt($today->copy()->subDays(5)) ? 'Menunggu' : 'Lunas';
                    $harga = $katalog[$idProduk][5];
                    $subtotal = $harga * $qty;

                    $ym = $waktu->format('ym');
                    $urut[$ym] = ($urut[$ym] ?? 0) + 1;
                    $trx[] = [
                        'id_penjualan' => $idTrx, 'no_transaksi' => 'TRX-'.$ym.'-'.str_pad((string) $urut[$ym], 4, '0', STR_PAD_LEFT),
                        'id_cabang' => $cab, 'id_user' => $cab, 'tgl_transaksi' => $waktu->toDateTimeString(),
                        'kanal_penjualan' => $kanal, 'total_omset' => $subtotal, 'status' => $status,
                        'created_at' => $ts, 'updated_at' => $ts,
                    ];
                    $detail[] = [
                        'id_detail_jual' => $idDetail++, 'id_penjualan' => $idTrx, 'id_stok' => $stok[$kunci]['id_stok'],
                        'qty' => $qty, 'harga_satuan' => $harga, 'subtotal' => $subtotal, 'created_at' => $ts, 'updated_at' => $ts,
                    ];
                    $idTrx++;

                    $tglStr = $waktu->toDateString();
                    if (($stok[$kunci]['tgl_terjual_terakhir'] ?? '') < $tglStr) {
                        $stok[$kunci]['tgl_terjual_terakhir'] = $tglStr;
                    }
                    if ($status === 'Lunas') {
                        $harian["$tglStr|$cab"] = ($harian["$tglStr|$cab"] ?? 0) + $subtotal;
                    }
                }
            }

            foreach (array_chunk(array_values($stok), 50) as $c) {
                DB::table('stok_produk')->insert($c);
            }
            foreach (array_chunk($trx, 50) as $c) {
                DB::table('transaksi_penjualan')->insert($c);
            }
            foreach (array_chunk($detail, 60) as $c) {
                DB::table('detail_penjualan')->insert($c);
            }

            // ---------------------------------------------------------------- keuangan
            $keu = [];
            $tambah = function (string $tgl, ?int $cab, string $arus, string $kat, ?string $sub, float $nominal, string $ket, string $status = 'Tercatat') use (&$keu, $ts) {
                $keu[] = [
                    'id_cabang' => $cab, 'tgl_catat' => $tgl, 'jenis_arus' => $arus, 'kategori_kas' => $kat, 'sub_kategori' => $sub,
                    'nominal' => $nominal, 'keterangan' => $ket, 'status' => $status, 'created_at' => $ts, 'updated_at' => $ts,
                ];
            };
            foreach ($harian as $kunci => $nominal) {
                [$tgl, $cab] = explode('|', $kunci);
                $tambah($tgl, (int) $cab, 'Masuk', 'Penjualan', null, $nominal, 'Penjualan harian · '.$cabang[(int) $cab][0]);
            }
            $tambah($mulai->toDateString(), null, 'Masuk', 'Modal_Usaha', null, 100_000_000, 'Modal usaha awal periode');

            $pembelian = [];
            for ($m = 0; $m < 6; $m++) {
                $awal = $mulai->copy()->addMonthsNoOverflow($m);
                $maks = $awal->isSameMonth($today) ? $today->day : $awal->daysInMonth;
                $tg = fn (int $hari) => $awal->copy()->day(min($hari, $maks))->toDateString();

                foreach ([[4, 'setelan'], [17, 'dress dan kaos']] as [$hr, $apa]) {
                    $nom = (14 + $m * 2.5 + mt_rand(0, 30) / 10) * 1_000_000;
                    $tambah($tg($hr), 1, 'Keluar', 'Pembelian_Stok', null, $nom, "Pembelian stok {$apa} dari supplier");
                    $pembelian[] = [1, 1, $tg($hr), $nom];
                }
                $tambah($tg(16), null, 'Keluar', 'Operasional', 'Gaji karyawan', 21_800_000, 'Gaji karyawan periode '.\App\Support\Fmt::bulan($awal->month));
                foreach ([2 => 4_200_000, 3 => 4_000_000, 4 => 3_200_000] as $cab => $nom) {
                    $menunggu = $m === 5 && $cab === 4 ? 'Menunggu' : 'Tercatat';
                    $tambah($tg(15), $cab, 'Keluar', 'Operasional', 'Sewa dan operasional', $nom, 'Biaya sewa dan listrik '.$cabang[$cab][0], $menunggu);
                }
                $tambah($tg(20), null, 'Keluar', 'Operasional', 'Pemasaran', 8_500_000, 'Iklan dan konten pemasaran');
            }
            foreach (array_chunk($keu, 50) as $c) {
                DB::table('keuangan_operasional')->insert($c);
            }
            foreach ($pembelian as [$sup, $cab, $tgl, $total]) {
                DB::table('pembelian_stok')->insert([
                    'id_supplier' => $sup, 'id_cabang' => $cab, 'tgl_pembelian' => $tgl, 'total_bayar' => $total,
                    'created_at' => $ts, 'updated_at' => $ts,
                ]);
            }

            // ---------------------------------------------------------------- riwayat laporan
            $lalu = $today->copy()->subMonthNoOverflow()->startOfMonth();
            $riwayat = [
                ['penjualan', 'Laporan penjualan '.\App\Support\Fmt::bulan($lalu->month).' '.$lalu->year, $lalu, $lalu->copy()->endOfMonth(), 'PDF', $lalu->copy()->addMonth()->setTime(9, 14)],
                ['keuangan', 'Laporan keuangan '.\App\Support\Fmt::bulan($lalu->month).' '.$lalu->year, $lalu, $lalu->copy()->endOfMonth(), 'Excel', $lalu->copy()->addMonth()->setTime(9, 20)],
                ['stok', 'Laporan stok mingguan', $today->copy()->subDays(13), $today->copy()->subDays(7), 'PDF', $today->copy()->subDays(6)->setTime(8, 5)],
                ['terlaris', 'Analisis terlaris '.\App\Support\Fmt::bulan($lalu->month).' '.$lalu->year, $lalu, $lalu->copy()->endOfMonth(), 'PDF', $lalu->copy()->addMonth()->addDay()->setTime(10, 41)],
            ];
            foreach ($riwayat as [$jenis, $nama, $a, $b, $fmt, $dibuat]) {
                DB::table('riwayat_laporan')->insert([
                    'id_user' => 1, 'jenis' => $jenis, 'nama_laporan' => $nama, 'periode_awal' => $a->toDateString(),
                    'periode_akhir' => $b->toDateString(), 'id_cabang' => null, 'format' => $fmt,
                    'created_at' => $dibuat->toDateTimeString(), 'updated_at' => $dibuat->toDateTimeString(),
                ]);
            }

            // ---------------------------------------------------------------- CRM: pelanggan & promo
            DB::table('pelanggan')->insert([
                [
                    'id_pelanggan' => 1, 'nama_pelanggan' => 'Siti Rahmawati', 'no_wa' => '+6281370001111',
                    'tipe_pembeli' => 'Ritel', 'kanal_asal' => 'Offline', 'username_marketplace' => null,
                    'total_poin' => 120, 'created_at' => $ts, 'updated_at' => $ts,
                ],
                [
                    'id_pelanggan' => 2, 'nama_pelanggan' => 'Toko Bunda Ceria', 'no_wa' => '+6281260002222',
                    'tipe_pembeli' => 'Reseller', 'kanal_asal' => 'Shopee', 'username_marketplace' => 'bundaceria_kids',
                    'total_poin' => 450, 'created_at' => $ts, 'updated_at' => $ts,
                ],
            ]);

            DB::table('promo')->insert([
                'id_promo' => 1, 'kode_promo' => 'KIDS10', 'nama_promo' => 'Promo Akhir Tahun 10%',
                'diskon_persen' => 10, 'tgl_mulai' => $today->copy()->subDays(7)->toDateString(),
                'tgl_selesai' => $today->copy()->addDays(30)->toDateString(), 'aktif' => true,
                'created_at' => $ts, 'updated_at' => $ts,
            ]);

            // ---------------------------------------------------------------- HRM: presensi & cuti/lembur
            DB::table('presensi_karyawan')->insert([
                'id_user' => 2, 'id_cabang' => 2, 'tanggal' => $today->toDateString(),
                'jam_masuk' => '08:55:00', 'jam_pulang' => null, 'status_hadir' => 'Hadir',
                'ip_cabang' => '127.0.0.1', 'created_at' => $ts, 'updated_at' => $ts,
            ]);
            DB::table('pengajuan_cuti_lembur')->insert([
                'id_user' => 3, 'jenis' => 'Lembur', 'tgl_mulai' => $today->toDateString(),
                'durasi' => 2, 'alasan' => 'Stock opname akhir pekan', 'status_approval' => 'Menunggu',
                'created_at' => $ts, 'updated_at' => $ts,
            ]);
        });
    }
}
