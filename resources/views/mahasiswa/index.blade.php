<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>ASK UBAYA - Student Knowledge Base</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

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
                        ubaya: {
                            50: '#FDF2F4',
                            100: '#FCE7EB',
                            200: '#F9D0D8',
                            300: '#F4A9B8',
                            400: '#EC738C',
                            500: '#DF4264',
                            600: '#CA2448',
                            700: '#A91A39',
                            800: '#8C1832',
                            900: '#77182E',
                            950: '#460815',
                        },
                        maroon: {
                            base: '#741228',
                            dark: '#580A1C',
                            deep: '#420614',
                            text: '#8B1538',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #FAF9F9;
        }

        /* Subtle Hero Grid Background */
        .hero-pattern {
            background-color: #620B1F;
            background-image: 
                radial-gradient(circle at 100% 20%, rgba(138, 20, 48, 0.4) 0%, transparent 60%),
                linear-gradient(to right, rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 100% 100%, 36px 36px, 36px 36px;
        }

        /* Accordion transition */
        .accordion-content {
            transition: max-height 0.3s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.25s ease;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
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

        /* Khusus scrollbar dropdown saran & isolasi scroll */
        #suggest-dropdown {
            overscroll-behavior: contain;
            -ms-scroll-chaining: none;
        }
        #suggest-dropdown::-webkit-scrollbar {
            width: 6px;
        }
        #suggest-dropdown::-webkit-scrollbar-track {
            background: #fafafa;
            border-radius: 0 16px 16px 0;
        }
        #suggest-dropdown::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 9999px;
        }
        #suggest-dropdown::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body class="text-gray-800 antialiased min-h-screen flex flex-col justify-between">

    <!-- Flash Alert Notification -->
    @if(session('sukses'))
        <div id="toastSuccess" class="fixed top-20 right-6 z-50 flex items-center gap-3 bg-emerald-600 text-white px-5 py-3.5 rounded-2xl shadow-xl transition-all duration-300">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
            <span class="text-sm font-medium">{{ session('sukses') }}</span>
            <button onclick="document.getElementById('toastSuccess').remove()" class="ml-2 hover:opacity-75">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    <!-- Top Navigation Bar -->
    <header class="bg-white/95 backdrop-blur sticky top-0 z-40 border-b border-gray-150 transition-all shadow-[0_1px_3px_rgba(0,0,0,0.02)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <!-- Brand Logo -->
            <a href="{{ route('mahasiswa.index') }}" class="flex items-center gap-2.5 group">
                <img src="{{ asset('images/logo.png') }}" alt="Logo ASK UBAYA" class="w-9 h-9 rounded-xl shadow-sm group-hover:scale-105 transition-transform duration-200">
                <div class="flex flex-col">
                    <span class="text-base font-black tracking-tight text-gray-900 group-hover:text-[#7C1224] transition-colors leading-none">ASK UBAYA</span>
                    <span class="text-[8.5px] font-bold text-gray-400 tracking-[0.22em] uppercase mt-0.5">STUDENT KNOWLEDGE</span>
                </div>
            </a>

        </div>
    </header>

    <main class="flex-grow flex flex-col">
        <!-- Hero Section (Lebih Ringkas & Pas di Layar) -->
        <section class="hero-pattern relative text-white pt-6 pb-14 sm:pt-8 sm:pb-16 px-4 sm:px-6 lg:px-8">
            <!-- Concentric Circular Lines Decorative Background -->
            <div class="absolute inset-0 overflow-hidden pointer-events-none">
                <div class="absolute -right-24 -top-24 w-80 h-80 rounded-full border border-white/10 hidden lg:block"></div>
                <div class="absolute -right-48 -top-48 w-[450px] h-[450px] rounded-full border border-white/5 hidden lg:block"></div>
            </div>

            <div class="max-w-3xl mx-auto text-center relative">
                <!-- Pill Badge -->
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-white/90 text-[11px] font-semibold tracking-wider uppercase mb-3 sm:mb-4 shadow-xs">
                    <span class="text-amber-300 text-xs">✦</span>
                    <span>PUSAT INFORMASI MAHASISWA UBAYA</span>
                </div>

                <!-- Main Hero Headline -->
                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-white tracking-tight leading-tight mb-2">
                    Apa yang ingin kamu ketahui?
                </h1>

                <!-- Subtitle -->
                <p class="text-xs sm:text-sm text-rose-100/90 max-w-xl mx-auto font-normal leading-relaxed mb-4 sm:mb-5">
                    Temukan jawaban tepercaya seputar perkuliahan dan layanan kampus dalam hitungan detik.
                </p>

                <!-- Kolom Kecil Personalisasi NRP di Atas Search Bar -->
                <div class="mb-4">
                    @if(!$fakultasMahasiswa)
                        <!-- Kondisi 1: Sebelum Memasukkan NRP -->
                        <div class="inline-flex flex-col sm:flex-row items-center gap-2 p-1.5 sm:px-3 sm:py-1.5 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 text-white text-xs shadow-xs max-w-xl mx-auto">
                            <div class="flex items-center gap-1.5 text-white/90 font-medium px-1">
                                <svg class="w-3.5 h-3.5 text-amber-300 shrink-0" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 3L1 9L12 15L21 10.09V17H23V9M5 13.18V17.18C5 19.94 8.13 22 12 22C15.87 22 19 19.94 19 17.18V13.18L12 17L5 13.18Z"/>
                                </svg>
                                <span class="text-[11.5px]">Masukkan NRP untuk menyesuaikan informasi dengan fakultasmu:</span>
                            </div>
                            <form id="form-quick-nrp" onsubmit="handleQuickNrp(event)" class="flex items-center gap-1.5 w-full sm:w-auto">
                                <input 
                                    type="text" 
                                    id="quick-nrp-input" 
                                    minlength="9"
                                    maxlength="9" 
                                    pattern="\d{9}"
                                    placeholder="Ketik 9 digit NRP..." 
                                    value=""
                                    class="w-full sm:w-36 px-2.5 py-1 text-xs rounded-xl bg-white text-gray-900 placeholder-gray-400 font-bold focus:outline-none focus:ring-2 focus:ring-amber-300"
                                >
                                <button type="submit" class="px-3 py-1 rounded-xl bg-[#7C1224] hover:bg-[#5C0A19] text-white font-bold text-xs transition active:scale-95 shadow-xs whitespace-nowrap">
                                    Terapkan
                                </button>
                            </form>
                        </div>
                    @else
                        <!-- Kondisi 2: Setelah Memasukkan NRP (Mode Personalisasi Aktif) -->
                        <div class="inline-flex flex-wrap items-center justify-center gap-2 px-4 py-2 rounded-2xl bg-emerald-600/30 backdrop-blur-md border border-emerald-300/40 text-white text-xs shadow-xs">
                            <span class="flex items-center gap-1.5 font-bold text-emerald-100">
                                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                <span>Mode Personalisasi: <strong class="text-white font-black">{{ $namaFakultasMahasiswa }}</strong></span>
                                <span class="text-white/80 font-mono text-[11px]">(NRP {{ substr($nrp, 0, 5) . '****' }})</span>
                            </span>
                            <div class="flex items-center gap-1.5 ml-1">
                                <button type="button" onclick="openNrpModal()" class="px-2.5 py-1 rounded-lg bg-white/20 hover:bg-white/30 text-white text-[11px] font-bold transition shadow-2xs">
                                    Ganti NRP
                                </button>
                                <button type="button" onclick="clearStoredNrp()" class="px-2.5 py-1 rounded-lg bg-rose-500/30 hover:bg-rose-500/50 text-white text-[11px] font-bold transition shadow-2xs" title="Hapus NRP dan kembali ke informasi umum">
                                    Hapus NRP
                                </button>
                            </div>
                        </div>
                    @endif
                </div>

                <!--Wrapper-->
                <div class="relative max-w-2xl mx-auto">
                    <!-- Search Form -->
                    <form action="{{ route('mahasiswa.index') }}#hasil-pencarian" method="GET" class="max-w-2xl mx-auto">
                        <!-- Preserve parameters -->
                        @if(request('kategori_id'))
                            <input type="hidden" name="kategori_id" value="{{ request('kategori_id') }}">
                        @endif
                        @if($nrp)
                            <input type="hidden" name="nrp" value="{{ $nrp }}">
                        @endif
                        @if(request('tampilkan_semua'))
                            <input type="hidden" name="tampilkan_semua" value="{{ request('tampilkan_semua') }}">
                        @endif

                        <div class="bg-white rounded-2xl md:rounded-full p-1.5 pl-4 sm:pl-5 shadow-xl shadow-black/20 flex flex-col sm:flex-row items-center gap-2 border border-white/30 focus-within:ring-3 focus-within:ring-white/30 transition-all">
                            <!-- Search Input -->
                            <div class="flex items-center gap-2.5 w-full flex-grow">
                                <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                                <input 
                                    type="text" 
                                    id="search-input"
                                    name="q" 
                                    value="{{ request('q') }}" 
                                    placeholder='Ketik pertanyaanmu, misalnya "cara mengajukan cuti"' 
                                    class="w-full bg-transparent text-gray-800 placeholder-gray-400 text-xs sm:text-sm focus:outline-none py-1.5"
                                    autocomplete="off"
                                >
                                @if(request('q'))
                                    <a href="{{ route('mahasiswa.index', request()->except('q')) }}" class="text-gray-400 hover:text-gray-600 px-2" title="Hapus pencarian">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </a>
                                @endif
                            </div>

                            <button type="submit" class="w-full sm:w-auto px-5 py-2.5 sm:px-6 rounded-xl md:rounded-full bg-[#7C1224] hover:bg-[#5C0A19] text-white font-semibold text-xs sm:text-sm transition-all duration-200 shadow-md shadow-maroon-base/30 whitespace-nowrap active:scale-95">
                                Cari Jawaban
                            </button>
                        </div>
                    </form>
                    <div id="suggest-dropdown" class="hidden absolute top-full left-0 right-0 mt-2 bg-white rounded-2xl shadow-2xl shadow-black/25 border border-gray-150 max-h-[380px] overflow-y-auto overscroll-contain z-30 text-left">
                    </div>
                </div>
                

            </div>
        </section>

        <!-- Topic Categories Bar (Overlapping Card - Lebih Ringkas & Pas di Viewport) -->
        <section id="topik" class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 -mt-8 sm:-mt-9 relative z-10 {{ !(request()->filled('q') || request()->filled('kategori_id')) ? 'mb-4 sm:mb-6' : '' }}">
            <div class="bg-white rounded-2xl sm:rounded-3xl p-3.5 sm:p-4 md:p-5 shadow-lg shadow-gray-200/50 border border-gray-150">
                @php
                    // Sort by most questions first
                    $sortedKategoris = $kategoris->sortByDesc('pertanyaans_count');

                    // Color palette cycling
                    $colorPalette = [
                        ['bg' => 'bg-purple-50 text-purple-600 group-hover:bg-purple-100', 'active_bg' => 'bg-purple-100 text-purple-700 ring-2 ring-purple-500'],
                        ['bg' => 'bg-amber-50 text-amber-600 group-hover:bg-amber-100',   'active_bg' => 'bg-amber-100 text-amber-700 ring-2 ring-amber-500'],
                        ['bg' => 'bg-teal-50 text-teal-600 group-hover:bg-teal-100',      'active_bg' => 'bg-teal-100 text-teal-700 ring-2 ring-teal-500'],
                        ['bg' => 'bg-rose-50 text-rose-600 group-hover:bg-rose-100',      'active_bg' => 'bg-rose-100 text-rose-700 ring-2 ring-rose-500'],
                        ['bg' => 'bg-sky-50 text-sky-600 group-hover:bg-sky-100',         'active_bg' => 'bg-sky-100 text-sky-700 ring-2 ring-sky-500'],
                        ['bg' => 'bg-emerald-50 text-emerald-600 group-hover:bg-emerald-100', 'active_bg' => 'bg-emerald-100 text-emerald-700 ring-2 ring-emerald-500'],
                    ];

                    // SVG icons cycling
                    $svgIcons = [
                        '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>',
                        '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
                        '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>',
                        '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>',
                        '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>',
                        '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>',
                    ];
                @endphp

                <div class="grid grid-cols-3 sm:grid-cols-5 gap-1">
                    @foreach($sortedKategoris as $i => $cat)
                        @php
                            $isSelected = request('kategori_id') == $cat->id;
                            $style = $colorPalette[$i % count($colorPalette)];
                            $svg   = $svgIcons[$i % count($svgIcons)];
                            $linkHref = $isSelected
                                ? route('mahasiswa.index')
                                : route('mahasiswa.index', array_merge(request()->except(['nrp_cleared', 'session_reset']), ['kategori_id' => $cat->id])) . '#hasil-pencarian';
                        @endphp

                        <a href="{{ $linkHref }}" class="group flex flex-col items-center text-center p-2 sm:p-2.5 rounded-xl sm:rounded-2xl hover:bg-gray-50/80 transition-all duration-200 {{ $isSelected ? 'bg-rose-50/50 ring-2 ring-[#7C1224]' : '' }}">
                            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl flex items-center justify-center mb-1.5 transition-transform duration-200 group-hover:scale-110 {{ $isSelected ? $style['active_bg'] : $style['bg'] }}">
                                {!! $svg !!}
                            </div>
                            <span class="text-xs sm:text-sm font-bold text-gray-900 group-hover:text-[#7C1224] transition-colors line-clamp-2 leading-tight">
                                {{ $cat->nama_kategori }}
                            </span>
                            <span class="text-[10px] sm:text-[11px] text-gray-400 mt-0.5 font-medium">
                                {{ $cat->pertanyaans_count }} artikel
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        @if(request()->filled('q') || request()->filled('kategori_id') || (request()->filled('fakultas') && request('fakultas') !== 'semua'))
        <!-- Main Content Area: Questions & Sidebar (Muncul saat mahasiswa mencari, memilih topik, atau filter fakultas) -->
        <section id="hasil-pencarian" class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 pt-14 pb-6 scroll-mt-32">
            <!-- Section Header -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6 border-b border-gray-200/70 mb-6">
                <div>
                    <span class="text-xs font-black tracking-[0.2em] uppercase text-[#8B1538] block mb-1">
                        @if(request()->filled('q'))
                            HASIL PENCARIAN
                        @elseif(request()->filled('kategori_id'))
                            KATEGORI TOPIK
                        @else
                            FILTER FAKULTAS
                        @endif
                    </span>
                    <h2 class="text-base sm:text-lg font-extrabold text-gray-900 tracking-tight">
                        @if(request()->filled('q'))
                            Hasil pencarian untuk "<span class="text-[#7C1224]">{{ request('q') }}</span>"
                        @elseif(request()->filled('kategori_id'))
                            @php
                                $selectedCat = $kategoris->firstWhere('id', request('kategori_id'));
                            @endphp
                            Pertanyaan seputar <span class="text-[#7C1224]">{{ $selectedCat->nama_kategori ?? 'Topik Terpilih' }}</span>
                        @elseif(request()->filled('fakultas') && request('fakultas') !== 'semua')
                            Pertanyaan untuk <span class="text-[#7C1224]">{{ \App\Helpers\FakultasHelper::getNamaByKode(request('fakultas'), true) }}</span>
                        @else
                            Jawaban yang mungkin kamu cari
                        @endif
                    </h2>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('mahasiswa.index', request()->only(['nrp'])) }}" class="text-xs font-semibold text-rose-700 hover:text-rose-900 bg-rose-50 hover:bg-rose-100 px-3.5 py-1.5 rounded-full transition-colors inline-flex items-center gap-1.5" title="Tutup hasil dan bersihkan pencarian">
                        <span>Tutup Hasil</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </a>
                    <span class="text-sm font-medium text-gray-500 whitespace-nowrap">
                        {{ $pertanyaans->total() }} jawaban ditemukan
                    </span>
                </div>
            </div>

            <!-- Mode Personalisasi Banner & Toggle Aturan Fakultas Lain -->

            <!-- Two-Column Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                
                <!-- Left Column: Accordion Questions (8 cols) -->
                <div class="lg:col-span-12 space-y-4">
                    @forelse($pertanyaans as $index => $item)
                        @php
                            $catName = $item->kategori->nama_kategori ?? 'UMUM';
                            
                            // Determine category icon and styling
                            $iconColorClass = 'bg-rose-50 text-rose-600';
                            $iconSvg = '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>';

                            if (stripos($catName, 'keuangan') !== false) {
                                $iconColorClass = 'bg-amber-50 text-amber-600';
                                $iconSvg = '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>';
                            } elseif (stripos($catName, 'kemahasiswaan') !== false) {
                                $iconColorClass = 'bg-teal-50 text-teal-600';
                                $iconSvg = '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>';
                            } elseif (stripos($catName, 'perkuliahan') !== false) {
                                $iconColorClass = 'bg-purple-50 text-purple-600';
                                $iconSvg = '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>';
                            } elseif (stripos($catName, 'wisuda') !== false) {
                                $iconColorClass = 'bg-rose-50 text-rose-600';
                                $iconSvg = '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>';
                            }

                            // Match Image 1: The very first question is expanded by default
                            $isOpen = (request('open') == $item->id) || ($index === 0 && !request('q') && !request('kategori_id'));
                        @endphp

                        <div class="faq-item bg-white rounded-xl border border-gray-200/90 shadow-xs hover:border-gray-300 transition-all duration-200 overflow-hidden" id="faq-{{ $item->id }}">
                            <!-- Clickable Header Row -->
                            <button 
                                type="button"
                                onclick="toggleAccordion('{{ $item->id }}')" 
                                class="w-full p-4 sm:p-5 text-left flex items-center justify-between gap-3 cursor-pointer focus:outline-none group"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <!-- Category Icon Box -->
                                    <div class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0 {{ $iconColorClass }} group-hover:scale-105 transition-transform">
                                        {!! $iconSvg !!}
                                    </div>
                                    <div class="min-w-0">
                                        <!-- Label Kategori & Label Fakultas -->
                                        <div class="flex items-center gap-1.5 flex-wrap mb-1">
                                            <span class="text-[10px] font-bold text-[#8B1538] uppercase tracking-wider">
                                                {{ strtoupper($catName) }}
                                            </span>
                                            <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full border {{ $item->badge_class }}">
                                                @if(empty($item->fakultas) || $item->fakultas === 'umum')
                                                    🏛️ Umum
                                                @else
                                                    🎓 {{ $item->nama_fakultas }}
                                                @endif
                                            </span>
                                            @if($fakultasMahasiswa && $item->fakultas === $fakultasMahasiswa)
                                                {{-- badge "Khusus Fakultasmu" dihapus --}}
                                            @endif
                                        </div>
                                        <h3 class="text-sm sm:text-base font-bold text-gray-900 group-hover:text-[#7C1224] transition-colors leading-snug">
                                            {{ $item->judul_pertanyaan }}
                                        </h3>
                                    </div>
                                </div>
                                <div class="chevron-icon ml-2 flex-shrink-0 text-gray-400 group-hover:text-gray-700 transition-transform duration-200 {{ $isOpen ? 'rotate-180' : '' }}" id="chevron-{{ $item->id }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </button>

                            <!-- Collapsible Content -->
                            <div 
                                id="body-{{ $item->id }}" 
                                class="accordion-content {{ $isOpen ? 'block' : 'hidden' }}"
                            >
                                <div class="px-4 sm:px-5 pt-1 pb-5 text-gray-600 text-xs sm:text-sm leading-relaxed sm:pl-16">
                                    {{ $item->isi_jawaban }}

                                    <!-- Tags if present -->
                                    @if($item->tags && $item->tags->count() > 0)
                                        <div class="mt-3 flex flex-wrap gap-1.5 items-center">
                                            <span class="text-[10px] text-gray-400">Kata Kunci:</span>
                                            @foreach($item->tags as $t)
                                                <span class="text-[10px] bg-gray-100 text-gray-600 px-2 py-0.5 rounded-md font-medium">#{{ $t->nama_tag }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Feedback Bar remains visible when the answer accordion is collapsed -->
                            <div class="bg-gray-50/70 border-t border-gray-100 px-4 sm:px-5 py-3 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 sm:pl-16 text-[11px] text-gray-500">
                                    @php
                                        $isFaqUmum = empty($item->fakultas) || $item->fakultas === 'umum';
                                        $canGiveFeedback = $isFaqUmum || \App\Helpers\FakultasHelper::getKodeFromNrp($nrp) !== null;
                                    @endphp
                                    <div class="flex items-center gap-2">
                                        <span>Diperbarui {{ $item->updated_at ? $item->updated_at->diffForHumans() : '2 hari lalu' }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 w-full sm:w-auto justify-between sm:justify-end">
                                        <span class="text-gray-500 font-medium">Apakah membantu?</span>
                                        @unless($canGiveFeedback)
                                            <span class="text-amber-700">Masukkan NRP valid untuk memberi feedback pada FAQ fakultas.</span>
                                        @endunless
                                        <div class="flex items-center gap-1.5" id="feedback-group-{{ $item->id }}">
                                            <button 
                                                type="button" 
                                                @if($canGiveFeedback)
                                                onclick="submitFeedback('{{ $item->id }}', 'yes')" 
                                                @else
                                                disabled title="Masukkan NRP valid untuk memberi feedback pada FAQ fakultas."
                                                @endif
                                                class="feedback-btn-yes px-2.5 py-0.5 rounded-full border border-gray-200 text-gray-700 {{ $canGiveFeedback ? 'hover:border-gray-300 hover:bg-white' : 'opacity-50 cursor-not-allowed' }} text-[11px] font-semibold inline-flex items-center gap-1 transition shadow-2xs"
                                            >
                                                <svg class="w-3 h-3 text-gray-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                </svg>
                                                <span>Ya</span>
                                            </button>
                                            <button
                                                type="button"
                                                @if($canGiveFeedback)
                                                onclick="handleNotHelpful('{{ $item->id }}', this.dataset.followupUrl)"
                                                @else
                                                disabled title="Masukkan NRP valid untuk memberi feedback pada FAQ fakultas."
                                                @endif
                                                data-followup-url="{{ route('mahasiswa.pertanyaanLanjutan.create', array_merge(['id' => $item->id], $nrp ? ['nrp' => $nrp] : [])) }}"
                                                class="feedback-btn-no px-2.5 py-0.5 rounded-full border border-gray-200 text-gray-700 {{ $canGiveFeedback ? 'hover:border-gray-300 hover:bg-white' : 'opacity-50 cursor-not-allowed' }} text-[11px] font-semibold transition shadow-2xs">
                                                Tidak Membantu
                                            </button>
                                        </div>
                                    </div>
                            </div>
                        </div>
                    @empty
                        <div class="bg-white rounded-3xl p-12 text-center border border-gray-200">
                            <div class="w-16 h-16 rounded-full bg-rose-50 text-[#7C1224] flex items-center justify-center mx-auto mb-4">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <h3 class="text-lg font-bold text-gray-900 mb-1">Pertanyaan tidak ditemukan</h3>
                            <p class="text-sm text-gray-500 max-w-sm mx-auto mb-6">
                                Belum ada jawaban yang cocok dengan pencarian kata kunci atau filter kamu.
                            </p>
                            <a href="{{ route('mahasiswa.index', array_filter(['nrp' => $nrp])) }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#7C1224] text-white text-sm font-semibold hover:bg-[#5C0A19] transition">
                                Lihat Semua Pertanyaan
                            </a>
                        </div>
                    @endforelse

                    <!-- Pagination -->
                    @if($pertanyaans->hasPages())
                        <div class="pt-6">
                            {{ $pertanyaans->links() }}
                        </div>
                    @endif
                </div>

            </div>
            <div class="mt-8 rounded-2xl border border-rose-100 bg-white px-5 py-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h3 class="font-bold text-gray-900">Belum menemukan jawaban yang sesuai?</h3>
                    <p class="mt-1 text-sm text-gray-500">Ajukan pertanyaan baru ke fakultasmu atau unit Umum/Pusat.</p>
                </div>
                <a
                    href="{{ route('mahasiswa.ajukan', array_filter(['nrp' => $nrp])) }}"
                    class="inline-flex shrink-0 items-center justify-center rounded-xl bg-[#7C1224] px-5 py-3 text-sm font-bold text-white hover:bg-[#5C0A19] transition">
                    Ajukan pertanyaan baru
                </a>
            </div>
        </section>
        @endif

        <!-- Strip Ulasan Pengguna (Ringkas, menempel rapi di atas Footer) -->
        <section aria-label="Ulasan Pengguna" class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-auto pt-2 pb-4">
            <div class="rounded-2xl border border-rose-100/90 bg-white/95 px-4 py-3 sm:px-5 sm:py-3.5 shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-rose-50 text-[#7C1224] flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-gray-900 leading-snug">Bagikan ulasanmu tentang ASK UBAYA</h3>
                        <p class="text-xs text-gray-500 mt-0.5 leading-relaxed">Sudah mencoba ASK UBAYA? Ceritakan pengalaman dan masukanmu agar kami bisa terus berkembang.</p>
                    </div>
                </div>
                <a
                    href="https://forms.gle/1JfnqdPt8hn4cNaj8"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50/70 px-4 py-2 text-xs font-bold text-[#7C1224] hover:bg-[#7C1224] hover:text-white hover:border-[#7C1224] transition">
                    <span>Beri Ulasan</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                </a>
            </div>
        </section>
    </main>

    <!-- Footer (Lebih Ringkas & Pas di Layar) -->
    <footer id="tentang" class="bg-white border-t border-gray-200 py-3 sm:py-4">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center justify-between gap-3 sm:gap-4">
            <!-- Brand -->
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo.png') }}" alt="Logo ASK UBAYA" class="w-7 h-7 rounded-lg shadow-2xs">
                <div class="flex flex-col">
                    <span class="text-xs font-black tracking-tight text-gray-900 leading-none">ASK UBAYA</span>
                    <span class="text-[7.5px] font-bold text-gray-400 tracking-[0.2em] uppercase mt-0.5">STUDENT KNOWLEDGE</span>
                </div>
            </div>

            <!-- Copyright -->
            <div class="text-[11px] sm:text-xs text-gray-500 text-center md:text-right font-medium">
                &copy; {{ date('Y') }} Universitas Surabaya · Direktorat Administrasi Akademik
            </div>
        </div>
    </footer>

    <!-- Modal: Ganti / Masukkan NRP Mahasiswa -->
    <div id="modalNrp" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4 hidden">
        <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-md w-full shadow-2xl border border-gray-150 transform transition-all">
            <div class="flex items-center justify-between mb-4">
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-[#7C1224] flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </div>
                <button type="button" onclick="closeNrpModal()" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            
            <h3 class="text-xl font-bold text-gray-900">Personalisasi NRP Mahasiswa</h3>
            <p class="text-xs text-gray-500 mt-1 leading-relaxed">
                Ketik 9 digit NRP tanpa kata sandi. Sistem secara otomatis mengenali fakultasmu dari 2 digit awal NRP.
            </p>

            <form onsubmit="saveNrp(event)" class="mt-5 space-y-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        Nomor Registrasi Pokok (NRP) 9 Digit
                    </label>
                    <input 
                        type="text" 
                        id="inputNrp" 
                        placeholder="Ketik 9 digit NRP..." 
                        minlength="9"
                        maxlength="9" 
                        pattern="\d{9}"
                        required 
                        value="{{ $nrp }}"
                        oninput="previewFakultasFromInput(this.value)"
                        class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#7C1224] text-gray-900 font-bold tracking-wider text-sm"
                    >
                    <p id="nrp-preview-text" class="text-xs mt-1.5 text-gray-600 font-medium min-h-[18px]">
                        @if($fakultasMahasiswa)
                            🎓 Terdeteksi: <strong class="text-emerald-700">{{ $namaFakultasMahasiswa }}</strong>
                        @endif
                    </p>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" onclick="closeNrpModal()" class="px-4 py-2.5 rounded-xl border border-gray-200 text-gray-600 font-semibold text-xs hover:bg-gray-50 transition">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#7C1224] hover:bg-[#5C0A19] text-white font-bold text-xs transition shadow-sm">
                        Simpan & Terapkan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Scripts for Accordion, Feedback, and NRP Customization -->
    <script>
        // Toggle Accordion functionality
        function toggleAccordion(id) {
            const body = document.getElementById('body-' + id);
            const chevron = document.getElementById('chevron-' + id);

            if (body.classList.contains('hidden')) {
                body.classList.remove('hidden');
                chevron.classList.add('rotate-180');

                const currentNrp = new URLSearchParams(window.location.search).get('nrp') || '';
                if (!currentNrp && typeof startNonNrpIdleWatcher === 'function') {
                    startNonNrpIdleWatcher();
                }

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                fetch('{{ route('mahasiswa.catatFaq') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        pertanyaan_id: Number(id),
                        nrp: currentNrp || null
                    })
                }).catch(() => {});
            } else {
                body.classList.add('hidden');
                chevron.classList.remove('rotate-180');
            }
        }

        // Mapping 2 Digit Awal NRP ke Nama Fakultas
        const facultyMapping = {
            '11': 'Fakultas Farmasi',
            '12': 'Fakultas Hukum',
            '13': 'Fakultas Bisnis dan Ekonomika',
            '14': 'Politeknik Ubaya',
            '15': 'Fakultas Psikologi',
            '16': 'Fakultas Teknik',
            '17': 'Fakultas Teknobiologi',
            '18': 'Fakultas Industri Kreatif',
            '19': 'Fakultas Kedokteran'
        };

        function getFacultyNameFromNrp(nrp) {
            if (!nrp) return null;
            const clean = nrp.toString().replace(/\D/g, '');
            if (clean.length >= 2) {
                const prefix = clean.substring(0, 2);
                return facultyMapping[prefix] || null;
            }
            return null;
        }

        function previewFakultasFromInput(val) {
            const previewEl = document.getElementById('nrp-preview-text');
            if (!previewEl) return;
            const clean = val.replace(/\D/g, '');
            const fac = getFacultyNameFromNrp(clean);
            if (fac) {
                if (clean.length === 9) {
                    previewEl.innerHTML = `🎓 Terdeteksi: <strong class="text-emerald-700 font-bold">${fac}</strong>`;
                } else {
                    previewEl.innerHTML = `🎓 Terdeteksi: <strong class="text-emerald-700 font-bold">${fac}</strong> <span class="text-amber-600 font-medium">(${clean.length}/9 digit)</span>`;
                }
            } else if (clean.length >= 2) {
                previewEl.innerHTML = `<span class="text-rose-600 font-semibold">⚠️ Awalan "${clean.substring(0, 2)}" tidak terdaftar sebagai kode fakultas</span>`;
            } else {
                previewEl.innerHTML = '';
            }
        }

        function handleQuickNrp(event) {
            event.preventDefault();
            const input = document.getElementById('quick-nrp-input');
            const val = input ? input.value.trim().replace(/\D/g, '') : '';
            if (val.length < 9) {
                showNotification('NRP harus terdiri dari 9 digit angka (contoh: 160421001)');
                return;
            }
            const fac = getFacultyNameFromNrp(val);
            if (!fac) {
                showNotification(`Awalan "${val.substring(0, 2)}" tidak dikenali sebagai kode fakultas`);
                return;
            }

            localStorage.removeItem('askubaya_anon_last_activity');
            localStorage.setItem('askubaya_nrp', val);
            localStorage.setItem('askubaya_nrp_last_activity', String(Date.now()));
            const url = new URL(window.location.href);
            url.searchParams.set('nrp', val);
            url.searchParams.set('nrp_entered', '1');
            url.searchParams.delete('tampilkan_semua');
            window.location.href = url.toString();
        }

        function openNrpModal() {
            const modal = document.getElementById('modalNrp');
            const input = document.getElementById('inputNrp');
            if (input) {
                input.value = '{{ $nrp }}';
                previewFakultasFromInput(input.value);
            }
            modal.classList.remove('hidden');
            if (input) input.focus();
        }

        function closeNrpModal() {
            document.getElementById('modalNrp').classList.add('hidden');
        }

        function saveNrp(event) {
            event.preventDefault();
            const input = document.getElementById('inputNrp');
            const val = input ? input.value.trim().replace(/\D/g, '') : '';
            if (val.length < 9) {
                showNotification('NRP harus terdiri dari 9 digit angka (contoh: 160421001)');
                return;
            }
            const fac = getFacultyNameFromNrp(val);
            if (!fac) {
                showNotification(`Awalan "${val.substring(0, 2)}" tidak dikenali sebagai kode fakultas`);
                return;
            }

            localStorage.removeItem('askubaya_anon_last_activity');
            localStorage.setItem('askubaya_nrp', val);
            localStorage.setItem('askubaya_nrp_last_activity', String(Date.now()));
            closeNrpModal();

            const url = new URL(window.location.href);
            url.searchParams.set('nrp', val);
            url.searchParams.set('nrp_entered', '1');
            url.searchParams.delete('tampilkan_semua');
            window.location.href = url.toString();
        }

        const NRP_IDLE_TIMEOUT_MS = 5 * 60 * 1000; // 5 menit (Pengguna Ber-NRP)
        const NON_NRP_IDLE_TIMEOUT_MS = 2 * 60 * 1000; // 2 menit (Pengguna Non-NRP)
        let idleTimer = null;
        let lastActivityPersist = 0;
        let activeIdleMode = null; // 'nrp' | 'non_nrp' | null
        let idleListenersBound = false;

        function clearStoredNrp() {
            localStorage.removeItem('askubaya_nrp');
            localStorage.removeItem('askubaya_nrp_last_activity');
            localStorage.removeItem('askubaya_anon_last_activity');
            window.location.href = '{{ route('mahasiswa.index') }}?nrp_cleared=1';
        }

        function resetNonNrpSession() {
            localStorage.removeItem('askubaya_anon_last_activity');
            window.location.href = '{{ route('mahasiswa.index') }}?session_reset=1';
        }

        function isIdleExpired(storageKey, timeoutMs) {
            const lastActivity = Number(localStorage.getItem(storageKey) || '0');
            return lastActivity > 0 && (Date.now() - lastActivity) >= timeoutMs;
        }

        function resetActiveIdleTimer() {
            if (!activeIdleMode) return;

            const isNrpMode = activeIdleMode === 'nrp';
            const storageKey = isNrpMode ? 'askubaya_nrp_last_activity' : 'askubaya_anon_last_activity';
            const timeoutMs = isNrpMode ? NRP_IDLE_TIMEOUT_MS : NON_NRP_IDLE_TIMEOUT_MS;

            const now = Date.now();
            if (now - lastActivityPersist > 1000) {
                localStorage.setItem(storageKey, String(now));
                lastActivityPersist = now;
            }
            if (idleTimer) clearTimeout(idleTimer);
            idleTimer = setTimeout(() => {
                if (isNrpMode) {
                    clearStoredNrp();
                } else {
                    resetNonNrpSession();
                }
            }, timeoutMs);
        }

        function bindIdleListeners() {
            if (idleListenersBound) return;
            idleListenersBound = true;

            ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click', 'input'].forEach(evt => {
                window.addEventListener(evt, resetActiveIdleTimer, { passive: true });
            });

            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState !== 'visible' || !activeIdleMode) return;
                if (activeIdleMode === 'nrp' && isIdleExpired('askubaya_nrp_last_activity', NRP_IDLE_TIMEOUT_MS)) {
                    clearStoredNrp();
                } else if (activeIdleMode === 'non_nrp' && isIdleExpired('askubaya_anon_last_activity', NON_NRP_IDLE_TIMEOUT_MS)) {
                    resetNonNrpSession();
                }
            });
        }

        function startNonNrpIdleWatcher() {
            if (activeIdleMode) return;
            activeIdleMode = 'non_nrp';
            if (!localStorage.getItem('askubaya_anon_last_activity')) {
                localStorage.setItem('askubaya_anon_last_activity', String(Date.now()));
            }
            bindIdleListeners();
            resetActiveIdleTimer();
        }

        function hasUrlInteraction() {
            const params = new URLSearchParams(window.location.search);
            const q = (params.get('q') || '').trim();
            const kat = (params.get('kategori_id') || '').trim();
            const fak = (params.get('fakultas') || '').trim();
            const open = (params.get('open') || '').trim();
            const all = (params.get('tampilkan_semua') || '').trim();
            return Boolean(q || kat || (fak && fak !== 'semua') || open || all);
        }

        function initIdleWatcher() {
            const urlNrp = new URLSearchParams(window.location.search).get('nrp');
            if (urlNrp) {
                localStorage.removeItem('askubaya_anon_last_activity');
                if (isIdleExpired('askubaya_nrp_last_activity', NRP_IDLE_TIMEOUT_MS)) {
                    clearStoredNrp();
                    return;
                }
                activeIdleMode = 'nrp';
                if (!localStorage.getItem('askubaya_nrp_last_activity')) {
                    localStorage.setItem('askubaya_nrp_last_activity', String(Date.now()));
                }
                bindIdleListeners();
                resetActiveIdleTimer();
                return;
            }

            if (hasUrlInteraction()) {
                if (isIdleExpired('askubaya_anon_last_activity', NON_NRP_IDLE_TIMEOUT_MS)) {
                    resetNonNrpSession();
                    return;
                }
                startNonNrpIdleWatcher();
            } else {
                // Kondisi Awal (Standby): tidak menjalankan hitung mundur waktu
                localStorage.removeItem('askubaya_anon_last_activity');
            }
        }

        function loadNrp() {
            const urlParams = new URLSearchParams(window.location.search);
            const urlNrp = urlParams.get('nrp');

            if (urlNrp) {
                if (isIdleExpired('askubaya_nrp_last_activity', NRP_IDLE_TIMEOUT_MS)) {
                    clearStoredNrp();
                    return;
                }
                localStorage.setItem('askubaya_nrp', urlNrp);
                if (!localStorage.getItem('askubaya_nrp_last_activity')) {
                    localStorage.setItem('askubaya_nrp_last_activity', String(Date.now()));
                }
            } else {
                localStorage.removeItem('askubaya_nrp');
                localStorage.removeItem('askubaya_nrp_last_activity');
            }
            // Input NRP dan link pertanyaan lanjutan / ajukan pertanyaan hanya terisi
            // jika NRP benar-benar dimasukkan pada halaman awal (ada di parameter URL ?nrp=...)
        }

        function handleNotHelpful(id, followUpUrl) {
            if (window.confirm('Jawaban ini belum membantu. Apakah kamu ingin bertanya lebih lanjut?')) {
                window.location.assign(followUpUrl);
                return;
            }

            void submitFeedback(id, 'no');
        }

        // Feedback Handler
        async function submitFeedback(id, type) {
            const container = document.getElementById('feedback-group-' + id);
            if (!container) return;

            const activeNrp = new URLSearchParams(window.location.search).get('nrp')
                || localStorage.getItem('askubaya_nrp')
                || '';
            if (!activeNrp && typeof startNonNrpIdleWatcher === 'function') {
                startNonNrpIdleWatcher();
            }
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            try {
                const response = await fetch('{{ route('mahasiswa.feedback') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        pertanyaan_id: Number(id),
                        membantu: type === 'yes',
                        nrp: /^\d{9}$/.test(activeNrp) ? activeNrp : null
                    })
                });
                const result = await response.json();
                if (!response.ok || !result.ok) {
                    throw new Error('Feedback FAQ tidak berhasil disimpan.');
                }
            } catch (error) {
                console.error('Gagal menyimpan feedback FAQ:', error);
                window.alert('Masukan tidak berhasil disimpan. Silakan coba lagi.');
                return;
            }

            if (type === 'yes') {
                container.innerHTML = `
                    <span class="inline-flex items-center gap-1 text-emerald-600 font-bold text-xs bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span>Terima kasih!</span>
                    </span>
                `;
                showNotification('Terima kasih atas tanggapan positifmu!');
            } else {
                container.innerHTML = `
                    <span class="inline-flex items-center gap-1 text-gray-600 font-medium text-xs bg-gray-100 px-2.5 py-1 rounded-full">
                        <span>Masukan dicatat</span>
                    </span>
                `;
                showNotification('Terima kasih, masukanmu akan membantu kami berbenah.');
            }
        }

        // Toast Notification Helper
        function showNotification(message) {
            const existing = document.getElementById('floatingToast');
            if (existing) existing.remove();

            const toast = document.createElement('div');
            toast.id = 'floatingToast';
            toast.className = 'fixed bottom-6 right-6 z-50 flex items-center gap-2 bg-gray-900 text-white px-5 py-3 rounded-2xl shadow-2xl text-sm font-semibold transition-all duration-300';
            toast.innerHTML = `
                <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <span>${message}</span>
            `;

            document.body.appendChild(toast);
            setTimeout(() => {
                toast.classList.add('opacity-0', 'translate-y-2');
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        // Close the NRP modal when clicking its backdrop
        window.addEventListener('click', function(e) {
            const nrpModal = document.getElementById('modalNrp');
            if (e.target === nrpModal) closeNrpModal();
        });

        function escapeHtml(text) {
            if (!text) return '';
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
            return text.toString().replace(/[&<>"']/g, m => map[m]);
        }

       document.addEventListener('DOMContentLoaded', function() {
            loadNrp();
            initIdleWatcher();

            const currentUrl = new URL(window.location.href);
            if (currentUrl.searchParams.has('nrp_cleared') || currentUrl.searchParams.has('session_reset') || currentUrl.searchParams.has('nrp_entered')) {
                currentUrl.searchParams.delete('nrp_cleared');
                currentUrl.searchParams.delete('session_reset');
                currentUrl.searchParams.delete('nrp_entered');
                window.history.replaceState({}, '', currentUrl.toString());
            }

            // Auto-scroll ke FAQ yang dibuka dari auto-suggest
            const openId = new URLSearchParams(window.location.search).get('open');
            if (openId) {
                const faqEl = document.getElementById('faq-' + openId);
                if (faqEl) {
                    setTimeout(() => {
                        const rect = faqEl.getBoundingClientRect();
                        const offset = window.pageYOffset + rect.top - 80;
                        window.scrollTo({ top: offset, behavior: 'smooth' });
                    }, 300);
                }
            }

            const searchInput = document.getElementById('search-input');
            const suggestDropdown = document.getElementById('suggest-dropdown');
            let debounceTimer = null;

            if (searchInput && suggestDropdown) {
                
                // MENGIZINKAN SCROLL NORMAL DI DROPDOWN & MENCEGAH TEMBUS KE HALAMAN UTAMA
                suggestDropdown.addEventListener('wheel', function(e) {
                    const scrollTop = this.scrollTop;
                    const scrollHeight = this.scrollHeight;
                    const height = this.clientHeight;
                    const delta = e.deltaY;

                    // Izinkan scroll ke bawah selama belum di ujung bawah (dengan buffer 1px untuk subpixel)
                    if (delta > 0 && scrollTop + height < scrollHeight - 1) {
                        e.stopPropagation();
                        return;
                    }
                    // Izinkan scroll ke atas selama belum di ujung atas (dengan buffer 1px)
                    if (delta < 0 && scrollTop > 1) {
                        e.stopPropagation();
                        return;
                    }

                    // Jika sudah di batas paling atas atau paling bawah, cegah agar background halaman utama tidak ikut bergerak
                    e.preventDefault();
                    e.stopPropagation();
                }, { passive: false });

                searchInput.addEventListener('input', function() {
                    const query = this.value.trim();
                    clearTimeout(debounceTimer);

                    if (query.length < 2) {
                        suggestDropdown.classList.add('hidden');
                        suggestDropdown.innerHTML = '';
                        return;
                    }

                    debounceTimer = setTimeout(() => {
                        const currentNrp = new URLSearchParams(window.location.search).get('nrp') || '';
                        if (!currentNrp) {
                            startNonNrpIdleWatcher();
                        }
                        const nrpQueryParam = currentNrp ? `&nrp=${encodeURIComponent(currentNrp)}` : '';

                        fetch(`{{ route('mahasiswa.suggest') }}?q=${encodeURIComponent(query)}${nrpQueryParam}`, {
                            headers: { 'Accept': 'application/json' }
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.matches && data.matches.length > 0) {
                                let html = '<ul class="divide-y divide-gray-100">';
                                data.matches.forEach(item => {
                                    const facLabel = item.nama_fakultas ? `<span class="inline-block text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-gray-100 text-gray-600 border border-gray-200 ml-1.5">${escapeHtml(item.nama_fakultas)}</span>` : '';
                                    html += `
                                        <li>
                                            <a href="/?q=${encodeURIComponent(item.judul_pertanyaan)}&open=${item.id}${nrpQueryParam}#hasil-pencarian" class="block px-5 py-3 hover:bg-rose-50/50 transition">
                                                <div class="flex items-center gap-1">
                                                    <p class="text-xs font-bold text-gray-900 line-clamp-1">${escapeHtml(item.judul_pertanyaan)}</p>
                                                    ${facLabel}
                                                </div>
                                                <p class="text-[11px] text-gray-400 line-clamp-1 mt-0.5">${escapeHtml(item.isi_jawaban)}</p>
                                            </a>
                                        </li>
                                    `;
                                });
                                html += '</ul>';
                                suggestDropdown.innerHTML = html;
                                suggestDropdown.classList.remove('hidden');
                            } else {
                                suggestDropdown.innerHTML = `
                                    <div class="px-5 py-6 text-center">
                                        <div class="w-10 h-10 rounded-full bg-rose-50 text-rose-500 flex items-center justify-center mx-auto mb-2">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                            </svg>
                                        </div>
                                        <p class="text-xs font-bold text-gray-800">Pertanyaan tidak ditemukan</p>
                                        <p class="text-[11px] text-gray-400 mt-1">Tidak ada rekomendasi yang sesuai dengan kata kunci "<span class="text-rose-600 font-medium">${escapeHtml(query)}</span>"</p>
                                    </div>
                                `;
                                suggestDropdown.classList.remove('hidden');
                            }
                        })
                        .catch(err => console.error('Gagal memuat saran:', err));
                    }, 300);
                });

                // Tutup dropdown jika mengklik di luar area search
                document.addEventListener('click', function(e) {
                    if (!searchInput.contains(e.target) && !suggestDropdown.contains(e.target)) {
                        suggestDropdown.classList.add('hidden');
                    }
                });
            }
        });
    </script>
</body>
</html>
