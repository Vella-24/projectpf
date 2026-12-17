@extends('layouts.superadmin')

@section('title', 'Perbarui Langsung Kebijakan - Super Admin ASK UBAYA')
@section('page_title', 'Perbarui Langsung (Jalur Cepat)')

@section('content')
<div class="space-y-6 w-full">

    <form id="form-perbarui-langsung" action="{{ route('superadmin.pertanyaan.perbaruiLangsung', $pertanyaan->id) }}" method="POST">
        @csrf
        @method('PUT')

        <!-- Sub-Bar Navigasi & Aksi -->
        <div class="flex flex-wrap items-center justify-between gap-3 pb-2">
            <a href="{{ route('superadmin.pertanyaan.index') }}"
               class="inline-flex items-center gap-2 text-xs font-bold text-gray-500 hover:text-gray-800 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali ke Kelola Pengetahuan</span>
            </a>

            <button type="submit"
                    class="btn-submit-action inline-flex items-center gap-2 px-6 py-2.5 bg-[#741228] hover:bg-[#5e0d1f] text-white rounded-2xl text-xs font-bold transition shadow-md hover:shadow-lg cursor-pointer">
                <svg class="w-4 h-4 text-rose-200" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
                <span>Simpan &amp; Tayangkan Langsung</span>
            </button>
        </div>

        <!-- Header -->
        <div class="mb-6">
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
                    Perbarui Langsung Kebijakan
                </h1>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#FFF5F6] text-[#741228] border border-rose-200">
                    Jalur 1 • Jalur Cepat Super Admin
                </span>
            </div>
            <p class="text-xs sm:text-sm text-gray-500 mt-1 font-medium">
                Gunakan jalur ini untuk perubahan kebijakan mendesak. Jawaban lama otomatis tersimpan ke riwayat arsip dan jawaban baru langsung tayang di halaman mahasiswa tanpa pemeriksaan Validator.
            </p>
        </div>

        @if($pertanyaan->status_pembaruan)
            <div class="bg-amber-50 border border-amber-200 text-amber-900 p-4 rounded-2xl mb-6 text-xs shadow-2xs flex items-start gap-3">
                <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <div>
                    <p class="font-bold">Catatan Siklus Jalur 2 Aktif:</p>
                    <p class="mt-0.5 leading-relaxed">
                        Pertanyaan ini sedang dalam status <strong>{{ $pertanyaan->is_perlu_pembaruan ? 'Perlu Pembaruan (Data Entry)' : 'Menunggu Validasi' }}</strong>. Menyimpan pembaruan langsung akan menuntaskan dan menggantikan antrean Jalur 2 tersebut dengan jawaban mendesak ini.
                    </p>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-2xl mb-6 text-xs shadow-2xs">
                <p class="font-bold mb-1">Mohon lengkapi formulir dengan benar:</p>
                <ul class="list-disc list-inside space-y-0.5 pl-4 text-rose-700">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-3xl p-6 sm:p-8 lg:p-10 border border-gray-100 shadow-sm space-y-7">

            <!-- Pratinjau Jawaban Lama (Yang Akan Diarsipkan) -->
            <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-gray-600 uppercase tracking-wider">
                        Jawaban Aktif Saat Ini (Otomatis Masuk Riwayat Arsip)
                    </span>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                        Sedang Tayang
                    </span>
                </div>
                <div class="text-xs sm:text-sm text-gray-700 bg-white p-3.5 rounded-xl border border-gray-200/70 whitespace-pre-line break-words leading-relaxed">{{ $pertanyaan->isi_jawaban }}</div>
            </div>

            <!-- Informasi Pertanyaan -->
            <div class="space-y-4">
                <div>
                    <label for="judul_pertanyaan" class="block text-xs font-bold text-gray-800 mb-1">
                        Pertanyaan <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           id="judul_pertanyaan"
                           name="judul_pertanyaan"
                           value="{{ old('judul_pertanyaan', $pertanyaan->judul_pertanyaan) }}"
                           required
                           autocomplete="off"
                           class="w-full px-4 py-3 bg-white rounded-2xl border border-gray-200 text-xs sm:text-sm font-medium text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#741228]/20 focus:border-[#741228] transition">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="kategori_id" class="block text-xs font-bold text-gray-800 mb-1">
                            Kategori <span class="text-rose-500">*</span>
                        </label>
                        <select id="kategori_id" name="kategori_id" required
                                class="w-full px-4 py-3 bg-white rounded-2xl border border-gray-200 text-xs sm:text-sm font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#741228]/20 focus:border-[#741228] transition cursor-pointer">
                            @foreach($kategoris as $kat)
                                <option value="{{ $kat->id }}" {{ old('kategori_id', $pertanyaan->kategori_id) == $kat->id ? 'selected' : '' }}>
                                    {{ $kat->nama_kategori }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="fakultas" class="block text-xs font-bold text-gray-800 mb-1">
                            Target Sasaran Unit / Fakultas <span class="text-rose-500">*</span>
                        </label>
                        <select id="fakultas" name="fakultas" required
                                class="w-full px-4 py-3 bg-white rounded-2xl border border-gray-200 text-xs sm:text-sm font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#741228]/20 focus:border-[#741228] transition cursor-pointer">
                            <option value="umum" {{ old('fakultas', $pertanyaan->fakultas ?? 'umum') == 'umum' ? 'selected' : '' }}>
                                Umum (Semua Fakultas)
                            </option>
                            @foreach($daftarFakultas as $kodeFak => $namaFak)
                                <option value="{{ $kodeFak }}" {{ old('fakultas', $pertanyaan->fakultas) == $kodeFak ? 'selected' : '' }}>
                                    {{ $namaFak }} (Kode: {{ $kodeFak }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <hr class="border-gray-100">

            <!-- Jawaban Baru & Catatan Perubahan -->
            <div class="space-y-4">
                <div>
                    <label for="isi_jawaban" class="block text-xs font-bold text-gray-800 mb-1">
                        Jawaban Terbaru (Langsung Tayang di Mahasiswa) <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="isi_jawaban"
                              name="isi_jawaban"
                              rows="6"
                              required
                              class="w-full px-4 py-3 bg-white rounded-2xl border border-gray-200 text-xs sm:text-sm font-medium text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#741228]/20 focus:border-[#741228] transition resize-y leading-relaxed">{{ old('isi_jawaban', $pertanyaan->isi_jawaban) }}</textarea>
                </div>

                <div>
                    <label for="catatan_perubahan" class="block text-xs font-bold text-gray-800 mb-1">
                        Catatan / Dasar Kebijakan Mendesak <span class="text-gray-400 font-normal">(Opsional, tersimpan di riwayat)</span>
                    </label>
                    <input type="text"
                           id="catatan_perubahan"
                           name="catatan_perubahan"
                           value="{{ old('catatan_perubahan') }}"
                           placeholder="Contoh: Penyesuaian mendesak sesuai edaran Rektor No. 15/2026"
                           class="w-full px-4 py-3 bg-white rounded-2xl border border-gray-200 text-xs sm:text-sm font-medium text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#741228]/20 focus:border-[#741228] transition">
                </div>

                <!-- Tag -->
                <div>
                    <label for="input-tag" class="block text-xs font-bold text-gray-800 mb-1">
                        Kata Kunci / Tag <span class="text-gray-400 font-normal">(Opsional)</span>
                    </label>
                    <div class="flex items-center gap-2 mb-2">
                        <input type="text"
                               id="input-tag"
                               list="saran-tag"
                               placeholder="Ketik kata kunci lalu tekan Enter atau tombol Tambah"
                               autocomplete="off"
                               class="flex-1 min-w-0 px-4 py-3 bg-white rounded-2xl border border-gray-200 text-xs sm:text-sm font-medium text-gray-800 focus:outline-none focus:ring-2 focus:ring-[#741228]/20 focus:border-[#741228] transition">
                        <datalist id="saran-tag">
                            @foreach ($tags as $tag)
                                <option value="{{ $tag->nama_tag }}"></option>
                            @endforeach
                        </datalist>
                        <button type="button" id="tambah-tag"
                                class="px-5 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-2xl text-xs font-bold transition shrink-0 cursor-pointer">
                            Tambah
                        </button>
                    </div>
                    @php
                        $existingTags = old('tags', $pertanyaan->tags->pluck('nama_tag')->toArray());
                    @endphp
                    <div id="daftar-tag" class="flex flex-wrap gap-2 min-h-[32px]">
                        @foreach ($existingTags as $namaTag)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-semibold bg-rose-50 text-[#741228] border border-rose-200/80 shadow-2xs">
                                <span>{{ $namaTag }}</span>
                                <button type="button" class="hapus-tag text-rose-400 hover:text-rose-700 text-sm leading-none cursor-pointer">&times;</button>
                                <input type="hidden" name="tags[]" value="{{ $namaTag }}">
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="pt-6 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-end gap-3">
                <a href="{{ route('superadmin.pertanyaan.index') }}"
                   class="px-5 py-2.5 bg-gray-50 hover:bg-gray-100 text-gray-600 rounded-2xl text-xs font-bold transition text-center border border-gray-200">
                    Batal
                </a>
                <button type="submit"
                        class="btn-submit-action inline-flex items-center justify-center gap-2 px-6 py-2.5 bg-[#741228] hover:bg-[#5e0d1f] text-white rounded-2xl text-xs font-bold transition shadow-md hover:shadow-lg cursor-pointer">
                    <svg class="w-4 h-4 text-rose-200" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span>Simpan &amp; Tayangkan Langsung</span>
                </button>
            </div>
        </div>
    </form>

</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const inputTag = document.getElementById('input-tag');
        const tombolTambah = document.getElementById('tambah-tag');
        const daftarTag = document.getElementById('daftar-tag');

        function buatChipTag(namaTag) {
            const span = document.createElement('span');
            span.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-semibold bg-rose-50 text-[#741228] border border-rose-200/80 shadow-2xs';

            const teks = document.createElement('span');
            teks.textContent = namaTag;

            const tombolHapus = document.createElement('button');
            tombolHapus.type = 'button';
            tombolHapus.className = 'hapus-tag text-rose-400 hover:text-rose-700 text-sm leading-none ml-1 cursor-pointer';
            tombolHapus.innerHTML = '&times;';

            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'tags[]';
            hiddenInput.value = namaTag;

            span.appendChild(teks);
            span.appendChild(tombolHapus);
            span.appendChild(hiddenInput);

            return span;
        }

        function tambahTag() {
            const nilai = inputTag.value.trim().toLowerCase();
            if (nilai === '') return;

            const tagSudahAda = Array.from(daftarTag.querySelectorAll('input[type="hidden"]'))
                .some(input => input.value.toLowerCase() === nilai);

            if (tagSudahAda) {
                inputTag.value = '';
                return;
            }

            daftarTag.appendChild(buatChipTag(nilai));
            inputTag.value = '';
        }

        if (tombolTambah) tombolTambah.addEventListener('click', tambahTag);
        if (inputTag) {
            inputTag.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    tambahTag();
                }
            });
        }
        if (daftarTag) {
            daftarTag.addEventListener('click', function (e) {
                if (e.target.classList.contains('hapus-tag')) {
                    e.target.closest('span').remove();
                }
            });
        }
    });
</script>
@endsection
