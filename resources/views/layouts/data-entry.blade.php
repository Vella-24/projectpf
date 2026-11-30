<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ASK UBAYA - Data Entry')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            sidebar: '#3a0714',
                            sidebarHover: '#4e0d1e',
                            maroon: '#741228',
                            maroonHover: '#5e0d1f',
                            lightBg: '#FAF8F8',
                            accent: '#EC738C',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #FAF8F8;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        ::-webkit-scrollbar-thumb {
            background: #d4a7b1;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #a91a39;
        }
    </style>
    @yield('styles')
</head>
<body class="text-gray-800 antialiased min-h-screen flex bg-[#FAF8F8] overflow-x-hidden">

    @php
        $userName = session('user.name') ?? 'Staff Data Entry';
        $userRole = session('user.role') ?? 'Data Entry';
        $nameParts = explode(' ', trim($userName));
        $initials = '';
        if (count($nameParts) >= 2) {
            $initials = strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[1], 0, 1));
        } else {
            $initials = strtoupper(substr($userName, 0, 2));
        }
        if (!$initials) $initials = 'DE';
    @endphp

    <!-- Sidebar Kiri Data Entry (Interaktif: Buka saat profil diklik, tutup via silang/profil, konten mengecil/melebar) -->
    <aside id="leftSidebar" 
           class="bg-[#3a0714] text-white shrink-0 h-screen sticky top-0 z-40 transition-all duration-300 ease-in-out overflow-hidden w-0 opacity-0 pointer-events-none">
        
        <div class="w-64 p-5 flex flex-col h-full justify-between overflow-y-auto">
            <div>
                <!-- Brand Logo ASK UBAYA -->
                <div class="flex items-center gap-3 px-2 py-3 mb-4">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo ASK UBAYA" class="w-10 h-10 rounded-xl shadow-md shrink-0">
                    <div>
                        <h1 class="text-base font-extrabold tracking-wide text-white leading-tight">ASK UBAYA</h1>
                        <p class="text-[10px] tracking-wider text-rose-200/60 font-semibold uppercase">STUDENT KNOWLEDGE</p>
                    </div>
                </div>

                <!-- User Profile Card -->
                <div class="bg-white/10 rounded-2xl p-3 flex items-center gap-3 border border-white/10 mb-6">
                    <div class="w-10 h-10 rounded-full bg-[#82142d] flex items-center justify-center font-bold text-white text-sm shadow-inner shrink-0">
                        {{ $initials }}
                    </div>
                    <div class="overflow-hidden">
                        <p class="text-xs font-bold text-white truncate">{{ $userName }}</p>
                        <p class="text-[11px] text-rose-200/70 capitalize">{{ str_replace('_', ' ', $userRole) }}</p>
                    </div>
                </div>

                <!-- Navigation Menu -->
                <div class="space-y-1">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-white/40 px-3 mb-2">MENU UTAMA</p>

                    <!-- Beranda / Konten -->
                    <a href="{{ route('pertanyaan.index') }}" 
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('pertanyaan.index') ? 'bg-white/15 text-white shadow-sm' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                        <!-- Grid Icon -->
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="3" y="3" width="7" height="7" rx="1.5" />
                            <rect x="14" y="3" width="7" height="7" rx="1.5" />
                            <rect x="14" y="14" width="7" height="7" rx="1.5" />
                            <rect x="3" y="14" width="7" height="7" rx="1.5" />
                        </svg>
                        <span>Beranda</span>
                    </a>

                    <!-- Pertanyaan Mahasiswa -->
                    <a href="{{ route('pertanyaanLanjutan.index') }}" 
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('pertanyaanLanjutan.*') ? 'bg-white/15 text-white shadow-sm' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                        <!-- Document Icon -->
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('pertanyaanLanjutan.*') ? 'text-rose-200' : 'text-white/60' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Pertanyaan Mahasiswa</span>
                    </a>

                    <!-- Pengaturan (Ganti Password) -->
                    <a href="{{ route('pengaturan.password') }}" 
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('pengaturan.*') ? 'bg-white/15 text-white shadow-sm' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('pengaturan.*') ? 'text-rose-200' : 'text-white/60' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Pengaturan</span>
                    </a>
                </div>
            </div>

            <!-- Tombol Keluar (Logout) -->
            <div class="pt-4 border-t border-white/10">
                <a href="/logout" 
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold text-rose-200/75 hover:text-white hover:bg-white/10 transition-colors">
                    <!-- Logout Icon -->
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span>Keluar</span>
                </a>
            </div>
        </div>
    </aside>

    <!-- Main Content Area: Otomatis menyesuaikan lebar (mengecil saat sidebar terbuka) -->
    <div id="mainWrapper" class="flex-1 min-w-0 flex flex-col min-h-screen transition-all duration-300 ease-in-out">
        
        <!-- Top Navbar -->
        <header class="h-18 px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between border-b border-gray-100 bg-white/90 backdrop-blur-md sticky top-0 z-20 shadow-2xs">
            <!-- Left Navbar: Tombol Hamburger Kiri Pojok + Judul Halaman & Tanggal -->
            <div class="flex items-center gap-3 sm:gap-3.5">
                <!-- Tombol Toggle Sidebar (Menu Hamburger di Kiri Pojok) -->
                <button type="button" onclick="toggleSidebar()" 
                        class="w-10 h-10 rounded-xl bg-gray-50 hover:bg-[#FAF0F2] border border-gray-200 hover:border-[#F5D0D6] text-[#741228] flex items-center justify-center transition shadow-2xs cursor-pointer group shrink-0" 
                        title="Buka / Tutup Sidebar Menu">
                    <svg class="w-5 h-5 transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10" />
                    </svg>
                </button>

                <!-- Judul Halaman & Tanggal -->
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-gray-900 leading-tight">@yield('page_title', 'Beranda')</h2>
                    <p class="text-xs text-gray-400 font-medium">
                        Data Entry &bull; 
                        @php
                            $hariIndo = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
                            $bulanIndo = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
                            $now = now();
                            $tglFormatted = ($hariIndo[$now->format('l')] ?? $now->format('l')) . ', ' . $now->format('j') . ' ' . ($bulanIndo[(int)$now->format('n')] ?? $now->format('F')) . ' ' . $now->format('Y');
                        @endphp
                        {{ $tglFormatted }}
                    </p>
                </div>
            </div>

            <!-- Header Right Section -->
            <div class="flex items-center gap-3 sm:gap-4">
                <!-- Notification Bell & Dropdown -->
                <div class="relative" id="notifWrapper">
                    <button type="button" onclick="toggleNotifDropdown()" class="w-9 h-9 rounded-full bg-white border border-gray-200 flex items-center justify-center text-gray-500 hover:text-gray-700 shadow-sm transition hover:bg-gray-50 relative cursor-pointer" title="Notifikasi">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        @if(($globalUnreadNotifikasiCount ?? 0) > 0)
                            <span class="absolute -top-1 -right-1 px-1.5 py-0.5 text-[10px] font-extrabold bg-rose-600 text-white rounded-full ring-2 ring-white">
                                {{ $globalUnreadNotifikasiCount > 9 ? '9+' : $globalUnreadNotifikasiCount }}
                            </span>
                        @endif
                    </button>

                    <!-- Dropdown Content -->
                    <div id="notifDropdown" class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-xl border border-gray-100 z-50 overflow-hidden">
                        <div class="p-3.5 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-gray-800">Notifikasi</span>
                                @if(($globalUnreadNotifikasiCount ?? 0) > 0)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-600 border border-rose-100">
                                        {{ $globalUnreadNotifikasiCount }} baru
                                    </span>
                                @endif
                            </div>
                            @if(($globalUnreadNotifikasiCount ?? 0) > 0)
                                <form action="{{ route('notifikasi.bacaSemua') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-[11px] font-semibold text-[#741228] hover:underline cursor-pointer">
                                        Tandai semua dibaca
                                    </button>
                                </form>
                            @endif
                        </div>
                        <div class="max-h-80 overflow-y-auto divide-y divide-gray-50">
                            @forelse(($globalNotifikasis ?? []) as $notif)
                                <form action="{{ route('notifikasi.baca', $notif->id) }}" method="POST" class="block hover:bg-rose-50/20 transition cursor-pointer {{ $notif->dibaca ? 'opacity-70 bg-white' : 'bg-rose-50/10 font-semibold' }}">
                                    @csrf
                                    <button type="submit" class="w-full text-left p-3.5 flex items-start gap-3 cursor-pointer">
                                        <div class="w-8 h-8 rounded-full {{ $notif->tipe === 'perlu_pembaruan' ? 'bg-amber-100 text-amber-700' : ($notif->tipe === 'pembaruan_disetujui' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700') }} flex items-center justify-center shrink-0 mt-0.5">
                                            @if($notif->tipe === 'perlu_pembaruan')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                                            @elseif($notif->tipe === 'pembaruan_disetujui')
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                            @else
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                                            @endif
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs text-gray-900 leading-snug">{{ $notif->judul }}</p>
                                            <p class="text-[11px] text-gray-500 line-clamp-2 mt-0.5 font-normal">{{ $notif->pesan }}</p>
                                            <span class="text-[10px] text-gray-400 mt-1 block">{{ $notif->created_at ? $notif->created_at->diffForHumans() : '-' }}</span>
                                        </div>
                                        @if(!$notif->dibaca)
                                            <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0 mt-1.5"></span>
                                        @endif
                                    </button>
                                </form>
                            @empty
                                <div class="p-6 text-center text-gray-400 text-xs">
                                    <svg class="w-8 h-8 mx-auto text-gray-300 mb-1" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                                    Belum ada notifikasi baru
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Profile Info Display (Static, Tidak memicu sidebar) -->
                <div class="flex items-center gap-2.5 p-1 text-left">
                    <div class="w-9 h-9 rounded-full bg-[#FAF0F2] text-[#741228] font-bold text-xs flex items-center justify-center border border-[#F5D0D6] shadow-2xs">
                        {{ $initials }}
                    </div>
                    <div class="hidden sm:block text-left pr-1">
                        <p class="text-xs font-bold text-gray-800 leading-tight">{{ $userName }}</p>
                        <p class="text-[11px] text-gray-400 capitalize">{{ str_replace('_', ' ', $userRole) }}</p>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Body Content -->
        <main class="flex-1 px-4 sm:px-6 lg:px-8 pb-12">
            @yield('content')
        </main>
    </div>

    <!-- Toggle Sidebar & Notifikasi JavaScript -->
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('leftSidebar');
            if (!sidebar) return;

            const isCollapsed = sidebar.classList.contains('w-0');

            if (isCollapsed) {
                sidebar.classList.remove('w-0', 'opacity-0', 'pointer-events-none');
                sidebar.classList.add('w-64', 'opacity-100', 'pointer-events-auto');
            } else {
                sidebar.classList.remove('w-64', 'opacity-100', 'pointer-events-auto');
                sidebar.classList.add('w-0', 'opacity-0', 'pointer-events-none');
            }
        }

        function toggleNotifDropdown() {
            const dropdown = document.getElementById('notifDropdown');
            if (dropdown) {
                dropdown.classList.toggle('hidden');
            }
        }

        document.addEventListener('click', function(e) {
            const wrapper = document.getElementById('notifWrapper');
            const dropdown = document.getElementById('notifDropdown');
            if (wrapper && dropdown && !wrapper.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });
    </script>

    @yield('scripts')
</body>
</html>
