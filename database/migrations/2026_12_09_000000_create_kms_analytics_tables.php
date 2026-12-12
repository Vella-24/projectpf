<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('kms_kunjungans')) {
            Schema::create('kms_kunjungans', function (Blueprint $table) {
                $table->id();
                $table->string('session_token', 100)->nullable()->index();
                $table->string('nrp', 20)->nullable()->index();
                $table->string('fakultas_asal', 50)->nullable()->index();
                $table->string('unit_tujuan', 50)->nullable()->index();
                $table->foreignId('kategori_id')->nullable()->constrained('kategoris')->nullOnDelete();
                $table->foreignId('pertanyaan_id')->nullable()->constrained('pertanyaans')->nullOnDelete();
                $table->string('kata_kunci', 255)->nullable()->index();
                $table->string('kanal', 40)->default('beranda')->index();
                $table->timestamps();

                $table->index('created_at');
            });
        }

        if (!Schema::hasTable('pertanyaan_feedbacks')) {
            Schema::create('pertanyaan_feedbacks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pertanyaan_id')->constrained('pertanyaans')->cascadeOnDelete();
                $table->foreignId('kategori_id')->nullable()->constrained('kategoris')->nullOnDelete();
                $table->string('unit_faq', 50)->default('umum')->index();
                $table->string('nrp', 20)->nullable()->index();
                $table->string('fakultas_asal', 50)->nullable()->index();
                $table->boolean('membantu')->index();
                $table->string('session_token', 100)->nullable()->index();
                $table->timestamps();

                $table->index('created_at');
            });
        }

        Schema::table('pertanyaan_lanjutans', function (Blueprint $table) {
            if (!Schema::hasColumn('pertanyaan_lanjutans', 'kategori_id')) {
                $table->foreignId('kategori_id')
                    ->nullable()
                    ->after('pertanyaan_id')
                    ->constrained('kategoris')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('pertanyaan_lanjutans', 'kanal')) {
                $table->string('kanal', 50)->nullable()->after('fakultas')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('pertanyaan_lanjutans', function (Blueprint $table) {
            if (Schema::hasColumn('pertanyaan_lanjutans', 'kategori_id')) {
                $table->dropConstrainedForeignId('kategori_id');
            }
            if (Schema::hasColumn('pertanyaan_lanjutans', 'kanal')) {
                $table->dropColumn('kanal');
            }
        });

        Schema::dropIfExists('pertanyaan_feedbacks');
        Schema::dropIfExists('kms_kunjungans');
    }
};
