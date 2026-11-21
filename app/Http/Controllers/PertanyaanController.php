<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Pertanyaan;
use App\Models\Tag;
use App\Models\RiwayatJawaban;
use App\Models\Notifikasi;
use Illuminate\Http\Request;

class PertanyaanController extends Controller
{
    /**
     * Menampilkan daftar seluruh pertanyaan (FAQ) untuk Data Entry
     */
    public function index(Request $request)
    {
        if (session('user.role') !== 'data_entry') {
            abort(403);
        }

        $userUnit = session('user.unit', 'umum');
        $userId = session('user.id');

        $query = Pertanyaan::with(['kategori', 'user'])
            ->where('fakultas', $userUnit)
            ->where('user_id', $userId)
            ->latest();

        // Filter berdasarkan kategori jika dipilih
        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        // Filter berdasarkan status jika dipilih
        if ($request->filled('status')) {
            if ($request->status === 'perlu_pembaruan') {
                $query->where('status_pembaruan', Pertanyaan::STATUS_PEMBARUAN_PERLU);
            } else {
                $normalizedStatus = Pertanyaan::normalizeStatus($request->status);
                if ($normalizedStatus !== null) {
                    $query->where('status', $normalizedStatus);
                }
            }
        }

        // Pencarian kata kunci pada judul pertanyaan atau jawaban
        if ($request->filled('q')) {
            $searchTerm = $request->q;

            $query->where(function ($q) use ($searchTerm) {
                $q->where('judul_pertanyaan', 'like', "%{$searchTerm}%")
                ->orWhere('isi_jawaban', 'like', "%{$searchTerm}%")
                ->orWhereHas('tags', function ($tagQuery) use ($searchTerm) {
                    $tagQuery->where('nama_tag', 'like', "%{$searchTerm}%");
                });
            });
        }

        $pertanyaans = $query->paginate(10)->withQueryString();
        $kategoris = Kategori::orderBy('nama_kategori')->get();

        // Statistik UNIT (semua data entry di unit ini) — untuk info banner unit
        $queryStatUnit = Pertanyaan::where('fakultas', $userUnit);
        $totalUnitSemua     = (clone $queryStatUnit)->count();
        $totalUnitDisetujui = (clone $queryStatUnit)->where('status', 2)->count();

        // Statistik PERSONAL (hanya pertanyaan yang diinput oleh akun ini)
        $queryStatPersonal = Pertanyaan::where('fakultas', $userUnit)->where('user_id', $userId);
        $totalSemua     = (clone $queryStatPersonal)->count();
        $totalMenunggu  = (clone $queryStatPersonal)->where('status', 1)->count();
        $totalDisetujui = (clone $queryStatPersonal)->where('status', 2)->count();
        $totalDitolak   = (clone $queryStatPersonal)->where('status', 3)->count();
        $totalPerluPembaruan = (clone $queryStatPersonal)
            ->where('status_pembaruan', Pertanyaan::STATUS_PEMBARUAN_PERLU)
            ->count();

        $namaUserUnit = \App\Helpers\FakultasHelper::getNamaByKode($userUnit, true);

        return view('pertanyaan.index', compact(
            'pertanyaans',
            'kategoris',
            'totalSemua',
            'totalMenunggu',
            'totalDisetujui',
            'totalDitolak',
            'totalPerluPembaruan',
            'totalUnitSemua',
            'totalUnitDisetujui',
            'userUnit',
            'namaUserUnit'
        ));
    }

    /**
     * Menampilkan formulir tambah pertanyaan baru
     */
    public function create()
    {
        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $tags = Tag::orderBy('nama_tag')->get();
        $userUnit = session('user.unit', 'umum');
        $namaUserUnit = \App\Helpers\FakultasHelper::getNamaByKode($userUnit, true);

        return view('pertanyaan.create', compact('kategoris', 'tags', 'userUnit', 'namaUserUnit'));
    }

