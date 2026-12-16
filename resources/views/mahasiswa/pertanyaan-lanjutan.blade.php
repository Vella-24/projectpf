<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pertanyaan Lanjutan - ASK UBAYA</title>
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
            <a href="{{ route('mahasiswa.index', array_filter(['nrp' => $nrp])) }}" class="flex items-center gap-2.5 group">
                <img src="{{ asset('images/logo.png') }}" alt="Logo ASK UBAYA" class="w-9 h-9 rounded-xl shadow-xs group-hover:scale-105 transition-transform">
                <div class="flex flex-col">
                    <span class="text-base font-black tracking-tight text-gray-900 group-hover:text-[#7C1224] transition-colors leading-none">ASK UBAYA</span>
                    <span class="text-[8.5px] font-bold text-gray-400 tracking-[0.22em] uppercase mt-0.5">STUDENT KNOWLEDGE</span>
                </div>
            </a>

            <a href="{{ route('mahasiswa.index', array_filter(['nrp' => $nrp])) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border border-gray-200 text-xs font-semibold text-gray-700 bg-white hover:bg-gray-50 transition shadow-2xs">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali ke FAQ</span>
            </a>
        </div>
    </header>

    <main class="flex-grow pb-16">
        <!-- Hero Banner -->
        <section class="hero-pattern text-white py-9 px-4 sm:px-6 lg:px-8 shadow-inner">
            <div class="max-w-3xl mx-auto text-center">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-white/90 text-[11px] font-semibold tracking-wider uppercase mb-3">
                    <span class="text-amber-300">✦</span>
                    <span>TINDAK LANJUT JAWABAN</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight leading-tight mb-2">
                    Ajukan Pertanyaan Lebih Lanjut
                </h1>
                <p class="text-xs sm:text-sm text-rose-100/90 max-w-xl mx-auto leading-relaxed">
                    Jawaban yang ada belum menyelesaikan kendalamu? Jelaskan detail pertanyaanmu agar tim pengelola unit dapat memberikan penjelasan resmi tambahan.
                </p>
            </div>
        </section>

        <!-- Form Card Container -->
        <section class="max-w-2xl mx-auto px-4 sm:px-6 -mt-6">
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-gray-200 shadow-xl shadow-gray-200/50">

                <!-- Alert Error / Mismatch Session Notification -->
                @if ($errors->any())
                    <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm space-y-1">
                        <div class="font-bold flex items-center gap-1.5 text-rose-900 mb-1">
                            <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            <span>Periksa kembali isian formulir:</span>
                        </div>
                        <ul class="list-disc pl-5 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Section A: Informasi FAQ yang Sedang Ditanyakan -->
                <div class="mb-6 p-4 sm:p-5 rounded-2xl bg-rose-50/40 border border-rose-100 space-y-2.5">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <span class="text-[10px] font-extrabold tracking-wider uppercase text-[#7C1224] bg-white px-2.5 py-1 rounded-full border border-rose-200">
                            {{ $pertanyaan->kategori->nama_kategori ?? 'UMUM' }}
                        </span>

                        <span class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full border {{ $pertanyaan->badge_class }}">
                            @if(empty($pertanyaan->fakultas) || $pertanyaan->fakultas === 'umum')
                                🏛️ Unit Umum (Pusat)
                            @else
                                🎓 {{ $pertanyaan->nama_fakultas }}
                            @endif
                        </span>
                    </div>

                    <h3 class="text-sm sm:text-base font-extrabold text-gray-900 leading-snug">
                        {{ $pertanyaan->judul_pertanyaan }}
                    </h3>

                    <!-- Ringkasan Jawaban FAQ Asal -->
                    <div class="pt-2 border-t border-rose-100/70 text-xs text-gray-600 leading-relaxed line-clamp-3">
                        {{ $pertanyaan->isi_jawaban }}
                    </div>
                </div>

                <!-- FORM PENGAJUAN PERTANYAAN LANJUTAN -->
                <form id="formPertanyaanLanjutan" action="{{ route('mahasiswa.pertanyaanLanjutan.store') }}" method="POST" onsubmit="handleFormSubmit(event)" class="space-y-6">
                    @csrf
                    <input type="hidden" name="pertanyaan_id" value="{{ $pertanyaan->id }}">

                    <!-- Hidden FAQ Metadata untuk validasi JavaScript -->
                    <input type="hidden" id="faq-fakultas-kode" value="{{ $pertanyaan->fakultas ?? 'umum' }}">
                    <input type="hidden" id="faq-fakultas-nama" value="{{ $pertanyaan->nama_fakultas }}">
                    <input type="hidden" id="faq-is-umum" value="{{ (empty($pertanyaan->fakultas) || $pertanyaan->fakultas === 'umum') ? '1' : '0' }}">

                    <!-- Section 1: Identifikasi NRP Mahasiswa -->
                    <div class="space-y-2">
                        <label for="nrp" class="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                            Nomor Registrasi Pokok (NRP) 9 Digit <span class="text-rose-600">*</span>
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
                                oninput="handleNrpInput(this.value)"
                                class="w-full px-4 py-3 rounded-2xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#7C1224] text-sm font-bold tracking-wider text-gray-900 bg-gray-50/50 focus:bg-white transition"
                            >
                            <div class="absolute right-3.5 top-3.5 text-xs font-mono text-gray-400" id="nrp-counter">
                                {{ strlen(old('nrp', $nrp)) }}/9
                            </div>
                        </div>

                        <!-- Banner Status Validasi Kecocokan Unit -->
                        <div id="unit-status-banner" class="p-4 rounded-2xl border transition-all duration-200">
                            <!-- Diisi secara dinamis oleh JavaScript -->
                        </div>
                    </div>

                    <!-- Section 2: Email Mahasiswa -->
                    <div>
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
                            class="w-full px-4 py-2.5 rounded-xl border border-gray-200 bg-blue-50 text-gray-900 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-[#7C1224]"
                        >
                        <p class="mt-1 text-[11px] text-gray-400">Email otomatis dibuat dari NRP dan digunakan untuk balasan personal.</p>
                    </div>

                    <!-- Section 3: Pertanyaan Lanjutan -->
                    <div class="space-y-1.5">
                        <label for="isi_pertanyaan" class="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                            Pertanyaan Lebih Lanjut yang Ingin Ditanyakan <span class="text-rose-600">*</span>
                        </label>
                        <p class="text-xs text-gray-400">
                            Jelaskan secara spesifik poin apa pada jawaban di atas yang masih membingungkan atau belum sesuai dengan kondisimu.
                        </p>
                        <textarea 
                            id="isi_pertanyaan" 
                            name="isi_pertanyaan" 
                            rows="5" 
                            required
                            placeholder="Tuliskan pertanyaan lanjutanmu di sini..."
                            class="w-full px-4 py-3 rounded-2xl border border-gray-200 focus:outline-none focus:ring-2 focus:ring-[#7C1224] text-xs sm:text-sm text-gray-900 resize-y"
                        >{{ old('isi_pertanyaan') }}</textarea>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="pt-4 flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-gray-150">
                        <a 
                            href="{{ route('mahasiswa.index', array_filter(['nrp' => $nrp])) }}" 
                            class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-gray-200 hover:bg-gray-50 text-gray-600 font-bold text-xs text-center transition"
                        >
                            Batal
                        </a>
                        <button 
                            type="submit" 
                            id="btnSubmitPertanyaan"
                            class="w-full sm:w-auto px-7 py-3 rounded-xl bg-[#7C1224] hover:bg-[#5C0A19] text-white font-extrabold text-xs sm:text-sm transition shadow-md shadow-maroon-base/30 active:scale-95 inline-flex items-center justify-center gap-2"
                        >
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                            </svg>
                            <span>Kirim Pertanyaan Lanjutan</span>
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

    <!-- Script Matching & LocalStorage Synchronization -->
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

        const faqFakultasKode = document.getElementById('faq-fakultas-kode').value;
        const faqFakultasNama = document.getElementById('faq-fakultas-nama').value;
        const faqIsUmum = document.getElementById('faq-is-umum').value === '1';

        let isMismatchDetected = false;

        function updateEmailFromNrp(nrp) {
            const emailInput = document.getElementById('email_mahasiswa');
            const clean = nrp.replace(/\D/g, '');

            emailInput.value = clean.length === 9 && facultyMapping[clean.substring(0, 2)]
                ? `s${clean}@student.ubaya.ac.id`
                : '';
        }

        function handleNrpInput(val) {
            const clean = val.replace(/\D/g, '');
            const counter = document.getElementById('nrp-counter');
            if (counter) counter.innerText = `${clean.length}/9`;
            updateEmailFromNrp(clean);

            const banner = document.getElementById('unit-status-banner');
            const submitBtn = document.getElementById('btnSubmitPertanyaan');

            // Simpan ke localStorage jika valid 9 digit
            if (clean.length === 9 && facultyMapping[clean.substring(0, 2)]) {
                localStorage.setItem('askubaya_nrp', clean);
            }

            if (clean.length < 2) {
                isMismatchDetected = false;
                banner.className = 'p-3.5 rounded-2xl border transition-all duration-200 bg-gray-50 border-gray-200 text-gray-600';
                banner.innerHTML = `
                    <div class="flex items-center gap-2">
                        <span class="text-base">ℹ️</span>
                        <div class="text-xs">
                            <span class="font-bold text-gray-800">Masukkan 9 digit NRP</span> untuk memverifikasi asal fakultasmu.
                        </div>
                    </div>
                `;
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
                return;
            }

            const prefix = clean.substring(0, 2);
            const mhsFakultasNama = facultyMapping[prefix];

            if (!mhsFakultasNama) {
                isMismatchDetected = true;
                banner.className = 'p-3.5 rounded-2xl border transition-all duration-200 bg-amber-50 border-amber-200 text-amber-900';
                banner.innerHTML = `
                    <div class="flex items-start gap-2.5">
                        <span class="text-base shrink-0 mt-0.5">⚠️</span>
                        <div class="text-xs">
                            <div class="font-bold text-amber-950">Awalan NRP "${prefix}" Tidak Dikenali</div>
                            <div class="text-amber-800 mt-0.5">Dua digit awal NRP harus sesuai dengan kode fakultas UBAYA (11 - 19).</div>
                        </div>
                    </div>
                `;
                return;
            }

            // KASUS 1: FAQ adalah bertipe UMUM
            if (faqIsUmum) {
                isMismatchDetected = false;
                banner.className = 'p-3.5 rounded-2xl border transition-all duration-200 bg-emerald-50/90 border-emerald-200 text-emerald-900';
                banner.innerHTML = `
                    <div class="flex items-start gap-2.5">
                        <span class="text-base shrink-0 mt-0.5">🏛️</span>
                        <div class="text-xs leading-relaxed">
                            <span class="font-extrabold text-emerald-950">Terverifikasi: ${mhsFakultasNama}</span>
                            <div class="text-emerald-800 mt-0.5">
                                Pertanyaan ini berlabel <strong>Umum</strong> dan berlaku universal. Pertanyaan lanjutanmu akan langsung dikirim ke tim <strong>Data Entry Unit Umum (Pusat)</strong>.
                            </div>
                        </div>
                    </div>
                `;
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
                return;
            }

            // KASUS 2: FAQ khusus FAKULTAS TERTENTU
            if (prefix === faqFakultasKode) {
                // COCOK (MATCH)
                isMismatchDetected = false;
                banner.className = 'p-3.5 rounded-2xl border transition-all duration-200 bg-emerald-50/90 border-emerald-200 text-emerald-900';
                banner.innerHTML = `
                    <div class="flex items-start gap-2.5">
                        <span class="text-base shrink-0 mt-0.5">🎓</span>
                        <div class="text-xs leading-relaxed">
                            <span class="font-extrabold text-emerald-950">Fakultas Cocok: ${mhsFakultasNama}</span>
                            <div class="text-emerald-800 mt-0.5">
                                Asal fakultasmu sesuai dengan FAQ ini. Pertanyaan lanjutanmu akan langsung diteruskan ke antrean <strong>Data Entry ${mhsFakultasNama}</strong>.
                            </div>
                        </div>
                    </div>
                `;
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            } else {
                // TIDAK COCOK (MISMATCH) - TAHAN PENGIRIMAN & SEDIAKAN TOMBOL PINTAS
                isMismatchDetected = true;
                const currentQuestionText = encodeURIComponent(document.getElementById('isi_pertanyaan')?.value || '');
                const redirectUrl = `{{ route('mahasiswa.ajukan') }}?nrp=${clean}&pertanyaan=${currentQuestionText}&tujuan=fakultas`;

                banner.className = 'p-4 rounded-2xl border transition-all duration-200 bg-amber-50 border-amber-300 text-amber-950 shadow-xs';
                banner.innerHTML = `
                    <div class="flex items-start gap-3">
                        <span class="text-xl shrink-0 mt-0.5">⚠️</span>
                        <div class="text-xs space-y-2">
                            <div>
                                <span class="font-extrabold uppercase tracking-wide text-amber-900">Perhatian: Pertanyaan Khusus ${faqFakultasNama}</span>
                                <p class="text-amber-800 mt-1 leading-relaxed">
                                    FAQ ini memuat aturan yang berlaku spesifik untuk mahasiswa <strong>${faqFakultasNama}</strong>. Karena kamu terdaftar di <strong>${mhsFakultasNama}</strong>, aturan atau prosedur ujian/akademik di fakultasmu kemungkinan berbeda.
                                </p>
                            </div>
                            <div class="pt-1">
                                <a href="${redirectUrl}" id="linkPintasMismatch" 
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#7C1224] hover:bg-[#5C0A19] text-white text-[11px] font-bold transition shadow-xs">
                                    <span>Ajukan pertanyaan baru ke ${mhsFakultasNama} saja</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>
                `;

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
                }
            }
        }

        function handleFormSubmit(e) {
            const nrpInput = document.getElementById('nrp');
            const cleanNrp = (nrpInput?.value || '').replace(/\D/g, '');

            if (cleanNrp.length === 9 && facultyMapping[cleanNrp.substring(0, 2)]) {
                localStorage.setItem('askubaya_nrp', cleanNrp);
            }

            if (isMismatchDetected) {
                e.preventDefault();
                alert(`Pengiriman ditahan: Pertanyaan ini khusus untuk mahasiswa ${faqFakultasNama}. Silakan gunakan tombol pintas untuk mengajukan ke fakultasmu.`);
                return false;
            }
        }

        // Sinkronisasi teks pertanyaan pada link pintas saat mahasiswa mengetik
        document.getElementById('isi_pertanyaan')?.addEventListener('input', function() {
            const linkPintas = document.getElementById('linkPintasMismatch');
            if (linkPintas) {
                const cleanNrp = (document.getElementById('nrp')?.value || '').replace(/\D/g, '');
                linkPintas.href = `{{ route('mahasiswa.ajukan') }}?nrp=${cleanNrp}&pertanyaan=${encodeURIComponent(this.value)}&tujuan=fakultas`;
            }
        });

        const NRP_IDLE_TIMEOUT_MS = 5 * 60 * 1000; // 5 menit
        let nrpIdleTimer = null;
        let lastNrpActivityPersist = 0;

        function clearExpiredNrp() {
            localStorage.removeItem('askubaya_nrp');
            localStorage.removeItem('askubaya_nrp_last_activity');

            const nrpInput = document.getElementById('nrp');
            if (nrpInput) {
                nrpInput.value = '';
                handleNrpInput('');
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

        // Inisialisasi saat halaman dimuat
        document.addEventListener('DOMContentLoaded', function() {
            const nrpInput = document.getElementById('nrp');
            if (nrpInput) {
                if (nrpInput.value.trim() && isNrpExpired()) {
                    clearExpiredNrp();
                } else {
                    // Jalankan validasi untuk NRP yang sudah terisi dari halaman utama.
                    handleNrpInput(nrpInput.value);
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
