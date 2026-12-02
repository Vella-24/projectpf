@extends('layouts.validator')

@section('title', 'Antrean Validasi - ASK UBAYA')
@section('page_title', 'Antrean Validasi')

@php
    $activeStatus = (string) ($status ?? 'perlu_ditinjau');
    if (!in_array($activeStatus, ['perlu_ditinjau', 'menunggu_data_entry'], true)) {
        $activeStatus = 'perlu_ditinjau';
    }

    $pertanyaanItems = $pertanyaans->map(function($p) {
        $categoryName = $p->kategori->nama_kategori ?? 'Umum';
        $authorName = $p->user->name ?? 'Kontributor';
        $timeString = '-';
        if ($p->created_at) {
            if ($p->created_at->isToday()) {
                $timeString = 'Hari ini, ' . $p->created_at->format('H:i');
            } elseif ($p->created_at->isYesterday()) {
                $timeString = 'Kemarin, ' . $p->created_at->format('H:i');
            } else {
                $timeString = $p->created_at->format('d M, H:i');
            }
        }

        $isUmum = !$p->fakultas || $p->fakultas === 'umum';

        $riwayatTerbaru = $p->riwayatJawaban->first();
        $jawabanLama = $riwayatTerbaru ? $riwayatTerbaru->jawaban_lama : null;
        $hasRevisi = !empty($jawabanLama);
        $isPembaruan = $p->status_pembaruan === \App\Models\Pertanyaan::STATUS_PEMBARUAN_MENUNGGU;
        $isPerluPembaruan = $p->status_pembaruan === \App\Models\Pertanyaan::STATUS_PEMBARUAN_PERLU;
        $isRejectedInitial = (int) $p->status === \App\Models\Pertanyaan::DITOLAK;
        $isMenungguDE = $isPerluPembaruan || $isRejectedInitial;

        $deAssigneeText = null;
        if ($isPerluPembaruan) {
            if ($p->pembaruanDitanganiOlehUser) {
                $deAssigneeText = 'Sedang dikerjakan oleh ' . $p->pembaruanDitanganiOlehUser->name;
            } elseif ($p->targetDataEntry) {
                $deAssigneeText = 'Ditugaskan ke ' . $p->targetDataEntry->name . ' (belum diambil)';
            } else {
                $deAssigneeText = 'Menunggu diambil di Antrean Bersama Unit';
            }
        } elseif ($isRejectedInitial) {
            $creatorIsActiveDE = $p->user
                && $p->user->role === 'data_entry'
                && $p->user->status === \App\Models\User::STATUS_AKTIF;
            $deAssigneeText = $creatorIsActiveDE
                ? 'Menunggu revisi dari ' . $p->user->name
                : 'Masuk Antrean Bersama Unit (Menunggu Revisi DE)';
        }

        $statusLabel = match (true) {
            $isPembaruan => 'Pembaruan Diajukan',
            $isPerluPembaruan => 'Perlu Pembaruan DE',
            $isRejectedInitial => 'Menunggu Revisi DE',
            (int) $p->status === 1 => 'Perlu Ditinjau',
            (int) $p->status === 2 => 'Disetujui',
            (int) $p->status === 0 => 'Draft',
            default => 'Tidak Diketahui',
        };

        return [
            'id' => $p->id,
            'kategori' => $categoryName,
            'kategori_upper' => strtoupper($categoryName),
            'judul' => $p->judul_pertanyaan,
            'jawaban' => $p->isi_jawaban,
            'jawaban_lama' => $jawabanLama,
            'has_revisi' => $hasRevisi,
            'revisi_user' => $riwayatTerbaru && $riwayatTerbaru->user ? $riwayatTerbaru->user->name : null,
            'revisi_waktu' => $riwayatTerbaru && $riwayatTerbaru->created_at ? $riwayatTerbaru->created_at->isoFormat('D MMMM Y, HH:mm') : null,
            'total_revisi' => $p->riwayatJawaban ? $p->riwayatJawaban->count() : 0,
            'status' => $p->status,
            'status_pembaruan' => $p->status_pembaruan,
            'is_pembaruan' => $isPembaruan,
            'is_perlu_pembaruan' => $isPerluPembaruan,
            'is_rejected_initial' => $isRejectedInitial,
            'is_menunggu_de' => $isMenungguDE,
            'de_assignee_text' => $deAssigneeText,
            'draft_jawaban' => $p->draft_jawaban,
            'draft_tags' => $p->draft_tags,
            'existing_tags' => $p->tags ? $p->tags->pluck('nama_tag')->values() : collect(),
            'catatan_pembaruan' => $p->catatan_pembaruan,
            'pembaruan_oleh' => $p->pembaruanDimintaOlehUser->name ?? 'Validator / Super Admin',
            'pembaruan_penyusun' => $p->pembaruanDiperbaruiOlehUser->name ?? $authorName,
            'validator_id' => $p->validator_id,
            'validator_name' => $p->validator->name ?? null,
            'boleh_review' => !$isMenungguDE
                && ((int) $p->status === 1 || $isPembaruan)
                && $p->validator_id !== null
                && (int) $p->validator_id === (int) session('user.id'),
            'status_label' => $statusLabel,
            'user' => $authorName,
            'catatan' => $isRejectedInitial ? ($p->catatan_validator ?? '') : '',
            'waktu' => $timeString,
            'update_url' => route('validator.updateStatus', $p->id),
            'fakultas' => $p->fakultas ?? 'umum',
            'nama_fakultas' => $p->nama_fakultas ?? 'Umum (Semua Mahasiswa)',
            'is_umum' => $isUmum,
            'import_batch_id' => $p->import_batch_id,
            'import_batch_name' => $p->importBatch?->nama_file,
            'can_bulk_approve' => !$isMenungguDE
                && !$isPembaruan
                && (int) $p->status === \App\Models\Pertanyaan::MENUNGGU_VALIDASI
                && ($p->validator_id === null || (int) $p->validator_id === (int) session('user.id')),
        ];
    })->values();

    $selectedId = (int) request('selected', 0);

    $firstItem = $pertanyaanItems->firstWhere('id', $selectedId)
        ?? $pertanyaanItems->first();
@endphp

