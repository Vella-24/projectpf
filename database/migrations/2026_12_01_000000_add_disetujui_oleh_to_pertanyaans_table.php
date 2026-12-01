<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pertanyaans', function (Blueprint $table) {
            if (!Schema::hasColumn('pertanyaans', 'disetujui_oleh')) {
                $table->foreignId('disetujui_oleh')
                    ->nullable()
                    ->after('review_diambil_pada')
                    ->constrained('users')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('pertanyaans', 'disetujui_pada')) {
                $table->timestamp('disetujui_pada')->nullable()->after('disetujui_oleh');
            }
        });

        // Backfill data tayang lama bila sudah ada catatan disetujui_oleh di riwayat atau dibuat langsung oleh Super Admin
        try {
            $published = DB::table('pertanyaans')
                ->where('status', 2)
                ->whereNull('disetujui_oleh')
                ->select('id', 'user_id', 'updated_at')
                ->get();

            foreach ($published as $row) {
                $approverId = DB::table('riwayat_jawaban')
                    ->where('pertanyaan_id', $row->id)
                    ->whereNotNull('disetujui_oleh')
                    ->orderByDesc('id')
                    ->value('disetujui_oleh');

                if (!$approverId && $row->user_id) {
                    $creatorRole = DB::table('users')->where('id', $row->user_id)->value('role');
                    if ($creatorRole === 'super_admin') {
                        $approverId = $row->user_id;
                    }
                }

                if ($approverId) {
                    DB::table('pertanyaans')
                        ->where('id', $row->id)
                        ->update([
                            'disetujui_oleh' => $approverId,
                            'disetujui_pada' => $row->updated_at,
                        ]);
                }
            }
        } catch (\Throwable $e) {
            // Aman dilewati bila tabel riwayat belum terisi
        }
    }

    public function down(): void
    {
        Schema::table('pertanyaans', function (Blueprint $table) {
            if (Schema::hasColumn('pertanyaans', 'disetujui_oleh')) {
                $table->dropForeign(['disetujui_oleh']);
            }

            $cols = array_filter(['disetujui_oleh', 'disetujui_pada'], fn ($c) => Schema::hasColumn('pertanyaans', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
