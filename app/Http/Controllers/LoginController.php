<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function login()
    {
        if (session()->has('user')) {
            if ($redirect = self::redirectByRole((string) session('user.role'))) {
                return $redirect;
            }
        }

        return view('auth.login');
        // supaya kalau habis login, gak bisa kembali ke halaman login, jadi nya kalo buak tab baru langsung ke buka sesuai dengan role nya yang sedang login
    }

    public static function establishSession(Request $request, object $user): void
    {
        $request->session()->regenerate(true);

        DB::table('users')
            ->where('id', $user->id)
            ->update([
                'session_id' => $request->session()->getId(),
            ]);

        $request->session()->put('user', [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'unit' => $user->unit ?? 'umum',
        ]);
    }

    public static function redirectByRole(string $role)
    {
        return match ($role) {
            'validator' => redirect()->route('validator.index'),
            'super_admin' => redirect()->route('superadmin.laporan'),
            'data_entry' => redirect()->route('pertanyaan.index'),
            default => null,
        };
    }

    public function prosesLogin(Request $request)
    {
        $request->validate([
            'email' => 'required',
            'password' => 'required'
        ]);

        $user = DB::table('users')
            ->where('email', $request->email)
            ->first();

        if (!$user) {
            return back()->with('error', 'Email atau password salah!');
        }

        if ($user->status === User::STATUS_BELUM_AKTIF || $user->password === null) {
            return back()->with(
                'error',
                'Akun Anda belum diaktivasi. Silakan buka link aktivasi untuk mengatur password terlebih dahulu!'
            );
        }

        if (!Hash::check($request->password, $user->password)) {
            return back()->with('error', 'Email atau password salah!');
        }

        if (!in_array($user->role, [
            'data_entry',
            'validator',
            'super_admin'
        ])) {
            return back()->with('error', 'Role tidak valid!');
        }

        if ($user->status !== 'aktif') {
            return back()->with(
                'error',
                'Akun Anda sedang nonaktif. Silakan hubungi Super Admin!'
            );
        }

        // Jika user memilih paksa logout sesi lain, hapus session_id lama dulu
        if ($request->boolean('paksa_login')) {
            DB::table('users')
                ->where('id', $user->id)
                ->update(['session_id' => null]);
        }

        // Periksa dan simpan session agar satu akun hanya bisa login di satu browser    
        $berhasilLogin = DB::transaction(function () use ($request, $user) {

            $akun = DB::table('users')
                ->where('id', $user->id)
                ->lockForUpdate()
                ->first();

            if (
                $akun->session_id !== null &&
                $akun->session_id !== ''
            ) {
                return false;
            }

            self::establishSession($request, $user);

            return true;
        });

        if (!$berhasilLogin) {
            return back()
                ->with('error', 'Akun ini terdeteksi sudah login di perangkat lain.')
                ->with('show_paksa_login', true)
                ->with('email_terkunci', $request->email)
                ->withInput($request->only('email'));
        }

        if ($redirect = self::redirectByRole((string) $user->role)) {
            return $redirect;
        }
    }

    public function logout(Request $request)
    {
        // Ambil ID pengguna dan session browser saat ini
        $userId = $request->session()->get('user.id');
        $sessionId = $request->session()->getId();

        // Kosongkan session_id hanya jika cocok dengan browser ini
        if ($userId) {
            DB::table('users')
                ->where('id', $userId)
                ->where('session_id', $sessionId)
                ->update([
                    'session_id' => null
                ]);
        }

        // Hapus session login
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
