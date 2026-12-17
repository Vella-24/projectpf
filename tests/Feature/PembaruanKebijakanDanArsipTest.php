<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Notifikasi;
use App\Models\Pertanyaan;
use App\Models\RiwayatJawaban;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use App\Mail\JawabanPertanyaanMahasiswaMail;
use Tests\TestCase;

class PembaruanKebijakanDanArsipTest extends TestCase
{
    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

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

        // Buat tabel pertanyaans dengan status TINYINT langsung (kompatibel SQLite & MySQL)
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
            'nama_kategori' => 'Akademik',
            'deskripsi' => 'Kebijakan akademik',
        ]);
    }

    private function makeUser(string $role, string $unit = '16', string $status = User::STATUS_AKTIF, string $name = null): User
    {
        static $counter = 1;
        $num = $counter++;

        return User::create([
            'name' => $name ?? ucfirst($role) . " {$num}",
            'email' => "user{$num}@ubaya.ac.id",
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

    private function createPublishedQuestion(?User $creator, string $unit = '16', string $judul = 'Bagaimana syarat cuti kuliah?', string $jawaban = 'Jawaban Versi 1'): Pertanyaan
    {
        return Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => $unit,
            'user_id' => $creator?->id,
            'judul_pertanyaan' => $judul,
            'isi_jawaban' => $jawaban,
            'status' => Pertanyaan::DISETUJUI,
        ]);
    }

    public function test_data_entry_can_save_new_question_without_search_service(): void
    {
        $dataEntry = $this->makeUser('data_entry', '16');

        $this->withSession($this->sessionFor($dataEntry))
            ->post(route('pertanyaan.store'), [
                'kategori_id' => $this->kategori->id,
                'judul_pertanyaan' => 'Cara mengajukan dispensasi kuliah',
                'isi_jawaban' => 'Ajukan permohonan kepada fakultas.',
                'status' => Pertanyaan::MENUNGGU_VALIDASI,
                'tags' => ['dispensasi'],
            ])
            ->assertRedirect(route('pertanyaan.index'))
            ->assertSessionHas('sukses', 'Pertanyaan berhasil dikirim dan menunggu validasi.');

        $this->assertDatabaseHas('pertanyaans', [
            'judul_pertanyaan' => 'Cara mengajukan dispensasi kuliah',
            'status' => Pertanyaan::MENUNGGU_VALIDASI,
        ]);
    }

    public function test_homepage_search_and_suggestions_return_published_questions_without_search_service(): void
    {
        $faq = $this->createPublishedQuestion(
            null,
            'umum',
            'Cara mengajukan dispensasi kuliah',
            'Ajukan permohonan kepada fakultas.'
        );

        $this->get(route('mahasiswa.index', ['q' => 'mengajukan dispensasi']))
            ->assertOk()
            ->assertSee($faq->judul_pertanyaan)
            ->assertSee($faq->isi_jawaban);

        $this->getJson(route('mahasiswa.suggest', ['q' => 'Cara mengajukan dispensasi kuliah']))
            ->assertOk()
            ->assertJsonPath('matches.0.id', $faq->id)
            ->assertJsonPath('matches.0.judul_pertanyaan', $faq->judul_pertanyaan);
    }

    public function test_published_question_is_locked_for_data_entry_edit_and_delete(): void
    {
        $de = $this->makeUser('data_entry', '16');
        $faq = $this->createPublishedQuestion($de, '16');

        $this->assertTrue($faq->isLockedForDataEntry());
        $this->assertTrue($faq->isLockedDeleteForDataEntry());

        $this->withSession($this->sessionFor($de))
            ->get(route('pertanyaan.edit', $faq->id))
            ->assertRedirect(route('pertanyaan.index'))
            ->assertSessionHas('error');

        $this->withSession($this->sessionFor($de))
            ->put(route('pertanyaan.update', $faq->id), [
                'kategori_id' => $this->kategori->id,
                'judul_pertanyaan' => 'Judul Diubah Paksa',
                'isi_jawaban' => 'Jawaban Diubah Paksa',
                'status' => 1,
            ])
            ->assertRedirect(route('pertanyaan.index'))
            ->assertSessionHas('error');

        $this->withSession($this->sessionFor($de))
            ->delete(route('pertanyaan.destroy', $faq->id))
            ->assertRedirect(route('pertanyaan.index'))
            ->assertSessionHas('error');

        $faq->refresh();
        $this->assertSame('Jawaban Versi 1', $faq->isi_jawaban);
    }

    public function test_only_super_admin_can_archive_and_reactivate_and_archived_is_hidden_from_students(): void
    {
        $de = $this->makeUser('data_entry', '16');
        $val = $this->makeUser('validator', '16');
        $sa = $this->makeUser('super_admin', 'umum');
        $faq = $this->createPublishedQuestion($de, '16', 'Kebijakan Cuti Lama', 'Isi Kebijakan Lama');

        // Data Entry & Validator ditolak jika mencoba mengarsipkan
        $this->withSession($this->sessionFor($de))
            ->patch(route('superadmin.pertanyaan.arsipkan', $faq->id))
            ->assertRedirect('/login');

        $this->withSession($this->sessionFor($val))
            ->patch(route('superadmin.pertanyaan.arsipkan', $faq->id))
            ->assertRedirect('/login');

        // Mahasiswa bisa mencari sebelum diarsipkan
        $this->get(route('mahasiswa.search', ['q' => 'Kebijakan Cuti Lama']))
            ->assertStatus(200)
            ->assertSee('Kebijakan Cuti Lama')
            ->assertSee('Tidak Membantu')
            ->assertSee('Belum menemukan jawaban yang sesuai?')
            ->assertDontSee('Portal Staf');

        $this->flushSession()->get('/login')->assertOk();

        // Super Admin tidak boleh menghapus pertanyaan yang sudah disetujui maupun yang sudah diarsipkan
        $this->withSession($this->sessionFor($sa))
            ->delete(route('superadmin.pertanyaan.destroy', $faq->id))
            ->assertRedirect(route('superadmin.pertanyaan.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('pertanyaans', ['id' => $faq->id]);

        // Super Admin mengarsipkan
        $this->withSession($this->sessionFor($sa))
            ->patch(route('superadmin.pertanyaan.arsipkan', $faq->id), [
                'alasan_arsip' => 'Diganti peraturan semester baru',
            ])
            ->assertRedirect();

        // Pertanyaan yang sudah diarsipkan juga tidak bisa dihapus permanen
        $this->withSession($this->sessionFor($sa))
            ->delete(route('superadmin.pertanyaan.destroy', $faq->id))
            ->assertRedirect(route('superadmin.pertanyaan.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('pertanyaans', ['id' => $faq->id]);

        // Draf tetap boleh dihapus oleh Super Admin
        $draft = Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => 'umum',
            'user_id' => $sa->id,
            'judul_pertanyaan' => 'Draf Sementara',
            'isi_jawaban' => 'Isi Draf',
            'status' => Pertanyaan::DRAFT,
        ]);
        $this->withSession($this->sessionFor($sa))
            ->delete(route('superadmin.pertanyaan.destroy', $draft->id))
            ->assertRedirect(route('superadmin.pertanyaan.index'))
            ->assertSessionHas('sukses');
        $this->assertDatabaseMissing('pertanyaans', ['id' => $draft->id]);

        $faq->refresh();
        $this->assertSame(Pertanyaan::DIARSIPKAN, $faq->status);
        $this->assertSame($sa->id, $faq->diarsipkan_oleh);
        $this->assertSame('Diganti peraturan semester baru', $faq->alasan_arsip);

        // Tersembunyi dari pencarian mahasiswa & suggest & follow-up
        $this->get(route('mahasiswa.search', ['q' => 'Kebijakan Cuti Lama']))
            ->assertStatus(200)
            ->assertDontSee('Isi Kebijakan Lama');

        $this->getJson(route('mahasiswa.suggest', ['q' => 'Kebijakan Cuti Lama']))
            ->assertStatus(200)
            ->assertExactJson(['matches' => []]);

        $this->get(route('mahasiswa.pertanyaanLanjutan.create', $faq->id))
            ->assertStatus(404);

        // Super Admin mengaktifkan kembali
        $this->withSession($this->sessionFor($sa))
            ->patch(route('superadmin.pertanyaan.aktifkan', $faq->id))
            ->assertRedirect();

        $faq->refresh();
        $this->assertSame(Pertanyaan::DISETUJUI, $faq->status);
        $this->assertNull($faq->diarsipkan_oleh);

        $this->get(route('mahasiswa.search', ['q' => 'Kebijakan Cuti Lama']))
            ->assertStatus(200)
            ->assertSee('Kebijakan Cuti Lama');
    }

    public function test_jalur_1_perbarui_langsung_archives_old_answer_publishes_immediately_and_clears_jalur_2(): void
    {
        $de = $this->makeUser('data_entry', '16');
        $sa = $this->makeUser('super_admin', 'umum');
        $faq = $this->createPublishedQuestion($de, '16', 'Biaya Wisuda', 'Biaya wisuda lama Rp 500.000');

        // Simulasikan sedang ada siklus Jalur 2 aktif
        $faq->update([
            'status_pembaruan' => Pertanyaan::STATUS_PEMBARUAN_PERLU,
            'mode_penugasan' => Pertanyaan::MODE_PERSONAL,
            'target_data_entry_id' => $de->id,
            'catatan_pembaruan' => 'Sesuaikan tarif',
        ]);

        Notifikasi::create([
            'user_id' => $de->id,
            'role' => 'data_entry',
            'unit' => '16',
            'pertanyaan_id' => $faq->id,
            'tipe' => 'perlu_pembaruan',
            'judul' => 'Perlu Pembaruan',
            'pesan' => 'Sesuaikan tarif',
        ]);

        // Jalur 1: Super Admin Perbarui Langsung
        $response = $this->withSession($this->sessionFor($sa))
            ->put(route('superadmin.pertanyaan.perbaruiLangsung', $faq->id), [
                'kategori_id' => $this->kategori->id,
                'fakultas' => '16',
                'judul_pertanyaan' => 'Biaya Wisuda',
                'isi_jawaban' => 'Biaya wisuda terbaru Rp 750.000',
                'catatan_perubahan' => 'SK Rektor Darurat 2026',
                'tags' => ['wisuda', 'biaya'],
            ]);

        $response->assertRedirect(route('pertanyaan.show', $faq->id));

        $faq->refresh();
        $this->assertSame(Pertanyaan::DISETUJUI, $faq->status);
        $this->assertSame('Biaya wisuda terbaru Rp 750.000', $faq->isi_jawaban);
        $this->assertNull($faq->status_pembaruan);
        $this->assertNull($faq->mode_penugasan);
        $this->assertNull($faq->target_data_entry_id);
        $this->assertNull($faq->draft_jawaban);

        $riwayat = RiwayatJawaban::where('pertanyaan_id', $faq->id)->firstOrFail();
        $this->assertSame('Biaya wisuda lama Rp 500.000', $riwayat->jawaban_lama);
        $this->assertSame('Biaya wisuda terbaru Rp 750.000', $riwayat->jawaban_baru);
        $this->assertSame(RiwayatJawaban::JALUR_LANGSUNG_SUPERADMIN, $riwayat->jalur_pembaruan);
        $this->assertSame('SK Rektor Darurat 2026', $riwayat->catatan_perubahan);
        $this->assertSame($sa->id, $riwayat->user_id);
        $this->assertSame($sa->id, $riwayat->disetujui_oleh);

        $this->assertDatabaseHas('notifikasis', [
            'pertanyaan_id' => $faq->id,
            'tipe' => 'perlu_pembaruan',
            'dibaca' => true,
        ]);

        // Langsung tayang di pencarian mahasiswa tanpa melewati Validator
        $this->get(route('mahasiswa.search', ['q' => 'Biaya Wisuda']))
            ->assertSee('Biaya wisuda terbaru Rp 750.000');
    }

    public function test_jalur_2_aturan_a_routes_to_active_data_entry_creator_and_isolates_other_units(): void
    {
        $deCreator = $this->makeUser('data_entry', '16', User::STATUS_AKTIF, 'DE Pembuat');
        $deColleague = $this->makeUser('data_entry', '16', User::STATUS_AKTIF, 'DE Rekan');
        $valUnit16 = $this->makeUser('validator', '16');
        $valUnit11 = $this->makeUser('validator', '11');

        $faq = $this->createPublishedQuestion($deCreator, '16', 'Aturan Skripsi FT', 'Jawaban Skripsi Lama');

        // Validator unit lain (11) tidak boleh meminta pembaruan pada FAQ unit 16
        $this->withSession($this->sessionFor($valUnit11))
            ->post(route('pertanyaan.mintaPembaruan', $faq->id), [
                'catatan_pembaruan' => 'Coba lintas unit',
            ])
            ->assertStatus(404);

        // Validator unit 16 meminta pembaruan
        $this->withSession($this->sessionFor($valUnit16))
            ->post(route('pertanyaan.mintaPembaruan', $faq->id), [
                'catatan_pembaruan' => 'Perbarui batas SKS skripsi',
            ])
            ->assertRedirect();

        $faq->refresh();
        $this->assertSame(Pertanyaan::STATUS_PEMBARUAN_PERLU, $faq->status_pembaruan);
        $this->assertSame(Pertanyaan::MODE_PERSONAL, $faq->mode_penugasan);
        $this->assertSame($deCreator->id, $faq->target_data_entry_id);

        // Notifikasi hanya masuk ke pembuat awal
        $this->assertDatabaseHas('notifikasis', [
            'pertanyaan_id' => $faq->id,
            'user_id' => $deCreator->id,
            'unit' => '16',
            'tipe' => 'perlu_pembaruan',
        ]);
        $this->assertDatabaseMissing('notifikasis', [
            'pertanyaan_id' => $faq->id,
            'user_id' => $deColleague->id,
        ]);

        // Rekan se-unit tidak boleh edit tugas personal ini
        $this->withSession($this->sessionFor($deColleague))
            ->get(route('pertanyaan.edit', $faq->id))
            ->assertRedirect(route('pertanyaan.index'))
            ->assertSessionHas('error');

        // Pembuat awal bisa membuka edit
        $this->withSession($this->sessionFor($deCreator))
            ->get(route('pertanyaan.edit', $faq->id))
            ->assertStatus(200)
            ->assertSee('Perbarui batas SKS skripsi');
    }

    public function test_jalur_2_aturan_b_routes_to_antrean_bersama_unit_and_isolates_9_other_units(): void
    {
        $sa = $this->makeUser('super_admin', 'umum');
        $deInactive = $this->makeUser('data_entry', '16', User::STATUS_NONAKTIF, 'DE Nonaktif');
        $deUnit16A = $this->makeUser('data_entry', '16', User::STATUS_AKTIF, 'DE 16 A');
        $deUnit16B = $this->makeUser('data_entry', '16', User::STATUS_AKTIF, 'DE 16 B');
        $deUnit11 = $this->makeUser('data_entry', '11', User::STATUS_AKTIF, 'DE Unit 11');
        $valUnit16 = $this->makeUser('validator', '16');

        // Kasus 1: dibuat oleh Super Admin
        $faqFromSA = $this->createPublishedQuestion($sa, '16', 'FAQ Buatan SA', 'Jawaban SA Lama');
        // Kasus 2: dibuat oleh Data Entry yang kini sudah nonaktif
        $faqFromInactive = $this->createPublishedQuestion($deInactive, '16', 'FAQ DE Nonaktif', 'Jawaban Inactive Lama');

        foreach ([$faqFromSA, $faqFromInactive] as $faq) {
            $this->withSession($this->sessionFor($valUnit16))
                ->post(route('pertanyaan.mintaPembaruan', $faq->id), [
                    'catatan_pembaruan' => 'Sesuaikan kebijakan semester baru',
                ])
                ->assertRedirect();

            $faq->refresh();
            $this->assertSame(Pertanyaan::MODE_ANTREAN_UNIT, $faq->mode_penugasan);
            $this->assertNull($faq->target_data_entry_id);

            // Kedua Data Entry aktif di unit 16 menerima notifikasi
            $this->assertDatabaseHas('notifikasis', ['pertanyaan_id' => $faq->id, 'user_id' => $deUnit16A->id, 'unit' => '16']);
            $this->assertDatabaseHas('notifikasis', ['pertanyaan_id' => $faq->id, 'user_id' => $deUnit16B->id, 'unit' => '16']);
            // DE nonaktif dan unit lain (11) TIDAK menerima notifikasi
            $this->assertDatabaseMissing('notifikasis', ['pertanyaan_id' => $faq->id, 'user_id' => $deInactive->id]);
            $this->assertDatabaseMissing('notifikasis', ['pertanyaan_id' => $faq->id, 'user_id' => $deUnit11->id]);
        }

        // Kedua staf unit 16 melihat item Antrean Bersama Unit di dashboard mereka
        $this->withSession($this->sessionFor($deUnit16A))
            ->get(route('pertanyaan.index'))
            ->assertStatus(200)
            ->assertSee('FAQ Buatan SA')
            ->assertSee('FAQ DE Nonaktif')
            ->assertSee('Ambil &amp; Perbarui', false);

        // Unit 11 sama sekali terisolasi dan tidak melihatnya
        $this->withSession($this->sessionFor($deUnit11))
            ->get(route('pertanyaan.index'))
            ->assertStatus(200)
            ->assertDontSee('FAQ Buatan SA')
            ->assertDontSee('FAQ DE Nonaktif');
    }

    public function test_antrean_bersama_unit_claim_locks_other_colleagues_and_supports_release(): void
    {
        $sa = $this->makeUser('super_admin', 'umum');
        $de1 = $this->makeUser('data_entry', '16', User::STATUS_AKTIF, 'Andi Pertama');
        $de2 = $this->makeUser('data_entry', '16', User::STATUS_AKTIF, 'Budi Kedua');
        $val = $this->makeUser('validator', '16');

        $faq = $this->createPublishedQuestion($sa, '16', 'Aturan Praktikum', 'Jawaban Praktikum Lama');

        $this->withSession($this->sessionFor($val))
            ->post(route('pertanyaan.mintaPembaruan', $faq->id), [
                'catatan_pembaruan' => 'Update jadwal lab',
            ]);

        // DE 1 mengambil tugas
        $this->withSession($this->sessionFor($de1))
            ->post(route('pertanyaan.ambilPembaruan', $faq->id))
            ->assertRedirect(route('pertanyaan.edit', $faq->id));

        // DE 2 tidak dapat mengambil lagi dan melihat status "Sudah diambil oleh Andi Pertama"
        $this->withSession($this->sessionFor($de2))
            ->post(route('pertanyaan.ambilPembaruan', $faq->id))
            ->assertRedirect(route('pertanyaan.index'))
            ->assertSessionHas('error');

        $this->withSession($this->sessionFor($de2))
            ->get(route('pertanyaan.index'))
            ->assertStatus(200)
            ->assertSee('Sudah diambil oleh Andi Pertama');

        $this->withSession($this->sessionFor($de2))
            ->get(route('pertanyaan.edit', $faq->id))
            ->assertRedirect(route('pertanyaan.index'))
            ->assertSessionHas('error');

        // DE 1 melepaskan tugas, sehingga DE 2 bisa mengambil
        $this->withSession($this->sessionFor($de1))
            ->post(route('pertanyaan.lepasPembaruan', $faq->id))
            ->assertRedirect();

        $this->withSession($this->sessionFor($de2))
            ->post(route('pertanyaan.ambilPembaruan', $faq->id))
            ->assertRedirect(route('pertanyaan.edit', $faq->id));
    }

    public function test_full_jalur_2_approve_and_reject_cycle_with_locked_title_live_old_answer_and_history(): void
    {
        $sa = $this->makeUser('super_admin', 'umum');
        $de = $this->makeUser('data_entry', '16', User::STATUS_AKTIF, 'Dewi DataEntry');
        $valOld = $this->makeUser('validator', '16', User::STATUS_AKTIF, 'Val Lama');
        $valNew = $this->makeUser('validator', '16', User::STATUS_AKTIF, 'Val Baru');

        $tagLama = Tag::create(['nama_tag' => 'lama']);
        $faq = Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $sa->id,
            'judul_pertanyaan' => 'Prosedur Yudisium FT',
            'isi_jawaban' => 'Jawaban Yudisium Lama',
            'status' => Pertanyaan::DISETUJUI,
            'validator_id' => $valOld->id, // Simulasi validator siklus sebelumnya masih tercatat
        ]);
        $faq->tags()->sync([$tagLama->id]);

        // 1. Validator minta pembaruan
        $this->withSession($this->sessionFor($valNew))
            ->post(route('pertanyaan.mintaPembaruan', $faq->id), [
                'catatan_pembaruan' => 'Tambahkan syarat sertifikat TOEFL',
            ]);

        // 2. DE klaim tugas dari Antrean Bersama Unit
        $this->withSession($this->sessionFor($de))
            ->post(route('pertanyaan.ambilPembaruan', $faq->id));

        // 3. DE kirim pembaruan (mencoba ubah judul tidak boleh mengubah judul live!)
        $this->withSession($this->sessionFor($de))
            ->put(route('pertanyaan.update', $faq->id), [
                'judul_pertanyaan' => 'Judul Tidak Boleh Berubah',
                'isi_jawaban' => 'Jawaban Yudisium Usulan 1 (kurang lengkap)',
                'tags' => ['yudisium', 'toefl'],
            ])
            ->assertRedirect(route('pertanyaan.index'));

        $faq->refresh();
        // Judul & jawaban lama tetap tayang utuh selama menunggu Validator!
        $this->assertSame('Prosedur Yudisium FT', $faq->judul_pertanyaan);
        $this->assertSame('Jawaban Yudisium Lama', $faq->isi_jawaban);
        $this->assertSame('Jawaban Yudisium Usulan 1 (kurang lengkap)', $faq->draft_jawaban);
        $this->assertSame(['yudisium', 'toefl'], $faq->draft_tags);
        $this->assertSame(Pertanyaan::STATUS_PEMBARUAN_MENUNGGU, $faq->status_pembaruan);
        $this->assertSame($de->id, $faq->pembaruan_diperbarui_oleh);
        $this->assertNull($faq->validator_id);
        $this->assertTrue($faq->isLockedForDataEntry());

        // Pencarian mahasiswa masih menampilkan jawaban lama
        $this->get(route('mahasiswa.search', ['q' => 'Prosedur Yudisium']))
            ->assertSee('Jawaban Yudisium Lama')
            ->assertDontSee('Jawaban Yudisium Usulan 1');

        // Edit kembali terkunci untuk DE
        $this->withSession($this->sessionFor($de))
            ->get(route('pertanyaan.edit', $faq->id))
            ->assertRedirect(route('pertanyaan.index'))
            ->assertSessionHas('error');

        // Pertanyaan pembaruan yang sedang diperiksa Validator muncul di filter "Menunggu Validasi" pada dashboard Data Entry
        $this->withSession($this->sessionFor($de))
            ->get(route('pertanyaan.index', ['status' => 1]))
            ->assertStatus(200)
            ->assertViewHas('totalMenunggu', 1)
            ->assertViewHas('pertanyaans', fn ($items) => $items->count() === 1 && $items->first()->id === $faq->id)
            ->assertSee('Prosedur Yudisium FT')
            ->assertSee('Pembaruan Ditinjau');

        // 4. Validator klaim review & lihat perbandingan berdampingan
        $this->withSession($this->sessionFor($valNew))
            ->post(route('validator.ambilReview', $faq->id))
            ->assertRedirect();

        $this->withSession($this->sessionFor($valNew))
            ->get(route('validator.show', $faq->id))
            ->assertStatus(200)
            ->assertSee('Jawaban Yudisium Lama')
            ->assertSee('Jawaban Yudisium Usulan 1 (kurang lengkap)')
            ->assertSee('Perbandingan Berdampingan');

        // 5a. Validator menolak TANPA catatan harus gagal validasi
        $this->withSession($this->sessionFor($valNew))
            ->put(route('validator.updateStatus', $faq->id), [
                'status' => Pertanyaan::DITOLAK,
                'catatan_validator' => '',
            ])
            ->assertSessionHasErrors('catatan_validator');

        // 5b. Validator menolak DENGAN catatan
        $this->withSession($this->sessionFor($valNew))
            ->put(route('validator.updateStatus', $faq->id), [
                'status' => Pertanyaan::DITOLAK,
                'catatan_validator' => 'Sebutkan skor minimum TOEFL 450',
            ])
            ->assertRedirect();

        $faq->refresh();
        $this->assertSame('Jawaban Yudisium Lama', $faq->isi_jawaban);
        $this->assertSame(Pertanyaan::STATUS_PEMBARUAN_PERLU, $faq->status_pembaruan);
        $this->assertSame('Sebutkan skor minimum TOEFL 450', $faq->catatan_validator);
        $this->assertSame('Jawaban Yudisium Usulan 1 (kurang lengkap)', $faq->draft_jawaban);

        // 6. DE memperbaiki ulang lalu kirim lagi
        $this->withSession($this->sessionFor($de))
            ->put(route('pertanyaan.update', $faq->id), [
                'isi_jawaban' => 'Jawaban Yudisium Terbaru (TOEFL min 450)',
                'tags' => ['yudisium', 'toefl'],
            ])
            ->assertRedirect(route('pertanyaan.index'));

        // 7. Validator klaim review & menyetujui
        $this->withSession($this->sessionFor($valNew))
            ->post(route('validator.ambilReview', $faq->id));

        $this->withSession($this->sessionFor($valNew))
            ->put(route('validator.updateStatus', $faq->id), [
                'status' => Pertanyaan::DISETUJUI,
                'catatan_validator' => 'Sudah lengkap dan sesuai SK',
            ])
            ->assertRedirect();

        $faq->refresh();
        $this->assertSame(Pertanyaan::DISETUJUI, $faq->status);
        $this->assertSame('Jawaban Yudisium Terbaru (TOEFL min 450)', $faq->isi_jawaban);
        $this->assertNull($faq->status_pembaruan);
        $this->assertNull($faq->draft_jawaban);
        $this->assertNull($faq->draft_tags);
        $this->assertTrue($faq->isLockedForDataEntry());
        $this->assertSame(['toefl', 'yudisium'], $faq->tags()->orderBy('nama_tag')->pluck('nama_tag')->toArray());

        // Riwayat arsip tercatat lengkap
        $riwayat = RiwayatJawaban::where('pertanyaan_id', $faq->id)->firstOrFail();
        $this->assertSame('Jawaban Yudisium Lama', $riwayat->jawaban_lama);
        $this->assertSame('Jawaban Yudisium Terbaru (TOEFL min 450)', $riwayat->jawaban_baru);
        $this->assertSame(RiwayatJawaban::JALUR_TERSTRUKTUR_UNIT, $riwayat->jalur_pembaruan);
        $this->assertSame($de->id, $riwayat->user_id);
        $this->assertSame($valNew->id, $riwayat->disetujui_oleh);

        // Pencarian mahasiswa langsung menampilkan jawaban baru
        $this->get(route('mahasiswa.search', ['q' => 'Prosedur Yudisium']))
            ->assertSee('Jawaban Yudisium Terbaru (TOEFL min 450)');

        // Setelah disetujui, tidak lagi muncul di filter "Menunggu Validasi" Data Entry
        $this->withSession($this->sessionFor($de))
            ->get(route('pertanyaan.index', ['status' => 1]))
            ->assertStatus(200)
            ->assertViewHas('totalMenunggu', 0)
            ->assertViewHas('pertanyaans', fn ($items) => $items->count() === 0);
    }

    public function test_detail_page_isolates_units_and_shows_active_answer_with_chronological_history(): void
    {
        $de = $this->makeUser('data_entry', '16', User::STATUS_AKTIF, 'Staf 16');
        $val16 = $this->makeUser('validator', '16', User::STATUS_AKTIF, 'Validator 16');
        $val11 = $this->makeUser('validator', '11', User::STATUS_AKTIF, 'Validator 11');
        $sa = $this->makeUser('super_admin', 'umum', User::STATUS_AKTIF, 'Super Admin');

        $faq = $this->createPublishedQuestion($de, '16', 'Aturan KRS', 'Jawaban KRS v3 (Terbaru)');

        RiwayatJawaban::create([
            'pertanyaan_id' => $faq->id,
            'jawaban_lama' => 'Jawaban KRS v1 (Awal)',
            'jawaban_baru' => 'Jawaban KRS v2',
            'jalur_pembaruan' => RiwayatJawaban::JALUR_TERSTRUKTUR_UNIT,
            'catatan_perubahan' => 'Perubahan gelombang 1',
            'user_id' => $de->id,
            'disetujui_oleh' => $val16->id,
        ]);

        RiwayatJawaban::create([
            'pertanyaan_id' => $faq->id,
            'jawaban_lama' => 'Jawaban KRS v2',
            'jawaban_baru' => 'Jawaban KRS v3 (Terbaru)',
            'jalur_pembaruan' => RiwayatJawaban::JALUR_LANGSUNG_SUPERADMIN,
            'catatan_perubahan' => 'Perubahan mendesak rektorat',
            'user_id' => $sa->id,
            'disetujui_oleh' => $sa->id,
        ]);

        // Validator unit lain (11) diblokir dari halaman detail unit 16
        $this->withSession($this->sessionFor($val11))
            ->get(route('pertanyaan.show', $faq->id))
            ->assertStatus(404);

        // Pengelola unit terkait & Super Admin melihat jawaban aktif terbaru di atas dan daftar riwayat di bawah
        $res = $this->withSession($this->sessionFor($sa))
            ->get(route('pertanyaan.show', $faq->id))
            ->assertStatus(200);

        $res->assertSeeInOrder([
            'JAWABAN AKTIF TERBARU',
            'Jawaban KRS v3 (Terbaru)',
            'RIWAYAT PERUBAHAN & REVISI',
            'Versi Arsip #2',
            'Jawaban KRS v2',
            'Versi Arsip #1',
            'Jawaban KRS v1 (Awal)',
        ]);
    }

    public function test_new_student_question_is_routed_to_the_selected_unit_and_notifies_active_staff(): void
    {
        $activeStaff = $this->makeUser('data_entry', '16', User::STATUS_AKTIF);
        $inactiveStaff = $this->makeUser('data_entry', '16', User::STATUS_NONAKTIF);

        $this->post(route('mahasiswa.ajukan.store'), [
            'nrp' => '161234567',
            'email_mahasiswa' => 'mahasiswa@example.test',
            'tujuan_unit' => 'fakultas',
            'isi_pertanyaan' => 'Bagaimana proses pengajuan surat praktik?',
        ])->assertRedirect(route('mahasiswa.index', ['nrp' => '161234567']));

        $ticket = \App\Models\PertanyaanLanjutan::firstOrFail();
        $this->assertNull($ticket->pertanyaan_id);
        $this->assertSame('16', $ticket->fakultas);
        $this->assertDatabaseHas('notifikasis', ['user_id' => $activeStaff->id, 'tipe' => 'pertanyaan_masuk']);
        $this->assertDatabaseMissing('notifikasis', ['user_id' => $inactiveStaff->id, 'tipe' => 'pertanyaan_masuk']);

        $this->post(route('mahasiswa.ajukan.store'), [
            'nrp' => '991234567',
            'email_mahasiswa' => 'mahasiswa@example.test',
            'tujuan_unit' => 'umum',
            'isi_pertanyaan' => 'Bagaimana cara mengajukan beasiswa?',
        ])->assertSessionHasErrors('nrp');

        $this->assertDatabaseCount('pertanyaan_lanjutans', 1);
    }

    public function test_follow_up_mismatch_is_rejected_and_keeps_student_question_out_of_the_queue(): void
    {
        $faq = $this->createPublishedQuestion(null, '16');

        $this->from(route('mahasiswa.pertanyaanLanjutan.create', $faq->id))
            ->post(route('mahasiswa.pertanyaanLanjutan.store'), [
                'pertanyaan_id' => $faq->id,
                'nrp' => '121234567',
                'email_mahasiswa' => 'mahasiswa@example.test',
                'isi_pertanyaan' => 'Apakah kebijakan ini berlaku di Fakultas Hukum?',
            ])
            ->assertRedirect(route('mahasiswa.pertanyaanLanjutan.create', $faq->id))
            ->assertSessionHasErrors('nrp')
            ->assertSessionHas('mismatch');

        $this->assertDatabaseCount('pertanyaan_lanjutans', 0);
    }

    public function test_data_entry_can_submit_origin_faq_update_for_validation_without_replacing_live_answer(): void
    {
        Mail::fake();

        $staff = $this->makeUser('data_entry', '16');
        $validator = $this->makeUser('validator', '16');
        $faq = $this->createPublishedQuestion($staff, '16', 'Kebijakan praktik', 'Jawaban yang sedang tayang');
        $ticket = \App\Models\PertanyaanLanjutan::create([
            'pertanyaan_id' => $faq->id,
            'email_mahasiswa' => 'mahasiswa@example.test',
            'nrp' => '161234567',
            'kanal' => 'lanjutan_faq',
            'isi_pertanyaan' => 'Bagian syarat praktik masih membingungkan.',
            'fakultas' => '16',
            'data_entry_id' => $staff->id,
            'status' => \App\Models\PertanyaanLanjutan::SEDANG_DITANGANI,
        ]);

        $this->withSession($this->sessionFor($staff))
            ->get(route('pertanyaanLanjutan.index'))
            ->assertOk()
            ->assertSee('Jalur A')
            ->assertSee($staff->name);

        $this->withSession($this->sessionFor($staff))
            ->get(route('pertanyaanLanjutan.jawab', $ticket->id))
            ->assertOk()
            ->assertSee('Perbarui jawaban Q')
            ->assertSee('Balas khusus melalui email mahasiswa');

        $this->withSession($this->sessionFor($staff))
            ->post(route('pertanyaanLanjutan.simpanJawaban', $ticket->id), [
                'tindak_lanjut' => 'perbarui_faq_asal',
                'isi_jawaban' => 'Jawaban yang diperjelas untuk mahasiswa.',
            ])
            ->assertRedirect(route('pertanyaanLanjutan.index'));

        $faq->refresh();
        $ticket->refresh();
        $this->assertSame('Jawaban yang sedang tayang', $faq->isi_jawaban);
        $this->assertSame('Jawaban yang diperjelas untuk mahasiswa.', $faq->draft_jawaban);
        $this->assertSame(\App\Models\Pertanyaan::STATUS_PEMBARUAN_MENUNGGU, $faq->status_pembaruan);
        $this->assertSame(\App\Models\PertanyaanLanjutan::SEDANG_DITANGANI, (int) $ticket->status);
        $this->assertSame('perbarui_faq_asal', $ticket->jenis_tindak_lanjut);
        Mail::assertNothingSent();

        // Saat masih menunggu validasi, tombol jawab dikunci dan tampil "Menunggu Validasi"
        $this->withSession($this->sessionFor($staff))
            ->get(route('pertanyaanLanjutan.index'))
            ->assertOk()
            ->assertSee('Menunggu Validasi');

        $this->withSession($this->sessionFor($staff))
            ->get(route('pertanyaanLanjutan.jawab', $ticket->id))
            ->assertRedirect(route('pertanyaanLanjutan.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('notifikasis', [
            'role' => 'validator',
            'pertanyaan_id' => $faq->id,
            'tipe' => 'pembaruan_menunggu',
        ]);

        // Jika Validator menolak terlebih dahulu, tiket tetap SEDANG_DITANGANI dan email belum dikirim
        $this->withSession($this->sessionFor($validator))
            ->post(route('validator.ambilReview', $faq->id))
            ->assertRedirect();

        $this->withSession($this->sessionFor($validator))
            ->put(route('validator.updateStatus', $faq->id), [
                'status' => Pertanyaan::DITOLAK,
                'catatan_validator' => 'Tambahkan detail kontak lab.',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(\App\Models\PertanyaanLanjutan::SEDANG_DITANGANI, (int) $ticket->status);
        Mail::assertNothingSent();

        // Data Entry diarahkan ke halaman edit pembaruan untuk memperbaiki usulan
        $this->withSession($this->sessionFor($staff))
            ->get(route('pertanyaanLanjutan.index'))
            ->assertOk()
            ->assertSee('Perbaiki Usulan Pembaruan');

        $this->withSession($this->sessionFor($staff))
            ->get(route('pertanyaanLanjutan.jawab', $ticket->id))
            ->assertRedirect(route('pertanyaan.edit', $faq->id));

        $this->withSession($this->sessionFor($staff))
            ->put(route('pertanyaan.update', $faq->id), [
                'isi_jawaban' => 'Jawaban final yang diperjelas lengkap dengan kontak lab.',
                'tags' => ['praktik'],
            ])
            ->assertRedirect(route('pertanyaan.index'));

        Mail::assertNothingSent();

        // Tepat saat Validator menyetujui pembaruan, email resmi dikirim & tiket ditandai DIJAWAB
        $this->withSession($this->sessionFor($validator))
            ->post(route('validator.ambilReview', $faq->id))
            ->assertRedirect();

        $this->withSession($this->sessionFor($validator))
            ->put(route('validator.updateStatus', $faq->id), [
                'status' => Pertanyaan::DISETUJUI,
                'catatan_validator' => 'Sudah lengkap.',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $faq->refresh();
        $this->assertSame('Jawaban final yang diperjelas lengkap dengan kontak lab.', $faq->isi_jawaban);
        $this->assertSame(\App\Models\PertanyaanLanjutan::DIJAWAB, (int) $ticket->status);
        $this->assertSame('Jawaban final yang diperjelas lengkap dengan kontak lab.', $ticket->jawaban);

        Mail::assertSent(JawabanPertanyaanMahasiswaMail::class, 1);
        Mail::assertSent(JawabanPertanyaanMahasiswaMail::class, function (JawabanPertanyaanMahasiswaMail $mail) use ($ticket, $faq) {
            $html = $mail->render();

            return $mail->hasTo('mahasiswa@example.test')
                && $mail->jenisTindakLanjut === 'perbarui_faq_asal'
                && $mail->tiket->id === $ticket->id
                && $mail->faq->id === $faq->id
                && str_contains($html, 'Jawaban final yang diperjelas lengkap dengan kontak lab.')
                && str_contains($html, 'Kebijakan praktik');
        });
    }

    public function test_faq_baru_from_both_student_channels_emails_student_only_on_validator_approval_including_bulk_approve(): void
    {
        Mail::fake();

        $de16 = $this->makeUser('data_entry', '16');
        $val16 = $this->makeUser('validator', '16');
        $deUmum = $this->makeUser('data_entry', 'umum');
        $valUmum = $this->makeUser('validator', 'umum');

        $faqAsal = $this->createPublishedQuestion($de16, '16', 'Syarat Sidang FT', 'Jawaban awal sidang');

        // 1) Kanal Tanya Lanjutan lewat FAQ -> tindak_lanjut = faq_baru -> ditolak dulu -> direvisi -> disetujui
        $tiketLanjutan = \App\Models\PertanyaanLanjutan::create([
            'pertanyaan_id' => $faqAsal->id,
            'kategori_id' => $this->kategori->id,
            'nama_mahasiswa' => 'Rina Teknik',
            'email_mahasiswa' => 'rina.ft@example.test',
            'nrp' => '160422001',
            'kanal' => 'lanjutan_faq',
            'isi_pertanyaan' => 'Apakah ada batas waktu unggah revisi sidang?',
            'fakultas' => '16',
            'data_entry_id' => $de16->id,
            'status' => \App\Models\PertanyaanLanjutan::SEDANG_DITANGANI,
        ]);

        $this->withSession($this->sessionFor($de16))
            ->post(route('pertanyaanLanjutan.simpanJawaban', $tiketLanjutan->id), [
                'tindak_lanjut' => 'faq_baru',
                'judul_pertanyaan' => 'Batas waktu unggah revisi sidang FT',
                'isi_jawaban' => 'Draft pertama revisi sidang.',
                'aksi' => 'kirim',
                'tags' => ['sidang'],
            ])
            ->assertRedirect(route('pertanyaanLanjutan.index'));

        $tiketLanjutan->refresh();
        $faqBaruLanjutan = Pertanyaan::findOrFail($tiketLanjutan->faq_baru_id);
        $this->assertSame(\App\Models\PertanyaanLanjutan::SEDANG_DITANGANI, (int) $tiketLanjutan->status);
        Mail::assertNothingSent();

        // Tolak dulu -> tetap SEDANG_DITANGANI, belum ada email
        $this->withSession($this->sessionFor($val16))
            ->post(route('validator.ambilReview', $faqBaruLanjutan->id));
        $this->withSession($this->sessionFor($val16))
            ->put(route('validator.updateStatus', $faqBaruLanjutan->id), [
                'status' => Pertanyaan::DITOLAK,
                'catatan_validator' => 'Sebutkan jumlah hari kerja.',
            ]);

        $tiketLanjutan->refresh();
        $this->assertSame(\App\Models\PertanyaanLanjutan::SEDANG_DITANGANI, (int) $tiketLanjutan->status);
        Mail::assertNothingSent();

        // Data Entry revisi lalu kirim ulang
        $this->withSession($this->sessionFor($de16))
            ->post(route('pertanyaanLanjutan.simpanJawaban', $tiketLanjutan->id), [
                'tindak_lanjut' => 'faq_baru',
                'judul_pertanyaan' => 'Batas waktu unggah revisi sidang FT',
                'isi_jawaban' => 'Maksimal 14 hari kerja setelah pelaksanaan sidang.',
                'aksi' => 'kirim',
                'tags' => ['sidang', 'revisi'],
            ])
            ->assertRedirect(route('pertanyaanLanjutan.index'));

        Mail::assertNothingSent();

        // Validator menyetujui -> email dikirim & tiket DIJAWAB
        $this->withSession($this->sessionFor($val16))
            ->post(route('validator.ambilReview', $faqBaruLanjutan->id));
        $this->withSession($this->sessionFor($val16))
            ->put(route('validator.updateStatus', $faqBaruLanjutan->id), [
                'status' => Pertanyaan::DISETUJUI,
                'catatan_validator' => 'ACC tayang.',
            ])
            ->assertRedirect();

        $tiketLanjutan->refresh();
        $this->assertSame(\App\Models\PertanyaanLanjutan::DIJAWAB, (int) $tiketLanjutan->status);
        $this->assertSame('Maksimal 14 hari kerja setelah pelaksanaan sidang.', $tiketLanjutan->jawaban);
        Mail::assertSent(JawabanPertanyaanMahasiswaMail::class, function (JawabanPertanyaanMahasiswaMail $mail) {
            return $mail->hasTo('rina.ft@example.test')
                && $mail->jenisTindakLanjut === 'faq_baru'
                && str_contains($mail->render(), 'Maksimal 14 hari kerja setelah pelaksanaan sidang.');
        });

        // 2) Kanal Ajukan Pertanyaan Baru (Umum) -> tindak_lanjut = faq_baru -> bulkApprove (selected)
        $tiketAjukan = \App\Models\PertanyaanLanjutan::create([
            'pertanyaan_id' => null,
            'kategori_id' => null,
            'nama_mahasiswa' => 'Budi Umum',
            'email_mahasiswa' => 'budi.umum@example.test',
            'nrp' => '120422002',
            'kanal' => 'ajukan_umum',
            'isi_pertanyaan' => 'Di mana lokasi pengambilan KTM baru?',
            'fakultas' => 'umum',
            'data_entry_id' => $deUmum->id,
            'status' => \App\Models\PertanyaanLanjutan::SEDANG_DITANGANI,
        ]);

        $this->withSession($this->sessionFor($deUmum))
            ->post(route('pertanyaanLanjutan.simpanJawaban', $tiketAjukan->id), [
                'tindak_lanjut' => 'faq_baru',
                'kategori_id' => $this->kategori->id,
                'judul_pertanyaan' => 'Lokasi pengambilan KTM baru mahasiswa',
                'isi_jawaban' => 'KTM baru dapat diambil di Gedung Perpustakaan lantai 1.',
                'aksi' => 'kirim',
                'tags' => ['ktm'],
            ])
            ->assertRedirect(route('pertanyaanLanjutan.index'));

        $tiketAjukan->refresh();
        $faqBaruAjukan = Pertanyaan::findOrFail($tiketAjukan->faq_baru_id);
        $this->assertSame(\App\Models\PertanyaanLanjutan::SEDANG_DITANGANI, (int) $tiketAjukan->status);
        Mail::assertSent(JawabanPertanyaanMahasiswaMail::class, 1);

        $this->withSession($this->sessionFor($valUmum))
            ->post(route('validator.bulkApprove'), [
                'mode' => 'selected',
                'pertanyaan_ids' => [$faqBaruAjukan->id],
            ])
            ->assertRedirect(route('validator.index', ['status' => 'perlu_ditinjau']));

        $tiketAjukan->refresh();
        $this->assertSame(\App\Models\PertanyaanLanjutan::DIJAWAB, (int) $tiketAjukan->status);
        $this->assertSame('KTM baru dapat diambil di Gedung Perpustakaan lantai 1.', $tiketAjukan->jawaban);
        Mail::assertSent(JawabanPertanyaanMahasiswaMail::class, 2);
        Mail::assertSent(JawabanPertanyaanMahasiswaMail::class, function (JawabanPertanyaanMahasiswaMail $mail) {
            return $mail->hasTo('budi.umum@example.test')
                && $mail->jenisTindakLanjut === 'faq_baru'
                && str_contains($mail->render(), 'KTM baru dapat diambil di Gedung Perpustakaan lantai 1.');
        });
    }

    public function test_sequential_perbarui_faq_asal_tickets_email_only_active_student_and_regular_update_sends_no_email(): void
    {
        Mail::fake();

        $de = $this->makeUser('data_entry', '16');
        $val = $this->makeUser('validator', '16');
        $faq = $this->createPublishedQuestion($de, '16', 'Aturan Presensi Kuliah', 'Minimal kehadiran 75%.');

        // Tiket #1 pada FAQ yang sama
        $tiket1 = \App\Models\PertanyaanLanjutan::create([
            'pertanyaan_id' => $faq->id,
            'email_mahasiswa' => 'mhs1@example.test',
            'nrp' => '160422011',
            'kanal' => 'lanjutan_faq',
            'isi_pertanyaan' => 'Bagaimana izin sakit untuk presensi?',
            'fakultas' => '16',
            'data_entry_id' => $de->id,
            'status' => \App\Models\PertanyaanLanjutan::SEDANG_DITANGANI,
        ]);

        $this->withSession($this->sessionFor($de))
            ->post(route('pertanyaanLanjutan.simpanJawaban', $tiket1->id), [
                'tindak_lanjut' => 'perbarui_faq_asal',
                'isi_jawaban' => 'Minimal 75%, surat dokter diserahkan maks 3 hari.',
            ])->assertRedirect();

        $this->withSession($this->sessionFor($val))->post(route('validator.ambilReview', $faq->id));
        $this->withSession($this->sessionFor($val))->put(route('validator.updateStatus', $faq->id), [
            'status' => Pertanyaan::DISETUJUI,
        ])->assertRedirect();

        // Tiket #2 pada FAQ yang sama (tidak bentrok UNIQUE faq_baru_id)
        $tiket2 = \App\Models\PertanyaanLanjutan::create([
            'pertanyaan_id' => $faq->id,
            'email_mahasiswa' => 'mhs2@example.test',
            'nrp' => '160422012',
            'kanal' => 'lanjutan_faq',
            'isi_pertanyaan' => 'Apakah surat dokter boleh format PDF?',
            'fakultas' => '16',
            'data_entry_id' => $de->id,
            'status' => \App\Models\PertanyaanLanjutan::SEDANG_DITANGANI,
        ]);

        $this->withSession($this->sessionFor($de))
            ->post(route('pertanyaanLanjutan.simpanJawaban', $tiket2->id), [
                'tindak_lanjut' => 'perbarui_faq_asal',
                'isi_jawaban' => 'Minimal 75%, surat dokter PDF diunggah maks 3 hari.',
            ])->assertRedirect();

        $this->withSession($this->sessionFor($val))->post(route('validator.ambilReview', $faq->id));
        $this->withSession($this->sessionFor($val))->put(route('validator.updateStatus', $faq->id), [
            'status' => Pertanyaan::DISETUJUI,
        ])->assertRedirect();

        $this->assertSame(\App\Models\PertanyaanLanjutan::DIJAWAB, (int) $tiket1->fresh()->status);
        $this->assertSame(\App\Models\PertanyaanLanjutan::DIJAWAB, (int) $tiket2->fresh()->status);
        Mail::assertSent(JawabanPertanyaanMahasiswaMail::class, 2);
        Mail::assertSent(JawabanPertanyaanMahasiswaMail::class, fn ($mail) => $mail->hasTo('mhs1@example.test'));
        Mail::assertSent(JawabanPertanyaanMahasiswaMail::class, fn ($mail) => $mail->hasTo('mhs2@example.test'));

        // Pembaruan rutin dari Validator tanpa tiket mahasiswa -> tidak boleh kirim email
        $this->withSession($this->sessionFor($val))
            ->post(route('pertanyaan.mintaPembaruan', $faq->id), [
                'catatan_pembaruan' => 'Rapikan kalimat saja.',
            ]);
        $this->withSession($this->sessionFor($de))
            ->put(route('pertanyaan.update', $faq->id), [
                'isi_jawaban' => 'Minimal kehadiran 75%. Surat dokter PDF diunggah maksimal 3 hari kerja.',
            ]);
        $this->withSession($this->sessionFor($val))->post(route('validator.ambilReview', $faq->id));
        $this->withSession($this->sessionFor($val))->put(route('validator.updateStatus', $faq->id), [
            'status' => Pertanyaan::DISETUJUI,
        ]);

        Mail::assertSent(JawabanPertanyaanMahasiswaMail::class, 2);
    }

    public function test_validator_approval_still_commits_when_student_email_delivery_fails(): void
    {
        $de = $this->makeUser('data_entry', '16');
        $val = $this->makeUser('validator', '16');

        $tiket = \App\Models\PertanyaanLanjutan::create([
            'pertanyaan_id' => null,
            'email_mahasiswa' => 'gagal@example.test',
            'nrp' => '160422099',
            'kanal' => 'ajukan_fakultas',
            'isi_pertanyaan' => 'Pertanyaan dengan kegagalan SMTP.',
            'fakultas' => '16',
            'data_entry_id' => $de->id,
            'status' => \App\Models\PertanyaanLanjutan::SEDANG_DITANGANI,
        ]);

        $this->withSession($this->sessionFor($de))
            ->post(route('pertanyaanLanjutan.simpanJawaban', $tiket->id), [
                'tindak_lanjut' => 'faq_baru',
                'kategori_id' => $this->kategori->id,
                'judul_pertanyaan' => 'Prosedur uji SMTP gagal',
                'isi_jawaban' => 'Tetap harus tayang walau SMTP gagal.',
                'aksi' => 'kirim',
            ])->assertRedirect();

        $faqBaru = Pertanyaan::findOrFail($tiket->fresh()->faq_baru_id);

        Mail::shouldReceive('to')
            ->once()
            ->with('gagal@example.test')
            ->andThrow(new \RuntimeException('SMTP connection refused'));

        $this->withSession($this->sessionFor($val))->post(route('validator.ambilReview', $faqBaru->id));
        $this->withSession($this->sessionFor($val))
            ->put(route('validator.updateStatus', $faqBaru->id), [
                'status' => Pertanyaan::DISETUJUI,
            ])
            ->assertRedirect(route('validator.index', ['status' => 'perlu_ditinjau']))
            ->assertSessionHas('sukses')
            ->assertSessionHas('warning');

        $this->assertSame(Pertanyaan::DISETUJUI, (int) $faqBaru->fresh()->status);
        $this->assertSame(\App\Models\PertanyaanLanjutan::DIJAWAB, (int) $tiket->fresh()->status);
    }

    public function test_data_entry_can_send_a_personal_email_and_complete_the_ticket(): void
    {
        $staff = $this->makeUser('data_entry', '16');
        $ticket = \App\Models\PertanyaanLanjutan::create([
            'pertanyaan_id' => null,
            'email_mahasiswa' => 'mahasiswa@example.test',
            'nrp' => '161234567',
            'isi_pertanyaan' => 'Saya mengalami kendala khusus saat mengisi formulir.',
            'fakultas' => '16',
            'data_entry_id' => $staff->id,
            'status' => \App\Models\PertanyaanLanjutan::SEDANG_DITANGANI,
        ]);
        \Illuminate\Support\Facades\Mail::shouldReceive('raw')->once();

        $this->withSession($this->sessionFor($staff))
            ->post(route('pertanyaanLanjutan.simpanJawaban', $ticket->id), [
                'tindak_lanjut' => 'email',
                'jawaban_email' => 'Silakan hubungi bagian akademik untuk bantuan lebih lanjut.',
            ])
            ->assertRedirect(route('pertanyaanLanjutan.index'));

        $ticket->refresh();
        $this->assertSame(\App\Models\PertanyaanLanjutan::DIJAWAB, (int) $ticket->status);
        $this->assertSame('email', $ticket->jenis_tindak_lanjut);
        $this->assertSame('Silakan hubungi bagian akademik untuk bantuan lebih lanjut.', $ticket->jawaban);
    }

    public function test_validator_antrean_validasi_separates_perlu_ditinjau_and_menunggu_data_entry_with_unit_isolation(): void
    {
        $de16 = $this->makeUser('data_entry', '16', User::STATUS_AKTIF, 'DE Teknik');
        $val16 = $this->makeUser('validator', '16', User::STATUS_AKTIF, 'Validator Teknik');
        $de11 = $this->makeUser('data_entry', '11', User::STATUS_AKTIF, 'DE Farmasi');

        // Masuk tab Perlu Ditinjau unit 16 (2 item)
        Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $de16->id,
            'judul_pertanyaan' => 'Q&A Baru Menunggu Review Unit 16',
            'isi_jawaban' => 'Jawaban pengajuan baru',
            'status' => Pertanyaan::MENUNGGU_VALIDASI,
        ]);

        Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $de16->id,
            'judul_pertanyaan' => 'Pembaruan Kebijakan Siap Ditinjau Unit 16',
            'isi_jawaban' => 'Jawaban lama tayang',
            'draft_jawaban' => 'Jawaban baru usulan',
            'status' => Pertanyaan::DISETUJUI,
            'status_pembaruan' => Pertanyaan::STATUS_PEMBARUAN_MENUNGGU,
            'catatan_pembaruan' => 'Sesuaikan aturan terbaru',
        ]);

        // Masuk tab Menunggu Data Entry unit 16 (2 item)
        Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $de16->id,
            'judul_pertanyaan' => 'Q&A Ditolak Menunggu Revisi DE Unit 16',
            'isi_jawaban' => 'Jawaban awal kurang lengkap',
            'status' => Pertanyaan::DITOLAK,
            'catatan_validator' => 'Tambahkan prosedur detail',
        ]);

        Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $de16->id,
            'judul_pertanyaan' => 'Kebijakan Perlu Pembaruan Oleh DE Unit 16',
            'isi_jawaban' => 'Jawaban lama masih tayang',
            'status' => Pertanyaan::DISETUJUI,
            'status_pembaruan' => Pertanyaan::STATUS_PEMBARUAN_PERLU,
            'target_data_entry_id' => $de16->id,
            'catatan_pembaruan' => 'Update syarat semester ganjil',
        ]);

        // Tidak boleh muncul di Antrean Validasi: Disetujui tenang, Draft, Diarsipkan, dan unit lain
        Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $de16->id,
            'disetujui_oleh' => $val16->id,
            'judul_pertanyaan' => 'Q&A Sudah Tayang Tenang Unit 16',
            'isi_jawaban' => 'Jawaban final',
            'status' => Pertanyaan::DISETUJUI,
        ]);

        Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $de16->id,
            'judul_pertanyaan' => 'Q&A Draft Internal Unit 16',
            'isi_jawaban' => 'Draf',
            'status' => Pertanyaan::DRAFT,
        ]);

        Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $de16->id,
            'judul_pertanyaan' => 'Q&A Diarsipkan Unit 16',
            'isi_jawaban' => 'Arsip',
            'status' => Pertanyaan::DIARSIPKAN,
        ]);

        Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '11',
            'user_id' => $de11->id,
            'judul_pertanyaan' => 'Q&A Menunggu Unit Lain 11',
            'isi_jawaban' => 'Konten farmasi',
            'status' => Pertanyaan::MENUNGGU_VALIDASI,
        ]);

        // Default tab: Perlu Ditinjau
        $resDitinjau = $this->withSession($this->sessionFor($val16))
            ->get(route('validator.index'));

        $resDitinjau->assertOk()
            ->assertSee('Antrean Validasi')
            ->assertSee('Konten Tervalidasi')
            ->assertSee('Perlu Ditinjau (2)')
            ->assertSee('Menunggu Data Entry (2)')
            ->assertSee('Q&A Baru Menunggu Review Unit 16')
            ->assertSee('Pembaruan Kebijakan Siap Ditinjau Unit 16')
            ->assertDontSee('Q&A Ditolak Menunggu Revisi DE Unit 16')
            ->assertDontSee('Kebijakan Perlu Pembaruan Oleh DE Unit 16')
            ->assertDontSee('Q&A Sudah Tayang Tenang Unit 16')
            ->assertDontSee('Q&A Draft Internal Unit 16')
            ->assertDontSee('Q&A Diarsipkan Unit 16')
            ->assertDontSee('Q&A Menunggu Unit Lain 11');

        // Tab kedua: Menunggu Data Entry
        $resMenungguDe = $this->withSession($this->sessionFor($val16))
            ->get(route('validator.index', ['status' => 'menunggu_data_entry']));

        $resMenungguDe->assertOk()
            ->assertSee('Q&A Ditolak Menunggu Revisi DE Unit 16')
            ->assertSee('Kebijakan Perlu Pembaruan Oleh DE Unit 16')
            ->assertSee('Ditugaskan ke DE Teknik (belum diambil)')
            ->assertSee('Menunggu revisi dari DE Teknik')
            ->assertDontSee('Q&A Baru Menunggu Review Unit 16')
            ->assertDontSee('Pembaruan Kebijakan Siap Ditinjau Unit 16')
            ->assertDontSee('Q&A Sudah Tayang Tenang Unit 16')
            ->assertDontSee('Q&A Menunggu Unit Lain 11');
    }

    public function test_validator_konten_tervalidasi_displays_3_summary_cards_unit_isolation_and_author_validator_labels(): void
    {
        $de16 = $this->makeUser('data_entry', '16', User::STATUS_AKTIF, 'DE Teknik A');
        $valA = $this->makeUser('validator', '16', User::STATUS_AKTIF, 'Validator Alpha');
        $valB = $this->makeUser('validator', '16', User::STATUS_AKTIF, 'Validator Beta');
        $sa = $this->makeUser('super_admin', 'umum', User::STATUS_AKTIF, 'Super Admin Pusat');
        $val11 = $this->makeUser('validator', '11', User::STATUS_AKTIF, 'Validator Farmasi');

        Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $de16->id,
            'disetujui_oleh' => $valA->id,
            'disetujui_pada' => now(),
            'judul_pertanyaan' => 'Q&A Validasi Alpha',
            'isi_jawaban' => 'Jawaban tayang oleh Alpha',
            'status' => Pertanyaan::DISETUJUI,
        ]);

        Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $de16->id,
            'disetujui_oleh' => $valB->id,
            'disetujui_pada' => now(),
            'judul_pertanyaan' => 'Q&A Validasi Beta Dalam Pembaruan',
            'isi_jawaban' => 'Jawaban tayang oleh Beta',
            'status' => Pertanyaan::DISETUJUI,
            'status_pembaruan' => Pertanyaan::STATUS_PEMBARUAN_PERLU,
            'catatan_pembaruan' => 'Perbarui lampiran',
        ]);

        Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $sa->id,
            'disetujui_oleh' => $sa->id,
            'disetujui_pada' => now(),
            'judul_pertanyaan' => 'Q&A Publikasi Langsung Super Admin',
            'isi_jawaban' => 'Jawaban langsung SA',
            'status' => Pertanyaan::DISETUJUI,
        ]);

        // Diarsipkan di unit 16 tidak boleh tampil di Konten Tervalidasi Validator
        Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $de16->id,
            'disetujui_oleh' => $valA->id,
            'judul_pertanyaan' => 'Q&A Diarsipkan Tidak Tampil',
            'isi_jawaban' => 'Konten arsip',
            'status' => Pertanyaan::DIARSIPKAN,
        ]);

        // Unit lain tidak boleh bocor
        Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '11',
            'user_id' => $val11->id,
            'disetujui_oleh' => $val11->id,
            'judul_pertanyaan' => 'Q&A Tayang Unit 11',
            'isi_jawaban' => 'Jawaban Farmasi',
            'status' => Pertanyaan::DISETUJUI,
        ]);

        $res = $this->withSession($this->sessionFor($valA))
            ->get(route('validator.tervalidasi'));

        $res->assertOk()
            ->assertSee('Konten Tervalidasi')
            ->assertSee('Fakultas Teknik')
            ->assertSee('Tayang di Unit Ini')
            ->assertSee('Dalam Siklus Pembaruan')
            ->assertSee('Divalidasi oleh Saya')
            ->assertSee('Q&A Validasi Alpha')
            ->assertSee('Q&A Validasi Beta Dalam Pembaruan')
            ->assertSee('Q&A Publikasi Langsung Super Admin')
            ->assertSee('DE Teknik A')
            ->assertSee('Validator Alpha')
            ->assertSee('Langsung oleh Super Admin')
            ->assertSee('Minta Pembaruan')
            ->assertDontSee('+ Buat Pengetahuan')
            ->assertDontSee('Arsipkan')
            ->assertDontSee('Diarsipkan')
            ->assertDontSee('Semua Unit')
            ->assertDontSee('Q&A Diarsipkan Tidak Tampil')
            ->assertDontSee('Q&A Tayang Unit 11');

        // Filter Divalidasi oleh Saya
        $this->withSession($this->sessionFor($valA))
            ->get(route('validator.tervalidasi', ['validated_by' => 'me']))
            ->assertOk()
            ->assertSee('Q&A Validasi Alpha')
            ->assertDontSee('Q&A Validasi Beta Dalam Pembaruan')
            ->assertDontSee('Q&A Publikasi Langsung Super Admin');

        // Filter Status: Perlu Pembaruan
        $this->withSession($this->sessionFor($valA))
            ->get(route('validator.tervalidasi', ['status' => 'perlu_pembaruan']))
            ->assertOk()
            ->assertSee('Q&A Validasi Beta Dalam Pembaruan')
            ->assertDontSee('Q&A Validasi Alpha');

        // Filter Status: Tayang
        $this->withSession($this->sessionFor($valA))
            ->get(route('validator.tervalidasi', ['status' => 'tayang']))
            ->assertOk()
            ->assertSee('Q&A Validasi Alpha')
            ->assertSee('Q&A Publikasi Langsung Super Admin')
            ->assertDontSee('Q&A Validasi Beta Dalam Pembaruan');
    }

    public function test_validator_konten_tervalidasi_minta_pembaruan_full_lifecycle_updates_tabs_and_disetujui_oleh(): void
    {
        $de = $this->makeUser('data_entry', '16', User::STATUS_AKTIF, 'DE Aktif Teknik');
        $val1 = $this->makeUser('validator', '16', User::STATUS_AKTIF, 'Validator Pertama');
        $val2 = $this->makeUser('validator', '16', User::STATUS_AKTIF, 'Validator Kedua');

        $faq = Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $de->id,
            'disetujui_oleh' => $val1->id,
            'disetujui_pada' => now()->subDay(),
            'judul_pertanyaan' => 'Syarat Pengajuan Yudisium Teknik',
            'isi_jawaban' => 'Minimal 144 SKS tanpa nilai E.',
            'status' => Pertanyaan::DISETUJUI,
            'catatan_validator' => 'Catatan awal sebelum tayang tidak boleh muncul lagi',
        ]);

        // 1. Validator Kedua meminta pembaruan dari halaman Konten Tervalidasi
        $this->withSession($this->sessionFor($val2))
            ->from(route('validator.tervalidasi'))
            ->post(route('pertanyaan.mintaPembaruan', $faq->id), [
                'catatan_pembaruan' => 'Sesuaikan kebijakan TOEFL terbaru 2026.',
            ])
            ->assertRedirect(route('validator.tervalidasi'));

        $faq->refresh();
        $this->assertSame(Pertanyaan::DISETUJUI, (int) $faq->status);
        $this->assertSame(Pertanyaan::STATUS_PEMBARUAN_PERLU, $faq->status_pembaruan);
        $this->assertSame($de->id, $faq->target_data_entry_id);
        $this->assertNull($faq->catatan_validator);

        // Mahasiswa tetap melihat jawaban lama
        $this->get(route('mahasiswa.search', ['q' => 'Yudisium Teknik']))
            ->assertOk()
            ->assertSee('Minimal 144 SKS tanpa nilai E.');

        // Tabel Konten Tervalidasi menunjukkan status Perlu Pembaruan
        $this->withSession($this->sessionFor($val2))
            ->get(route('validator.tervalidasi'))
            ->assertOk()
            ->assertSee('Syarat Pengajuan Yudisium Teknik')
            ->assertSee('Perlu Pembaruan');

        // Antrean Validasi -> filter Menunggu Data Entry menampilkan progres tugas
        $this->withSession($this->sessionFor($val2))
            ->get(route('validator.index', ['status' => 'menunggu_data_entry']))
            ->assertOk()
            ->assertSee('Syarat Pengajuan Yudisium Teknik')
            ->assertSee('Ditugaskan ke DE Aktif Teknik');

        // Filter Perlu Ditinjau belum menampilkan item karena masih dikerjakan DE
        $this->withSession($this->sessionFor($val2))
            ->get(route('validator.index', ['status' => 'perlu_ditinjau']))
            ->assertOk()
            ->assertDontSee('Syarat Pengajuan Yudisium Teknik');

        // 2. Data Entry mengirimkan pembaruan jawaban
        $this->withSession($this->sessionFor($de))
            ->put(route('pertanyaan.update', $faq->id), [
                'kategori_id' => $this->kategori->id,
                'judul_pertanyaan' => 'Syarat Pengajuan Yudisium Teknik',
                'isi_jawaban' => 'Minimal 144 SKS tanpa nilai E dan skor TOEFL min 450.',
                'tags' => ['yudisium', 'toefl'],
            ])
            ->assertRedirect(route('pertanyaan.index'));

        // Berpindah ke Perlu Ditinjau di Antrean Validasi
        $this->withSession($this->sessionFor($val2))
            ->get(route('validator.index', ['status' => 'perlu_ditinjau']))
            ->assertOk()
            ->assertSee('Syarat Pengajuan Yudisium Teknik')
            ->assertSee('Minimal 144 SKS tanpa nilai E.')
            ->assertSee('Minimal 144 SKS tanpa nilai E dan skor TOEFL min 450.');

        $this->withSession($this->sessionFor($val2))
            ->get(route('validator.index', ['status' => 'menunggu_data_entry']))
            ->assertOk()
            ->assertSee('Menunggu Data Entry (0)')
            ->assertSee('Tidak ada pengajuan')
            ->assertViewHas('pertanyaans', fn($list) => $list->isEmpty());

        // 3. Validator Kedua klaim & memastikan komentar pra-tayang/lama tidak muncul di form catatan
        $this->withSession($this->sessionFor($val2))
            ->post(route('validator.ambilReview', $faq->id))
            ->assertRedirect();

        $this->withSession($this->sessionFor($val2))
            ->get(route('validator.index', ['status' => 'perlu_ditinjau']))
            ->assertOk()
            ->assertDontSee('Catatan awal sebelum tayang tidak boleh muncul lagi');

        $this->withSession($this->sessionFor($val2))
            ->get(route('validator.show', $faq->id))
            ->assertOk()
            ->assertDontSee('Catatan awal sebelum tayang tidak boleh muncul lagi');

        // Simulasikan baris lama yang masih menyimpan catatan_validator sebelum perbaikan: form textarea tetap kosong
        $faq->update(['catatan_validator' => 'Catatan sisa pra-tayang']);

        $this->withSession($this->sessionFor($val2))
            ->get(route('validator.show', $faq->id))
            ->assertOk()
            ->assertDontSee('Catatan sisa pra-tayang');

        $htmlAntrean = $this->withSession($this->sessionFor($val2))
            ->get(route('validator.index', ['status' => 'perlu_ditinjau']))
            ->assertOk()
            ->getContent();
        $this->assertMatchesRegularExpression('/id="detailCatatan"[^>]*>\s*<\/textarea>/', $htmlAntrean);

        $this->withSession($this->sessionFor($val2))
            ->put(route('validator.updateStatus', $faq->id), [
                'status' => Pertanyaan::DISETUJUI,
                'catatan_validator' => 'Sesuai SK terbaru.',
                'redirect_status' => 'perlu_ditinjau',
            ])
            ->assertRedirect(route('validator.index', ['status' => 'perlu_ditinjau']));

        $faq->refresh();
        $this->assertSame(Pertanyaan::DISETUJUI, (int) $faq->status);
        $this->assertNull($faq->status_pembaruan);
        $this->assertSame($val2->id, $faq->disetujui_oleh);
        $this->assertNotNull($faq->disetujui_pada);
        $this->assertSame('Minimal 144 SKS tanpa nilai E dan skor TOEFL min 450.', $faq->isi_jawaban);

        // Tidak lagi ada di Antrean Validasi, kini tampil Tayang dengan Validator Kedua di Konten Tervalidasi
        $this->withSession($this->sessionFor($val2))
            ->get(route('validator.index', ['status' => 'perlu_ditinjau']))
            ->assertOk()
            ->assertSee('Perlu Ditinjau (0)')
            ->assertSee('Tidak ada pengajuan')
            ->assertViewHas('pertanyaans', fn($list) => $list->isEmpty());

        $this->withSession($this->sessionFor($val2))
            ->get(route('validator.tervalidasi'))
            ->assertOk()
            ->assertSee('Syarat Pengajuan Yudisium Teknik')
            ->assertSee('Validator Kedua')
            ->assertSee('Tayang');
    }

    public function test_unit_author_alignment_migration_and_cross_unit_admin_updates_isolate_authors(): void
    {
        $sa = $this->makeUser('super_admin', 'umum', User::STATUS_AKTIF, 'Super Admin');
        $deUmum = $this->makeUser('data_entry', 'umum', User::STATUS_AKTIF, 'DE Umum');
        $deTeknik = $this->makeUser('data_entry', '16', User::STATUS_AKTIF, 'DE Teknik');
        $valUmum = $this->makeUser('validator', 'umum', User::STATUS_AKTIF, 'Validator Umum');
        $valTeknik = $this->makeUser('validator', '16', User::STATUS_AKTIF, 'Validator Teknik');

        // 1. Simulasi data warisan: Q&A Fakultas Teknik (16) namun penulis masih DE Umum, plus Q&A Fakultas Teknobiologi (17) tanpa DE unit 17
        $faqTeknik = Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '16',
            'user_id' => $deUmum->id,
            'disetujui_oleh' => $valUmum->id,
            'judul_pertanyaan' => 'Batas SKS Mahasiswa Teknik',
            'isi_jawaban' => 'Maksimal 24 SKS sesuai IPS.',
            'status' => Pertanyaan::DISETUJUI,
        ]);

        $faqBiotek = Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => '17',
            'user_id' => $deUmum->id,
            'judul_pertanyaan' => 'Aturan Lab Bioteknologi',
            'isi_jawaban' => 'Wajib memakai jas lab.',
            'status' => Pertanyaan::DISETUJUI,
        ]);

        (require base_path('database/migrations/2026_12_01_000001_align_pertanyaan_author_units.php'))->up();

        $faqTeknik->refresh();
        $faqBiotek->refresh();
        $this->assertSame($deTeknik->id, $faqTeknik->user_id);
        $this->assertNull($faqTeknik->disetujui_oleh);
        $this->assertSame($sa->id, $faqBiotek->user_id);

        $this->withSession($this->sessionFor($valTeknik))
            ->get(route('validator.tervalidasi'))
            ->assertOk()
            ->assertSee('Batas SKS Mahasiswa Teknik')
            ->assertSee('DE Teknik')
            ->assertDontSee('DE Umum');

        // 2. Super Admin memindahkan Q&A dari Umum ke Teknik -> penulis otomatis beralih dari DE Umum ke DE Teknik
        $faqPindah = Pertanyaan::create([
            'kategori_id' => $this->kategori->id,
            'fakultas' => 'umum',
            'user_id' => $deUmum->id,
            'judul_pertanyaan' => 'Kebijakan Skripsi Umum Awalnya',
            'isi_jawaban' => 'Jawaban awal umum.',
            'status' => Pertanyaan::DISETUJUI,
        ]);

        $this->withSession($this->sessionFor($sa))
            ->put(route('superadmin.pertanyaan.update', $faqPindah->id), [
                'kategori_id' => $this->kategori->id,
                'fakultas' => '16',
                'judul_pertanyaan' => 'Kebijakan Skripsi Teknik Khusus',
                'isi_jawaban' => 'Jawaban khusus Fakultas Teknik.',
                'status' => Pertanyaan::DISETUJUI,
            ])
            ->assertRedirect(route('superadmin.pertanyaan.index'));

        $faqPindah->refresh();
        $this->assertSame('16', $faqPindah->fakultas);
        $this->assertSame($deTeknik->id, $faqPindah->user_id);

        // Tabel Data Entry hanya menampilkan badge kategori tanpa badge unit fakultas/umum berulang
        $deHtml = $this->withSession($this->sessionFor($deTeknik))
            ->get(route('pertanyaan.index'))
            ->assertOk()
            ->assertSee('Batas SKS Mahasiswa Teknik')
            ->assertSee('Akademik')
            ->getContent();
        $this->assertDoesNotMatchRegularExpression('/<tbody[\s\S]*rounded-full border[^>]*>\s*Fakultas Teknik\s*<\/span>/', $deHtml);

        // 3. Super Admin memindahkan user DE Teknik ke unit Hukum (12) -> Q&A unit 16 tidak lagi menunjuk user unit 12
        $this->withSession($this->sessionFor($sa))
            ->put(route('superadmin.users.update', $deTeknik->id), [
                'name' => $deTeknik->name,
                'email' => $deTeknik->email,
                'role' => 'data_entry',
                'unit' => '12',
                'status' => User::STATUS_AKTIF,
            ])
            ->assertRedirect(route('superadmin.index'));

        $faqTeknik->refresh();
        $this->assertNotSame($deTeknik->id, $faqTeknik->user_id);
        $this->assertSame($sa->id, $faqTeknik->user_id);
    }
}