    /**
     * Menyimpan data pertanyaan baru ke database
     */
    public function store(Request $request)
    {
        // Normalisasi status jika dikirim sebagai string (draft / menunggu_validasi)
        $statusInput = $request->input('status');
        $normalizedStatus = Pertanyaan::normalizeStatus($statusInput);
        if ($normalizedStatus !== null && in_array($normalizedStatus, [Pertanyaan::DRAFT, Pertanyaan::MENUNGGU_VALIDASI], true)) {
            $request->merge(['status' => $normalizedStatus]);
        }

        $validated = $request->validate([
            'kategori_id' => 'required|exists:kategoris,id',
            'judul_pertanyaan' => 'required|string|max:1000',
            'isi_jawaban' => 'required|string',
            'status' => 'required|integer|in:0,1',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:100',
        ], [
            'kategori_id.required' => 'Kategori pertanyaan wajib dipilih.',
            'kategori_id.exists' => 'Kategori yang dipilih tidak valid.',
            'judul_pertanyaan.required' => 'Judul pertanyaan wajib diisi.',
            'isi_jawaban.required' => 'Isi jawaban resmi wajib diisi.',
            'status.required' => 'Status pertanyaan wajib dipilih.',
        ]);

        $userUnit = session('user.unit', 'umum');
        $validated['fakultas'] = $userUnit;

        // Cek kemiripan pertanyaan di server-side (hanya unit sendiri & umum)
        $kemiripan = $this->temukanPertanyaanMirip($validated['judul_pertanyaan'], null, 70.0, $userUnit);
        if ($kemiripan) {
            $namaFak = \App\Helpers\FakultasHelper::getNamaByKode($kemiripan['fakultas'] ?? 'umum', true);
            return back()->withInput()->withErrors([
                'judul_pertanyaan' => "Pertanyaan tidak dapat disimpan karena terdeteksi serupa ({$kemiripan['kemiripan']}%) dengan pertanyaan yang sudah ada pada Unit {$namaFak}: \"{$kemiripan['judul_pertanyaan']}\". Silakan ubah teks pertanyaan agar tidak duplikat."
            ]);
        }

        $daftarTag = $validated['tags'] ?? []; //ambil daftar kata kunci
        unset($validated['tags']);

        //ambil id user yg sedang login
        $validated['user_id'] = session('user.id');

        $pertanyaan = Pertanyaan::create($validated);

        $idTags = [];

        foreach ($daftarTag as $namaTag) {
            $namaTag = strtolower(trim($namaTag));

                if ($namaTag === '') {
                    continue;
                }

            $tag = Tag::firstOrCreate([
                'nama_tag' => $namaTag,
            ]);

            $idTags[] = $tag->id;
        }
        $pertanyaan->tags()->sync(array_unique($idTags)); //simpen relasi ke tble pertanyaan_tag
        try {
            $pertanyaan->searchable();
        } catch (\Throwable $e) {
            // Meilisearch offline, simpan ke database tetap berhasil
        }

        $pesan = (int) $validated['status'] === Pertanyaan::DRAFT
        ? 'Pertanyaan berhasil disimpan sebagai draft.'
        : 'Pertanyaan berhasil dikirim dan menunggu validasi.';

        return redirect()->route('pertanyaan.index')->with('sukses', $pesan);
    }

    /**
     * Menampilkan detail pertanyaan
     */
    public function show($id)
    {
        $query = Pertanyaan::with(['kategori', 'user', 'tags', 'riwayatJawaban.user']);

        if (session('user.role') === 'data_entry') {
            $userUnit = session('user.unit', 'umum');
            $query->where('fakultas', $userUnit);
        }

        $pertanyaan = $query->findOrFail($id);

        return view('pertanyaan.show', compact('pertanyaan'));
    }

    /**
     * Menampilkan formulir ubah pertanyaan
     */
    public function edit($id)
    {
        $userUnit = session('user.unit', 'umum');
        $pertanyaan = Pertanyaan::where('fakultas', $userUnit)->findOrFail($id);
        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $tags = Tag::orderBy('nama_tag')->get();
        $namaUserUnit = \App\Helpers\FakultasHelper::getNamaByKode($userUnit, true);
        $pertanyaan->load('tags');

        if ($pertanyaan->isLockedForDataEntry()) {
            return redirect()->route('pertanyaan.index')
                ->with('error', 'Pertanyaan yang sudah disetujui dan tayang terkunci dan tidak dapat diedit tanpa adanya instruksi pembaruan dari Validator atau Super Admin.');
        }

        // Jika instruksi pembaruan kebijakan aktif, pastikan hanya Data Entry yang menginput pertanyaan ini yang dapat mengeditnya
        if ($pertanyaan->is_perlu_pembaruan && $pertanyaan->user_id && (int) $pertanyaan->user_id !== (int) session('user.id')) {
            $namaPenginput = $pertanyaan->user?->name ?? 'Data Entry penginput';
            return redirect()->route('pertanyaan.index')
                ->with('error', "Pembaruan kebijakan untuk pertanyaan ini ditugaskan khusus kepada penginput aslinya ({$namaPenginput}).");
        }

        return view('pertanyaan.edit', compact('pertanyaan', 'kategoris', 'tags', 'userUnit', 'namaUserUnit'));
    }

