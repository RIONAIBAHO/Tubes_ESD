<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ekstensi skema ERP sesuai PRD Bab IV (Tabel 23: CRM & HRM) dan Bab V
 * (Segregation of Duties, Approval Workflow, Audit Trail, Promo, Retur/Void, Opname, Mutasi).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('Owner', 'Supervisor_Cabang', 'Admin_Cabang') NOT NULL DEFAULT 'Admin_Cabang'");
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('pin_otorisasi', 255)->nullable()->after('role');
            $table->decimal('gaji_pokok', 12, 2)->default(0)->after('pin_otorisasi');
            $table->text('no_rekening_gaji')->nullable()->after('gaji_pokok');
            $table->text('alamat_domisili')->nullable()->after('no_rekening_gaji');
        });

        Schema::table('cabang', function (Blueprint $table) {
            $table->string('ip_whitelist', 45)->nullable()->after('is_pusat');
        });

        // ------------------------------------------------------------------ Modul CRM (PRD Tabel 23 & 5.5)
        Schema::create('pelanggan', function (Blueprint $table) {
            $table->id('id_pelanggan');
            $table->string('nama_pelanggan', 100);
            $table->string('no_wa', 20)->unique();
            $table->enum('tipe_pembeli', ['Ritel', 'Reseller'])->default('Ritel');
            $table->enum('kanal_asal', ['Offline', 'Facebook', 'Instagram', 'TikTok', 'Shopee', 'Tokopedia'])->default('Offline');
            $table->string('username_marketplace', 80)->nullable()->unique();
            $table->unsignedInteger('total_poin')->default(0);
            $table->timestamp('last_broadcast_at')->nullable();
            $table->timestamps();
        });

        // ------------------------------------------------------------------ Modul Marketing & Sales (PRD 5.3.1, 5.3.2, 5.8)
        Schema::create('promo', function (Blueprint $table) {
            $table->id('id_promo');
            $table->string('kode_promo', 30)->unique();
            $table->string('nama_promo', 120);
            $table->decimal('diskon_persen', 5, 2)->default(0);
            $table->date('tgl_mulai');
            $table->date('tgl_selesai');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::table('transaksi_penjualan', function (Blueprint $table) {
            $table->foreignId('id_pelanggan')->nullable()->after('id_user')->constrained('pelanggan', 'id_pelanggan')->nullOnDelete();
            $table->foreignId('id_promo')->nullable()->after('kanal_penjualan')->constrained('promo', 'id_promo')->nullOnDelete();
            $table->decimal('diskon_persen', 5, 2)->default(0)->after('id_promo');
            $table->decimal('diskon_nominal', 14, 2)->default(0)->after('diskon_persen');
            $table->enum('status_approval_diskon', ['None', 'Menunggu', 'Disetujui', 'Ditolak'])->default('None')->after('status');
            $table->foreignId('diskon_approved_by')->nullable()->after('status_approval_diskon')->constrained('users', 'id_user')->nullOnDelete();
            $table->string('idempotency_key', 64)->nullable()->unique()->after('diskon_approved_by');
        });

        Schema::create('retur_void_penjualan', function (Blueprint $table) {
            $table->id('id_retur');
            $table->foreignId('id_penjualan')->constrained('transaksi_penjualan', 'id_penjualan')->cascadeOnDelete();
            $table->foreignId('id_user')->constrained('users', 'id_user');
            $table->enum('jenis', ['Void', 'Retur']);
            $table->text('alasan');
            $table->enum('status_approval', ['Menunggu', 'Disetujui', 'Ditolak'])->default('Menunggu');
            $table->foreignId('approved_by')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        // ------------------------------------------------------------------ Modul SCM (PRD 5.3.3, 5.6)
        Schema::table('pembelian_stok', function (Blueprint $table) {
            $table->enum('status_approval', ['Menunggu', 'Disetujui', 'Ditolak'])->default('Disetujui')->after('bukti_transfer');
            $table->foreignId('verified_by')->nullable()->after('status_approval')->constrained('users', 'id_user')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->after('verified_by')->constrained('users', 'id_user')->nullOnDelete();
        });

        Schema::create('stock_opname', function (Blueprint $table) {
            $table->id('id_opname');
            $table->foreignId('id_stok')->constrained('stok_produk', 'id_stok')->cascadeOnDelete();
            $table->foreignId('id_user')->constrained('users', 'id_user');
            $table->integer('stok_sistem');
            $table->integer('stok_fisik');
            $table->integer('selisih');
            $table->text('alasan');
            $table->enum('status_approval', ['Menunggu', 'Disetujui', 'Ditolak'])->default('Menunggu');
            $table->foreignId('approved_by')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('mutasi_stok_cabang', function (Blueprint $table) {
            $table->id('id_mutasi');
            $table->string('no_surat_jalan', 40)->unique();
            $table->foreignId('id_produk')->constrained('produk', 'id_produk');
            $table->string('ukuran', 10);
            $table->foreignId('id_cabang_asal')->constrained('cabang', 'id_cabang');
            $table->foreignId('id_cabang_tujuan')->constrained('cabang', 'id_cabang');
            $table->unsignedInteger('qty');
            $table->enum('status', ['Dikirim', 'Diterima', 'Dibatalkan'])->default('Dikirim');
            $table->foreignId('created_by')->constrained('users', 'id_user');
            $table->foreignId('received_by')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });

        // ------------------------------------------------------------------ Modul HRM (PRD Tabel 23, 5.3.4, 5.7)
        Schema::create('presensi_karyawan', function (Blueprint $table) {
            $table->id('id_presensi');
            $table->foreignId('id_user')->constrained('users', 'id_user')->cascadeOnDelete();
            $table->foreignId('id_cabang')->constrained('cabang', 'id_cabang');
            $table->date('tanggal');
            $table->time('jam_masuk')->nullable();
            $table->time('jam_pulang')->nullable();
            $table->enum('status_hadir', ['Hadir', 'Terlambat', 'Izin', 'Cuti', 'Alpha'])->default('Hadir');
            $table->string('ip_cabang', 45)->nullable();
            $table->timestamps();

            $table->unique(['id_user', 'tanggal']);
        });

        Schema::create('pengajuan_cuti_lembur', function (Blueprint $table) {
            $table->id('id_pengajuan');
            $table->foreignId('id_user')->constrained('users', 'id_user')->cascadeOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->enum('jenis', ['Cuti', 'Lembur']);
            $table->date('tgl_mulai');
            $table->unsignedInteger('durasi')->default(1); // hari (Cuti) atau jam (Lembur)
            $table->text('alasan')->nullable();
            $table->enum('status_approval', ['Menunggu', 'Diverifikasi_Supervisor', 'Disetujui', 'Ditolak'])->default('Menunggu');
            $table->timestamps();
        });

        Schema::create('payroll', function (Blueprint $table) {
            $table->id('id_payroll');
            $table->foreignId('id_user')->constrained('users', 'id_user')->cascadeOnDelete();
            $table->string('periode_bulan', 7); // YYYY-MM
            $table->decimal('gaji_pokok', 12, 2)->default(0);
            $table->decimal('tunjangan_lembur', 12, 2)->default(0);
            $table->decimal('komisi_penjualan', 12, 2)->default(0);
            $table->decimal('total_gaji', 14, 2)->default(0);
            $table->enum('status', ['Draft', 'Dikunci', 'Disetujui'])->default('Draft');
            $table->foreignId('approved_by')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['id_user', 'periode_bulan']);
        });

        // ------------------------------------------------------------------ Audit Trail (PRD 5.3)
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id('id_log');
            $table->foreignId('id_user')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            $table->string('aksi', 80);
            $table->string('entitas', 80);
            $table->unsignedBigInteger('id_entitas')->nullable();
            $table->json('data_lama')->nullable();
            $table->json('data_baru')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach ([
            'audit_logs',
            'payroll',
            'pengajuan_cuti_lembur',
            'presensi_karyawan',
            'mutasi_stok_cabang',
            'stock_opname',
            'retur_void_penjualan',
            'promo',
            'pelanggan',
        ] as $t) {
            Schema::dropIfExists($t);
        }

        Schema::table('pembelian_stok', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropForeign(['approved_by']);
            $table->dropColumn(['status_approval', 'verified_by', 'approved_by']);
        });

        Schema::table('transaksi_penjualan', function (Blueprint $table) {
            $table->dropForeign(['id_pelanggan']);
            $table->dropForeign(['id_promo']);
            $table->dropForeign(['diskon_approved_by']);
            $table->dropColumn([
                'id_pelanggan', 'id_promo', 'diskon_persen', 'diskon_nominal',
                'status_approval_diskon', 'diskon_approved_by', 'idempotency_key',
            ]);
        });

        Schema::table('cabang', function (Blueprint $table) {
            $table->dropColumn('ip_whitelist');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['pin_otorisasi', 'gaji_pokok', 'no_rekening_gaji', 'alamat_domisili']);
        });
    }
};
