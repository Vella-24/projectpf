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
        // 1. Tambah kolom nama_mahasiswa jika belum ada
        if (!Schema::hasColumn('pertanyaan_lanjutans', 'nama_mahasiswa')) {
            Schema::table('pertanyaan_lanjutans', function (Blueprint $table) {
                $table->string('nama_mahasiswa', 150)->nullable()->after('pertanyaan_id');
            });
        }

        // 2. Bersihkan data lama yang isi_pertanyaan-nya terlanjur diawali [Nama - NRP ...] atau [NRP ...]
        try {
            $rows = DB::table('pertanyaan_lanjutans')->get();
            foreach ($rows as $row) {
                $isi = (string) $row->isi_pertanyaan;
                $nama = $row->nama_mahasiswa;
                $nrp = $row->nrp;
                $updated = false;

                // Pola 1: [Nama Lengkap - NRP 161124009] Pertanyaan
                if (preg_match('/^\[(.*?) - NRP (\d{9})\]\s*(.*)$/s', $isi, $m)) {
                    $nama = $nama ?: trim($m[1]);
                    $nrp = $nrp ?: trim($m[2]);
                    $isi = trim($m[3]);
                    $updated = true;
                }
                // Pola 2: [NRP 161124009] Pertanyaan
                elseif (preg_match('/^\[NRP (\d{9})\]\s*(.*)$/s', $isi, $m)) {
                    $nrp = $nrp ?: trim($m[1]);
                    $isi = trim($m[2]);
                    $updated = true;
                }

                if ($updated) {
                    DB::table('pertanyaan_lanjutans')->where('id', $row->id)->update([
                        'nama_mahasiswa' => $nama,
                        'nrp' => $nrp,
                        'isi_pertanyaan' => $isi,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Abaikan jika tabel kosong
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('pertanyaan_lanjutans', 'nama_mahasiswa')) {
            Schema::table('pertanyaan_lanjutans', function (Blueprint $table) {
                $table->dropColumn('nama_mahasiswa');
            });
        }
    }
};
