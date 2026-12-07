<?php

namespace Database\Seeders;

use App\Helpers\FakultasHelper;
use App\Models\Kategori;
use App\Models\Pertanyaan;
use App\Models\Tag;
use App\Models\User;
use App\Services\PembaruanKebijakanService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ResetDanSeed200PertanyaanSeeder extends Seeder
{
    /**
     * Hapus semua pertanyaan eksisting dan isi 20 Q&A tayang di setiap fakultas (11-19) dan umum.
     */
    public function run(): void
    {
        $pembaruanService = app(PembaruanKebijakanService::class);
        $kategoriIds = Kategori::orderBy('id')->pluck('id', 'nama_kategori')->all();

        $catKrs = $kategoriIds['Layanan Akademik & KRS'] ?? 1;
        $catKeu = $kategoriIds['Keuangan & UKS/UPP'] ?? 2;
        $catKem = $kategoriIds['Kemahasiswaan & Beasiswa'] ?? 3;
        $catWis = $kategoriIds['Kelulusan & Wisuda'] ?? 4;
        $catMag = $kategoriIds['Magang'] ?? 5;
        $catBea = $kategoriIds['Beasiswa'] ?? 6;

        $superAdmin = User::where('role', 'super_admin')->where('status', User::STATUS_AKTIF)->orderBy('id')->first()
            ?? User::orderBy('id')->first();

        $datasetByUnit = $this->buildDataset($catKrs, $catKeu, $catKem, $catWis, $catMag, $catBea);

        DB::transaction(function () use ($datasetByUnit, $superAdmin, $pembaruanService) {
            DB::table('pertanyaan_tag')->delete();
            DB::table('riwayat_jawaban')->delete();
            DB::table('pertanyaan_lanjutans')->delete();
            DB::table('notifikasis')
                ->whereNotNull('pertanyaan_id')
                ->orWhere('tipe', 'import_excel')
                ->delete();
            DB::table('pertanyaans')->delete();
            DB::table('import_batches')->delete();
            Tag::query()->delete();

            $now = now();
            $offsetMinutes = 0;

            foreach ($datasetByUnit as $unitCode => $items) {
                $unitDe = User::where('role', 'data_entry')
                    ->where('unit', $unitCode)
                    ->where('status', User::STATUS_AKTIF)
                    ->orderBy('id')
                    ->first();

                $unitValidator = User::where('role', 'validator')
                    ->where('unit', $unitCode)
                    ->where('status', User::STATUS_AKTIF)
                    ->orderBy('id')
                    ->first();

                $authorId = $unitDe?->id ?? $superAdmin?->id;
                $approverId = $unitDe
                    ? ($unitValidator?->id ?? $superAdmin?->id)
                    : $superAdmin?->id;

                foreach ($items as $item) {
                    $timestamp = $now->copy()->subMinutes($offsetMinutes++);
                    $pertanyaan = Pertanyaan::create([
                        'kategori_id' => $item['kategori_id'],
                        'fakultas' => $unitCode,
                        'user_id' => $authorId,
                        'judul_pertanyaan' => $item['judul'],
                        'isi_jawaban' => $item['jawaban'],
                        'status' => Pertanyaan::DISETUJUI,
                        'disetujui_oleh' => $approverId,
                        'disetujui_pada' => $timestamp,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ]);

                    $pembaruanService->sinkronkanTags($pertanyaan, $item['tags']);
                }
            }
        });
    }

    /**
     * Susun 20 Q&A per unit (umum + 9 fakultas = 200 pertanyaan).
     *
     * @return array<string, array<int, array{kategori_id: int, judul: string, jawaban: string, tags: array<int, string>}>>
     */
    private function buildDataset(int $catKrs, int $catKeu, int $catKem, int $catWis, int $catMag, int $catBea): array
    {
        $data = [
            'umum' => [
                [
                    'kategori_id' => $catKrs,
                    'judul' => 'Bagaimana alur perwalian dan pengisian KRS mahasiswa aktif di MyUBAYA?',
                    'jawaban' => 'Mahasiswa melakukan konsultasi rencana studi dengan Dosen Wali sesuai jadwal kalender akademik, lalu memilih mata kuliah dan kelas melalui portal MyUBAYA pada menu Akademik > Pengisian KRS hingga berstatus Disetujui.',
                    'tags' => ['krs', 'perwalian', 'myubaya'],
                ],
                [
                    'kategori_id' => $catKrs,
                    'judul' => 'Apa prosedur jika mahasiswa terlambat melakukan perwalian atau pengisian KRS?',
                    'jawaban' => 'Hubungi Dosen Wali terlebih dahulu untuk persetujuan akademik, kemudian ajukan permohonan KRS/PRS susulan melalui loket atau layanan online Direktorat Administrasi Akademik (DAA) pada masa perbaikan studi yang ditetapkan.',
                    'tags' => ['krs susulan', 'prs', 'daa'],
                ],
                [
                    'kategori_id' => $catKrs,
                    'judul' => 'Berapa batas maksimal SKS yang dapat diambil mahasiswa dalam satu semester?',
                    'jawaban' => 'Jumlah SKS maksimal mengacu pada Indeks Prestasi Semester (IPS) sebelumnya. Mahasiswa dengan IPS >= 3.00 dapat mengambil hingga 24 SKS, sedangkan IPS di bawah 2.00 dibatasi maksimal 16 SKS sesuai persetujuan Dosen Wali.',
                    'tags' => ['sks', 'ips', 'beban studi'],
                ],
                [
                    'kategori_id' => $catKrs,
                    'judul' => 'Bagaimana cara mengajukan cuti akademik atau berhenti studi sementara di UBAYA?',
                    'jawaban' => 'Mahasiswa mengisi formulir pengajuan cuti akademik sebelum batas waktu yang tercantum di kalender akademik, melampirkan persetujuan Dosen Wali dan pimpinan fakultas, serta menyelesaikan administrasi keuangan di Direktorat Keuangan.',
                    'tags' => ['cuti akademik', 'bss', 'administrasi'],
                ],
                [
                    'kategori_id' => $catKeu,
                    'judul' => 'Bagaimana cara mengecek tagihan UKS dan UPP semester berjalan?',
                    'jawaban' => 'Rincian tagihan UKS (Uang Kuliah Tetap/Semester) dan UPP dapat dilihat secara real-time di portal MyUBAYA pada menu Keuangan > Informasi Tagihan beserta nomor virtual account pembayarannya.',
                    'tags' => ['uks', 'upp', 'tagihan'],
                ],
                [
                    'kategori_id' => $catKeu,
                    'judul' => 'Apakah mahasiswa bisa mengajukan keringanan atau cicilan pembayaran biaya kuliah?',
                    'jawaban' => 'Bisa. Pengajuan angsuran atau penundaan pembayaran dilakukan sebelum jatuh tempo melalui Direktorat Keuangan UBAYA dengan melampirkan surat permohonan yang ditandatangani orang tua/wali serta dokumen pendukung.',
                    'tags' => ['cicilan', 'dispensasi', 'keuangan'],
                ],
                [
                    'kategori_id' => $catKeu,
                    'judul' => 'Bagaimana jika sudah melakukan pembayaran UKS/UPP tetapi status di MyUBAYA belum lunas?',
                    'jawaban' => 'Simpan bukti transfer resmi bank, tunggu sinkronisasi maksimal 1x24 jam pada hari kerja, lalu hubungi layanan Direktorat Keuangan dengan menyertakan NRP dan bukti transaksi jika status belum berubah.',
                    'tags' => ['pembayaran', 'virtual account', 'verifikasi'],
                ],
                [
                    'kategori_id' => $catKem,
                    'judul' => 'Bagaimana ketentuan poin kemahasiswaan atau SKKM sebagai syarat kelulusan UBAYA?',
                    'jawaban' => 'Setiap mahasiswa S1/Vokasi wajib memenuhi minimal poin aktivitas kemahasiswaan yang mencakup bidang penalaran, organisasi, minat bakat, dan pengabdian masyarakat yang tercatat di sistem Kemahasiswaan (DPK).',
                    'tags' => ['poin kemahasiswaan', 'skkm', 'dpk'],
                ],
                [
                    'kategori_id' => $catKem,
                    'judul' => 'Bagaimana prosedur pengurusan Kartu Tanda Mahasiswa (KTM) yang hilang atau rusak?',
                    'jawaban' => 'Siapkan surat keterangan kehilangan dari kepolisian (jika hilang) atau kartu lama (jika rusak), lalu ajukan pencetakan ulang KTM melalui loket layanan DAA dengan melampirkan bukti pembayaran biaya administrasi penggantian kartu.',
                    'tags' => ['ktm', 'kartu mahasiswa', 'kehilangan'],
                ],
                [
                    'kategori_id' => $catKem,
                    'judul' => 'Bagaimana cara mengikuti unit kegiatan mahasiswa (UKM) atau organisasi kampus?',
                    'jawaban' => 'Pendaftaran UKM dan Ormawa dibuka setiap awal tahun ajaran melalui pekan orientasi dan Expo UKM, serta dapat dikonfirmasi langsung ke Sekretariat Ormawa atau Direktorat Pengembangan Kemahasiswaan.',
                    'tags' => ['ukm', 'ormawa', 'kegiatan mahasiswa'],
                ],
                [
                    'kategori_id' => $catWis,
                    'judul' => 'Apa saja syarat umum pendaftaran wisuda Universitas Surabaya?',
                    'jawaban' => 'Mahasiswa harus telah dinyatakan lulus yudisium fakultas, mengunggah file tugas akhir/skripsi di repositori perpustakaan, bebas tanggungan peminjaman buku serta keuangan, dan menyelesaikan pendaftaran wisuda di portal MyUBAYA.',
                    'tags' => ['wisuda', 'syarat kelulusan', 'repositori'],
                ],
                [
                    'kategori_id' => $catWis,
                    'judul' => 'Berapa lama proses penerbitan ijazah dan transkrip akademik setelah yudisium?',
                    'jawaban' => 'Penerbitan ijazah asli dan transkrip nilai resmi umumnya selesai dalam 2 hingga 4 minggu kerja setelah SK Yudisium disahkan fakultas dan berkas bebas tanggungan diverifikasi oleh DAA.',
                    'tags' => ['ijazah', 'transkrip', 'yudisium'],
                ],
                [
                    'kategori_id' => $catWis,
                    'judul' => 'Bagaimana prosedur legalisir ijazah dan transkrip nilai untuk alumni UBAYA?',
                    'jawaban' => 'Alumni dapat mengajukan legalisir secara tatap muka di loket DAA atau melalui layanan pengiriman berkas dengan membawa/mengunggah salinan ijazah dan transkrip yang jelas sesuai jumlah lembar yang dibutuhkan.',
                    'tags' => ['legalisir', 'alumni', 'transkrip'],
                ],
                [
                    'kategori_id' => $catWis,
                    'judul' => 'Apakah wajib mengumpulkan bukti bebas pinjam Perpustakaan UBAYA sebelum wisuda?',
                    'jawaban' => 'Ya. Surat bebas tanggungan perpustakaan dan unggah karya ilmiah ke Digilib UBAYA merupakan prasyarat wajib sebelum mahasiswa dapat mencetak kartu peserta wisuda maupun mengambil ijazah.',
                    'tags' => ['perpustakaan', 'bebas pinjam', 'digilib'],
                ],
                [
                    'kategori_id' => $catMag,
                    'judul' => 'Bagaimana cara mengurus surat pengantar magang resmi dari Universitas Surabaya?',
                    'jawaban' => 'Mahasiswa mengisi pengajuan surat pengantar magang melalui tata usaha fakultas atau sistem layanan mahasiswa dengan mencantumkan nama perusahaan/instansi tujuan, alamat, serta periode magang yang disetujui koordinator.',
                    'tags' => ['magang', 'surat pengantar', 'instansi'],
                ],
                [
                    'kategori_id' => $catMag,
                    'judul' => 'Apakah program magang MBKM atau MSIB dapat dikonversi menjadi SKS?',
                    'jawaban' => 'Dapat dikonversi hingga batas SKS ketentuan program studi apabila mahasiswa telah memperoleh persetujuan konversi dari Ketua Program Studi/Dosen Wali sebelum pelaksanaan magang dan mengumpulkan laporan akhir.',
                    'tags' => ['mbkm', 'msib', 'konversi sks'],
                ],
                [
                    'kategori_id' => $catMag,
                    'judul' => 'Bagaimana prosedur klaim asuransi kecelakaan mahasiswa saat mengikuti magang atau kegiatan kampus?',
                    'jawaban' => 'Segera laporkan kejadian ke bagian kemahasiswaan/DPK dengan melampirkan salinan KTM, surat tugas magang atau kegiatan resmi, serta kuitansi medis asli dari rumah sakit untuk proses klaim santunan.',
                    'tags' => ['asuransi', 'keselamatan kerja', 'magang'],
                ],
                [
                    'kategori_id' => $catBea,
                    'judul' => 'Jenis beasiswa apa saja yang tersedia bagi mahasiswa aktif UBAYA?',
                    'jawaban' => 'UBAYA menyediakan Beasiswa Prestasi Akademik, Beasiswa Minat & Bakat (Olahraga/Seni), Beasiswa Bantuan Ekonomi/KIP-Kuliah, serta berbagai beasiswa mitra perusahaan dan yayasan eksternal yang diumumkan lewat kanal DPK.',
                    'tags' => ['beasiswa', 'prestasi', 'kip kuliah'],
                ],
                [
                    'kategori_id' => $catBea,
                    'judul' => 'Apa syarat minimal IPK untuk mempertahankan beasiswa prestasi UBAYA setiap semester?',
                    'jawaban' => 'Penerima beasiswa prestasi wajib mempertahankan IPK minimal sesuai ketentuan SK penerima (umumnya >= 3.25 atau >= 3.50 tanpa nilai D/E) serta mengikuti evaluasi berkala setiap semester dari Direktorat Kemahasiswaan.',
                    'tags' => ['ipk beasiswa', 'evaluasi beasiswa', 'syarat'],
                ],
                [
                    'kategori_id' => $catBea,
                    'judul' => 'Bagaimana cara mendaftar beasiswa mitra eksternal melalui kampus?',
                    'jawaban' => 'Pantau pengumuman resmi di portal MyUBAYA atau Instagram Kemahasiswaan UBAYA, lengkapi berkas transkrip nilai, surat rekomendasi fakultas, dan motivation letter sesuai tenggat waktu yang ditetapkan oleh DPK.',
                    'tags' => ['beasiswa eksternal', 'surat rekomendasi', 'pendaftaran'],
                ],
            ],
        ];

        $facultyProfiles = [
            '11' => [
                'nama' => 'Fakultas Farmasi',
                'singkatan' => 'FF',
                'dekanat' => 'Tata Usaha Fakultas Farmasi (Gedung FF Tenggilis)',
                'fokus_akademik' => 'praktikum farmasetika, kimia farmasi, farmakologi, serta uji OSCE pre-klinik',
                'fokus_ta' => 'Skripsi Farmasi dan seminar hasil penelitian laboratorium',
                'fokus_wisuda' => 'yudisium S1 Farmasi maupun kelanjutan ke Program Studi Profesi Apoteker (PSPA)',
                'fokus_magang' => 'Praktik Kerja Lapangan (PKL) di Apotek, Rumah Sakit, Puskesmas, Industri Farmasi, dan BPOM',
                'fokus_kem' => 'Ikatan Senat Mahasiswa Farmasi Indonesia (ISMAFARSI) dan kompetisi patient counseling / compounding',
                'fokus_lab' => 'Laboratorium Farmasetika, Kimia Medisinal, dan Biologi Farmasi',
                'tag_unit' => 'farmasi',
            ],
            '12' => [
                'nama' => 'Fakultas Hukum',
                'singkatan' => 'FH',
                'dekanat' => 'Tata Usaha Fakultas Hukum (Gedung FH Tenggilis)',
                'fokus_akademik' => 'konsentrasi Hukum Bisnis, Hukum Pidana, Hukum Perdata, serta praktikum Peradilan Semu (Moot Court)',
                'fokus_ta' => 'Skripsi Ilmu Hukum (penelitian normatif/empiris) beserta ujian sidang meja hijau',
                'fokus_wisuda' => 'yudisium Sarjana Hukum (S.H.) dan pengesahan Surat Keterangan Pendamping Ijazah (SKPI)',
                'fokus_magang' => 'Magang Profesi Hukum di Kantor Advokat, Notaris/PPAT, Kejaksaan, Pengadilan Negeri, dan Legal Corporate',
                'fokus_kem' => 'Kompetisi Peradilan Semu Nasional (NMCC), Debat Konstitusi, dan Klinik Hukum FH UBAYA',
                'fokus_lab' => 'Ruang Peradilan Semu (Moot Court) dan Pusat Bantuan Hukum FH',
                'tag_unit' => 'hukum',
            ],
            '13' => [
                'nama' => 'Fakultas Bisnis dan Ekonomika',
                'singkatan' => 'FBE',
                'dekanat' => 'Tata Usaha Fakultas Bisnis dan Ekonomika (Gedung FBE Tenggilis)',
                'fokus_akademik' => 'program studi Akuntansi, Manajemen, dan Ilmu Ekonomi termasuk praktikum Galeri Investasi BEI & ERP',
                'fokus_ta' => 'Skripsi Bisnis/Akuntansi, analisis laporan keuangan, maupun proyek kewirausahaan (business plan)',
                'fokus_wisuda' => 'yudisium S.Ak., S.M., dan S.E. serta sertifikasi kompetensi profesi keuangan/manajemen',
                'fokus_magang' => 'Magang Korporasi di Kantor Akuntan Publik (KAP), Perbankan, BUMN, Startup, dan Perusahaan Multinasional',
                'fokus_kem' => 'Kelompok Studi Pasar Modal (KSPM), Business Case Competition, dan organisasi HIMA FBE',
                'fokus_lab' => 'Galeri Investasi BEI-UBAYA dan Laboratorium Akuntansi/Simulasi Bisnis',
                'tag_unit' => 'fbe',
            ],
            '14' => [
                'nama' => 'Politeknik Ubaya',
                'singkatan' => 'Poltek',
                'dekanat' => 'Tata Usaha Politeknik Ubaya (Kampus Ngagel)',
                'fokus_akademik' => 'perkuliahan vokasi D3/D4 berbasis praktik langsung di bidang Akuntansi, Manajemen Pemasaran, Sekretaris, dan Perpajakan',
                'fokus_ta' => 'Tugas Akhir Terapan dan Uji Kompetensi Profesi LSP sebelum kelulusan vokasi',
                'fokus_wisuda' => 'yudisium A.Md. / S.Tr. beserta penerbitan Sertifikat Kompetensi BNSP',
                'fokus_magang' => 'Magang Industri Vokasi selama 1 semester penuh pada mitra industri dan kantor pajak/perbankan',
                'fokus_kem' => 'Kompetisi Vokasi Nasional (KMIPN/OLIVIA), HIMA Politeknik, dan sertifikasi aplikasi perkantoran',
                'fokus_lab' => 'Laboratorium Simulasi Bisnis Vokasi, Pajak, dan Kesekretariatan Kampus Ngagel',
                'tag_unit' => 'politeknik',
            ],
            '15' => [
                'nama' => 'Fakultas Psikologi',
                'singkatan' => 'FPsi',
                'dekanat' => 'Tata Usaha Fakultas Psikologi (Gedung FPsi Tenggilis)',
                'fokus_akademik' => 'praktikum observasi, wawancara, psikodiagnostik, alat tes psikologi, dan konseling dasar',
                'fokus_ta' => 'Skripsi Psikologi (kuantitatif, kualitatif, maupun eksperimen) serta pengurusan izin uji validitas instrumen',
                'fokus_wisuda' => 'yudisium Sarjana Psikologi (S.Psi.) beserta persiapan studi lanjut Profesi Psikologi (S2 MAPRO/PPsi)',
                'fokus_magang' => 'Praktik Kerja/Magang di bidang HRD/People Development, Biro Psikologi, Sekolah Inklusi, dan Rumah Sakit Jiwa',
                'fokus_kem' => 'Komunitas Psikologi Sosial/Klinis, Peer Counselor UBAYA, dan lomba karya tulis ilmiah psikologi',
                'fokus_lab' => 'Laboratorium Psikodiagnostik dan Ruang Observasi/Konseling FPsi',
                'tag_unit' => 'psikologi',
            ],
            '16' => [
                'nama' => 'Fakultas Teknik',
                'singkatan' => 'FT',
                'dekanat' => 'Tata Usaha Fakultas Teknik (Gedung TF/TG/TC Tenggilis)',
                'fokus_akademik' => 'praktikum laboratorium teknik, studio pemrograman/CAD, kerja bangku, dan proyek rekayasa lintas prodi (TI, TE, TK, TIn, TMM)',
                'fokus_ta' => 'Proposal dan Sidang Tugas Akhir (TA), demo aplikasi/purwarupa alat, serta sidang komprehensif',
                'fokus_wisuda' => 'yudisium Sarjana Teknik / Sarjana Komputer (S.T. / S.Kom.) dan bebas tanggungan peminjaman alat laboratorium',
                'fokus_magang' => 'Kerja Praktik (KP) di perusahaan manufaktur, teknologi informasi, otomasi industri, dan BUMN rekayasa',
                'fokus_kem' => 'Kontes Robot/IoT, Gemastik, Hackathon, dan Himpunan Mahasiswa Teknik (HMT)',
                'fokus_lab' => 'Laboratorium Rekayasa Perangkat Lunak, Elektronika, Otomasi, dan Manufaktur FT',
                'tag_unit' => 'teknik',
            ],
            '17' => [
                'nama' => 'Fakultas Teknobiologi',
                'singkatan' => 'FTb',
                'dekanat' => 'Tata Usaha Fakultas Teknobiologi (Gedung TB Tenggilis)',
                'fokus_akademik' => 'praktikum mikrobiologi, biologi molekuler, rekayasa genetika, teknologi pangan, serta standar K3 Biosafety',
                'fokus_ta' => 'Penelitian Tugas Akhir Basah (Wet Lab) dengan pengujian sampel di laboratorium atau riset kolaborasi LIPI/BRIN',
                'fokus_wisuda' => 'yudisium Sarjana Sains/Teknologi Pangan (S.Si. / S.T.P.) dan verifikasi kebersihan bebas pinjam alat gelas lab',
                'fokus_magang' => 'Kerja Praktik di industri makanan & minuman (QC/QA/R&D), laboratorium bioteknologi, dan balai riset lingkungan',
                'fokus_kem' => 'Kompetisi Inovasi Pangan Fungsional, iGEM/Bio-Entrepreneurship, dan HIMA Teknobiologi',
                'fokus_lab' => 'Laboratorium Mikrobiologi, Biokimia, dan Rekayasa Pangan FTb',
                'tag_unit' => 'teknobiologi',
            ],
            '18' => [
                'nama' => 'Fakultas Industri Kreatif',
                'singkatan' => 'FIK',
                'dekanat' => 'Tata Usaha Fakultas Industri Kreatif (Gedung FIK Tenggilis)',
                'fokus_akademik' => 'studio Desain Komunikasi Visual (DKV), Desain Produk, Fashion Design & Lifestyle, serta asistensi karya mingguan',
                'fokus_ta' => 'Pameran Tugas Akhir/Karya Desain, presentasi portofolio konsep kreatif, dan pengumpulan dummy/prototipe karya',
                'fokus_wisuda' => 'yudisium Sarjana Desain (S.Ds.) beserta dokumentasi katalog karya wisudawan FIK',
                'fokus_magang' => 'Magang Studio Kreatif di agensi periklanan, studio desain produk, rumah mode, dan tim UI/UX perusahaan digital',
                'fokus_kem' => 'Pameran Karya FIKFest, Kompetisi Desain Nasional/Internasional, dan HIMA Kreatif',
                'fokus_lab' => 'Studio Fotografi, Workshop Desain Produk/Kayu, dan Lab Komputer Grafis FIK',
                'tag_unit' => 'fik',
            ],
            '19' => [
                'nama' => 'Fakultas Kedokteran',
                'singkatan' => 'FK',
                'dekanat' => 'Tata Usaha Fakultas Kedokteran (Kampus FK Tenggilis)',
                'fokus_akademik' => 'sistem pembelajaran Blok PBL (Problem-Based Learning), Skill Lab klinis, praktikum anatomi/histologi, dan ujian SOCA/OSCE',
                'fokus_ta' => 'Skripsi Kedokteran beserta pengajuan Kaji Etik Penelitian (Ethical Clearance) sebelum pengambilan data pasien/subjek',
                'fokus_wisuda' => 'yudisium Sarjana Kedokteran (S.Ked.) sebagai syarat masuk tahap Program Pendidikan Profesi Dokter (Co-Ass) menuju UKMPPD',
                'fokus_magang' => 'Kepaniteraan Klinik (Koas/Co-Ass) di Rumah Sakit Pendidikan Mitra, Puskesmas, serta wahana klinik kedokteran keluarga',
                'fokus_kem' => 'ISMKI, Tim Bantuan Medis (TBM), Bakti Sosial Kesehatan, dan Olimpiade Kedokteran Nasional',
                'fokus_lab' => 'Laboratorium Anatomi, Skill Lab Klinis, dan OSCE Center FK UBAYA',
                'tag_unit' => 'kedokteran',
            ],
        ];

        foreach ($facultyProfiles as $code => $p) {
            $u = $p['nama'];
            $s = $p['singkatan'];
            $tu = $p['dekanat'];
            $t = $p['tag_unit'];

            $data[$code] = [
                // 4x Layanan Akademik & KRS
                [
                    'kategori_id' => $catKrs,
                    'judul' => "Bagaimana alur persetujuan KRS dan perwalian khusus mahasiswa {$u}?",
                    'jawaban' => "Mahasiswa {$u} wajib berkonsultasi dengan Dosen Wali program studi sebelum masa KRS berakhir agar pemilihan mata kuliah dan prasyarat {$p['fokus_akademik']} sesuai kurikulum. Setelah disetujui di MyUBAYA, cetak atau simpan KRS sebagai bukti sah mengikuti perkuliahan.",
                    'tags' => [$t, 'krs', 'perwalian'],
                ],
                [
                    'kategori_id' => $catKrs,
                    'judul' => "Apa aturan kehadiran dan praktikum wajib di {$u} agar boleh mengikuti UAS?",
                    'jawaban' => "Mahasiswa {$u} wajib memenuhi minimal 75% kehadiran tatap muka serta menyelesaikan seluruh modul {$p['fokus_akademik']} yang dijadwalkan di {$p['fokus_lab']}. Jika berhalangan karena sakit atau tugas kampus, segera unggah surat resmi maksimal 3 hari kerja ke {$tu}.",
                    'tags' => [$t, 'presensi', 'praktikum'],
                ],
                [
                    'kategori_id' => $catKrs,
                    'judul' => "Bagaimana prosedur peminjaman ruang atau peralatan di {$p['fokus_lab']}?",
                    'jawaban' => "Ajukan formulir peminjaman laboratorium minimal 3 hari kerja sebelumnya ke laboran/koordinator {$p['fokus_lab']} dengan mencantumkan tanda tangan dosen pembimbing/pengampu, daftar alat yang dipakai, dan jadwal penggunaan.",
                    'tags' => [$t, 'laboratorium', 'peminjaman alat'],
                ],
                [
                    'kategori_id' => $catKrs,
                    'judul' => "Bagaimana cara mengurus ujian susulan UTS/UAS di {$u}?",
                    'jawaban' => "Pengajuan ujian susulan {$u} hanya diterima untuk alasan medis (surat rawat inap/dokter resmi), kedukaan keluarga inti, atau surat tugas resmi universitas. Berkas dikirim ke {$tu} maksimal 2x24 jam setelah jadwal ujian berlangsung.",
                    'tags' => [$t, 'ujian susulan', 'uts uas'],
                ],

                // 3x Keuangan & UKS/UPP
                [
                    'kategori_id' => $catKeu,
                    'judul' => "Apakah praktikum di {$u} dikenakan biaya UPP tambahan per mata kuliah?",
                    'jawaban' => "Komponen biaya SKS dan praktikum laboratorium di {$u} dihitung otomatis pada tagihan UPP setelah masa Perubahan Rencana Studi (PRS) ditutup, menyesuaikan jumlah SKS dan mata kuliah praktikum yang aktif diambil di KRS.",
                    'tags' => [$t, 'upp', 'biaya praktikum'],
                ],
                [
                    'kategori_id' => $catKeu,
                    'judul' => "Bagaimana alur pengajuan pengembalian kelebihan pembayaran atau pembatalan mata kuliah di {$u}?",
                    'jawaban' => "Jika terjadi pembatalan kelas oleh prodi atau kelebihan bayar UKS/UPP di {$u}, saldo otomatis terkompensasi ke tagihan semester berikutnya atau dapat diajukan pengembaliannya dengan membawa bukti setoran serta surat keterangan dari {$tu} ke Direktorat Keuangan.",
                    'tags' => [$t, 'kelebihan bayar', 'prs'],
                ],
                [
                    'kategori_id' => $catKeu,
                    'judul' => "Bagaimana mekanisme penggantian alat pecah atau kerusakan fasilitas lab di {$u}?",
                    'jawaban' => "Mahasiswa yang memecahkan atau merusak alat di {$p['fokus_lab']} wajib melapor ke laboran untuk dicatat dalam berita acara, lalu mengganti alat dengan spesifikasi setara atau membayar biaya penggantian sesuai daftar tarif resmi fakultas.",
                    'tags' => [$t, 'ganti rugi alat', 'biaya lab'],
                ],

                // 3x Kemahasiswaan & Beasiswa
                [
                    'kategori_id' => $catKem,
                    'judul' => "Bagaimana prosedur pengajuan dana delegasi lomba mahasiswa {$u}?",
                    'jawaban' => "Tim/mahasiswa {$u} yang mengikuti kompetisi seperti {$p['fokus_kem']} wajib mengajukan proposal kegiatan beserta RAB dan surat undangan lomba minimal 3 minggu sebelum keberangkatan ke Wakil Dekan melalui {$tu} untuk pencairan dukungan dana fakultas.",
                    'tags' => [$t, 'lomba', 'delegasi'],
                ],
                [
                    'kategori_id' => $catKem,
                    'judul' => "Bagaimana cara mendapatkan surat izin dispensasi kuliah untuk kegiatan lomba atau organisasi {$s}?",
                    'jawaban' => "Sertakan surat tugas resmi dari organisasi kemahasiswaan ({$p['fokus_kem']}) atau DPK, lalu ajukan penerbitan surat dispensasi kuliah ke {$tu} sebelum hari pelaksanaan agar absensi tidak dianggap alfa oleh dosen pengampu.",
                    'tags' => [$t, 'dispensasi kuliah', 'ormawa'],
                ],
                [
                    'kategori_id' => $catKem,
                    'judul' => "Bagaimana cara klaim poin kemahasiswaan dari kegiatan khusus tingkat {$u}?",
                    'jawaban' => "Unggah sertifikat kepanitiaan, peserta seminar prodi, atau piagam kejuaraan yang diikuti di {$u} ke sistem kemahasiswaan paling lambat 1 semester setelah kegiatan berlangsung untuk diverifikasi oleh operator kemahasiswaan fakultas.",
                    'tags' => [$t, 'poin skkm', 'sertifikat'],
                ],

                // 4x Kelulusan & Wisuda
                [
                    'kategori_id' => $catWis,
                    'judul' => "Apa syarat SKS minimal untuk mendaftar {$p['fokus_ta']} di {$u}?",
                    'jawaban' => "Mahasiswa {$u} umumnya dapat mengajukan topik {$p['fokus_ta']} setelah menempuh minimal 110–120 SKS (termasuk lulus mata kuliah Metodologi Penelitian dan prasyarat prodi) dengan IPK >= 2.00 tanpa tunggakan administrasi.",
                    'tags' => [$t, 'tugas akhir', 'syarat sks'],
                ],
                [
                    'kategori_id' => $catWis,
                    'judul' => "Bagaimana alur pendaftaran sidang akhir dan bebas tanggungan lab di {$u}?",
                    'jawaban' => "Setelah naskah {$p['fokus_ta']} disetujui dosen pembimbing dan lolos cek plagiarisme maksimal sesuai ketentuan prodi, mahasiswa mendaftar sidang melalui {$tu} sambil melampirkan surat bebas pinjam alat dari {$p['fokus_lab']}.",
                    'tags' => [$t, 'sidang akhir', 'bebas lab'],
                ],
                [
                    'kategori_id' => $catWis,
                    'judul' => "Dokumen apa saja yang wajib dikumpulkan untuk pendaftaran {$p['fokus_wisuda']}?",
                    'jawaban' => "Lengkapi lembar pengesahan revisi akhir, transkrip sementara yang telah diperiksa Kaprodi, bukti kecukupan poin kemahasiswaan, sertifikat kemampuan bahasa Inggris/TOEFL UBAYA, serta unggahan artikel ke repositori untuk proses {$p['fokus_wisuda']}.",
                    'tags' => [$t, 'yudisium', 'wisuda'],
                ],
                [
                    'kategori_id' => $catWis,
                    'judul' => "Apakah nilai D diperbolehkan saat pengajuan yudisium lulusan {$u}?",
                    'jawaban' => "Batas maksimal mata kuliah bernilai D pada transkrip kelulusan {$u} mengikuti pedoman akademik prodi (umumnya tidak boleh pada mata kuliah inti keahlian/praktikum serta tidak melebihi persentase SKS yang diizinkan, dan wajib nol nilai E).",
                    'tags' => [$t, 'nilai d', 'pedoman yudisium'],
                ],

                // 3x Magang
                [
                    'kategori_id' => $catMag,
                    'judul' => "Bagaimana syarat mengambil mata kuliah magang/KP di {$u}?",
                    'jawaban' => "Mahasiswa {$u} dapat mengikuti {$p['fokus_magang']} setelah lulus minimal jumlah SKS semester 5/6 sesuai kurikulum prodi dan mendapat persetujuan dosen koordinator magang.",
                    'tags' => [$t, 'magang', 'syarat kp'],
                ],
                [
                    'kategori_id' => $catMag,
                    'judul' => "Bagaimana alur pengajuan surat pengantar untuk {$p['fokus_magang']}?",
                    'jawaban' => "Isi form pengajuan surat pengantar magang di {$tu} dengan melampirkan profil instansi tujuan, divisi yang dilamar, serta rencana periode pelaksanaan agar surat resmi bertanda tangan pimpinan fakultas diterbitkan dalam 2–3 hari kerja.",
                    'tags' => [$t, 'surat magang', 'instansi'],
                ],
                [
                    'kategori_id' => $catMag,
                    'judul' => "Apa kewajiban pelaporan dan penilaian setelah menyelesaikan magang di {$u}?",
                    'jawaban' => "Mahasiswa wajib menyerahkan logbook harian, formulir penilaian dari pembimbing lapangan instansi, dan laporan akhir kepada dosen pembimbing untuk dipresentasikan pada ujian/evaluasi magang {$u}.",
                    'tags' => [$t, 'laporan magang', 'logbook'],
                ],

                // 3x Beasiswa
                [
                    'kategori_id' => $catBea,
                    'judul' => "Apakah ada beasiswa internal atau potongan biaya khusus mahasiswa berprestasi di {$u}?",
                    'jawaban' => "Selain beasiswa universitas, {$u} secara berkala membuka kesempatan rekomendasi beasiswa mitra alumni dan industri serta asisten dosen/praktikum bagi mahasiswa {$s} dengan prestasi akademik dan integritas yang baik.",
                    'tags' => [$t, 'beasiswa fakultas', 'asisten lab'],
                ],
                [
                    'kategori_id' => $catBea,
                    'judul' => "Bagaimana cara meminta surat rekomendasi Dekan {$u} untuk mendaftar beasiswa luar kampus?",
                    'jawaban' => "Ajukan permohonan surat rekomendasi melalui {$tu} dengan membawa transkrip nilai terbaru, CV, dan poster/informasi resmi beasiswa yang dituju agar diverifikasi oleh Bagian Kemahasiswaan/Wakil Dekan.",
                    'tags' => [$t, 'surat rekomendasi', 'beasiswa'],
                ],
                [
                    'kategori_id' => $catBea,
                    'judul' => "Apakah mahasiswa penerima beasiswa di {$u} tetap wajib menjadi asisten atau mengikuti pembinaan?",
                    'jawaban' => "Ketentuan kontribusi mahasiswa penerima beasiswa (seperti pendampingan akademik, kegiatan {$p['fokus_kem']}, atau evaluasi semesteran) mengikuti perjanjian SK beasiswa masing-masing dan dipantau oleh tim kemahasiswaan {$u}.",
                    'tags' => [$t, 'kewajiban beasiswa', 'pembinaan'],
                ],
            ];
        }

        // Pastikan urutan konsisten untuk seluruh kode valid FakultasHelper::getAll() + umum
        $ordered = ['umum' => $data['umum']];
        foreach (array_keys(FakultasHelper::getAll()) as $kode) {
            $ordered[$kode] = $data[$kode];
        }

        return $ordered;
    }
}
