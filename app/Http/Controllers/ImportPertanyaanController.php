<?php

namespace App\Http\Controllers;

use App\Helpers\FakultasHelper;
use App\Models\ImportBatch;
use App\Models\Kategori;
use App\Models\Pertanyaan;
use App\Services\ExcelImportService;
use App\Services\PembaruanKebijakanService;
use App\Services\PertanyaanSimilarityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ImportPertanyaanController extends Controller
{
    public function index()
    {
        if (session('user.role') !== 'data_entry') {
            abort(403);
        }

        $userUnit = session('user.unit', 'umum');
        $namaUserUnit = FakultasHelper::getNamaByKode($userUnit, true);
        $kategoris = Kategori::orderBy('nama_kategori')->get();

        return view('pertanyaan.import', [
            'userUnit' => $userUnit,
            'namaUserUnit' => $namaUserUnit,
            'kategoris' => $kategoris,
            'preview' => null,
            'previewToken' => null,
        ]);
    }

    public function downloadTemplate(ExcelImportService $excelService)
    {
        if (session('user.role') !== 'data_entry') {
            abort(403);
        }

        $userUnit = session('user.unit', 'umum');
        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $xlsxPath = $excelService->buildTemplateXlsx($kategoris, $userUnit);
        $filename = 'template_import_qa_' . $userUnit . '.xlsx';

        return response()
            ->download($xlsxPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    public function preview(
        Request $request,
        ExcelImportService $excelService,
        PertanyaanSimilarityService $similarityService
    ) {
        if (session('user.role') !== 'data_entry') {
            abort(403);
        }

        $request->validate([
            'file_excel' => 'required|file|max:5120',
        ], [
            'file_excel.required' => 'Pilih file Excel (.xlsx) terlebih dahulu.',
            'file_excel.file' => 'Unggahan harus berupa berkas yang valid.',
            'file_excel.max' => 'Ukuran file Excel maksimal 5 MB.',
        ]);

        $file = $request->file('file_excel');
        if (strtolower((string) $file->getClientOriginalExtension()) !== 'xlsx') {
            return redirect()->route('pertanyaan.import.form')
                ->withErrors(['file_excel' => 'Format file harus .xlsx (Excel Workbook). Gunakan template Excel (.xlsx) yang disediakan.']);
        }

        $userId = (int) session('user.id');
        $userUnit = session('user.unit', 'umum');
        $namaUserUnit = FakultasHelper::getNamaByKode($userUnit, true);
        $kategoris = Kategori::orderBy('nama_kategori')->get();

        try {
            $parsed = $excelService->parseAndValidate($file->getRealPath(), $userUnit, $similarityService);
        } catch (Throwable $e) {
            return redirect()->route('pertanyaan.import.form')
                ->withErrors(['file_excel' => $e->getMessage()]);
        }

        if ($parsed['summary']['total'] === 0) {
            return redirect()->route('pertanyaan.import.form')
                ->withErrors(['file_excel' => 'Tidak ada baris Q&A yang terisi setelah baris header. Silakan isi data mulai baris ke-2 pada template.']);
        }

        $previewToken = (string) Str::uuid();
        $preview = [
            'user_id' => $userId,
            'unit' => $userUnit,
            'nama_file' => $file->getClientOriginalName(),
            'rows' => $parsed['rows'],
            'summary' => $parsed['summary'],
        ];

        session()->forget('excel_import_preview');
        session(["excel_import_preview.{$previewToken}" => $preview]);

        return view('pertanyaan.import', compact(
            'userUnit',
            'namaUserUnit',
            'kategoris',
            'preview',
            'previewToken'
        ));
    }

    public function confirm(
        Request $request,
        PembaruanKebijakanService $pembaruanService
    ) {
        if (session('user.role') !== 'data_entry') {
            abort(403);
        }

        $validated = $request->validate([
            'preview_token' => 'required|string',
            'selected_rows' => 'nullable|array',
            'selected_rows.*' => 'integer',
        ]);

        $userId = (int) session('user.id');
        $userUnit = session('user.unit', 'umum');
        $token = $validated['preview_token'];
        $preview = session("excel_import_preview.{$token}");

        if (
            !is_array($preview)
            || (int) ($preview['user_id'] ?? 0) !== $userId
            || ($preview['unit'] ?? null) !== $userUnit
        ) {
            return redirect()->route('pertanyaan.import.form')
                ->with('error', 'Sesi pratinjau import telah kedaluwarsa. Silakan unggah ulang file Excel Anda.');
        }

        $selectedRowNums = $request->boolean('selection_submitted')
            ? array_map('intval', $validated['selected_rows'] ?? [])
            : (isset($validated['selected_rows']) ? array_map('intval', $validated['selected_rows']) : null);

        $rowsToImport = collect($preview['rows'] ?? [])->filter(function ($row) use ($selectedRowNums) {
            if (!in_array(($row['status'] ?? ''), ['valid', 'duplikat'], true)) {
                return false;
            }
            if ($selectedRowNums !== null) {
                return in_array((int) $row['row_number'], $selectedRowNums, true);
            }
            return true;
        })->values();

        if ($rowsToImport->isEmpty()) {
            return redirect()->route('pertanyaan.import.form')
                ->with('error', 'Tidak ada baris Q&A yang dipilih untuk dikirim ke Validator.');
        }

        $createdItems = DB::transaction(function () use ($rowsToImport, $preview, $userId, $userUnit, $pembaruanService) {
            $batch = ImportBatch::create([
                'user_id' => $userId,
                'unit' => $userUnit,
                'nama_file' => (string) ($preview['nama_file'] ?? 'import.xlsx'),
                'total_baris' => 0,
            ]);

            $created = [];
            foreach ($rowsToImport as $row) {
                $judul = trim((string) ($row['pertanyaan'] ?? ''));
                $jawaban = trim((string) ($row['jawaban'] ?? ''));
                $kategoriId = $row['kategori_id'] ?? null;

                if ($judul === '' || $jawaban === '' || !$kategoriId) {
                    continue;
                }

                $pertanyaan = Pertanyaan::create([
                    'kategori_id' => (int) $kategoriId,
                    'fakultas' => $userUnit,
                    'user_id' => $userId,
                    'import_batch_id' => $batch->id,
                    'judul_pertanyaan' => $judul,
                    'isi_jawaban' => $jawaban,
                    'status' => Pertanyaan::MENUNGGU_VALIDASI,
                ]);

                $tags = $row['tags'] ?? [];
                if (is_array($tags) && !empty($tags)) {
                    $pembaruanService->sinkronkanTags($pertanyaan, $tags);
                }

                $created[] = $pertanyaan;
            }

            if (empty($created)) {
                $batch->delete();
                return ['batch' => null, 'items' => []];
            }

            $batch->update(['total_baris' => count($created)]);

            $pembaruanService->kirimNotifikasiValidatorUnit(
                $created[0],
                'import_excel',
                'Import Excel Baru Menunggu Validasi',
                "Data Entry mengirimkan " . count($created) . " Q&A baru dari file \"{$batch->nama_file}\". Anda dapat memeriksa per item atau gunakan ACC Semua.",
                route('validator.index', ['status' => 'perlu_ditinjau', 'batch_id' => $batch->id])
            );

            return ['batch' => $batch, 'items' => $created];
        });

        session()->forget("excel_import_preview.{$token}");

        $countCreated = count($createdItems['items']);
        if ($countCreated === 0) {
            return redirect()->route('pertanyaan.import.form')
                ->with('error', 'Tidak ada baris Q&A yang memenuhi syarat untuk dikirim ke Validator.');
        }

        return redirect()->route('pertanyaan.index')
            ->with('sukses', "{$countCreated} Q&A dari file \"{$preview['nama_file']}\" berhasil dikirim ke antrean pemeriksaan Validator!");
    }
}
