<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambah kolom unit pada tabel users jika belum ada
        if (!Schema::hasColumn('users', 'unit')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('unit', 50)->default('umum')->after('role')->index();
            });
        }

        // Set semua akun pengguna yang sudah terdaftar menjadi unit 'umum'
        DB::table('users')->whereNull('unit')->orWhere('unit', '')->update(['unit' => 'umum']);

        // 2. Tambah kolom fakultas & nrp pada tabel pertanyaan_lanjutans jika belum ada
        if (!Schema::hasColumn('pertanyaan_lanjutans', 'fakultas')) {
            Schema::table('pertanyaan_lanjutans', function (Blueprint $table) {
                $table->string('fakultas', 50)->default('umum')->after('isi_pertanyaan')->index();
            });
        }

        if (!Schema::hasColumn('pertanyaan_lanjutans', 'nrp')) {
            Schema::table('pertanyaan_lanjutans', function (Blueprint $table) {
                $table->string('nrp', 20)->nullable()->after('email_mahasiswa');
            });
        }

        // Ubah pertanyaan_id pada pertanyaan_lanjutans menjadi nullable jika mahasiswa mengajukan pertanyaan baru independen
        if (DB::connection()->getDriverName() === 'sqlite') {
            Schema::table('pertanyaan_lanjutans', function (Blueprint $table) {
                $table->foreignId('pertanyaan_id')->nullable()->change();
            });
        } else {
            DB::statement("ALTER TABLE pertanyaan_lanjutans MODIFY pertanyaan_id BIGINT UNSIGNED NULL");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'unit')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('unit');
            });
        }

        if (Schema::hasColumn('pertanyaan_lanjutans', 'fakultas')) {
            Schema::table('pertanyaan_lanjutans', function (Blueprint $table) {
                $table->dropColumn('fakultas');
            });
        }

        if (Schema::hasColumn('pertanyaan_lanjutans', 'nrp')) {
            Schema::table('pertanyaan_lanjutans', function (Blueprint $table) {
                $table->dropColumn('nrp');
            });
        }
    }
};
