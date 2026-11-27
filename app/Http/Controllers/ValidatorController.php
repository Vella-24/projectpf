<?php

namespace App\Http\Controllers;

use App\Models\Pertanyaan;
use App\Models\RiwayatJawaban;
use App\Services\PembaruanKebijakanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ValidatorController extends Controller
{
    /**
     * Menampilkan daftar pertanyaan yang menunggu validasi.
     */
    public function index(Request $request)
    {
        $status = $request->get('status', '1');
        $userUnit = session('user.unit', 'umum');
        $namaUserUnit = \App\Helpers\FakultasHelper::getNamaByKode($userUnit, true);

        $query = Pertanyaan::with([
            'kategori',
            'user',
            'tags',
            'validator',
            'riwayatJawaban.user',
            'riwayatJawaban.disetujuiOleh',
            'pembaruanDimintaOlehUser',
            'pembaruanDiperbaruiOlehUser',
        ])
        ->where('fakultas', $userUnit)
        ->latest();

        if ($status === 'semua') {
            $query->where(function($q) {
                $q->whereIn('status', [1, 2, 3])
                  ->orWhere('status_pembaruan', Pertanyaan::STATUS_PEMBARUAN_MENUNGGU);
            });
        } elseif ($status === 'pembaruan') {
            $query->where('status_pembaruan', Pertanyaan::STATUS_PEMBARUAN_MENUNGGU);
        } elseif ($status === '1') {
            // Default tab: Menunggu Validasi (termasuk pengajuan baru & pembaruan kebijakan)
            $query->where(function($q) {
                $q->where('status', 1)
                  ->orWhere('status_pembaruan', Pertanyaan::STATUS_PEMBARUAN_MENUNGGU);
            });
        } elseif (in_array((string) $status, ['2', '3'], true)) {
            $query->where('status', (int) $status);
        } else {
            $status = '1';
            $query->where(function($q) {
                $q->where('status', 1)
                  ->orWhere('status_pembaruan', Pertanyaan::STATUS_PEMBARUAN_MENUNGGU);
            });
        }

        if ($request->filled('q')) {
            $keyword = trim($request->q);
            $query->where(function($q) use ($keyword) {
                $q->where('judul_pertanyaan', 'like', "%{$keyword}%")
                  ->orWhere('isi_jawaban', 'like', "%{$keyword}%")
                  ->orWhereHas('user', function($uq) use ($keyword) {
                      $uq->where('name', 'like', "%{$keyword}%");
                  })
                  ->orWhereHas('kategori', function($kq) use ($keyword) {
                      $kq->where('nama_kategori', 'like', "%{$keyword}%");
                  });
            });
        }

        $pertanyaans = $query->paginate(10)->withQueryString();

        return view('validator.index', compact('pertanyaans', 'status', 'userUnit', 'namaUserUnit'));
    }

    /**
     * Menampilkan detail pertanyaan untuk divalidasi.
     */
    public function show($id)
    {
        $userUnit = session('user.unit', 'umum');
        $pertanyaan = Pertanyaan::with([
            'kategori',
            'user',
            'tags',
            'riwayatJawaban.user',
            'riwayatJawaban.disetujuiOleh',
            'pembaruanDimintaOlehUser',
            'pembaruanDiperbaruiOlehUser',
        ])
            ->where('fakultas', $userUnit)
            ->findOrFail($id);
        return view('validator.show', compact('pertanyaan'));
    }

    /**
     * Memperbarui status validasi (Disetujui / Ditolak) beserta catatan.
     */
    public function updateStatus(Request $request, $id, PembaruanKebijakanService $service)
    {
        $userUnit = session('user.unit', 'umum');
        $validatorId = (int) session('user.id');

        $pertanyaanPreview = Pertanyaan::where('fakultas', $userUnit)->findOrFail($id);

        if ((int) $pertanyaanPreview->validator_id !== $validatorId) {
            return back()->with(
                'error',
                'Kamu tidak memiliki akses untuk memvalidasi pertanyaan ini.'
            );
        }

        $statusInput = $request->input('status');
        $normalizedStatus = Pertanyaan::normalizeStatus($statusInput);
        if ($normalizedStatus !== null) {
            $request->merge(['status' => $normalizedStatus]);
        }

        $isPolicyRejection = $pertanyaanPreview->is_pembaruan_menunggu_validasi
            && (int) $request->input('status') === Pertanyaan::DITOLAK;

        $validated = $request->validate([
            'status' => 'required|integer|in:2,3',
            'catatan_validator' => ($isPolicyRejection ? 'required' : 'nullable') . '|string|max:1000',
        ], [
            'catatan_validator.required' => 'Catatan penolakan wajib diisi agar Data Entry mengetahui perbaikan yang diperlukan.',
        ]);

        $outcome = DB::transaction(function () use ($id, $userUnit, $validatorId, $validated, $service) {
            $pertanyaan = Pertanyaan::where('fakultas', $userUnit)
                ->lockForUpdate()
                ->findOrFail($id);

            if ((int) $pertanyaan->validator_id !== $validatorId) {
                return ['status' => 'unauthorized', 'pertanyaan' => $pertanyaan];
            }

            if ($pertanyaan->is_pembaruan_menunggu_validasi) {
                $isApproved = (int) $validated['status'] === Pertanyaan::DISETUJUI;

                if ($isApproved) {
                    $penyusunId = $pertanyaan->pembaruan_diperbarui_oleh ?? $pertanyaan->user_id ?? $validatorId;

                    RiwayatJawaban::create([
                        'pertanyaan_id' => $pertanyaan->id,
                        'jawaban_lama' => $pertanyaan->isi_jawaban,
                        'jawaban_baru' => $pertanyaan->draft_jawaban,
                        'jalur_pembaruan' => RiwayatJawaban::JALUR_TERSTRUKTUR_UNIT,
                        'catatan_perubahan' => $pertanyaan->catatan_pembaruan,
                        'user_id' => $penyusunId,
                        'disetujui_oleh' => $validatorId,
                    ]);

                    $draftTags = $pertanyaan->draft_tags;
                    $pertanyaan->update(array_merge([
                        'isi_jawaban' => $pertanyaan->draft_jawaban,
                        'catatan_validator' => $validated['catatan_validator'] ?? null,
                    ], $service->resetKolomPembaruan()));

                    if (is_array($draftTags)) {
                        $service->sinkronkanTags($pertanyaan, $draftTags);
                    }

                    $service->selesaikanNotifikasiPembaruan($pertanyaan->id, ['pembaruan_menunggu']);

                    $penyusunUser = \App\Models\User::find($penyusunId);
                    $recipients = ($penyusunUser && $penyusunUser->role === 'data_entry' && $penyusunUser->status === \App\Models\User::STATUS_AKTIF && ($penyusunUser->unit ?? 'umum') === $userUnit)
                        ? collect([$penyusunUser])
                        : \App\Models\User::where('role', 'data_entry')
                            ->where('status', \App\Models\User::STATUS_AKTIF)
                            ->where('unit', $userUnit)
                            ->get();

                    $service->kirimNotifikasiDataEntry(
                        $pertanyaan,
                        $recipients,
                        'pembaruan_disetujui',
                        'Pembaruan Jawaban Disetujui',
                        "Pembaruan jawaban untuk \"{$pertanyaan->judul_pertanyaan}\" telah disetujui Validator dan langsung tayang menggantikan jawaban lama.",
                        route('pertanyaan.show', $pertanyaan->id)
                    );

                    return ['status' => 'policy_approved', 'pertanyaan' => $pertanyaan];
                }

                // Ditolak: jawaban lama tetap tayang, draft dipertahankan untuk diperbaiki ulang
                $catatan = $validated['catatan_validator'];
                $routing = $service->tentukanPenerimaPenolakan($pertanyaan);

                $pertanyaan->update([
                    'status_pembaruan' => Pertanyaan::STATUS_PEMBARUAN_PERLU,
                    'mode_penugasan' => $routing['mode'],
                    'target_data_entry_id' => $routing['target_user_id'],
                    'pembaruan_ditangani_oleh' => $routing['handler_user_id'],
                    'pembaruan_diambil_pada' => $routing['handler_user_id'] ? now() : null,
                    'catatan_validator' => $catatan,
                    'validator_id' => null,
                    'review_diambil_pada' => null,
                ]);

                $service->selesaikanNotifikasiPembaruan($pertanyaan->id, ['pembaruan_menunggu']);

                $linkTujuan = $routing['mode'] === Pertanyaan::MODE_PERSONAL
                    ? route('pertanyaan.edit', $pertanyaan->id)
                    : route('pertanyaan.index', ['status' => 'perlu_pembaruan']);

                $service->kirimNotifikasiDataEntry(
                    $pertanyaan,
                    $routing['recipients'],
                    'pembaruan_ditolak',
                    'Pembaruan Jawaban Perlu Perbaikan',
                    "Pembaruan jawaban untuk \"{$pertanyaan->judul_pertanyaan}\" ditolak Validator dan perlu diperbaiki ulang. Catatan: {$catatan}",
                    $linkTujuan
                );

                return ['status' => 'policy_rejected', 'pertanyaan' => $pertanyaan];
            }

            // Validasi Pengajuan Awal / Revisi Pra-Publikasi
            $pertanyaan->update([
                'status' => (int) $validated['status'],
                'catatan_validator' => $validated['catatan_validator'] ?? null,
                'validator_id' => null,
                'review_diambil_pada' => null,
            ]);

            if ((int) $validated['status'] === Pertanyaan::DISETUJUI) {
                \App\Models\PertanyaanLanjutan::where('faq_baru_id', $pertanyaan->id)
                    ->where('status', 1)
                    ->update(['status' => 2]);
            }

            return ['status' => 'normal_done', 'pertanyaan' => $pertanyaan];
        });

        if ($outcome['status'] === 'unauthorized') {
            return back()->with('error', 'Kamu tidak memiliki akses untuk memvalidasi pertanyaan ini.');
        }

        if ($outcome['status'] === 'policy_approved') {
            try {
                $outcome['pertanyaan']->searchable();
            } catch (\Throwable $e) {
            }

            $redirectStatus = $request->input('redirect_status', '1');
            return redirect()->route('validator.index', ['status' => $redirectStatus])
                ->with('sukses', 'Pembaruan jawaban berhasil disetujui! Jawaban lama tersimpan di riwayat arsip, jawaban baru langsung tayang, dan pertanyaan kembali terkunci.');
        }

        if ($outcome['status'] === 'policy_rejected') {
            $redirectStatus = $request->input('redirect_status', '1');
            return redirect()->route('validator.index', ['status' => $redirectStatus])
                ->with('sukses', 'Pembaruan jawaban ditolak dan dikembalikan ke Data Entry unit untuk diperbaiki ulang. Jawaban lama tetap tayang di halaman mahasiswa.');
        }

        if ((int) $validated['status'] === Pertanyaan::DISETUJUI) {
            try {
                $outcome['pertanyaan']->searchable();
            } catch (\Throwable $e) {
            }
        }

        $statusText = (int) $validated['status'] === Pertanyaan::DISETUJUI ? 'disetujui' : 'ditolak';
        $redirectStatus = $request->input('redirect_status', '1');
        return redirect()->route('validator.index', ['status' => $redirectStatus])->with('sukses', "Pertanyaan berhasil {$statusText}!");
    }

    public function ambilReview(Request $request, $id)
    {
        if (session('user.role') !== 'validator') {
            abort(403);
        }

        $userId = session('user.id');

        $hasil = DB::transaction(function () use ($id, $userId) {
            $userUnit = session('user.unit', 'umum');

            $pertanyaan = Pertanyaan::where('id', $id)
                ->where('fakultas', $userUnit)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pertanyaan->status !== Pertanyaan::MENUNGGU_VALIDASI && $pertanyaan->status_pembaruan !== Pertanyaan::STATUS_PEMBARUAN_MENUNGGU) {
                return 'selesai';
            }

            // Sudah diambil Validator lain
            if (
                $pertanyaan->validator_id !== null &&
                (int) $pertanyaan->validator_id !== (int) $userId
            ) {
                return 'diambil_orang_lain';
            }

            // Belum diambil siapa pun
            if ($pertanyaan->validator_id === null) {
                $pertanyaan->update([
                    'validator_id' => $userId,
                    'review_diambil_pada' => now(),
                ]);
            }

            return 'berhasil';
        });

        if ($hasil !== 'berhasil') {
            return back()->with(
                'error',
                $hasil === 'selesai'
                    ? 'FAQ ini sudah selesai divalidasi.'
                    : 'FAQ sedang direview oleh Validator lain.'
            );
        }

        return redirect()
            ->route('validator.index', [
                'status' => '1',
                'page' => max(1, (int) $request->input('page', 1)),
                'selected' => $id,
            ])
            ->with('sukses', 'FAQ berhasil diambil. Silakan lakukan review.');
    }
}