    /**
     * Memperbarui data pertanyaan di database
     */
    public function update(Request $request, $id)
    {
        $userUnit = session('user.unit', 'umum');
        $pertanyaan = Pertanyaan::where('fakultas', $userUnit)->findOrFail($id);

        if ($pertanyaan->isLockedForDataEntry()) {
            return redirect()->route('pertanyaan.index')
                ->with('error', 'Pertanyaan terkunci dan tidak dapat diubah.');
        }

        // Jika instruksi pembaruan kebijakan aktif, pastikan hanya Data Entry yang menginput pertanyaan ini yang dapat memperbarui
        if ($pertanyaan->is_perlu_pembaruan && $pertanyaan->user_id && (int) $pertanyaan->user_id !== (int) session('user.id')) {
            $namaPenginput = $pertanyaan->user?->name ?? 'Data Entry penginput';
            return redirect()->route('pertanyaan.index')
                ->with('error', "Pembaruan kebijakan untuk pertanyaan ini ditugaskan khusus kepada penginput aslinya ({$namaPenginput}).");
        }

        $jawabanLama = $pertanyaan->isi_jawaban;

        // Normalisasi status jika dikirim sebagai string (draft / menunggu_validasi)
        $statusInput = $request->input('status');
        $normalizedStatus = Pertanyaan::normalizeStatus($statusInput);
        if ($normalizedStatus !== null) {
            $request->merge(['status' => $normalizedStatus]);
        }

        $validated = $request->validate([
            'kategori_id' => 'required|exists:kategoris,id',
            'judul_pertanyaan' => 'required|string|max:1000',
            'isi_jawaban' => 'required|string',
            'status' => 'required|integer|in:0,1,2,3',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:100',
        ], [
            'kategori_id.required' => 'Kategori pertanyaan wajib dipilih.',
            'kategori_id.exists' => 'Kategori yang dipilih tidak valid.',
            'judul_pertanyaan.required' => 'Judul pertanyaan wajib diisi.',
            'isi_jawaban.required' => 'Isi jawaban resmi wajib diisi.',
            'status.required' => 'Status pertanyaan wajib dipilih.',
        ]);

        $validated['fakultas'] = $userUnit;

        // Cek kemiripan pertanyaan di server-side (hanya unit sendiri & umum)
        $kemiripan = $this->temukanPertanyaanMirip($validated['judul_pertanyaan'], $pertanyaan->id, 70.0, $userUnit);
        if ($kemiripan) {
            $namaFak = \App\Helpers\FakultasHelper::getNamaByKode($kemiripan['fakultas'] ?? 'umum', true);
            return back()->withInput()->withErrors([
                'judul_pertanyaan' => "Pertanyaan tidak dapat disimpan karena terdeteksi serupa ({$kemiripan['kemiripan']}%) dengan pertanyaan yang sudah ada pada Unit {$namaFak}: \"{$kemiripan['judul_pertanyaan']}\". Silakan ubah teks pertanyaan agar tidak duplikat."
            ]);
        }

        $daftarTag = $validated['tags'] ?? [];
        unset($validated['tags']);

        $tagLama = $pertanyaan->tags()->pluck('tags.id')->toArray();

        // JIKA INI MERUPAKAN PEMBARUAN KEBIJAKAN BARU (STATUS_PEMBARUAN_PERLU)
        if ($pertanyaan->is_perlu_pembaruan) {
            // 1. Simpan jawaban baru ke draft_jawaban
            // 2. Jawaban lama TETAP berada di isi_jawaban agar tetap tayang di halaman mahasiswa
            // 3. Status utama TETAP DISETUJUI (2) agar pertanyaan tetap tayang
            // 4. status_pembaruan diubah menjadi STATUS_PEMBARUAN_MENUNGGU sehingga tombol edit terkunci kembali untuk Data Entry
            $pertanyaan->update([
                'kategori_id' => $validated['kategori_id'],
                'judul_pertanyaan' => $validated['judul_pertanyaan'],
                'draft_jawaban' => $validated['isi_jawaban'],
                'status_pembaruan' => Pertanyaan::STATUS_PEMBARUAN_MENUNGGU,
                'status' => Pertanyaan::DISETUJUI,
                'fakultas' => $userUnit,
            ]);

            // Hubungkan pertanyaan dengan tag yang dipilih
            $idTags = [];
            foreach ($daftarTag as $namaTag) {
                $namaTag = strtolower(trim($namaTag));
                if ($namaTag === '') continue;
                $tag = Tag::firstOrCreate(['nama_tag' => $namaTag]);
                $idTags[] = $tag->id;
            }
            $idTags = array_unique($idTags);
            $pertanyaan->tags()->sync($idTags);

            $tagDihapus = array_diff($tagLama, $idTags);
            foreach ($tagDihapus as $idTag) {
                $tag = Tag::find($idTag);
                if ($tag && $tag->pertanyaans()->count() === 0) {
                    $tag->delete();
                }
            }

            // Kirim notifikasi ke Validator unit terkait
            $targetValidators = \App\Models\User::where('unit', $userUnit)
                ->where('role', 'validator')
                ->pluck('id');

            if ($targetValidators->isEmpty()) {
                Notifikasi::create([
                    'user_id' => null,
                    'role' => 'validator',
                    'pertanyaan_id' => $pertanyaan->id,
                    'tipe' => 'pembaruan_menunggu',
                    'judul' => 'Pembaruan Jawaban Menunggu Validasi',
                    'pesan' => "Data Entry telah mengirimkan pembaruan jawaban untuk \"{$pertanyaan->judul_pertanyaan}\" sesuai arahan kebijakan baru. Silakan periksa perbandingannya.",
                    'link' => route('validator.index', ['status' => 'pembaruan']),
                ]);
            } else {
                foreach ($targetValidators as $vId) {
                    Notifikasi::create([
                        'user_id' => $vId,
                        'role' => 'validator',
                        'pertanyaan_id' => $pertanyaan->id,
                        'tipe' => 'pembaruan_menunggu',
                        'judul' => 'Pembaruan Jawaban Menunggu Validasi',
                        'pesan' => "Data Entry telah mengirimkan pembaruan jawaban untuk \"{$pertanyaan->judul_pertanyaan}\" sesuai arahan kebijakan baru. Silakan periksa perbandingannya.",
                        'link' => route('validator.index', ['status' => 'pembaruan']),
                    ]);
                }
            }

            return redirect()->route('pertanyaan.index')
                ->with('sukses', 'Pembaruan jawaban berhasil dikirim ke Validator! Selama proses pemeriksaan, pertanyaan terkunci kembali dan jawaban lama tetap aktif tayang di halaman mahasiswa.');
        }

        $pertanyaan->update($validated);

        if ($jawabanLama !== $validated['isi_jawaban']) {
            RiwayatJawaban::create([
                'pertanyaan_id' => $pertanyaan->id,
                'jawaban_lama' => $jawabanLama,
                'jawaban_baru' => $validated['isi_jawaban'],
                'user_id' => session('user.id') ?? auth()->id(),
            ]);
        }
       
        $idTags = [];

        foreach ($daftarTag as $namaTag) {
            $namaTag = strtolower(trim($namaTag));

            if ($namaTag === '') {
                continue;
            }

            $tag = Tag::firstOrCreate([
                'nama_tag' => $namaTag,
            ]);

            $idTags[] = $tag->id;
        }

        $idTags = array_unique($idTags);

        //ini bwat hubungkan pertanyaan dengan tag yang dipilih
        $pertanyaan->tags()->sync($idTags);
        try {
            $pertanyaan->searchable();
        } catch (\Throwable $e) {
            // Meilisearch offline, update database tetap berhasil
        }

        //ini bwat klo cari tag lama yang sudah dilepas dari pertanyaan ini
        $tagDihapus = array_diff($tagLama, $idTags);

        foreach ($tagDihapus as $idTag) {
            $tag = Tag::find($idTag);

            //ini hapus tag dari tabel tags hanya jika tidak dipakai pertanyaan lain
            if ($tag && $tag->pertanyaans()->count() === 0) {
                $tag->delete();
            }
        }

        return redirect()->route('pertanyaan.index')->with('sukses', 'Data pertanyaan berhasil diperbarui!');
    }

