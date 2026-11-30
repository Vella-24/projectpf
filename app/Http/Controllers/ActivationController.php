<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ActivationController extends Controller
{
    /**
     * Tampilkan halaman aktivasi akun & atur password dari token sekali pakai.
     */
    public function show(string $token)
    {
        [$state, $user] = $this->resolveTokenState($token);

        return view('auth.activate', [
            'state' => $state,
            'user' => $user,
            'token' => $token,
        ]);
    }

    /**
     * Proses aktivasi akun dan penyimpanan password yang diatur sendiri oleh user.
     */
    public function activate(Request $request, string $token)
    {
        $validated = $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal harus terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        if (strlen($token) < 32) {
            return redirect()->route('activation.show', ['token' => $token]);
        }

        $hashedToken = hash('sha256', $token);
        $previousUserId = $request->session()->get('user.id');
        $previousSessionId = $request->session()->getId();

        $activatedUser = DB::transaction(function () use ($hashedToken, $validated, $previousUserId, $previousSessionId) {
            $user = User::where('activation_token', $hashedToken)
                ->lockForUpdate()
                ->first();

            if (!$user || !$user->isBelumAktif()) {
                return null;
            }

            if (!$user->activation_token_expires_at || now()->gt($user->activation_token_expires_at)) {
                return null;
            }

            // Jika sebelumnya ada akun lain yang login di browser ini, bersihkan session_id lamanya
            if ($previousUserId && (int) $previousUserId !== (int) $user->id) {
                DB::table('users')
                    ->where('id', $previousUserId)
                    ->where('session_id', $previousSessionId)
                    ->update(['session_id' => null]);
            }

            $user->password = Hash::make($validated['password']);
            $user->status = User::STATUS_AKTIF;
            $user->email_verified_at = $user->email_verified_at ?? now();
            $user->activation_token = null;
            $user->activation_token_expires_at = null;
            $user->save();

            return $user;
        });

        if (!$activatedUser) {
            return redirect()->route('activation.show', ['token' => $token]);
        }

        LoginController::establishSession($request, $activatedUser);

        if ($redirect = LoginController::redirectByRole((string) $activatedUser->role)) {
            return $redirect->with(
                'sukses',
                'Akun Anda berhasil diaktivasi dan Anda telah masuk ke sistem.'
            );
        }

        return redirect('/login')->with(
            'sukses',
            'Akun Anda berhasil diaktivasi! Silakan login menggunakan email dan password baru Anda.'
        );
    }

    /**
     * Tentukan status token aktivasi: 'valid', 'expired', atau 'invalid'.
     */
    protected function resolveTokenState(string $token): array
    {
        if (strlen($token) < 32) {
            return ['invalid', null];
        }

        $user = User::where('activation_token', hash('sha256', $token))->first();

        if (!$user || !$user->isBelumAktif()) {
            return ['invalid', null];
        }

        if (!$user->activation_token_expires_at || now()->gt($user->activation_token_expires_at)) {
            return ['expired', $user];
        }

        return ['valid', $user];
    }
}
