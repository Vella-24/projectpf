<?php

namespace App\Services;

use RuntimeException;

class SimplePdfService
{
    private const PAGE_WIDTH = 595.28;
    private const PAGE_HEIGHT = 841.89;
    private const MARGIN_X = 40.0;
    private const TOP_Y = 795.0;
    private const BOTTOM_Y = 48.0;

    /** @var array<int, string> */
    private array $pages = [];
    private string $currentStream = '';
    private float $cursorY = self::TOP_Y;

    /**
     * Menghasilkan dokumen PDF multi-halaman (%PDF-1.4) yang valid untuk laporan dashboard.
     */
    public function generateReportPdf(array $report): string
    {
        $this->pages = [];
        $this->startNewPage();

        $filters = $report['filters'];
        $kpis = $report['kpis'];

        // Kop Laporan
        $this->drawRect(self::MARGIN_X, $this->cursorY - 52, self::PAGE_WIDTH - 2 * self::MARGIN_X, 56, 0.455, 0.071, 0.157);
        $this->drawText(self::MARGIN_X + 14, $this->cursorY - 18, 'F2', 13, 'ASK UBAYA - LAPORAN DASHBOARD AKADEMIK KMS', [1, 1, 1]);
        $this->drawText(
            self::MARGIN_X + 14,
            $this->cursorY - 34,
            'F1',
            9,
            "Unit / Cakupan: {$filters['unit_label']}",
            [0.98, 0.89, 0.91]
        );
        $this->drawText(
            self::MARGIN_X + 14,
            $this->cursorY - 46,
            'F1',
            8.5,
            "Periode: {$filters['periode_label']}  |  Dicetak: " . now()->format('d/m/Y H:i') . " WIB  |  Peran: {$filters['role_label']}",
            [0.95, 0.82, 0.85]
        );
        $this->cursorY -= 72;

        // 1. Ringkasan KPI
        $scopeMode = $filters['scope_mode'] ?? 'semua';
        $kpiRows = [
            [
                'Sesi Unik Layanan KMS',
                number_format($kpis['total_pengunjung_unik']),
                $scopeMode === 'fakultas'
                    ? number_format($kpis['pengguna_nrp_unik']) . ' pengunjung / sesi unik'
                    : number_format($kpis['pengguna_nrp_unik']) . ' dengan NRP / ' . number_format($kpis['sesi_tanpa_nrp_unik']) . ' tanpa NRP',
            ],
            ['Total Pertanyaan Diajukan Mahasiswa', number_format($kpis['total_pertanyaan_diajukan']), "{$kpis['pertanyaan_selesai']} selesai / {$kpis['pertanyaan_menunggu']} aktif ditangani"],
            ['Tingkat Kepuasan & Kegunaan Informasi', $kpis['tingkat_kepuasan'] . '%', "{$kpis['feedback_ya']} klik Ya vs {$kpis['feedback_tidak']} klik Tidak Membantu"],
        ];
        if ($scopeMode !== 'fakultas') {
            $kpiRows[] = [
                'Fakultas / Unit Paling Aktif Bertanya',
                $kpis['fakultas_teraktif']['nama'],
                "{$kpis['fakultas_teraktif']['total_pertanyaan']} pertanyaan ({$kpis['fakultas_teraktif']['persentase']}%)",
            ];
        }

        $this->drawSectionTitle('1. RINGKASAN INDIKATOR UTAMA (KPI)');
        $this->drawTable(
            ['Indikator Utama', 'Nilai', 'Keterangan'],
            $kpiRows,
            [215, 115, 185]
        );

        // 2. Relevansi & Kepuasan per Kategori
        $this->drawSectionTitle('2. RELEVANSI & KEPUASAN PER KATEGORI');
        $katRows = [];
        foreach ($report['relevansi_kategori'] as $row) {
            $katRows[] = [
                $row['nama_kategori'],
                (string) $row['ya'],
                (string) $row['tidak'],
                (string) $row['total'],
                $row['kepuasan_pct'] . '%',
                $row['status_relevansi'],
            ];
        }
        $this->drawTable(
            ['Kategori', 'Klik Ya', 'Tidak Membantu', 'Total', 'Kepuasan', 'Evaluasi'],
            $katRows ?: [['Belum ada data feedback pada filter terpilih', '0', '0', '0', '0%', '-']],
            [175, 55, 80, 45, 65, 95]
        );

        // 3. Statistik Penggunaan, Beban Unit & Sebaran Lintas Fakultas
        $scopeMode = $filters['scope_mode'] ?? 'semua';

        if ($scopeMode === 'fakultas') {
            $this->drawSectionTitle('3. TREN AKTIVITAS LAYANAN FAKULTAS');
            $trenRows = [];
            foreach ($report['tren_harian'] ?? [] as $tr) {
                $trenRows[] = [
                    $tr['label'],
                    (string) $tr['kunjungan'],
                    (string) $tr['pertanyaan'],
                ];
            }
            $this->drawTable(
                ['Tanggal / Periode', 'Kunjungan KMS', 'Pertanyaan Masuk'],
                $trenRows ?: [['Belum ada aktivitas layanan pada periode ini', '0', '0']],
                [245, 135, 135]
            );

            $this->drawSectionTitle('4. KANAL & TINDAK LANJUT PERTANYAAN FAKULTAS');
            $analitik = $report['analitik_kanal'] ?? [];
            $kanalRows = [
                ['Kanal: Lanjutan FAQ (Tidak Membantu)', 'Dari klik Tidak Membantu pada FAQ', (string) ($analitik['lanjutan_count'] ?? 0), ($analitik['lanjutan_pct'] ?? 0) . '%'],
                ['Kanal: Ajukan Pertanyaan Baru', 'Topik baru ke unit fakultas', (string) ($analitik['ajukan_count'] ?? 0), ($analitik['ajukan_pct'] ?? 0) . '%'],
            ];
            foreach ($analitik['tindak_lanjut_rows'] ?? [] as $tl) {
                $kanalRows[] = [
                    $tl['label'],
                    $this->limitText($tl['keterangan'], 42),
                    (string) $tl['total'],
                    $tl['persentase'] . '%',
                ];
            }
            $this->drawTable(
                ['Kanal / Tindak Lanjut', 'Keterangan', 'Jumlah', 'Porsi'],
                $kanalRows,
                [175, 225, 55, 60]
            );
        } elseif ($scopeMode === 'umum') {
            $this->drawSectionTitle('3. ASAL FAKULTAS PENANYA KE UNIT UMUM (PUSAT)');
            $umumRows = [];
            foreach (array_slice($report['sebaran_umum'] ?? [], 0, 12) as $su) {
                $umumRows[] = [
                    $su['asal_nama'],
                    (string) $su['lanjutan_count'],
                    (string) $su['ajukan_count'],
                    (string) $su['selesai_count'],
                    $su['total'] . ' (' . $su['persentase'] . '%)',
                ];
            }
            $this->drawTable(
                ['Fakultas Asal Mahasiswa', 'Lanjutan FAQ', 'Ajukan Baru', 'Selesai', 'Total'],
                $umumRows ?: [['Belum ada pertanyaan masuk ke Unit Umum', '0', '0', '0', '0']],
                [215, 75, 75, 65, 85]
            );

            $this->drawSectionTitle('4. KANAL & TINDAK LANJUT PERTANYAAN UNIT UMUM');
            $analitik = $report['analitik_kanal'] ?? [];
            $kanalRows = [
                ['Kanal: Lanjutan FAQ Umum', 'Dari klik Tidak Membantu', (string) ($analitik['lanjutan_count'] ?? 0), ($analitik['lanjutan_pct'] ?? 0) . '%'],
                ['Kanal: Ajukan Baru ke Pusat', 'Topik baru ke Unit Umum', (string) ($analitik['ajukan_count'] ?? 0), ($analitik['ajukan_pct'] ?? 0) . '%'],
            ];
            foreach ($analitik['tindak_lanjut_rows'] ?? [] as $tl) {
                $kanalRows[] = [
                    $tl['label'],
                    $this->limitText($tl['keterangan'], 42),
                    (string) $tl['total'],
                    $tl['persentase'] . '%',
                ];
            }
            $this->drawTable(
                ['Kanal / Tindak Lanjut', 'Keterangan', 'Jumlah', 'Porsi'],
                $kanalRows,
                [175, 225, 55, 60]
            );
        } else {
            $this->drawSectionTitle('3. BEBAN PERTANYAAN PER UNIT (LANJUTAN VS AJUKAN BARU)');
            $unitRows = [];
            foreach ($report['ringkasan_unit_tujuan'] ?? [] as $rt) {
                $unitRows[] = [
                    $rt['unit_nama'],
                    (string) $rt['lanjutan_count'],
                    (string) $rt['ajukan_count'],
                    (string) $rt['selesai_count'],
                    (string) $rt['total'],
                ];
            }
            $this->drawTable(
                ['Unit / Fakultas Tujuan', 'Lanjutan FAQ', 'Ajukan Baru', 'Selesai', 'Total'],
                $unitRows ?: [['Belum ada pertanyaan masuk pada periode ini', '0', '0', '0', '0']],
                [235, 80, 75, 65, 60]
            );

            $this->drawSectionTitle('4. ASAL FAKULTAS PENANYA KE UNIT UMUM (PUSAT)');
            $umumRows = [];
            foreach (array_slice($report['sebaran_umum'] ?? [], 0, 12) as $su) {
                $umumRows[] = [
                    $su['asal_nama'],
                    (string) $su['lanjutan_count'],
                    (string) $su['ajukan_count'],
                    $su['total'] . ' (' . $su['persentase'] . '%)',
                ];
            }
            $this->drawTable(
                ['Fakultas Asal Mahasiswa', 'Lanjutan FAQ', 'Ajukan Baru', 'Total'],
                $umumRows ?: [['Belum ada pertanyaan masuk ke Unit Umum', '0', '0', '0']],
                [245, 85, 85, 100]
            );
        }

        // 4. Top Kata Kunci & FAQ Populer
        $this->drawSectionTitle('5. TOP KATA KUNCI PENCARIAN');
        $kwRows = [];
        foreach (array_slice($report['top_keywords'], 0, 10) as $idx => $kw) {
            $kwRows[] = [
                '#' . ($idx + 1),
                $kw['kata_kunci'],
                (string) $kw['jumlah_cari'],
            ];
        }
        $this->drawTable(
            ['No', 'Kata Kunci Dicari Mahasiswa', 'Jumlah Pencarian'],
            $kwRows ?: [['-', 'Belum ada riwayat kata kunci', '0']],
            [45, 360, 110]
        );

        $this->drawSectionTitle('6. TOP PERTANYAAN SERING DITANYAKAN / DIBUKA (FAQ POPULER)');
        $faqRows = [];
        foreach (array_slice($report['top_faqs'], 0, 10) as $faq) {
            $faqRows[] = [
                $this->limitText($faq['judul_pertanyaan'], 58),
                $faq['nama_fakultas'],
                (string) $faq['total_interaksi'],
                $faq['kepuasan_pct'] . '%',
            ];
        }
        $this->drawTable(
            ['Pertanyaan FAQ', 'Unit', 'Interaksi', 'Kepuasan'],
            $faqRows ?: [['Belum ada data FAQ populer pada periode ini', '-', '0', '-']],
            [270, 115, 65, 65]
        );

        // 5. Log & Top Penanya
        $this->drawSectionTitle('7. LOG PERTANYAAN MAHASISWA & TOP PENANYA');
        $logRows = [];
        foreach (array_slice($report['log_pertanyaan_export'], 0, 25) as $log) {
            $logRows[] = [
                $log['nrp'],
                $this->limitText($log['asal_fakultas'], 20),
                $this->limitText($log['isi_pertanyaan'], 38),
                $this->limitText($log['kanal_label'], 22),
                $log['status_label'],
            ];
        }
        $this->drawTable(
            ['NRP', 'Asal Fakultas', 'Isi Pertanyaan', 'Kanal', 'Status'],
            $logRows ?: [['-', '-', 'Belum ada riwayat pertanyaan mahasiswa', '-', '-']],
            [68, 97, 165, 105, 80]
        );

        $this->finishCurrentPage();

        return $this->buildPdfFile();
    }