    /**
     * Menghapus pertanyaan dari database
     */
    public function destroy($id)
    {
        $userUnit = session('user.unit', 'umum');
        $pertanyaan = Pertanyaan::where('fakultas', $userUnit)->findOrFail($id);

        if ($pertanyaan->isLockedDeleteForDataEntry()) {
            return redirect()->route('pertanyaan.index')
                ->with('error', 'Pertanyaan yang sedang menunggu validasi atau sudah disetujui tidak dapat dihapus oleh Data Entry.');
        }

        //simpen id tag yg digunakan pertanyaan ini
        $idTags = $pertanyaan->tags()->pluck('tags.id')->toArray();

        $pertanyaan->delete();

        //periksa tag 1"
        foreach ($idTags as $idTag) {
            $tag = Tag::find($idTag);

            //hapus tag jika sudah tidak digunakan pertanyaan mana pun
            if ($tag && $tag->pertanyaans()->count() === 0) {
                $tag->delete();
            }
        }

        return redirect()->route('pertanyaan.index')->with('sukses', 'Data pertanyaan berhasil dihapus!');
    }

    /**
     * Meminta pembaruan jawaban atas kebijakan baru (oleh Validator atau Super Admin)
     */
    public function mintaPembaruan(Request $request, $id)
    {
        $userRole = session('user.role');
        if (!in_array($userRole, ['validator', 'super_admin'], true)) {
            abort(403, 'Hanya Validator atau Super Admin yang dapat meminta pembaruan jawaban.');
        }

        $pertanyaan = Pertanyaan::findOrFail($id);

        $validated = $request->validate([
            'catatan_pembaruan' => 'required|string|max:1000',
        ], [
            'catatan_pembaruan.required' => 'Catatan arahan pembaruan kebijakan wajib diisi.',
        ]);

        $pertanyaan->update([
            'status_pembaruan' => Pertanyaan::STATUS_PEMBARUAN_PERLU,
            'catatan_pembaruan' => $validated['catatan_pembaruan'],
            'pembaruan_diminta_oleh' => session('user.id'),
            'pembaruan_diminta_pada' => now(),
        ]);

        // Buat notifikasi KHUSUS untuk Data Entry yang menginput pertanyaan ini
        $targetUserId = $pertanyaan->user_id;

        // Fallback jika pertanyaan lama belum tercatat user_id-nya
        if (!$targetUserId) {
            $targetUserId = \App\Models\User::where('unit', $pertanyaan->fakultas)
                ->where('role', 'data_entry')
                ->value('id');
        }

        if ($targetUserId) {
            Notifikasi::create([
                'user_id' => $targetUserId,
                'role' => null, // Khusus untuk user_id tersebut (bukan broadcast ke semua data entry)
                'pertanyaan_id' => $pertanyaan->id,
                'tipe' => 'perlu_pembaruan',
                'judul' => 'Perlu Pembaruan Kebijakan Baru',
                'pesan' => "Pertanyaan \"{$pertanyaan->judul_pertanyaan}\" yang Anda input memerlukan pembaruan jawaban kebijakan baru. Arahan: {$validated['catatan_pembaruan']}",
                'link' => route('pertanyaan.edit', $pertanyaan->id),
            ]);
        } else {
            // Jika tidak ada data entry spesifik di unit tersebut, simpan sebagai role fallback
            Notifikasi::create([
                'user_id' => null,
                'role' => 'data_entry',
                'pertanyaan_id' => $pertanyaan->id,
                'tipe' => 'perlu_pembaruan',
                'judul' => 'Perlu Pembaruan Kebijakan Baru',
                'pesan' => "Pertanyaan \"{$pertanyaan->judul_pertanyaan}\" memerlukan pembaruan jawaban kebijakan baru. Arahan: {$validated['catatan_pembaruan']}",
                'link' => route('pertanyaan.edit', $pertanyaan->id),
            ]);
        }

        return back()->with('sukses', 'Permintaan pembaruan jawaban berhasil dikirim ke Data Entry. Akses edit pertanyaan telah dibuka untuk Data Entry sementara jawaban lama tetap tayang di halaman mahasiswa.');
    }

