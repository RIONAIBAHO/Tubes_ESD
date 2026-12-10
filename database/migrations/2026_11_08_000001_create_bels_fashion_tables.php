<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema inti Bels Fashion Distro Kids (PRD Bab III, Tabel 14-21) + 3 tabel
 * pendukung alur yang tampil di desain: detail_pembelian, riwayat_laporan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_barang', function (Blueprint $table) {
            $table->id('id_kategori');
            $table->string('nama_kategori', 80);
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('produk', function (Blueprint $table) {
            $table->id('id_produk');
            $table->foreignId('id_kategori')->constrained('kategori_barang', 'id_kategori');
            $table->string('kode_produk', 30)->unique();
            $table->string('nama_produk', 120);
            $table->string('warna', 40)->nullable();
            $table->decimal('harga_beli', 12, 2)->default(0);
            $table->decimal('harga_jual', 12, 2)->default(0);
            // Batas stok menipis per produk (PRD SE-02: misal <= 3 pcs).
            $table->unsignedInteger('batas_minimum')->default(3);
            $table->string('foto')->nullable();
            $table->timestamps();
        });

        Schema::create('stok_produk', function (Blueprint $table) {
            $table->id('id_stok');
            $table->foreignId('id_produk')->constrained('produk', 'id_produk')->cascadeOnDelete();
            $table->foreignId('id_cabang')->constrained('cabang', 'id_cabang');
            $table->string('ukuran', 10);
            $table->integer('jumlah_stok')->default(0);
            $table->date('tgl_masuk_terakhir');
            $table->date('tgl_terjual_terakhir')->nullable();
            $table->timestamps();

            $table->unique(['id_produk', 'id_cabang', 'ukuran']);
        });

        Schema::create('supplier', function (Blueprint $table) {
            $table->id('id_supplier');
            $table->string('nama_supplier', 100);
            $table->string('kota', 60)->default('Bandung');
            $table->string('no_wa', 20);
            $table->string('no_rekening', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('pembelian_stok', function (Blueprint $table) {
            $table->id('id_pembelian');
            $table->foreignId('id_supplier')->constrained('supplier', 'id_supplier');
            $table->foreignId('id_cabang')->constrained('cabang', 'id_cabang');
            $table->date('tgl_pembelian');
            $table->decimal('total_bayar', 14, 2)->default(0);
            $table->string('bukti_transfer', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('detail_pembelian', function (Blueprint $table) {
            $table->id('id_detail_beli');
            $table->foreignId('id_pembelian')->constrained('pembelian_stok', 'id_pembelian')->cascadeOnDelete();
            $table->foreignId('id_stok')->constrained('stok_produk', 'id_stok');
            $table->unsignedInteger('qty');
            $table->decimal('harga_satuan', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('transaksi_penjualan', function (Blueprint $table) {
            $table->id('id_penjualan');
            $table->string('no_transaksi', 30)->unique();
            $table->foreignId('id_cabang')->constrained('cabang', 'id_cabang');
            $table->foreignId('id_user')->constrained('users', 'id_user');
            $table->dateTime('tgl_transaksi');
            $table->enum('kanal_penjualan', ['Offline', 'Facebook', 'Instagram', 'TikTok', 'Shopee', 'Tokopedia'])->default('Offline');
            $table->decimal('total_omset', 14, 2)->default(0);
            $table->enum('status', ['Lunas', 'Menunggu'])->default('Lunas');
            $table->timestamps();

            $table->index('tgl_transaksi');
        });

        Schema::create('detail_penjualan', function (Blueprint $table) {
            $table->id('id_detail_jual');
            $table->foreignId('id_penjualan')->constrained('transaksi_penjualan', 'id_penjualan')->cascadeOnDelete();
            $table->foreignId('id_stok')->constrained('stok_produk', 'id_stok');
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('harga_satuan', 12, 2)->default(0);
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('keuangan_operasional', function (Blueprint $table) {
            $table->id('id_keuangan');
            $table->foreignId('id_cabang')->nullable()->constrained('cabang', 'id_cabang')->nullOnDelete();
            $table->date('tgl_catat');
            $table->enum('jenis_arus', ['Masuk', 'Keluar']);
            $table->enum('kategori_kas', ['Modal_Usaha', 'Modal_Kerja', 'Penjualan', 'Pembelian_Stok', 'Operasional']);
            // Rincian pos operasional: Gaji karyawan, Sewa dan operasional, Pemasaran.
            $table->string('sub_kategori', 60)->nullable();
            $table->decimal('nominal', 14, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->enum('status', ['Tercatat', 'Menunggu'])->default('Tercatat');
            $table->timestamps();

            $table->index('tgl_catat');
        });

        Schema::create('riwayat_laporan', function (Blueprint $table) {
            $table->id('id_laporan');
            $table->foreignId('id_user')->constrained('users', 'id_user');
            $table->string('jenis', 30);
            $table->string('nama_laporan', 150);
            $table->date('periode_awal');
            $table->date('periode_akhir');
            $table->foreignId('id_cabang')->nullable()->constrained('cabang', 'id_cabang')->nullOnDelete();
            $table->enum('format', ['PDF', 'Excel']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['riwayat_laporan', 'keuangan_operasional', 'detail_penjualan', 'transaksi_penjualan',
            'detail_pembelian', 'pembelian_stok', 'supplier', 'stok_produk', 'produk', 'kategori_barang'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
