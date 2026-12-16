<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Pertanyaan Baru - ASK UBAYA</title>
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
        .hero-pattern {
            background-color: #620B1F;
            background-image: 
                radial-gradient(circle at 100% 20%, rgba(138, 20, 48, 0.4) 0%, transparent 60%),
                linear-gradient(to right, rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 100% 100%, 36px 36px, 36px 36px;
        }
    </style>
</head>
<body class="text-gray-800 antialiased min-h-screen flex flex-col justify-between">

    <!-- Header Navigation -->
    <header class="bg-white/95 backdrop-blur sticky top-0 z-40 border-b border-gray-150 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('mahasiswa.index', ['nrp' => $nrp]) }}" class="flex items-center gap-2.5 group">
                <img src="{{ asset('images/logo.png') }}" alt="Logo ASK UBAYA" class="w-9 h-9 rounded-xl shadow-xs group-hover:scale-105 transition-transform">
                <div class="flex flex-col">
                    <span class="text-base font-black tracking-tight text-gray-900 group-hover:text-[#7C1224] transition-colors leading-none">ASK UBAYA</span>
                    <span class="text-[8.5px] font-bold text-gray-400 tracking-[0.22em] uppercase mt-0.5">STUDENT KNOWLEDGE</span>
                </div>
            </a>

            <a href="{{ route('mahasiswa.index', ['nrp' => $nrp]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border border-gray-200 text-xs font-semibold text-gray-700 bg-white hover:bg-gray-50 transition shadow-2xs">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali ke Beranda</span>
            </a>
        </div>
    </header>

    <main class="flex-grow pb-16">
        <!-- Hero Banner -->
        <section class="hero-pattern text-white py-10 px-4 sm:px-6 lg:px-8 shadow-inner">
            <div class="max-w-3xl mx-auto text-center">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-white/90 text-[11px] font-semibold tracking-wider uppercase mb-3">
                    <span class="text-amber-300">✦</span>
                    <span>LAYANAN BANTUAN MAHASISWA</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight leading-tight mb-2">
                    Ajukan Pertanyaan Baru
                </h1>
                <p class="text-xs sm:text-sm text-rose-100/90 max-w-xl mx-auto leading-relaxed">
                    Jawaban yang kamu cari belum tersedia? Kirimkan pertanyaanmu langsung ke tim Data Entry fakultas atau pusat universitas untuk dijawab dan dijadikan panduan resmi.
                </p>
            </div>
        </section>

        <!-- Form Card Container -->
        <section class="max-w-2xl mx-auto px-4 sm:px-6 -mt-6">
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-gray-200 shadow-xl shadow-gray-200/50">

                @if ($errors->any())
                    <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm space-y-1">
                        <div class="font-bold flex items-center gap-1.5 text-rose-900 mb-1">
                            <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            <span>Mohon lengkapi formulir dengan benar:</span>
                        </div>
                        <ul class="list-disc pl-5 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('mahasiswa.ajukan.store') }}" method="POST" onsubmit="saveNrpToStorage()" class="space-y-6">
                    @csrf

                    <!-- Section 1: Identitas Mahasiswa (NRP) -->
                    <div class="space-y-2">
                        <label for="nrp" class="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                            Nomor Registrasi Pokok (NRP) <span class="text-rose-600">*</span>
                        </label>
                        <div class="relative">
                            <input 
                                type="text" 
                                id="nrp" 
                                name="nrp" 
                                maxlength="9" 
                                required
                                value="{{ old('nrp', $nrp) }}"
                                placeholder="Contoh: 160421001"
                                oninput="detectFaculty(this.value)"
                                class="w-full px-4 py-3 rounded-2xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#7C1224] text-sm font-bold tracking-wider text-gray-900 bg-gray-50/50 focus:bg-white transition"
                            >
                            <div class="absolute right-3.5 top-3.5 text-xs font-mono text-gray-400" id="nrp-counter">
                                {{ strlen(old('nrp', $nrp)) }}/9
                            </div>
                        </div>

                        <!-- Fakultas Detection Card Banner -->
                        <div id="faculty-detect-banner" class="p-3.5 rounded-2xl border transition-all duration-200 {{ $fakultasMahasiswa ? 'bg-emerald-50/80 border-emerald-200 text-emerald-900' : 'bg-gray-50 border-gray-200 text-gray-600' }}">
                            <div class="flex items-center gap-2">
                                <span class="text-base" id="faculty-detect-icon">
                                    {{ $fakultasMahasiswa ? '🎓' : 'ℹ️' }}
                                </span>
                                <div>
                                    <div class="text-[11px] uppercase font-bold tracking-wider text-gray-400" id="faculty-detect-title">
                                        Fakultas Terdeteksi
                                    </div>
                                    <div class="text-sm font-extrabold text-gray-900 mt-0.5" id="faculty-detect-name">
                                        {{ $namaFakultasMahasiswa ?? 'Ketik 9 digit NRP untuk mendeteksi fakultasmu' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Tujuan Pengiriman Pertanyaan -->
                    <div class="space-y-3 pt-2">
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                            Pilih Unit Tujuan Pengajuan <span class="text-rose-600">*</span>
                        </label>
                        <p class="text-xs text-gray-500 leading-relaxed -mt-1">
                            Pilih apakah pertanyaanmu berkaitan khusus dengan fakultasmu atau urusan umum universitas.
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <!-- Option 1: Ke Fakultas Mahasiswa -->
                            <label class="relative flex flex-col p-4 rounded-2xl border border-gray-200 cursor-pointer hover:border-[#7C1224] transition bg-white has-[:checked]:border-[#7C1224] has-[:checked]:bg-rose-50/40 has-[:checked]:ring-1 has-[:checked]:ring-[#7C1224]">
                                <div class="flex items-start justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="text-lg">🎓</span>
                                        <span class="text-xs font-extrabold text-gray-900" id="label-target-fakultas">
                                            {{ $namaFakultasMahasiswa ? 'Ke ' . $namaFakultasMahasiswa : 'Ke Fakultas Mahasiswa' }}
                                        </span>
                                    </div>
                                    <input 
                                        type="radio" 
                                        name="tujuan_unit" 
                                        value="fakultas" 
                                        {{ old('tujuan_unit', $tujuanDefault ?? 'fakultas') === 'fakultas' ? 'checked' : '' }}
                                        class="text-[#7C1224] focus:ring-[#7C1224] h-4 w-4 mt-0.5"
                                    >
                                </div>
                                <span class="text-[11px] text-gray-500 mt-2 leading-relaxed">
                                    Urusan spesifik prodi, kurikulum, dosen wali, laboratorium, dan ujian fakultas.
                                </span>
                            </label>

                            <!-- Option 2: Ke Unit Umum (Pusat UBAYA) -->
                            <label class="relative flex flex-col p-4 rounded-2xl border border-gray-200 cursor-pointer hover:border-[#7C1224] transition bg-white has-[:checked]:border-[#7C1224] has-[:checked]:bg-rose-50/40 has-[:checked]:ring-1 has-[:checked]:ring-[#7C1224]">
                                <div class="flex items-start justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="text-lg">🏛️</span>
                                        <span class="text-xs font-extrabold text-gray-900">
                                            Ke Unit Umum (Pusat UBAYA)
                                        </span>
                                    </div>
                                    <input 
                                        type="radio" 
                                        name="tujuan_unit" 
                                        value="umum" 
                                        {{ old('tujuan_unit', $tujuanDefault ?? '') === 'umum' ? 'checked' : '' }}
                                        class="text-[#7C1224] focus:ring-[#7C1224] h-4 w-4 mt-0.5"
                                    >
                                </div>
                                <span class="text-[11px] text-gray-500 mt-2 leading-relaxed">
                                    Kebijakan kampus luas, beasiswa universitas, keuangan & UKS/UPP, perpustakaan, atau wisuda.
                                </span>
                            </label>
                        </div>
                    </div>

                    <!-- Section 3: Email Mahasiswa -->
                    <div class="pt-2">
                        <label for="email_mahasiswa" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                            Email Mahasiswa (Aktif) <span class="text-rose-600">*</span>
                        </label>
                        <input 
                            type="email" 
                            id="email_mahasiswa" 
                            name="email_mahasiswa" 
                            required
                            readonly
                            value="{{ old('email_mahasiswa') }}" 
                            placeholder="Terisi otomatis setelah NRP valid"
                            class="w-full px-4 py-2.5 rounded-xl border border-gray-200 bg-blue-50 text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#7C1224] text-xs sm:text-sm"
                        >
                        <p class="mt-1 text-[11px] text-gray-400">Email otomatis dibuat dari NRP dan digunakan untuk balasan personal.</p>
                    </div>

                    <!-- Section 4: Isi Pertanyaan -->
                    <div class="space-y-1.5 pt-2">
                        <label for="isi_pertanyaan" class="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                            Isi Pertanyaan yang Ingin Diajukan <span class="text-rose-600">*</span>
                        </label>
                        <p class="text-xs text-gray-400">
                            Tuliskan pertanyaan dengan jelas dan detail agar tim Data Entry dapat menyusun jawaban yang tepat.
                        </p>
                        <textarea 
                            id="isi_pertanyaan" 
                            name="isi_pertanyaan" 
                            rows="5" 
                            required
                            placeholder="Contoh: Bagaimana prosedur pengajuan surat pengantar kerja praktik jika perusahaan meminta format khusus dari fakultas?"
                            class="w-full px-4 py-3 rounded-2xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#7C1224] text-xs sm:text-sm text-gray-900 resize-y"
                        >{{ old('isi_pertanyaan', $prefilledPertanyaan ?? '') }}</textarea>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="pt-4 flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-gray-150">
                        <a 
                            href="{{ route('mahasiswa.index', ['nrp' => $nrp]) }}" 
                            class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-gray-200 hover:bg-gray-50 text-gray-600 font-bold text-xs text-center transition"
                        >
                            Batal
                        </a>
                        <button 
                            type="submit" 
                            class="w-full sm:w-auto px-7 py-3 rounded-xl bg-[#7C1224] hover:bg-[#5C0A19] text-white font-extrabold text-xs sm:text-sm transition shadow-md shadow-maroon-base/30 active:scale-95 inline-flex items-center justify-center gap-2"
                        >
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                            </svg>
                            <span>Kirim Pertanyaan ke Tim Unit</span>
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-200 py-4">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-xs text-gray-500 font-medium">
            &copy; {{ date('Y') }} Universitas Surabaya · Direktorat Administrasi Akademik
        </div>
    </footer>

    <!-- Script Live Faculty Detection -->
    <script>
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

        function updateEmailFromNrp(nrp) {
            const emailInput = document.getElementById('email_mahasiswa');
            const clean = nrp.replace(/\D/g, '');

            emailInput.value = clean.length === 9 && facultyMapping[clean.substring(0, 2)]
                ? `s${clean}@student.ubaya.ac.id`
                : '';
        }

        function detectFaculty(val) {
            const clean = val.replace(/\D/g, '');
            const counter = document.getElementById('nrp-counter');
            if (counter) counter.innerText = `${clean.length}/9`;
            updateEmailFromNrp(clean);

            if (clean.length === 9 && facultyMapping[clean.substring(0, 2)]) {
                localStorage.setItem('askubaya_nrp', clean);
            }

            const banner = document.getElementById('faculty-detect-banner');
            const icon = document.getElementById('faculty-detect-icon');
            const title = document.getElementById('faculty-detect-title');
            const name = document.getElementById('faculty-detect-name');
            const radioFakultasLabel = document.getElementById('label-target-fakultas');

            if (clean.length >= 2) {
                const prefix = clean.substring(0, 2);
                const facName = facultyMapping[prefix];

                if (facName) {
                    banner.className = 'p-3.5 rounded-2xl border transition-all duration-200 bg-emerald-50/80 border-emerald-200 text-emerald-900';
                    icon.innerText = '🎓';
                    title.innerText = 'FAKULTAS TERDETEKSI (KODE ' + prefix + ')';
                    name.innerText = facName;
                    if (radioFakultasLabel) {
                        radioFakultasLabel.innerText = 'Ke ' + facName;
                    }
                    return;
                } else {
                    banner.className = 'p-3.5 rounded-2xl border transition-all duration-200 bg-amber-50 border-amber-200 text-amber-900';
                    icon.innerText = '⚠️';
                    title.innerText = 'KODE FAKULTAS TIDAK DIKENAL';
                    name.innerText = `Awalan "${prefix}" bukan kode fakultas resmi UBAYA (11-19)`;
                    if (radioFakultasLabel) {
                        radioFakultasLabel.innerText = 'Ke Fakultas Mahasiswa';
                    }
                    return;
                }
            }

            banner.className = 'p-3.5 rounded-2xl border transition-all duration-200 bg-gray-50 border-gray-200 text-gray-600';
            icon.innerText = 'ℹ️';
            title.innerText = 'Fakultas Terdeteksi';
            name.innerText = 'Ketik 9 digit NRP untuk mendeteksi fakultasmu';
            if (radioFakultasLabel) {
                radioFakultasLabel.innerText = 'Ke Fakultas Mahasiswa';
            }
        }

        function saveNrpToStorage() {
            const nrpVal = (document.getElementById('nrp')?.value || '').replace(/\D/g, '');
            if (nrpVal.length === 9 && facultyMapping[nrpVal.substring(0, 2)]) {
                localStorage.setItem('askubaya_nrp', nrpVal);
            }
        }

        const NRP_IDLE_TIMEOUT_MS = 5 * 60 * 1000; // 5 menit
        let nrpIdleTimer = null;
        let lastNrpActivityPersist = 0;

        function clearExpiredNrp() {
            localStorage.removeItem('askubaya_nrp');
            localStorage.removeItem('askubaya_nrp_last_activity');

            const nrpInput = document.getElementById('nrp');
            if (nrpInput) {
                nrpInput.value = '';
                detectFaculty('');
            }
            const emailInput = document.getElementById('email_mahasiswa');
            if (emailInput) {
                emailInput.value = '';
            }

            const currentUrl = new URL(window.location.href);
            if (currentUrl.searchParams.has('nrp')) {
                currentUrl.searchParams.delete('nrp');
                window.history.replaceState({}, '', currentUrl.toString());
            }

            document.querySelectorAll('a[href*="nrp="]').forEach(link => {
                const linkUrl = new URL(link.href, window.location.origin);
                linkUrl.searchParams.delete('nrp');
                link.href = linkUrl.toString();
            });

            fetch('{{ route('mahasiswa.resetSesi') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            }).catch(() => {});
        }

        function isNrpExpired() {
            const lastActivity = Number(localStorage.getItem('askubaya_nrp_last_activity') || '0');
            return lastActivity > 0 && (Date.now() - lastActivity) >= NRP_IDLE_TIMEOUT_MS;
        }

        function resetNrpIdleTimer() {
            const nrpInput = document.getElementById('nrp');
            if (!nrpInput || !nrpInput.value.trim()) return;

            const now = Date.now();
            if (now - lastNrpActivityPersist > 1000) {
                localStorage.setItem('askubaya_nrp_last_activity', String(now));
                lastNrpActivityPersist = now;
            }
            if (nrpIdleTimer) clearTimeout(nrpIdleTimer);
            nrpIdleTimer = setTimeout(() => {
                clearExpiredNrp();
            }, NRP_IDLE_TIMEOUT_MS);
        }

        document.addEventListener('DOMContentLoaded', function() {
            const nrpInput = document.getElementById('nrp');
            if (nrpInput) {
                if (nrpInput.value.trim() && isNrpExpired()) {
                    clearExpiredNrp();
                } else {
                    detectFaculty(nrpInput.value);
                    if (nrpInput.value.trim()) {
                        if (!localStorage.getItem('askubaya_nrp_last_activity')) {
                            localStorage.setItem('askubaya_nrp_last_activity', String(Date.now()));
                        }
                        resetNrpIdleTimer();
                    }
                }
            }

            ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click', 'input'].forEach(evt => {
                window.addEventListener(evt, resetNrpIdleTimer, { passive: true });
            });

            document.addEventListener('visibilitychange', () => {
                const nrpEl = document.getElementById('nrp');
                if (document.visibilityState === 'visible' && nrpEl && nrpEl.value.trim() && isNrpExpired()) {
                    clearExpiredNrp();
                }
            });
        });
    </script>
</body>
</html>