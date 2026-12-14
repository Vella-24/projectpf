@extends($layoutView)

@section('title', 'Dashboard Akademik & Laporan - ASK UBAYA')
@section('page_title', 'Dashboard Akademik & Laporan')

@section('content')
@php
    $filters = $report['filters'];
    $scopeMode = $filters['scope_mode'] ?? 'semua';
    $kpis = $report['kpis'];
    $relevansi = $report['relevansi_kategori'];
    $perluPerbaikan = $report['pertanyaan_perlu_perbaikan'];
    $ringkasanTujuan = $report['ringkasan_unit_tujuan'];
    $sebaranUmum = $report['sebaran_umum'] ?? [];
    $analitikKanal = $report['analitik_kanal'] ?? [];
    $trenHarian = $report['tren_harian'] ?? [];
    $topKeywords = $report['top_keywords'];
    $topFaqs = $report['top_faqs'];
    $topPenanya = $report['top_penanya'];
    $logPertanyaan = $report['log_pertanyaan'];

    $exportBaseParams = array_filter([
        'unit' => $isValidator ? null : $filters['unit'],
        'start_date' => $filters['start_date'],
        'end_date' => $filters['end_date'],
        'periode' => $filters['periode'],
    ], fn ($v) => $v !== null && $v !== '');
@endphp

