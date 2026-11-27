<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pertanyaan_lanjutans', function (Blueprint $table) {
            if (!Schema::hasColumn('pertanyaan_lanjutans', 'jenis_tindak_lanjut')) {
                $table->string('jenis_tindak_lanjut', 30)->nullable()->after('jawaban');
            }

            if (!Schema::hasColumn('pertanyaan_lanjutans', 'catatan_penutupan')) {
                $table->text('catatan_penutupan')->nullable()->after('jenis_tindak_lanjut');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pertanyaan_lanjutans', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('pertanyaan_lanjutans', 'jenis_tindak_lanjut') ? 'jenis_tindak_lanjut' : null,
                Schema::hasColumn('pertanyaan_lanjutans', 'catatan_penutupan') ? 'catatan_penutupan' : null,
            ]);

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
