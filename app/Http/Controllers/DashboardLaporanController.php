<?php

namespace App\Http\Controllers;

use App\Services\DashboardLaporanService;
use App\Services\LaporanExportService;
use Illuminate\Http\Request;

class DashboardLaporanController extends Controller
{
    public function index(Request $request, DashboardLaporanService $laporanService)
    {
        $role = (string) session('user.role');
        if (!in_array($role, ['validator', 'super_admin'], true)) {
            abort(403);
        }

        $userUnit = (string) session('user.unit', 'umum');
        $report = $laporanService->buildReport(
            $role,
            $userUnit,
            $request->all(),
            true,
            max(1, $request->integer('page', 1)),
            $request->url()
        );

        if ($report['log_pertanyaan']) {
            $report['log_pertanyaan']->appends($request->query());
        }

        $isValidator = $role === 'validator';

        return view('laporan.dashboard', [
            'report' => $report,
            'layoutView' => $isValidator ? 'layouts.validator' : 'layouts.superadmin',
            'dashboardRoute' => $isValidator ? 'validator.laporan' : 'superadmin.laporan',
            'exportRoute' => $isValidator ? 'validator.laporan.export' : 'superadmin.laporan.export',
            'isValidator' => $isValidator,
            'userUnit' => $userUnit,
            'namaUserUnit' => \App\Helpers\FakultasHelper::getNamaByKode($userUnit, true),
        ]);
    }

    public function export(
        Request $request,
        DashboardLaporanService $laporanService,
        LaporanExportService $exportService
    ) {
        $role = (string) session('user.role');
        if (!in_array($role, ['validator', 'super_admin'], true)) {
            abort(403);
        }

        $userUnit = (string) session('user.unit', 'umum');
        if ($request->filled('format') && strtolower((string) $request->get('format')) !== 'pdf') {
            abort(404);
        }

        $report = $laporanService->buildReport(
            $role,
            $userUnit,
            $request->all(),
            false
        );

        $unitSlug = $report['filters']['unit'];
        $timestamp = now()->format('Ymd_His');
        $filePath = $exportService->exportPdf($report);

        return response()
            ->download($filePath, "laporan_kms_{$unitSlug}_{$timestamp}.pdf", [
                'Content-Type' => 'application/pdf',
            ])
            ->deleteFileAfterSend(true);
    }
}