<div class="space-y-6">

    <!-- Header Halaman & Tombol Ekspor Laporan -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
                    Dashboard Akademik &amp; Laporan
                </h2>
                @if($isValidator)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-rose-50 text-[#741228] border border-rose-200 shadow-2xs">
                        {{ $userUnit === 'umum' ? '🏛️ Unit Umum (Pusat)' : '🎓 ' . $namaUserUnit }}
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-indigo-50 text-indigo-800 border border-indigo-200 shadow-2xs">
                        🌐 Cakupan: {{ $filters['unit_label'] }}
                    </span>
                @endif
            </div>
            <p class="text-xs sm:text-sm text-gray-500 mt-1 font-medium">
                @if($isValidator)
                    Pantau relevansi FAQ, kepuasan mahasiswa, pencarian populer, dan log pertanyaan masuk khusus untuk unit tanggung jawab Anda.
                @else
                    Evaluasi kinerja layanan ASK UBAYA lintas fakultas &amp; unit penunjang, tingkat kepuasan informasi, serta ekspor laporan manajerial.
                @endif
            </p>
        </div>

        <!-- Tombol Export Laporan PDF -->
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route($exportRoute, $exportBaseParams) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#741228] hover:bg-[#5e0d1f] text-white text-xs font-bold shadow-xs transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                </svg>
                <span>Export PDF</span>
            </a>
        </div>
    </div>

    <!-- Bar Filter (Periode Tanggal dan Filter Unit Khusus Super Admin) -->
    <form method="GET" action="{{ route($dashboardRoute) }}" class="bg-white rounded-2xl border border-gray-100 shadow-2xs p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-gray-100">
            <div class="flex items-center gap-1.5 flex-wrap text-[11px] font-bold">
                <span class="text-gray-400 uppercase tracking-wider mr-1">Periode Cepat:</span>
                @foreach(['7' => '7 Hari', '30' => '30 Hari', '90' => '90 Hari', 'semua' => 'Semua Waktu'] as $pKey => $pLabel)
                    @php
                        $isActivePeriode = ($filters['periode'] === (string) $pKey) || ($filters['periode'] === '' && $pKey === '30' && $filters['start_date'] !== '');
                    @endphp
                    <a href="{{ route($dashboardRoute, array_filter(['periode' => $pKey, 'unit' => $isValidator ? null : $filters['unit']])) }}"
                       class="px-2.5 py-1 rounded-lg border transition {{ $isActivePeriode ? 'bg-[#741228] text-white border-[#741228]' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100' }}">
                        {{ $pLabel }}
                    </a>
                @endforeach
            </div>
            <span class="text-[11px] text-gray-500 font-semibold">
                Rentang aktif: <strong class="text-gray-800">{{ $filters['periode_label'] }}</strong>
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 {{ $isValidator ? 'lg:grid-cols-3' : 'lg:grid-cols-4' }} gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $filters['start_date'] }}"
                       class="w-full px-3 py-2 rounded-xl border border-gray-200 bg-gray-50/70 text-xs font-semibold text-gray-800 focus:bg-white focus:outline-none focus:border-[#741228]">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $filters['end_date'] }}"
                       class="w-full px-3 py-2 rounded-xl border border-gray-200 bg-gray-50/70 text-xs font-semibold text-gray-800 focus:bg-white focus:outline-none focus:border-[#741228]">
            </div>

            @if(!$isValidator)
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-1">Unit / Fakultas</label>
                    <select name="unit" class="w-full px-3 py-2 rounded-xl border border-gray-200 bg-gray-50/70 text-xs font-semibold text-gray-800 focus:bg-white focus:outline-none focus:border-[#741228]">
                        <option value="semua" {{ $filters['unit'] === 'semua' ? 'selected' : '' }}>Semua Fakultas &amp; Unit Pusat</option>
                        <option value="umum" {{ $filters['unit'] === 'umum' ? 'selected' : '' }}>Unit Umum (Pusat / Penunjang)</option>
                        @foreach($report['daftar_fakultas'] as $kode => $nama)
                            <option value="{{ $kode }}" {{ $filters['unit'] === (string) $kode ? 'selected' : '' }}>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="flex items-center gap-2">
                <button type="submit"
                        class="flex-1 px-4 py-2 rounded-xl bg-[#741228] hover:bg-[#5e0d1f] text-white text-xs font-bold transition shadow-xs cursor-pointer">
                    Terapkan
                </button>
                <a href="{{ route($dashboardRoute) }}"
                   class="px-3.5 py-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-xs font-bold text-gray-600 transition">
                    Reset
                </a>
            </div>
        </div>
    </form>

    <!-- Kartu Ringkasan Utama (KPI Cards) -->
    <div class="grid grid-cols-1 {{ $scopeMode === 'fakultas' ? 'md:grid-cols-3' : 'sm:grid-cols-2 xl:grid-cols-4' }} gap-4">
        <!-- KPI 1: Sesi Unik -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-2xs p-5 flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-gray-400">Kunjungan Layanan KMS</p>
                <p class="text-2xl sm:text-3xl font-black text-gray-900 mt-1.5">{{ number_format($kpis['total_kunjungan']) }}</p>
                <p class="text-xs text-gray-500 mt-1 font-medium">Pengunjung / sesi unik (NRP &amp; non-NRP)</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-sky-50 text-sky-600 border border-sky-100 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
        </div>

        <!-- KPI 2: Total Pertanyaan Diajukan Mahasiswa -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-2xs p-5 flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-gray-400">Pertanyaan Diajukan Mhs</p>
                <p class="text-2xl sm:text-3xl font-black text-gray-900 mt-1.5">{{ number_format($kpis['total_pertanyaan_diajukan']) }}</p>
                <p class="text-xs text-gray-500 mt-1 font-medium">
                    <span class="text-emerald-700 font-bold">{{ $kpis['pertanyaan_selesai'] }} selesai</span>
                    &bull;
                    <span class="text-amber-700 font-bold">{{ $kpis['pertanyaan_menunggu'] }} aktif</span>
                </p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                </svg>
            </div>
        </div>

        <!-- KPI 3: Tingkat Kepuasan & Kegunaan Informasi -->
        @php
            $satColor = $kpis['feedback_total'] === 0 ? 'text-gray-800' : ($kpis['tingkat_kepuasan'] >= 80 ? 'text-emerald-700' : ($kpis['tingkat_kepuasan'] >= 60 ? 'text-amber-700' : 'text-rose-700'));
        @endphp
        <div class="bg-white rounded-2xl border border-gray-100 shadow-2xs p-5 space-y-2">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-gray-400">Tingkat Kepuasan Info</p>
                    <p class="text-2xl sm:text-3xl font-black mt-1.5 {{ $satColor }}">{{ $kpis['tingkat_kepuasan'] }}%</p>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 10h4.764a2 2 0 011.789 2.894l-3.5 7A2 2 0 0115.263 21h-4.017c-.163 0-.326-.02-.485-.06L7 20m7-10V5a2 2 0 00-2-2h-.095c-.5 0-.905.405-.905.905 0 .714-.211 1.412-.608 2.006L7 11v9m7-10h-2M7 20H5a2 2 0 01-2-2v-6a2 2 0 012-2h2.5" />
                    </svg>
                </div>
            </div>
            <div class="w-full h-1.5 rounded-full bg-rose-100 overflow-hidden">
                <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $kpis['feedback_total'] > 0 ? $kpis['tingkat_kepuasan'] : 0 }}%"></div>
            </div>
            <p class="text-[11px] text-gray-500 font-medium">
                <strong class="text-emerald-700">{{ $kpis['feedback_ya'] }} Ya</strong> vs <strong class="text-rose-700">{{ $kpis['feedback_tidak'] }} Tidak Membantu</strong>
            </p>
        </div>

        @if($scopeMode !== 'fakultas')
            <!-- KPI 4: Fakultas / Unit Paling Aktif Bertanya -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-2xs p-5 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-gray-400">Fakultas Paling Aktif</p>
                    <p class="text-base sm:text-lg font-extrabold text-gray-900 mt-1.5 leading-snug line-clamp-2">
                        {{ $kpis['fakultas_teraktif']['nama'] }}
                    </p>
                    <p class="text-xs text-gray-500 mt-1 font-medium">
                        <strong class="text-[#741228]">{{ $kpis['fakultas_teraktif']['total_pertanyaan'] }} pertanyaan</strong>
                        @if($kpis['fakultas_teraktif']['total_pertanyaan'] > 0)
                            ({{ $kpis['fakultas_teraktif']['persentase'] }}%)
                        @endif
                    </p>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-rose-50 text-[#741228] border border-rose-100 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
            </div>
        @endif
    </div>

    <!-- Bagian 1: Evaluasi Relevansi Kategori & FAQ Prioritas Perbaikan (Tanpa Duplikasi) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 bg-white rounded-2xl border border-gray-100 shadow-2xs p-5 space-y-4">
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-gray-900">Laporan Relevansi &amp; Kepuasan Kategori</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Perbandingan klik "Ya" vs "Tidak Membantu" per kategori untuk mendeteksi konten yang perlu dibenahi.</p>
                </div>
            </div>

            <div class="overflow-x-auto border border-gray-100 rounded-xl">
                <table class="w-full text-left text-xs text-gray-700">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-[10px] font-extrabold uppercase tracking-wider text-gray-400">
                            <th class="py-3 px-4">Kategori</th>
                            <th class="py-3 px-4 min-w-[180px]">Perbandingan Ya vs Tidak</th>
                            <th class="py-3 px-3 text-right">Kepuasan</th>
                            <th class="py-3 px-4 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($relevansi as $row)
                            @php
                                $yaPctBar = $row['total'] > 0 ? round(($row['ya'] / $row['total']) * 100, 1) : 0;
                                $tidakPctBar = $row['total'] > 0 ? max(0, round(100 - $yaPctBar, 1)) : 0;
                            @endphp
                            <tr class="hover:bg-gray-50/70 transition">
                                <td class="py-3 px-4 font-bold text-gray-900">{{ $row['nama_kategori'] }}</td>
                                <td class="py-3 px-4">
                                    <div class="w-full h-2 rounded-full bg-gray-100 overflow-hidden flex">
                                        @if($row['total'] > 0)
                                            <div class="h-full bg-emerald-500" style="width: {{ $yaPctBar }}%"></div>
                                            <div class="h-full bg-rose-500" style="width: {{ $tidakPctBar }}%"></div>
                                        @endif
                                    </div>
                                    <div class="flex items-center justify-between text-[11px] mt-1 font-semibold">
                                        <span class="text-emerald-700">{{ $row['ya'] }} Ya</span>
                                        <span class="{{ $row['tidak'] > 0 ? 'text-rose-700 font-bold' : 'text-gray-400' }}">{{ $row['tidak'] }} Tidak Membantu</span>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-right font-extrabold text-gray-900 whitespace-nowrap">{{ $row['kepuasan_pct'] }}%</td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $row['badge_class'] }}">
                                        {{ $row['status_relevansi'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-gray-400">Belum ada kategori terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-2xl border border-gray-100 shadow-2xs p-5 space-y-4">
            <div>
                <h3 class="text-sm sm:text-base font-extrabold text-gray-900">FAQ Prioritas Evaluasi ("Tidak Membantu")</h3>
                <p class="text-xs text-gray-400 mt-0.5">Daftar pertanyaan spesifik dengan klik "Tidak Membantu" terbanyak untuk segera ditinjau ulang.</p>
            </div>

            @if(!empty($perluPerbaikan))
                <div class="space-y-2.5">
                    @foreach($perluPerbaikan as $bad)
                        <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-rose-50/40 border border-rose-100 text-xs">
                            <div class="min-w-0">
                                <p class="font-bold text-gray-900 line-clamp-2">{{ $bad['judul_pertanyaan'] }}</p>
                                <p class="text-[11px] text-gray-500 mt-1">
                                    {{ $bad['kategori_nama'] }} &bull; {{ $bad['unit_nama'] }}
                                </p>
                                <p class="text-[11px] mt-0.5">
                                    <span class="text-rose-700 font-extrabold">{{ $bad['tidak'] }} Tidak Membantu</span>
                                    <span class="text-gray-400">vs</span>
                                    <span class="text-emerald-700 font-bold">{{ $bad['ya'] }} Ya</span>
                                    <span class="text-gray-500">({{ $bad['kepuasan_pct'] }}% puas)</span>
                                </p>
                            </div>
                            <a href="{{ route('pertanyaan.show', $bad['id']) }}"
                               class="shrink-0 px-3 py-1.5 rounded-lg bg-white border border-rose-200 text-[#741228] font-bold text-[11px] hover:bg-rose-50 transition">
                                Periksa &rarr;
                            </a>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="p-6 rounded-xl border border-emerald-100 bg-emerald-50/40 text-center space-y-1">
                    <p class="text-xs font-extrabold text-emerald-800">Tidak Ada FAQ Bermasalah</p>
                    <p class="text-[11px] text-emerald-700/80">Belum ada pertanyaan yang mendapat klik "Tidak Membantu" pada filter ini.</p>
                </div>
            @endif
        </div>
    </div>

    <!-- Bagian 2: Beban Pertanyaan per Unit (Lanjutan vs Ajukan Baru) & Sebaran ke Unit Umum -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        @if($scopeMode === 'fakultas')
            <div class="lg:col-span-6 bg-white rounded-2xl border border-gray-100 shadow-2xs p-5 space-y-4">
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-gray-900">Sesi Layanan KMS {{ $filters['unit_label'] }}</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Tren sesi unik mahasiswa serta pertanyaan yang masuk khusus pada fakultas ini.</p>
                </div>
                <div class="relative h-60">
                    <canvas id="chartTrenFakultas"></canvas>
                </div>
                <div class="overflow-x-auto border border-gray-100 rounded-xl max-h-72 overflow-y-auto">
                    <table class="w-full text-left text-xs text-gray-700">
                        <thead class="sticky top-0 bg-gray-50 border-b border-gray-100">
                            <tr class="text-[10px] font-extrabold uppercase tracking-wider text-gray-400">
                                <th class="py-2.5 px-4">Tanggal / Periode</th>
                                <th class="py-2.5 px-3 text-center">Sesi Unik</th>
                                <th class="py-2.5 px-4 text-center">Pertanyaan Masuk</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($trenHarian as $tr)
                                <tr class="hover:bg-gray-50/70">
                                    <td class="py-2.5 px-4 font-bold text-gray-900">{{ $tr['label'] }}</td>
                                    <td class="py-2.5 px-3 text-center font-semibold">{{ $tr['kunjungan'] }}</td>
                                    <td class="py-2.5 px-4 text-center font-bold text-[#741228]">{{ $tr['pertanyaan'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-6 text-center text-gray-400">Belum ada aktivitas layanan pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="lg:col-span-6 bg-white rounded-2xl border border-gray-100 shadow-2xs p-5 space-y-4">
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-gray-900">Kanal &amp; Tindak Lanjut Pertanyaan</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Sumber pertanyaan mahasiswa internal {{ $filters['unit_label'] }} serta status penyelesaiannya.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div class="p-3.5 rounded-xl border border-rose-100 bg-rose-50/40">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#741228]">Lanjutan FAQ</span>
                            <span class="text-xs font-black text-gray-900">{{ $analitikKanal['lanjutan_pct'] ?? 0 }}%</span>
                        </div>
                        <p class="text-lg font-black text-gray-900 mt-1">{{ $analitikKanal['lanjutan_count'] ?? 0 }} tanya</p>
                        <p class="text-[11px] text-gray-500 mt-0.5">Dari klik "Tidak Membantu" pada FAQ unit ini.</p>
                    </div>
                    <div class="p-3.5 rounded-xl border border-sky-100 bg-sky-50/40">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-sky-700">Ajukan Baru</span>
                            <span class="text-xs font-black text-gray-900">{{ $analitikKanal['ajukan_pct'] ?? 0 }}%</span>
                        </div>
                        <p class="text-lg font-black text-gray-900 mt-1">{{ $analitikKanal['ajukan_count'] ?? 0 }} tanya</p>
                        <p class="text-[11px] text-gray-500 mt-0.5">Topik baru diajukan langsung ke fakultas.</p>
                    </div>
                </div>

                <div class="overflow-x-auto border border-gray-100 rounded-xl">
                    <table class="w-full text-left text-xs text-gray-700">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100 text-[10px] font-extrabold uppercase tracking-wider text-gray-400">
                                <th class="py-2.5 px-4">Tindak Lanjut Penanganan</th>
                                <th class="py-2.5 px-3 text-center">Jumlah</th>
                                <th class="py-2.5 px-4 text-right">Porsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($analitikKanal['tindak_lanjut_rows'] ?? [] as $tl)
                                <tr class="hover:bg-gray-50/70">
                                    <td class="py-2.5 px-4">
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $tl['badge_class'] }}">
                                            {{ $tl['label'] }}
                                        </span>
                                        <p class="text-[11px] text-gray-400 mt-1">{{ $tl['keterangan'] }}</p>
                                    </td>
                                    <td class="py-2.5 px-3 text-center font-extrabold text-gray-900">{{ $tl['total'] }}</td>
                                    <td class="py-2.5 px-4 text-right font-bold text-gray-700">{{ $tl['persentase'] }}%</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-6 text-center text-gray-400">Belum ada pertanyaan masuk pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @elseif($scopeMode === 'umum')
            <div class="lg:col-span-5 bg-white rounded-2xl border border-gray-100 shadow-2xs p-5 space-y-4">
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-gray-900">Kanal &amp; Tindak Lanjut Unit Umum (Pusat)</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Sumber pertanyaan yang masuk ke Unit Umum dan status penanganannya oleh Data Entry Pusat.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div class="p-3.5 rounded-xl border border-rose-100 bg-rose-50/40">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#741228]">Lanjutan FAQ Umum</span>
                            <span class="text-xs font-black text-gray-900">{{ $analitikKanal['lanjutan_pct'] ?? 0 }}%</span>
                        </div>
                        <p class="text-lg font-black text-gray-900 mt-1">{{ $analitikKanal['lanjutan_count'] ?? 0 }} tanya</p>
                        <p class="text-[11px] text-gray-500 mt-0.5">Klik "Tidak Membantu" pada FAQ Umum.</p>
                    </div>
                    <div class="p-3.5 rounded-xl border border-sky-100 bg-sky-50/40">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-sky-700">Ajukan Baru ke Pusat</span>
                            <span class="text-xs font-black text-gray-900">{{ $analitikKanal['ajukan_pct'] ?? 0 }}%</span>
                        </div>
                        <p class="text-lg font-black text-gray-900 mt-1">{{ $analitikKanal['ajukan_count'] ?? 0 }} tanya</p>
                        <p class="text-[11px] text-gray-500 mt-0.5">Pertanyaan baru langsung ke Pusat.</p>
                    </div>
                </div>

                <div class="overflow-x-auto border border-gray-100 rounded-xl">
                    <table class="w-full text-left text-xs text-gray-700">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100 text-[10px] font-extrabold uppercase tracking-wider text-gray-400">
                                <th class="py-2.5 px-4">Tindak Lanjut</th>
                                <th class="py-2.5 px-3 text-center">Jumlah</th>
                                <th class="py-2.5 px-4 text-right">Porsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($analitikKanal['tindak_lanjut_rows'] ?? [] as $tl)
                                <tr class="hover:bg-gray-50/70">
                                    <td class="py-2.5 px-4">
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $tl['badge_class'] }}">
                                            {{ $tl['label'] }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3 text-center font-extrabold text-gray-900">{{ $tl['total'] }}</td>
                                    <td class="py-2.5 px-4 text-right font-bold text-gray-700">{{ $tl['persentase'] }}%</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-6 text-center text-gray-400">Belum ada pertanyaan masuk pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="lg:col-span-7 bg-white rounded-2xl border border-gray-100 shadow-2xs p-5 space-y-4">
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-gray-900">Sebaran Fakultas Penanya ke Unit Umum</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Memetakan fakultas asal mahasiswa yang paling banyak mengajukan pertanyaan ke Unit Umum (Pusat).</p>
                </div>

                @if(!empty($sebaranUmum))
                    @php $topUmum = $sebaranUmum[0]; @endphp
                    <div class="p-3.5 rounded-xl border border-indigo-100 bg-indigo-50/40 flex items-center justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-700">Fakultas Paling Sering Bertanya ke Unit Umum</p>
                            <p class="text-sm font-black text-gray-900 mt-0.5">{{ $topUmum['asal_nama'] }}</p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-white border border-indigo-200 text-xs font-extrabold text-indigo-800 shrink-0">
                            {{ $topUmum['total'] }} tanya ({{ $topUmum['persentase'] }}%)
                        </span>
                    </div>
                @endif

                <div class="overflow-x-auto border border-gray-100 rounded-xl max-h-80 overflow-y-auto">
                    <table class="w-full text-left text-xs text-gray-700">
                        <thead class="sticky top-0 bg-gray-50 border-b border-gray-100">
                            <tr class="text-[10px] font-extrabold uppercase tracking-wider text-gray-400">
                                <th class="py-2.5 px-4">Asal Fakultas &rarr; Unit Umum</th>
                                <th class="py-2.5 px-3 text-center">Lanjutan FAQ</th>
                                <th class="py-2.5 px-3 text-center">Ajukan Baru</th>
                                <th class="py-2.5 px-3 text-center">Selesai</th>
                                <th class="py-2.5 px-4 text-right">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($sebaranUmum as $su)
                                <tr class="hover:bg-gray-50/70">
                                    <td class="py-2.5 px-4 font-bold text-gray-900">{{ $su['asal_nama'] }}</td>
                                    <td class="py-2.5 px-3 text-center font-semibold text-[#741228]">{{ $su['lanjutan_count'] }}</td>
                                    <td class="py-2.5 px-3 text-center font-semibold text-sky-700">{{ $su['ajukan_count'] }}</td>
                                    <td class="py-2.5 px-3 text-center font-semibold text-emerald-700">{{ $su['selesai_count'] }}</td>
                                    <td class="py-2.5 px-4 text-right font-bold text-gray-900">{{ $su['total'] }} <span class="text-gray-400 font-normal">({{ $su['persentase'] }}%)</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-gray-400">Belum ada pertanyaan lintas fakultas ke Unit Umum pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="lg:col-span-7 bg-white rounded-2xl border border-gray-100 shadow-2xs p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold text-gray-900">Beban Pertanyaan per Unit (Lanjutan vs Ajukan Baru)</h3>
                        <p class="text-xs text-gray-400 mt-0.5">Rekap pertanyaan lanjutan (klik "Tidak Membantu") &amp; pengajuan pertanyaan baru di setiap fakultas maupun Unit Umum.</p>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0 text-[11px] font-bold">
                        <span class="px-2.5 py-1 rounded-lg bg-rose-50 text-[#741228] border border-rose-200">
                            Lanjutan: {{ $analitikKanal['lanjutan_count'] ?? 0 }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 border border-sky-200">
                            Ajukan Baru: {{ $analitikKanal['ajukan_count'] ?? 0 }}
                        </span>
                    </div>
                </div>

                <div class="overflow-x-auto border border-gray-100 rounded-xl max-h-96 overflow-y-auto">
                    <table class="w-full text-left text-xs text-gray-700">
                        <thead class="sticky top-0 bg-gray-50 border-b border-gray-100">
                            <tr class="text-[10px] font-extrabold uppercase tracking-wider text-gray-400">
                                <th class="py-2.5 px-4">Unit / Fakultas Tujuan</th>
                                <th class="py-2.5 px-3 text-center">Lanjutan FAQ</th>
                                <th class="py-2.5 px-3 text-center">Ajukan Baru</th>
                                <th class="py-2.5 px-3 text-center">Selesai</th>
                                <th class="py-2.5 px-4 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($ringkasanTujuan as $rt)
                                <tr class="hover:bg-gray-50/70">
                                    <td class="py-2.5 px-4">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-gray-900">{{ $rt['unit_nama'] }}</span>
                                            @if($rt['is_umum'])
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">Lintas Fakultas</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 text-center font-bold {{ $rt['lanjutan_count'] > 0 ? 'text-[#741228]' : 'text-gray-400' }}">{{ $rt['lanjutan_count'] }}</td>
                                    <td class="py-2.5 px-3 text-center font-bold {{ $rt['ajukan_count'] > 0 ? 'text-sky-700' : 'text-gray-400' }}">{{ $rt['ajukan_count'] }}</td>
                                    <td class="py-2.5 px-3 text-center font-semibold {{ $rt['selesai_count'] > 0 ? 'text-emerald-700' : 'text-gray-400' }}">{{ $rt['selesai_count'] }}</td>
                                    <td class="py-2.5 px-4 text-right font-black text-gray-900">{{ $rt['total'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="lg:col-span-5 bg-white rounded-2xl border border-gray-100 shadow-2xs p-5 space-y-4">
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-gray-900">Asal Fakultas Penanya ke Unit Umum (Pusat)</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Mengetahui fakultas mana yang paling banyak bertanya lintas fakultas ke Unit Umum (Pusat).</p>
                </div>

                @if(!empty($sebaranUmum))
                    @php $topUmum = $sebaranUmum[0]; @endphp
                    <div class="p-3.5 rounded-xl border border-indigo-100 bg-indigo-50/40 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-700">Terbanyak Bertanya ke Unit Umum</p>
                            <p class="text-sm font-black text-gray-900 mt-0.5 truncate">{{ $topUmum['asal_nama'] }}</p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-white border border-indigo-200 text-xs font-extrabold text-indigo-800 shrink-0">
                            {{ $topUmum['total'] }} tanya ({{ $topUmum['persentase'] }}%)
                        </span>
                    </div>
                @endif

                <div class="overflow-x-auto border border-gray-100 rounded-xl max-h-80 overflow-y-auto">
                    <table class="w-full text-left text-xs text-gray-700">
                        <thead class="sticky top-0 bg-gray-50 border-b border-gray-100">
                            <tr class="text-[10px] font-extrabold uppercase tracking-wider text-gray-400">
                                <th class="py-2.5 px-4">Fakultas Asal &rarr; Umum</th>
                                <th class="py-2.5 px-3 text-center">Lanjutan</th>
                                <th class="py-2.5 px-3 text-center">Baru</th>
                                <th class="py-2.5 px-4 text-right">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($sebaranUmum as $su)
                                <tr class="hover:bg-gray-50/70">
                                    <td class="py-2.5 px-4 font-bold text-gray-900">{{ $su['asal_nama'] }}</td>
                                    <td class="py-2.5 px-3 text-center font-semibold text-[#741228]">{{ $su['lanjutan_count'] }}</td>
                                    <td class="py-2.5 px-3 text-center font-semibold text-sky-700">{{ $su['ajukan_count'] }}</td>
                                    <td class="py-2.5 px-4 text-right font-bold text-gray-900">{{ $su['total'] }} <span class="text-gray-400 font-normal">({{ $su['persentase'] }}%)</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-gray-400">Belum ada pertanyaan masuk ke Unit Umum (Pusat) pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    <!-- Bagian 3: Top Pertanyaan Sering Ditanyakan (FAQ Populer) & Kata Kunci -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-5 bg-white rounded-2xl border border-gray-100 shadow-2xs p-5 space-y-3">
            <div>
                <h3 class="text-sm sm:text-base font-extrabold text-gray-900">Kata Kunci Paling Sering Dicari</h3>
                <p class="text-xs text-gray-400 mt-0.5">Daftar topik pencarian terbanyak oleh mahasiswa.</p>
            </div>
            <div class="divide-y divide-gray-100 border border-gray-100 rounded-xl">
                @forelse($topKeywords as $idx => $kw)
                    <div class="px-4 py-2.5 flex items-center justify-between gap-3 text-xs hover:bg-gray-50/70">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-5 h-5 rounded-full bg-rose-50 text-[#741228] font-extrabold text-[10px] flex items-center justify-center shrink-0">
                                {{ $idx + 1 }}
                            </span>
                            <div class="min-w-0">
                                <p class="font-bold text-gray-900 truncate">"{{ $kw['kata_kunci'] }}"</p>
                                <p class="text-[10px] text-gray-400">Terakhir: {{ $kw['terakhir_dicari'] }}</p>
                            </div>
                        </div>
                        <span class="shrink-0 px-2.5 py-0.5 rounded-full bg-gray-100 text-gray-800 font-extrabold text-[11px]">
                            {{ $kw['jumlah_cari'] }}x
                        </span>
                    </div>
                @empty
                    <div class="py-8 text-center text-xs text-gray-400">Belum ada kata kunci pencarian tercatat pada periode ini.</div>
                @endforelse
            </div>
        </div>

        <div class="lg:col-span-7 bg-white rounded-2xl border border-gray-100 shadow-2xs p-5 space-y-3">
            <div>
                <h3 class="text-sm sm:text-base font-extrabold text-gray-900">Top Pertanyaan Sering Ditanyakan (FAQ Populer)</h3>
                <p class="text-xs text-gray-400 mt-0.5">FAQ dengan total interaksi terbanyak (dibuka mahasiswa, feedback, &amp; pertanyaan lanjutan).</p>
            </div>
            <div class="overflow-x-auto border border-gray-100 rounded-xl">
                <table class="w-full text-left text-xs text-gray-700">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-100 text-[10px] font-extrabold uppercase tracking-wider text-gray-400">
                            <th class="py-2.5 px-4">Judul FAQ</th>
                            <th class="py-2.5 px-3">Unit / Kategori</th>
                            <th class="py-2.5 px-3 text-center">Interaksi</th>
                            <th class="py-2.5 px-4 text-right">Kepuasan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($topFaqs as $faq)
                            <tr class="hover:bg-gray-50/70">
                                <td class="py-2.5 px-4">
                                    <a href="{{ route('pertanyaan.show', $faq['id']) }}" class="font-bold text-gray-900 hover:text-[#741228] line-clamp-2">
                                        {{ $faq['judul_pertanyaan'] }}
                                    </a>
                                </td>
                                <td class="py-2.5 px-3">
                                    <p class="text-[11px] font-semibold text-gray-800">{{ $faq['nama_fakultas'] }}</p>
                                    <p class="text-[10px] text-gray-400">{{ $faq['nama_kategori'] }}</p>
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <span class="font-extrabold text-[#741228]">{{ $faq['total_interaksi'] }}</span>
                                    <p class="text-[10px] text-gray-400">{{ $faq['lanjutan_count'] }} lanjutan</p>
                                </td>
                                <td class="py-2.5 px-4 text-right font-bold text-emerald-700">{{ $faq['kepuasan_pct'] }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-gray-400">Belum ada interaksi FAQ tercatat pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Bagian 4: Log & Riwayat Pertanyaan Mahasiswa (Top Penanya) -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-2xs p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="text-sm sm:text-base font-extrabold text-gray-900">Log &amp; Riwayat Pertanyaan Mahasiswa (Top Penanya)</h3>
                <p class="text-xs text-gray-400 mt-0.5">NRP mahasiswa paling aktif bertanya beserta asal fakultas, jenis pertanyaan, kanal, dan status penyelesaiannya.</p>
            </div>
        </div>

        @if(!empty($topPenanya))
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach(array_slice($topPenanya, 0, 4) as $idx => $tp)
                    <div class="p-3.5 rounded-xl border border-rose-100 bg-rose-50/30 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-black font-mono text-[#741228]">#{{ $idx + 1 }} &bull; NRP {{ $tp['nrp'] }}</span>
                            <span class="px-2 py-0.5 rounded-full bg-white border border-rose-200 text-[10px] font-extrabold text-gray-800">{{ $tp['total_pertanyaan'] }}x tanya</span>
                        </div>
                        <p class="text-[11px] text-gray-500 truncate">{{ $tp['asal_fakultas'] }}</p>
                        <p class="text-[10px] text-gray-400 truncate">Kanal utama: {{ $tp['kanal_utama'] }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="overflow-x-auto border border-gray-100 rounded-xl">
            <table class="w-full text-left text-xs text-gray-700">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-[10px] font-extrabold uppercase tracking-wider text-gray-400">
                        <th class="py-3 px-4 whitespace-nowrap">NRP</th>
                        <th class="py-3 px-4 whitespace-nowrap">Asal Fakultas</th>
                        <th class="py-3 px-4 min-w-[240px]">Isi &amp; Jenis Pertanyaan</th>
                        <th class="py-3 px-4 whitespace-nowrap">Kanal yang Dipilih</th>
                        <th class="py-3 px-4 text-center whitespace-nowrap">Status Penyelesaian</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Tanggal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($logPertanyaan as $log)
                        @php
                            $stBadge = match ($log['status']) {
                                \App\Models\PertanyaanLanjutan::DIJAWAB => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                \App\Models\PertanyaanLanjutan::SEDANG_DITANGANI => 'bg-sky-50 text-sky-700 border-sky-200',
                                \App\Models\PertanyaanLanjutan::DITUTUP => 'bg-gray-100 text-gray-700 border-gray-200',
                                default => 'bg-amber-50 text-amber-800 border-amber-200',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50/70 transition">
                            <td class="py-3 px-4">
                                <p class="font-mono font-extrabold text-gray-900">{{ $log['nrp'] }}</p>
                            </td>
                            <td class="py-3 px-4 font-semibold text-gray-800">{{ $log['asal_fakultas'] }}</td>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-1.5 mb-1 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-gray-100 text-gray-700">{{ $log['jenis'] }}</span>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-[#741228]">{{ $log['kategori_nama'] }}</span>
                                </div>
                                <p class="text-xs text-gray-800 line-clamp-2">{{ $log['isi_pertanyaan'] }}</p>
                            </td>
                            <td class="py-3 px-4">
                                <p class="text-xs font-bold text-gray-800">{{ $log['kanal_label'] }}</p>
                                <p class="text-[11px] text-gray-500">Tujuan: {{ $log['unit_tujuan'] }}</p>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $stBadge }}">
                                    {{ $log['status_label'] }}
                                </span>
                                @if($log['tindak_lanjut_label'] !== '-')
                                    <p class="text-[10px] text-gray-400 mt-0.5">{{ $log['tindak_lanjut_label'] }}</p>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right text-[11px] text-gray-500 whitespace-nowrap">{{ $log['created_at'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-gray-400">Belum ada riwayat pertanyaan mahasiswa pada filter terpilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logPertanyaan && $logPertanyaan->hasPages())
            <div class="pt-2">
                {{ $logPertanyaan->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@section('scripts')
@if($scopeMode === 'fakultas')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    const trenData = @json($trenHarian);
    const ctxTren = document.getElementById('chartTrenFakultas');
    if (ctxTren) {
        new Chart(ctxTren, {
            type: 'bar',
            data: {
                labels: trenData.map(t => t.label),
                datasets: [
                    {
                        label: 'Sesi Unik',
                        data: trenData.map(t => t.kunjungan),
                        backgroundColor: 'rgba(116, 18, 40, 0.85)',
                        borderRadius: 6
                    },
                    {
                        label: 'Pertanyaan Masuk',
                        data: trenData.map(t => t.pertanyaan),
                        backgroundColor: 'rgba(245, 158, 11, 0.85)',
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0, font: { size: 11 } } },
                    x: { ticks: { font: { size: 10 } } }
                }
            }
        });
    }
});
</script>
@endif
@endsection
