<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pertanyaan_lanjutans')) {
            DB::table('pertanyaan_lanjutans')
                ->where('status', 3)
                ->update(['status' => 2]);

            if (Schema::hasColumn('pertanyaan_lanjutans', 'jenis_tindak_lanjut')) {
                DB::table('pertanyaan_lanjutans')
                    ->where('jenis_tindak_lanjut', 'ditutup')
                    ->update(['jenis_tindak_lanjut' => null]);
            }

            if (Schema::hasColumn('pertanyaan_lanjutans', 'catatan_penutupan')) {
                Schema::table('pertanyaan_lanjutans', function (Blueprint $table) {
                    $table->dropColumn('catatan_penutupan');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pertanyaan_lanjutans') && !Schema::hasColumn('pertanyaan_lanjutans', 'catatan_penutupan')) {
            Schema::table('pertanyaan_lanjutans', function (Blueprint $table) {
                $table->text('catatan_penutupan')->nullable()->after('jenis_tindak_lanjut');
            });
        }
    }
};
