<?php

use App\Models\AuditLog;
use App\Models\KeuanganOperasional;
use App\Models\MutasiStokCabang;
use App\Models\Pelanggan;
use App\Models\PembelianStok;
use App\Models\PengajuanCutiLembur;
use App\Models\StokProduk;
use App\Models\TransaksiPenjualan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed());

function jwtToken(string $username): string
{
    $res = test()->postJson('/api/auth/login', [
        'username' => $username,
        'password' => 'password',
    ]);
    $res->assertOk();

    return $res->json('access_token');
}

it('mengautentikasi pengguna via JWT dan mengembalikan error terstruktur sesuai PRD 5.4', function () {
    $bad = $this->postJson('/api/auth/login', ['username' => 'owner', 'password' => 'salah']);
    $bad->assertStatus(401)
        ->assertJsonStructure(['status', 'error_code', 'message', 'timestamp'])
        ->assertJson(['status' => 'error', 'error_code' => 'UNAUTHORIZED']);

    $login = $this->postJson('/api/auth/login', ['username' => 'owner', 'password' => 'password']);
    $login->assertOk()
        ->assertJsonStructure(['status', 'access_token', 'token_type', 'expires_in', 'user'])
        ->assertCookie('refresh_token');

    $token = $login->json('access_token');
    $this->withToken($token)->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('user.username', 'owner');
});

it('membatasi laju login maksimal 5 kali per menit', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/auth/login', ['username' => 'owner', 'password' => 'salah'])->assertStatus(401);
    }

    $this->postJson('/api/auth/login', ['username' => 'owner', 'password' => 'salah'])
        ->assertStatus(429)
        ->assertJson(['status' => 'error', 'error_code' => 'RATE_LIMIT_EXCEEDED']);
});

it('mengembalikan error INSUFFICIENT_STOCK terstruktur saat stok tidak cukup via API', function () {
    $token = jwtToken('kasir.medankota');
    $kasir = User::where('username', 'kasir.medankota')->first();
    $stok = StokProduk::where('id_cabang', $kasir->id_cabang)->where('jumlah_stok', '>', 0)->first();

    $this->withToken($token)->postJson('/api/sales/transaksi', [
        'id_produk' => $stok->id_produk,
        'ukuran' => $stok->ukuran,
        'jumlah' => $stok->jumlah_stok + 5,
        'id_cabang' => $stok->id_cabang,
        'kanal_penjualan' => 'Offline',
    ])->assertStatus(422)
        ->assertJson(['status' => 'error', 'error_code' => 'INSUFFICIENT_STOCK']);
});

it('menerapkan SoD 3 peran untuk keuangan operasional, opname, dan ekspor CRM', function () {
    $kasir = User::where('username', 'kasir.medankota')->first();
    $kasirToken = jwtToken('kasir.medankota');
    $spvToken = jwtToken('spv.medankota');

    // Admin Cabang boleh input biaya operasional harian -> status Menunggu
    $this->actingAs($kasir)->post('/keuangan', [
        'tgl_catat' => now()->toDateString(),
        'jenis_arus' => 'Keluar',
        'kategori_kas' => 'Operasional',
        'sub_kategori' => 'Sewa dan operasional',
        'nominal' => 50000,
        'keterangan' => 'Beli plastik belanja cabang',
    ])->assertSessionHasNoErrors();
    expect(KeuanganOperasional::where('keterangan', 'Beli plastik belanja cabang')->value('status'))->toBe('Menunggu');

    // Admin Cabang ditolak input Modal_Usaha
    $this->actingAs($kasir)->post('/keuangan', [
        'tgl_catat' => now()->toDateString(),
        'jenis_arus' => 'Masuk',
        'kategori_kas' => 'Modal_Usaha',
        'nominal' => 1000000,
        'keterangan' => 'Tes modal',
    ])->assertForbidden();

    // Ekspor CRM hanya untuk Owner
    $this->withToken($kasirToken)->getJson('/api/crm/pelanggan/export')->assertForbidden();
    $this->withToken($spvToken)->getJson('/api/crm/pelanggan/export')->assertForbidden();
    $this->withToken(jwtToken('owner'))->get('/api/crm/pelanggan/export')->assertOk();
});

