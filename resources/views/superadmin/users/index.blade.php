@extends('layouts.superadmin')

@section('title', 'Manajemen Pengguna - Super Admin ASK UBAYA')
@section('page_title', 'Manajemen Pengguna')

@section('content')
    <!-- Page Header & Tambah Data Button -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">Manajemen Pengguna</h2>
            <p class="text-sm text-gray-500 mt-1">
                Kelola data manajemen pengguna dengan cepat dan terstruktur.
            </p>
        </div>
        <div>
            <!-- Tombol Tambah Data -->
            <a href="{{ route('superadmin.users.create') }}" 
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-bold text-sm bg-[#741228] hover:bg-[#5e0d1f] text-white shadow-sm transition">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Data</span>
            </a>
        </div>
    </div>

    <!-- Flash Messages -->
    @if(session('sukses'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3.5 rounded-2xl text-xs sm:text-sm flex items-center gap-2.5 shadow-2xs mb-6">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span class="font-semibold">{{ session('sukses') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3.5 rounded-2xl text-xs sm:text-sm flex items-center gap-2.5 shadow-2xs mb-6">
            <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="9" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01" />
            </svg>
            <span class="font-semibold">{{ session('error') }}</span>
        </div>
    @endif

    @if(session('one_time_activation'))
        @php $ota = session('one_time_activation'); @endphp
        <div class="bg-amber-50 border border-amber-300 text-amber-950 px-5 py-4 rounded-2xl shadow-sm mb-6">
            <div class="flex items-start gap-3">
                <svg class="w-6 h-6 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                </svg>
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2 mb-1">
                        <h3 class="text-sm font-extrabold text-amber-950">Link Aktivasi Sekali Pakai (Hanya Ditampilkan Sekali)</h3>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-200/80 text-amber-900">Berlaku 24 Jam</span>
                    </div>
                    <p class="text-xs text-amber-900/90 leading-relaxed mb-3">
                        @if(($ota['reason'] ?? '') === 'smtp_failed')
                            Pengiriman email ke <strong>{{ $ota['user_email'] }}</strong> gagal (SMTP tidak dapat dijangkau).
                        @else
                            Server berjalan secara lokal tanpa layanan SMTP aktif.
                        @endif
                        Salin tautan di bawah ini sekarang dan serahkan kepada <strong>{{ $ota['user_name'] }}</strong> ({{ $ota['user_email'] }}) untuk mengatur password-nya sendiri sebelum <strong>{{ $ota['expires_at'] }}</strong>.
                        <strong>Setelah halaman ini ditutup atau dimuat ulang, tautan ini tidak dapat dilihat kembali.</strong>
                    </p>
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        <input type="text" id="oneTimeActivationUrl" readonly value="{{ $ota['url'] }}"
                               onclick="this.select()"
                               class="flex-1 px-3 py-2 bg-white border border-amber-300 rounded-xl text-xs font-mono text-gray-800 select-all focus:outline-none focus:border-[#741228]">
                        <button type="button" onclick="copyActivationUrl(this)"
                                class="px-4 py-2 rounded-xl bg-[#741228] hover:bg-[#5e0d1f] text-white text-xs font-bold transition cursor-pointer shrink-0">
                            Salin Link
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Table Card Container -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 sm:p-6">
        
        <!-- Controls: Search, Role Filter, Reset -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
            <!-- Search Input -->
            <div class="relative flex-1 max-w-md">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <input type="text" id="searchInput" oninput="filterUsers()"
                       placeholder="Cari data..."
                       class="w-full pl-9 pr-3.5 py-2.5 bg-gray-50/70 border border-gray-200 rounded-xl text-sm text-gray-800 placeholder-gray-400 focus:bg-white focus:outline-none focus:border-[#741228] focus:ring-2 focus:ring-[#741228]/15 transition">
            </div>

            <!-- Filter Dropdown & Reset Button -->
            <div class="flex items-center gap-2.5 self-end sm:self-auto">
                <div class="relative">
                    <select id="roleFilter" onchange="filterUsers()"
                            class="appearance-none bg-gray-50/70 border border-gray-200 rounded-xl py-2.5 pl-3.5 pr-8 text-sm text-gray-700 font-medium focus:bg-white focus:outline-none focus:border-[#741228] focus:ring-2 focus:ring-[#741228]/15 transition cursor-pointer">
                        <option value="semua">Semua role</option>
                        <option value="data_entry">Data Entry</option>
                        <option value="validator">Validator</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                    <span class="absolute inset-y-0 right-0 flex items-center pr-2.5 pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </div>

                <!-- Reset Button -->
                <button type="button" onclick="resetFilter()"
                        class="px-4 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition cursor-pointer">
                    Reset
                </button>
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/70 border-b border-gray-100 text-[11px] font-bold uppercase tracking-wider text-gray-400">
                        <th class="py-3 px-4 rounded-l-xl">NAMA</th>
                        <th class="py-3 px-4">ROLE</th>
                        <th class="py-3 px-4">UNIT</th>
                        <th class="py-3 px-4">STATUS</th>
                        <th class="py-3 px-4 text-right rounded-r-xl">AKSI</th>
                    </tr>
                </thead>
                <tbody id="userTableBody" class="divide-y divide-gray-50">
                    @forelse($users as $user)
                    <tr class="user-row hover:bg-gray-50/60 transition group"
                        data-name="{{ strtolower($user->name) }}"
                        data-email="{{ strtolower($user->email) }}"
                        data-role="{{ strtolower($user->role) }}"
                        data-status="{{ strtolower($user->status) }}">
                        
                        <!-- Nama & Email di bawahnya -->
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-gray-900 text-sm leading-snug">{{ $user->name }}</div>
                            <div class="text-xs text-gray-400 mt-0.5">{{ $user->email }}</div>
                        </td>

                        <!-- Role Pengguna -->
                        <td class="py-3.5 px-4 text-sm text-gray-600 font-medium">
                            {{ ucwords(str_replace('_', ' ', $user->role)) }}
                        </td>

                        <!-- Unit Penempatan -->
                        <td class="py-3.5 px-4">
                            @if(!$user->unit || $user->unit === 'umum')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-100">
                                    🏛️ Umum
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-[#741228] border border-rose-100">
                                    🎓 {{ \App\Helpers\FakultasHelper::getNamaByKode($user->unit, true) }}
                                </span>
                            @endif
                        </td>

                        <!-- Status Pengguna -->
                        <td class="py-3.5 px-4">
                            @if ($user->status == 'aktif')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-green-50 text-green-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-green-500 mr-1.5"></span>
                                    Aktif
                                </span>
                            @elseif ($user->status == 'belum_aktif' || $user->password === null)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200/70">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5"></span>
                                    Belum Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-red-50 text-red-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500 mr-1.5"></span>
                                    Nonaktif
                                </span>
                            @endif
                        </td>

                        <!-- Aksi (Resend Activation, Edit & Delete Icons) -->
                        <td class="py-3.5 px-4 text-right">
                            <div class="inline-flex items-center gap-1 justify-end">
                                @if ($user->password === null)
                                    <form action="{{ route('superadmin.users.resendActivation', $user->id) }}"
                                          method="POST"
                                          onsubmit="return confirm('Buat link aktivasi baru untuk {{ $user->name }}? Link aktivasi lama tidak akan berlaku lagi.')"
                                          class="inline-block m-0">
                                        @csrf
                                        <button type="submit"
                                                class="p-1.5 text-amber-600 hover:text-amber-700 hover:bg-amber-50 rounded-lg transition cursor-pointer"
                                                title="Kirim / Buat Ulang Link Aktivasi">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                            </svg>
                                        </button>
                                    </form>
                                @endif

                                <!-- Edit Icon -->
                                <a href="{{ route('superadmin.users.edit', $user->id) }}" 
                                   class="p-1.5 text-gray-400 hover:text-amber-600 hover:bg-amber-50 rounded-lg transition" 
                                   title="Edit Pengguna">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                    </svg>
                                </a>

                                <!-- Delete Icon -->
                                <form action="{{ route('superadmin.users.destroy', $user->id) }}" 
                                      method="POST" 
                                      onsubmit="return confirm('Apakah kamu yakin ingin menghapus pengguna ini?')" 
                                      class="inline-block m-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="p-1.5 text-gray-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer" 
                                            title="Hapus Pengguna">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr id="emptyTableRow">
                        <td colspan="5" class="py-8 text-center text-gray-400 text-sm">
                            Belum ada data pengguna.
                        </td>
                    </tr>
                    @endforelse

                    <!-- Baris jika filter/search tidak menemukan hasil -->
                    <tr id="noResultsRow" class="hidden">
                        <td colspan="5" class="py-8 text-center text-gray-400 text-sm">
                            Tidak ada data pengguna yang sesuai dengan pencarian atau filter.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

    </div>
@endsection

@section('scripts')
<script>
    function filterUsers() {
        const keyword = (document.getElementById('searchInput')?.value || '').toLowerCase().trim();
        const roleFilter = document.getElementById('roleFilter')?.value || 'semua';
        const rows = document.querySelectorAll('.user-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const name = row.dataset.name || '';
            const email = row.dataset.email || '';
            const role = row.dataset.role || '';

            const matchKeyword = !keyword || name.includes(keyword) || email.includes(keyword);
            const matchRole = (roleFilter === 'semua') || (role === roleFilter);

            if (matchKeyword && matchRole) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const noResultsRow = document.getElementById('noResultsRow');
        if (noResultsRow) {
            if (visibleCount === 0 && rows.length > 0) {
                noResultsRow.classList.remove('hidden');
            } else {
                noResultsRow.classList.add('hidden');
            }
        }
    }

    function resetFilter() {
        const searchInput = document.getElementById('searchInput');
        const roleFilter = document.getElementById('roleFilter');
        if (searchInput) searchInput.value = '';
        if (roleFilter) roleFilter.value = 'semua';
        filterUsers();
    }

    function copyActivationUrl(button) {
        const input = document.getElementById('oneTimeActivationUrl');
        if (!input) return;

        const onCopied = () => {
            const originalText = button.textContent;
            button.textContent = 'Tersalin!';
            setTimeout(() => { button.textContent = originalText; }, 2000);
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(input.value).then(onCopied).catch(() => {
                input.select();
                document.execCommand('copy');
                onCopied();
            });
        } else {
            input.select();
            input.setSelectionRange(0, 99999);
            document.execCommand('copy');
            onCopied();
        }
    }
</script>
@endsection
