<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Pertanyaan;
use App\Models\Kategori;
use App\Models\Tag;
use App\Models\RiwayatJawaban;
use App\Services\ActivationLinkService;
use App\Services\PembaruanKebijakanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{

    // ==========================================
    // KELOLA PERTANYAAN (SUPERADMIN)
    // ==========================================
    public function pertanyaanIndex(Request $request)
    {
        $userId = session('user.id');

        // Hanya: (a) semua yang disetujui & diarsipkan, (b) draf milik super admin ini
        $query = Pertanyaan::with(['kategori', 'user', 'tags', 'diarsipkanOlehUser', 'pembaruanDitanganiOlehUser'])
            ->where(function ($q) use ($userId) {
                $q->whereIn('status', [Pertanyaan::DISETUJUI, Pertanyaan::DIARSIPKAN])
                ->orWhere(function ($q2) use ($userId) {
                    $q2->where('status', Pertanyaan::DRAFT)
                        ->where('user_id', $userId);
                });
            })
            ->latest();

        if ($request->filled('status')) {
            if ($request->status === 'perlu_pembaruan') {
                $query->where('status', Pertanyaan::DISETUJUI)
                      ->where('status_pembaruan', Pertanyaan::STATUS_PEMBARUAN_PERLU);
            } else {
                $normalizedStatus = Pertanyaan::normalizeStatus($request->status);
                if ($normalizedStatus !== null) {
                    $query->where('status', $normalizedStatus);
                }
            }
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        // Filter berdasarkan unit/fakultas lintas 10 unit
        if ($request->filled('fakultas') && $request->fakultas !== 'semua') {
            $query->where('fakultas', $request->fakultas);
        }

        if ($request->filled('q')) {
            $searchTerm = trim($request->q);
            $query->where(function ($q) use ($searchTerm) {
                $q->where('judul_pertanyaan', 'like', "%{$searchTerm}%")
                ->orWhere('isi_jawaban', 'like', "%{$searchTerm}%")
                ->orWhereHas('user', function ($uq) use ($searchTerm) {
                    $uq->where('name', 'like', "%{$searchTerm}%");
                })
                ->orWhereHas('tags', function ($tagQuery) use ($searchTerm) {
                    $tagQuery->where('nama_tag', 'like', "%{$searchTerm}%");
                });
            });
        }

        $pertanyaans = $query->paginate(10)->withQueryString();
        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $daftarFakultas = \App\Helpers\FakultasHelper::getAll();

        $totalTayang = Pertanyaan::where('status', Pertanyaan::DISETUJUI)->count();
        $totalDiarsipkan = Pertanyaan::where('status', Pertanyaan::DIARSIPKAN)->count();
        $totalDalamPembaruan = Pertanyaan::where('status', Pertanyaan::DISETUJUI)
            ->whereNotNull('status_pembaruan')
            ->count();

        return view('superadmin.pertanyaan.index', compact(
            'pertanyaans',
            'kategoris',
            'daftarFakultas',
            'totalTayang',
            'totalDiarsipkan',
            'totalDalamPembaruan'
        ));
    }

    public function pertanyaanCreate()
    {
        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $tags = Tag::orderBy('nama_tag')->get();
        $daftarFakultas = \App\Helpers\FakultasHelper::getAll();

        return view('superadmin.pertanyaan.create', compact('kategoris', 'tags', 'daftarFakultas'));
    }

    public function pertanyaanStore(Request $request)
    {
        $statusInput = $request->input('status');
        $normalizedStatus = Pertanyaan::normalizeStatus($statusInput);
        if ($normalizedStatus !== null && in_array($normalizedStatus, [Pertanyaan::DRAFT, Pertanyaan::DISETUJUI], true)) {
            $request->merge(['status' => $normalizedStatus]);
        } else {
            // Default Super Admin: Langsung Tayang (DISETUJUI)
            $request->merge(['status' => Pertanyaan::DISETUJUI]);
        }

        $validated = $request->validate([
            'kategori_id' => 'required|exists:kategoris,id',
            'fakultas' => 'nullable|string|in:umum,11,12,13,14,15,16,17,18,19',
            'judul_pertanyaan' => 'required|string|max:1000',
            'isi_jawaban' => 'required|string',
            'status' => 'required|integer|in:0,2',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:100',
        ], [
            'kategori_id.required' => 'Kategori pertanyaan wajib dipilih.',
            'judul_pertanyaan.required' => 'Judul pertanyaan wajib diisi.',
            'isi_jawaban.required' => 'Isi jawaban wajib diisi.',
            'status.required' => 'Status pertanyaan wajib ditentukan.',
        ]);

        $validated['fakultas'] = $validated['fakultas'] ?? 'umum';

        // Cek kemiripan pertanyaan di server-side (hanya unit sendiri & umum)
        $kemiripan = $this->temukanPertanyaanMirip($validated['judul_pertanyaan'], null, 70.0, $validated['fakultas']);
        if ($kemiripan) {
            $namaFak = \App\Helpers\FakultasHelper::getNamaByKode($kemiripan['fakultas'] ?? 'umum', true);
            return back()->withInput()->withErrors([
                'judul_pertanyaan' => "Pertanyaan tidak dapat disimpan karena terdeteksi serupa ({$kemiripan['kemiripan']}%) dengan pertanyaan yang sudah ada pada Unit {$namaFak}: \"{$kemiripan['judul_pertanyaan']}\". Silakan ubah teks pertanyaan agar tidak duplikat."
            ]);
        }

        $daftarTag = $validated['tags'] ?? [];
        unset($validated['tags']);

        $validated['user_id'] = session('user.id') ?? User::where('role', 'super_admin')->value('id') ?? 1;
        if ((int) $validated['status'] === Pertanyaan::DISETUJUI) {
            $validated['disetujui_oleh'] = $validated['user_id'];
            $validated['disetujui_pada'] = now();
        }

        $pertanyaan = Pertanyaan::create($validated);

        $idTags = [];
        foreach ($daftarTag as $namaTag) {
            $namaTag = strtolower(trim($namaTag));
            if ($namaTag === '') continue;

            $tag = Tag::firstOrCreate(['nama_tag' => $namaTag]);
            $idTags[] = $tag->id;
        }

        $pertanyaan->tags()->sync(array_unique($idTags));

        $pesan = (int) $validated['status'] === Pertanyaan::DISETUJUI
            ? 'Pertanyaan baru berhasil dibuat dan langsung dipublikasikan ke halaman mahasiswa!'
            : 'Pertanyaan baru berhasil disimpan sebagai draf.';

        return redirect()->route('superadmin.pertanyaan.index')->with('sukses', $pesan);
    }

    public function pertanyaanEdit($id)
    {
        $pertanyaan = Pertanyaan::with(['tags', 'kategori'])->findOrFail($id);
        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $tags = Tag::orderBy('nama_tag')->get();
        $daftarFakultas = \App\Helpers\FakultasHelper::getAll();

        return view('superadmin.pertanyaan.edit', compact('pertanyaan', 'kategoris', 'tags', 'daftarFakultas'));
    }

    public function pertanyaanUpdate(Request $request, $id, PembaruanKebijakanService $service)
    {
        $pertanyaan = Pertanyaan::findOrFail($id);

        $statusInput = $request->input('status');
        $normalizedStatus = Pertanyaan::normalizeStatus($statusInput);
        if ($normalizedStatus !== null) {
            $request->merge(['status' => $normalizedStatus]);
        }

        $validated = $request->validate([
            'kategori_id' => 'required|exists:kategoris,id',
            'fakultas' => 'nullable|string|in:umum,11,12,13,14,15,16,17,18,19',
            'judul_pertanyaan' => 'required|string|max:1000',
            'isi_jawaban' => 'required|string',
            'status' => 'required|integer|in:0,1,2,3,4',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:100',
        ]);

        $validated['fakultas'] = $validated['fakultas'] ?? 'umum';

        // Cek kemiripan pertanyaan di server-side (hanya unit terkait & umum)
        $kemiripan = $this->temukanPertanyaanMirip($validated['judul_pertanyaan'], $pertanyaan->id, 70.0, $validated['fakultas']);
        if ($kemiripan) {
            $namaFak = \App\Helpers\FakultasHelper::getNamaByKode($kemiripan['fakultas'] ?? 'umum', true);
            return back()->withInput()->withErrors([
                'judul_pertanyaan' => "Pertanyaan tidak dapat disimpan karena terdeteksi serupa ({$kemiripan['kemiripan']}%) dengan pertanyaan yang sudah ada pada Unit {$namaFak}: \"{$kemiripan['judul_pertanyaan']}\". Silakan ubah teks pertanyaan agar tidak duplikat."
            ]);
        }

        $daftarTag = $validated['tags'] ?? [];
        unset($validated['tags']);

        $superAdminId = session('user.id') ?? auth()->id();

        DB::transaction(function () use ($pertanyaan, $validated, $daftarTag, $superAdminId, $service) {
            $locked = Pertanyaan::lockForUpdate()->findOrFail($pertanyaan->id);
            $jawabanLama = $locked->isi_jawaban;
            $statusSebelum = (int) $locked->status;

            $payload = $validated;
            $unitAlignment = $service->selaraskanPenulisDanUnit($locked, $validated['fakultas'], $superAdminId);
            if (!empty($unitAlignment)) {
                $payload = array_merge($payload, $unitAlignment);
            }

            if ((int) $validated['status'] === Pertanyaan::DISETUJUI) {
                $payload['disetujui_oleh'] = $superAdminId;
                $payload['disetujui_pada'] = now();
                if ($locked->status_pembaruan !== null) {
                    $payload = array_merge($payload, $service->resetKolomPembaruan());
                }
            }

            if ((int) $validated['status'] === Pertanyaan::DIARSIPKAN && $statusSebelum !== Pertanyaan::DIARSIPKAN) {
                $payload = array_merge($payload, [
                    'diarsipkan_oleh' => $superAdminId,
                    'diarsipkan_pada' => now(),
                ], $service->resetKolomPembaruan());
            } elseif ((int) $validated['status'] === Pertanyaan::DISETUJUI && $statusSebelum === Pertanyaan::DIARSIPKAN) {
                $payload['diarsipkan_oleh'] = null;
                $payload['diarsipkan_pada'] = null;
                $payload['alasan_arsip'] = null;
            }

            $pindahUnit = ($locked->fakultas ?? 'umum') !== $validated['fakultas'];
            $locked->update($payload);

            if ($pindahUnit) {
                $service->selesaikanNotifikasiPembaruan($locked->id, ['perlu_pembaruan', 'pembaruan_ditolak', 'pembaruan_menunggu']);
            }

            if ($jawabanLama !== $validated['isi_jawaban']) {
                RiwayatJawaban::create([
                    'pertanyaan_id' => $locked->id,
                    'jawaban_lama' => $jawabanLama,
                    'jawaban_baru' => $validated['isi_jawaban'],
                    'jalur_pembaruan' => $statusSebelum === Pertanyaan::DISETUJUI
                        ? RiwayatJawaban::JALUR_LANGSUNG_SUPERADMIN
                        : RiwayatJawaban::JALUR_REVISI_AWAL,
                    'catatan_perubahan' => $statusSebelum === Pertanyaan::DISETUJUI
                        ? 'Pembaruan langsung oleh Super Admin'
                        : null,
                    'user_id' => $superAdminId,
                    'disetujui_oleh' => (int) $validated['status'] === Pertanyaan::DISETUJUI ? $superAdminId : null,
                ]);
            }

            $service->sinkronkanTags($locked, $daftarTag);

            if ($locked->status_pembaruan === null) {
                $service->selesaikanNotifikasiPembaruan($locked->id, ['perlu_pembaruan', 'pembaruan_ditolak', 'pembaruan_menunggu']);
            }
        });

        $pertanyaan->refresh();

        return redirect()->route('superadmin.pertanyaan.index')->with('sukses', 'Pertanyaan berhasil diperbarui!');
    }

    /**
     * Jalur 1 (Jalur Cepat): Menampilkan formulir Perbarui Langsung khusus Super Admin.
     */
    public function perbaruiLangsungForm($id)
    {
        $pertanyaan = Pertanyaan::with(['tags', 'kategori', 'user'])->findOrFail($id);

        if ((int) $pertanyaan->status !== Pertanyaan::DISETUJUI) {
            return redirect()->route('superadmin.pertanyaan.index')
                ->with('error', 'Tombol "Perbarui Langsung" hanya berlaku untuk pertanyaan yang berstatus Disetujui dan sedang tayang.');
        }

        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $tags = Tag::orderBy('nama_tag')->get();
        $daftarFakultas = \App\Helpers\FakultasHelper::getAll();

        return view('superadmin.pertanyaan.perbarui-langsung', compact('pertanyaan', 'kategoris', 'tags', 'daftarFakultas'));
    }

    /**
     * Jalur 1 (Jalur Cepat): Menyimpan pembaruan mendesak oleh Super Admin.
     * Jawaban lama otomatis masuk riwayat arsip, jawaban baru langsung tayang tanpa Validator.
     */
    public function perbaruiLangsungUpdate(Request $request, $id, PembaruanKebijakanService $service)
    {
        $pertanyaan = Pertanyaan::findOrFail($id);

        if ((int) $pertanyaan->status !== Pertanyaan::DISETUJUI) {
            return redirect()->route('superadmin.pertanyaan.index')
                ->with('error', 'Hanya pertanyaan yang berstatus Disetujui yang dapat diperbarui langsung.');
        }

        $validated = $request->validate([
            'kategori_id' => 'required|exists:kategoris,id',
            'fakultas' => 'nullable|string|in:umum,11,12,13,14,15,16,17,18,19',
            'judul_pertanyaan' => 'required|string|max:1000',
            'isi_jawaban' => 'required|string',
            'catatan_perubahan' => 'nullable|string|max:1000',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:100',
        ], [
            'kategori_id.required' => 'Kategori pertanyaan wajib dipilih.',
            'judul_pertanyaan.required' => 'Judul pertanyaan wajib diisi.',
            'isi_jawaban.required' => 'Isi jawaban terbaru wajib diisi.',
        ]);

        $validated['fakultas'] = $validated['fakultas'] ?? 'umum';

        $kemiripan = $this->temukanPertanyaanMirip($validated['judul_pertanyaan'], $pertanyaan->id, 70.0, $validated['fakultas']);
        if ($kemiripan) {
            $namaFak = \App\Helpers\FakultasHelper::getNamaByKode($kemiripan['fakultas'] ?? 'umum', true);
            return back()->withInput()->withErrors([
                'judul_pertanyaan' => "Pertanyaan tidak dapat disimpan karena terdeteksi serupa ({$kemiripan['kemiripan']}%) dengan pertanyaan yang sudah ada pada Unit {$namaFak}: \"{$kemiripan['judul_pertanyaan']}\"."
            ]);
        }

        $daftarTag = $validated['tags'] ?? [];
        $catatanPerubahan = trim((string) ($validated['catatan_perubahan'] ?? ''));
        $superAdminId = session('user.id') ?? auth()->id();

        $hasil = DB::transaction(function () use ($id, $validated, $daftarTag, $catatanPerubahan, $superAdminId, $service) {
            $locked = Pertanyaan::lockForUpdate()->findOrFail($id);

            if ((int) $locked->status !== Pertanyaan::DISETUJUI) {
                return false;
            }

            $jawabanLama = $locked->isi_jawaban;

            if ($jawabanLama !== $validated['isi_jawaban']) {
                RiwayatJawaban::create([
                    'pertanyaan_id' => $locked->id,
                    'jawaban_lama' => $jawabanLama,
                    'jawaban_baru' => $validated['isi_jawaban'],
                    'jalur_pembaruan' => RiwayatJawaban::JALUR_LANGSUNG_SUPERADMIN,
                    'catatan_perubahan' => $catatanPerubahan !== ''
                        ? $catatanPerubahan
                        : 'Pembaruan langsung kebijakan mendesak oleh Super Admin',
                    'user_id' => $superAdminId,
                    'disetujui_oleh' => $superAdminId,
                ]);
            }

            $unitAlignment = $service->selaraskanPenulisDanUnit($locked, $validated['fakultas'], $superAdminId);

            $locked->update(array_merge($unitAlignment, [
                'kategori_id' => $validated['kategori_id'],
                'fakultas' => $validated['fakultas'],
                'judul_pertanyaan' => $validated['judul_pertanyaan'],
                'isi_jawaban' => $validated['isi_jawaban'],
                'status' => Pertanyaan::DISETUJUI,
                'catatan_validator' => null,
                'disetujui_oleh' => $superAdminId,
                'disetujui_pada' => now(),
            ], $service->resetKolomPembaruan()));

            $service->sinkronkanTags($locked, $daftarTag);
            $service->selesaikanNotifikasiPembaruan($locked->id, ['perlu_pembaruan', 'pembaruan_ditolak', 'pembaruan_menunggu']);

            return $locked;
        });

        if (!$hasil) {
            return redirect()->route('superadmin.pertanyaan.index')
                ->with('error', 'Status pertanyaan telah berubah dan tidak lagi berstatus Disetujui.');
        }

        return redirect()->route('pertanyaan.show', $hasil->id)
            ->with('sukses', 'Pembaruan Langsung berhasil disimpan! Jawaban lama otomatis tersimpan di riwayat arsip dan jawaban terbaru langsung tayang di halaman mahasiswa.');
    }

    /**
     * Mengarsipkan pertanyaan yang kebijakannya sudah tidak berlaku (khusus Super Admin).
     */
    public function arsipkan(Request $request, $id, PembaruanKebijakanService $service)
    {
        $validated = $request->validate([
            'alasan_arsip' => 'nullable|string|max:1000',
        ]);

        $superAdminId = session('user.id') ?? auth()->id();

        $archived = DB::transaction(function () use ($id, $validated, $superAdminId, $service) {
            $locked = Pertanyaan::lockForUpdate()->findOrFail($id);

            if ((int) $locked->status !== Pertanyaan::DISETUJUI) {
                return null;
            }

            $locked->update(array_merge([
                'status' => Pertanyaan::DIARSIPKAN,
                'diarsipkan_oleh' => $superAdminId,
                'diarsipkan_pada' => now(),
                'alasan_arsip' => trim((string) ($validated['alasan_arsip'] ?? '')) ?: null,
            ], $service->resetKolomPembaruan()));

            $service->selesaikanNotifikasiPembaruan($locked->id, ['perlu_pembaruan', 'pembaruan_ditolak', 'pembaruan_menunggu']);

            return $locked;
        });

        if (!$archived) {
            return back()->with('error', 'Hanya pertanyaan berstatus Disetujui yang dapat diarsipkan.');
        }

        return back()->with('sukses', 'Pertanyaan berhasil diarsipkan dan disembunyikan dari pencarian mahasiswa.');
    }

    /**
     * Mengaktifkan kembali pertanyaan berstatus Diarsipkan ke Disetujui (khusus Super Admin).
     */
    public function aktifkanKembali($id)
    {
        $restored = DB::transaction(function () use ($id) {
            $locked = Pertanyaan::lockForUpdate()->findOrFail($id);

            if ((int) $locked->status !== Pertanyaan::DIARSIPKAN) {
                return null;
            }

            $locked->update([
                'status' => Pertanyaan::DISETUJUI,
                'diarsipkan_oleh' => null,
                'diarsipkan_pada' => null,
                'alasan_arsip' => null,
            ]);

            return $locked;
        });

        if (!$restored) {
            return back()->with('error', 'Pertanyaan ini tidak berada dalam status Diarsipkan.');
        }

        return back()->with('sukses', 'Pertanyaan berhasil diaktifkan kembali dan tayang di halaman mahasiswa.');
    }

    /**
     * Memeriksa kemiripan pertanyaan baru dengan pertanyaan yang sudah ada
     * menggunakan algoritma Fuzzy Matching (Levenshtein Distance & Similar Text).
     */
    public function cekKemiripan(Request $request)
    {
        $inputPertanyaan = trim((string) $request->input('pertanyaan', ''));

        // Jika teks terlalu pendek, tidak perlu diperiksa
        if (mb_strlen($inputPertanyaan, 'UTF-8') < 5) {
            return response()->json(['matches' => []]);
        }

        $cleanInput = $this->normalisasiTeks($inputPertanyaan);
        if (empty($cleanInput)) {
            return response()->json(['matches' => []]);
        }

        $targetUnit = $request->input('fakultas', 'umum');

        // Ambil pertanyaan dari database hanya milik unit target dan unit Umum
        $query = Pertanyaan::with(['kategori', 'user'])
            ->select('id', 'judul_pertanyaan', 'isi_jawaban', 'kategori_id', 'user_id', 'status', 'fakultas')
            ->where(function($q) use ($targetUnit) {
                $q->where('fakultas', $targetUnit);
                if ($targetUnit !== 'umum') {
                    $q->orWhere('fakultas', 'umum')->orWhereNull('fakultas');
                }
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
                    'fakultas' => $item->fakultas ?? 'umum',
                    'nama_fakultas' => $item->nama_fakultas,
                    'pembuat' => $item->user->name ?? 'Staff Data Entry',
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
     * Hanya memeriksa pertanyaan di unit sendiri dan unit Umum.
     */
    protected function temukanPertanyaanMirip(string $judul, ?int $ignoreId = null, float $threshold = 70.0, string $targetUnit = 'umum'): ?array
    {
        $cleanInput = $this->normalisasiTeks($judul);
        if (mb_strlen($cleanInput, 'UTF-8') < 5) {
            return null;
        }

        $query = Pertanyaan::select('id', 'judul_pertanyaan', 'fakultas');
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        // Hanya bandingkan dengan unit target dan unit umum
        $query->where(function($q) use ($targetUnit) {
            $q->where('fakultas', $targetUnit);
            if ($targetUnit !== 'umum') {
                $q->orWhere('fakultas', 'umum')->orWhereNull('fakultas');
            }
        });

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

    public function pertanyaanDestroy($id)
    {
        $deleted = DB::transaction(function () use ($id) {
            $pertanyaan = Pertanyaan::lockForUpdate()->findOrFail($id);

            if (!$pertanyaan->canBeDeletedBySuperAdmin()) {
                return false;
            }

            $idTags = $pertanyaan->tags()->pluck('tags.id')->toArray();

            $pertanyaan->delete();

            foreach ($idTags as $idTag) {
                $tag = Tag::find($idTag);
                if ($tag && $tag->pertanyaans()->count() === 0) {
                    $tag->delete();
                }
            }

            return true;
        });

        if (!$deleted) {
            return redirect()->route('superadmin.pertanyaan.index')
                ->with('error', 'Pertanyaan yang sudah disetujui, menunggu validasi, atau diarsipkan tidak dapat dihapus permanen demi menjaga riwayat kebijakan. Gunakan opsi Arsipkan untuk menyembunyikannya dari mahasiswa.');
        }

        return redirect()->route('superadmin.pertanyaan.index')->with('sukses', 'Draf pertanyaan berhasil dihapus!');
    }

    // ==========================================
    // MANAJEMEN PENGGUNA
    // ==========================================
    // Menampilkan daftar pengguna
    public function index()
    {
        $users = User::all();

        return view('superadmin.users.index', compact('users'));
    }

    // Menampilkan form tambah pengguna
    public function create()
    {
        $daftarFakultas = \App\Helpers\FakultasHelper::getAll();
        return view('superadmin.users.create', compact('daftarFakultas'));
    }

    // Menyimpan pengguna baru (status Belum Aktif, tanpa password dari Super Admin)
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:data_entry,validator,super_admin',
            'unit' => 'nullable|string|in:umum,11,12,13,14,15,16,17,18,19',
        ]);

        // Super Admin selalu unit 'umum'
        if ($validated['role'] === 'super_admin') {
            $validated['unit'] = 'umum';
        } else {
            $validated['unit'] = $validated['unit'] ?? 'umum';
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => null,
            'role' => $validated['role'],
            'unit' => $validated['unit'],
            'status' => User::STATUS_BELUM_AKTIF,
        ]);

        return $this->redirectWithActivationResult(
            $user,
            "Pengguna {$user->name} berhasil ditambahkan dalam status Belum Aktif."
        );
    }

    // Membuat ulang token aktivasi & mengirim email / menampilkan one-time URL
    public function resendActivation($id)
    {
        $user = User::findOrFail($id);

        if ($user->password !== null) {
            return redirect()->route('superadmin.index')
                ->with('error', 'Akun ini sudah aktif dan memiliki password.');
        }

        if ($user->status !== User::STATUS_BELUM_AKTIF) {
            $user->status = User::STATUS_BELUM_AKTIF;
            $user->save();
        }

        return $this->redirectWithActivationResult(
            $user,
            "Link aktivasi baru untuk {$user->name} berhasil dibuat."
        );
    }

    protected function redirectWithActivationResult(User $user, string $baseSuccessMessage)
    {
        $activationService = app(ActivationLinkService::class);
        $tokenData = $activationService->generateForUser($user);
        $delivery = $activationService->deliverActivationLink(
            $user,
            $tokenData['url'],
            $tokenData['expires_at']
        );

        if ($delivery['sent']) {
            return redirect()->route('superadmin.index')
                ->with('sukses', "{$baseSuccessMessage} Link aktivasi telah dikirim ke email {$user->email} (berlaku 24 jam).");
        }

        return redirect()->route('superadmin.index')
            ->with('sukses', $baseSuccessMessage)
            ->with('one_time_activation', [
                'user_name' => $user->name,
                'user_email' => $user->email,
                'url' => $tokenData['url'],
                'expires_at' => $tokenData['expires_at']->copy()->locale('id')->isoFormat('D MMMM Y, HH:mm'),
                'reason' => $delivery['reason'],
            ]);
    }

    // Menampilkan form edit
    public function edit($id)
    {
        $user = User::findOrFail($id);
        $daftarFakultas = \App\Helpers\FakultasHelper::getAll();

        return view('superadmin.users.edit', compact('user', 'daftarFakultas'));
    }

    // Memperbarui pengguna (Super Admin tidak mengisi atau mengubah password pengguna)
    public function update(Request $request, $id, PembaruanKebijakanService $service)
    {
        $user = User::findOrFail($id);

        $allowedStatuses = $user->password === null
            ? 'belum_aktif,nonaktif'
            : 'aktif,nonaktif';

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $id,
            'role' => 'required|in:data_entry,validator,super_admin',
            'unit' => 'nullable|string|in:umum,11,12,13,14,15,16,17,18,19',
            'status' => "required|in:{$allowedStatuses}",
        ]);

        if ($validated['role'] === 'super_admin') {
            $validated['unit'] = 'umum';
        } else {
            $validated['unit'] = $validated['unit'] ?? 'umum';
        }

        $oldRole = $user->role;
        $oldUnit = $user->unit ?? 'umum';
        $unitOrRoleChanged = $oldUnit !== $validated['unit'] || $oldRole !== $validated['role'];

        DB::transaction(function () use ($user, $validated, $oldRole, $oldUnit, $unitOrRoleChanged, $service) {
            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->role = $validated['role'];
            $user->unit = $validated['unit'];
            $user->status = $validated['status'];
            $user->save();

            if ($unitOrRoleChanged && $oldRole === 'data_entry') {
                $replacementAuthor = $service->resolveAuthorForUnit($oldUnit, null, $user->id);
                if ($replacementAuthor) {
                    Pertanyaan::where('fakultas', $oldUnit)
                        ->where('user_id', $user->id)
                        ->update(['user_id' => $replacementAuthor]);
                }

                Pertanyaan::where('fakultas', $oldUnit)
                    ->where('target_data_entry_id', $user->id)
                    ->update([
                        'target_data_entry_id' => null,
                        'mode_penugasan' => Pertanyaan::MODE_ANTREAN_UNIT,
                    ]);

                Pertanyaan::where('fakultas', $oldUnit)
                    ->where('pembaruan_ditangani_oleh', $user->id)
                    ->update([
                        'pembaruan_ditangani_oleh' => null,
                        'pembaruan_diambil_pada' => null,
                    ]);
            }

            if ($unitOrRoleChanged && $oldRole === 'validator') {
                Pertanyaan::where('fakultas', $oldUnit)
                    ->where('validator_id', $user->id)
                    ->update([
                        'validator_id' => null,
                        'review_diambil_pada' => null,
                    ]);
            }

            if ($unitOrRoleChanged) {
                \App\Models\Notifikasi::where('unit', $oldUnit)
                    ->where('user_id', $user->id)
                    ->where('dibaca', false)
                    ->update(['dibaca' => true]);
            }
        });

        return redirect()->route('superadmin.index')
            ->with('sukses', 'Pengguna berhasil diperbarui!');
    }

    // Menghapus pengguna
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        $user->delete();

        return redirect()->route('superadmin.index')
            ->with('sukses', 'Pengguna berhasil dihapus!');
    }
}
