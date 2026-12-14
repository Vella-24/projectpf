<?php

namespace Tests\Feature;

use App\Models\ImportBatch;
use App\Models\Kategori;
use App\Models\Pertanyaan;
use App\Models\User;
use App\Services\ExcelImportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use ZipArchive;

class BulkExcelImportDanAccSemuaTest extends TestCase
{
    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('scout.driver', 'null');
        Schema::dropAllTables();

        $migrations = [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2026_10_19_164559_add_role_to_users_table.php',
            'database/migrations/2026_10_19_164600_create_kategoris_table.php',
            'database/migrations/2026_10_22_095616_create_tags_table.php',
            'database/migrations/2026_11_08_151601_add_status_to_users_table.php',
            'database/migrations/2026_11_20_161751_add_user_id_to_kategoris_table.php',
            'database/migrations/2026_11_21_093834_add_session_id_to_users_table.php',
            'database/migrations/2026_11_26_000000_add_activation_columns_to_users_table.php',
        ];

        foreach ($migrations as $file) {
            (require base_path($file))->up();
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('unit', 50)->default('umum')->after('role')->index();
        });

        Schema::create('pertanyaans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_id')->constrained('kategoris')->cascadeOnDelete();
            $table->string('fakultas', 50)->default('umum')->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('judul_pertanyaan');
            $table->longText('isi_jawaban');
            $table->unsignedTinyInteger('status')->default(1);
            $table->text('catatan_validator')->nullable();
            $table->timestamps();
        });

        (require base_path('database/migrations/2026_10_22_095714_create_pertanyaan_tag_table.php'))->up();
        (require base_path('database/migrations/2026_11_09_182222_create_pertanyaan_lanjutans_table.php'))->up();
        (require base_path('database/migrations/2026_11_09_182524_add_validator_assignment_to_pertanyaans_table.php'))->up();
        (require base_path('database/migrations/2026_11_09_200048_add_faq_baru_id_to_pertanyaan_lanjutans_table.php'))->up();
        (require base_path('database/migrations/2026_11_20_182918_create_riwayat_jawaban_table.php'))->up();
        (require base_path('database/migrations/2026_11_20_200000_add_jawaban_lama_dan_baru_to_riwayat_jawaban_table.php'))->up();
        (require base_path('database/migrations/2026_11_20_203000_drop_isi_jawaban_from_riwayat_jawaban_table.php'))->up();
        (require base_path('database/migrations/2026_11_21_150000_add_pembaruan_to_pertanyaans_table.php'))->up();
        (require base_path('database/migrations/2026_11_21_150100_create_notifikasis_table.php'))->up();
        (require base_path('database/migrations/2026_11_22_000000_add_unit_to_users_and_update_pertanyaan_lanjutans.php'))->up();
        (require base_path('database/migrations/2026_11_22_000001_add_nama_mahasiswa_to_pertanyaan_lanjutans.php'))->up();
        (require base_path('database/migrations/2026_11_28_000000_upgrade_pembaruan_kebijakan_and_arsip_system.php'))->up();
        (require base_path('database/migrations/2026_11_29_000000_add_follow_up_resolution_to_pertanyaan_lanjutans.php'))->up();
        (require base_path('database/migrations/2026_12_01_000000_add_disetujui_oleh_to_pertanyaans_table.php'))->up();
        (require base_path('database/migrations/2026_12_01_000001_align_pertanyaan_author_units.php'))->up();
        (require base_path('database/migrations/2026_12_02_000000_create_import_batches_table.php'))->up();
        (require base_path('database/migrations/2026_12_09_000000_create_kms_analytics_tables.php'))->up();

        $this->kategori = Kategori::create([
            'nama_kategori' => 'Layanan Akademik & KRS',
            'deskripsi' => 'Layanan akademik mahasiswa',
        ]);
    }

    private function makeUser(string $role, string $unit = '16', string $status = User::STATUS_AKTIF, ?string $name = null): User
    {
        static $counter = 1;
        $num = $counter++;

        return User::create([
            'name' => $name ?? ucfirst($role) . " {$num}",
            'email' => "bulk{$num}@ubaya.ac.id",
            'password' => bcrypt('secret123'),
            'role' => $role,
            'unit' => $unit,
            'status' => $status,
        ]);
    }

    private function sessionFor(User $user): array
    {
        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'unit' => $user->unit,
            ],
        ];
    }

    public function test_data_entry_sees_import_buttons_and_can_download_valid_xlsx_template(): void
    {
        $de = $this->makeUser('data_entry', '16', User::STATUS_AKTIF, 'DE Teknik');

        $this->withSession($this->sessionFor($de))
            ->get(route('pertanyaan.index'))
            ->assertOk()
            ->assertSee('Import Excel')
            ->assertSee('Download Template Excel (.xlsx)');

        $response = $this->withSession($this->sessionFor($de))
            ->get(route('pertanyaan.import.template'))
            ->assertOk();

        $file = $response->getFile();
        $path = $file->getPathname();

        $excelService = app(ExcelImportService::class);
        $rows = $excelService->readRowsFromXlsx($path);

        $this->assertNotEmpty($rows);
        $this->assertSame(['Kategori', 'Pertanyaan', 'Jawaban', 'Kata Kunci (Tag)'], $rows[0]['cells']);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path) === true);
        $sheet2 = $zip->getFromName('xl/worksheets/sheet2.xml');
        $zip->close();

        $this->assertNotFalse($sheet2);
        $this->assertStringContainsString('PETUNJUK PENGISIAN IMPORT MASSAL', $sheet2);
        $this->assertStringContainsString('Layanan Akademik &amp; KRS', $sheet2);
        $this->assertStringContainsString('Fakultas Teknik', $sheet2);
        $this->assertStringContainsString('Kata Kunci (Tag)', $sheet2);
        $this->assertStringContainsString('Contoh Kata Kunci (Tag)', $sheet2);
        $this->assertStringContainsString('krs, perwalian, susulan', $sheet2);
    }

    public function test_excel_upload_preview_flags_empty_invalid_duplicate_and_confirms_valid_rows_to_validator_queue(): void
    {
        $de = $this->makeUser('data_entry', '16', User::STATUS_AKTIF, 'DE Teknik');
        $val16 = $this->makeUser('validator', '16', User::STATUS_AKTIF, 'Validator Teknik');
        $val11 = $this->makeUser('validator', '11', User::STATUS_AKTIF, 'Validator Farmasi');

        // Pertanyaan eksisting untuk uji deteksi duplikat terhadap DB
        Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $de->id,
            'disetujui_oleh' => $val16->id,
            'judul_pertanyaan' => 'Bagaimana syarat cuti akademik mahasiswa Teknik?',
            'isi_jawaban' => 'Mengajukan surat izin cuti ke dekanat.',
            'status' => Pertanyaan::DISETUJUI,
        ]);

        $excelService = app(ExcelImportService::class);
        $xlsxPath = $excelService->createSimpleXlsx([
            ['Kategori', 'Pertanyaan', 'Jawaban', 'Kata Kunci (Tag)'],
            ['Layanan Akademik & KRS', 'Bagaimana alur pendaftaran Tugas Akhir FT?', 'Daftar melalui portal TA Teknik dengan persetujuan dosen wali.', 'ta, #tugas akhir; skripsift'],
            ['Layanan Akademik & KRS', 'Kapan jadwal yudisium semester gasal FT?', 'Dilaksanakan pada minggu terakhir Januari setiap tahun.', ''],
            ['Layanan Akademik & KRS', 'Pertanyaan tanpa jawaban harus ditandai kosong', '', 'kosong'],
            ['Layanan Akademik & KRS', 'Bagaimana syarat cuti akademik mahasiswa Teknik?', 'Isi jawaban berbeda', 'cuti'],
            ['Layanan Akademik & KRS', 'Bagaimana alur pendaftaran Tugas Akhir FT?', 'Duplikat intra file', 'duplikat'],
            ['Kategori Tidak Ada', 'Pertanyaan dengan kategori tidak terdaftar', 'Jawaban tetap ada', 'invalid'],
        ]);

        $uploadedFile = new UploadedFile(
            $xlsxPath,
            'qa_teknik_2026.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $previewRes = $this->withSession($this->sessionFor($de))
            ->post(route('pertanyaan.import.preview'), [
                'file_excel' => $uploadedFile,
            ]);

        @unlink($xlsxPath);

        $previewRes->assertOk()
            ->assertViewHas('preview', function ($preview) {
                return ($preview['summary']['total'] ?? 0) === 6
                    && ($preview['summary']['valid'] ?? 0) === 2
                    && ($preview['summary']['duplikat'] ?? 0) === 2
                    && ($preview['summary']['invalid'] ?? 0) === 2;
            })
            ->assertSee('Total: 6')
            ->assertSee('Valid: 2')
            ->assertSee('Duplikat: 2')
            ->assertSee('Kosong / Invalid: 2')
            ->assertSee('Peringatan Duplikat')
            ->assertSee('Tetap dapat masuk ke antrean.')
            ->assertSeeText('4 terpilih')
            ->assertSee('Kolom Jawaban tidak boleh kosong.')
            ->assertSee('tidak ditemukan di daftar kategori sistem.')
            ->assertSee('#ta')
            ->assertSee('#tugas akhir')
            ->assertSee('#skripsift');

        $token = $previewRes->viewData('previewToken');
        $this->assertNotEmpty($token);

        // Konfirmasi kirim baris valid
        $this->withSession($this->sessionFor($de))
            ->post(route('pertanyaan.import.confirm'), [
                'preview_token' => $token,
                'selection_submitted' => '1',
                'selected_rows' => [2, 3],
            ])
            ->assertRedirect(route('pertanyaan.index'))
            ->assertSessionHas('sukses');

        $batch = ImportBatch::firstOrFail();
        $this->assertSame('16', $batch->unit);
        $this->assertSame('qa_teknik_2026.xlsx', $batch->nama_file);
        $this->assertSame(2, $batch->total_baris);

        $imported = Pertanyaan::with('tags')
            ->where('import_batch_id', $batch->id)
            ->orderBy('id')
            ->get();
        $this->assertCount(2, $imported);
        foreach ($imported as $row) {
            $this->assertSame(Pertanyaan::MENUNGGU_VALIDASI, $row->status);
            $this->assertSame('16', $row->fakultas);
            $this->assertSame($this->kategori->id, $row->kategori_id);
        }

        $this->assertSame(
            ['skripsift', 'ta', 'tugas akhir'],
            $imported[0]->tags->pluck('nama_tag')->sort()->values()->all()
        );
        $this->assertCount(0, $imported[1]->tags);

        // Antrean Validator menampilkan tag hasil import pada batch & detail item
        $this->withSession($this->sessionFor($val16))
            ->get(route('validator.index', ['status' => 'perlu_ditinjau', 'selected' => $imported[0]->id]))
            ->assertOk()
            ->assertSee('#ta')
            ->assertSee('#tugas akhir')
            ->assertSee('#skripsift');

        // Validator ACC Semua batch tersebut agar langsung tayang dan bisa dicari mahasiswa lewat kata kunci
        $this->withSession($this->sessionFor($val16))
            ->post(route('validator.bulkApprove'), [
                'mode' => 'batch',
                'batch_id' => $batch->id,
            ])
            ->assertRedirect(route('validator.index', ['status' => 'perlu_ditinjau']))
            ->assertSessionHas('sukses');

        $this->get(route('mahasiswa.index', ['q' => 'skripsift']))
            ->assertOk()
            ->assertSee('Bagaimana alur pendaftaran Tugas Akhir FT?')
            ->assertDontSee('Kapan jadwal yudisium semester gasal FT?');

        // Notifikasi hanya dikirim ke Validator unit 16, tidak ke unit 11
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $val16->id,
            'role' => 'validator',
            'unit' => '16',
            'tipe' => 'import_excel',
        ]);
        $this->assertDatabaseMissing('notifikasis', [
            'user_id' => $val11->id,
            'tipe' => 'import_excel',
        ]);
    }

    public function test_validator_sees_grouped_batches_can_acc_selected_and_acc_semua_with_unit_isolation(): void
    {
        $de16 = $this->makeUser('data_entry', '16', User::STATUS_AKTIF, 'DE Teknik');
        $val16A = $this->makeUser('validator', '16', User::STATUS_AKTIF, 'Validator Teknik A');
        $val16B = $this->makeUser('validator', '16', User::STATUS_AKTIF, 'Validator Teknik B');

        $de11 = $this->makeUser('data_entry', '11', User::STATUS_AKTIF, 'DE Farmasi');
        $val11 = $this->makeUser('validator', '11', User::STATUS_AKTIF, 'Validator Farmasi');

        $batchA = ImportBatch::create([
            'user_id' => $de16->id,
            'unit' => '16',
            'nama_file' => 'batch_a_teknik.xlsx',
            'total_baris' => 2,
        ]);

        $batchB = ImportBatch::create([
            'user_id' => $de16->id,
            'unit' => '16',
            'nama_file' => 'batch_b_teknik.xlsx',
            'total_baris' => 2,
        ]);

        $batchOther = ImportBatch::create([
            'user_id' => $de11->id,
            'unit' => '11',
            'nama_file' => 'batch_c_farmasi.xlsx',
            'total_baris' => 1,
        ]);

        $a1 = Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $de16->id,
            'import_batch_id' => $batchA->id,
            'judul_pertanyaan' => 'Import Teknik A1',
            'isi_jawaban' => 'Jawaban A1',
            'status' => Pertanyaan::MENUNGGU_VALIDASI,
        ]);

        $a2 = Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $de16->id,
            'import_batch_id' => $batchA->id,
            'judul_pertanyaan' => 'Import Teknik A2',
            'isi_jawaban' => 'Jawaban A2',
            'status' => Pertanyaan::MENUNGGU_VALIDASI,
        ]);

        $b1 = Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $de16->id,
            'import_batch_id' => $batchB->id,
            'judul_pertanyaan' => 'Import Teknik B1',
            'isi_jawaban' => 'Jawaban B1',
            'status' => Pertanyaan::MENUNGGU_VALIDASI,
        ]);

        // B2 sedang diklaim Validator Teknik B (tidak boleh di-ACC paksa oleh Validator A)
        $b2 = Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $de16->id,
            'import_batch_id' => $batchB->id,
            'judul_pertanyaan' => 'Import Teknik B2 Locked',
            'isi_jawaban' => 'Jawaban B2',
            'status' => Pertanyaan::MENUNGGU_VALIDASI,
            'validator_id' => $val16B->id,
        ]);

        $c1 = Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '11',
            'user_id' => $de11->id,
            'import_batch_id' => $batchOther->id,
            'judul_pertanyaan' => 'Import Farmasi C1',
            'isi_jawaban' => 'Jawaban C1',
            'status' => Pertanyaan::MENUNGGU_VALIDASI,
        ]);

        // 1. Validator Teknik melihat kelompok batch A & B, tidak melihat batch unit 11
        $this->withSession($this->sessionFor($val16A))
            ->get(route('validator.index'))
            ->assertOk()
            ->assertSee('batch_a_teknik.xlsx')
            ->assertSee('batch_b_teknik.xlsx')
            ->assertSee('ACC Semua (4)')
            ->assertSee('ACC Semua Batch (2)')
            ->assertDontSee('batch_c_farmasi.xlsx');

        // Filter kelompok ke Batch A
        $this->withSession($this->sessionFor($val16A))
            ->get(route('validator.index', ['status' => 'perlu_ditinjau', 'batch_id' => $batchA->id]))
            ->assertOk()
            ->assertSee('Import Teknik A1')
            ->assertSee('Import Teknik A2')
            ->assertViewHas('pertanyaans', fn ($items) => $items->count() === 2);

        // Validator Teknik tidak boleh ACC massal batch unit Farmasi
        $this->withSession($this->sessionFor($val16A))
            ->post(route('validator.bulkApprove'), [
                'mode' => 'batch',
                'batch_id' => $batchOther->id,
            ])
            ->assertStatus(404);

        // 2. ACC sebagian via checkbox terpilih (a1)
        $this->withSession($this->sessionFor($val16A))
            ->post(route('validator.bulkApprove'), [
                'mode' => 'selected',
                'pertanyaan_ids' => [$a1->id],
            ])
            ->assertRedirect(route('validator.index', ['status' => 'perlu_ditinjau']))
            ->assertSessionHas('sukses');

        $a1->refresh();
        $a2->refresh();
        $this->assertSame(Pertanyaan::DISETUJUI, $a1->status);
        $this->assertSame($val16A->id, $a1->disetujui_oleh);
        $this->assertSame(Pertanyaan::MENUNGGU_VALIDASI, $a2->status);

        // 3. ACC Semua Batch B (B1 disetujui, B2 yang sedang direview Validator B dilewati)
        $this->withSession($this->sessionFor($val16A))
            ->post(route('validator.bulkApprove'), [
                'mode' => 'batch',
                'batch_id' => $batchB->id,
            ])
            ->assertRedirect(route('validator.index', ['status' => 'perlu_ditinjau']))
            ->assertSessionHas('sukses');

        $b1->refresh();
        $b2->refresh();
        $this->assertSame(Pertanyaan::DISETUJUI, $b1->status);
        $this->assertSame(Pertanyaan::MENUNGGU_VALIDASI, $b2->status);

        // 4. ACC Semua sisa import (a2 disetujui; b2 tetap diklaim B; c1 unit 11 tidak tersentuh)
        $this->withSession($this->sessionFor($val16A))
            ->post(route('validator.bulkApprove'), [
                'mode' => 'all_imports',
            ])
            ->assertRedirect(route('validator.index', ['status' => 'perlu_ditinjau']))
            ->assertSessionHas('sukses');

        $a2->refresh();
        $b2->refresh();
        $c1->refresh();
        $this->assertSame(Pertanyaan::DISETUJUI, $a2->status);
        $this->assertSame(Pertanyaan::MENUNGGU_VALIDASI, $b2->status);
        $this->assertSame(Pertanyaan::MENUNGGU_VALIDASI, $c1->status);

        // Seluruh item yang di-ACC tampil di Konten Tervalidasi & halaman mahasiswa
        $this->withSession($this->sessionFor($val16A))
            ->get(route('validator.tervalidasi'))
            ->assertOk()
            ->assertSee('Import Teknik A1')
            ->assertSee('Import Teknik A2')
            ->assertSee('Import Teknik B1');
    }

    public function test_duplicate_warning_rows_can_still_be_submitted_to_validator_queue(): void
    {
        $de = $this->makeUser('data_entry', '16', User::STATUS_AKTIF, 'DE Teknik');
        $val16 = $this->makeUser('validator', '16', User::STATUS_AKTIF, 'Validator Teknik');

        Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $de->id,
            'disetujui_oleh' => $val16->id,
            'judul_pertanyaan' => 'Bagaimana syarat cuti akademik mahasiswa Teknik?',
            'isi_jawaban' => 'Mengajukan surat izin cuti ke dekanat.',
            'status' => Pertanyaan::DISETUJUI,
        ]);

        $excelService = app(ExcelImportService::class);
        $xlsxPath = $excelService->createSimpleXlsx([
            ['Kategori', 'Pertanyaan', 'Jawaban', 'Kata Kunci (Tag)'],
            ['Layanan Akademik & KRS', 'Bagaimana syarat cuti akademik mahasiswa Teknik?', 'Versi pembaruan syarat cuti semester ini.', 'cuti'],
            ['Layanan Akademik & KRS', 'Bagaimana syarat cuti akademik mahasiswa Teknik?', 'Duplikat intra file yang tetap ingin dikirim.', 'cuti-ulang'],
            ['Layanan Akademik & KRS', 'Pertanyaan kosong tetap ditolak', '', 'kosong'],
        ]);

        $uploadedFile = new UploadedFile(
            $xlsxPath,
            'qa_hanya_duplikat.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $previewRes = $this->withSession($this->sessionFor($de))
            ->post(route('pertanyaan.import.preview'), [
                'file_excel' => $uploadedFile,
            ]);

        @unlink($xlsxPath);

        $previewRes->assertOk()
            ->assertSee('Valid: 0')
            ->assertSee('Duplikat: 2')
            ->assertSee('Kosong / Invalid: 1')
            ->assertSee('Peringatan Duplikat')
            ->assertSeeText('2 terpilih')
            ->assertSee('Konfirmasi &amp; Kirim', false);

        $token = $previewRes->viewData('previewToken');

        // Kirim kedua baris duplikat + coba sertakan baris invalid #4 (harus diabaikan)
        $this->withSession($this->sessionFor($de))
            ->post(route('pertanyaan.import.confirm'), [
                'preview_token' => $token,
                'selection_submitted' => '1',
                'selected_rows' => [2, 3, 4],
            ])
            ->assertRedirect(route('pertanyaan.index'))
            ->assertSessionHas('sukses');

        $batch = ImportBatch::where('nama_file', 'qa_hanya_duplikat.xlsx')->firstOrFail();
        $this->assertSame(2, $batch->total_baris);

        $imported = Pertanyaan::where('import_batch_id', $batch->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $imported);
        $this->assertSame('Versi pembaruan syarat cuti semester ini.', $imported[0]->isi_jawaban);
        $this->assertSame('Duplikat intra file yang tetap ingin dikirim.', $imported[1]->isi_jawaban);
        $this->assertSame(Pertanyaan::MENUNGGU_VALIDASI, $imported[0]->status);
        $this->assertSame(Pertanyaan::MENUNGGU_VALIDASI, $imported[1]->status);

        $this->withSession($this->sessionFor($val16))
            ->get(route('validator.index', ['status' => 'perlu_ditinjau', 'batch_id' => $batch->id]))
            ->assertOk()
            ->assertSee('Bagaimana syarat cuti akademik mahasiswa Teknik?');
    }
}