    /**
     * Menandai notifikasi telah dibaca
     */
    public function bacaNotifikasi($id)
    {
        $notifikasi = Notifikasi::findOrFail($id);
        $notifikasi->update(['dibaca' => true]);

        if ($notifikasi->link) {
            return redirect($notifikasi->link);
        }

        return back()->with('sukses', 'Notifikasi telah ditandai dibaca.');
    }

    /**
     * Menandai semua notifikasi pengguna sebagai telah dibaca
     */
    public function bacaSemuaNotifikasi()
    {
        $userId = session('user.id');
        $userRole = session('user.role');

        Notifikasi::where(function ($q) use ($userId, $userRole) {
            $q->where('user_id', $userId)
              ->orWhere(function ($q2) use ($userRole) {
                  $q2->whereNull('user_id')->where('role', $userRole);
              });
        })
        ->where('dibaca', false)
        ->update(['dibaca' => true]);

        return back()->with('sukses', 'Semua notifikasi telah ditandai sebagai dibaca.');
    }

    public function indexMahasiswa(Request $request)
    {
        $daftarFakultas = \App\Helpers\FakultasHelper::getAll();

        $rawNrp = trim((string) $request->get('nrp', ''));
        $cleanNrp = preg_replace('/\D/', '', $rawNrp);
        // NRP harus minimal dan tepat 9 digit angka untuk mengaktifkan personalisasi
        $nrp = (strlen($cleanNrp) === 9) ? $cleanNrp : '';
        $fakultasMahasiswa = $nrp ? \App\Helpers\FakultasHelper::getKodeFromNrp($nrp) : null;
        $namaFakultasMahasiswa = $fakultasMahasiswa ? \App\Helpers\FakultasHelper::getNamaByKode($fakultasMahasiswa) : null;
        $infoMahasiswa = $nrp ? \App\Helpers\FakultasHelper::getInfoFromNrp($nrp) : null;
        $tampilkanSemua = $request->boolean('tampilkan_semua');
        $filterFakultas = $request->get('fakultas');

        // Hitung jumlah artikel per kategori, disesuaikan dengan personalisasi fakultas
        $kategoris = Kategori::withCount(['pertanyaans' => function ($q) use ($fakultasMahasiswa, $tampilkanSemua) {
            $q->where('status', 2);
            if ($fakultasMahasiswa && !$tampilkanSemua) {
                // Mode personalisasi: hitung hanya artikel untuk fakultas mahasiswa + umum
                $q->where(function ($q2) use ($fakultasMahasiswa) {
                    $q2->where('fakultas', $fakultasMahasiswa)
                       ->orWhere('fakultas', 'umum')
                       ->orWhereNull('fakultas');
                });
            }
        }])->orderBy('nama_kategori')->get();

        $isFiltering = $request->filled('q') || $request->filled('kategori_id') || ($request->filled('fakultas') && $request->fakultas !== 'semua');

        $jumlahFakultasLain = 0;

        if ($isFiltering) {
            $query = Pertanyaan::with(['kategori', 'user', 'tags'])->where('status', 2);

            if ($request->filled('kategori_id')) {
                $query->where('kategori_id', $request->kategori_id);
            }

            if ($request->filled('q')) {
                $searchTerm = trim($request->q);
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('judul_pertanyaan', 'like', "%{$searchTerm}%")
                    ->orWhere('isi_jawaban', 'like', "%{$searchTerm}%")
                    ->orWhereHas('tags', function ($tagQuery) use ($searchTerm) {
                        $tagQuery->where('nama_tag', 'like', "%{$searchTerm}%");
                    });
                });
            }

            // Hitung jumlah jawaban dari fakultas lain yang disembunyikan secara default saat personalisasi aktif
            if ($fakultasMahasiswa && !$tampilkanSemua) {
                $jumlahFakultasLain = (clone $query)
                    ->where('fakultas', '!=', $fakultasMahasiswa)
                    ->where('fakultas', '!=', 'umum')
                    ->whereNotNull('fakultas')
                    ->count();
            }

            // Terapkan penyaringan & pengurutan personalisasi fakultas
            $this->applyPersonalisasiQuery($query, $request);

