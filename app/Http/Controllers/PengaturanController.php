<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PengaturanController extends Controller
{
    /**
     * Tampilkan halaman pengaturan akun & ganti password untuk semua role yang sedang login.
     */
    public function editPassword()
    {
        $user = User::findOrFail(session('user.id'));
        $layout = $this->resolveLayoutForRole((string) session('user.role'));

        return view('pengaturan.password', compact('user', 'layout'));
    }

    /**
     * Validasi password lama dan simpan password baru pengguna.
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed|different:current_password',
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal harus terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.different' => 'Password baru harus berbeda dengan password saat ini.',
        ]);

        $user = User::findOrFail(session('user.id'));

        if ($user->password === null || !Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => 'Password saat ini tidak sesuai.',
            ]);
        }

        $user->password = Hash::make($validated['password']);
        $user->save();

        // Regenerate session agar tetap aman dan sinkron dengan single-session lock
        $request->session()->regenerate();
        DB::table('users')
            ->where('id', $user->id)
            ->update([
                'session_id' => $request->session()->getId(),
            ]);

        return redirect()->route('pengaturan.password')
            ->with('sukses', 'Password berhasil diperbarui! Gunakan password baru Anda saat login berikutnya.');
    }

    protected function resolveLayoutForRole(string $role): string
    {
        return match ($role) {
            'super_admin' => 'layouts.superadmin',
            'validator' => 'layouts.validator',
            default => 'layouts.data-entry',
        };
    }
}
