@php
    $isTervalidasi = request()->routeIs('validator.tervalidasi');
    $unitKode = $userUnit ?? session('user.unit', 'umum');
    $unitNama = $namaUserUnit ?? \App\Helpers\FakultasHelper::getNamaByKode($unitKode, true);
@endphp

<div class="mb-6">
    <div class="flex items-center gap-3 flex-wrap">
        <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight">
            {{ $pageHeading ?? ($isTervalidasi ? 'Konten Tervalidasi' : 'Antrean Validasi') }}
        </h2>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-rose-50 text-[#741228] border border-rose-200 shadow-2xs">
            {{ $unitKode === 'umum' ? '🏛️ Unit Umum (Pusat)' : '🎓 ' . $unitNama }}
        </span>
    </div>
    <p class="text-xs sm:text-sm text-gray-500 mt-1 font-medium">
        {{ $pageSubheading ?? ($isTervalidasi ? 'Pantau seluruh Q&A aktif yang tayang di unit Anda dan ajukan pembaruan kebijakan bila aturan berubah.' : 'Periksa pengajuan Q&A baru, revisi penolakan, serta usulan pembaruan kebijakan khusus unit Anda.') }}
    </p>
</div>
