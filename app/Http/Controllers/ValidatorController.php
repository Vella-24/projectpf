<?php

namespace App\Http\Controllers;

use App\Models\Pertanyaan;
use App\Models\RiwayatJawaban;
use App\Models\Notifikasi;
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
            'validator',
            'riwayatJawaban.user',
            'pembaruanDimintaOlehUser',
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
        $pertanyaan = Pertanyaan::with(['kategori', 'user', 'tags', 'riwayatJawaban.user'])
            ->where('fakultas', $userUnit)
            ->findOrFail($id);
        return view('validator.show', compact('pertanyaan'));
    }

    /**
     * Memperbarui status validasi (Disetujui / Ditolak) beserta catatan.
     */
    public function updateStatus(Request $request, $id)
    {
        $userUnit = session('user.unit', 'umum');
        $pertanyaan = Pertanyaan::where('fakultas', $userUnit)->findOrFail($id);

        // Pastikan hanya Validator yang mengambil pertanyaan
        // yang boleh memberikan keputusan
        if ($pertanyaan->validator_id != session('user.id')) {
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

        $validated = $request->validate([
            'status' => 'required|integer|in:2,3',
            'catatan_validator' => 'nullable|string|max:1000',
        ]);

        // PEMERIKSAAN PEMBARUAN JAWABAN KEBIJAKAN BARU
        if ($pertanyaan->is_pembaruan_menunggu_validasi) {
            $isApproved = (int) $validated['status'] === Pertanyaan::DISETUJUI;

            if ($isApproved) {
                // Simpan jawaban lama ke riwayat arsip
                RiwayatJawaban::create([
                    'pertanyaan_id' => $pertanyaan->id,
                    'jawaban_lama' => $pertanyaan->isi_jawaban,
                    'jawaban_baru' => $pertanyaan->draft_jawaban,
                    'user_id' => $pertanyaan->user_id ?? session('user.id'),
                ]);

                // Update jawaban tayang dengan jawaban baru yang disetujui, lalu kunci kembali
                $pertanyaan->update([
                    'isi_jawaban' => $pertanyaan->draft_jawaban,
                    'draft_jawaban' => null,
                    'status_pembaruan' => null,
                    'catatan_pembaruan' => null,
                    'catatan_validator' => $validated['catatan_validator'] ?? null,
                ]);

                try {
                    $pertanyaan->searchable();
                } catch (\Throwable $e) {}

                // Notifikasi persetujuan pembaruan KHUSUS untuk Data Entry yang menginput/mengajukan pertanyaan ini
                $targetUserId = $pertanyaan->user_id;
                if (!$targetUserId) {
                    $targetUserId = \App\Models\User::where('unit', $pertanyaan->fakultas)
                        ->where('role', 'data_entry')
                        ->value('id');
                }

                if ($targetUserId) {
                    Notifikasi::create([
                        'user_id' => $targetUserId,
                        'role' => null, // Khusus untuk Data Entry pembuat/penginput
                        'pertanyaan_id' => $pertanyaan->id,
                        'tipe' => 'pembaruan_disetujui',
                        'judul' => 'Pembaruan Jawaban Disetujui',
                        'pesan' => "Pembaruan jawaban untuk \"{$pertanyaan->judul_pertanyaan}\" telah disetujui oleh Validator dan langsung tayang menggantikan jawaban lama.",
                        'link' => route('pertanyaan.show', $pertanyaan->id),
                    ]);
                } else {
                    Notifikasi::create([
                        'user_id' => null,
                        'role' => 'data_entry',
                        'pertanyaan_id' => $pertanyaan->id,
                        'tipe' => 'pembaruan_disetujui',
                        'judul' => 'Pembaruan Jawaban Disetujui',
                        'pesan' => "Pembaruan jawaban untuk \"{$pertanyaan->judul_pertanyaan}\" telah disetujui oleh Validator dan langsung tayang menggantikan jawaban lama.",
                        'link' => route('pertanyaan.show', $pertanyaan->id),
                    ]);
                }

                $redirectStatus = $request->input('redirect_status', '1');
                return redirect()->route('validator.index', ['status' => $redirectStatus])
                    ->with('sukses', 'Pembaruan jawaban berhasil disetujui! Jawaban baru langsung tayang di halaman mahasiswa dan pertanyaan kembali terkunci.');
            } else {
                // Ditolak: jawaban lama tetap tayang di halaman mahasiswa, Data Entry diminta memperbaiki ulang
                $catatan = $validated['catatan_validator'] ?? 'Mohon perbaiki ulang sesuai arahan validator.';
                $pertanyaan->update([
                    'status_pembaruan' => Pertanyaan::STATUS_PEMBARUAN_PERLU,
                    'catatan_pembaruan' => $catatan,
                    'catatan_validator' => $catatan,
                ]);

                // Notifikasi penolakan pembaruan KHUSUS untuk Data Entry yang menginput pertanyaan ini
                $targetUserId = $pertanyaan->user_id;
                if (!$targetUserId) {
                    $targetUserId = \App\Models\User::where('unit', $pertanyaan->fakultas)
                        ->where('role', 'data_entry')
                        ->value('id');
                }

                if ($targetUserId) {
                    Notifikasi::create([
                        'user_id' => $targetUserId,
                        'role' => null, // Khusus untuk Data Entry pembuat/penginput
                        'pertanyaan_id' => $pertanyaan->id,
                        'tipe' => 'pembaruan_ditolak',
                        'judul' => 'Pembaruan Jawaban Perlu Perbaikan',
                        'pesan' => "Pembaruan jawaban untuk \"{$pertanyaan->judul_pertanyaan}\" ditolak dan memerlukan perbaikan ulang. Catatan: {$catatan}",
                        'link' => route('pertanyaan.edit', $pertanyaan->id),
                    ]);
                } else {
                    Notifikasi::create([
                        'user_id' => null,
                        'role' => 'data_entry',
                        'pertanyaan_id' => $pertanyaan->id,
                        'tipe' => 'pembaruan_ditolak',
                        'judul' => 'Pembaruan Jawaban Perlu Perbaikan',
                        'pesan' => "Pembaruan jawaban untuk \"{$pertanyaan->judul_pertanyaan}\" ditolak dan memerlukan perbaikan ulang. Catatan: {$catatan}",
                        'link' => route('pertanyaan.edit', $pertanyaan->id),
                    ]);
                }

                $redirectStatus = $request->input('redirect_status', '1');
                return redirect()->route('validator.index', ['status' => $redirectStatus])
                    ->with('sukses', 'Pembaruan jawaban ditolak untuk diperbaiki ulang oleh Data Entry. Jawaban lama tetap aktif tayang di halaman mahasiswa.');
            }
        }

        $pertanyaan->update([
            'status' => (int) $validated['status'],
            'catatan_validator' => $validated['catatan_validator'] ?? null,
        ]);

        // Jika FAQ berasal dari pertanyaan lanjutan mahasiswa
        if ((int) $validated['status'] === Pertanyaan::DISETUJUI) {
            \App\Models\PertanyaanLanjutan::where(
                'faq_baru_id',
                $pertanyaan->id
            )->where('status', 1)
            ->update([
                'status' => 2
            ]);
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