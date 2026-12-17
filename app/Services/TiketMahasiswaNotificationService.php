<?php

namespace App\Services;

use App\Mail\JawabanPertanyaanMahasiswaMail;
use App\Models\Pertanyaan;
use App\Models\PertanyaanLanjutan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class TiketMahasiswaNotificationService
{
    /**
     * Menandai tiket pertanyaan mahasiswa (jalur faq_baru) menjadi DIJAWAB saat FAQ baru disetujui Validator.
     *
     * @return Collection<int, array{tiket: PertanyaanLanjutan, faq: Pertanyaan, jenis: string}>
     */
    public function selesaikanTiketUntukFaqBaru(Pertanyaan $faq): Collection
    {
        $tiketMenunggu = PertanyaanLanjutan::where('faq_baru_id', $faq->id)
            ->where('status', PertanyaanLanjutan::SEDANG_DITANGANI)
            ->lockForUpdate()
            ->get();

        if ($tiketMenunggu->isEmpty()) {
            return collect();
        }

        PertanyaanLanjutan::whereIn('id', $tiketMenunggu->pluck('id'))
            ->update([
                'status' => PertanyaanLanjutan::DIJAWAB,
                'jenis_tindak_lanjut' => 'faq_baru',
                'jawaban' => $faq->isi_jawaban,
                'updated_at' => now(),
            ]);

        return $tiketMenunggu->map(function (PertanyaanLanjutan $tiket) use ($faq) {
            $tiket->status = PertanyaanLanjutan::DIJAWAB;
            $tiket->jenis_tindak_lanjut = 'faq_baru';
            $tiket->jawaban = $faq->isi_jawaban;

            return [
                'tiket' => $tiket,
                'faq' => $faq,
                'jenis' => 'faq_baru',
            ];
        });
    }

    /**
     * Menandai tiket pertanyaan mahasiswa (jalur perbarui_faq_asal) menjadi DIJAWAB saat pembaruan disetujui Validator.
     *
     * @return Collection<int, array{tiket: PertanyaanLanjutan, faq: Pertanyaan, jenis: string}>
     */
    public function selesaikanTiketUntukPerbaruiFaqAsal(Pertanyaan $faq): Collection
    {
        $tiketMenunggu = PertanyaanLanjutan::where('pertanyaan_id', $faq->id)
            ->where('jenis_tindak_lanjut', 'perbarui_faq_asal')
            ->where('status', PertanyaanLanjutan::SEDANG_DITANGANI)
            ->lockForUpdate()
            ->get();

        if ($tiketMenunggu->isEmpty()) {
            return collect();
        }

        PertanyaanLanjutan::whereIn('id', $tiketMenunggu->pluck('id'))
            ->update([
                'status' => PertanyaanLanjutan::DIJAWAB,
                'jawaban' => $faq->isi_jawaban,
                'updated_at' => now(),
            ]);

        return $tiketMenunggu->map(function (PertanyaanLanjutan $tiket) use ($faq) {
            $tiket->status = PertanyaanLanjutan::DIJAWAB;
            $tiket->jawaban = $faq->isi_jawaban;

            return [
                'tiket' => $tiket,
                'faq' => $faq,
                'jenis' => 'perbarui_faq_asal',
            ];
        });
    }

    /**
     * Menandai seluruh tiket (jalur faq_baru) yang terhubung ke kumpulan FAQ hasil persetujuan massal Validator.
     *
     * @param  Collection<int, Pertanyaan>  $approvedFaqs
     * @return Collection<int, array{tiket: PertanyaanLanjutan, faq: Pertanyaan, jenis: string}>
     */
    public function selesaikanTiketUntukBulkFaqBaru(Collection $approvedFaqs): Collection
    {
        if ($approvedFaqs->isEmpty()) {
            return collect();
        }

        $faqById = $approvedFaqs->keyBy('id');

        $tiketMenunggu = PertanyaanLanjutan::whereIn('faq_baru_id', $faqById->keys())
            ->where('status', PertanyaanLanjutan::SEDANG_DITANGANI)
            ->lockForUpdate()
            ->get();

        if ($tiketMenunggu->isEmpty()) {
            return collect();
        }

        $items = collect();

        foreach ($tiketMenunggu as $tiket) {
            $faq = $faqById->get($tiket->faq_baru_id);
            if (!$faq) {
                continue;
            }

            $tiket->update([
                'status' => PertanyaanLanjutan::DIJAWAB,
                'jenis_tindak_lanjut' => 'faq_baru',
                'jawaban' => $faq->isi_jawaban,
            ]);

            $items->push([
                'tiket' => $tiket,
                'faq' => $faq,
                'jenis' => 'faq_baru',
            ]);
        }

        return $items;
    }

    /**
     * Mengirim email jawaban resmi otomatis ke mahasiswa (dipanggil SETELAH transaksi DB commit).
     *
     * @param  Collection<int, array{tiket: PertanyaanLanjutan, faq: Pertanyaan, jenis: string}>  $items
     * @return array{sent: int, failed: int, skipped: int}
     */
    public function kirimEmailJawabanMahasiswa(Collection $items): array
    {
        $sent = 0;
        $failed = 0;
        $skipped = 0;

        if ($items->isEmpty()) {
            return compact('sent', 'failed', 'skipped');
        }

        $defaultMailer = config('mail.default');
        $previousTimeout = config('mail.mailers.smtp.timeout');
        if ($defaultMailer === 'smtp' && $previousTimeout === null) {
            config(['mail.mailers.smtp.timeout' => 5]);
        }

        try {
            foreach ($items as $item) {
                /** @var PertanyaanLanjutan $tiket */
                $tiket = $item['tiket'];
                /** @var Pertanyaan $faq */
                $faq = $item['faq'];
                $jenis = (string) ($item['jenis'] ?? 'faq_baru');
                $email = trim((string) $tiket->email_mahasiswa);

                if ($email === '') {
                    $skipped++;
                    continue;
                }

                try {
                    Mail::to($email)->send(new JawabanPertanyaanMahasiswaMail($tiket, $faq, $jenis));
                    $sent++;
                } catch (\Throwable $e) {
                    $failed++;
                    Log::warning('Pengiriman email jawaban resmi ke mahasiswa gagal.', [
                        'tiket_id' => $tiket->id,
                        'faq_id' => $faq->id,
                        'email' => $email,
                        'jenis' => $jenis,
                        'mailer' => $defaultMailer,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        } finally {
            if ($defaultMailer === 'smtp' && $previousTimeout === null) {
                config(['mail.mailers.smtp.timeout' => null]);
            }
        }

        return compact('sent', 'failed', 'skipped');
    }

    /**
     * Menyusun ringkasan pesan flash bagi Validator setelah pengiriman email otomatis selesai.
     *
     * @param  array{sent: int, failed: int, skipped: int}  $result
     * @return array{sukses_suffix: string, warning: string|null}
     */
    public function formatFlashFeedback(array $result): array
    {
        $sent = (int) ($result['sent'] ?? 0);
        $failed = (int) ($result['failed'] ?? 0);

        $suffix = $sent > 0
            ? " Email jawaban resmi telah dikirim otomatis ke {$sent} mahasiswa dan tiket terkait ditandai Sudah Dijawab."
            : '';

        $warning = $failed > 0
            ? "Perhatian: {$failed} email notifikasi jawaban ke mahasiswa gagal dikirim. Periksa konfigurasi SMTP / log server; status FAQ tayang dan tiket Sudah Dijawab tetap tersimpan."
            : null;

        return [
            'sukses_suffix' => $suffix,
            'warning' => $warning,
        ];
    }
}