it('mengelola CRM: normalisasi WA, cegah duplikasi, dan batasi broadcast 1x seminggu', function () {
    $token = jwtToken('kasir.medankota');

    $res = $this->withToken($token)->postJson('/api/crm/pelanggan', [
        'nama_pelanggan' => 'Dewi Lestari',
        'no_wa' => '081299998888',
        'tipe_pembeli' => 'Ritel',
        'kanal_asal' => 'Instagram',
        'username_marketplace' => 'dewi_ig',
    ]);
    $res->assertCreated()->assertJsonPath('data.no_wa', '+6281299998888');
    $idPelanggan = $res->json('data.id_pelanggan');

    // Duplikasi WA ditolak
    $this->withToken($token)->postJson('/api/crm/pelanggan', [
        'nama_pelanggan' => 'Dewi Duplikat',
        'no_wa' => '+6281299998888',
    ])->assertStatus(422);

    // Broadcast pertama berhasil, kedua dalam 7 hari ditolak
    $this->withToken($token)->postJson("/api/crm/pelanggan/{$idPelanggan}/broadcast")->assertOk();
    $this->withToken($token)->postJson("/api/crm/pelanggan/{$idPelanggan}/broadcast")->assertStatus(422);
});

it('mengelola SCM: stock opname, mutasi antar cabang, dan three-way matching pembelian', function () {
    $spvToken = jwtToken('spv.medankota');
    $ownerToken = jwtToken('owner');
    $kasirSbToken = jwtToken('kasir.setiabudi');

    // 1. Stock Opname: Supervisor ajukan -> Owner setujui -> stok berubah + audit log
    $stok = StokProduk::where('id_cabang', 2)->where('jumlah_stok', '>=', 5)->first();
    $opname = $this->withToken($spvToken)->postJson('/api/scm/opname', [
        'id_stok' => $stok->id_stok,
        'stok_fisik' => 12,
        'alasan' => 'Hitung ulang rak depan',
    ])->assertCreated();
    $idOpname = $opname->json('data.id_opname');

    $this->withToken($spvToken)->patchJson("/api/scm/opname/{$idOpname}/proses", ['setuju' => true])->assertForbidden();
    $this->withToken($ownerToken)->patchJson("/api/scm/opname/{$idOpname}/proses", ['setuju' => true])->assertOk();
    expect($stok->fresh()->jumlah_stok)->toBe(12);
    expect(AuditLog::where('aksi', 'APPROVE_STOCK_OPNAME')->exists())->toBeTrue();

    // 2. Mutasi antar cabang: Cabang 2 -> Cabang 3
    $asal = StokProduk::where('id_cabang', 2)->where('jumlah_stok', '>=', 5)->first();
    $tujuanSebelum = StokProduk::where('id_cabang', 3)->where('id_produk', $asal->id_produk)->where('ukuran', $asal->ukuran)->value('jumlah_stok') ?? 0;

    $mutasi = $this->withToken($spvToken)->postJson('/api/scm/mutasi', [
        'id_produk' => $asal->id_produk,
        'ukuran' => $asal->ukuran,
        'id_cabang_asal' => 2,
        'id_cabang_tujuan' => 3,
        'qty' => 3,
    ])->assertCreated();
    $idMutasi = $mutasi->json('data.id_mutasi');

    expect($asal->fresh()->jumlah_stok)->toBe($asal->jumlah_stok - 3);
    $this->withToken($kasirSbToken)->patchJson("/api/scm/mutasi/{$idMutasi}/terima")->assertOk();
    $tujuanSesudah = StokProduk::where('id_cabang', 3)->where('id_produk', $asal->id_produk)->where('ukuran', $asal->ukuran)->value('jumlah_stok');
    expect($tujuanSesudah)->toBe($tujuanSebelum + 3);

    // 3. Three-Way Matching pembelian tanpa bukti transfer ditolak saat disetujui
    $beli = PembelianStok::create([
        'id_supplier' => 1, 'id_cabang' => 2, 'tgl_pembelian' => now()->toDateString(),
        'total_bayar' => 500000, 'bukti_transfer' => null, 'status_approval' => 'Menunggu',
    ]);
    $this->withToken($ownerToken)->patchJson("/api/scm/pembelian/{$beli->id_pembelian}/proses", ['setuju' => true])->assertStatus(422);
});

