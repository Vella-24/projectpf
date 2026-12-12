<?php

namespace Database\Seeders;

use App\Helpers\FakultasHelper;
use App\Models\Kategori;
use App\Models\KmsKunjungan;
use App\Models\Pertanyaan;
use App\Models\PertanyaanFeedback;
use App\Models\PertanyaanLanjutan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoAnalyticsSeeder extends Seeder
{
    /**
     * Mengisi data contoh analitik (kunjungan, feedback, dan riwayat pertanyaan)
     * agar Dashboard Akademik & Laporan langsung terisi secara realistis.
     */
    public function run(): void
    {
        $faqs = Pertanyaan::where('status', Pertanyaan::DISETUJUI)->get();
        if ($faqs->isEmpty()) {
            return;
        }

        $nrpSamples = [
            '16' => [['160422015', 'Andi Pratama'], ['160423042', 'Budi Santoso'], ['160722011', 'Clara Wijaya']],
            '13' => [['130223041', 'Dina Kusuma'], ['130122088', 'Eko Saputra']],
            '11' => [['110122008', 'Farah Nabila'], ['110123019', 'Gita Permata']],
            '12' => [['120123019', 'Hendra Gunawan'], ['120122055', 'Intan Sari']],
            '15' => [['150321007', 'Joko Prasetyo']],
            '14' => [['140223004', 'Kartika Dewi']],
            '17' => [['170122016', 'Lukas Hartono']],
            '18' => [['180323022', 'Maya Putri']],
            '19' => [['190122030', 'Nadia Rahman']],
        ];

        $keywords = [
            'krs terlambat',
            'syarat wisuda',
            'cicilan uks',
            'surat pengantar magang',
            'beasiswa prestasi',
            'ujian susulan',
            'cuti akademik',
            'poin skkm',
        ];

        DB::transaction(function () use ($faqs, $nrpSamples, $keywords) {
            KmsKunjungan::query()->delete();
            PertanyaanFeedback::query()->delete();
            PertanyaanLanjutan::query()->delete();

            $now = now();
            $faqsByUnit = $faqs->groupBy(fn ($f) => $f->fakultas ?: 'umum');

            // 1. Kunjungan & Pencarian Mahasiswa (sebaran lintas fakultas dalam 25 hari terakhir)
            $sessionCounter = 1;
            foreach ($nrpSamples as $facKode => $students) {
                $facFaqs = $faqsByUnit->get($facKode, collect());
                $umumFaqs = $faqsByUnit->get('umum', collect());

                foreach ($students as [$nrp, $nama]) {
                    $sess = 'demo-sess-' . $sessionCounter++;
                    $dayOffset = ($sessionCounter * 2) % 24;

                    // Pencarian kata kunci
                    $kw = $keywords[$sessionCounter % count($keywords)];
                    $targetFaq = ($sessionCounter % 2 === 0 && $umumFaqs->isNotEmpty())
                        ? $umumFaqs->first()
                        : ($facFaqs->first() ?? $faqs->first());

                    KmsKunjungan::create([
                        'session_token' => $sess,
                        'nrp' => $nrp,
                        'fakultas_asal' => $facKode,
                        'unit_tujuan' => $targetFaq?->fakultas ?: $facKode,
                        'kategori_id' => $targetFaq?->kategori_id,
                        'pertanyaan_id' => $targetFaq?->id,
                        'kata_kunci' => $kw,
                        'kanal' => 'pencarian',
                        'created_at' => $now->copy()->subDays($dayOffset),
                        'updated_at' => $now->copy()->subDays($dayOffset),
                    ]);

                    // Kunjungan beranda / kategori tambahan untuk Fakultas Teknik & FBE agar terlihat grafik dominan
                    if (in_array($facKode, ['16', '13', '11', '12'], true)) {
                        $extraFaq = $facFaqs->skip(1)->first() ?? $umumFaqs->skip(1)->first() ?? $faqs->first();
                        KmsKunjungan::create([
                            'session_token' => $sess . '-b',
                            'nrp' => $nrp,
                            'fakultas_asal' => $facKode,
                            'unit_tujuan' => $extraFaq?->fakultas ?: 'umum',
                            'kategori_id' => $extraFaq?->kategori_id,
                            'pertanyaan_id' => $extraFaq?->id,
                            'kata_kunci' => $keywords[($sessionCounter + 3) % count($keywords)],
                            'kanal' => 'detail_faq',
                            'created_at' => $now->copy()->subDays(max(0, $dayOffset - 1)),
                            'updated_at' => $now->copy()->subDays(max(0, $dayOffset - 1)),
                        ]);
                    }
                }
            }

            // Tambahan beberapa kunjungan anonim (tanpa NRP)
            foreach ($faqs->take(6) as $idx => $faq) {
                KmsKunjungan::create([
                    'session_token' => 'anon-sess-' . ($idx + 1),
                    'nrp' => null,
                    'fakultas_asal' => null,
                    'unit_tujuan' => $faq->fakultas ?: 'umum',
                    'kategori_id' => $faq->kategori_id,
                    'pertanyaan_id' => $faq->id,
                    'kata_kunci' => $keywords[$idx % count($keywords)],
                    'kanal' => 'pencarian',
                    'created_at' => $now->copy()->subDays($idx + 1),
                    'updated_at' => $now->copy()->subDays($idx + 1),
                ]);
            }

            // 2. Feedback "Apakah membantu?" (Ya vs Tidak Membantu) lintas kategori & unit
            $kategoris = Kategori::orderBy('id')->get();
            foreach ($kategoris as $kIdx => $kat) {
                $katFaqs = $faqs->where('kategori_id', $kat->id)->values();
                if ($katFaqs->isEmpty()) {
                    continue;
                }

                // Simulasikan kategori Keuangan / Magang punya lebih banyak klik "Tidak Membantu" sebagai bahan evaluasi
                $yaTotal = 6 + ($kIdx % 4) * 2;
                $tidakTotal = in_array($kat->nama_kategori, ['Keuangan & UKS/UPP', 'Magang'], true) ? 4 : 1;

                for ($i = 0; $i < $yaTotal; $i++) {
                    $faq = $katFaqs[$i % $katFaqs->count()];
                    $facKeys = array_keys($nrpSamples);
                    $asal = $facKeys[($i + $kIdx) % count($facKeys)];
                    [$nrp] = $nrpSamples[$asal][0];

                    PertanyaanFeedback::create([
                        'pertanyaan_id' => $faq->id,
                        'kategori_id' => $kat->id,
                        'unit_faq' => $faq->fakultas ?: 'umum',
                        'nrp' => $nrp,
                        'fakultas_asal' => $asal,
                        'membantu' => true,
                        'session_token' => "fb-ya-{$kIdx}-{$i}",
                        'created_at' => $now->copy()->subDays(($i + $kIdx) % 20),
                        'updated_at' => $now->copy()->subDays(($i + $kIdx) % 20),
                    ]);
                }

                for ($j = 0; $j < $tidakTotal; $j++) {
                    $faq = $katFaqs[$j % min(2, $katFaqs->count())];
                    $facKeys = array_keys($nrpSamples);
                    $asal = $facKeys[($j + 2) % count($facKeys)];
                    [$nrp] = $nrpSamples[$asal][0];

                    PertanyaanFeedback::create([
                        'pertanyaan_id' => $faq->id,
                        'kategori_id' => $kat->id,
                        'unit_faq' => $faq->fakultas ?: 'umum',
                        'nrp' => $nrp,
                        'fakultas_asal' => $asal,
                        'membantu' => false,
                        'session_token' => "fb-tidak-{$kIdx}-{$j}",
                        'created_at' => $now->copy()->subDays(($j + 1) % 15),
                        'updated_at' => $now->copy()->subDays(($j + 1) % 15),
                    ]);
                }
            }

            // 3. Riwayat & Log Pertanyaan Diajukan Mahasiswa (Lintas Unit, Top Penanya, Status Lengkap)
            $ticketTemplates = [
                ['160422015', 'Andi Pratama', '16', 'ajukan_fakultas', null, 'Bagaimana prosedur perpanjangan batas waktu pengumpulan proposal TA di FT?', PertanyaanLanjutan::DIJAWAB, 'faq_baru', 2],
                ['160422015', 'Andi Pratama', 'umum', 'ajukan_umum', null, 'Apakah pembayaran cicilan UKS bisa dilakukan setelah lewat tanggal jatuh tempo 1 hari?', PertanyaanLanjutan::DIJAWAB, 'email', 4],
                ['160422015', 'Andi Pratama', '16', 'lanjutan_faq', '16', 'Jika surat izin sakit baru keluar H+3 setelah UAS, apakah masih bisa diproses ujian susulan FT?', PertanyaanLanjutan::SEDANG_DITANGANI, null, 1],
                ['130223041', 'Dina Kusuma', 'umum', 'ajukan_umum', null, 'Bagaimana cara mencetak ulang KTM jika kartu terkelupas dan chip tidak terbaca?', PertanyaanLanjutan::DIJAWAB, 'perbarui_faq_asal', 5],
                ['130223041', 'Dina Kusuma', '13', 'ajukan_fakultas', null, 'Apakah nilai magang MSIB di luar prodi FBE otomatis dikonversi 20 SKS?', PertanyaanLanjutan::BARU, null, 2],
                ['110122008', 'Farah Nabila', '11', 'lanjutan_faq', '11', 'Kapan jadwal pembagian kelompok PKL Apotek semester genap Fakultas Farmasi?', PertanyaanLanjutan::DIJAWAB, 'email', 6],
                ['120123019', 'Hendra Gunawan', '12', 'ajukan_fakultas', null, 'Bagaimana prosedur pendaftaran delegasi lomba Peradilan Semu tingkat nasional di FH?', PertanyaanLanjutan::DIJAWAB, 'faq_baru', 3],
                ['120123019', 'Hendra Gunawan', 'umum', 'lanjutan_faq', 'umum', 'Apakah poin SKKM lomba eksternal tetap wajib diunggah ke sistem DPK?', PertanyaanLanjutan::DITUTUP, 'ditutup', 8],
                ['160423042', 'Budi Santoso', 'umum', 'ajukan_umum', null, 'Berapa minimal IPK untuk mempertahankan beasiswa prestasi UBAYA semester depan?', PertanyaanLanjutan::BARU, null, 0],
                ['150321007', 'Joko Prasetyo', '15', 'ajukan_fakultas', null, 'Bagaimana mekanisme peminjaman ruang observasi lab psikodiagnostik untuk skripsi?', PertanyaanLanjutan::DIJAWAB, 'email', 7],
                ['190122030', 'Nadia Rahman', '19', 'lanjutan_faq', '19', 'Apakah pengajuan ethical clearance skripsi FK bisa dilakukan sebelum seminar proposal?', PertanyaanLanjutan::SEDANG_DITANGANI, null, 1],
                ['180323022', 'Maya Putri', 'umum', 'ajukan_umum', null, 'Apakah alumni bisa mengajukan legalisir transkrip nilai secara online tanpa datang ke kampus?', PertanyaanLanjutan::DIJAWAB, 'faq_baru', 9],
            ];

            foreach ($ticketTemplates as [$nrp, $nama, $targetUnit, $kanal, $faqUnit, $isi, $status, $tindak, $daysAgo]) {
                $faqPool = $faqUnit ? $faqsByUnit->get($faqUnit, $faqs) : $faqsByUnit->get($targetUnit, $faqs);
                $linkedFaq = $kanal === 'lanjutan_faq' ? ($faqPool->first() ?? $faqs->first()) : null;
                $catFallback = $linkedFaq?->kategori_id ?? $kategoris->first()?->id;

                PertanyaanLanjutan::create([
                    'pertanyaan_id' => $linkedFaq?->id,
                    'kategori_id' => $catFallback,
                    'nama_mahasiswa' => $nama,
                    'email_mahasiswa' => "s{$nrp}@student.ubaya.ac.id",
                    'nrp' => $nrp,
                    'fakultas' => $targetUnit,
                    'kanal' => $kanal,
                    'isi_pertanyaan' => $isi,
                    'status' => $status,
                    'jenis_tindak_lanjut' => $tindak,
                    'catatan_penutupan' => $status === PertanyaanLanjutan::DITUTUP ? 'Sudah terjawab di FAQ universitas.' : null,
                    'created_at' => $now->copy()->subDays($daysAgo),
                    'updated_at' => $now->copy()->subDays($daysAgo),
                ]);
            }
        });
    }
}