    private function startNewPage(): void
    {
        if ($this->currentStream !== '') {
            $this->pages[] = $this->currentStream;
        }
        $this->currentStream = '';
        $this->cursorY = self::TOP_Y;
    }

    private function finishCurrentPage(): void
    {
        if ($this->currentStream !== '' || empty($this->pages)) {
            $this->pages[] = $this->currentStream;
            $this->currentStream = '';
        }
    }

    private function ensureSpace(float $neededHeight): void
    {
        if (($this->cursorY - $neededHeight) < self::BOTTOM_Y) {
            $this->startNewPage();
        }
    }

    private function drawSectionTitle(string $title): void
    {
        $this->ensureSpace(34);
        $this->drawText(self::MARGIN_X, $this->cursorY, 'F2', 10.5, $title, [0.455, 0.071, 0.157]);
        $this->cursorY -= 6;
        $this->currentStream .= sprintf(
            "0.88 0.80 0.82 RG 0.8 w %.2f %.2f m %.2f %.2f l S\n",
            self::MARGIN_X,
            $this->cursorY,
            self::PAGE_WIDTH - self::MARGIN_X,
            $this->cursorY
        );
        $this->cursorY -= 12;
    }

    /**
     * @param array<int, string> $headers
     * @param array<int, array<int, string>> $rows
     * @param array<int, int|float> $widths
     */
    private function drawTable(array $headers, array $rows, array $widths): void
    {
        $tableWidth = array_sum($widths);
        $rowHeight = 18.0;

        $drawHeader = function () use ($headers, $widths, $tableWidth, $rowHeight): void {
            $this->ensureSpace($rowHeight * 2);
            $yBottom = $this->cursorY - $rowHeight;
            $this->drawRect(self::MARGIN_X, $yBottom, $tableWidth, $rowHeight, 0.96, 0.93, 0.94, [0.85, 0.78, 0.80]);
            $x = self::MARGIN_X;
            foreach ($headers as $i => $h) {
                $maxChars = max(6, (int) floor(($widths[$i] - 8) / 4.8));
                $this->drawText($x + 4, $yBottom + 5.5, 'F2', 8, $this->limitText($h, $maxChars), [0.22, 0.10, 0.13]);
                $x += $widths[$i];
            }
            $this->cursorY = $yBottom;
        };

        $drawHeader();

        foreach ($rows as $rowIndex => $cols) {
            if (($this->cursorY - $rowHeight) < self::BOTTOM_Y) {
                $this->startNewPage();
                $drawHeader();
            }

            $yBottom = $this->cursorY - $rowHeight;
            $fill = ($rowIndex % 2 === 1) ? [0.985, 0.985, 0.99] : [1.0, 1.0, 1.0];
            $this->drawRect(self::MARGIN_X, $yBottom, $tableWidth, $rowHeight, $fill[0], $fill[1], $fill[2], [0.90, 0.90, 0.92]);

            $x = self::MARGIN_X;
            foreach ($cols as $i => $val) {
                $w = $widths[$i] ?? 80;
                $maxChars = max(5, (int) floor(($w - 8) / 4.4));
                $this->drawText($x + 4, $yBottom + 5.5, 'F1', 8, $this->limitText((string) $val, $maxChars), [0.15, 0.17, 0.21]);
                $x += $w;
            }
            $this->cursorY = $yBottom;
        }

        $this->cursorY -= 14;
    }

