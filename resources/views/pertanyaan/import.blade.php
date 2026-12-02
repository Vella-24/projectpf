@extends('layouts.data-entry')

@section('title', 'Import Massal Excel (.xlsx) - ASK UBAYA')
@section('page_title', 'Import Massal Q&A')

@section('content')
<div class="space-y-6 pt-2">

    <!-- Header & Navigasi Kembali -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('pertanyaan.index') }}"
               class="inline-flex items-center gap-1.5 text-xs font-bold text-gray-500 hover:text-[#741228] transition mb-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali ke Daftar Pengetahuan</span>
            </a>
            <div class="flex items-center gap-3 flex-wrap">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
                    Import Massal Q&amp;A via Excel (.xlsx)
                </h1>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-rose-50 text-[#741228] border border-rose-200">
                    {{ $userUnit === 'umum' ? '🏛️ Unit Umum (Pusat)' : '🎓 ' . $namaUserUnit }}
                </span>
            </div>
            <p class="text-xs sm:text-sm text-gray-500 mt-1 font-medium">
                Unggah banyak pasangan pertanyaan dan jawaban sekaligus menggunakan template Excel (.xlsx), periksa pratinjau, lalu kirim ke antrean Validator unit Anda.
            </p>
        </div>

        <div class="shrink-0">
            <a href="{{ route('pertanyaan.import.template') }}"
               class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2.5 rounded-2xl text-xs font-bold shadow-sm hover:shadow transition whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Download Template Excel (.xlsx)</span>
            </a>
        </div>
    </div>

    <!-- Flash / Validation Alerts -->
    @if (session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-5 py-4 rounded-2xl text-xs sm:text-sm font-semibold flex items-center gap-3">
            <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="9" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-5 py-4 rounded-2xl text-xs sm:text-sm space-y-1">
            <p class="font-bold">Terjadi kendala pada file yang diunggah:</p>
            <ul class="list-disc list-inside text-rose-700">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Card 1: Panduan & Form Upload Excel -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-7 bg-white rounded-3xl p-6 border border-gray-100 shadow-sm space-y-4">
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-full bg-[#741228] text-white text-xs font-extrabold flex items-center justify-center">1</span>
                <h2 class="text-base font-bold text-gray-900">Unggah File Excel (.xlsx)</h2>
            </div>

            <form action="{{ route('pertanyaan.import.preview') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <label for="file_excel"
                       class="flex flex-col items-center justify-center w-full border-2 border-dashed border-gray-200 hover:border-[#741228]/60 rounded-2xl p-6 bg-gray-50/70 hover:bg-rose-50/20 transition cursor-pointer text-center">
                    <div class="w-11 h-11 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <p class="text-sm font-bold text-gray-800">Pilih berkas Excel (.xlsx)</p>
                    <p class="text-xs text-gray-400 mt-1" id="selectedFileName">Format kolom: Kategori, Pertanyaan, Jawaban, Kata Kunci (Tag) (Maks. 5 MB)</p>
                    <input type="file" id="file_excel" name="file_excel" accept=".xlsx" required
                           onchange="document.getElementById('selectedFileName').textContent = this.files[0] ? 'File dipilih: ' + this.files[0].name : 'Belum ada file dipilih';"
                           class="mt-3 text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#741228] file:text-white hover:file:bg-[#5e0d1f] cursor-pointer">
                </label>

                <div class="flex items-center justify-end gap-2">
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#741228] hover:bg-[#5e0d1f] text-white rounded-xl text-xs sm:text-sm font-bold transition shadow-sm cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <span>Unggah &amp; Lihat Pratinjau</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Card Referensi Kategori & Aturan -->
        <div class="lg:col-span-5 bg-white rounded-3xl p-6 border border-gray-100 shadow-sm space-y-3 text-xs">
            <h3 class="text-sm font-extrabold text-gray-900">Ketentuan Kolom Template (.xlsx)</h3>
            <ul class="space-y-1.5 text-gray-600 list-disc list-inside">
                <li><strong>Kategori:</strong> wajib sesuai daftar kategori valid di sistem.</li>
                <li><strong>Pertanyaan &amp; Jawaban:</strong> wajib diisi lengkap; baris kosong/invalid otomatis dilewati, sedangkan baris yang mirip/duplikat diberi peringatan dan tetap bisa dikirim ke antrean.</li>
                <li><strong>Kata Kunci (Tag):</strong> opsional &mdash; pisahkan beberapa kata kunci dengan koma (misal: <code class="px-1 py-0.5 bg-gray-100 rounded">krs, perwalian, akademik</code>).</li>
                <li><strong>Unit Otomatis:</strong> seluruh Q&amp;A otomatis masuk ke unit <strong>{{ $namaUserUnit }}</strong> sesuai akun Anda.</li>
            </ul>
            <div class="pt-2 border-t border-gray-100">
                <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2">Pilihan Kategori Valid:</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($kategoris as $kat)
                        <span class="px-2.5 py-1 rounded-lg bg-rose-50 text-[#741228] border border-rose-100 text-[11px] font-semibold">
                            {{ $kat->nama_kategori }}
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Card 2: Tabel Pratinjau Hasil Parsing Excel -->
    @if ($preview)
        @php
            $rows = $preview['rows'] ?? [];
            $summary = $preview['summary'] ?? ['total' => 0, 'valid' => 0, 'invalid' => 0, 'duplikat' => 0];
            $importableCount = (int) ($summary['valid'] ?? 0) + (int) ($summary['duplikat'] ?? 0);
        @endphp
        <div class="bg-white rounded-3xl p-6 border border-gray-100 shadow-sm space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="w-7 h-7 rounded-full bg-emerald-600 text-white text-xs font-extrabold flex items-center justify-center">2</span>
                    <div>
                        <h2 class="text-base font-bold text-gray-900">Pratinjau Data: {{ $preview['nama_file'] }}</h2>
                        <p class="text-xs text-gray-400">Periksa status tiap baris sebelum dikirim ke antrean Validator unit {{ $namaUserUnit }}.</p>
                    </div>
                </div>

                <!-- Summary Counters -->
                <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                    <span class="px-3 py-1 rounded-full bg-gray-100 text-gray-700">Total: {{ $summary['total'] }}</span>
                    <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">✓ Valid: {{ $summary['valid'] }}</span>
                    <span class="px-3 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200">⚠ Duplikat: {{ $summary['duplikat'] }}</span>
                    <span class="px-3 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200">✕ Kosong / Invalid: {{ $summary['invalid'] }}</span>
                </div>
            </div>

            <form action="{{ route('pertanyaan.import.confirm') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="preview_token" value="{{ $previewToken }}">
                <input type="hidden" name="selection_submitted" value="1">

                @if ($importableCount > 0)
                    <div class="flex items-center justify-between flex-wrap gap-2 {{ ($summary['duplikat'] ?? 0) > 0 ? 'bg-amber-50/50 border-amber-200' : 'bg-emerald-50/60 border-emerald-200' }} border rounded-2xl px-4 py-3 text-xs">
                        <label class="inline-flex items-center gap-2 font-bold {{ ($summary['duplikat'] ?? 0) > 0 ? 'text-amber-950' : 'text-emerald-900' }} cursor-pointer">
                            <input type="checkbox" id="toggleAllValid" checked onchange="toggleAllValidRows(this.checked)"
                                   class="rounded border-emerald-400 text-[#741228] focus:ring-[#741228]">
                            <span>Pilih Semua Baris Siap Kirim (<span id="selectedValidCount">{{ $importableCount }}</span> terpilih)</span>
                        </label>
                        <span class="{{ ($summary['duplikat'] ?? 0) > 0 ? 'text-amber-800' : 'text-emerald-800' }} font-medium">
                            Baris bertanda ⚠ Peringatan Duplikat tetap dapat masuk ke antrean (hapus centang jika ingin dilewati); baris kosong/invalid otomatis dilewati.
                        </span>
                    </div>
                @endif

                <div class="overflow-x-auto border border-gray-100 rounded-2xl">
                    <table class="w-full text-left text-xs text-gray-700">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100 text-[11px] font-extrabold uppercase tracking-wider text-gray-400">
                                <th class="py-3 px-3 text-center w-10">Pilih</th>
                                <th class="py-3 px-3 text-center w-16">Baris</th>
                                <th class="py-3 px-4">Kategori</th>
                                <th class="py-3 px-4 min-w-[220px]">Pertanyaan</th>
                                <th class="py-3 px-4 min-w-[220px]">Jawaban</th>
                                <th class="py-3 px-4 min-w-[150px]">Kata Kunci (Tag)</th>
                                <th class="py-3 px-4 min-w-[190px]">Status Validasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($rows as $row)
                                @php
                                    $isRowValid = $row['status'] === 'valid';
                                    $isRowDup = $row['status'] === 'duplikat';
                                    $isImportable = $isRowValid || $isRowDup;
                                    $rowBg = $isRowValid ? 'bg-white' : ($isRowDup ? 'bg-amber-50/40' : 'bg-rose-50/40');
                                @endphp
                                <tr class="{{ $rowBg }}">
                                    <td class="py-3.5 px-3 text-center">
                                        @if ($isImportable)
                                            <input type="checkbox" name="selected_rows[]" value="{{ $row['row_number'] }}" checked
                                                   onchange="refreshValidCounter()"
                                                   class="valid-row-checkbox rounded border-gray-300 text-[#741228] focus:ring-[#741228] cursor-pointer">
                                        @else
                                            <input type="checkbox" disabled class="rounded border-gray-200 bg-gray-100 opacity-50 cursor-not-allowed">
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-3 text-center font-bold text-gray-500">#{{ $row['row_number'] }}</td>
                                    <td class="py-3.5 px-4 font-semibold">{{ $row['kategori_nama'] }}</td>
                                    <td class="py-3.5 px-4 font-bold text-gray-900">
                                        {{ $row['pertanyaan'] !== '' ? $row['pertanyaan'] : '— (Kosong)' }}
                                    </td>
                                    <td class="py-3.5 px-4 text-gray-600 whitespace-pre-line">
                                        {{ $row['jawaban'] !== '' ? \Illuminate\Support\Str::limit($row['jawaban'], 140) : '— (Kosong)' }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if (!empty($row['tags']))
                                            <div class="flex flex-wrap gap-1">
                                                @foreach ($row['tags'] as $tg)
                                                    <span class="px-2 py-0.5 rounded-md bg-gray-100 text-gray-700 text-[10px] font-semibold">#{{ $tg }}</span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-gray-300 text-[11px]">-</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 space-y-1">
                                        @if ($isRowValid)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                ✓ Siap Dikirim
                                            </span>
                                        @elseif ($isRowDup)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                                ⚠ Peringatan Duplikat
                                            </span>
                                            <p class="text-[11px] text-amber-800 leading-snug">{{ $row['duplicate_detail'] }} Tetap dapat masuk ke antrean.</p>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-300">
                                                ✕ Data Tidak Lengkap / Invalid
                                            </span>
                                            <ul class="text-[11px] text-rose-700 list-disc list-inside space-y-0.5">
                                                @foreach ($row['errors'] as $err)
                                                    <li>{{ $err }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between flex-wrap gap-3 pt-2">
                    <a href="{{ route('pertanyaan.import.form') }}"
                       class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-bold text-gray-600 hover:bg-gray-50 transition">
                        Unggah File Lain
                    </a>

                    @if ($importableCount > 0)
                        <button type="submit" id="btnConfirmImport"
                                class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-[#741228] hover:bg-[#5e0d1f] text-white transition shadow-sm cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Konfirmasi &amp; Kirim (<span id="btnConfirmCount">{{ $importableCount }}</span>) Q&amp;A ke Validator</span>
                        </button>
                    @else
                        <span class="text-xs font-bold text-rose-700 bg-rose-50 px-4 py-2.5 rounded-xl border border-rose-200">
                            Tidak ada baris yang dapat diimpor. Perbaiki baris kosong/invalid pada file Excel lalu unggah ulang.
                        </span>
                    @endif
                </div>
            </form>
        </div>
    @endif

</div>
@endsection

@section('scripts')
<script>
    function toggleAllValidRows(checked) {
        document.querySelectorAll('.valid-row-checkbox').forEach(cb => {
            cb.checked = checked;
        });
        refreshValidCounter();
    }

    function refreshValidCounter() {
        const boxes = Array.from(document.querySelectorAll('.valid-row-checkbox'));
        const checkedCount = boxes.filter(cb => cb.checked).length;

        const lbl = document.getElementById('selectedValidCount');
        if (lbl) lbl.textContent = checkedCount;

        const btnLbl = document.getElementById('btnConfirmCount');
        if (btnLbl) btnLbl.textContent = checkedCount;

        const btn = document.getElementById('btnConfirmImport');
        if (btn) btn.disabled = checkedCount === 0;

        const master = document.getElementById('toggleAllValid');
        if (master && boxes.length > 0) {
            master.checked = checkedCount === boxes.length;
        }
    }
</script>
@endsection
