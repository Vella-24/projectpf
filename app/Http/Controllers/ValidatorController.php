<?php

namespace App\Http\Controllers;

use App\Models\ImportBatch;
use App\Models\Kategori;
use App\Models\Pertanyaan;
use App\Models\RiwayatJawaban;
use App\Services\PembaruanKebijakanService;
use App\Services\TiketMahasiswaNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ValidatorController extends Controller
{
    /**
     * Menu 1: "Antrean Validasi" (Tata letak 2 panel — hanya konten yang masih dalam proses).
     */
    public function index(Request $request)
    {
        $rawStatus = (string) $request->get('status', 'perlu_ditinjau');
        $status = match ($rawStatus) {
            'menunggu_data_entry', '3' => 'menunggu_data_entry',
            default => 'perlu_ditinjau',
        };

        $userUnit = session('user.unit', 'umum');
        $namaUserUnit = \App\Helpers\FakultasHelper::getNamaByKode($userUnit, true);
        $selectedBatchId = $status === 'perlu_ditinjau' && $request->filled('batch_id')
            ? (int) $request->input('batch_id')
            : null;

        $perluDitinjauScope = function ($q) {
            $q->where('status', Pertanyaan::MENUNGGU_VALIDASI)
              ->orWhere(function ($q2) {
                  $q2->where('status', Pertanyaan::DISETUJUI)
                     ->where('status_pembaruan', Pertanyaan::STATUS_PEMBARUAN_MENUNGGU);
              });
        };

        $menungguDataEntryScope = function ($q) {
            $q->where('status', Pertanyaan::DITOLAK)
              ->orWhere(function ($q2) {
                  $q2->where('status', Pertanyaan::DISETUJUI)
                     ->where('status_pembaruan', Pertanyaan::STATUS_PEMBARUAN_PERLU);
              });
        };

        $totalPerluDitinjau = Pertanyaan::where('fakultas', $userUnit)
            ->where($perluDitinjauScope)
            ->count();

        $totalMenungguDataEntry = Pertanyaan::where('fakultas', $userUnit)
            ->where($menungguDataEntryScope)
            ->count();

        $totalKontenTervalidasi = Pertanyaan::where('fakultas', $userUnit)
            ->where('status', Pertanyaan::DISETUJUI)
            ->count();

        $query = Pertanyaan::with([
            'kategori',
            'user',
            'importBatch.user',
            'tags',
            'validator',
            'disetujuiOleh',
            'riwayatJawaban.user',
            'riwayatJawaban.disetujuiOleh',
            'pembaruanDimintaOlehUser',
            'pembaruanDiperbaruiOlehUser',
            'targetDataEntry',
            'pembaruanDitanganiOlehUser',
        ])
        ->where('fakultas', $userUnit)
        ->latest('updated_at');

        if ($status === 'menunggu_data_entry') {
            $query->where($menungguDataEntryScope);
        } else {
            $query->where($perluDitinjauScope);
            if ($selectedBatchId) {
                $query->where('import_batch_id', $selectedBatchId)
                      ->where('status', Pertanyaan::MENUNGGU_VALIDASI);
            }
        }

        if ($request->filled('q')) {
            $keyword = trim($request->q);
            $query->where(function ($q) use ($keyword) {
                $q->where('judul_pertanyaan', 'like', "%{$keyword}%")
                  ->orWhere('isi_jawaban', 'like', "%{$keyword}%")
                  ->orWhere('draft_jawaban', 'like', "%{$keyword}%")
                  ->orWhereHas('user', function ($uq) use ($keyword) {
                      $uq->where('name', 'like', "%{$keyword}%");
                  })
                  ->orWhereHas('kategori', function ($kq) use ($keyword) {
                      $kq->where('nama_kategori', 'like', "%{$keyword}%");
                  });
            });
        }

        $perPage = $selectedBatchId ? 50 : 10;
        $pertanyaans = $query->paginate($perPage)->withQueryString();

        $pendingBatches = collect();
        $totalPendingImportItems = 0;
        if ($status === 'perlu_ditinjau') {
            $pendingBatches = ImportBatch::with([
                'user',
                'pertanyaans' => function ($q) use ($userUnit) {
                    $q->with(['kategori', 'validator', 'tags'])
                      ->where('fakultas', $userUnit)
                      ->where('status', Pertanyaan::MENUNGGU_VALIDASI)
                      ->orderBy('id');
                },
            ])
                ->where('unit', $userUnit)
                ->whereHas('pertanyaans', function ($q) use ($userUnit) {
                    $q->where('fakultas', $userUnit)
                      ->where('status', Pertanyaan::MENUNGGU_VALIDASI);
                })
                ->withCount([
                    'pertanyaans as pending_count' => function ($q) use ($userUnit) {
                        $q->where('fakultas', $userUnit)
                          ->where('status', Pertanyaan::MENUNGGU_VALIDASI);
                    },
                ])
                ->latest()
                ->get();

            $totalPendingImportItems = (int) $pendingBatches->sum('pending_count');
        }

        return view('validator.index', compact(
            'pertanyaans',
            'status',
            'userUnit',
            'namaUserUnit',
            'totalPerluDitinjau',
            'totalMenungguDataEntry',
            'totalKontenTervalidasi',
            'pendingBatches',
            'selectedBatchId',
            'totalPendingImportItems'
        ));
    }

    /**
     * Menu 2: "Konten Tervalidasi" (Tata letak tabel lebar monitoring konten aktif unit).
     */
    public function tervalidasi(Request $request)
    {
        $userUnit = session('user.unit', 'umum');
        $validatorId = (int) session('user.id');
        $namaUserUnit = \App\Helpers\FakultasHelper::getNamaByKode($userUnit, true);

        $query = Pertanyaan::with([
            'kategori',
            'user',
            'tags',
            'disetujuiOleh',
            'targetDataEntry',
            'pembaruanDitanganiOlehUser',
            'pembaruanDimintaOlehUser',
        ])
            ->where('fakultas', $userUnit)
            ->where('status', Pertanyaan::DISETUJUI)
            ->latest('updated_at');

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        if ($request->filled('status')) {
            if ($request->status === 'tayang') {
                $query->whereNull('status_pembaruan');
            } elseif ($request->status === 'perlu_pembaruan') {
                $query->where('status_pembaruan', Pertanyaan::STATUS_PEMBARUAN_PERLU);
            } elseif ($request->status === 'dalam_pembaruan') {
                $query->whereNotNull('status_pembaruan');
            }
        }

        if ($request->get('validated_by') === 'me') {
            $query->where('disetujui_oleh', $validatorId);
        }

        if ($request->filled('q')) {
            $keyword = trim($request->q);
            $query->where(function ($q) use ($keyword) {
                $q->where('judul_pertanyaan', 'like', "%{$keyword}%")
                  ->orWhere('isi_jawaban', 'like', "%{$keyword}%")
                  ->orWhereHas('user', function ($uq) use ($keyword) {
                      $uq->where('name', 'like', "%{$keyword}%");
                  })
                  ->orWhereHas('disetujuiOleh', function ($vq) use ($keyword) {
                      $vq->where('name', 'like', "%{$keyword}%");
                  })
                  ->orWhereHas('tags', function ($tagQuery) use ($keyword) {
                      $tagQuery->where('nama_tag', 'like', "%{$keyword}%");
                  });
            });
        }

        $pertanyaans = $query->paginate(10)->withQueryString();
        $kategoris = Kategori::orderBy('nama_kategori')->get();

        $totalTayangUnit = Pertanyaan::where('fakultas', $userUnit)
            ->where('status', Pertanyaan::DISETUJUI)
            ->count();

        $totalDalamSiklusPembaruan = Pertanyaan::where('fakultas', $userUnit)
            ->where('status', Pertanyaan::DISETUJUI)
            ->whereNotNull('status_pembaruan')
            ->count();

        $totalDivalidasiSaya = Pertanyaan::where('fakultas', $userUnit)
            ->where('status', Pertanyaan::DISETUJUI)
            ->where('disetujui_oleh', $validatorId)
            ->count();

        $totalPerluDitinjau = Pertanyaan::where('fakultas', $userUnit)
            ->where(function ($q) {
                $q->where('status', Pertanyaan::MENUNGGU_VALIDASI)
                  ->orWhere(function ($q2) {
                      $q2->where('status', Pertanyaan::DISETUJUI)
                         ->where('status_pembaruan', Pertanyaan::STATUS_PEMBARUAN_MENUNGGU);
                  });
            })
            ->count();

        return view('validator.tervalidasi', compact(
            'pertanyaans',
            'kategoris',
            'userUnit',
            'namaUserUnit',
            'totalTayangUnit',
            'totalDalamSiklusPembaruan',
            'totalDivalidasiSaya',
            'totalPerluDitinjau'
        ));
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
            'disetujuiOleh',
            'riwayatJawaban.user',
            'riwayatJawaban.disetujuiOleh',
            'pembaruanDimintaOlehUser',
            'pembaruanDiperbaruiOlehUser',
            'targetDataEntry',
            'pembaruanDitanganiOlehUser',
        ])
            ->where('fakultas', $userUnit)
            ->findOrFail($id);
        return view('validator.show', compact('pertanyaan'));
    }

    /**
     * Memperbarui status validasi (Disetujui / Ditolak) beserta catatan.
     */
    public function updateStatus(
        Request $request,
        $id,
        PembaruanKebijakanService $service,
        TiketMahasiswaNotificationService $tiketService
    )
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

        $outcome = DB::transaction(function () use ($id, $userUnit, $validatorId, $validated, $service, $tiketService) {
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
                        'disetujui_oleh' => $validatorId,
                        'disetujui_pada' => now(),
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

                    $completedTickets = $tiketService->selesaikanTiketUntukPerbaruiFaqAsal($pertanyaan->fresh());

                    return [
                        'status' => 'policy_approved',
                        'pertanyaan' => $pertanyaan,
                        'completed_tickets' => $completedTickets,
                    ];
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
            $updateNormal = [
                'status' => (int) $validated['status'],
                'catatan_validator' => $validated['catatan_validator'] ?? null,
                'validator_id' => null,
                'review_diambil_pada' => null,
            ];

            if ((int) $validated['status'] === Pertanyaan::DISETUJUI) {
                $updateNormal['disetujui_oleh'] = $validatorId;
                $updateNormal['disetujui_pada'] = now();
            }

            $pertanyaan->update($updateNormal);

            $completedTickets = collect();
            if ((int) $validated['status'] === Pertanyaan::DISETUJUI) {
                $completedTickets = $tiketService->selesaikanTiketUntukFaqBaru($pertanyaan->fresh());
            }

            return [
                'status' => 'normal_done',
                'pertanyaan' => $pertanyaan,
                'completed_tickets' => $completedTickets,
            ];
        });

        if ($outcome['status'] === 'unauthorized') {
            return back()->with('error', 'Kamu tidak memiliki akses untuk memvalidasi pertanyaan ini.');
        }

        $emailFeedback = ['sukses_suffix' => '', 'warning' => null];
        if (!empty($outcome['completed_tickets']) && $outcome['completed_tickets']->isNotEmpty()) {
            $emailResult = $tiketService->kirimEmailJawabanMahasiswa($outcome['completed_tickets']);
            $emailFeedback = $tiketService->formatFlashFeedback($emailResult);
        }

        $redirectStatus = $request->input('redirect_status', 'perlu_ditinjau');

        if ($outcome['status'] === 'policy_approved') {
            $redirect = redirect()->route('validator.index', ['status' => $redirectStatus])
                ->with('sukses', 'Pembaruan jawaban berhasil disetujui! Jawaban lama tersimpan di riwayat arsip, jawaban baru langsung tayang, dan pertanyaan kembali terkunci.' . $emailFeedback['sukses_suffix']);

            return $emailFeedback['warning'] ? $redirect->with('warning', $emailFeedback['warning']) : $redirect;
        }

        if ($outcome['status'] === 'policy_rejected') {
            return redirect()->route('validator.index', ['status' => $redirectStatus])
                ->with('sukses', 'Pembaruan jawaban ditolak dan dikembalikan ke Data Entry unit untuk diperbaiki ulang. Jawaban lama tetap tayang di halaman mahasiswa.');
        }

        $statusText = (int) $validated['status'] === Pertanyaan::DISETUJUI ? 'disetujui' : 'ditolak';
        $redirect = redirect()->route('validator.index', ['status' => $redirectStatus])
            ->with('sukses', "Pertanyaan berhasil {$statusText}!" . $emailFeedback['sukses_suffix']);

        return $emailFeedback['warning'] ? $redirect->with('warning', $emailFeedback['warning']) : $redirect;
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

        $redirectParams = [
            'status' => 'perlu_ditinjau',
            'page' => max(1, (int) $request->input('page', 1)),
            'selected' => $id,
        ];
        if ($request->filled('batch_id')) {
            $redirectParams['batch_id'] = (int) $request->input('batch_id');
        }

        return redirect()
            ->route('validator.index', $redirectParams)
            ->with('sukses', 'FAQ berhasil diambil. Silakan lakukan review.');
    }

    /**
     * Persetujuan massal ("ACC Semua" / beberapa item terpilih) oleh Validator unit terkait.
     */
    public function bulkApprove(
        Request $request,
        PembaruanKebijakanService $service,
        TiketMahasiswaNotificationService $tiketService
    )
    {
        if (session('user.role') !== 'validator') {
            abort(403);
        }

        $validated = $request->validate([
            'mode' => 'required|in:batch,all_imports,selected',
            'batch_id' => 'nullable|integer',
            'pertanyaan_ids' => 'nullable|array',
            'pertanyaan_ids.*' => 'integer',
        ]);

        $userUnit = session('user.unit', 'umum');
        $validatorId = (int) session('user.id');

        if ($validated['mode'] === 'batch') {
            if (empty($validated['batch_id'])) {
                return back()->with('error', 'Batch import tidak ditemukan.');
            }
            ImportBatch::where('unit', $userUnit)->findOrFail((int) $validated['batch_id']);
        } elseif ($validated['mode'] === 'selected' && empty($validated['pertanyaan_ids'])) {
            return back()->with('error', 'Pilih minimal satu pertanyaan untuk disetujui.');
        }

        $result = DB::transaction(function () use ($validated, $userUnit, $validatorId, $service, $tiketService) {
            $query = Pertanyaan::where('fakultas', $userUnit)
                ->where('status', Pertanyaan::MENUNGGU_VALIDASI)
                ->whereNull('status_pembaruan');

            if ($validated['mode'] === 'batch') {
                $query->where('import_batch_id', (int) $validated['batch_id']);
            } elseif ($validated['mode'] === 'all_imports') {
                $query->whereNotNull('import_batch_id');
            } else {
                $query->whereIn('id', array_map('intval', $validated['pertanyaan_ids'] ?? []));
            }

            $candidates = $query->lockForUpdate()->get();

            $eligibleIds = [];
            $skippedCount = 0;

            foreach ($candidates as $item) {
                if ($item->validator_id !== null && (int) $item->validator_id !== $validatorId) {
                    $skippedCount++;
                    continue;
                }
                $eligibleIds[] = $item->id;
            }

            $completedTickets = collect();
            if (!empty($eligibleIds)) {
                Pertanyaan::whereIn('id', $eligibleIds)->update([
                    'status' => Pertanyaan::DISETUJUI,
                    'disetujui_oleh' => $validatorId,
                    'disetujui_pada' => now(),
                    'validator_id' => null,
                    'review_diambil_pada' => null,
                    'catatan_validator' => null,
                    'updated_at' => now(),
                ]);

                $approvedFaqs = Pertanyaan::whereIn('id', $eligibleIds)->get();
                $completedTickets = $tiketService->selesaikanTiketUntukBulkFaqBaru($approvedFaqs);

                foreach ($eligibleIds as $approvedId) {
                    $service->selesaikanNotifikasiPembaruan($approvedId, ['import_excel']);
                }
            }

            return [
                'approved' => count($eligibleIds),
                'skipped' => $skippedCount,
                'completed_tickets' => $completedTickets,
            ];
        });

        if ($result['approved'] === 0) {
            return redirect()
                ->route('validator.index', ['status' => 'perlu_ditinjau'])
                ->with('error', 'Tidak ada pertanyaan yang dapat disetujui secara massal (kemungkinan sudah diproses atau sedang direview Validator lain).');
        }

        $emailFeedback = ['sukses_suffix' => '', 'warning' => null];
        if (!empty($result['completed_tickets']) && $result['completed_tickets']->isNotEmpty()) {
            $emailResult = $tiketService->kirimEmailJawabanMahasiswa($result['completed_tickets']);
            $emailFeedback = $tiketService->formatFlashFeedback($emailResult);
        }

        $msg = "{$result['approved']} pertanyaan berhasil disetujui sekaligus dan langsung tayang di halaman mahasiswa!";
        if ($result['skipped'] > 0) {
            $msg .= " ({$result['skipped']} item dilewati karena sedang direview oleh Validator lain.)";
        }
        $msg .= $emailFeedback['sukses_suffix'];

        $redirect = redirect()
            ->route('validator.index', ['status' => 'perlu_ditinjau'])
            ->with('sukses', $msg);

        return $emailFeedback['warning'] ? $redirect->with('warning', $emailFeedback['warning']) : $redirect;
    }
}