<?php

namespace App\Http\Controllers;

use App\Helpers\FakultasHelper;
use App\Models\Kategori;
use App\Models\Pertanyaan;
use App\Models\Tag;
use App\Models\RiwayatJawaban;
use App\Models\Notifikasi;
use App\Services\KmsTelemetryService;
use App\Services\PembaruanKebijakanService;
use App\Services\PertanyaanSimilarityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
        $userId = (int) session('user.id');

        $baseScope = function ($q) use ($userId) {
            $q->where('user_id', $userId)
              ->orWhere('target_data_entry_id', $userId)
              ->orWhere('pembaruan_ditangani_oleh', $userId)
              ->orWhere('pembaruan_diperbarui_oleh', $userId)
              ->orWhere(function ($q2) {
                  $q2->where('status', Pertanyaan::DISETUJUI)
                     ->where('mode_penugasan', Pertanyaan::MODE_ANTREAN_UNIT)
                     ->whereIn('status_pembaruan', [
                         Pertanyaan::STATUS_PEMBARUAN_PERLU,
                         Pertanyaan::STATUS_PEMBARUAN_MENUNGGU,
                     ]);
              });
        };

        $query = Pertanyaan::with([
            'kategori',
            'user',
            'targetDataEntry',
            'pembaruanDitanganiOlehUser',
            'pembaruanDiperbaruiOlehUser',
            'pembaruanDimintaOlehUser',
        ])
            ->where('fakultas', $userUnit)
            ->where($baseScope)
            ->latest();

        // Filter berdasarkan kategori jika dipilih
        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        // Filter berdasarkan status jika dipilih
        if ($request->filled('status')) {
            if ($request->status === 'perlu_pembaruan') {
                $query->where('status', Pertanyaan::DISETUJUI)
                      ->where('status_pembaruan', Pertanyaan::STATUS_PEMBARUAN_PERLU);
            } else {
                $normalizedStatus = Pertanyaan::normalizeStatus($request->status);
                if ($normalizedStatus !== null) {
                    if ($normalizedStatus === Pertanyaan::MENUNGGU_VALIDASI) {
                        $query->where(function ($q) {
                            $q->where('status', Pertanyaan::MENUNGGU_VALIDASI)
                              ->orWhere(function ($q2) {
                                  $q2->where('status', Pertanyaan::DISETUJUI)
                                     ->where('status_pembaruan', Pertanyaan::STATUS_PEMBARUAN_MENUNGGU);
                              });
                        });
                    } else {
                        $query->where('status', $normalizedStatus);
                    }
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
        $totalDisetujui = (clone $queryStatPersonal)->where('status', 2)->count();
        $totalDitolak   = (clone $queryStatPersonal)->where('status', 3)->count();

        // Menunggu validasi mencakup pengajuan baru (status 1) dan pembaruan kebijakan yang dikirim ke Validator
        $totalMenunggu = Pertanyaan::where('fakultas', $userUnit)
            ->where($baseScope)
            ->where(function ($q) {
                $q->where('status', Pertanyaan::MENUNGGU_VALIDASI)
                  ->orWhere(function ($q2) {
                      $q2->where('status', Pertanyaan::DISETUJUI)
                         ->where('status_pembaruan', Pertanyaan::STATUS_PEMBARUAN_MENUNGGU);
                  });
            })
            ->count();

        $totalPerluPembaruan = Pertanyaan::where('fakultas', $userUnit)
            ->where('status', Pertanyaan::DISETUJUI)
            ->where('status_pembaruan', Pertanyaan::STATUS_PEMBARUAN_PERLU)
            ->where($baseScope)
            ->count();

        $totalAntreanUnitBelumDiambil = Pertanyaan::where('fakultas', $userUnit)
            ->where('status', Pertanyaan::DISETUJUI)
            ->where('status_pembaruan', Pertanyaan::STATUS_PEMBARUAN_PERLU)
            ->where('mode_penugasan', Pertanyaan::MODE_ANTREAN_UNIT)
            ->whereNull('pembaruan_ditangani_oleh')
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
            'totalAntreanUnitBelumDiambil',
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
        if (session('user.role') !== 'data_entry') {
            abort(403);
        }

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
        if (session('user.role') !== 'data_entry') {
            abort(403);
        }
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
        $userRole = session('user.role');
        if (!in_array($userRole, ['data_entry', 'validator', 'super_admin'], true)) {
            return redirect('/login');
        }

        $query = Pertanyaan::with([
            'kategori',
            'user',
            'tags',
            'riwayatJawaban.user',
            'riwayatJawaban.disetujuiOleh',
            'targetDataEntry',
            'pembaruanDitanganiOlehUser',
            'pembaruanDiperbaruiOlehUser',
            'pembaruanDimintaOlehUser',
            'diarsipkanOlehUser',
        ]);

        if (in_array($userRole, ['data_entry', 'validator'], true)) {
            $userUnit = session('user.unit', 'umum');
            $query->where('fakultas', $userUnit);
        }

        $pertanyaan = $query->findOrFail($id);

        return view('pertanyaan.show', compact('pertanyaan'));
    }

    /**
     * Mengambil tugas pembaruan kebijakan dari Antrean Bersama Unit secara atomik.
     */
    public function ambilPembaruan($id)
    {
        if (session('user.role') !== 'data_entry') {
            abort(403);
        }

        $userId = (int) session('user.id');
        $userUnit = session('user.unit', 'umum');

        $hasil = DB::transaction(function () use ($id, $userId, $userUnit) {
            $pertanyaan = Pertanyaan::where('id', $id)
                ->where('fakultas', $userUnit)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $pertanyaan->status !== Pertanyaan::DISETUJUI || !$pertanyaan->is_perlu_pembaruan) {
                return ['status' => 'invalid_state', 'handler' => null];
            }

            if ($pertanyaan->mode_penugasan !== Pertanyaan::MODE_ANTREAN_UNIT) {
                if ($pertanyaan->target_data_entry_id && (int) $pertanyaan->target_data_entry_id === $userId) {
                    return ['status' => 'ok', 'handler' => null];
                }
                return ['status' => 'personal_locked', 'handler' => $pertanyaan->targetDataEntry?->name];
            }

            $activeHandler = $pertanyaan->activeHandlerName();
            if ($pertanyaan->pembaruan_ditangani_oleh !== null && (int) $pertanyaan->pembaruan_ditangani_oleh !== $userId && $activeHandler !== null) {
                return ['status' => 'already_taken', 'handler' => $activeHandler];
            }

            $pertanyaan->update([
                'pembaruan_ditangani_oleh' => $userId,
                'pembaruan_diambil_pada' => now(),
            ]);

            return ['status' => 'ok', 'handler' => null];
        });

        if ($hasil['status'] === 'already_taken') {
            return redirect()->route('pertanyaan.index')
                ->with('error', "Tugas pembaruan ini sudah diambil oleh {$hasil['handler']}.");
        }

        if ($hasil['status'] === 'personal_locked') {
            $namaTarget = $hasil['handler'] ?? 'pembuat awal';
            return redirect()->route('pertanyaan.index')
                ->with('error', "Tugas pembaruan ini ditugaskan khusus kepada {$namaTarget}.");
        }

        if ($hasil['status'] !== 'ok') {
            return redirect()->route('pertanyaan.index')
                ->with('error', 'Tugas pembaruan sudah tidak tersedia atau telah dikirim ke Validator.');
        }

        return redirect()->route('pertanyaan.edit', $id)
            ->with('sukses', 'Tugas pembaruan berhasil Anda ambil. Silakan perbarui jawaban dan tag sesuai arahan kebijakan.');
    }

    /**
     * Melepaskan tugas pembaruan kembali ke Antrean Bersama Unit jika batal dikerjakan.
     */
    public function lepasPembaruan($id)
    {
        if (session('user.role') !== 'data_entry') {
            abort(403);
        }

        $userId = (int) session('user.id');
        $userUnit = session('user.unit', 'umum');

        $released = DB::transaction(function () use ($id, $userId, $userUnit) {
            $pertanyaan = Pertanyaan::where('id', $id)
                ->where('fakultas', $userUnit)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                (int) $pertanyaan->status !== Pertanyaan::DISETUJUI
                || !$pertanyaan->is_perlu_pembaruan
                || $pertanyaan->mode_penugasan !== Pertanyaan::MODE_ANTREAN_UNIT
                || (int) $pertanyaan->pembaruan_ditangani_oleh !== $userId
            ) {
                return false;
            }

            $pertanyaan->update([
                'pembaruan_ditangani_oleh' => null,
                'pembaruan_diambil_pada' => null,
            ]);

            return true;
        });

        if (!$released) {
            return redirect()->route('pertanyaan.index')
                ->with('error', 'Tugas ini tidak dapat dilepaskan.');
        }

        return redirect()->route('pertanyaan.index', ['status' => 'perlu_pembaruan'])
            ->with('sukses', 'Tugas pembaruan berhasil dikembalikan ke Antrean Bersama Unit.');
    }

    /**
     * Menampilkan formulir ubah pertanyaan
     */
    public function edit($id)
    {
        if (session('user.role') !== 'data_entry') {
            abort(403);
        }

        $userId = (int) session('user.id');
        $userUnit = session('user.unit', 'umum');
        $pertanyaan = Pertanyaan::with(['tags', 'kategori', 'user', 'targetDataEntry', 'pembaruanDitanganiOlehUser', 'pembaruanDimintaOlehUser'])
            ->where('fakultas', $userUnit)
            ->findOrFail($id);
        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $tags = Tag::orderBy('nama_tag')->get();
        $namaUserUnit = \App\Helpers\FakultasHelper::getNamaByKode($userUnit, true);

        if ($pertanyaan->isLockedForDataEntry()) {
            return redirect()->route('pertanyaan.index')
                ->with('error', 'Pertanyaan yang sudah disetujui dan tayang terkunci dan tidak dapat diedit tanpa adanya instruksi pembaruan dari Validator atau Super Admin.');
        }

        if ($pertanyaan->is_perlu_pembaruan) {
            if (!$pertanyaan->canBeEditedForPolicyUpdateBy($userId, $userUnit)) {
                if ($pertanyaan->mode_penugasan === Pertanyaan::MODE_ANTREAN_UNIT) {
                    $handlerName = $pertanyaan->activeHandlerName();
                    if ($handlerName) {
                        return redirect()->route('pertanyaan.index')
                            ->with('error', "Tugas pembaruan ini sudah diambil oleh {$handlerName}.");
                    }
                    return redirect()->route('pertanyaan.index', ['status' => 'perlu_pembaruan'])
                        ->with('error', 'Silakan tekan tombol "Ambil & Perbarui" terlebih dahulu pada Antrean Bersama Unit sebelum menyunting jawaban.');
                }

                $namaTarget = $pertanyaan->targetDataEntry?->name ?? $pertanyaan->user?->name ?? 'Data Entry pembuat awal';
                return redirect()->route('pertanyaan.index')
                    ->with('error', "Pembaruan kebijakan untuk pertanyaan ini ditugaskan khusus kepada {$namaTarget}.");
            }
        } elseif ((int) $pertanyaan->user_id !== $userId) {
            abort(403, 'Anda tidak memiliki akses mengubah draf milik pengguna lain.');
        }

        return view('pertanyaan.edit', compact('pertanyaan', 'kategoris', 'tags', 'userUnit', 'namaUserUnit'));
    }

    /**
     * Memperbarui data pertanyaan di database
     */
    public function update(Request $request, $id, PembaruanKebijakanService $service)
    {
        if (session('user.role') !== 'data_entry') {
            abort(403);
        }

        $userId = (int) session('user.id');
        $userUnit = session('user.unit', 'umum');
        $pertanyaan = Pertanyaan::where('fakultas', $userUnit)->findOrFail($id);

        if ($pertanyaan->isLockedForDataEntry()) {
            return redirect()->route('pertanyaan.index')
                ->with('error', 'Pertanyaan terkunci dan tidak dapat diubah.');
        }

        // JIKA INI MERUPAKAN PEMBARUAN KEBIJAKAN BARU (JALUR 2: STATUS_PEMBARUAN_PERLU)
        // Judul & kategori terkunci; Data Entry hanya dapat mengubah isi jawaban & tag.
        if ($pertanyaan->is_perlu_pembaruan) {
            if (!$pertanyaan->canBeEditedForPolicyUpdateBy($userId, $userUnit)) {
                $handlerName = $pertanyaan->activeHandlerName();
                $pesanError = $handlerName
                    ? "Tugas pembaruan ini sudah diambil oleh {$handlerName}."
                    : 'Anda belum mengambil tugas pembaruan ini atau tugas ditugaskan ke Data Entry lain.';
                return redirect()->route('pertanyaan.index')->with('error', $pesanError);
            }

            $validated = $request->validate([
                'isi_jawaban' => 'required|string',
                'tags' => 'nullable|array',
                'tags.*' => 'string|max:100',
            ], [
                'isi_jawaban.required' => 'Isi jawaban resmi wajib diisi.',
            ]);

            $normalizedTags = $service->normalisasiDaftarTag($validated['tags'] ?? []);

            $saved = DB::transaction(function () use ($id, $userId, $userUnit, $validated, $normalizedTags, $service) {
                $locked = Pertanyaan::where('fakultas', $userUnit)
                    ->lockForUpdate()
                    ->findOrFail($id);

                if (
                    (int) $locked->status !== Pertanyaan::DISETUJUI
                    || !$locked->is_perlu_pembaruan
                    || !$locked->canBeEditedForPolicyUpdateBy($userId, $userUnit)
                ) {
                    return false;
                }

                // 1. Simpan jawaban baru ke draft_jawaban dan tag usulan ke draft_tags
                // 2. Jawaban lama TETAP berada di isi_jawaban agar tetap tayang di halaman mahasiswa
                // 3. status_pembaruan diubah menjadi STATUS_PEMBARUAN_MENUNGGU sehingga edit terkunci kembali
                // 4. validator_id lama di-reset agar Validator unit dapat mengklaim review siklus baru
                $locked->update([
                    'draft_jawaban' => $validated['isi_jawaban'],
                    'draft_tags' => $normalizedTags,
                    'status_pembaruan' => Pertanyaan::STATUS_PEMBARUAN_MENUNGGU,
                    'pembaruan_diperbarui_oleh' => $userId,
                    'catatan_validator' => null,
                    'validator_id' => null,
                    'review_diambil_pada' => null,
                ]);

                $service->selesaikanNotifikasiPembaruan($locked->id, ['perlu_pembaruan', 'pembaruan_ditolak']);

                $service->kirimNotifikasiValidatorUnit(
                    $locked,
                    'pembaruan_menunggu',
                    'Pembaruan Jawaban Menunggu Validasi',
                    "Data Entry telah mengirimkan usulan pembaruan jawaban untuk \"{$locked->judul_pertanyaan}\" sesuai arahan kebijakan baru. Silakan periksa perbandingannya.",
                    route('validator.index', ['status' => 'perlu_ditinjau'])
                );

                return true;
            });

            if (!$saved) {
                return redirect()->route('pertanyaan.index')
                    ->with('error', 'Tugas pembaruan ini sudah dikirimkan atau diperbarui sebelumnya.');
            }

            return redirect()->route('pertanyaan.index')
                ->with('sukses', 'Pembaruan jawaban berhasil dikirim ke Validator! Selama proses pemeriksaan, pertanyaan terkunci kembali dan jawaban lama tetap aktif tayang di halaman mahasiswa.');
        }

        if ((int) $pertanyaan->user_id !== $userId) {
            abort(403, 'Anda tidak memiliki akses mengubah draf milik pengguna lain.');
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

        $validated['fakultas'] = $userUnit;

        $daftarTag = $validated['tags'] ?? [];
        unset($validated['tags']);

        if ((int) $validated['status'] === Pertanyaan::MENUNGGU_VALIDASI) {
            $validated['validator_id'] = null;
            $validated['review_diambil_pada'] = null;
            $validated['catatan_validator'] = null;
        }

        $pertanyaan->update($validated);

        if ($jawabanLama !== $validated['isi_jawaban']) {
            RiwayatJawaban::create([
                'pertanyaan_id' => $pertanyaan->id,
                'jawaban_lama' => $jawabanLama,
                'jawaban_baru' => $validated['isi_jawaban'],
                'jalur_pembaruan' => RiwayatJawaban::JALUR_REVISI_AWAL,
                'user_id' => $userId,
            ]);
        }

        $service->sinkronkanTags($pertanyaan, $daftarTag);

        return redirect()->route('pertanyaan.index')->with('sukses', 'Data pertanyaan berhasil diperbarui!');
    }

    /**
     * Menghapus pertanyaan dari database
     */
    public function destroy($id)
    {
        if (session('user.role') !== 'data_entry') {
            abort(403);
        }

        $userId = (int) session('user.id');
        $userUnit = session('user.unit', 'umum');
        $pertanyaan = Pertanyaan::where('fakultas', $userUnit)->findOrFail($id);

        if ((int) $pertanyaan->user_id !== $userId) {
            abort(403, 'Anda tidak dapat menghapus pertanyaan milik pengguna lain.');
        }

        if ($pertanyaan->isLockedDeleteForDataEntry()) {
            return redirect()->route('pertanyaan.index')
                ->with('error', 'Pertanyaan yang sedang menunggu validasi, sudah disetujui, atau diarsipkan tidak dapat dihapus oleh Data Entry.');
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
     * Meminta pembaruan jawaban atas kebijakan baru (oleh Validator unit terkait atau Super Admin)
     */
    public function mintaPembaruan(Request $request, $id, PembaruanKebijakanService $service)
    {
        $userRole = session('user.role');
        if (!in_array($userRole, ['validator', 'super_admin'], true)) {
            abort(403, 'Hanya Validator atau Super Admin yang dapat meminta pembaruan jawaban.');
        }

        $validated = $request->validate([
            'catatan_pembaruan' => 'required|string|max:1000',
        ], [
            'catatan_pembaruan.required' => 'Catatan arahan pembaruan kebijakan wajib diisi.',
        ]);

        $userUnit = session('user.unit', 'umum');

        $hasil = DB::transaction(function () use ($id, $userRole, $userUnit, $validated, $service) {
            $query = Pertanyaan::where('id', $id)->lockForUpdate();

            // Isolasi unit penuh untuk Validator
            if ($userRole === 'validator') {
                $query->where('fakultas', $userUnit);
            }

            $pertanyaan = $query->firstOrFail();

            if ((int) $pertanyaan->status !== Pertanyaan::DISETUJUI) {
                return ['status' => 'not_published'];
            }

            if ($pertanyaan->status_pembaruan !== null) {
                return ['status' => 'already_in_progress'];
            }

            $routing = $service->tentukanPenerimaPembaruan($pertanyaan);

            $pertanyaan->update([
                'status_pembaruan' => Pertanyaan::STATUS_PEMBARUAN_PERLU,
                'mode_penugasan' => $routing['mode'],
                'target_data_entry_id' => $routing['target_user_id'],
                'pembaruan_ditangani_oleh' => null,
                'pembaruan_diambil_pada' => null,
                'pembaruan_diperbarui_oleh' => null,
                'draft_jawaban' => null,
                'draft_tags' => null,
                'catatan_pembaruan' => $validated['catatan_pembaruan'],
                'pembaruan_diminta_oleh' => session('user.id'),
                'pembaruan_diminta_pada' => now(),
                'catatan_validator' => null,
                'validator_id' => null,
                'review_diambil_pada' => null,
            ]);

            $isPersonal = $routing['mode'] === Pertanyaan::MODE_PERSONAL;
            $judulNotif = $isPersonal
                ? 'Perlu Pembaruan Kebijakan Baru'
                : 'Perlu Pembaruan (Antrean Bersama Unit)';
            $pesanNotif = $isPersonal
                ? "Pertanyaan \"{$pertanyaan->judul_pertanyaan}\" yang Anda buat memerlukan pembaruan kebijakan baru. Arahan: {$validated['catatan_pembaruan']}"
                : "Pertanyaan unit \"{$pertanyaan->judul_pertanyaan}\" masuk ke Antrean Bersama Unit untuk pembaruan kebijakan baru. Arahan: {$validated['catatan_pembaruan']}";
            $linkNotif = $isPersonal
                ? route('pertanyaan.edit', $pertanyaan->id)
                : route('pertanyaan.index', ['status' => 'perlu_pembaruan']);

            $service->kirimNotifikasiDataEntry(
                $pertanyaan,
                $routing['recipients'],
                'perlu_pembaruan',
                $judulNotif,
                $pesanNotif,
                $linkNotif
            );

            return [
                'status' => 'ok',
                'mode' => $routing['mode'],
                'recipient_name' => $isPersonal ? ($routing['recipients']->first()?->name ?? 'Data Entry pembuat awal') : null,
            ];
        });

        if ($hasil['status'] === 'not_published') {
            return back()->with('error', 'Permintaan pembaruan hanya dapat dilakukan pada pertanyaan berstatus Disetujui & sedang tayang.');
        }

        if ($hasil['status'] === 'already_in_progress') {
            return back()->with('error', 'Pertanyaan ini sudah memiliki instruksi pembaruan yang sedang berjalan.');
        }

        $infoTarget = $hasil['mode'] === Pertanyaan::MODE_PERSONAL
            ? "dikirimkan khusus kepada pembuat awalnya ({$hasil['recipient_name']})"
            : 'dimasukkan ke Antrean Bersama Unit untuk seluruh staf Data Entry aktif di unit terkait';

        return back()->with('sukses', "Permintaan pembaruan jawaban berhasil {$infoTarget}. Jawaban lama tetap tayang di halaman mahasiswa hingga pembaruan disetujui.");
    }

    /**
     * Menandai notifikasi telah dibaca
     */
    public function bacaNotifikasi($id)
    {
        if (!session()->has('user.id')) {
            return redirect('/login');
        }

        $userId = (int) session('user.id');
        $userRole = session('user.role');
        $userUnit = session('user.unit', 'umum');

        $notifikasi = Notifikasi::findOrFail($id);

        $isOwned = (int) $notifikasi->user_id === $userId
            || (
                $notifikasi->user_id === null
                && $notifikasi->role === $userRole
                && ($userRole === 'super_admin' || $notifikasi->unit === $userUnit)
            );

        if (!$isOwned) {
            abort(403);
        }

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
        if (!session()->has('user.id')) {
            return redirect('/login');
        }

        $userId = session('user.id');
        $userRole = session('user.role');
        $userUnit = session('user.unit', 'umum');

        Notifikasi::where(function ($q) use ($userId, $userRole, $userUnit) {
            $q->where('user_id', $userId)
              ->orWhere(function ($q2) use ($userRole, $userUnit) {
                  $q2->whereNull('user_id')->where('role', $userRole);
                  if ($userRole !== 'super_admin') {
                      $q2->where('unit', $userUnit);
                  }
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

            // Fallback fuzzy matching jika pencarian SQL LIKE tidak menemukan hasil (misal karena typo)
            if ($request->filled('q') && $pertanyaans->isEmpty()) {
                $searchTerm = trim($request->q);
                if (mb_strlen($searchTerm, 'UTF-8') >= 2) {
                    $fuzzyQuery = Pertanyaan::with(['kategori', 'user', 'tags'])->where('status', 2);

                    if ($request->filled('kategori_id')) {
                        $fuzzyQuery->where('kategori_id', $request->kategori_id);
                    }

                    $this->applyPersonalisasiQuery($fuzzyQuery, $request);
                    $candidates = $fuzzyQuery->get();

                    $scored = [];
                    foreach ($candidates as $item) {
                        $score = $this->hitungSkorRelevansi($searchTerm, $item);
                        if ($fakultasMahasiswa && $item->fakultas === $fakultasMahasiswa) {
                            $score += 5.0;
                        }
                        if ($score >= 75.0) {
                            $scored[] = ['item' => $item, 'score' => $score];
                        }
                    }

                    usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);

                    if (!empty($scored)) {
                        $bestScore = $scored[0]['score'];
                        $scored = array_filter($scored, fn ($entry) => ($bestScore - $entry['score']) <= 15.0);
                    }

                    $matchedItems = collect(array_map(fn ($entry) => $entry['item'], $scored));
                    $page = \Illuminate\Pagination\Paginator::resolveCurrentPage();
                    $perPage = 10;
                    $pertanyaans = new \Illuminate\Pagination\LengthAwarePaginator(
                        $matchedItems->forPage($page, $perPage)->values(),
                        $matchedItems->count(),
                        $perPage,
                        $page,
                        ['path' => $request->url(), 'query' => $request->query()]
                    );
                }
            }
        } else {
            // Awal buka: belum melakukan pencarian, tidak memuat daftar pertanyaan
            $pertanyaans = Pertanyaan::whereRaw('1 = 0')->paginate(10);
        }

        $openedFaq = $request->filled('open')
            ? Pertanyaan::where('status', Pertanyaan::DISETUJUI)->find($request->integer('open'))
            : null;

        $kanal = match (true) {
            $openedFaq !== null => 'detail_faq',
            $request->filled('q') => 'pencarian',
            $request->filled('kategori_id') => 'kategori',
            $nrp !== '' => 'personalisasi_nrp',
            default => 'beranda',
        };

        $unitTujuan = $openedFaq?->fakultas
            ?: (($filterFakultas && $filterFakultas !== 'semua') ? $filterFakultas : $fakultasMahasiswa);

        $telemetry = app(KmsTelemetryService::class);
        $hasInteraction = $nrp !== ''
            || $isFiltering
            || $openedFaq !== null
            || $tampilkanSemua;
        $isResettingSession = ($request->boolean('nrp_cleared') || $request->boolean('session_reset')) && !$hasInteraction;

        if ($isResettingSession) {
            // Perbarui sesi ke kondisi awal tanpa menambah hitungan kunjungan
            $telemetry->resetSessionToken($request);
        } elseif ($hasInteraction) {
            // Catat kunjungan hanya jika pengguna sudah memasukkan NRP atau berinteraksi (cari/filter/buka FAQ)
            $telemetry->catatKunjungan($request, [
                'nrp' => $nrp ?: null,
                'unit_tujuan' => $unitTujuan,
                'kategori_id' => $openedFaq?->kategori_id ?: ($request->filled('kategori_id') ? $request->integer('kategori_id') : null),
                'pertanyaan_id' => $openedFaq?->id,
                'kata_kunci' => $request->filled('q') ? (string) $request->get('q') : null,
                'kanal' => $kanal,
            ]);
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
     * Mencatat kunjungan saat mahasiswa mengklik/membuka salah satu pertanyaan FAQ.
     */
    public function catatFaqDibuka(Request $request)
    {
        $validated = $request->validate([
            'pertanyaan_id' => 'required|integer|exists:pertanyaans,id',
            'nrp' => 'nullable|string|max:20',
        ]);

        $faq = Pertanyaan::where('status', Pertanyaan::DISETUJUI)->find($validated['pertanyaan_id']);
        if (!$faq) {
            return response()->json(['ok' => false], 404);
        }

        $cleanNrp = preg_replace('/\D/', '', (string) ($validated['nrp'] ?? ''));
        $nrp = (strlen($cleanNrp) === 9) ? $cleanNrp : null;

        app(KmsTelemetryService::class)->catatKunjungan($request, [
            'nrp' => $nrp,
            'unit_tujuan' => $faq->fakultas ?: 'umum',
            'kategori_id' => $faq->kategori_id,
            'pertanyaan_id' => $faq->id,
            'kanal' => 'detail_faq',
        ]);

        return response()->json(['ok' => true]);
    }

    /**
     * Memperbarui sesi unik tanpa menambah hitungan kunjungan saat idle timeout di halaman form.
     */
    public function resetSesiMahasiswa(Request $request)
    {
        app(KmsTelemetryService::class)->resetSessionToken($request);

        return response()->json(['ok' => true]);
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
        $hasil = Pertanyaan::with(['kategori', 'user', 'tags'])
            ->where('status', Pertanyaan::DISETUJUI)
            ->where(function ($q) use ($keyword) {
                $q->where('judul_pertanyaan', 'like', "%{$keyword}%")
                    ->orWhere('isi_jawaban', 'like', "%{$keyword}%");
            })->get();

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
        return app(PertanyaanSimilarityService::class)
            ->findSimilar($judul, $targetUnit, $ignoreId, $threshold);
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
     * Tidak bergantung pada layanan pencarian eksternal.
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

        app(KmsTelemetryService::class)->catatKunjungan($request, [
            'nrp' => $nrp ?: null,
            'unit_tujuan' => $fakultasMahasiswa,
            'kata_kunci' => $keyword,
            'kanal' => 'pencarian',
        ]);

        // Ambil pertanyaan yang berstatus disetujui; jika NRP terdeteksi, batasi ke fakultas mahasiswa + umum
        $query = Pertanyaan::with('tags')->where('status', 2);

        if ($fakultasMahasiswa) {
            $query->where(function ($q) use ($fakultasMahasiswa) {
                $q->where('fakultas', $fakultasMahasiswa)
                  ->orWhere('fakultas', 'umum')
                  ->orWhereNull('fakultas');
            });
        }

        $pertanyaans = $query->get(['id', 'judul_pertanyaan', 'isi_jawaban', 'fakultas']);

        $scored = [];

        foreach ($pertanyaans as $item) {
            $score = $this->hitungSkorRelevansi($keyword, $item);

            // Beri bobot tambahan untuk pertanyaan yang sesuai dengan fakultas mahasiswa
            if ($fakultasMahasiswa && $item->fakultas === $fakultasMahasiswa) {
                $score += 5.0;
            }

            // Ambang batas 75% — menjaga toleransi typo sambil memblokir teks tidak relevan
            if ($score >= 75.0) {
                $scored[] = [
                    'item'  => $item,
                    'score' => $score,
                ];
            }
        }

        // Urutkan dari skor kecocokan tertinggi ke terendah
        usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);

        // Filter: hanya tampilkan hasil yang dekat dengan skor tertinggi (gap maksimal 15 poin)
        if (!empty($scored)) {
            $bestScore = $scored[0]['score'];
            $scored = array_filter($scored, function ($entry) use ($bestScore) {
                return ($bestScore - $entry['score']) <= 15.0;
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
     * Menyimpan feedback mahasiswa ("Ya" / "Tidak Membantu") dari halaman FAQ.
     */
    public function simpanFeedback(Request $request, KmsTelemetryService $telemetry)
    {
        $validated = $request->validate([
            'pertanyaan_id' => 'required|integer|exists:pertanyaans,id',
            'membantu' => 'required|boolean',
            'nrp' => 'nullable|digits:9',
        ]);

        $faq = Pertanyaan::where('status', Pertanyaan::DISETUJUI)
            ->findOrFail($validated['pertanyaan_id']);

        $isFaqUmum = empty($faq->fakultas) || $faq->fakultas === 'umum';
        if (!$isFaqUmum && FakultasHelper::getKodeFromNrp($validated['nrp'] ?? null) === null) {
            return response()->json([
                'ok' => false,
                'message' => 'NRP valid wajib diisi untuk memberi feedback pada FAQ fakultas.',
            ], 422);
        }

        $feedback = $telemetry->catatFeedback(
            $request,
            $faq,
            (bool) $validated['membantu'],
            $validated['nrp'] ?? null
        );

        $telemetry->catatKunjungan($request, [
            'nrp' => $validated['nrp'] ?? null,
            'unit_tujuan' => $faq->fakultas ?: 'umum',
            'kategori_id' => $faq->kategori_id,
            'pertanyaan_id' => $faq->id,
            'kanal' => 'detail_faq',
        ]);

        return response()->json([
            'ok' => true,
            'membantu' => $feedback?->membantu ?? (bool) $validated['membantu'],
        ]);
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

        // 4. Token-by-token fuzzy matching dengan pembobotan kata kunci vs kata umum (stopword)
        $qWords = array_values(array_filter(
            explode(' ', $cleanQuery),
            fn($w) => mb_strlen(trim($w), 'UTF-8') >= 2
        ));
        $titleWords = preg_split('/[\s\(\)\,\.\?\!\/\-\:\;\"\']+/u', $cleanTitle, -1, PREG_SPLIT_NO_EMPTY);

        if (empty($qWords) || empty($titleWords)) {
            return 0.0;
        }

        $stopwords = [
            'ada', 'aja', 'apa', 'apakah', 'atau', 'bagaimana', 'bagi', 'berapa', 'bila', 'bisa',
            'boleh', 'cara', 'dan', 'dari', 'dengan', 'di', 'dimana', 'gimana', 'ini', 'itu',
            'jenis', 'jika', 'kalau', 'kami', 'kapan', 'ke', 'kenapa', 'kok', 'mahasiswa', 'mana',
            'mengapa', 'pada', 'saja', 'saya', 'seputar', 'siapa', 'tentang', 'ubaya', 'untuk',
            'ya', 'yang',
        ];

        $allTargetWords = array_merge($titleWords, $tagNames);
        $weightedScoreSum = 0.0;
        $totalWeight = 0.0;
        $contentWordCount = 0;
        $contentWordMatches = 0;

        foreach ($qWords as $qw) {
            $bestWordScore = 0.0;
            $isStopword = in_array($qw, $stopwords, true);
            $weight = $isStopword ? 0.25 : 1.0;

            if (!$isStopword) {
                $contentWordCount++;
            }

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
                $maxLen = max(mb_strlen($qw), mb_strlen($tw));
                if ($maxLen >= 3) {
                    $s1 = mb_substr($qw, 0, 255);
                    $s2 = mb_substr($tw, 0, 255);

                    $dist     = levenshtein($s1, $s2);
                    $levScore = (1 - ($dist / $maxLen)) * 100.0;

                    similar_text($s1, $s2, $simScore);
                    $fuzzyScore = ($levScore + (float) $simScore) / 2.0;

                    $bestWordScore = max($bestWordScore, $fuzzyScore);
                }
            }

            // Bonus isi jawaban hanya untuk kata bermakna (>= 4 huruf) dan harus cocok kata utuh
            if ($bestWordScore < 50.0 && mb_strlen($qw, 'UTF-8') >= 4 && preg_match('/\b' . preg_quote($qw, '/') . '\b/u', $cleanAnswer)) {
                $bestWordScore = max($bestWordScore, 65.0);
            }

            if (!$isStopword && $bestWordScore >= 72.0) {
                $contentWordMatches++;
            }

            $weightedScoreSum += $bestWordScore * $weight;
            $totalWeight += $weight;
        }

        // Jika query punya kata kunci utama, semua kata kunci utama wajib cocok
        if ($contentWordCount > 0 && $contentWordMatches < $contentWordCount) {
            return 0.0;
        }

        return $totalWeight > 0 ? ($weightedScoreSum / $totalWeight) : 0.0;
    }
}

