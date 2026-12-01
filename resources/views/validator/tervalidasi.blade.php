@extends('layouts.validator')

@section('title', 'Konten Tervalidasi - ASK UBAYA')
@section('page_title', 'Konten Tervalidasi')

@section('content')
<div class="space-y-6">

    @include('validator.partials.nav-tabs', [
        'pageHeading' => 'Konten Tervalidasi',
        'pageSubheading' => 'Pemantauan Q&A yang sudah tayang di unit Anda. Gunakan tombol Minta Pembaruan apabila ada kebijakan baru yang perlu disesuaikan oleh Data Entry.',
        'userUnit' => $userUnit,
        'namaUserUnit' => $namaUserUnit,
        'totalPerluDitinjau' => $totalPerluDitinjau,
        'totalTayangUnit' => $totalTayangUnit,
    ])

    <!-- Flash Messages -->
    @if(session('sukses'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3.5 rounded-2xl text-xs sm:text-sm flex items-center gap-2.5 shadow-2xs">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span class="font-semibold">{{ session('sukses') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3.5 rounded-2xl text-xs sm:text-sm flex items-center gap-2.5 shadow-2xs">
            <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="9" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01" />
            </svg>
            <span class="font-semibold">{{ session('error') }}</span>
        </div>
    @endif

    <!-- 3 Kartu Ringkasan (Summary Cards) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <a href="{{ route('validator.tervalidasi') }}"
           class="bg-white rounded-2xl p-4 border shadow-2xs transition flex items-center justify-between {{ !request()->filled('status') && request('validated_by') !== 'me' ? 'border-emerald-400 ring-2 ring-emerald-500/15' : 'border-gray-100 hover:border-emerald-300' }}">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Tayang di Unit Ini</p>
                <p class="text-2xl font-extrabold text-emerald-700 mt-0.5">{{ $totalTayangUnit ?? 0 }}</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm">✓</span>
        </a>

        <a href="{{ route('validator.tervalidasi', ['status' => 'dalam_pembaruan']) }}"
           class="bg-white rounded-2xl p-4 border shadow-2xs transition flex items-center justify-between {{ in_array(request('status'), ['dalam_pembaruan', 'perlu_pembaruan'], true) ? 'border-amber-400 ring-2 ring-amber-500/15' : 'border-gray-100 hover:border-amber-300' }}">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Dalam Siklus Pembaruan</p>
                <p class="text-2xl font-extrabold text-amber-700 mt-0.5">{{ $totalDalamSiklusPembaruan ?? 0 }}</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-sm">↻</span>
        </a>

        <a href="{{ route('validator.tervalidasi', ['validated_by' => 'me']) }}"
           class="bg-white rounded-2xl p-4 border shadow-2xs transition flex items-center justify-between {{ request('validated_by') === 'me' ? 'border-[#741228] ring-2 ring-[#741228]/15' : 'border-gray-100 hover:border-rose-300' }}">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Divalidasi oleh Saya</p>
                <p class="text-2xl font-extrabold text-[#741228] mt-0.5">{{ $totalDivalidasiSaya ?? 0 }}</p>
            </div>
            <span class="w-10 h-10 rounded-xl bg-rose-50 text-[#741228] flex items-center justify-center font-bold text-sm">★</span>
        </a>
    </div>

    <!-- Baris Pencarian & Filter (Tanpa Filter Unit karena terisolasi otomatis) -->
    <div class="bg-white rounded-3xl p-4 sm:p-5 border border-gray-100 shadow-sm">
        <form action="{{ route('validator.tervalidasi') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
            @if(request('validated_by') === 'me')
                <input type="hidden" name="validated_by" value="me">
            @endif

            <!-- Input Cari Kata Kunci -->
            <div class="sm:col-span-5 relative">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <input type="text"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Cari pertanyaan, jawaban, tag, atau penulis..."
                       class="w-full pl-9 pr-3.5 py-2.5 bg-gray-50/70 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:bg-white focus:outline-none focus:border-[#741228] focus:ring-2 focus:ring-[#741228]/15 transition">
            </div>

            <!-- Dropdown Semua Kategori -->
            <div class="sm:col-span-3">
                <select name="kategori_id"
                        class="w-full py-2.5 px-3 bg-gray-50/70 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-700 font-medium focus:bg-white focus:outline-none focus:border-[#741228] transition cursor-pointer">
                    <option value="">Semua Kategori</option>
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat->id }}" {{ request('kategori_id') == $kat->id ? 'selected' : '' }}>
                            {{ $kat->nama_kategori }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Dropdown Semua Status (Tayang / Perlu Pembaruan) -->
            <div class="sm:col-span-2">
                <select name="status"
                        class="w-full py-2.5 px-3 bg-gray-50/70 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-700 font-medium focus:bg-white focus:outline-none focus:border-[#741228] transition cursor-pointer">
                    <option value="">Semua Status</option>
                    <option value="tayang" {{ request('status') === 'tayang' ? 'selected' : '' }}>Tayang</option>
                    <option value="perlu_pembaruan" {{ request('status') === 'perlu_pembaruan' ? 'selected' : '' }}>Perlu Pembaruan</option>
                </select>
            </div>

            <!-- Tombol Filter & Reset -->
            <div class="sm:col-span-2 flex items-center gap-2">
                <button type="submit"
                        class="w-full py-2.5 px-3 bg-[#741228] hover:bg-[#5e0d1f] text-white rounded-xl text-xs font-bold transition text-center shadow-2xs cursor-pointer">
                    Filter
                </button>
                @if(request()->hasAny(['q', 'kategori_id', 'status', 'validated_by']))
                    <a href="{{ route('validator.tervalidasi') }}"
                       class="py-2.5 px-3 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-xs font-bold transition text-center" title="Reset Filter">
                        ✕
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Konten Tervalidasi (Ala Super Admin) -->
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-700">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-extrabold uppercase tracking-wider text-gray-400">
                        <th class="py-4 px-5 min-w-[240px]">PERTANYAAN &amp; JAWABAN</th>
                        <th class="py-4 px-4 whitespace-nowrap">KATEGORI</th>
                        <th class="py-4 px-4 whitespace-nowrap">PENULIS &amp; VALIDATOR</th>
                        <th class="py-4 px-4 text-center whitespace-nowrap">STATUS</th>
                        <th class="py-4 px-5 text-right whitespace-nowrap">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 font-medium text-xs sm:text-sm">
                    @forelse($pertanyaans as $item)
                    @php
                        $isDirectSuperAdmin = $item->user && $item->user->role === 'super_admin'
                            && (!$item->disetujuiOleh || $item->disetujuiOleh->role === 'super_admin');
                    @endphp
                    <tr class="hover:bg-gray-50/60 transition">
                        <td class="py-4 px-5">
                            <h4 class="font-bold text-gray-900 leading-snug line-clamp-1 mb-1">
                                {{ $item->judul_pertanyaan }}
                            </h4>
                            <p class="text-xs text-gray-400 line-clamp-2 leading-relaxed">
                                {{ Str::limit(strip_tags($item->isi_jawaban), 120) }}
                            </p>
                            @if($item->is_perlu_pembaruan && $item->catatan_pembaruan)
                                <p class="text-[11px] text-amber-800 bg-amber-50/80 border border-amber-200/80 rounded-lg px-2 py-1 mt-1.5 line-clamp-1">
                                    <strong>Arahan:</strong> {{ $item->catatan_pembaruan }}
                                </p>
                            @endif
                            @if($item->tags && $item->tags->count() > 0)
                                <div class="flex flex-wrap gap-1 mt-2">
                                    @foreach($item->tags->take(3) as $t)
                                        <span class="text-[10px] bg-gray-100 text-gray-600 px-2 py-0.5 rounded-md font-semibold">#{{ $t->nama_tag }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td class="py-4 px-4 whitespace-nowrap">
                            <div class="flex flex-col gap-1 items-start">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-semibold bg-[#FFF5F6] text-[#741228] border border-rose-100">
                                    {{ $item->kategori->nama_kategori ?? 'Umum' }}
                                </span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[10px] font-bold {{ $item->badge_class }}">
                                    {{ $item->nama_fakultas }}
                                </span>
                            </div>
                        </td>
                        <td class="py-4 px-4 whitespace-nowrap">
                            @if($isDirectSuperAdmin)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    Langsung oleh Super Admin
                                </span>
                                <p class="text-[11px] text-gray-400 mt-1">{{ $item->user->name ?? 'Super Admin' }}</p>
                            @else
                                <p class="text-xs text-gray-800">
                                    <span class="text-gray-400 font-normal">Penulis:</span>
                                    <strong class="font-bold">{{ $item->user->name ?? 'Data Entry' }}</strong>
                                </p>
                                @if($item->disetujuiOleh && $item->disetujuiOleh->role === 'super_admin')
                                    <p class="text-[11px] text-indigo-700 font-semibold mt-0.5">
                                        Validasi: Langsung oleh Super Admin
                                    </p>
                                @elseif($item->disetujuiOleh)
                                    <p class="text-[11px] text-emerald-700 font-semibold mt-0.5">
                                        Validator: {{ $item->disetujuiOleh->name }}
                                    </p>
                                @else
                                    <p class="text-[11px] text-gray-400 mt-0.5">
                                        Validator: Terverifikasi
                                    </p>
                                @endif
                            @endif
                        </td>
                        <td class="py-4 px-4 text-center whitespace-nowrap">
                            @if($item->is_perlu_pembaruan)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-300">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-ping"></span>
                                    Perlu Pembaruan
                                </span>
                            @elseif($item->is_pembaruan_menunggu_validasi)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span>
                                    Pembaruan Ditinjau
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Tayang
                                </span>
                            @endif
                        </td>
                        <td class="py-4 px-5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1.5 flex-nowrap whitespace-nowrap">
                                <a href="{{ route('pertanyaan.show', ['pertanyaan' => $item->id, 'from' => 'tervalidasi']) }}"
                                   class="px-2.5 py-1.5 rounded-lg border border-gray-200 text-xs font-bold text-gray-700 hover:bg-gray-50 transition whitespace-nowrap"
                                   title="Lihat Detail & Riwayat Jawaban Lama">
                                    Detail
                                </a>

                                @if(!$item->status_pembaruan)
                                    <button type="button"
                                            onclick="openModalMintaPembaruan({{ $item->id }})"
                                            class="px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-xs font-bold text-amber-800 hover:bg-amber-100 transition cursor-pointer whitespace-nowrap"
                                            title="Minta pembaruan kebijakan baru ke Data Entry unit">
                                        Minta Pembaruan
                                    </button>
                                @elseif($item->is_perlu_pembaruan)
                                    <a href="{{ route('validator.index', ['status' => 'menunggu_data_entry', 'selected' => $item->id]) }}"
                                       class="px-2.5 py-1.5 rounded-lg bg-amber-50/70 border border-amber-200 text-[11px] font-bold text-amber-700 hover:bg-amber-100 transition whitespace-nowrap"
                                       title="Pantau progres Data Entry di Antrean Validasi">
                                        Pantau Progres
                                    </a>
                                @else
                                    <a href="{{ route('validator.index', ['status' => 'perlu_ditinjau', 'selected' => $item->id]) }}"
                                       class="px-2.5 py-1.5 rounded-lg bg-purple-50 border border-purple-200 text-[11px] font-bold text-purple-700 hover:bg-purple-100 transition whitespace-nowrap"
                                       title="Periksa usulan pembaruan di Antrean Validasi">
                                        Tinjau Revisi
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-12 px-6 text-center text-gray-400">
                            <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <p class="font-bold text-gray-700 text-sm">Belum Ada Konten Tervalidasi</p>
                            <p class="text-xs text-gray-400 mt-1">Konten yang telah disetujui dan tayang di unit Anda akan muncul di sini.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="p-4 sm:p-5 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
            <div>
                @if($pertanyaans->onFirstPage())
                    <span class="px-3 py-1.5 rounded-lg border border-gray-100 text-gray-300 cursor-not-allowed select-none">&laquo; Sebelumnya</span>
                @else
                    <a href="{{ $pertanyaans->previousPageUrl() }}" class="px-3 py-1.5 rounded-lg border border-gray-200 text-[#741228] font-bold hover:bg-rose-50 transition">&laquo; Sebelumnya</a>
                @endif
            </div>

            <span class="px-3 py-1.5 text-gray-400 font-medium">Hal. {{ $pertanyaans->currentPage() }} dari {{ max(1, $pertanyaans->lastPage()) }}</span>

            <div>
                @if($pertanyaans->hasMorePages())
                    <a href="{{ $pertanyaans->nextPageUrl() }}" class="px-3 py-1.5 rounded-lg border border-gray-200 text-[#741228] font-bold hover:bg-rose-50 transition">Selanjutnya &raquo;</a>
                @else
                    <span class="px-3 py-1.5 rounded-lg border border-gray-100 text-gray-300 cursor-not-allowed select-none">Selanjutnya &raquo;</span>
                @endif
            </div>
        </div>
    </div>

    <!-- Modal Minta Pembaruan Kebijakan -->
    <div id="modalMintaPembaruan" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4">
        <div class="bg-white rounded-3xl p-6 sm:p-7 max-w-lg w-full shadow-2xl border border-gray-100 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                    <h3 class="text-base font-extrabold text-gray-900">Minta Pembaruan Kebijakan</h3>
                </div>
                <button type="button" onclick="closeModalMintaPembaruan()" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg">✕</button>
            </div>
            <form id="formMintaPembaruan" action="" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="modalCatatanPembaruan" class="block text-xs font-bold text-gray-800 mb-1">
                        Catatan Arahan Kebijakan Baru <span class="text-rose-500">*</span>
                    </label>
                    <p class="text-[11px] text-gray-400 mb-2">Tuliskan instruksi atau poin kebijakan baru yang harus disesuaikan oleh Data Entry unit.</p>
                    <textarea id="modalCatatanPembaruan" name="catatan_pembaruan" rows="4" required placeholder="Contoh: Perbarui jawaban sesuai SK Rektor terbaru mengenai perpanjangan masa pembayaran..." class="w-full p-3.5 bg-gray-50 border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 focus:bg-white focus:outline-none focus:border-[#741228] transition leading-relaxed"></textarea>
                </div>
                <div class="p-3 bg-amber-50 rounded-xl border border-amber-200 text-[11px] text-amber-900 font-medium leading-relaxed">
                    <strong>Alur Otomatis:</strong> Tugas akan dikirim ke Data Entry pembuat awal (jika masih aktif) atau masuk ke <strong>Antrean Bersama Unit</strong>. Selama revisi dikerjakan, jawaban lama <u>tetap tayang</u> di halaman mahasiswa dan progresnya tampil pada filter <strong>Menunggu Data Entry</strong> di menu Antrean Validasi.
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModalMintaPembaruan()" class="px-4 py-2 rounded-xl text-xs font-bold text-gray-600 hover:bg-gray-100">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-[#741228] hover:bg-[#5e0d1f] shadow-sm cursor-pointer">Kirim ke Data Entry</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
    function openModalMintaPembaruan(id) {
        const form = document.getElementById('formMintaPembaruan');
        if (form) {
            form.action = `/pertanyaan/${id}/minta-pembaruan`;
        }
        const m = document.getElementById('modalMintaPembaruan');
        if (m) m.classList.remove('hidden');
    }

    function closeModalMintaPembaruan() {
        const m = document.getElementById('modalMintaPembaruan');
        if (m) m.classList.add('hidden');
    }
</script>
@endsection
