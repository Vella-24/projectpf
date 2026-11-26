@extends('layouts.superadmin')

@section('title', 'Tambah Pengguna - Super Admin ASK UBAYA')
@section('page_title', 'Tambah Pengguna')

@section('content')
    <div class="max-w-xl mx-auto">
        <!-- Back Link -->
        <div class="mb-5">
            <a href="{{ route('superadmin.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#741228] hover:text-[#5e0d1f] transition">
                &larr; Kembali ke Manajemen Pengguna
            </a>
        </div>

        <!-- Form Card -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8">
            <div class="mb-6">
                <h2 class="text-2xl font-extrabold text-gray-900 tracking-tight">Tambah Pengguna</h2>
                <p class="text-sm text-gray-500 mt-1">Masukkan informasi akun pengguna baru ke dalam sistem.</p>
            </div>

            <form action="{{ route('superadmin.users.store') }}" method="POST" class="space-y-4">
                @csrf

                <!-- Nama Lengkap -->
                <div>
                    <label for="name" class="block text-sm font-bold text-gray-800 mb-1.5">Nama Lengkap</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="Masukkan nama lengkap" required
                           class="w-full px-3.5 py-2.5 bg-gray-50/70 border border-gray-200 rounded-xl text-sm text-gray-800 placeholder-gray-400 focus:bg-white focus:outline-none focus:border-[#741228] focus:ring-2 focus:ring-[#741228]/15 transition">
                    @error('name')
                        <p class="text-xs text-rose-600 mt-1.5 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Email -->
                <div>
                    <label for="email" class="block text-sm font-bold text-gray-800 mb-1.5">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="nama@ubaya.ac.id" required
                           class="w-full px-3.5 py-2.5 bg-gray-50/70 border border-gray-200 rounded-xl text-sm text-gray-800 placeholder-gray-400 focus:bg-white focus:outline-none focus:border-[#741228] focus:ring-2 focus:ring-[#741228]/15 transition">
                    @error('email')
                        <p class="text-xs text-rose-600 mt-1.5 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Info Aktivasi Tanpa Password -->
                <div class="bg-amber-50/80 border border-amber-200 rounded-xl px-4 py-3 text-xs text-amber-900 leading-relaxed">
                    <span class="font-bold block mb-0.5">Aktivasi Mandiri oleh Pengguna</span>
                    Super Admin tidak perlu mengisi password. Akun akan disimpan dalam status <strong>Belum Aktif</strong>, dan tautan aktivasi sekali pakai (berlaku 24 jam) akan dikirim ke email pengguna atau ditampilkan sekali di layar jika server berjalan tanpa SMTP.
                </div>

                <!-- Role Pengguna -->
                <div>
                    <label for="role" class="block text-sm font-bold text-gray-800 mb-1.5">Role Pengguna</label>
                    <select name="role" id="role" required
                            class="w-full px-3.5 py-2.5 bg-gray-50/70 border border-gray-200 rounded-xl text-sm text-gray-800 focus:bg-white focus:outline-none focus:border-[#741228] focus:ring-2 focus:ring-[#741228]/15 transition cursor-pointer">
                        <option value="">-- Pilih Role --</option>
                        <option value="data_entry" {{ old('role') == 'data_entry' ? 'selected' : '' }}>Data Entry</option>
                        <option value="validator" {{ old('role') == 'validator' ? 'selected' : '' }}>Validator</option>
                        <option value="super_admin" {{ old('role') == 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                    </select>
                    @error('role')
                        <p class="text-xs text-rose-600 mt-1.5 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Unit Penempatan -->
                <div>
                    <label for="unit" class="block text-sm font-bold text-gray-800 mb-1.5">Unit Penempatan</label>
                    <select name="unit" id="unit" required
                            class="w-full px-3.5 py-2.5 bg-gray-50/70 border border-gray-200 rounded-xl text-sm text-gray-800 focus:bg-white focus:outline-none focus:border-[#741228] focus:ring-2 focus:ring-[#741228]/15 transition cursor-pointer">
                        <option value="umum" {{ old('unit', 'umum') == 'umum' ? 'selected' : '' }}>🏛️ Umum (Pusat UBAYA)</option>
                        @foreach($daftarFakultas as $kode => $nama)
                            <option value="{{ $kode }}" {{ old('unit') == $kode ? 'selected' : '' }}>🎓 {{ $nama }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-400 mt-1">Super Admin selalu ditempatkan di Unit Umum (otomatis).</p>
                    @error('unit') <p class="text-xs text-rose-600 mt-1.5 font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                    <a href="{{ route('superadmin.index') }}" class="px-5 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition">
                        Batal
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl font-bold text-sm bg-[#741228] hover:bg-[#5e0d1f] text-white shadow-sm transition cursor-pointer">
                        Simpan Pengguna
                    </button>
                </div>

            </form>

            <script>
            function syncUnitWithRole() {
                const role = document.getElementById('role').value;
                const unit = document.getElementById('unit');
                if (role === 'super_admin') { unit.value = 'umum'; unit.disabled = true; }
                else { unit.disabled = false; }
            }
            document.getElementById('role').addEventListener('change', syncUnitWithRole);
            syncUnitWithRole();
            </script>
        </div>
    </div>
@endsection
