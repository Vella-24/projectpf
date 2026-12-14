<?php

namespace App\Services;

class LaporanExportService
{
    public function __construct(
        private readonly SimplePdfService $pdfService = new SimplePdfService()
    ) {
    }

    /**
     * Mengekspor laporan dashboard terstruktur ke file PDF (.pdf).
     */
    public function exportPdf(array $report): string
    {
        return $this->pdfService->generateReportPdf($report);
    }
}
