<?php

namespace App\Services;

use App\Helpers\FakultasHelper;
use App\Models\KmsKunjungan;
use App\Models\Pertanyaan;
use App\Models\PertanyaanFeedback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class KmsTelemetryService
{
    private const SESSION_IDLE_TIMEOUT_SECONDS = 120;
    private const SESSION_TOKEN_KEY = 'kms_telemetry.session_token';
    private const LAST_ACTIVITY_KEY = 'kms_telemetry.last_activity_at';

    public function resolveSessionToken(Request $request): string
    {
        if ($request->hasSession()) {
            $session = $request->session();
            $now = now()->timestamp;
            $sessionToken = $session->get(self::SESSION_TOKEN_KEY);
            $lastActivityAt = $session->get(self::LAST_ACTIVITY_KEY);

            if (
                !is_string($sessionToken)
                || $sessionToken === ''
                || !is_numeric($lastActivityAt)
                || $now - (int) $lastActivityAt >= self::SESSION_IDLE_TIMEOUT_SECONDS
            ) {
                $sessionToken = (string) Str::uuid();
            }

            $session->put(self::SESSION_TOKEN_KEY, $sessionToken);
            $session->put(self::LAST_ACTIVITY_KEY, $now);

            return $sessionToken;
        }

        return sha1((string) $request->ip() . '|' . (string) $request->userAgent());
    }

    /**
     * Memperbarui token sesi anonim tanpa menambah hitungan kunjungan.
     */
    public function resetSessionToken(Request $request): string
    {
        $newToken = (string) Str::uuid();

        if ($request->hasSession()) {
            $request->session()->put(self::SESSION_TOKEN_KEY, $newToken);
            $request->session()->put(self::LAST_ACTIVITY_KEY, now()->timestamp);
        }

        return $newToken;
    }

    public function extractValidNrp(?string $rawNrp): ?string
    {
        $clean = preg_replace('/\D/', '', (string) $rawNrp);

        return strlen($clean) === 9 ? $clean : null;
    }

    /**
     * Menyimpan satu catatan per NRP atau sesi anonim, memperbaruinya pada aktivitas berikutnya.
     *
     * @param array{
     *     nrp?: ?string,
     *     unit_tujuan?: ?string,
     *     kategori_id?: ?int,
     *     pertanyaan_id?: ?int,
     *     kata_kunci?: ?string,
     *     kanal?: string
     * } $context
     */
    public function catatKunjungan(Request $request, array $context = []): void
    {
        if (!Schema::hasTable('kms_kunjungans')) {
            return;
        }

        $sessionToken = $this->resolveSessionToken($request);
        $validNrp = $this->extractValidNrp($context['nrp'] ?? $request->get('nrp'));
        $fakultasAsal = $validNrp ? FakultasHelper::getKodeFromNrp($validNrp) : null;

        // Jalur A: Saat mahasiswa memasukkan NRP, pastikan memakai sesi baru agar catatan
        // pengunjung Non-NRP sebelumnya pada browser/komputer yang sama tidak tertimpa.
        if ($validNrp !== null) {
            $hasExistingAnonInSession = KmsKunjungan::whereNull('nrp')
                ->where('session_token', $sessionToken)
                ->exists();

            if ($request->boolean('nrp_entered') || $hasExistingAnonInSession) {
                $sessionToken = $this->resetSessionToken($request);
            }
        }

        $kataKunci = isset($context['kata_kunci']) ? trim((string) $context['kata_kunci']) : '';
        $kataKunci = $kataKunci !== '' ? mb_substr($kataKunci, 0, 255, 'UTF-8') : null;

        $kategoriId = !empty($context['kategori_id']) ? (int) $context['kategori_id'] : null;
        $pertanyaanId = !empty($context['pertanyaan_id']) ? (int) $context['pertanyaan_id'] : null;
        $unitTujuan = $context['unit_tujuan'] ?? null;
        $kanal = (string) ($context['kanal'] ?? 'beranda');

        $payload = [
            'session_token' => $sessionToken,
            'nrp' => $validNrp,
            'fakultas_asal' => $fakultasAsal,
            'unit_tujuan' => $unitTujuan,
            'kategori_id' => $kategoriId,
            'pertanyaan_id' => $pertanyaanId,
            'kata_kunci' => $kataKunci,
            'kanal' => $kanal,
        ];

        $identity = $validNrp !== null
            ? ['nrp' => $validNrp]
            : ['nrp' => null, 'session_token' => $sessionToken];

        KmsKunjungan::updateOrCreate($identity, $payload);
    }

    /**
     * Menyimpan klik feedback "Apakah membantu?" (Ya / Tidak Membantu).
     */
    public function catatFeedback(
        Request $request,
        Pertanyaan $pertanyaan,
        bool $membantu,
        ?string $rawNrp = null
    ): ?PertanyaanFeedback {
        if (!Schema::hasTable('pertanyaan_feedbacks')) {
            return null;
        }

        $sessionToken = $this->resolveSessionToken($request);
        $validNrp = $this->extractValidNrp($rawNrp ?? $request->input('nrp'));
        $fakultasAsal = $validNrp ? FakultasHelper::getKodeFromNrp($validNrp) : null;

        return PertanyaanFeedback::updateOrCreate(
            [
                'session_token' => $sessionToken,
                'nrp' => $validNrp,
                'pertanyaan_id' => $pertanyaan->id,
            ],
            [
                'kategori_id' => $pertanyaan->kategori_id,
                'unit_faq' => $pertanyaan->fakultas ?: 'umum',
                'fakultas_asal' => $fakultasAsal,
                'membantu' => $membantu,
            ]
        );
    }
}