@section('content')
    @include('validator.partials.nav-tabs', [
        'pageHeading' => 'Antrean Validasi',
        'pageSubheading' => 'Periksa pengajuan Q&A baru, revisi penolakan, serta usulan pembaruan kebijakan khusus unit Anda.',
        'userUnit' => $userUnit ?? session('user.unit', 'umum'),
        'namaUserUnit' => $namaUserUnit ?? \App\Helpers\FakultasHelper::getNamaByKode(session('user.unit', 'umum'), true),
        'totalPerluDitinjau' => $totalPerluDitinjau ?? null,
        'totalKontenTervalidasi' => $totalKontenTervalidasi ?? null,
    ])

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

    @if($activeStatus === 'perlu_ditinjau' && isset($pendingBatches) && $pendingBatches->isNotEmpty())
        <!-- Panel Pengajuan Hasil Import Excel (Tampilan Berkelompok + ACC Semua) -->
        <div class="bg-white rounded-2xl border border-emerald-200/80 shadow-sm p-4 sm:p-5 mb-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-start sm:items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold text-gray-900">
                            Pengajuan Hasil Import Excel ({{ $pendingBatches->count() }} Batch &bull; {{ $totalPendingImportItems ?? 0 }} Q&amp;A)
                        </h3>
                        <p class="text-xs text-gray-500">
                            Tinjau per kelompok batch atau per item di bawah, lalu setujui sekaligus dengan tombol <strong>ACC Semua</strong>.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if(!empty($selectedBatchId))
                        <a href="{{ route('validator.index', ['status' => 'perlu_ditinjau']) }}"
                           class="px-3.5 py-2 rounded-xl border border-gray-200 text-xs font-bold text-gray-700 hover:bg-gray-50 transition whitespace-nowrap">
                            Tampilkan Semua Antrean
                        </a>
                    @endif

                    <form action="{{ route('validator.bulkApprove') }}" method="POST"
                          onsubmit="return confirm('Setujui dan tayangkan seluruh {{ $totalPendingImportItems ?? 0 }} pertanyaan hasil import Excel di unit ini?');">
                        @csrf
                        <input type="hidden" name="mode" value="all_imports">
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-sm cursor-pointer whitespace-nowrap">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>ACC Semua ({{ $totalPendingImportItems ?? 0 }})</span>
                        </button>
                    </form>
                </div>
            </div>

            <div class="space-y-2.5">
                @foreach($pendingBatches as $batch)
                    @php
                        $isBatchActive = (int)($selectedBatchId ?? 0) === (int)$batch->id;
                    @endphp
                    <div class="rounded-xl border {{ $isBatchActive ? 'border-[#741228] bg-rose-50/30' : 'border-gray-100 bg-gray-50/70' }} p-3.5 space-y-3">
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2.5">
                            <div class="space-y-0.5">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs font-extrabold text-gray-900">📥 {{ $batch->nama_file }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                        {{ $batch->pending_count }} menunggu ACC
                                    </span>
                                    @if($isBatchActive)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#741228] text-white">
                                            Filter Aktif
                                        </span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-gray-500">
                                    Diunggah oleh <strong>{{ $batch->user->name ?? 'Data Entry' }}</strong>
                                    @if($batch->created_at)
                                        &bull; {{ $batch->created_at->isoFormat('D MMM Y, HH:mm') }}
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" onclick="toggleBatchPreview({{ $batch->id }})"
                                        class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-100 text-[11px] font-bold text-gray-700 transition cursor-pointer">
                                    Lihat Kelompok
                                </button>
                                <a href="{{ route('validator.index', ['status' => 'perlu_ditinjau', 'batch_id' => $batch->id]) }}"
                                   class="px-3 py-1.5 rounded-lg border {{ $isBatchActive ? 'border-[#741228] bg-[#741228] text-white' : 'border-gray-200 bg-white text-[#741228] hover:bg-rose-50' }} text-[11px] font-bold transition">
                                    {{ $isBatchActive ? 'Sedang Difilter' : 'Filter di Antrean' }}
                                </a>
                                <form action="{{ route('validator.bulkApprove') }}" method="POST"
                                      onsubmit="return confirm('ACC Semua {{ $batch->pending_count }} pertanyaan dari batch {{ addslashes($batch->nama_file) }}?');">
                                    @csrf
                                    <input type="hidden" name="mode" value="batch">
                                    <input type="hidden" name="batch_id" value="{{ $batch->id }}">
                                    <button type="submit"
                                            class="px-3 py-1.5 rounded-lg bg-[#741228] hover:bg-[#5e0d1f] text-white text-[11px] font-bold transition shadow-2xs cursor-pointer">
                                        ACC Semua Batch ({{ $batch->pending_count }})
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Rincian Kelompok Batch (Expandable) -->
                        <div id="batch-preview-{{ $batch->id }}" class="hidden bg-white rounded-xl border border-gray-100 divide-y divide-gray-100 max-h-56 overflow-y-auto">
                            @foreach($batch->pertanyaans as $bp)
                                <div class="px-3 py-2 flex items-center justify-between gap-3 text-xs hover:bg-gray-50">
                                    <div class="min-w-0 flex-1">
                                        <p class="font-bold text-gray-800 truncate">{{ $bp->judul_pertanyaan }}</p>
                                        <p class="text-[11px] text-gray-400 truncate">{{ $bp->kategori->nama_kategori ?? 'Umum' }} &bull; {{ \Illuminate\Support\Str::limit($bp->isi_jawaban, 80) }}</p>
                                        @if($bp->tags->isNotEmpty())
                                            <div class="mt-1 flex flex-wrap gap-1">
                                                @foreach($bp->tags as $bt)
                                                    <span class="text-[10px] px-1.5 py-0.5 rounded bg-gray-100 text-gray-600 font-semibold">#{{ $bt->nama_tag }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                    <a href="{{ route('validator.index', ['status' => 'perlu_ditinjau', 'batch_id' => $batch->id, 'selected' => $bp->id]) }}"
                                       class="shrink-0 text-[11px] font-bold text-[#741228] hover:underline">
                                        Periksa &rarr;
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Split-Pane Layout (Master-Detail 2 Kolom) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">
        
        <!-- Kolom Kiri: Daftar Pengajuan (lg:col-span-5) -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-gray-100 shadow-sm p-4 sm:p-5 flex flex-col">
            
            <!-- Search & Filter Controls -->
            <div class="space-y-3 mb-4">
                <!-- Search Input -->
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input type="text" id="searchInput" oninput="handleSearchInput(this.value)" onkeydown="handleSearchKey(event)"
                           value="{{ request('q') }}"
                           placeholder="Cari konten..."
                           class="w-full pl-9 pr-3.5 py-2.5 bg-gray-50/70 border border-gray-200 rounded-xl text-sm text-gray-800 placeholder-gray-400 focus:bg-white focus:outline-none focus:border-[#741228] focus:ring-2 focus:ring-[#741228]/15 transition">
                </div>

                <!-- Status Filter Dropdown (2 Pilihan Fokus Tugas Aktif) -->
                <div class="relative">
                    <select id="statusFilter" onchange="handleFilter(this.value)"
                            class="w-full appearance-none bg-gray-50/70 border border-gray-200 rounded-xl py-2.5 px-3.5 text-sm text-gray-700 font-medium focus:bg-white focus:outline-none focus:border-[#741228] focus:ring-2 focus:ring-[#741228]/15 transition cursor-pointer">
                        <option value="perlu_ditinjau" {{ $activeStatus === 'perlu_ditinjau' ? 'selected' : '' }}>
                            Perlu Ditinjau ({{ $totalPerluDitinjau ?? 0 }})
                        </option>
                        <option value="menunggu_data_entry" {{ $activeStatus === 'menunggu_data_entry' ? 'selected' : '' }}>
                            Menunggu Data Entry ({{ $totalMenungguDataEntry ?? 0 }})
                        </option>
                    </select>
                    <span class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </div>

                @if($activeStatus === 'perlu_ditinjau' && $pertanyaanItems->contains(fn($i) => $i['can_bulk_approve']))
                    <!-- Bar Aksi Centang & ACC Massal -->
                    <form id="bulkApproveSelectedForm" action="{{ route('validator.bulkApprove') }}" method="POST"
                          onsubmit="return submitBulkSelected(event);"
                          class="flex items-center justify-between gap-2 bg-gray-50 border border-gray-200/80 rounded-xl px-3 py-2 text-xs">
                        @csrf
                        <input type="hidden" name="mode" value="selected">
                        <div id="bulkSelectedInputs"></div>

                        <label class="inline-flex items-center gap-2 font-bold text-gray-700 cursor-pointer select-none">
                            <input type="checkbox" id="bulkSelectAll" onchange="toggleBulkSelectAll(this.checked)"
                                   class="rounded border-gray-300 text-[#741228] focus:ring-[#741228]">
                            <span>Pilih Semua</span>
                            <span id="bulkSelectedCount" class="text-[11px] font-semibold text-gray-400">(0)</span>
                        </label>

                        <button type="submit" id="btnBulkSelected" disabled
                                class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:bg-gray-200 disabled:text-gray-400 disabled:cursor-not-allowed text-white text-[11px] font-bold transition cursor-pointer">
                            ACC Terpilih
                        </button>
                    </form>
                @endif
            </div>

            <!-- List Card Container -->
            <div id="cardListContainer" class="space-y-2.5 max-h-[640px] overflow-y-auto pr-1">
                @forelse($pertanyaanItems as $index => $item)
                <div id="card-{{ $item['id'] }}" 
                     onclick="selectItem({{ $item['id'] }})"
                     data-id="{{ $item['id'] }}"
                     data-status="{{ $item['status'] }}"
                     data-judul="{{ strtolower($item['judul']) }}"
                     data-kategori="{{ strtolower($item['kategori']) }}"
                     data-user="{{ strtolower($item['user']) }}"
                     class="pertanyaan-card cursor-pointer p-4 rounded-xl transition-all duration-200 border {{ $firstItem && $firstItem['id'] == $item['id'] ? 'bg-[#FFF5F6] border-l-4 border-l-[#741228] border-t-rose-100 border-r-rose-100 border-b-rose-100 shadow-2xs' : 'bg-white hover:bg-gray-50/80 border-gray-100' }}">
                    
                    <!-- Top Meta: Checkbox + Status pill & Time -->
                    <div class="flex items-center justify-between mb-1.5 gap-2">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            @if($activeStatus === 'perlu_ditinjau' && $item['can_bulk_approve'])
                                <input type="checkbox" value="{{ $item['id'] }}"
                                       onclick="event.stopPropagation(); updateBulkSelection();"
                                       class="bulk-item-checkbox rounded border-gray-300 text-[#741228] focus:ring-[#741228] cursor-pointer mr-0.5"
                                       title="Pilih untuk ACC sekaligus">
                            @endif
                            @php
                                $pillColor = $item['is_pembaruan']
                                    ? 'text-purple-700 bg-purple-50'
                                    : ($item['is_perlu_pembaruan']
                                        ? 'text-orange-700 bg-orange-50'
                                        : ($item['is_rejected_initial']
                                            ? 'text-rose-700 bg-rose-50'
                                            : ((int)$item['status'] === 1 ? 'text-amber-700 bg-amber-50' : 'text-emerald-700 bg-emerald-50')));
                                $dotColor = $item['is_pembaruan']
                                    ? 'bg-purple-500'
                                    : ($item['is_perlu_pembaruan']
                                        ? 'bg-orange-500'
                                        : ($item['is_rejected_initial']
                                            ? 'bg-rose-500'
                                            : ((int)$item['status'] === 1 ? 'bg-amber-500' : 'bg-emerald-500')));
                            @endphp
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold {{ $pillColor }} px-2 py-0.5 rounded-md">
                                <span class="w-1.5 h-1.5 rounded-full {{ $dotColor }}"></span>
                                {{ $item['status_label'] }}
                            </span>
                            @if($item['import_batch_name'])
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200" title="Dari file: {{ $item['import_batch_name'] }}">
                                    📥 {{ \Illuminate\Support\Str::limit($item['import_batch_name'], 20) }}
                                </span>
                            @endif
                            @if($item['is_pembaruan'])
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    Kebijakan Baru
                                </span>
                            @elseif($item['is_perlu_pembaruan'])
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-orange-50 text-orange-700 border border-orange-200">
                                    Minta Pembaruan
                                </span>
                            @elseif($item['has_revisi'] && !$item['is_rejected_initial'])
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    Revisi
                                </span>
                            @endif
                        </div>
                        <span class="text-[11px] text-gray-400">{{ $item['waktu'] }}</span>
                    </div>

                    <!-- Title -->
                    <h3 class="text-sm font-bold text-gray-900 leading-snug line-clamp-2 mb-1">
                        {{ $item['judul'] }}
                    </h3>

                    <!-- Subtitle: Kategori & Pengaju -->
                    <p class="text-xs text-gray-400 truncate">
                        {{ $item['kategori'] }} &bull; oleh <span class="text-gray-600">{{ $item['user'] }}</span>
                    </p>
                    <!-- Informasi Kolaborasi Validator / Progres Data Entry -->
                    <div class="mt-2">
                        @if ($item['is_menunggu_de'])
                            <span class="inline-flex items-center gap-1 text-xs font-semibold {{ $item['is_perlu_pembaruan'] ? 'text-orange-700' : 'text-rose-700' }}">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>{{ $item['de_assignee_text'] }}</span>
                            </span>
                        @elseif ($item['validator_id'] == null)
                            <span class="text-xs text-amber-600 font-semibold">
                                Belum direview
                            </span>

                            <form action="{{ route('validator.ambilReview', $item['id']) }}"
                                method="POST"
                                class="mt-2"
                                onclick="event.stopPropagation()">

                                @csrf
                                <input type="hidden" name="page" value="{{ $pertanyaans->currentPage() }}">
                                @if(!empty($selectedBatchId))
                                    <input type="hidden" name="batch_id" value="{{ $selectedBatchId }}">
                                @endif
                                <button type="submit"
                                        class="text-xs font-bold text-white bg-[#741228] px-3 py-1.5 rounded-lg hover:bg-[#5e0d1f] cursor-pointer">
                                    Ambil untuk Direview
                                </button>

                            </form>
                        @else
                            <span class="text-xs text-blue-600 font-semibold">
                                Sedang direview oleh {{ $item['validator_name'] ?? 'Validator' }}
                            </span>
                        @endif
                    </div>
                </div>
                @empty
                <div class="text-center py-12 px-4 text-gray-400">
                    <svg class="w-10 h-10 mx-auto text-gray-300 mb-2" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <p class="text-xs font-semibold text-gray-500">Tidak ada pengajuan</p>
                    <p class="text-[11px] text-gray-400 mt-0.5">Tidak ditemukan pengajuan dengan status ini.</p>
                </div>
                @endforelse

                <!-- Empty Search / Filter State (client-side) -->
                <div id="noResults" class="hidden text-center py-8 text-gray-400 text-sm">
                    Tidak ada konten yang sesuai dengan pencarian.
                </div>
            </div>

            <!-- Pagination (Next hanya aktif jika > 10 data / hasMorePages) -->
            <div class="flex items-center justify-between pt-4 mt-3 border-t border-gray-100 text-xs">
                <div>
                    @if ($pertanyaans->onFirstPage())
                        <span class="text-gray-300 cursor-not-allowed select-none">&laquo; Sebelumnya</span>
                    @else
                        <a href="{{ $pertanyaans->previousPageUrl() }}" class="font-bold text-[#741228] hover:underline">&laquo; Sebelumnya</a>
                    @endif
                </div>
                <span class="text-gray-400">Hal. {{ $pertanyaans->currentPage() }} dari {{ max(1, $pertanyaans->lastPage()) }}</span>
                <div>
                    @if ($pertanyaans->hasMorePages())
                        <a href="{{ $pertanyaans->nextPageUrl() }}" class="font-bold text-[#741228] hover:underline">Selanjutnya &raquo;</a>
                    @else
                        <span class="text-gray-300 cursor-not-allowed select-none">Selanjutnya &raquo;</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Detail Review & Form Keputusan (lg:col-span-7) -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8 sticky top-20">
            @if($firstItem)
            <!-- Category Tag & Status Badge -->
            <div class="flex items-center justify-between gap-3 mb-2">
                <span id="detailKategori" class="text-xs font-extrabold uppercase tracking-wider text-[#741228]">
                    {{ $firstItem['kategori_upper'] }}
                </span>
                @php
                    $firstBadgeClass = ($firstItem['is_pembaruan'] ?? false)
                        ? 'text-purple-700 bg-purple-50 border-purple-200/60'
                        : (($firstItem['is_perlu_pembaruan'] ?? false)
                            ? 'text-orange-700 bg-orange-50 border-orange-200/60'
                            : (($firstItem['is_rejected_initial'] ?? false)
                                ? 'text-rose-700 bg-rose-50 border-rose-200/60'
                                : ((int)$firstItem['status'] === 1 ? 'text-amber-700 bg-amber-50 border-amber-200/60' : 'text-emerald-700 bg-emerald-50 border-emerald-200/60')));
                    $firstDotClass = ($firstItem['is_pembaruan'] ?? false)
                        ? 'bg-purple-500'
                        : (($firstItem['is_perlu_pembaruan'] ?? false)
                            ? 'bg-orange-500'
                            : (($firstItem['is_rejected_initial'] ?? false)
                                ? 'bg-rose-500'
                                : ((int)$firstItem['status'] === 1 ? 'bg-amber-500' : 'bg-emerald-500')));
                @endphp
                <span id="detailStatusBadge" class="inline-flex items-center gap-1.5 text-xs font-semibold {{ $firstBadgeClass }} px-2.5 py-1 rounded-full border">
                    <span id="detailStatusDot" class="w-1.5 h-1.5 rounded-full {{ $firstDotClass }}"></span>
                    <span id="detailStatus">{{ $firstItem['status_label'] }}</span>
                </span>
            </div>

            <!-- Big Title -->
            <h2 id="detailJudul" class="text-xl sm:text-2xl font-extrabold text-gray-900 leading-snug mb-2">
                {{ $firstItem['judul'] }}
            </h2>

            <!-- Sub Metadata -->
            <p id="detailMeta" class="text-xs text-gray-400 mb-4">
                Diajukan oleh <span class="text-gray-700 font-medium">{{ $firstItem['user'] }}</span> &bull; {{ $firstItem['waktu'] }}
            </p>

            <!-- Info Box: Cakupan Sasaran Fakultas -->
            <div id="detailFakultasBox" class="mb-5 flex items-start gap-3 p-3.5 rounded-xl border {{ $firstItem['is_umum'] ? 'bg-blue-50 border-blue-200' : 'bg-amber-50 border-amber-200' }}">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 {{ $firstItem['is_umum'] ? 'bg-blue-100 text-blue-600' : 'bg-amber-100 text-amber-600' }}">
                    @if($firstItem['is_umum'])
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 004 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @else
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>
                    @endif
                </div>
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider {{ $firstItem['is_umum'] ? 'text-blue-700' : 'text-amber-700' }} mb-0.5">
                        Cakupan Sasaran
                    </p>
                    <p id="detailFakultasLabel" class="text-xs font-bold {{ $firstItem['is_umum'] ? 'text-blue-800' : 'text-amber-800' }}">
                        {{ $firstItem['is_umum'] ? '🌐 Umum — Semua Mahasiswa UBAYA' : '🏛️ Khusus ' . $firstItem['nama_fakultas'] }}
                    </p>
                    <p id="detailFakultasDesc" class="text-[11px] mt-0.5 {{ $firstItem['is_umum'] ? 'text-blue-600' : 'text-amber-700' }}">
                        {{ $firstItem['is_umum'] ? 'Berlaku untuk seluruh mahasiswa UBAYA dari semua fakultas.' : 'Pastikan isi jawaban sesuai kebijakan ' . $firstItem['nama_fakultas'] . '.' }}
                    </p>
                </div>
            </div>

            <!-- Info Banner Jika Pembaruan Kebijakan Diajukan -->
            <div id="detailPembaruanBanner" class="{{ ($firstItem['is_pembaruan'] ?? false) ? '' : 'hidden' }} p-4 bg-purple-50 border border-purple-200 rounded-2xl text-xs space-y-2 text-purple-950 mb-5 shadow-2xs">
                <div class="flex items-center justify-between">
                    <span class="font-extrabold flex items-center gap-1.5 text-purple-900 text-sm">
                        <svg class="w-4 h-4 text-purple-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Pembaruan Jawaban Kebijakan Baru Diajukan
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-purple-200 text-purple-900">
                        Menunggu Validasi
                    </span>
                </div>
                <p class="text-xs text-purple-900 bg-white/70 p-2.5 rounded-xl border border-purple-100">
                    Arahan perubahan: <strong id="detailPembaruanCatatan">{{ $firstItem['catatan_pembaruan'] ?? '' }}</strong>
                </p>
                <div class="text-[11px] text-purple-700 flex items-center justify-between flex-wrap gap-2 pt-0.5">
                    <span>Diminta oleh: <strong id="detailPembaruanOleh">{{ $firstItem['pembaruan_oleh'] ?? '' }}</strong></span>
                    <span class="text-emerald-700 font-bold">✓ Jawaban lama masih tayang di mahasiswa</span>
                </div>
            </div>

            <!-- Info Banner Jika Tugas Sedang Menunggu Tindak Lanjut Data Entry -->
            <div id="detailMenungguDEBanner" class="{{ ($firstItem['is_menunggu_de'] ?? false) ? '' : 'hidden' }} p-4 {{ ($firstItem['is_perlu_pembaruan'] ?? false) ? 'bg-orange-50 border-orange-200 text-orange-950' : 'bg-rose-50 border-rose-200 text-rose-950' }} border rounded-2xl text-xs space-y-2 mb-5 shadow-2xs">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <span id="detailMenungguDETitle" class="font-extrabold flex items-center gap-1.5 text-sm">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ ($firstItem['is_perlu_pembaruan'] ?? false) ? 'Menunggu Pembaruan Kebijakan dari Data Entry' : 'Menunggu Revisi dari Data Entry' }}
                    </span>
                    <span id="detailMenungguDEAssignee" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ ($firstItem['is_perlu_pembaruan'] ?? false) ? 'bg-orange-200/80 text-orange-950' : 'bg-rose-200/80 text-rose-950' }}">
                        {{ $firstItem['de_assignee_text'] ?? '' }}
                    </span>
                </div>
                <p class="text-xs bg-white/80 p-2.5 rounded-xl border border-black/5">
                    <span id="detailMenungguDECatanLabel" class="font-semibold">{{ ($firstItem['is_perlu_pembaruan'] ?? false) ? 'Arahan perubahan:' : 'Catatan revisi Validator:' }}</span>
                    <strong id="detailMenungguDECatan">{{ ($firstItem['is_perlu_pembaruan'] ?? false) ? ($firstItem['catatan_pembaruan'] ?: '-') : ($firstItem['catatan'] ?: '-') }}</strong>
                </p>
                <p id="detailMenungguDELiveNote" class="{{ ($firstItem['is_perlu_pembaruan'] ?? false) ? '' : 'hidden' }} text-[11px] font-semibold text-emerald-700">
                    ✓ Jawaban saat ini tetap tayang di halaman mahasiswa hingga Data Entry mengirimkan pembaruan &amp; Anda menyetujuinya.
                </p>
            </div>

            <!-- Informasi siapa yang mengambil review -->
            <div id="detailValidatorInfo" class="mb-5 text-sm font-semibold"></div>

            <!-- Section: Jawaban & Perbandingan Revisi (Berdampingan) -->
            <div class="mb-6 space-y-4">
                <!-- Info Banner Jika Ada Revisi -->
                <div id="detailRevisiBanner" class="{{ ($firstItem['has_revisi'] ?? false) && !($firstItem['is_pembaruan'] ?? false) ? '' : 'hidden' }} p-3.5 bg-amber-50/80 border border-amber-200 rounded-xl text-xs flex items-start gap-2.5 text-amber-900">
                    <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <div>
                        <span class="font-bold">Pertanyaan ini memiliki revisi:</span>
                        <span id="detailRevisiMeta" class="text-amber-800 ml-1">
                            @if(!empty($firstItem['revisi_user']))
                                Diedit oleh <strong>{{ $firstItem['revisi_user'] }}</strong> ({{ $firstItem['revisi_waktu'] }})
                            @endif
                        </span>
                    </div>
                </div>

                @php
                    $showSideBySide = ($firstItem['is_pembaruan'] ?? false) || ($firstItem['has_revisi'] ?? false);
                @endphp

                <div id="detailComparisonGrid" class="{{ $showSideBySide ? 'grid grid-cols-1 md:grid-cols-2 gap-4 items-stretch' : 'space-y-4' }}">
                    <!-- Box Jawaban Sebelumnya / Jawaban Lama (Kiri) -->
                    <div id="detailRevisiBox" class="{{ $showSideBySide ? 'flex flex-col p-4 rounded-2xl border' : 'hidden' }} {{ ($firstItem['is_pembaruan'] ?? false) ? 'bg-gray-50/80 border-gray-200' : 'bg-rose-50/30 border-rose-200/80' }}">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <h4 class="text-xs font-bold {{ ($firstItem['is_pembaruan'] ?? false) ? 'text-gray-600' : 'text-rose-700' }} uppercase tracking-wider flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                {{ ($firstItem['is_pembaruan'] ?? false) ? 'JAWABAN LAMA (TAYANG)' : 'JAWABAN SEBELUMNYA' }}
                            </h4>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ ($firstItem['is_pembaruan'] ?? false) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                {{ ($firstItem['is_pembaruan'] ?? false) ? 'Sedang Tayang' : 'Sebelum Revisi' }}
                            </span>
                        </div>
                        <div id="detailJawabanLama" class="text-sm leading-relaxed text-gray-700 bg-white p-3.5 rounded-xl border border-gray-200/80 whitespace-pre-line flex-1">
                            {{ ($firstItem['is_pembaruan'] ?? false) ? ($firstItem['jawaban'] ?? '') : ($firstItem['jawaban_lama'] ?? '') }}
                        </div>
                        <div id="detailExistingTags" class="mt-2.5 flex flex-wrap gap-1 {{ ($firstItem['is_pembaruan'] ?? false) && count($firstItem['existing_tags'] ?? []) > 0 ? '' : 'hidden' }}">
                            @foreach(($firstItem['existing_tags'] ?? []) as $t)
                                <span class="text-[10px] px-2 py-0.5 rounded-md bg-white border border-gray-200 text-gray-600 font-semibold">#{{ $t }}</span>
                            @endforeach
                        </div>
                    </div>

                    <!-- Box Jawaban Baru / Yang Diajukan (Kanan) -->
                    <div id="detailJawabanBaruWrap" class="{{ $showSideBySide ? 'flex flex-col p-4 rounded-2xl border-2' : '' }} {{ ($firstItem['is_pembaruan'] ?? false) ? 'bg-purple-50/50 border-purple-200' : (($firstItem['has_revisi'] ?? false) ? 'bg-emerald-50/30 border-emerald-200/80' : '') }}">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <h4 id="detailJudulJawaban" class="text-xs font-bold {{ ($firstItem['is_pembaruan'] ?? false) ? 'text-purple-800' : (($firstItem['has_revisi'] ?? false) ? 'text-emerald-700' : 'text-gray-400') }} uppercase tracking-wider flex items-center gap-1.5">
                                <span id="detailJudulJawabanText">{{ ($firstItem['is_pembaruan'] ?? false) ? 'JAWABAN BARU (USULAN)' : (($firstItem['is_perlu_pembaruan'] ?? false) ? 'JAWABAN SAAT INI (SEDANG TAYANG)' : (($firstItem['is_rejected_initial'] ?? false) ? 'JAWABAN SAAT INI (PERLU REVISI)' : (($firstItem['has_revisi'] ?? false) ? 'JAWABAN BARU (HASIL REVISI)' : 'JAWABAN YANG DIAJUKAN'))) }}</span>
                            </h4>
                            <span id="detailBadgeJawabanBaru" class="{{ $showSideBySide ? '' : 'hidden' }} text-[10px] font-bold px-2 py-0.5 rounded-full {{ ($firstItem['is_pembaruan'] ?? false) ? 'bg-purple-100 text-purple-800 border border-purple-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                {{ ($firstItem['is_pembaruan'] ?? false) ? 'Diajukan Baru' : 'Versi Terbaru' }}
                            </span>
                        </div>
                        <div id="detailJawaban" class="text-sm leading-relaxed text-gray-800 {{ $showSideBySide ? 'bg-white border-purple-200/80 p-3.5 flex-1' : 'bg-gray-50/50 border-gray-100 p-4' }} rounded-xl border whitespace-pre-line">
                            {{ ($firstItem['is_pembaruan'] ?? false) ? ($firstItem['draft_jawaban'] ?? '') : $firstItem['jawaban'] }}
                        </div>
                        <div id="detailDraftTags" class="mt-2.5 flex flex-wrap items-center gap-1 {{ (($firstItem['is_pembaruan'] ?? false) && is_array($firstItem['draft_tags'] ?? null) && count($firstItem['draft_tags']) > 0) || (!($firstItem['is_pembaruan'] ?? false) && count($firstItem['existing_tags'] ?? []) > 0) ? '' : 'hidden' }}">
                            @if($firstItem['is_pembaruan'] ?? false)
                                <span class="text-[10px] font-bold text-purple-700">Tag Usulan:</span>
                                @foreach(($firstItem['draft_tags'] ?? []) as $dt)
                                    <span class="text-[10px] px-2 py-0.5 rounded-md bg-purple-100 text-purple-800 font-semibold">#{{ $dt }}</span>
                                @endforeach
                            @else
                                <span class="text-[10px] font-bold text-gray-500">Kata Kunci:</span>
                                @foreach(($firstItem['existing_tags'] ?? []) as $et)
                                    <span class="text-[10px] px-2 py-0.5 rounded-md bg-gray-100 text-gray-700 font-semibold">#{{ $et }}</span>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            <!-- Form Keputusan Validator (Menggunakan Route updateStatus yang ada) -->
            <form id="formReview" action="{{ $firstItem['update_url'] }}" method="POST" class="hidden">
                @csrf
                @method('PUT')
                
                <!-- Hidden input status: akan diisi 2 (disetujui) atau 3 (ditolak) via button -->
                <input type="hidden" name="status" id="inputStatus" value="2">
                <input type="hidden" name="redirect_status" value="{{ $activeStatus }}">

                <!-- Section: Catatan untuk Kontributor -->
                <div class="mb-6">
                    <label for="detailCatatan" class="block text-sm font-bold text-gray-800 mb-2">
                        Catatan untuk kontributor
                    </label>
                    <textarea name="catatan_validator" id="detailCatatan" rows="4"
                              placeholder="Tambahkan catatan jika konten perlu direvisi..."
                              class="w-full p-3.5 bg-gray-50/60 border border-gray-200 rounded-xl text-sm text-gray-800 placeholder-gray-400 focus:bg-white focus:outline-none focus:border-[#741228] focus:ring-2 focus:ring-[#741228]/15 transition resize-y">{{ old('catatan_validator') }}</textarea>
                </div>

                <!-- Action Buttons -->
                <div id="decisionButtons" class="flex items-center justify-end gap-3 pt-2">
                    <!-- Button Minta Revisi (Ditolak) -->
                    <button type="button" onclick="submitDecision(3)"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-bold text-sm bg-[#FFF1F2] text-[#9F1239] hover:bg-[#FFE4E6] border border-[#FECDD3] transition cursor-pointer shadow-2xs">
                        <svg class="w-4 h-4 text-[#9F1239]" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        <span id="btnLabelTolak">{{ ($firstItem['is_pembaruan'] ?? false) ? 'Minta Perbaikan Ulang' : 'Minta Revisi' }}</span>
                    </button>

                    <!-- Button Setujui & Terbitkan (Disetujui) -->
                    <button type="button" onclick="submitDecision(2)"
                            class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl font-bold text-sm bg-[#741228] hover:bg-[#5e0d1f] text-white transition cursor-pointer shadow-sm">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span id="btnLabelSetuju">{{ ($firstItem['is_pembaruan'] ?? false) ? 'Setujui & Publikasikan Jawaban Baru' : 'Setujui & Terbitkan' }}</span>
                    </button>
                </div>
                <p id="reviewWarning" class="hidden text-sm text-amber-700 mt-3">
                    Kamu tidak dapat memvalidasi pertanyaan ini karena sedang direview oleh Validator lain.
                </p>
            </form>
            @else
            <!-- Placeholder saat tidak ada data -->
            <div class="h-full min-h-[460px] flex flex-col items-center justify-center text-center p-8 text-gray-400">
                <div class="w-16 h-16 rounded-full bg-gray-50 flex items-center justify-center mb-3">
                    <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <p class="font-bold text-gray-700 text-sm mb-1">Tidak ada pengajuan yang dipilih</p>
                <p class="text-xs text-gray-400 max-w-xs">Gunakan filter status atau kata kunci pencarian di sisi kiri untuk melihat data pengajuan lainnya.</p>
            </div>
            @endif
        </div>

    </div>
@endsection

@section('scripts')
<script>
    // Data pertanyaan dari backend
    const items = @json($pertanyaanItems);
    let activeId = @json($firstItem['id'] ?? null);

    // ID Validator yang sedang login
    const currentValidatorId = @json(session('user.id'));

    // Pilih item untuk ditampilkan di kolom detail kanan
    function selectItem(id) {
        const item = items.find(i => i.id === id);
        if (!item) return;

        activeId = id;

        const elKategori = document.getElementById('detailKategori');
        if (elKategori) elKategori.textContent = item.kategori_upper;

        const elStatus = document.getElementById('detailStatus');
        if (elStatus) elStatus.textContent = item.status_label;

        const elJudul = document.getElementById('detailJudul');
        if (elJudul) elJudul.textContent = item.judul;

        const elMeta = document.getElementById('detailMeta');
        if (elMeta) elMeta.innerHTML = `Diajukan oleh <span class="text-gray-700 font-medium">${item.user}</span> &bull; ${item.waktu}`;

        // Update info box cakupan sasaran fakultas
        const fakultasBox = document.getElementById('detailFakultasBox');
        const fakultasLabel = document.getElementById('detailFakultasLabel');
        const fakultasDesc = document.getElementById('detailFakultasDesc');

        if (fakultasBox && fakultasLabel && fakultasDesc) {
            const isUmum = item.is_umum;

            // Update warna box
            fakultasBox.className = `mb-5 flex items-start gap-3 p-3.5 rounded-xl border ${isUmum ? 'bg-blue-50 border-blue-200' : 'bg-amber-50 border-amber-200'}`;

            // Update icon container
            const iconDiv = fakultasBox.querySelector('div:first-child');
            if (iconDiv) {
                iconDiv.className = `w-8 h-8 rounded-lg flex items-center justify-center shrink-0 ${isUmum ? 'bg-blue-100 text-blue-600' : 'bg-amber-100 text-amber-600'}`;
            }

            // Update label text dan warna
            fakultasLabel.className = `text-xs font-bold ${isUmum ? 'text-blue-800' : 'text-amber-800'}`;
            fakultasLabel.textContent = isUmum
                ? '🌐 Umum — Semua Mahasiswa UBAYA'
                : '🏛️ Khusus ' + item.nama_fakultas;

            // Update desc text dan warna
            fakultasDesc.className = `text-[11px] mt-0.5 ${isUmum ? 'text-blue-600' : 'text-amber-700'}`;
            fakultasDesc.textContent = isUmum
                ? 'Berlaku untuk seluruh mahasiswa UBAYA dari semua fakultas.'
                : 'Pastikan isi jawaban sesuai kebijakan ' + item.nama_fakultas + '.';
        }

        const elJawaban = document.getElementById('detailJawaban');
        if (elJawaban) elJawaban.textContent = item.jawaban;

        const elCatatan = document.getElementById('detailCatatan');
        if (elCatatan) elCatatan.value = '';

        // Update perbandingan revisi / pembaruan kebijakan (Side-by-Side)
        const comparisonGrid = document.getElementById('detailComparisonGrid');
        const revisiBanner = document.getElementById('detailRevisiBanner');
        const revisiMeta = document.getElementById('detailRevisiMeta');
        const revisiBox = document.getElementById('detailRevisiBox');
        const jawabanBaruWrap = document.getElementById('detailJawabanBaruWrap');
        const elJawabanLama = document.getElementById('detailJawabanLama');
        const elExistingTags = document.getElementById('detailExistingTags');
        const elDraftTags = document.getElementById('detailDraftTags');
        const elJudulJawaban = document.getElementById('detailJudulJawaban');
        const elJudulJawabanText = document.getElementById('detailJudulJawabanText');
        const elBadgeJawabanBaru = document.getElementById('detailBadgeJawabanBaru');
        const pembaruanBanner = document.getElementById('detailPembaruanBanner');
        const pembaruanCatatan = document.getElementById('detailPembaruanCatatan');
        const pembaruanOleh = document.getElementById('detailPembaruanOleh');
        const menungguDEBanner = document.getElementById('detailMenungguDEBanner');
        const menungguDETitle = document.getElementById('detailMenungguDETitle');
        const menungguDEAssignee = document.getElementById('detailMenungguDEAssignee');
        const menungguDECatanLabel = document.getElementById('detailMenungguDECatanLabel');
        const menungguDECatan = document.getElementById('detailMenungguDECatan');
        const menungguDELiveNote = document.getElementById('detailMenungguDELiveNote');
        const btnLabelTolak = document.getElementById('btnLabelTolak');
        const btnLabelSetuju = document.getElementById('btnLabelSetuju');

        if (btnLabelTolak) {
            btnLabelTolak.textContent = item.is_pembaruan ? 'Minta Perbaikan Ulang' : 'Minta Revisi';
        }
        if (btnLabelSetuju) {
            btnLabelSetuju.textContent = item.is_pembaruan ? 'Setujui & Publikasikan Jawaban Baru' : 'Setujui & Terbitkan';
        }

        if (menungguDEBanner) {
            if (item.is_menunggu_de) {
                menungguDEBanner.classList.remove('hidden');
                menungguDEBanner.className = `p-4 ${item.is_perlu_pembaruan ? 'bg-orange-50 border-orange-200 text-orange-950' : 'bg-rose-50 border-rose-200 text-rose-950'} border rounded-2xl text-xs space-y-2 mb-5 shadow-2xs`;
                if (menungguDETitle) {
                    menungguDETitle.innerHTML = `<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> ${item.is_perlu_pembaruan ? 'Menunggu Pembaruan Kebijakan dari Data Entry' : 'Menunggu Revisi dari Data Entry'}`;
                }
                if (menungguDEAssignee) {
                    menungguDEAssignee.textContent = item.de_assignee_text || 'Menunggu Data Entry Unit';
                    menungguDEAssignee.className = `px-2.5 py-0.5 rounded-full text-[10px] font-extrabold ${item.is_perlu_pembaruan ? 'bg-orange-200/80 text-orange-950' : 'bg-rose-200/80 text-rose-950'}`;
                }
                if (menungguDECatanLabel) {
                    menungguDECatanLabel.textContent = item.is_perlu_pembaruan ? 'Arahan perubahan:' : 'Catatan revisi Validator:';
                }
                if (menungguDECatan) {
                    menungguDECatan.textContent = item.is_perlu_pembaruan ? (item.catatan_pembaruan || '-') : (item.catatan || '-');
                }
                if (menungguDELiveNote) {
                    menungguDELiveNote.classList.toggle('hidden', !item.is_perlu_pembaruan);
                }
            } else {
                menungguDEBanner.classList.add('hidden');
            }
        }

        const renderTagChips = (container, tags, { labelText = '', labelClass = '', chipClass = '' }) => {
            if (!container) return;
            container.innerHTML = '';
            if (!Array.isArray(tags) || tags.length === 0) {
                container.classList.add('hidden');
                return;
            }
            container.classList.remove('hidden');
            if (labelText) {
                const lbl = document.createElement('span');
                lbl.className = labelClass;
                lbl.textContent = labelText;
                container.appendChild(lbl);
            }
            tags.forEach(t => {
                const s = document.createElement('span');
                s.className = chipClass;
                s.textContent = '#' + t;
                container.appendChild(s);
            });
        };

        if (item.is_pembaruan) {
            if (pembaruanBanner) pembaruanBanner.classList.remove('hidden');
            if (pembaruanCatatan) pembaruanCatatan.textContent = item.catatan_pembaruan || '-';
            if (pembaruanOleh) pembaruanOleh.textContent = (item.pembaruan_oleh || 'Validator / Super Admin') + (item.pembaruan_penyusun ? ` • Disusun oleh ${item.pembaruan_penyusun}` : '');

            if (comparisonGrid) comparisonGrid.className = 'grid grid-cols-1 md:grid-cols-2 gap-4 items-stretch';
            if (revisiBanner) revisiBanner.classList.add('hidden');
            if (revisiBox) {
                revisiBox.classList.remove('hidden');
                revisiBox.className = 'flex flex-col p-4 rounded-2xl border bg-gray-50/80 border-gray-200';
            }
            if (jawabanBaruWrap) jawabanBaruWrap.className = 'flex flex-col p-4 rounded-2xl border-2 bg-purple-50/50 border-purple-200';
            if (elJawabanLama) elJawabanLama.textContent = item.jawaban;

            renderTagChips(elExistingTags, item.existing_tags, {
                chipClass: 'text-[10px] px-2 py-0.5 rounded-md bg-white border border-gray-200 text-gray-600 font-semibold',
            });
            renderTagChips(elDraftTags, item.draft_tags, {
                labelText: 'Tag Usulan:',
                labelClass: 'text-[10px] font-bold text-purple-700',
                chipClass: 'text-[10px] px-2 py-0.5 rounded-md bg-purple-100 text-purple-800 font-semibold',
            });

            const titleLama = revisiBox?.querySelector('h4');
            if (titleLama) {
                titleLama.className = 'text-xs font-bold text-gray-600 uppercase tracking-wider flex items-center gap-1.5';
                titleLama.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> JAWABAN LAMA (TAYANG)';
            }
            const badgeLama = revisiBox?.querySelector('span');
            if (badgeLama) {
                badgeLama.textContent = 'Sedang Tayang';
                badgeLama.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200';
            }

            if (elJudulJawaban) elJudulJawaban.className = "text-xs font-bold text-purple-800 uppercase tracking-wider flex items-center gap-1.5";
            if (elJudulJawabanText) elJudulJawabanText.textContent = "JAWABAN BARU (USULAN)";
            if (elBadgeJawabanBaru) {
                elBadgeJawabanBaru.classList.remove('hidden');
                elBadgeJawabanBaru.textContent = "Diajukan Baru";
                elBadgeJawabanBaru.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-purple-100 text-purple-800 border border-purple-200';
            }
            if (elJawaban) {
                elJawaban.textContent = item.draft_jawaban || item.jawaban;
                elJawaban.className = "text-sm leading-relaxed text-gray-900 bg-white border-purple-200 p-3.5 rounded-xl border whitespace-pre-line flex-1";
            }
        } else if (item.has_revisi && item.jawaban_lama) {
            if (pembaruanBanner) pembaruanBanner.classList.add('hidden');
            if (comparisonGrid) comparisonGrid.className = 'grid grid-cols-1 md:grid-cols-2 gap-4 items-stretch';
            if (revisiBanner) revisiBanner.classList.remove('hidden');
            if (revisiMeta) revisiMeta.innerHTML = `Diedit oleh <strong>${item.revisi_user || 'Kontributor'}</strong> (${item.revisi_waktu || '-'})`;
            if (revisiBox) {
                revisiBox.classList.remove('hidden');
                revisiBox.className = 'flex flex-col p-4 rounded-2xl border bg-rose-50/30 border-rose-200/80';
            }
            if (jawabanBaruWrap) jawabanBaruWrap.className = 'flex flex-col p-4 rounded-2xl border bg-emerald-50/30 border-emerald-200/80';
            if (elJawabanLama) elJawabanLama.textContent = item.jawaban_lama;
            if (elExistingTags) elExistingTags.classList.add('hidden');
            renderTagChips(elDraftTags, item.existing_tags, {
                labelText: 'Kata Kunci:',
                labelClass: 'text-[10px] font-bold text-gray-500',
                chipClass: 'text-[10px] px-2 py-0.5 rounded-md bg-gray-100 text-gray-700 font-semibold',
            });

            const titleLama = revisiBox?.querySelector('h4');
            if (titleLama) {
                titleLama.className = 'text-xs font-bold text-rose-700 uppercase tracking-wider flex items-center gap-1.5';
                titleLama.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg> JAWABAN SEBELUMNYA';
            }
            const badgeLama = revisiBox?.querySelector('span');
            if (badgeLama) {
                badgeLama.textContent = 'Sebelum Revisi';
                badgeLama.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200';
            }

            if (elJudulJawaban) elJudulJawaban.className = "text-xs font-bold text-emerald-700 uppercase tracking-wider flex items-center gap-1.5";
            if (elJudulJawabanText) elJudulJawabanText.textContent = "JAWABAN BARU (HASIL REVISI)";
            if (elBadgeJawabanBaru) {
                elBadgeJawabanBaru.classList.remove('hidden');
                elBadgeJawabanBaru.textContent = "Versi Terbaru";
                elBadgeJawabanBaru.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200';
            }
            if (elJawaban) {
                elJawaban.textContent = item.jawaban;
                elJawaban.className = "text-sm leading-relaxed text-gray-800 bg-white border-emerald-100 p-3.5 rounded-xl border whitespace-pre-line flex-1";
            }
        } else {
            if (pembaruanBanner) pembaruanBanner.classList.add('hidden');
            if (comparisonGrid) comparisonGrid.className = 'space-y-4';
            if (revisiBanner) revisiBanner.classList.add('hidden');
            if (revisiBox) revisiBox.classList.add('hidden');
            if (jawabanBaruWrap) jawabanBaruWrap.className = '';
            if (elExistingTags) elExistingTags.classList.add('hidden');
            renderTagChips(elDraftTags, item.existing_tags, {
                labelText: 'Kata Kunci:',
                labelClass: 'text-[10px] font-bold text-gray-500',
                chipClass: 'text-[10px] px-2 py-0.5 rounded-md bg-gray-100 text-gray-700 font-semibold',
            });
            if (elJudulJawaban) elJudulJawaban.className = "text-xs font-bold text-gray-400 uppercase tracking-wider flex items-center gap-1.5";
            if (elJudulJawabanText) {
                elJudulJawabanText.textContent = item.is_perlu_pembaruan
                    ? "JAWABAN SAAT INI (SEDANG TAYANG)"
                    : (item.is_rejected_initial ? "JAWABAN SAAT INI (PERLU REVISI)" : "JAWABAN YANG DIAJUKAN");
            }
            if (elBadgeJawabanBaru) elBadgeJawabanBaru.classList.add('hidden');
            if (elJawaban) {
                elJawaban.textContent = item.jawaban;
                elJawaban.className = "text-sm leading-relaxed text-gray-700 bg-gray-50/50 border-gray-100 p-4 rounded-xl border whitespace-pre-line";
            }
        }

        const formReview = document.getElementById('formReview');
        const validatorInfo = document.getElementById('detailValidatorInfo');

        // Cek apakah FAQ sudah diambil oleh Validator yang login
        const bolehReview = item.boleh_review === true;

        // Atur form sesuai FAQ yang diklik
        if (formReview) {
            formReview.action = item.update_url;

            // Sembunyikan seluruh form jika belum mengambil review atau sedang menunggu DE
            formReview.classList.toggle('hidden', item.boleh_review !== true);
        }

        // Tampilkan informasi status review
        if (validatorInfo) {
            if (item.is_menunggu_de) {
                validatorInfo.textContent = item.de_assignee_text || 'Tugas ini sedang ditindaklanjuti oleh Data Entry.';
                validatorInfo.className = item.is_perlu_pembaruan
                    ? 'mb-5 text-sm font-semibold text-orange-700'
                    : 'mb-5 text-sm font-semibold text-rose-700';
            } else if (item.is_pembaruan) {
                if (bolehReview) {
                    validatorInfo.textContent = 'Kamu sedang mereview pengajuan pembaruan kebijakan ini.';
                    validatorInfo.className = 'mb-5 text-sm font-semibold text-purple-700';
                } else if (item.validator_id != null) {
                    validatorInfo.textContent = 'Sedang direview oleh ' + (item.validator_name || 'Validator');
                    validatorInfo.className = 'mb-5 text-sm font-semibold text-blue-600';
                } else {
                    validatorInfo.textContent = 'Pengajuan pembaruan kebijakan baru. Klik Ambil untuk Direview terlebih dahulu.';
                    validatorInfo.className = 'mb-5 text-sm font-semibold text-amber-600';
                }
            } else if (Number(item.status) !== 1) {
                validatorInfo.textContent = 'FAQ ini sudah selesai divalidasi.';
                validatorInfo.className = 'mb-5 text-sm font-semibold text-gray-500';
            } else if (bolehReview) {
                validatorInfo.textContent = 'Kamu sedang mereview pertanyaan ini.';
                validatorInfo.className = 'mb-5 text-sm font-semibold text-emerald-600';
            } else if (item.validator_id != null) {
                validatorInfo.textContent = 'Sedang direview oleh ' + (item.validator_name || 'Validator');
                validatorInfo.className = 'mb-5 text-sm font-semibold text-blue-600';
            } else {
                validatorInfo.textContent = 'Belum ada Validator yang mengambil review. Klik Ambil untuk Direview terlebih dahulu.';
                validatorInfo.className = 'mb-5 text-sm font-semibold text-amber-600';
            }
        }

        // Status Badge styling
        const badge = document.getElementById('detailStatusBadge');
        const dot = document.getElementById('detailStatusDot');
        if (badge && dot) {
            if (item.is_pembaruan) {
                badge.className = "inline-flex items-center gap-1.5 text-xs font-semibold text-purple-700 bg-purple-50 px-2.5 py-1 rounded-full border border-purple-200/60";
                dot.className = "w-1.5 h-1.5 rounded-full bg-purple-500";
            } else if (item.is_perlu_pembaruan) {
                badge.className = "inline-flex items-center gap-1.5 text-xs font-semibold text-orange-700 bg-orange-50 px-2.5 py-1 rounded-full border border-orange-200/60";
                dot.className = "w-1.5 h-1.5 rounded-full bg-orange-500";
            } else if (item.is_rejected_initial || Number(item.status) === 3) {
                badge.className = "inline-flex items-center gap-1.5 text-xs font-semibold text-rose-700 bg-rose-50 px-2.5 py-1 rounded-full border border-rose-200/60";
                dot.className = "w-1.5 h-1.5 rounded-full bg-rose-500";
            } else if (Number(item.status) === 1) {
                badge.className = "inline-flex items-center gap-1.5 text-xs font-semibold text-amber-700 bg-amber-50 px-2.5 py-1 rounded-full border border-amber-200/60";
                dot.className = "w-1.5 h-1.5 rounded-full bg-amber-500";
            } else if (Number(item.status) === 2) {
                badge.className = "inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200/60";
                dot.className = "w-1.5 h-1.5 rounded-full bg-emerald-500";
            }
        }

        // Update styling kartu aktif di list kiri
        document.querySelectorAll('.pertanyaan-card').forEach(el => {
            el.classList.remove('bg-[#FFF5F6]', 'border-l-4', 'border-l-[#741228]', 'border-t-rose-100', 'border-r-rose-100', 'border-b-rose-100', 'shadow-2xs');
            el.classList.add('bg-white', 'hover:bg-gray-50/80', 'border-gray-100');
        });

        const currentCard = document.getElementById('card-' + id);
        if (currentCard) {
            currentCard.classList.remove('bg-white', 'hover:bg-gray-50/80', 'border-gray-100');
            currentCard.classList.add('bg-[#FFF5F6]', 'border-l-4', 'border-l-[#741228]', 'border-t-rose-100', 'border-r-rose-100', 'border-b-rose-100', 'shadow-2xs');
        }
    }

    // Submit form review keputusan
    function submitDecision(status) {
        const itemAktif = items.find(i => i.id === activeId);

        if (!itemAktif || itemAktif.boleh_review !== true) {
            alert('Ambil pertanyaan untuk direview terlebih dahulu.');
            return;
        }

        const formReview = document.getElementById('formReview');
        if (!formReview) return;

        document.getElementById('inputStatus').value = status;
        
        if (status === 'ditolak' || status === 3 || status === '3') {
            const catatan = document.getElementById('detailCatatan')?.value.trim();
            if (!catatan) {
                if (itemAktif.is_pembaruan) {
                    alert('Catatan penolakan wajib diisi agar Data Entry mengetahui perbaikan yang diperlukan.');
                    document.getElementById('detailCatatan')?.focus();
                    return;
                }
                if (!confirm('Anda belum memberikan catatan revisi untuk kontributor. Apakah Anda yakin ingin meminta revisi tanpa catatan?')) {
                    document.getElementById('detailCatatan')?.focus();
                    return;
                }
            }
        }
        
        formReview.submit();
    }

    // Filter status via server request sehingga pagination 10 data per halaman sinkron
    function handleFilter(statusValue) {
        const url = new URL(window.location.origin + window.location.pathname);
        url.searchParams.set('status', statusValue);
        const searchInput = document.getElementById('searchInput');
        if (searchInput && searchInput.value.trim() !== '') {
            url.searchParams.set('q', searchInput.value.trim());
        }
        window.location.href = url.toString();
    }

    // Full search on Enter
    function handleSearchKey(event) {
        if (event.key === 'Enter') {
            const url = new URL(window.location.origin + window.location.pathname);
            const filterVal = document.getElementById('statusFilter')?.value || 'perlu_ditinjau';
            url.searchParams.set('status', filterVal);
            const searchInput = document.getElementById('searchInput');
            if (searchInput && searchInput.value.trim() !== '') {
                url.searchParams.set('q', searchInput.value.trim());
            }
            window.location.href = url.toString();
        }
    }

    // Instant local filter on typing
    function handleSearchInput(keyword) {
        const kw = keyword.toLowerCase().trim();
        let visibleCount = 0;
        let firstVisibleId = null;

        document.querySelectorAll('.pertanyaan-card').forEach(card => {
            const judul = card.dataset.judul || '';
            const kategori = card.dataset.kategori || '';
            const user = card.dataset.user || '';
            const id = parseInt(card.dataset.id);

            const match = !kw || judul.includes(kw) || kategori.includes(kw) || user.includes(kw);
            if (match) {
                card.style.display = 'block';
                visibleCount++;
                if (!firstVisibleId) firstVisibleId = id;
            } else {
                card.style.display = 'none';
            }
        });

        const noResults = document.getElementById('noResults');
        if (noResults) {
            noResults.classList.toggle('hidden', visibleCount > 0);
        }

        if (firstVisibleId && firstVisibleId !== activeId) {
            selectItem(firstVisibleId);
        }

        
    }

    function toggleBatchPreview(batchId) {
        const el = document.getElementById('batch-preview-' + batchId);
        if (el) {
            el.classList.toggle('hidden');
        }
    }

    function updateBulkSelection() {
        const boxes = Array.from(document.querySelectorAll('.bulk-item-checkbox'));
        const checkedBoxes = boxes.filter(cb => cb.checked);
        const countEl = document.getElementById('bulkSelectedCount');
        const btn = document.getElementById('btnBulkSelected');
        const master = document.getElementById('bulkSelectAll');

        if (countEl) {
            countEl.textContent = `(${checkedBoxes.length})`;
        }
        if (btn) {
            btn.disabled = checkedBoxes.length === 0;
        }
        if (master) {
            const visibleBoxes = boxes.filter(cb => {
                const card = cb.closest('.pertanyaan-card');
                return !card || card.style.display !== 'none';
            });
            master.checked = visibleBoxes.length > 0 && visibleBoxes.every(cb => cb.checked);
        }
    }

    function toggleBulkSelectAll(checked) {
        document.querySelectorAll('.bulk-item-checkbox').forEach(cb => {
            const card = cb.closest('.pertanyaan-card');
            if (!card || card.style.display !== 'none') {
                cb.checked = checked;
            }
        });
        updateBulkSelection();
    }

    function submitBulkSelected(event) {
        const checkedBoxes = Array.from(document.querySelectorAll('.bulk-item-checkbox')).filter(cb => cb.checked);
        if (checkedBoxes.length === 0) {
            event.preventDefault();
            alert('Pilih minimal satu pertanyaan untuk disetujui.');
            return false;
        }

        if (!confirm(`Setujui dan tayangkan ${checkedBoxes.length} pertanyaan yang dipilih sekarang?`)) {
            event.preventDefault();
            return false;
        }

        const container = document.getElementById('bulkSelectedInputs');
        if (container) {
            container.innerHTML = '';
            checkedBoxes.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'pertanyaan_ids[]';
                input.value = cb.value;
                container.appendChild(input);
            });
        }
        return true;
    }

    if (activeId !== null) {
        selectItem(activeId);
    }
</script>
@endsection
