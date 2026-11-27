<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pertanyaans', function (Blueprint $table) {
            if (!Schema::hasColumn('pertanyaans', 'mode_penugasan')) {
                $table->string('mode_penugasan', 30)->nullable()->after('status_pembaruan');
            }
            if (!Schema::hasColumn('pertanyaans', 'target_data_entry_id')) {
                $table->foreignId('target_data_entry_id')
                    ->nullable()
                    ->after('mode_penugasan')
                    ->constrained('users')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('pertanyaans', 'pembaruan_ditangani_oleh')) {
                $table->foreignId('pembaruan_ditangani_oleh')
                    ->nullable()
                    ->after('target_data_entry_id')
                    ->constrained('users')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('pertanyaans', 'pembaruan_diambil_pada')) {
                $table->timestamp('pembaruan_diambil_pada')->nullable()->after('pembaruan_ditangani_oleh');
            }
            if (!Schema::hasColumn('pertanyaans', 'pembaruan_diperbarui_oleh')) {
                $table->foreignId('pembaruan_diperbarui_oleh')
                    ->nullable()
                    ->after('pembaruan_diambil_pada')
                    ->constrained('users')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('pertanyaans', 'draft_tags')) {
                $table->json('draft_tags')->nullable()->after('draft_jawaban');
            }
            if (!Schema::hasColumn('pertanyaans', 'diarsipkan_oleh')) {
                $table->foreignId('diarsipkan_oleh')
                    ->nullable()
                    ->after('review_diambil_pada')
                    ->constrained('users')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('pertanyaans', 'diarsipkan_pada')) {
                $table->timestamp('diarsipkan_pada')->nullable()->after('diarsipkan_oleh');
            }
            if (!Schema::hasColumn('pertanyaans', 'alasan_arsip')) {
                $table->text('alasan_arsip')->nullable()->after('diarsipkan_pada');
            }
        });

        Schema::table('riwayat_jawaban', function (Blueprint $table) {
            if (!Schema::hasColumn('riwayat_jawaban', 'jalur_pembaruan')) {
                $table->string('jalur_pembaruan', 40)->default('revisi_awal')->after('jawaban_baru');
            }
            if (!Schema::hasColumn('riwayat_jawaban', 'catatan_perubahan')) {
                $table->text('catatan_perubahan')->nullable()->after('jalur_pembaruan');
            }
            if (!Schema::hasColumn('riwayat_jawaban', 'disetujui_oleh')) {
                $table->foreignId('disetujui_oleh')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });

        Schema::table('notifikasis', function (Blueprint $table) {
            if (!Schema::hasColumn('notifikasis', 'unit')) {
                $table->string('unit', 50)->nullable()->after('role')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('pertanyaans', function (Blueprint $table) {
            foreach (['target_data_entry_id', 'pembaruan_ditangani_oleh', 'pembaruan_diperbarui_oleh', 'diarsipkan_oleh'] as $fkCol) {
                if (Schema::hasColumn('pertanyaans', $fkCol)) {
                    $table->dropForeign([$fkCol]);
                }
            }

            $cols = array_filter([
                'mode_penugasan',
                'target_data_entry_id',
                'pembaruan_ditangani_oleh',
                'pembaruan_diambil_pada',
                'pembaruan_diperbarui_oleh',
                'draft_tags',
                'diarsipkan_oleh',
                'diarsipkan_pada',
                'alasan_arsip',
            ], fn ($c) => Schema::hasColumn('pertanyaans', $c));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('riwayat_jawaban', function (Blueprint $table) {
            if (Schema::hasColumn('riwayat_jawaban', 'disetujui_oleh')) {
                $table->dropForeign(['disetujui_oleh']);
            }
            $cols = array_filter([
                'jalur_pembaruan',
                'catatan_perubahan',
                'disetujui_oleh',
            ], fn ($c) => Schema::hasColumn('riwayat_jawaban', $c));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('notifikasis', function (Blueprint $table) {
            if (Schema::hasColumn('notifikasis', 'unit')) {
                $table->dropIndex(['unit']);
                $table->dropColumn('unit');
            }
        });
    }
};