            $pertanyaans = $query->paginate(10)->withQueryString();
        } else {
            // Awal buka: belum melakukan pencarian, tidak memuat daftar pertanyaan
            $pertanyaans = Pertanyaan::whereRaw('1 = 0')->paginate(10);
        }

        return view('mahasiswa.index', compact(
            'pertanyaans',
            'kategoris',
            'daftarFakultas',
            'nrp',
            'fakultasMahasiswa',
            'namaFakultasMahasiswa',
            'infoMahasiswa',
            'tampilkanSemua',
            'filterFakultas',
            'jumlahFakultasLain'
        ));
    }

    /**
     * Menerapkan logika personalisasi dan filter cakupan fakultas pada query
     */
    protected function applyPersonalisasiQuery($query, Request $request): void
    {
        $rawNrp = trim((string) $request->get('nrp', ''));
        $cleanNrp = preg_replace('/\D/', '', $rawNrp);
        $nrp = (strlen($cleanNrp) === 9) ? $cleanNrp : '';
        $fakultasMahasiswa = $nrp ? \App\Helpers\FakultasHelper::getKodeFromNrp($nrp) : null;

        if ($fakultasMahasiswa) {
            // Mode personalisasi aktif via NRP:
            // Sembunyikan aturan khusus fakultas lain, hanya tampilkan fakultas mahasiswa dan Umum
            $query->where(function ($q) use ($fakultasMahasiswa) {
                $q->where('fakultas', $fakultasMahasiswa)
                  ->orWhere('fakultas', 'umum')
                  ->orWhereNull('fakultas');
            });

            // Urutkan: Jawaban khusus fakultas mahasiswa di posisi teratas (0), lalu Umum (1)
            $query->orderByRaw("
                CASE 
                    WHEN fakultas = ? THEN 0 
                    WHEN fakultas = 'umum' OR fakultas IS NULL THEN 1 
                    ELSE 2 
                END ASC
            ", [$fakultasMahasiswa]);
        } else {
            // Mode non-NRP:
            // Tampilkan seluruh pertanyaan, dengan urutan berlabel Umum di bagian teratas, diikuti fakultas
            $query->orderByRaw("
                CASE 
                    WHEN fakultas = 'umum' OR fakultas IS NULL THEN 0 
                    ELSE 1 
                END ASC
            ");
        }

        $query->latest('updated_at');
    }

    public function search(Request $request)
    {
        $request->validate([
            'q' => 'required|string|max:255',
        ]);

        $keyword = trim($request->q);

        try {
            $hasil = Pertanyaan::search($keyword)
                ->where('status', 2)
                ->query(function ($query) {
                    $query->with(['kategori', 'user', 'tags'])
                        ->where('status', 2);
                })->get();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Meilisearch search error: ' . $e->getMessage());
            $hasil = Pertanyaan::with(['kategori', 'user', 'tags'])
                ->where('status', 2)
                ->where(function ($q) use ($keyword) {
                    $q->where('judul_pertanyaan', 'like', "%{$keyword}%")
                    ->orWhere('isi_jawaban', 'like', "%{$keyword}%");
                })->get();
        }

        return view('mahasiswa.search', compact('hasil', 'keyword'));
    }

    /**
     * Memeriksa kemiripan pertanyaan baru dengan pertanyaan yang sudah ada
     * menggunakan algoritma Fuzzy Matching (Levenshtein Distance).
     */
    public function cekKemiripan(Request $request)
    {
        if (session('user.role') !== 'data_entry') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $userUnit = session('user.unit', 'umum');

        $inputPertanyaan = trim((string) $request->input('pertanyaan', ''));

        // Jika teks terlalu pendek, tidak perlu diperiksa
        if (mb_strlen($inputPertanyaan, 'UTF-8') < 5) {
            return response()->json(['matches' => []]);
        }

        $cleanInput = $this->normalisasiTeks($inputPertanyaan);
        if (empty($cleanInput)) {
            return response()->json(['matches' => []]);
        }

        // Ambil pertanyaan hanya dari unit sendiri dan unit umum
        $query = Pertanyaan::with(['kategori', 'user'])
            ->select('id', 'judul_pertanyaan', 'isi_jawaban', 'kategori_id', 'user_id', 'status', 'fakultas')
            ->where(function ($q) use ($userUnit) {
                $q->where('fakultas', $userUnit)
                  ->orWhere('fakultas', 'umum')
                  ->orWhereNull('fakultas');
            });

        // Jika dalam mode edit, abaikan pertanyaan itu sendiri
        if ($request->filled('ignore_id')) {
            $query->where('id', '!=', $request->ignore_id);
        }

        $pertanyaans = $query->get();
        $matches = [];

        // Batas ambang kemiripan minimum (default 70%)
        $threshold = (float) $request->input('threshold', 70);

        foreach ($pertanyaans as $item) {
            $cleanTarget = $this->normalisasiTeks($item->judul_pertanyaan);
            if (empty($cleanTarget)) {
                continue;
            }

            // Batasi string maksimal 255 karakter sesuai batasan fungsi levenshtein() PHP
            $str1 = mb_substr($cleanInput, 0, 255, 'UTF-8');
            $str2 = mb_substr($cleanTarget, 0, 255, 'UTF-8');

            $len1 = strlen($str1);
            $len2 = strlen($str2);
            $maxLen = max($len1, $len2);

            if ($maxLen === 0) {
                continue;
            }

            $dist = levenshtein($str1, $str2);
            $levScore = (1 - ($dist / $maxLen)) * 100;

            // similar_text sebagai pelengkap token/panjang teks
            similar_text($str1, $str2, $simScore);

            $finalScore = max($levScore, $simScore);

            if ($finalScore >= $threshold) {
                // Tentukan label status yang mudah dipahami
                $statusLabel = match ((int) $item->status) {
                    2 => 'Dipublikasikan',
                    1 => 'Menunggu Validasi',
                    0 => 'Draft',
                    3 => 'Perlu Revisi',
                    default => 'Tidak Diketahui',
                };

                $matches[] = [
                    'id' => $item->id,
                    'judul_pertanyaan' => $item->judul_pertanyaan,
                    'isi_jawaban' => \Illuminate\Support\Str::limit(strip_tags($item->isi_jawaban), 160),
                    'kategori' => $item->kategori->nama_kategori ?? 'Umum',
                    'pembuat' => $item->user->name ?? 'Staff Data Entry',
                    'fakultas' => $item->fakultas ?? 'umum',
                    'nama_fakultas' => \App\Helpers\FakultasHelper::getNamaByKode($item->fakultas ?? 'umum', true),
                    'status' => $item->status,
                    'status_label' => $statusLabel,
                    'kemiripan' => (int) round($finalScore),
                ];
            }
        }

        // Urutkan dari tingkat kemiripan tertinggi ke terendah
        usort($matches, function ($a, $b) {
            return $b['kemiripan'] <=> $a['kemiripan'];
        });

        // Ambil maksimal 5 pertanyaan paling mirip
        $topMatches = array_slice($matches, 0, 5);

        return response()->json([
            'query' => $inputPertanyaan,
            'matches' => $topMatches,
            'total_found' => count($matches),
        ]);
    }

    /**
     * Mencari pertanyaan yang paling mirip di database jika melewati ambang batas kemiripan (threshold 70%).
     * Hanya memeriksa pertanyaan dalam unit yang sama dan unit Umum.
     */
    protected function temukanPertanyaanMirip(string $judul, ?int $ignoreId = null, float $threshold = 70.0, string $targetUnit = 'umum'): ?array
    {
        $cleanInput = $this->normalisasiTeks($judul);
        if (mb_strlen($cleanInput, 'UTF-8') < 5) {
            return null;
        }

        $query = Pertanyaan::select('id', 'judul_pertanyaan', 'fakultas')
            ->where(function ($q) use ($targetUnit) {
                $q->where('fakultas', $targetUnit)
                  ->orWhere('fakultas', 'umum')
                  ->orWhereNull('fakultas');
            });

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        $pertanyaans = $query->get();
        $topMatch = null;
        $highestScore = 0;

        foreach ($pertanyaans as $item) {
            $cleanTarget = $this->normalisasiTeks($item->judul_pertanyaan);
            if (empty($cleanTarget)) {
                continue;
            }

            $str1 = mb_substr($cleanInput, 0, 255, 'UTF-8');
            $str2 = mb_substr($cleanTarget, 0, 255, 'UTF-8');

            $len1 = strlen($str1);
            $len2 = strlen($str2);
            $maxLen = max($len1, $len2);

            if ($maxLen === 0) {
                continue;
            }

            $dist = levenshtein($str1, $str2);
            $levScore = (1 - ($dist / $maxLen)) * 100;

            similar_text($str1, $str2, $simScore);
            $score = max($levScore, $simScore);

            if ($score >= $threshold && $score > $highestScore) {
                $highestScore = $score;
                $topMatch = [
                    'id' => $item->id,
                    'judul_pertanyaan' => $item->judul_pertanyaan,
                    'fakultas' => $item->fakultas ?? 'umum',
                    'kemiripan' => (int) round($score),
                ];
            }
        }

        return $topMatch;
    }

    /**
     * Normalisasi teks untuk perbandingan fuzzy (lowercase, hapus tanda baca & spasi ganda)
     */
    protected function normalisasiTeks(string $teks): string
    {
        $teks = mb_strtolower($teks, 'UTF-8');
        // Ganti karakter non huruf/angka dengan spasi
        $teks = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $teks);
        // Hapus spasi ganda
        $teks = preg_replace('/\s+/', ' ', $teks);
        return trim($teks);
    }
    /**
     * Auto-suggest FAQ menggunakan fuzzy matching berbasis PHP (Levenshtein Distance & Similar Text).
     * Tidak bergantung pada Meilisearch sehingga tidak terbatas pada maksimal 2 typo per kata.
     * Cocok untuk skala FAQ kampus (puluhan hingga ratusan pertanyaan).
     */
    public function suggestFaq(Request $request)
    {
        $keyword = trim($request->get('q', ''));

        if (mb_strlen($keyword, 'UTF-8') < 2) {
            return response()->json(['matches' => []]);
        }

        $rawNrp = trim((string) $request->get('nrp', ''));
        $cleanNrp = preg_replace('/\D/', '', $rawNrp);
        $nrp = (strlen($cleanNrp) === 9) ? $cleanNrp : '';
        $fakultasMahasiswa = $nrp ? \App\Helpers\FakultasHelper::getKodeFromNrp($nrp) : null;

        // Ambil semua pertanyaan yang berstatus disetujui
        $pertanyaans = Pertanyaan::with('tags')
            ->where('status', 2)
            ->get(['id', 'judul_pertanyaan', 'isi_jawaban', 'fakultas']);

        $scored = [];

        foreach ($pertanyaans as $item) {
            $score = $this->hitungSkorRelevansi($keyword, $item);

            // Beri bobot tambahan untuk pertanyaan yang sesuai dengan fakultas mahasiswa
            if ($fakultasMahasiswa && $item->fakultas === $fakultasMahasiswa) {
                $score += 5.0;
            }

            // Ambang batas 50% — cukup rendah untuk menangkap typo berat,
            // tapi cukup tinggi untuk memfilter teks acak/tidak relevan
            if ($score >= 50.0) {
                $scored[] = [
                    'item'  => $item,
                    'score' => $score,
                ];
            }
        }

        // Urutkan dari skor kecocokan tertinggi ke terendah
        usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);

        // Filter: hanya tampilkan hasil yang tidak terlalu jauh dari skor tertinggi
        // Jika skor tertinggi 100 dan kedua 70, gap = 30 → yang kedua tidak ditampilkan
        // Ini memastikan hanya FAQ yang benar-benar relevan yang muncul
        if (!empty($scored)) {
            $bestScore = $scored[0]['score'];
            $scored = array_filter($scored, function ($entry) use ($bestScore) {
                return ($bestScore - $entry['score']) <= 25.0;
            });
        }

        // Ambil maksimal 5 hasil paling relevan
        $topMatches = array_slice($scored, 0, 5);

        $formattedMatches = array_map(function ($entry) {
            $item = $entry['item'];
            return [
                'id'                => $item->id,
                'judul_pertanyaan'  => $item->judul_pertanyaan,
                'isi_jawaban'       => \Illuminate\Support\Str::limit(strip_tags($item->isi_jawaban), 100),
                'fakultas'          => $item->fakultas ?? 'umum',
                'nama_fakultas'     => $item->nama_fakultas,
            ];
        }, $topMatches);

        return response()->json(['matches' => $formattedMatches]);
    }

    /**
     * Menghitung skor relevansi pencarian (0 - 100) menggunakan:
     * 1. Exact substring matching (prioritas tertinggi)
     * 2. Token-by-token fuzzy matching (Levenshtein Distance & Similar Text)
     * 3. Prefix matching untuk kata yang belum selesai diketik
     *
     * Tidak ada batasan jumlah typo — semakin banyak typo, semakin rendah skornya secara proporsional.
     */
    protected function hitungSkorRelevansi(string $keyword, Pertanyaan $item): float
    {
        $cleanQuery  = mb_strtolower(trim($keyword), 'UTF-8');
        $cleanTitle  = mb_strtolower(trim($item->judul_pertanyaan), 'UTF-8');
        $cleanAnswer = mb_strtolower(strip_tags($item->isi_jawaban), 'UTF-8');

        if (empty($cleanQuery)) {
            return 0.0;
        }

        // 1. Exact phrase match di judul → skor sempurna
        if (str_contains($cleanTitle, $cleanQuery)) {
            return 100.0;
        }

        // 2. Tag match
        $tagNames = $item->tags
            ? $item->tags->pluck('nama_tag')->map(fn($t) => mb_strtolower($t, 'UTF-8'))->toArray()
            : [];

        foreach ($tagNames as $tag) {
            if ($tag === $cleanQuery || str_contains($tag, $cleanQuery)) {
                return 95.0;
            }
        }

        // 3. Exact phrase match di isi jawaban
        if (str_contains($cleanAnswer, $cleanQuery)) {
            return 85.0;
        }

        // 4. Token-by-token fuzzy matching
        $qWords     = array_values(array_filter(explode(' ', $cleanQuery), fn($w) => trim($w) !== ''));
        $titleWords = preg_split('/[\s\(\)\,\.\?\!\/\-\:\;\"\']+/u', $cleanTitle, -1, PREG_SPLIT_NO_EMPTY);

        if (empty($qWords) || empty($titleWords)) {
            return 0.0;
        }

        $allTargetWords = array_merge($titleWords, $tagNames);
        $totalWordScore = 0.0;

        foreach ($qWords as $qw) {
            $bestWordScore = 0.0;

            foreach ($allTargetWords as $tw) {
                // Exact word match
                if ($qw === $tw) {
                    $bestWordScore = 100.0;
                    break;
                }

                // Prefix matching (user masih mengetik, misal 'prosed' → 'prosedur')
                if (mb_strlen($qw) >= 3 && str_starts_with($tw, $qw)) {
                    $score = (mb_strlen($qw) / mb_strlen($tw)) * 95.0;
                    $bestWordScore = max($bestWordScore, $score);
                }

                // Reverse prefix (target lebih pendek, misal 'krs' cocok awal dari 'krsku')
                if (mb_strlen($tw) >= 3 && str_starts_with($qw, $tw)) {
                    $score = (mb_strlen($tw) / mb_strlen($qw)) * 90.0;
                    $bestWordScore = max($bestWordScore, $score);
                }

                // Fuzzy matching menggunakan Levenshtein Distance & Similar Text
                // Tidak ada batasan jumlah typo — skor turun secara proporsional terhadap jarak edit
                $maxLen = max(mb_strlen($qw), mb_strlen($tw));
                if ($maxLen >= 3) {
                    $s1 = mb_substr($qw, 0, 255);
                    $s2 = mb_substr($tw, 0, 255);

                    $dist     = levenshtein($s1, $s2);
                    $levScore = (1 - ($dist / $maxLen)) * 100.0;

                    similar_text($s1, $s2, $simScore);
                    $fuzzyScore = max($levScore, (float) $simScore);

                    $bestWordScore = max($bestWordScore, $fuzzyScore);
                }
            }

            // Bonus: jika kata query ditemukan di isi jawaban meskipun tidak di judul
            if ($bestWordScore < 50.0 && str_contains($cleanAnswer, $qw)) {
                $bestWordScore = max($bestWordScore, 65.0);
            }

            $totalWordScore += $bestWordScore;
        }

        return $totalWordScore / count($qWords);
    }
}