it('mengelola HRM: presensi, approval cuti berjenjang, privasi, dan payroll ke jurnal', function () {
    $kasirSbToken = jwtToken('kasir.setiabudi');
    $spvSbToken = jwtToken('spv.setiabudi');
    $ownerToken = jwtToken('owner');

    // Check-in & check-out
    $this->withToken($kasirSbToken)->postJson('/api/hrm/presensi/check-in')->assertCreated();
    $this->withToken($kasirSbToken)->postJson('/api/hrm/presensi/check-in')->assertStatus(422);
    $this->withToken($kasirSbToken)->postJson('/api/hrm/presensi/check-out')->assertOk();

    // Privasi karyawan lain ditolak
    $this->withToken($kasirSbToken)->getJson('/api/hrm/karyawan/2')->assertForbidden();
    $this->withToken($kasirSbToken)->getJson('/api/hrm/karyawan/3')->assertOk();

    // Pengajuan cuti/lembur berjenjang
    $pengajuan = $this->withToken($kasirSbToken)->postJson('/api/hrm/cuti-lembur', [
        'jenis' => 'Lembur',
        'tgl_mulai' => now()->toDateString(),
        'durasi' => 3,
        'alasan' => 'Bongkar muat konveksi',
    ])->assertCreated();
    $idPengajuan = $pengajuan->json('data.id_pengajuan');

    $this->withToken($spvSbToken)->patchJson("/api/hrm/cuti-lembur/{$idPengajuan}/proses", ['setuju' => true])
        ->assertOk()
        ->assertJsonPath('data.status_approval', 'Diverifikasi_Supervisor');
    $this->withToken($ownerToken)->patchJson("/api/hrm/cuti-lembur/{$idPengajuan}/proses", ['setuju' => true])
        ->assertOk()
        ->assertJsonPath('data.status_approval', 'Disetujui');

    // Hitung & setujui payroll -> catat ke keuangan_operasional
    $periode = now()->format('Y-m');
    $payrollRes = $this->withToken($ownerToken)->postJson('/api/hrm/payroll/hitung', ['periode_bulan' => $periode])->assertOk();
    $idPayroll = $payrollRes->json('data.0.id_payroll');

    $this->withToken($ownerToken)->patchJson("/api/hrm/payroll/{$idPayroll}/setujui")->assertOk();
    expect(KeuanganOperasional::where('keterangan', 'like', "Payroll {$periode}%")->exists())->toBeTrue();
});