    private function drawRect(float $x, float $y, float $w, float $h, float $r, float $g, float $b, ?array $stroke = null): void
    {
        $this->currentStream .= sprintf("%.3f %.3f %.3f rg\n", $r, $g, $b);
        if ($stroke !== null) {
            $this->currentStream .= sprintf("%.3f %.3f %.3f RG 0.5 w %.2f %.2f %.2f %.2f re B\n", $stroke[0], $stroke[1], $stroke[2], $x, $y, $w, $h);
        } else {
            $this->currentStream .= sprintf("%.2f %.2f %.2f %.2f re f\n", $x, $y, $w, $h);
        }
    }

    private function drawText(float $x, float $y, string $font, float $size, string $text, array $rgb = [0.1, 0.1, 0.1]): void
    {
        $escaped = $this->escapePdfText($text);
        $this->currentStream .= sprintf(
            "BT /%s %.1f Tf %.3f %.3f %.3f rg %.2f %.2f Td (%s) Tj ET\n",
            $font,
            $size,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x,
            $y,
            $escaped
        );
    }

    private function escapePdfText(string $text): string
    {
        $normalized = str_replace(["\r", "\n", "\t", '→', '•', '·'], [' ', ' ', ' ', '->', '-', '-'], $text);
        $latin = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $normalized);
        if ($latin === false) {
            $latin = preg_replace('/[^\x20-\x7E]/', '?', $normalized) ?? '';
        }

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $latin);
    }

    private function limitText(string $text, int $max): string
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', $text));
        if (mb_strlen($clean, 'UTF-8') <= $max) {
            return $clean;
        }

        return rtrim(mb_substr($clean, 0, max(1, $max - 3), 'UTF-8')) . '...';
    }

    private function buildPdfFile(): string
    {
        $tmpBase = tempnam(sys_get_temp_dir(), 'ask_ubaya_pdf_');
        if ($tmpBase === false) {
            throw new RuntimeException('Tidak dapat membuat file sementara untuk PDF.');
        }

        $pdfPath = $tmpBase . '.pdf';
        @unlink($tmpBase);

        $objects = [];
        // 1: Catalog, 2: Pages, 3: Font Regular (Helvetica), 4: Font Bold (Helvetica-Bold)
        $pageObjectIds = [];
        $totalPages = count($this->pages);
        $nextId = 5;

        foreach ($this->pages as $pageIdx => $stream) {
            $pageNum = $pageIdx + 1;
            $footer = sprintf(
                "BT /F1 8 Tf 0.45 0.48 0.52 rg %.2f 26.00 Td (ASK UBAYA Student Knowledge Management System) Tj ET\n"
                . "BT /F1 8 Tf 0.45 0.48 0.52 rg %.2f 26.00 Td (Halaman %d dari %d) Tj ET\n",
                self::MARGIN_X,
                self::PAGE_WIDTH - 105,
                $pageNum,
                $totalPages
            );
            $fullStream = $stream . $footer;
            $contentId = $nextId++;
            $pageId = $nextId++;
            $pageObjectIds[] = $pageId;

            $objects[$contentId] = "<< /Length " . strlen($fullStream) . " >>\nstream\n" . $fullStream . "endstream";
            $objects[$pageId] = sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>",
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $contentId
            );
        }

        $kidsStr = implode(' ', array_map(fn ($id) => "{$id} 0 R", $pageObjectIds));
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[2] = "<< /Type /Pages /Kids [{$kidsStr}] /Count " . count($pageObjectIds) . " >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        file_put_contents($pdfPath, $pdf);

        return $pdfPath;
    }
}
