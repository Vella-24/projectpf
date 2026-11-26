<?php

namespace App\Services;

use App\Mail\UserActivationMail;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ActivationLinkService
{
    public const TOKEN_VALID_HOURS = 24;

    /**
     * Hasilkan token aktivasi unik sekali pakai (24 jam), simpan hash-nya ke user,
     * dan kembalikan plain URL untuk dikirim atau ditampilkan sekali saja.
     */
    public function generateForUser(User $user, int $validHours = self::TOKEN_VALID_HOURS): array
    {
        $plainToken = Str::random(64);
        $expiresAt = now()->addHours($validHours);

        $user->activation_token = hash('sha256', $plainToken);
        $user->activation_token_expires_at = $expiresAt;
        $user->save();

        return [
            'url' => route('activation.show', ['token' => $plainToken]),
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Kirim link aktivasi ke email jika host terhubung ke layanan email yang valid.
     * Jika berjalan secara lokal tanpa SMTP atau pengiriman gagal, kembalikan status
     * fallback agar Super Admin dapat menampilkan one-time activation URL di layar.
     */
    public function deliverActivationLink(User $user, string $activationUrl, CarbonInterface $expiresAt): array
    {
        $defaultMailer = config('mail.default');

        if (!$this->isRealEmailMailerConfigured($defaultMailer)) {
            return [
                'sent' => false,
                'reason' => 'no_smtp',
            ];
        }

        $previousTimeout = config('mail.mailers.smtp.timeout');
        if ($defaultMailer === 'smtp' && $previousTimeout === null) {
            config(['mail.mailers.smtp.timeout' => 5]);
        }

        try {
            Mail::to($user->email)->send(new UserActivationMail($user, $activationUrl, $expiresAt));

            return [
                'sent' => true,
                'reason' => 'email_sent',
            ];
        } catch (\Throwable $e) {
            Log::warning('Pengiriman email aktivasi gagal, menggunakan fallback one-time URL.', [
                'user_id' => $user->id,
                'email' => $user->email,
                'mailer' => $defaultMailer,
                'error' => $e->getMessage(),
            ]);

            return [
                'sent' => false,
                'reason' => 'smtp_failed',
            ];
        } finally {
            if ($defaultMailer === 'smtp' && $previousTimeout === null) {
                config(['mail.mailers.smtp.timeout' => null]);
            }
        }
    }

    protected function isRealEmailMailerConfigured(?string $mailer): bool
    {
        if (!in_array($mailer, ['smtp', 'ses', 'postmark', 'resend', 'sendmail'], true)) {
            return false;
        }

        if ($mailer === 'smtp') {
            $host = trim((string) config('mail.mailers.smtp.host', ''));
            $url = trim((string) config('mail.mailers.smtp.url', ''));

            if ($host === '' && $url === '') {
                return false;
            }
        }

        return true;
    }
}