it('mengelola POS: promo, otorisasi diskon PIN, idempotency, dan void/retur', function () {
    $kasirToken = jwtToken('kasir.medankota');
    $spvToken = jwtToken('spv.medankota');
    $stok = StokProduk::with('produk')->where('id_cabang', 2)->where('jumlah_stok', '>=', 5)->first();
    $awal = $stok->jumlah_stok;

    // 1. Promo KIDS10 + Idempotency key
    $payload = [
        'id_produk' => $stok->id_produk,
        'ukuran' => $stok->ukuran,
        'jumlah' => 2,
        'id_cabang' => 2,
        'kanal_penjualan' => 'Offline',
        'id_pelanggan' => 1,
        'kode_promo' => 'KIDS10',
        'idempotency_key' => 'idem-test-001',
    ];
    $trx1 = $this->withToken($kasirToken)->postJson('/api/sales/transaksi', $payload)->assertCreated();
    $trx2 = $this->withToken($kasirToken)->postJson('/api/sales/transaksi', $payload)->assertCreated();
    expect($trx1->json('data.id_penjualan'))->toBe($trx2->json('data.id_penjualan'));
    expect($stok->fresh()->jumlah_stok)->toBe($awal - 2);

    // 2. Diskon khusus > 15% butuh PIN Owner, 10% cukup PIN Supervisor
    $this->withToken($kasirToken)->postJson('/api/sales/transaksi', [
        'id_produk' => $stok->id_produk,
        'ukuran' => $stok->ukuran,
        'jumlah' => 1,
        'id_cabang' => 2,
        'kanal_penjualan' => 'Offline',
        'diskon_persen' => 10,
    ])->assertStatus(422);

    $this->withToken($kasirToken)->postJson('/api/sales/transaksi', [
        'id_produk' => $stok->id_produk,
        'ukuran' => $stok->ukuran,
        'jumlah' => 1,
        'id_cabang' => 2,
        'kanal_penjualan' => 'Offline',
        'diskon_persen' => 10,
        'pin_otorisasi' => '123456',
    ])->assertCreated();

    // 3. Void transaksi -> stok kembali setelah disetujui Supervisor
    $idPenjualan = $trx1->json('data.id_penjualan');
    $sebelumVoid = $stok->fresh()->jumlah_stok;
    $retur = $this->withToken($kasirToken)->postJson("/api/sales/transaksi/{$idPenjualan}/retur-void", [
        'jenis' => 'Void',
        'alasan' => 'Salah input ukuran',
    ])->assertCreated();
    $idRetur = $retur->json('data.id_retur');

    $this->withToken($spvToken)->patchJson("/api/sales/retur-void/{$idRetur}/proses", ['setuju' => true])->assertOk();
    expect($stok->fresh()->jumlah_stok)->toBe($sebelumVoid + 2);
});

it('merender seluruh halaman frontend baru (CRM, HRM, Audit) dan menjaga RBAC web', function () {
    $owner = User::where('username', 'owner')->first();
    $spv = User::where('username', 'spv.medankota')->first();
    $kasir = User::where('username', 'kasir.medankota')->first();

    // Owner dapat membuka seluruh halaman termasuk CRM, HRM, Audit
    foreach (['/pelanggan', '/sdm', '/audit-persetujuan', '/pelanggan/ekspor'] as $url) {
        $this->actingAs($owner)->get($url)->assertOk();
    }

    // Supervisor dapat membuka CRM, HRM, Audit, tapi ditolak ekspor CRM
    foreach (['/pelanggan', '/sdm', '/audit-persetujuan'] as $url) {
        $this->actingAs($spv)->get($url)->assertOk();
    }
    $this->actingAs($spv)->get('/pelanggan/ekspor')->assertForbidden();

    // Admin Cabang dapat membuka CRM & HRM, tapi ditolak Audit & ekspor CRM
    foreach (['/pelanggan', '/sdm'] as $url) {
        $this->actingAs($kasir)->get($url)->assertOk();
    }
    $this->actingAs($kasir)->get('/audit-persetujuan')->assertForbidden();
    $this->actingAs($kasir)->get('/pelanggan/ekspor')->assertForbidden();

    // Form web CRM & HRM berjalan tanpa error
    $this->actingAs($kasir)->post('/pelanggan', [
        'nama_pelanggan' => 'Budi Santoso',
        'no_wa' => '081277776666',
        'tipe_pembeli' => 'Ritel',
        'kanal_asal' => 'Offline',
    ])->assertSessionHasNoErrors();

    $this->actingAs($kasir)->post('/sdm/cuti-lembur', [
        'jenis' => 'Cuti',
        'tgl_mulai' => now()->addDay()->toDateString(),
        'durasi' => 1,
        'alasan' => 'Keperluan keluarga',
    ])->assertSessionHasNoErrors();
});
