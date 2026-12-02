<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('import_batches')) {
            Schema::create('import_batches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('unit', 50)->default('umum')->index();
                $table->string('nama_file', 255);
                $table->unsignedInteger('total_baris')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasColumn('pertanyaans', 'import_batch_id')) {
            Schema::table('pertanyaans', function (Blueprint $table) {
                $table->foreignId('import_batch_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('import_batches')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pertanyaans', 'import_batch_id')) {
            Schema::table('pertanyaans', function (Blueprint $table) {
                $table->dropForeign(['import_batch_id']);
                $table->dropColumn('import_batch_id');
            });
        }

        Schema::dropIfExists('import_batches');
    }
};
