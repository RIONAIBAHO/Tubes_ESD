<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel cabang dan users (PRD Bab III, Tabel 12 & 13).
 * cabang dibuat lebih dulu karena users.id_cabang berelasi ke cabang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cabang', function (Blueprint $table) {
            $table->id('id_cabang');
            $table->string('nama_cabang', 100);
            $table->enum('tipe_kanal', ['Offline', 'Online'])->default('Offline');
            $table->text('alamat')->nullable();
            $table->string('no_telepon', 20)->nullable();
            // Gudang pusat: tempat stok induk sebelum didistribusikan ke cabang toko.
            $table->boolean('is_pusat')->default(false);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id('id_user');
            $table->foreignId('id_cabang')->nullable()->constrained('cabang', 'id_cabang')->nullOnDelete();
            $table->string('nama_lengkap', 100);
            $table->string('username', 50)->unique();
            $table->string('password', 255);
            $table->enum('role', ['Owner', 'Supervisor_Cabang', 'Admin_Cabang'])->default('Admin_Cabang');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('username')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
        Schema::dropIfExists('cabang');
    }
};
