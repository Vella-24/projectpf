<?php

namespace App\Http\Controllers;

use App\Models\Pertanyaan;
use App\Models\PertanyaanLanjutan;
use App\Models\Tag;
use App\Models\RiwayatJawaban;
use App\Models\User;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PertanyaanLanjutanController extends Controller
{
    // Menampilkan halaman pertanyaan lanjutan
    public function create($id, Request $request)
    {
        $pertanyaan = Pertanyaan::with(['kategori', 'user'])->where('status', Pertanyaan::DISETUJUI)
            ->findOrFail($id);

        $nrp = trim((string) $request->get('nrp', ''));
        $fakultasMahasiswa = \App\Helpers\FakultasHelper::getKodeFromNrp($nrp);
        $namaFakultasMahasiswa = $fakultasMahasiswa ? \App\Helpers\FakultasHelper::getNamaByKode($fakultasMahasiswa) : null;
        $isUmum = empty($pertanyaan->fakultas) || $pertanyaan->fakultas === 'umum';
        $isMatch = $isUmum || ($fakultasMahasiswa === $pertanyaan->fakultas);

        return view(
            'mahasiswa.pertanyaan-lanjutan',
            compact('pertanyaan', 'nrp', 'fakultasMahasiswa', 'namaFakultasMahasiswa', 'isUmum', 'isMatch')
        );
    }

    // Menyimpan pertanyaan lanjutan mahasiswa
    public function store(Request $request)
    {
        $validated = $request->validate([
            'pertanyaan_id' => 'required|exists:pertanyaans,id',
            'nrp' => 'required|digits:9',
            'nama_mahasiswa' => 'nullable|string|max:150',
            'email_mahasiswa' => 'required|email|max:150',
            'isi_pertanyaan' => 'required|string|max:2000',
        ], [
            'nrp.required' => 'NRP wajib diisi.',
            'nrp.digits' => 'NRP harus berupa 9 digit angka.',
            'email_mahasiswa.required' => 'Email aktif mahasiswa wajib diisi.',
            'email_mahasiswa.email' => 'Format email tidak valid.',
            'isi_pertanyaan.required' => 'Tuliskan pertanyaan lanjutan yang ingin kamu tanyakan.',
        ]);

        // Pastikan FAQ masih disetujui
        $faq = Pertanyaan::where('status', Pertanyaan::DISETUJUI)
            ->findOrFail($validated['pertanyaan_id']);

        $mhsFakultas = \App\Helpers\FakultasHelper::getKodeFromNrp($validated['nrp']);
        if (!$mhsFakultas) {
            return back()->withInput()->withErrors(['nrp' => 'NRP tidak valid. 2 digit awal NRP harus sesuai kode fakultas di UBAYA (11-19).']);
        }

        $isUmum = empty($faq->fakultas) || $faq->fakultas === 'umum';

        // Validasi kecocokan fakultas: jika FAQ khusus fakultas tertentu dan NRP mahasiswa berbeda
        if (!$isUmum && $mhsFakultas !== $faq->fakultas) {
            $namaFakFaq = \App\Helpers\FakultasHelper::getNamaByKode($faq->fakultas, true);
            $namaFakMhs = \App\Helpers\FakultasHelper::getNamaByKode($mhsFakultas, true);

            return back()->withInput()->with('mismatch', [
                'faq_fakultas' => $faq->fakultas,
                'nama_faq_fakultas' => $namaFakFaq,
                'mhs_fakultas' => $mhsFakultas,
                'nama_mhs_fakultas' => $namaFakMhs,
                'isi_pertanyaan' => $validated['isi_pertanyaan'],
                'nrp' => $validated['nrp'],
            ])->withErrors([
                'nrp' => "Pertanyaan ini memuat aturan khusus {$namaFakFaq}. Karena kamu terdaftar di {$namaFakMhs}, silakan gunakan tombol pengalihan di bawah untuk mengajukan pertanyaan baru ke fakultasmu."
            ]);
        }

        $targetUnit = $isUmum ? 'umum' : $faq->fakultas;
        $namaTargetUnit = \App\Helpers\FakultasHelper::getNamaByKode($targetUnit, true);

        PertanyaanLanjutan::create([
            'pertanyaan_id' => $faq->id,
            'nama_mahasiswa' => $validated['nama_mahasiswa'] ?? null,
            'nrp' => $validated['nrp'],
            'fakultas' => $targetUnit,
            'email_mahasiswa' => $validated['email_mahasiswa'],
            'isi_pertanyaan' => $validated['isi_pertanyaan'],
            'status' => PertanyaanLanjutan::BARU,
        ]);

        // Buat notifikasi ke Data Entry unit terkait & Super Admin
        try {
            $cuplikan = Str::limit($validated['isi_pertanyaan'], 80);
            $deUsers = User::where('role', 'data_entry')
                ->where(function ($q) use ($targetUnit) {
                    $q->where('unit', $targetUnit);
                    if ($targetUnit === 'umum') {
                        $q->orWhereNull('unit');
                    }
                })->get();

            foreach ($deUsers as $de) {
                Notifikasi::create([
                    'user_id' => $de->id,
                    'role' => 'data_entry',
                    'tipe' => 'pertanyaan_masuk',
                    'judul' => 'Pertanyaan Lanjutan Baru (' . $namaTargetUnit . ')',
                    'pesan' => "Mahasiswa NRP {$validated['nrp']} mengajukan pertanyaan lanjutan: \"{$cuplikan}\"",
                    'link' => route('pertanyaanLanjutan.index'),
                ]);
            }

            Notifikasi::create([
                'user_id' => null,
                'role' => 'super_admin',
                'tipe' => 'pertanyaan_masuk',
                'judul' => 'Pertanyaan Mahasiswa Masuk (' . $namaTargetUnit . ')',
                'pesan' => "Pertanyaan baru untuk unit {$namaTargetUnit}: \"{$cuplikan}\"",
                'link' => route('superadmin.pertanyaanLanjutan.index'),
            ]);
        } catch (\Throwable $e) {}

        return redirect()
            ->route('mahasiswa.index', ['nrp' => $validated['nrp']])
            ->with('sukses', "Pertanyaan lanjutan berhasil dikirim ke Unit {$namaTargetUnit}! Mode personalisasi fakultasmu telah aktif.");
    }

    // Menampilkan halaman pengajuan pertanyaan baru (karena belum menemukan jawaban)
    public function formAjukan(Request $request)
    {
        $nrp = trim((string) $request->get('nrp', ''));
        $fakultasMahasiswa = \App\Helpers\FakultasHelper::getKodeFromNrp($nrp);
        $namaFakultasMahasiswa = $fakultasMahasiswa ? \App\Helpers\FakultasHelper::getNamaByKode($fakultasMahasiswa) : null;
        $kategoris = \App\Models\Kategori::orderBy('nama_kategori')->get();
        $prefilledPertanyaan = $request->get('pertanyaan', '');
        $tujuanDefault = $request->get('tujuan', 'fakultas');

        return view('mahasiswa.ajukan', compact(
            'nrp',
            'fakultasMahasiswa',
            'namaFakultasMahasiswa',
            'kategoris',
            'prefilledPertanyaan',
            'tujuanDefault'
        ));
    }

    // Menyimpan pengajuan pertanyaan baru dari mahasiswa
    public function kirimAjukan(Request $request)
    {
        $validated = $request->validate([
            'nrp' => 'required|digits:9',
            'nama_mahasiswa' => 'nullable|string|max:150',
            'email_mahasiswa' => 'required|email|max:150',
            'tujuan_unit' => 'required|in:fakultas,umum',
            'isi_pertanyaan' => 'required|string|max:2000',
        ], [
            'nrp.required' => 'NRP wajib diisi.',
            'nrp.digits' => 'NRP harus berupa 9 digit angka.',
            'email_mahasiswa.required' => 'Email aktif wajib diisi untuk konfirmasi respon.',
            'email_mahasiswa.email' => 'Format email tidak valid.',
            'tujuan_unit.required' => 'Pilih unit tujuan pengajuan pertanyaan.',
            'isi_pertanyaan.required' => 'Tuliskan pertanyaan yang ingin kamu ajukan.',
        ]);

        $kodeFakultas = \App\Helpers\FakultasHelper::getKodeFromNrp($validated['nrp']);
        if (!$kodeFakultas) {
            return back()->withInput()->withErrors(['nrp' => 'NRP tidak valid. 2 digit awal NRP harus sesuai kode fakultas di UBAYA (11-19).']);
        }

        $targetUnit = $validated['tujuan_unit'] === 'umum' ? 'umum' : $kodeFakultas;
        $namaTargetUnit = \App\Helpers\FakultasHelper::getNamaByKode($targetUnit, true);

        PertanyaanLanjutan::create([
            'pertanyaan_id' => null,
            'nama_mahasiswa' => $validated['nama_mahasiswa'] ?? null,
            'nrp' => $validated['nrp'],
            'email_mahasiswa' => $validated['email_mahasiswa'],
            'fakultas' => $targetUnit,
            'isi_pertanyaan' => $validated['isi_pertanyaan'],
            'status' => PertanyaanLanjutan::BARU,
        ]);

        // Kirim notifikasi ke Data Entry unit terkait & Super Admin
        try {
            $cuplikan = Str::limit($validated['isi_pertanyaan'], 80);
            $deUsers = User::where('role', 'data_entry')
                ->where(function ($q) use ($targetUnit) {
                    $q->where('unit', $targetUnit);
                    if ($targetUnit === 'umum') {
                        $q->orWhereNull('unit');
                    }
                })->get();

            foreach ($deUsers as $de) {
                Notifikasi::create([
                    'user_id' => $de->id,
                    'role' => 'data_entry',
                    'tipe' => 'pertanyaan_masuk',
                    'judul' => 'Pertanyaan Mahasiswa Baru (' . $namaTargetUnit . ')',
                    'pesan' => "Mahasiswa NRP {$validated['nrp']} mengajukan pertanyaan baru: \"{$cuplikan}\"",
                    'link' => route('pertanyaanLanjutan.index'),
                ]);
            }

            Notifikasi::create([
                'user_id' => null,
                'role' => 'super_admin',
                'tipe' => 'pertanyaan_masuk',
                'judul' => 'Pertanyaan Mahasiswa Masuk (' . $namaTargetUnit . ')',
                'pesan' => "Pertanyaan baru untuk unit {$namaTargetUnit}: \"{$cuplikan}\"",
                'link' => route('superadmin.pertanyaanLanjutan.index'),
            ]);
        } catch (\Throwable $e) {}

        return redirect()->route('mahasiswa.index', ['nrp' => $validated['nrp']])
            ->with('sukses', "Pertanyaanmu berhasil diajukan ke Unit {$namaTargetUnit}! Tim Data Entry akan segera meninjau dan merumuskan jawaban FAQ resmi.");
    }

    // Menampilkan semua antrean pertanyaan mahasiswa
    public function index(Request $request)
    {
        $userRole = session('user.role');
        if (!in_array($userRole, ['data_entry', 'super_admin'])) {
            abort(403);
        }

        $query = PertanyaanLanjutan::with([
            'pertanyaan',
            'dataEntry',
            'faqBaru'
        ])->latest();

        $daftarFakultas = null;

        if ($userRole === 'super_admin') {
            $daftarFakultas = \App\Helpers\FakultasHelper::getAll();
            if ($request->filled('fakultas') && $request->fakultas !== 'semua') {
                $userUnit = $request->fakultas;
                $namaUserUnit = \App\Helpers\FakultasHelper::getNamaByKode($userUnit, true);
                $query->where('fakultas', $userUnit);
                $baseCount = PertanyaanLanjutan::where('fakultas', $userUnit);
            } else {
                $userUnit = 'semua';
                $namaUserUnit = 'Semua Unit / Fakultas';
                $baseCount = PertanyaanLanjutan::query();
            }

            $totalPertanyaan = (clone $baseCount)->count();
            $totalBaru = (clone $baseCount)->where('status', PertanyaanLanjutan::BARU)->count();
            $totalDiproses = (clone $baseCount)->where('status', PertanyaanLanjutan::SEDANG_DITANGANI)->count();
            $totalDijawab = (clone $baseCount)->where('status', PertanyaanLanjutan::DIJAWAB)->count();
        } else {
            $userUnit = session('user.unit', 'umum');
            $namaUserUnit = \App\Helpers\FakultasHelper::getNamaByKode($userUnit, true);

            $query->where('fakultas', $userUnit);

            $totalPertanyaan = PertanyaanLanjutan::where('fakultas', $userUnit)->count();
            $totalBaru = PertanyaanLanjutan::where('fakultas', $userUnit)->where('status', PertanyaanLanjutan::BARU)->count();
            $totalDiproses = PertanyaanLanjutan::where('fakultas', $userUnit)->where('status', PertanyaanLanjutan::SEDANG_DITANGANI)->count();
            $totalDijawab = PertanyaanLanjutan::where('fakultas', $userUnit)->where('status', PertanyaanLanjutan::DIJAWAB)->count();
        }

        // Filter berdasarkan status jika dipilih
        if ($request->filled('status')) {
            $normalizedStatus = PertanyaanLanjutan::normalizeStatus($request->status);
            if ($normalizedStatus !== null) {
                $query->where('status', $normalizedStatus);
            }
        }

        // Pencarian kata kunci jika ada
        if ($request->filled('q')) {
            $searchTerm = trim($request->q);
            $query->where(function ($q) use ($searchTerm) {
                $q->where('isi_pertanyaan', 'like', "%{$searchTerm}%")
                  ->orWhere('email_mahasiswa', 'like', "%{$searchTerm}%")
                  ->orWhere('nama_mahasiswa', 'like', "%{$searchTerm}%")
                  ->orWhere('nrp', 'like', "%{$searchTerm}%")
                  ->orWhereHas('pertanyaan', function ($faqQuery) use ($searchTerm) {
                      $faqQuery->where('judul_pertanyaan', 'like', "%{$searchTerm}%");
                  });
            });
        }

        // Daftar pertanyaan lanjutan
        $pertanyaans = $query->paginate(10)->withQueryString();

        return view(
            'pertanyaan-lanjutan.index',
            compact(
                'pertanyaans',
                'totalPertanyaan',
                'totalBaru',
                'totalDiproses',
                'totalDijawab',
                'userUnit',
                'namaUserUnit',
                'daftarFakultas'
            )
        );
    }

    // Petugas (Data Entry / Super Admin) mengambil pertanyaan
    public function ambil($id)
    {
        $userId = session('user.id');
        $userRole = session('user.role');

        if (!in_array($userRole, ['data_entry', 'super_admin'])) {
            abort(403);
        }

        $userUnit = session('user.unit', 'umum');

        $berhasil = DB::transaction(function () use ($id, $userId, $userRole, $userUnit) {
            $query = PertanyaanLanjutan::where('id', $id)->lockForUpdate();

            if ($userRole === 'data_entry') {
                $query->where('fakultas', $userUnit);
            }

            $pertanyaan = $query->firstOrFail();

            // Hanya pertanyaan baru yang bisa diambil
            if ((int)$pertanyaan->status !== PertanyaanLanjutan::BARU) {
                return false;
            }

            $pertanyaan->update([
                'data_entry_id' => $userId,
                'status' => PertanyaanLanjutan::SEDANG_DITANGANI,
                'diambil_pada' => now(),
            ]);

            return true;
        });

        if (!$berhasil) {
            return back()->with(
                'error',
                'Pertanyaan sudah diambil oleh petugas lain.'
            );
        }

        $routeJawab = $userRole === 'super_admin' ? 'superadmin.pertanyaanLanjutan.jawab' : 'pertanyaanLanjutan.jawab';

        return redirect()
            ->route($routeJawab, $id)
            ->with('sukses', 'Pertanyaan berhasil diambil untuk review. Silakan tulis jawaban.');
    }

    public function jawab($id)
    {
        $userRole = session('user.role');
        if (!in_array($userRole, ['data_entry', 'super_admin'])) {
            abort(403);
        }

        $userUnit = session('user.unit', 'umum');

        $query = PertanyaanLanjutan::with([
            'pertanyaan.kategori',
            'faqBaru.tags'
        ])->where('data_entry_id', session('user.id'));

        if ($userRole === 'data_entry') {
            $query->where('fakultas', $userUnit);
        }

        $tugas = $query->findOrFail($id);

        $routeIndex = $userRole === 'super_admin' ? 'superadmin.pertanyaanLanjutan.index' : 'pertanyaanLanjutan.index';

        // Tugas harus masih bisa dikerjakan
        if ((int)$tugas->status !== PertanyaanLanjutan::SEDANG_DITANGANI) {
            return redirect()
                ->route($routeIndex)
                ->with('error', 'Tugas ini sudah selesai atau ditutup.');
        }

        // Jika jawaban sudah dikirim dan belum dikembalikan Validator (khusus Data Entry),
        // jangan izinkan Data Entry mengeditnya lagi.
        if (
            $userRole === 'data_entry' &&
            $tugas->faqBaru &&
            in_array((int)$tugas->faqBaru->status, [
                Pertanyaan::MENUNGGU_VALIDASI,
                Pertanyaan::DISETUJUI
            ])
        ) {
            return redirect()
                ->route($routeIndex)
                ->with('error', 'Jawaban sudah dikirim untuk validasi.');
        }

        $tags = Tag::orderBy('nama_tag')->get();
        $kategoris = \App\Models\Kategori::orderBy('nama_kategori')->get();

        return view(
            'pertanyaan-lanjutan.jawab',
            compact('tugas', 'tags', 'kategoris')
        );
    }

    public function simpanJawaban(Request $request, $id)
    {
        $userRole = session('user.role');
        if (!in_array($userRole, ['data_entry', 'super_admin'])) {
            abort(403);
        }

        $userUnit = session('user.unit', 'umum');
        $userId = session('user.id');

        $allowedActions = $userRole === 'super_admin' ? 'draft,kirim,terbitkan' : 'draft,kirim';

        $validated = $request->validate([
            'judul_pertanyaan' => 'required|string|max:1000',
            'isi_jawaban' => 'required|string',
            'aksi' => "required|in:{$allowedActions}",
            'kategori_id' => 'nullable|exists:kategoris,id',
            'tags' => 'nullable|array',
            'tags.*' => 'required|string|max:100',
        ]);

        $statusBaru = Pertanyaan::DRAFT;
        if ($validated['aksi'] === 'terbitkan') {
            $statusBaru = Pertanyaan::DISETUJUI;
        } elseif ($validated['aksi'] === 'kirim') {
            $statusBaru = Pertanyaan::MENUNGGU_VALIDASI;
        }

        DB::transaction(function () use (
            $id,
            $userId,
            $userRole,
            $userUnit,
            $validated,
            $statusBaru
        ) {
            $query = PertanyaanLanjutan::where('id', $id)->lockForUpdate();
            if ($userRole === 'data_entry') {
                $query->where('fakultas', $userUnit);
            }
            $tugas = $query->firstOrFail();

            // Hanya pemilik tugas yang boleh menyimpan
            if (
                $tugas->data_entry_id != $userId ||
                (int)$tugas->status !== PertanyaanLanjutan::SEDANG_DITANGANI
            ) {
                abort(403, 'Kamu tidak boleh mengubah tugas ini.');
            }

            $targetFakultas = $tugas->fakultas ?? $userUnit;

            $faqAsal = $tugas->pertanyaan_id ? Pertanyaan::find($tugas->pertanyaan_id) : null;
            $kategoriId = $faqAsal ? $faqAsal->kategori_id : ($validated['kategori_id'] ?? \App\Models\Kategori::first()->id ?? 1);

            $faqBaru = $tugas->faq_baru_id
                ? Pertanyaan::findOrFail($tugas->faq_baru_id)
                : null;

            if ($faqBaru) {
                if ($userRole === 'data_entry' && !in_array((int)$faqBaru->status, [Pertanyaan::DRAFT, Pertanyaan::DITOLAK])) {
                    abort(403, 'FAQ sedang divalidasi atau sudah diterbitkan.');
                }

                if ($faqBaru->user_id != $userId && $userRole !== 'super_admin') {
                    abort(403);
                }

                $jawabanLama = $faqBaru->isi_jawaban;

                $faqBaru->update([
                    'kategori_id' => $kategoriId,
                    'fakultas' => $targetFakultas,
                    'judul_pertanyaan' => $validated['judul_pertanyaan'],
                    'isi_jawaban' => $validated['isi_jawaban'],
                    'status' => $statusBaru,
                    'catatan_validator' => null,
                ]);

                if ($jawabanLama !== $validated['isi_jawaban']) {
                    RiwayatJawaban::create([
                        'pertanyaan_id' => $faqBaru->id,
                        'jawaban_lama' => $jawabanLama,
                        'jawaban_baru' => $validated['isi_jawaban'],
                        'user_id' => $userId,
                    ]);
                }
            } else {
                $faqBaru = Pertanyaan::create([
                    'kategori_id' => $kategoriId,
                    'user_id' => $userId,
                    'fakultas' => $targetFakultas,
                    'judul_pertanyaan' => $validated['judul_pertanyaan'],
                    'isi_jawaban' => $validated['isi_jawaban'],
                    'status' => $statusBaru,
                    'catatan_validator' => null,
                ]);

                $tugas->faq_baru_id = $faqBaru->id;
                $tugas->save();
            }

            // Simpan kata kunci / tags
            $idTags = [];
            foreach ($validated['tags'] ?? [] as $namaTag) {
                $namaTag = strtolower(trim($namaTag));
                if ($namaTag === '') {
                    continue;
                }

                $tag = Tag::firstOrCreate([
                    'nama_tag' => $namaTag
                ]);

                $idTags[] = $tag->id;
            }
            $faqBaru->tags()->sync(array_unique($idTags));

            // Jika langsung disetujui / diterbitkan (oleh Super Admin)
            if ($statusBaru === Pertanyaan::DISETUJUI) {
                $tugas->update([
                    'status' => PertanyaanLanjutan::DIJAWAB
                ]);
                try {
                    $faqBaru->searchable();
                } catch (\Throwable $e) {}
            }
        });

        $routeJawab = $userRole === 'super_admin' ? 'superadmin.pertanyaanLanjutan.jawab' : 'pertanyaanLanjutan.jawab';
        $routeIndex = $userRole === 'super_admin' ? 'superadmin.pertanyaanLanjutan.index' : 'pertanyaanLanjutan.index';

        if ($statusBaru === Pertanyaan::DRAFT) {
            return redirect()
                ->route($routeJawab, $id)
                ->with('sukses', 'Draft jawaban berhasil disimpan!');
        }

        if ($statusBaru === Pertanyaan::DISETUJUI) {
            return redirect()
                ->route($routeIndex)
                ->with('sukses', 'Pertanyaan berhasil dijawab dan langsung diterbitkan ke halaman mahasiswa!');
        }

        return redirect()
            ->route($routeIndex)
            ->with(
                'sukses',
                'Jawaban berhasil dikirim dan masuk ke antrean Validator!'
            );
    }

    /**
     * Menutup pertanyaan lanjutan karena jawaban FAQ asal sudah cukup jelas.
     */
    public function tutup($id)
    {
        $userRole = session('user.role');
        if (!in_array($userRole, ['data_entry', 'super_admin'])) {
            abort(403);
        }

        $userUnit = session('user.unit', 'umum');

        $query = PertanyaanLanjutan::where('data_entry_id', session('user.id'))
            ->where('status', PertanyaanLanjutan::SEDANG_DITANGANI);

        if ($userRole === 'data_entry') {
            $query->where('fakultas', $userUnit);
        }

        $tugas = $query->findOrFail($id);
        $tugas->update(['status' => PertanyaanLanjutan::DITUTUP]);

        $routeIndex = $userRole === 'super_admin' ? 'superadmin.pertanyaanLanjutan.index' : 'pertanyaanLanjutan.index';

        return redirect()
            ->route($routeIndex)
            ->with('sukses', 'Pertanyaan berhasil ditutup. Jawaban FAQ asal dianggap sudah mencukupi.');
    }
}
