@extends('layouts.data-entry')

@section('title', 'ASK UBAYA - Ubah Pengetahuan')
@section('page_title', 'Ubah Pengetahuan')

@section('content')
<div class="space-y-6 pt-2">

    <!-- Form Pembungkus Utama -->
    <form id="form-pengetahuan" action="{{ route('pertanyaan.update', $pertanyaan->id) }}" method="POST">
        @csrf
        @method('PUT')

        <!-- Input Tersembunyi untuk Status -->
        <input type="hidden" name="status" id="input-status" value="{{ old('status', $pertanyaan->status) }}">

        <!-- Sub-Bar Navigasi & Aksi Tombol -->
        <div class="flex items-center justify-between pb-2">
            <!-- Tombol Kembali -->
            <a href="{{ route('pertanyaan.index') }}" 
               class="inline-flex items-center gap-2 text-xs font-bold text-gray-500 hover:text-gray-800 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali</span>
            </a>

            <!-- Tombol Aksi Simpan Draf & Kirim Validasi -->
            <div class="flex items-center gap-3">
                @if($pertanyaan->is_perlu_pembaruan)
                    @if($pertanyaan->mode_penugasan === \App\Models\Pertanyaan::MODE_ANTREAN_UNIT && (int)$pertanyaan->pembaruan_ditangani_oleh === (int)session('user.id'))
                        <button type="button"
                                onclick="if(confirm('Lepaskan tugas ini kembali ke Antrean Bersama Unit?')) document.getElementById('form-lepas-pembaruan').submit();"
                                class="px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-2xl text-xs font-bold transition shadow-sm cursor-pointer">
                            Lepas Tugas
                        </button>
                    @endif
                    <button type="button" 
                            onclick="submitDenganStatus('menunggu_validasi')" 
                            class="btn-submit-action inline-flex items-center gap-2 px-6 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-2xl text-xs font-bold transition shadow-md hover:shadow-lg cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                        </svg>
                        <span>Kirim Pembaruan ke Validator</span>
                    </button>
                @else
                    <!-- Simpan sebagai Draf -->
                    <button type="button" 
                            onclick="submitDenganStatus('draft')" 
                            class="btn-submit-action px-5 py-2.5 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-2xl text-xs font-bold transition shadow-sm hover:shadow">
                        Simpan Draf
                    </button>

                    <!-- Kirim Ulang untuk Validasi -->
                    <button type="button" 
                            onclick="submitDenganStatus('menunggu_validasi')" 
                            class="btn-submit-action inline-flex items-center gap-2 px-6 py-2.5 bg-[#741228] hover:bg-[#5e0d1f] text-white rounded-2xl text-xs font-bold transition shadow-md hover:shadow-lg">
                        <span>Kirim untuk Validasi</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                @endif
            </div>
        </div>

        <!-- Judul Halaman & Subjudul -->
        <div class="mb-6">
            <div class="flex items-center gap-3">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
                    Ubah pengetahuan
                </h1>
                @if($pertanyaan->is_perlu_pembaruan)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-ping"></span>
                        Perlu Pembaruan Kebijakan
                    </span>
                @elseif((int)$pertanyaan->status === 1)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        Menunggu Validasi
                    </span>
                @elseif((int)$pertanyaan->status === 2)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Disetujui
                    </span>
                @elseif((int)$pertanyaan->status === 3)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                        Ditolak / Perlu Revisi
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-700 border border-gray-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                        Draft
                    </span>
                @endif
            </div>
            <p class="text-xs sm:text-sm text-gray-500 mt-1 font-medium">
                Perbarui pertanyaan, jawaban, atau perbaiki catatan dari validator.
            </p>
        </div>

        <!-- Alert Arahan Pembaruan Kebijakan Baru jika ada -->
        @if($pertanyaan->is_perlu_pembaruan)
            <div class="bg-amber-50 border-2 border-amber-300 text-amber-950 p-5 rounded-2xl mb-6 text-xs shadow-sm flex items-start gap-3.5">
                <div class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div class="space-y-1.5 flex-1">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <span class="font-extrabold text-sm text-amber-950">Arahan Pembaruan Kebijakan Baru:</span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-200 text-amber-900">
                            Akses Edit Terbuka
                        </span>
                    </div>
                    <p class="text-xs text-amber-900 font-semibold leading-relaxed bg-amber-100/60 p-3 rounded-xl border border-amber-200">
                        {{ $pertanyaan->catatan_pembaruan }}
                    </p>
                    <div class="text-[11px] text-amber-800 font-medium pt-1 flex items-center justify-between flex-wrap gap-2">
                        <span>
                            Diminta oleh: <strong>{{ $pertanyaan->pembaruanDimintaOlehUser->name ?? 'Validator / Super Admin' }}</strong>
                            @if($pertanyaan->pembaruan_diminta_pada)
                                &bull; {{ \Carbon\Carbon::parse($pertanyaan->pembaruan_diminta_pada)->isoFormat('D MMMM Y, HH:mm') }}
                            @endif
                        </span>
                        <span class="text-emerald-700 font-bold flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            Jawaban lama tetap tayang di mahasiswa
                        </span>
                    </div>
                </div>
            </div>
        @endif

        <!-- Alert Catatan Validator jika statusnya ditolak / revisi -->
        @if($pertanyaan->catatan_validator)
            <div class="bg-amber-50 border border-amber-200 text-amber-900 p-4 rounded-2xl mb-6 text-xs shadow-sm flex items-start gap-3">
                <div class="w-6 h-6 rounded-full bg-amber-200/80 text-amber-800 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                    </svg>
                </div>
                <div>
                    <p class="font-bold text-amber-900">Catatan Perbaikan dari Validator:</p>
                    <p class="mt-0.5 text-amber-800 font-medium leading-relaxed">{{ $pertanyaan->catatan_validator }}</p>
                </div>
            </div>
        @endif

        <!-- Alert Error Validasi jika ada -->
        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-2xl mb-6 text-xs shadow-sm">
                <div class="flex items-center gap-2 font-bold mb-1">
                    <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01" />
                    </svg>
                    <span>Mohon lengkapi formulir dengan benar:</span>
                </div>
                <ul class="list-disc list-inside space-y-0.5 pl-6 text-rose-700">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Form Utama (Single Card Tanpa Status Dokumen Duplikat) -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 lg:p-10 border border-gray-100 shadow-sm space-y-8 w-full">
            
            <!-- BAGIAN 1: Informasi Pertanyaan -->
            <div class="space-y-5">
                <div class="flex items-center gap-3">
                    <div class="w-7 h-7 rounded-full bg-[#741228] text-white font-extrabold text-xs flex items-center justify-center shrink-0">
                        1
                    </div>
                    <h2 class="text-base font-bold text-gray-900 tracking-tight">Informasi pertanyaan</h2>
                </div>

                <!-- Pertanyaan * -->
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label for="judul_pertanyaan" class="block text-xs font-bold text-gray-800">
                            Pertanyaan <span class="text-rose-500">*</span>
                        </label>
                        @if($pertanyaan->is_perlu_pembaruan)
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-600 border border-gray-200">
                                <svg class="w-3 h-3 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                                Terkunci pada Mode Pembaruan Kebijakan
                            </span>
                        @endif
                    </div>
                    <p class="text-[11px] text-gray-400 mb-2">
                        {{ $pertanyaan->is_perlu_pembaruan ? 'Judul pertanyaan terkunci selama pembaruan kebijakan. Anda hanya dapat mengubah isi jawaban dan kata kunci (tag).' : 'Tuliskan pertanyaan dengan bahasa yang biasa digunakan mahasiswa.' }}
                    </p>
                    <input type="text" 
                           id="judul_pertanyaan" 
                           name="judul_pertanyaan" 
                           value="{{ $pertanyaan->is_perlu_pembaruan ? $pertanyaan->judul_pertanyaan : old('judul_pertanyaan', $pertanyaan->judul_pertanyaan) }}" 
                           placeholder="Contoh: Bagaimana cara mengajukan cuti kuliah?" 
                           @if($pertanyaan->is_perlu_pembaruan) readonly disabled @else required @endif
                           autocomplete="off"
                           class="w-full px-4 py-3 {{ $pertanyaan->is_perlu_pembaruan ? 'bg-gray-100 text-gray-600 cursor-not-allowed' : 'bg-white text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#741228]/20 focus:border-[#741228]' }} rounded-2xl border border-gray-200 text-xs sm:text-sm font-medium placeholder-gray-400 transition shadow-sm">

                    @if(!$pertanyaan->is_perlu_pembaruan)
                    <!-- Peringatan Kemiripan Fuzzy (Levenshtein Distance) - BLOKIR INPUT DUPLIKAT -->
                    <div id="kemiripan-wrapper" class="hidden mt-3">
                        <div class="bg-rose-50 border-2 border-rose-300 rounded-2xl p-4 text-xs shadow-md transition-all">
                            <div class="flex items-start gap-3">
                                <span class="p-2 rounded-xl bg-rose-100 text-rose-700 shrink-0 mt-0.5">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <circle cx="12" cy="12" r="9" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01" />
                                    </svg>
                                </span>
                                <div class="space-y-1">
                                    <p class="font-extrabold text-rose-900 text-sm" id="kemiripan-title">
                                        ⛔ Pertanyaan Serupa Terdeteksi (Penyimpanan Diblokir)!
                                    </p>
                                    <p class="text-xs text-rose-800 leading-relaxed font-medium" id="kemiripan-desc">
                                        Sistem mendeteksi pertanyaan ini serupa dengan data lain yang sudah ada di unit Anda atau unit Umum. Penyimpanan diblokir untuk mencegah data ganda. Silakan ubah rumusan pertanyaan Anda.
                                    </p>
                                </div>
                            </div>

                            <!-- Daftar Pertanyaan Mirip -->
                            <div id="daftar-pertanyaan-mirip" class="mt-3 space-y-2 border-t border-rose-200 pt-3">
                                <!-- Render dinamis via JS -->
                            </div>

                            <div class="mt-3 pt-2.5 border-t border-rose-200 text-[11px] text-rose-700 font-medium">
                                🛑 <em>Penyimpanan tidak dapat dilanjutkan hingga pertanyaan diubah dan tidak lagi serupa dengan data di atas.</em>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>

                <!-- Grid Kategori & Target Sasaran Fakultas -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Kategori Pertanyaan * -->
                    <div>
                        <label for="kategori_id" class="block text-xs font-bold text-gray-800 mb-1">
                            Kategori <span class="text-rose-500">*</span>
                        </label>
                        @if($pertanyaan->is_perlu_pembaruan)
                            <div class="px-4 py-3 bg-gray-100 rounded-2xl border border-gray-200 text-xs sm:text-sm font-semibold text-gray-600 cursor-not-allowed flex items-center justify-between">
                                <span>{{ $pertanyaan->kategori->nama_kategori ?? '-' }}</span>
                                <span class="text-[10px] font-bold text-gray-500">Terkunci</span>
                            </div>
                        @else
                            <select id="kategori_id" 
                                    name="kategori_id" 
                                    required 
                                    class="w-full px-4 py-3 bg-white rounded-2xl border border-gray-200 text-xs sm:text-sm font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#741228]/20 focus:border-[#741228] transition shadow-sm">
                                <option value="">Pilih kategori</option>
                                @foreach($kategoris as $kat)
                                    <option value="{{ $kat->id }}" {{ old('kategori_id', $pertanyaan->kategori_id) == $kat->id ? 'selected' : '' }}>
                                        {{ $kat->nama_kategori }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    <!-- Target Sasaran Informasi (Fakultas Otomatis) -->
                    <div>
                        <label class="block text-xs font-bold text-gray-800 mb-1">
                            Unit Pengelola Pertanyaan
                        </label>
                        <div class="flex items-center gap-2 px-4 py-3 bg-gray-50 rounded-2xl border border-gray-200 text-xs sm:text-sm font-bold text-gray-800">
                            <span class="text-base">
                                {{ ($userUnit ?? session('user.unit', 'umum')) === 'umum' ? '🏛️' : '🎓' }}
                            </span>
                            <span>{{ $namaUserUnit ?? \App\Helpers\FakultasHelper::getNamaByKode($pertanyaan->fakultas ?? session('user.unit', 'umum'), true) }}</span>
                            <span class="text-[10px] ml-auto px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-semibold">
                                Terkunci Sesuai Unit
                            </span>
                        </div>
                        <p class="text-[11px] text-gray-400 mt-1">
                            Pertanyaan ini terikat pada unit pengelola akun Anda.
                        </p>
                    </div>
                </div>
            </div>

            <hr class="border-gray-100">

            <!-- BAGIAN 2: Jawaban -->
            <div class="space-y-5">
                <div class="flex items-center gap-3">
                    <div class="w-7 h-7 rounded-full bg-[#741228] text-white font-extrabold text-xs flex items-center justify-center shrink-0">
                        2
                    </div>
                    <h2 class="text-base font-bold text-gray-900 tracking-tight">Jawaban</h2>
                </div>

                @if($pertanyaan->is_perlu_pembaruan)
                    <!-- Tampilan Jawaban Saat Ini yang Tetap Tayang di Mahasiswa -->
                    <div class="p-4 bg-emerald-50/40 border border-emerald-200 rounded-2xl space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-emerald-900 uppercase tracking-wider flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                Jawaban Saat Ini (Sedang Tayang di Mahasiswa)
                            </span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200">
                                Tetap Aktif
                            </span>
                        </div>
                        <div class="text-xs sm:text-sm text-gray-700 bg-white p-3.5 rounded-xl border border-emerald-100 whitespace-pre-line leading-relaxed">
                            {{ $pertanyaan->isi_jawaban }}
                        </div>
                        <p class="text-[11px] text-emerald-800 font-medium">
                            * Jawaban di atas tidak akan berubah di halaman mahasiswa sampai jawaban baru Anda di bawah ini disetujui oleh Validator.
                        </p>
                    </div>
                @endif

                <!-- Jawaban Terverifikasi * -->
                <div>
                    <label for="isi_jawaban" class="block text-xs font-bold text-gray-800 mb-1">
                        {{ $pertanyaan->is_perlu_pembaruan ? 'Jawaban Baru yang Diajukan (Sesuai Arahan Kebijakan Baru)' : 'Jawaban terverifikasi' }} <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="isi_jawaban" 
                              name="isi_jawaban" 
                              rows="6" 
                              placeholder="Tuliskan jawaban yang jelas, ringkas, dan mudah dipahami mahasiswa..." 
                              required 
                              class="w-full px-4 py-3 bg-white rounded-2xl border border-gray-200 text-xs sm:text-sm font-medium text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#741228]/20 focus:border-[#741228] transition shadow-sm resize-y leading-relaxed">{{ old('isi_jawaban', $pertanyaan->is_perlu_pembaruan ? ($pertanyaan->draft_jawaban ?? $pertanyaan->isi_jawaban) : $pertanyaan->isi_jawaban) }}</textarea>
                </div>

                <!-- Kata Kunci (Tag System Asli yang dipertahankan) -->
                <div>
                    <label for="input-tag" class="block text-xs font-bold text-gray-800 mb-1">
                        Kata kunci
                    </label>

                    <div class="flex items-center gap-2 mb-1.5">
                        <input type="text" 
                               id="input-tag" 
                               list="saran-tag" 
                               placeholder="Ketik kata kunci lalu tekan Enter" 
                               autocomplete="off" 
                               class="w-full px-4 py-3 bg-white rounded-2xl border border-gray-200 text-xs sm:text-sm font-medium text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#741228]/20 focus:border-[#741228] transition shadow-sm">
                        
                        <datalist id="saran-tag">
                            @foreach ($tags as $tag)
                                <option value="{{ $tag->nama_tag }}"></option>
                            @endforeach
                        </datalist>

                        <button type="button" 
                                id="tambah-tag" 
                                class="px-4 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-2xl text-xs font-bold transition shrink-0">
                            Tambah
                        </button>
                    </div>
                    
                    <p class="text-[11px] text-gray-400 mb-3">
                        Kata kunci membantu mahasiswa menemukan jawaban ini.
                    </p>

                    <!-- Chip Tag Container -->
                    @php
                        $tagValues = old('tags', ($pertanyaan->is_perlu_pembaruan && is_array($pertanyaan->draft_tags)) ? $pertanyaan->draft_tags : $pertanyaan->tags->pluck('nama_tag')->toArray());
                    @endphp
                    <div id="daftar-tag" class="flex flex-wrap gap-2 min-h-[32px]">
                        @foreach ($tagValues as $namaTag)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-semibold bg-rose-50 text-[#741228] border border-rose-200/80 shadow-2xs">
                                <span>{{ $namaTag }}</span>
                                <button type="button" class="hapus-tag text-rose-400 hover:text-rose-700 text-sm leading-none">&times;</button>
                                <input type="hidden" name="tags[]" value="{{ $namaTag }}">
                            </span>
                        @endforeach
                    </div>
                </div>

            </div>

            <!-- Tombol Aksi di Bagian Bawah Formulir -->
            <div class="pt-6 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-end gap-3">
                <a href="{{ route('pertanyaan.index') }}" 
                   class="px-5 py-2.5 bg-gray-50 hover:bg-gray-100 text-gray-600 rounded-2xl text-xs font-bold transition text-center border border-gray-200">
                    Batal
                </a>
                @if($pertanyaan->is_perlu_pembaruan)
                    @if($pertanyaan->mode_penugasan === \App\Models\Pertanyaan::MODE_ANTREAN_UNIT && (int)$pertanyaan->pembaruan_ditangani_oleh === (int)session('user.id'))
                        <button type="button"
                                onclick="if(confirm('Lepaskan tugas ini kembali ke Antrean Bersama Unit?')) document.getElementById('form-lepas-pembaruan').submit();"
                                class="px-5 py-2.5 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-2xl text-xs font-bold transition shadow-sm text-center cursor-pointer">
                            Lepas Tugas
                        </button>
                    @endif
                    <button type="button" 
                            onclick="submitDenganStatus('menunggu_validasi')" 
                            class="btn-submit-action inline-flex items-center justify-center gap-2 px-6 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-2xl text-xs font-bold transition shadow-md hover:shadow-lg text-center cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                        </svg>
                        <span>Kirim Pembaruan ke Validator</span>
                    </button>
                @else
                    <button type="button" 
                            onclick="submitDenganStatus('draft')" 
                            class="btn-submit-action px-5 py-2.5 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-2xl text-xs font-bold transition shadow-sm hover:shadow text-center">
                        Simpan Draf
                    </button>
                    <button type="button" 
                            onclick="submitDenganStatus('menunggu_validasi')" 
                            class="btn-submit-action inline-flex items-center justify-center gap-2 px-6 py-2.5 bg-[#741228] hover:bg-[#5e0d1f] text-white rounded-2xl text-xs font-bold transition shadow-md hover:shadow-lg text-center">
                        <span>Kirim untuk Validasi</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                @endif
            </div>

        </div>

    </form>

    @if($pertanyaan->is_perlu_pembaruan && $pertanyaan->mode_penugasan === \App\Models\Pertanyaan::MODE_ANTREAN_UNIT && (int)$pertanyaan->pembaruan_ditangani_oleh === (int)session('user.id'))
        <form id="form-lepas-pembaruan" action="{{ route('pertanyaan.lepasPembaruan', $pertanyaan->id) }}" method="POST" class="hidden">
            @csrf
        </form>
    @endif

</div>
@endsection

@section('scripts')
<script>
    // Penanganan tombol Simpan Draf vs Kirim untuk Validasi
    function submitDenganStatus(statusBaru) {
        if (adaKemiripanTerdeteksi) {
            alert('Pertanyaan tidak dapat disimpan karena terdeteksi serupa dengan pertanyaan yang sudah ada pada unit Anda atau unit Umum. Silakan ubah rumusan pertanyaan agar tidak duplikat.');
            document.getElementById('judul_pertanyaan').focus();
            return;
        }
        if (statusBaru === 'draft') statusBaru = 0;
        if (statusBaru === 'menunggu_validasi') statusBaru = 1;
        document.getElementById('input-status').value = statusBaru;
        document.getElementById('form-pengetahuan').submit();
    }

    // Penanganan Kata Kunci / Tag Asli
    const inputTag = document.getElementById('input-tag');
    const daftarTag = document.getElementById('daftar-tag');
    const tombolTambah = document.getElementById('tambah-tag');

    function tambahTag() {
        const namaTag = inputTag.value.trim().toLowerCase();

        if (namaTag === '') return;

        const tagSudahAda = Array.from(
            daftarTag.querySelectorAll('input[name="tags[]"]')
        ).some(function(input) {
            return input.value.toLowerCase() === namaTag;
        });

        if (tagSudahAda) {
            inputTag.value = '';
            return;
        }

        const item = document.createElement('span');
        item.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-semibold bg-rose-50 text-[#741228] border border-rose-200/80 shadow-2xs';

        const teks = document.createElement('span');
        teks.textContent = namaTag;

        const tombolHapus = document.createElement('button');
        tombolHapus.type = 'button';
        tombolHapus.className = 'hapus-tag text-rose-400 hover:text-rose-700 text-sm leading-none';
        tombolHapus.innerHTML = '&times;';

        const inputHidden = document.createElement('input');
        inputHidden.type = 'hidden';
        inputHidden.name = 'tags[]';
        inputHidden.value = namaTag;

        tombolHapus.addEventListener('click', function() {
            item.remove();
        });

        item.appendChild(teks);
        item.appendChild(tombolHapus);
        item.appendChild(inputHidden);

        daftarTag.appendChild(item);
        inputTag.value = '';
    }

    tombolTambah.addEventListener('click', tambahTag);

    inputTag.addEventListener('keydown', function(event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            tambahTag();
        }
    });

    daftarTag.addEventListener('click', function(event) {
        if (event.target.classList.contains('hapus-tag')) {
            event.target.parentElement.remove();
        }
    });

    // =========================================================================
    // FUZZY MATCHING (LEVENSHTEIN DISTANCE) - DETEKSI PERTANYAAN SERUPA REAL-TIME
    // =========================================================================
    const isPolicyUpdateMode = @json($pertanyaan->is_perlu_pembaruan);
    const inputJudul = document.getElementById('judul_pertanyaan');
    const kemiripanWrapper = document.getElementById('kemiripan-wrapper');
    const daftarMirip = document.getElementById('daftar-pertanyaan-mirip');
    const formPengetahuan = document.getElementById('form-pengetahuan');

    let timerDebounce = null;
    let adaKemiripanTerdeteksi = false;

    if (inputJudul && !isPolicyUpdateMode) {
    inputJudul.addEventListener('input', function() {
        const query = this.value.trim();

        clearTimeout(timerDebounce);

        // Jika teks kurang dari 5 karakter, reset status dan sembunyikan peringatan
        if (query.length < 5) {
            kemiripanWrapper.classList.add('hidden');
            daftarMirip.innerHTML = '';
            adaKemiripanTerdeteksi = false;
            return;
        }

        // Debounce 450ms agar tidak spam request setiap huruf diketik
        timerDebounce = setTimeout(function() {
            jalankanCekKemiripan(query);
        }, 450);
    });
    }

    async function jalankanCekKemiripan(teks) {
        try {
            const response = await fetch("{{ route('pertanyaan.cekKemiripan') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    pertanyaan: teks,
                    ignore_id: {{ $pertanyaan->id }},
                    threshold: 70 // Ambang batas kemiripan 70%
                })
            });

            if (!response.ok) return;

            const data = await response.json();

            if (data.matches && data.matches.length > 0) {
                adaKemiripanTerdeteksi = true;
                renderPeringatanKemiripan(data.matches);
                // Peringatan tetap ditampilkan, tombol tetap bisa ditekan
            } else {
                adaKemiripanTerdeteksi = false;
                kemiripanWrapper.classList.add('hidden');
                daftarMirip.innerHTML = '';
            }
        } catch (error) {
            console.error('Gagal memeriksa kemiripan pertanyaan:', error);
        }
    }

    function renderPeringatanKemiripan(matches) {
        daftarMirip.innerHTML = '';

        matches.forEach(function(item, index) {
            const badgeWarna = item.kemiripan >= 80 
                ? 'bg-rose-100 text-rose-800 border-rose-300 font-extrabold'
                : 'bg-amber-100 text-amber-900 border-amber-300 font-bold';

            let statusWarna = 'bg-gray-100 text-gray-700';
            if (Number(item.status) === 2 || item.status === 'disetujui') {
                statusWarna = 'bg-emerald-100 text-emerald-800';
            } else if (Number(item.status) === 1 || item.status === 'menunggu_validasi') {
                statusWarna = 'bg-sky-100 text-sky-800';
            } else if (Number(item.status) === 3 || item.status === 'ditolak') {
                statusWarna = 'bg-rose-100 text-rose-700';
            }

            const card = document.createElement('div');
            card.className = 'p-3 bg-white/95 rounded-xl border border-amber-200/90 shadow-2xs space-y-1.5 transition';

            card.innerHTML = `
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] border ${badgeWarna}">
                            ${item.kemiripan}% Mirip
                        </span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold ${statusWarna}">
                            ${item.status_label}
                        </span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-700">
                            Unit: ${item.nama_fakultas || 'Umum'}
                        </span>
                    </div>
                    <span class="text-[10px] text-gray-400">
                        Kategori: <strong class="text-gray-600">${item.kategori}</strong>
                    </span>
                </div>

                <p class="text-xs font-bold text-gray-900 leading-snug">
                    ${escapeHtml(item.judul_pertanyaan)}
                </p>

                <div class="flex items-center justify-between text-[10px] text-gray-500 pt-1">
                    <span>Diinput oleh: <strong>${escapeHtml(item.pembuat)}</strong></span>
                    <button type="button" class="btn-toggle-jawaban font-semibold text-[#741228] hover:underline" data-target="jawaban-${index}">
                        Lihat Jawaban ▾
                    </button>
                </div>

                <div id="jawaban-${index}" class="hidden mt-2 p-2.5 bg-gray-50 rounded-lg border border-gray-100 text-[11px] text-gray-700 leading-relaxed whitespace-pre-line">
                    ${escapeHtml(item.isi_jawaban)}
                </div>
            `;

            daftarMirip.appendChild(card);
        });

        daftarMirip.querySelectorAll('.btn-toggle-jawaban').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const targetEl = document.getElementById(targetId);
                if (targetEl) {
                    const isHidden = targetEl.classList.contains('hidden');
                    targetEl.classList.toggle('hidden');
                    this.textContent = isHidden ? 'Sembunyikan Jawaban ▴' : 'Lihat Jawaban ▾';
                }
            });
        });

        kemiripanWrapper.classList.remove('hidden');
    }

    function escapeHtml(text) {
        if (!text) return '';
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.toString().replace(/[&<>"']/g, function(m) { return map[m]; });
    }
</script>
@endsection
