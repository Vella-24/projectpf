<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\KmsKunjungan;
use App\Models\Pertanyaan;
use App\Models\PertanyaanFeedback;
use App\Models\PertanyaanLanjutan;
use App\Models\User;
use App\Services\DashboardLaporanService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardLaporanTest extends TestCase
{
    private Kategori $catKrs;
    private Kategori $catKeuangan;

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

        $extraMigrations = [
            'database/migrations/2026_10_22_095714_create_pertanyaan_tag_table.php',
            'database/migrations/2026_11_09_182222_create_pertanyaan_lanjutans_table.php',
            'database/migrations/2026_11_09_182524_add_validator_assignment_to_pertanyaans_table.php',
            'database/migrations/2026_11_09_200048_add_faq_baru_id_to_pertanyaan_lanjutans_table.php',
            'database/migrations/2026_11_20_182918_create_riwayat_jawaban_table.php',
            'database/migrations/2026_11_20_200000_add_jawaban_lama_dan_baru_to_riwayat_jawaban_table.php',
            'database/migrations/2026_11_20_203000_drop_isi_jawaban_from_riwayat_jawaban_table.php',
            'database/migrations/2026_11_21_150000_add_pembaruan_to_pertanyaans_table.php',
            'database/migrations/2026_11_21_150100_create_notifikasis_table.php',
            'database/migrations/2026_11_22_000000_add_unit_to_users_and_update_pertanyaan_lanjutans.php',
            'database/migrations/2026_11_22_000001_add_nama_mahasiswa_to_pertanyaan_lanjutans.php',
            'database/migrations/2026_11_28_000000_upgrade_pembaruan_kebijakan_and_arsip_system.php',
            'database/migrations/2026_11_29_000000_add_follow_up_resolution_to_pertanyaan_lanjutans.php',
            'database/migrations/2026_12_01_000000_add_disetujui_oleh_to_pertanyaans_table.php',
            'database/migrations/2026_12_01_000001_align_pertanyaan_author_units.php',
            'database/migrations/2026_12_02_000000_create_import_batches_table.php',
            'database/migrations/2026_12_09_000000_create_kms_analytics_tables.php',
        ];

        foreach ($extraMigrations as $file) {
            (require base_path($file))->up();
        }

        $this->catKrs = Kategori::create([
            'nama_kategori' => 'Layanan Akademik & KRS',
            'deskripsi' => 'KRS dan perwalian',
        ]);

        $this->catKeuangan = Kategori::create([
            'nama_kategori' => 'Keuangan & UKS/UPP',
            'deskripsi' => 'Pembayaran dan angsuran',
        ]);
    }

    private function makeUser(string $role, string $unit = 'umum', string $name = 'User Test'): User
    {
        static $counter = 1;
        $num = $counter++;

        return User::create([
            'name' => $name,
            'email' => "user{$num}@ubaya.ac.id",
            'password' => Hash::make('password123'),
            'role' => $role,
            'unit' => $unit,
            'status' => User::STATUS_AKTIF,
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

    public function test_dashboard_access_control_and_validator_unit_isolation(): void
    {
        $de = $this->makeUser('data_entry', '16', 'DE Teknik');
        $val16 = $this->makeUser('validator', '16', 'Validator Teknik');
        $admin = $this->makeUser('super_admin', 'umum', 'Super Admin');

        $this->get(route('superadmin.laporan'))->assertRedirect('/login');
        $this->get(route('validator.laporan'))->assertRedirect('/login');

        $this->withSession($this->sessionFor($de))
            ->get(route('validator.laporan'))
            ->assertRedirect('/login');

        $this->withSession($this->sessionFor($de))
            ->get(route('superadmin.laporan'))
            ->assertRedirect('/login');

        $this->withSession($this->sessionFor($val16))
            ->get(route('superadmin.laporan'))
            ->assertRedirect('/login');

        $this->withSession($this->sessionFor($admin))
            ->get('/login')
            ->assertRedirect(route('superadmin.laporan'));

        $faq16 = Pertanyaan::create([
            'kategori_id' => $this->catKrs->id,
            'fakultas' => '16',
            'user_id' => $de->id,
            'disetujui_oleh' => $val16->id,
            'judul_pertanyaan' => 'Pertanyaan Khusus Teknik',
            'isi_jawaban' => 'Jawaban Teknik',
            'status' => Pertanyaan::DISETUJUI,
        ]);

        $faq11 = Pertanyaan::create([
            'kategori_id' => $this->catKeuangan->id,
            'fakultas' => '11',
            'user_id' => $admin->id,
            'disetujui_oleh' => $admin->id,
            'judul_pertanyaan' => 'Pertanyaan Khusus Farmasi',
            'isi_jawaban' => 'Jawaban Farmasi',
            'status' => Pertanyaan::DISETUJUI,
        ]);

        PertanyaanLanjutan::create([
            'pertanyaan_id' => $faq16->id,
            'kategori_id' => $this->catKrs->id,
            'nrp' => '160422015',
            'nama_mahasiswa' => 'Mahasiswa Teknik',
            'email_mahasiswa' => 's160422015@student.ubaya.ac.id',
            'fakultas' => '16',
            'kanal' => 'lanjutan_faq',
            'isi_pertanyaan' => 'Tindak lanjut khusus Fakultas Teknik',
            'status' => PertanyaanLanjutan::DIJAWAB,
            'jenis_tindak_lanjut' => 'email',
        ]);

        PertanyaanLanjutan::create([
            'pertanyaan_id' => $faq11->id,
            'kategori_id' => $this->catKeuangan->id,
            'nrp' => '110122008',
            'nama_mahasiswa' => 'Mahasiswa Farmasi',
            'email_mahasiswa' => 's110122008@student.ubaya.ac.id',
            'fakultas' => '11',
            'kanal' => 'ajukan_fakultas',
            'isi_pertanyaan' => 'Pertanyaan khusus Farmasi tersembunyi dari Teknik',
            'status' => PertanyaanLanjutan::BARU,
        ]);

        // Validator Teknik (16) mencoba paksa filter ?unit=11: tetap terkunci ke unit 16 & tampilkan analitik kanal internal
        $this->withSession($this->sessionFor($val16))
            ->get(route('validator.laporan', ['unit' => '11']))
            ->assertOk()
            ->assertSee('Sesi Layanan KMS Fakultas Teknik')
            ->assertSee('Pengunjung / sesi unik')
            ->assertDontSee('Pengunjung / sesi unik (NRP)')
            ->assertDontSee('Pengunjung / sesi unik (NRP &amp; non-NRP)', false)
            ->assertSee('Kanal &amp; Tindak Lanjut Pertanyaan', false)
            ->assertSee('Export PDF')
            ->assertDontSee('Log &amp; Riwayat Pertanyaan Mahasiswa (Top Penanya)', false)
            ->assertDontSee('Excel (.xlsx)')
            ->assertDontSee('Terbanyak dari:')
            ->assertDontSee('Fakultas Paling Aktif')
            ->assertDontSee('110122008')
            ->assertDontSee('Pertanyaan khusus Farmasi tersembunyi dari Teknik');

        // Validator Umum (umum) melihat sebaran asal fakultas khusus yang bertanya ke Unit Umum
        $valUmum = $this->makeUser('validator', 'umum', 'Validator Umum');
        PertanyaanLanjutan::create([
            'pertanyaan_id' => null,
            'kategori_id' => $this->catKeuangan->id,
            'nrp' => '160422015',
            'nama_mahasiswa' => 'Mahasiswa Teknik Umum',
            'email_mahasiswa' => 's160422015@student.ubaya.ac.id',
            'fakultas' => 'umum',
            'kanal' => 'ajukan_umum',
            'isi_pertanyaan' => 'Pertanyaan beasiswa ke Unit Umum',
            'status' => PertanyaanLanjutan::BARU,
        ]);

        $this->withSession($this->sessionFor($valUmum))
            ->get(route('validator.laporan'))
            ->assertOk()
            ->assertSee('Fakultas Paling Aktif')
            ->assertSee('Sebaran Fakultas Penanya ke Unit Umum')
            ->assertSee('Kanal &amp; Tindak Lanjut Unit Umum (Pusat)', false)
            ->assertDontSee('Log &amp; Riwayat Pertanyaan Mahasiswa (Top Penanya)', false)
            ->assertDontSee('Penggunaan Layanan KMS per Fakultas')
            ->assertSee('Export PDF')
            ->assertDontSee('Excel (.xlsx)')
            ->assertDontSee('Grafik Relevansi per Kategori')
            ->assertDontSee('Tindak lanjut khusus Fakultas Teknik');

        // Super Admin melihat semua unit: tanpa grafik kategori duplikat & tanpa penggunaan per fakultas,
        // tabel beban per unit menampilkan Lanjutan FAQ vs Ajukan Baru untuk setiap unit & tabel asal fakultas ke Unit Umum
        $this->withSession($this->sessionFor($admin))
            ->get(route('superadmin.laporan'))
            ->assertOk()
            ->assertSee('Pengunjung / sesi unik (NRP &amp; non-NRP)', false)
            ->assertSee('Fakultas Paling Aktif')
            ->assertSee('Beban Pertanyaan per Unit (Lanjutan vs Ajukan Baru)')
            ->assertSee('Asal Fakultas Penanya ke Unit Umum (Pusat)')
            ->assertSee('Terbanyak Bertanya ke Unit Umum')
            ->assertDontSee('Log &amp; Riwayat Pertanyaan Mahasiswa (Top Penanya)', false)
            ->assertDontSee('NRP &amp; Mahasiswa', false)
            ->assertDontSee('Mahasiswa UBAYA')
            ->assertSee('Fakultas Kedokteran')
            ->assertSee('Export PDF')
            ->assertDontSee('Excel (.xlsx)')
            ->assertDontSee('Grafik Relevansi per Kategori')
            ->assertDontSee('Penggunaan Layanan KMS per Fakultas')
            ->assertDontSee('Semua Kategori')
            ->assertDontSee('name="kategori_id"', false)
            ->assertDontSee('Unit Umum (Pusat / Penunjang)');

        $this->withSession($this->sessionFor($admin))
            ->get(route('superadmin.laporan', ['unit' => 'umum']))
            ->assertOk()
            ->assertSee('Semua Unit &amp; Fakultas (Universitas)', false);

        $this->withSession($this->sessionFor($admin))
            ->get(route('superadmin.laporan', ['unit' => '11']))
            ->assertOk()
            ->assertSee('Sesi Layanan KMS Fakultas Farmasi')
            ->assertSee('Pengunjung / sesi unik')
            ->assertDontSee('Pengunjung / sesi unik (NRP)')
            ->assertDontSee('Pengunjung / sesi unik (NRP &amp; non-NRP)', false)
            ->assertDontSee('Log &amp; Riwayat Pertanyaan Mahasiswa (Top Penanya)', false)
            ->assertDontSee('Fakultas Paling Aktif')
            ->assertDontSee('160422015');
    }

    public function test_student_telemetry_tracks_visits_keywords_feedback_and_inquiries(): void
    {
        $admin = $this->makeUser('super_admin', 'umum', 'Super Admin');

        $faq = Pertanyaan::create([
            'kategori_id' => $this->catKrs->id,
            'fakultas' => 'umum',
            'user_id' => $admin->id,
            'disetujui_oleh' => $admin->id,
            'judul_pertanyaan' => 'Prosedur Perwalian Terlambat',
            'isi_jawaban' => 'Hubungi Dosen Wali dan DAA.',
            'status' => Pertanyaan::DISETUJUI,
        ]);

        // 1. Mahasiswa mencari di beranda dengan NRP Fakultas Teknik
        $this->get(route('mahasiswa.index', ['nrp' => '160422015', 'q' => 'perwalian terlambat']))
            ->assertOk()
            ->assertSee('handleNotHelpful', false)
            ->assertSee('window.confirm', false)
            ->assertSee('Apakah kamu ingin bertanya lebih lanjut?', false);

        $this->assertDatabaseHas('kms_kunjungans', [
            'nrp' => '160422015',
            'fakultas_asal' => '16',
            'kata_kunci' => 'perwalian terlambat',
            'kanal' => 'pencarian',
        ]);

        // 2. Mahasiswa klik "Ya" pada feedback "Apakah membantu?"
        $this->postJson(route('mahasiswa.feedback'), [
            'pertanyaan_id' => $faq->id,
            'membantu' => true,
            'nrp' => '160422015',
        ])->assertOk()->assertJson(['ok' => true, 'membantu' => true]);

        $this->assertDatabaseHas('pertanyaan_feedbacks', [
            'pertanyaan_id' => $faq->id,
            'kategori_id' => $this->catKrs->id,
            'unit_faq' => 'umum',
            'nrp' => '160422015',
            'fakultas_asal' => '16',
            'membantu' => 1,
        ]);

        // 3. Mahasiswa lain klik "Tidak Membantu" (membuka halaman pertanyaan lanjutan)
        $this->get(route('mahasiswa.pertanyaanLanjutan.create', ['id' => $faq->id, 'nrp' => '130223041']))
            ->assertOk();

        $this->assertDatabaseHas('pertanyaan_feedbacks', [
            'pertanyaan_id' => $faq->id,
            'nrp' => '130223041',
            'fakultas_asal' => '13',
            'membantu' => 0,
        ]);

        // 4. Mahasiswa mengajukan pertanyaan baru ke Unit Umum
        $this->post(route('mahasiswa.ajukan.store'), [
            'nrp' => '160422015',
            'nama_mahasiswa' => 'Andi Teknik',
            'email_mahasiswa' => 's160422015@student.ubaya.ac.id',
            'tujuan_unit' => 'umum',
            'isi_pertanyaan' => 'Kapan jadwal pengajuan cicilan semester ini?',
        ])->assertRedirect();

        $this->assertDatabaseHas('pertanyaan_lanjutans', [
            'nrp' => '160422015',
            'fakultas' => 'umum',
            'kanal' => 'ajukan_umum',
        ]);

        // Cek dashboard Super Admin merekam semuanya (50% kepuasan: 1 Ya vs 1 Tidak)
        $this->withSession($this->sessionFor($admin))
            ->get(route('superadmin.laporan'))
            ->assertOk()
            ->assertSee('50%')
            ->assertSee('perwalian terlambat')
            ->assertDontSee('Log &amp; Riwayat Pertanyaan Mahasiswa (Top Penanya)', false);
    }

    public function test_feedback_for_faculty_faq_requires_a_valid_nrp_but_general_faq_does_not(): void
    {
        $admin = $this->makeUser('super_admin', 'umum', 'Super Admin');
        $generalFaq = Pertanyaan::create([
            'kategori_id' => $this->catKrs->id,
            'fakultas' => 'umum',
            'user_id' => $admin->id,
            'disetujui_oleh' => $admin->id,
            'judul_pertanyaan' => 'Layanan umum bantuan',
            'isi_jawaban' => 'Jawaban umum.',
            'status' => Pertanyaan::DISETUJUI,
        ]);
        $facultyFaq = Pertanyaan::create([
            'kategori_id' => $this->catKrs->id,
            'fakultas' => '16',
            'user_id' => $admin->id,
            'disetujui_oleh' => $admin->id,
            'judul_pertanyaan' => 'Layanan fakultas bantuan',
            'isi_jawaban' => 'Jawaban fakultas.',
            'status' => Pertanyaan::DISETUJUI,
        ]);

        $this->get(route('mahasiswa.index', ['q' => 'Layanan', 'tampilkan_semua' => 1]))
            ->assertOk()
            ->assertSee('Layanan umum bantuan')
            ->assertSee('Layanan fakultas bantuan')
            ->assertSee('disabled title="Masukkan NRP valid untuk memberi feedback pada FAQ fakultas."', false)
            ->assertSee('Masukkan NRP valid untuk memberi feedback pada FAQ fakultas.');

        $this->postJson(route('mahasiswa.feedback'), [
            'pertanyaan_id' => $facultyFaq->id,
            'membantu' => true,
        ])->assertUnprocessable()
            ->assertJson(['ok' => false]);

        $this->assertDatabaseMissing('pertanyaan_feedbacks', [
            'pertanyaan_id' => $facultyFaq->id,
        ]);

        $this->postJson(route('mahasiswa.feedback'), [
            'pertanyaan_id' => $facultyFaq->id,
            'membantu' => true,
            'nrp' => '990123456',
        ])->assertUnprocessable()
            ->assertJson(['ok' => false]);

        $this->postJson(route('mahasiswa.feedback'), [
            'pertanyaan_id' => $facultyFaq->id,
            'membantu' => true,
            'nrp' => '160422015',
        ])->assertOk()
            ->assertJson(['ok' => true, 'membantu' => true]);

        $this->postJson(route('mahasiswa.feedback'), [
            'pertanyaan_id' => $generalFaq->id,
            'membantu' => false,
        ])->assertOk()
            ->assertJson(['ok' => true, 'membantu' => false]);
    }

    public function test_same_nrp_is_not_counted_again_as_unique_after_two_minutes_without_activity(): void
    {
        $url = route('mahasiswa.index', ['nrp' => '160422015']);

        $this->get($url)->assertOk();
        $firstToken = KmsKunjungan::query()->value('session_token');
        $this->assertNotEmpty($firstToken);

        $this->travel(119)->seconds();
        $this->get($url)->assertOk();
        $this->assertSame(1, KmsKunjungan::query()->count());
        $this->assertSame($firstToken, KmsKunjungan::query()->value('session_token'));

        $this->travel(120)->seconds();
        $this->get($url)->assertOk();
        $this->assertSame(1, KmsKunjungan::query()->count());
        $this->assertNotSame(
            $firstToken,
            KmsKunjungan::query()->value('session_token')
        );

        $report = app(DashboardLaporanService::class)->buildReport(
            'super_admin',
            'umum',
            ['periode' => 'semua']
        );
        $this->assertSame(1, $report['kpis']['total_pengunjung_unik']);
        $this->assertSame(1, $report['kpis']['pengguna_nrp_unik']);
        $this->assertSame(0, $report['kpis']['sesi_tanpa_nrp_unik']);
    }

    public function test_anonymous_activity_after_two_minutes_counts_as_a_new_unique_session(): void
    {
        $url = route('mahasiswa.index');

        $this->get($url)->assertOk();
        $firstToken = KmsKunjungan::query()->value('session_token');
        $this->assertNotEmpty($firstToken);

        $this->travel(119)->seconds();
        $this->get($url)->assertOk();
        $this->assertSame(1, KmsKunjungan::query()->count());
        $this->assertSame($firstToken, KmsKunjungan::query()->value('session_token'));

        $this->travel(120)->seconds();
        $this->get($url)->assertOk();
        $this->assertSame(2, KmsKunjungan::query()->count());
        $this->assertNotSame(
            $firstToken,
            KmsKunjungan::query()->orderByDesc('id')->value('session_token')
        );

        $report = app(DashboardLaporanService::class)->buildReport(
            'super_admin',
            'umum',
            ['periode' => 'semua']
        );
        $this->assertSame(2, $report['kpis']['total_pengunjung_unik']);
        $this->assertSame(0, $report['kpis']['pengguna_nrp_unik']);
        $this->assertSame(2, $report['kpis']['sesi_tanpa_nrp_unik']);
    }

    public function test_clearing_nrp_does_not_add_a_kms_visit(): void
    {
        $this->get(route('mahasiswa.index', ['nrp' => '160422015']))->assertOk();
        $this->assertSame(1, KmsKunjungan::query()->count());

        $this->get(route('mahasiswa.index', ['nrp_cleared' => '1']))->assertOk();
        $this->assertSame(1, KmsKunjungan::query()->count());
    }

    public function test_export_pdf_respects_filters_and_validator_isolation(): void
    {
        $val16 = $this->makeUser('validator', '16', 'Validator Teknik');
        $admin = $this->makeUser('super_admin', 'umum', 'Super Admin');

        $faq16 = Pertanyaan::create([
            'kategori_id' => $this->catKrs->id,
            'fakultas' => '16',
            'user_id' => $admin->id,
            'disetujui_oleh' => $val16->id,
            'judul_pertanyaan' => 'Aturan TA Teknik',
            'isi_jawaban' => 'Isi jawaban TA',
            'status' => Pertanyaan::DISETUJUI,
        ]);

        KmsKunjungan::create([
            'session_token' => 's-1',
            'nrp' => '160422015',
            'fakultas_asal' => '16',
            'unit_tujuan' => '16',
            'kategori_id' => $this->catKrs->id,
            'pertanyaan_id' => $faq16->id,
            'kata_kunci' => 'ta teknik',
            'kanal' => 'pencarian',
        ]);

        PertanyaanFeedback::create([
            'pertanyaan_id' => $faq16->id,
            'kategori_id' => $this->catKrs->id,
            'unit_faq' => '16',
            'nrp' => '160422015',
            'fakultas_asal' => '16',
            'membantu' => true,
            'session_token' => 's-1',
        ]);

        PertanyaanLanjutan::create([
            'pertanyaan_id' => $faq16->id,
            'kategori_id' => $this->catKrs->id,
            'nrp' => '160422015',
            'nama_mahasiswa' => 'Andi Teknik',
            'email_mahasiswa' => 's160422015@student.ubaya.ac.id',
            'fakultas' => '16',
            'kanal' => 'lanjutan_faq',
            'isi_pertanyaan' => 'Tanya TA Teknik',
            'status' => PertanyaanLanjutan::BARU,
        ]);

        PertanyaanLanjutan::create([
            'pertanyaan_id' => null,
            'kategori_id' => $this->catKeuangan->id,
            'nrp' => '110122008',
            'nama_mahasiswa' => 'Farah Farmasi',
            'email_mahasiswa' => 's110122008@student.ubaya.ac.id',
            'fakultas' => '11',
            'kanal' => 'ajukan_fakultas',
            'isi_pertanyaan' => 'Tanya Farmasi Terisolasi',
            'status' => PertanyaanLanjutan::BARU,
        ]);

        // 1. Export Excel (.xlsx) & CSV dinonaktifkan untuk dashboard (mengembalikan 404)
        $this->withSession($this->sessionFor($admin))
            ->get(route('superadmin.laporan.export', ['format' => 'xlsx']))
            ->assertNotFound();

        $this->withSession($this->sessionFor($val16))
            ->get(route('validator.laporan.export', ['format' => 'csv']))
            ->assertNotFound();

        // 2. Export PDF Validator Teknik (meski kirim ?unit=11 harus tetap terisolasi hanya data unit 16)
        $pdfValRes = $this->withSession($this->sessionFor($val16))
            ->get(route('validator.laporan.export', ['unit' => '11', 'periode' => 'semua']));
        $pdfValRes->assertOk();
        $pdfValBytes = file_get_contents($pdfValRes->getFile()->getPathname());
        $this->assertStringStartsWith('%PDF-1.4', $pdfValBytes);
        $this->assertStringContainsString('Tanya TA Teknik', $pdfValBytes);
        $this->assertStringNotContainsString('Tanya Farmasi Terisolasi', $pdfValBytes);
        $this->assertStringContainsString('4. KANAL & TINDAK LANJUT PERTANYAAN FAKULTAS', $pdfValBytes);
        $this->assertStringNotContainsString('Fakultas / Unit Paling Aktif Bertanya', $pdfValBytes);

        // 3. Export PDF Super Admin filter unit=11 hanya menampilkan data Fakultas Farmasi
        $pdfUnit11Res = $this->withSession($this->sessionFor($admin))
            ->get(route('superadmin.laporan.export', ['unit' => '11', 'periode' => 'semua']));
        $pdfUnit11Res->assertOk();
        $pdfUnit11Bytes = file_get_contents($pdfUnit11Res->getFile()->getPathname());
        $this->assertStringStartsWith('%PDF-1.4', $pdfUnit11Bytes);
        $this->assertStringContainsString('Tanya Farmasi Terisolasi', $pdfUnit11Bytes);
        $this->assertStringNotContainsString('Tanya TA Teknik', $pdfUnit11Bytes);

        // 4. Export PDF Super Admin semua unit
        $pdfRes = $this->withSession($this->sessionFor($admin))
            ->get(route('superadmin.laporan.export', ['periode' => 'semua']));
        $pdfRes->assertOk();
        $pdfBytes = file_get_contents($pdfRes->getFile()->getPathname());
        $this->assertStringStartsWith('%PDF-1.4', $pdfBytes);
        $this->assertStringContainsString('ASK UBAYA - LAPORAN DASHBOARD AKADEMIK KMS', $pdfBytes);
        $this->assertStringContainsString('3. BEBAN PERTANYAAN PER UNIT \(LANJUTAN VS AJUKAN BARU\)', $pdfBytes);
        $this->assertStringContainsString('4. ASAL FAKULTAS PENANYA KE UNIT UMUM \(PUSAT\)', $pdfBytes);
        $this->assertStringNotContainsString('PENGGUNAAN LAYANAN PER FAKULTAS', $pdfBytes);
    }
}
