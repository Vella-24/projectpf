@extends($layout)

@section('title', 'Pengaturan Akun - ASK UBAYA')
@section('page_title', 'Pengaturan')

@section('content')
    <div class="max-w-xl mx-auto pt-2">
        <!-- Flash Success -->
        @if(session('sukses'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3.5 rounded-2xl text-xs sm:text-sm flex items-center gap-2.5 shadow-2xs mb-6">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span class="font-semibold">{{ session('sukses') }}</span>
            </div>
        @endif

        <!-- Card Ganti Password -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8">
            <div class="mb-6">
                <h2 class="text-2xl font-extrabold text-gray-900 tracking-tight">Ganti Password</h2>
                <p class="text-sm text-gray-500 mt-1">
                    Perbarui password akun Anda untuk keamanan akses portal ASK UBAYA.
                </p>
            </div>

            <!-- Ringkasan Info Akun -->
            <div class="bg-gray-50/80 border border-gray-200/80 rounded-xl px-4 py-3 mb-6 text-xs text-gray-600 space-y-1">
                <div><span class="font-bold text-gray-800">Nama:</span> {{ $user->name }}</div>
                <div><span class="font-bold text-gray-800">Email:</span> {{ $user->email }}</div>
                <div>
                    <span class="font-bold text-gray-800">Role &amp; Unit:</span>
                    {{ ucwords(str_replace('_', ' ', $user->role)) }} &bull; {{ $user->nama_unit }}
                </div>
            </div>

            <form action="{{ route('pengaturan.password.update') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <!-- Password Saat Ini -->
                <div>
                    <label for="current_password" class="block text-sm font-bold text-gray-800 mb-1.5">Password Saat Ini</label>
                    <div class="relative">
                        <input type="password" name="current_password" id="current_password"
                               placeholder="Masukkan password saat ini" required
                               class="w-full px-3.5 py-2.5 pr-11 bg-gray-50/70 border border-gray-200 rounded-xl text-sm text-gray-800 placeholder-gray-400 focus:bg-white focus:outline-none focus:border-[#741228] focus:ring-2 focus:ring-[#741228]/15 transition">
                        <button type="button" onclick="togglePasswordVisibility('current_password', this)"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer text-xs font-semibold">
                            Lihat
                        </button>
                    </div>
                    @error('current_password')
                        <p class="text-xs text-rose-600 mt-1.5 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Password Baru -->
                <div>
                    <label for="password" class="block text-sm font-bold text-gray-800 mb-1.5">Password Baru</label>
                    <div class="relative">
                        <input type="password" name="password" id="password"
                               placeholder="Minimal 8 karakter" required
                               class="w-full px-3.5 py-2.5 pr-11 bg-gray-50/70 border border-gray-200 rounded-xl text-sm text-gray-800 placeholder-gray-400 focus:bg-white focus:outline-none focus:border-[#741228] focus:ring-2 focus:ring-[#741228]/15 transition">
                        <button type="button" onclick="togglePasswordVisibility('password', this)"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer text-xs font-semibold">
                            Lihat
                        </button>
                    </div>
                    <p class="text-xs text-gray-400 mt-1">Minimal 8 karakter dan berbeda dari password saat ini.</p>
                    @error('password')
                        <p class="text-xs text-rose-600 mt-1.5 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Konfirmasi Password Baru -->
                <div>
                    <label for="password_confirmation" class="block text-sm font-bold text-gray-800 mb-1.5">Konfirmasi Password Baru</label>
                    <div class="relative">
                        <input type="password" name="password_confirmation" id="password_confirmation"
                               placeholder="Ulangi password baru" required
                               class="w-full px-3.5 py-2.5 pr-11 bg-gray-50/70 border border-gray-200 rounded-xl text-sm text-gray-800 placeholder-gray-400 focus:bg-white focus:outline-none focus:border-[#741228] focus:ring-2 focus:ring-[#741228]/15 transition">
                        <button type="button" onclick="togglePasswordVisibility('password_confirmation', this)"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer text-xs font-semibold">
                            Lihat
                        </button>
                    </div>
                </div>

                <!-- Submit -->
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl font-bold text-sm bg-[#741228] hover:bg-[#5e0d1f] text-white shadow-sm transition cursor-pointer">
                        Simpan Password Baru
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        if (input.type === 'password') {
            input.type = 'text';
            btn.textContent = 'Tutup';
        } else {
            input.type = 'password';
            btn.textContent = 'Lihat';
        }
    }
</script>
@endsection
