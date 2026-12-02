<?php

namespace App\Services;

use App\Helpers\FakultasHelper;
use App\Models\Kategori;
use Illuminate\Support\Collection;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class ExcelImportService
{
    /**
     * Membuat file template Excel (.xlsx) dinamis dengan kolom Kategori, Pertanyaan, Jawaban,
     * dropdown kategori valid, dan sheet petunjuk pengisian.
     *
     * @param Collection<int, Kategori>|array<int, Kategori> $categories
     */
    public function buildTemplateXlsx(Collection|array $categories, string $unitCode): string
    {
        $categoryNames = collect($categories)
            ->pluck('nama_kategori')
            ->filter(fn ($name) => trim((string) $name) !== '')
            ->values()
            ->all();

        $unitName = FakultasHelper::getNamaByKode($unitCode, true);
        $sampleCategory = $categoryNames[0] ?? 'Layanan Akademik & KRS';

        // Sheet 1: Template_Import_QA (hanya 3 kolom: Kategori, Pertanyaan, Jawaban)
        $sheet1Rows = [
            1 => [
                ['col' => 0, 'val' => 'Kategori', 'style' => 1],
                ['col' => 1, 'val' => 'Pertanyaan', 'style' => 1],
                ['col' => 2, 'val' => 'Jawaban', 'style' => 1],
                ['col' => 3, 'val' => 'Kata Kunci (Tag)', 'style' => 1],
            ],
        ];

        // Sheet 2: Petunjuk_dan_Kategori
        $sheet2Rows = [
            1 => [
                ['col' => 0, 'val' => 'PETUNJUK PENGISIAN IMPORT MASSAL Q&A ASK UBAYA', 'style' => 1],
                ['col' => 1, 'val' => '', 'style' => 1],
                ['col' => 2, 'val' => '', 'style' => 1],
                ['col' => 3, 'val' => '', 'style' => 1],
            ],
            2 => [
                ['col' => 0, 'val' => "Unit Akun Anda: {$unitName}", 'style' => 2],
                ['col' => 1, 'val' => 'Isi data Q&A pada sheet pertama (Template_Import_QA) mulai baris ke-2.', 'style' => 3],
                ['col' => 2, 'val' => 'Seluruh Q&A yang diunggah otomatis terikat ke unit akun Anda (tidak perlu kolom unit).', 'style' => 3],
                ['col' => 3, 'val' => 'Kolom Kata Kunci (Tag) opsional; pisahkan dengan koma (misal: krs, perwalian, akademik).', 'style' => 3],
            ],
            3 => [
                ['col' => 0, 'val' => 'Pastikan nama Kategori sama persis dengan daftar di bawah. Baris kosong/invalid akan ditolak, sedangkan baris yang mirip akan diberi peringatan duplikat saat pratinjau namun tetap dapat dikirim.', 'style' => 3],
            ],
            5 => [
                ['col' => 0, 'val' => 'Pilihan Kategori Valid', 'style' => 2],
                ['col' => 1, 'val' => 'Contoh Pertanyaan', 'style' => 2],
                ['col' => 2, 'val' => 'Contoh Jawaban', 'style' => 2],
                ['col' => 3, 'val' => 'Contoh Kata Kunci (Tag)', 'style' => 2],
            ],
        ];

        $maxRefRows = max(count($categoryNames), 1);
        for ($i = 0; $i < $maxRefRows; $i++) {
            $rowNum = 6 + $i;
            $cells = [];
            if (isset($categoryNames[$i])) {
                $cells[] = ['col' => 0, 'val' => $categoryNames[$i], 'style' => 3];
            }
            if ($i === 0) {
                $cells[] = ['col' => 1, 'val' => 'Bagaimana prosedur mengurus KRS terlambat?', 'style' => 3];
                $cells[] = ['col' => 2, 'val' => "Mahasiswa dapat menghubungi dosen wali untuk persetujuan KRS susulan (Contoh Kategori: {$sampleCategory}).", 'style' => 3];
                $cells[] = ['col' => 3, 'val' => 'krs, perwalian, susulan', 'style' => 3];
            }
            if (!empty($cells)) {
                $sheet2Rows[$rowNum] = $cells;
            }
        }

        $dataValidations = [];
        if (count($categoryNames) > 0) {
            $lastCatRow = 5 + count($categoryNames);
            $dataValidations[] = [
                'sqref' => 'A2:A500',
                'formula' => "Petunjuk_dan_Kategori!\$A\$6:\$A\${$lastCatRow}",
            ];
        }

        return $this->writeWorkbookXlsx([
            [
                'name' => 'Template_Import_QA',
                'cols' => [28, 48, 62, 34],
                'rows' => $sheet1Rows,
                'validations' => $dataValidations,
            ],
            [
                'name' => 'Petunjuk_dan_Kategori',
                'cols' => [34, 40, 56, 32],
                'rows' => $sheet2Rows,
                'validations' => [],
            ],
        ]);
    }

    /**
     * Membuat file .xlsx sederhana dari baris-baris array (berguna untuk export atau fixture test).
     *
     * @param array<int, array<int, string|null>> $rows
     */
    public function createSimpleXlsx(array $rows, string $sheetName = 'Sheet1'): string
    {
        $formattedRows = [];
        $rowNumber = 1;
        foreach ($rows as $row) {
            $cells = [];
            foreach (array_values($row) as $colIndex => $val) {
                $cells[] = [
                    'col' => $colIndex,
                    'val' => (string) ($val ?? ''),
                    'style' => $rowNumber === 1 ? 1 : 0,
                ];
            }
            $formattedRows[$rowNumber] = $cells;
            $rowNumber++;
        }

        return $this->writeWorkbookXlsx([
            [
                'name' => $sheetName,
                'cols' => [30, 48, 62, 34],
                'rows' => $formattedRows,
                'validations' => [],
            ],
        ]);
    }

    /**
     * Membaca dan memvalidasi file .xlsx untuk preview import Q&A oleh Data Entry.
     *
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     summary: array{total: int, valid: int, invalid: int, duplikat: int}
     * }
     */
    public function parseAndValidate(
        string $filePath,
        string $userUnit,
        PertanyaanSimilarityService $similarityService
    ): array {
        $rawRows = $this->readRowsFromXlsx($filePath);
        if (empty($rawRows)) {
            throw new RuntimeException('File Excel kosong atau tidak memiliki data pada sheet pertama.');
        }

        $categories = Kategori::orderBy('nama_kategori')->get();
        $categoryByNormalized = [];
        foreach ($categories as $cat) {
            $categoryByNormalized[$this->normalizeText($cat->nama_kategori)] = $cat;
        }

        $userUnitName = FakultasHelper::getNamaByKode($userUnit, true);

        // Deteksi apakah baris 1 merupakan header kolom
        $firstRowValues = $rawRows[0]['cells'] ?? [];
        $colMap = $this->detectColumnMap($firstRowValues);
        $dataRows = $colMap['has_header'] ? array_slice($rawRows, 1) : $rawRows;

        $parsedRows = [];
        $seenInFile = [];
        $summary = [
            'total' => 0,
            'valid' => 0,
            'invalid' => 0,
            'duplikat' => 0,
        ];

        foreach ($dataRows as $rowEntry) {
            $rowNum = $rowEntry['row_number'];
            $cells = $rowEntry['cells'];

            $rawKategori = trim((string) ($cells[$colMap['kategori']] ?? ''));
            $rawPertanyaan = trim((string) ($cells[$colMap['pertanyaan']] ?? ''));
            $rawJawaban = trim((string) ($cells[$colMap['jawaban']] ?? ''));
            $rawTags = trim((string) ($cells[$colMap['tags']] ?? ''));

            // Lewati baris kosong total
            if ($rawKategori === '' && $rawPertanyaan === '' && $rawJawaban === '' && $rawTags === '') {
                continue;
            }

            $errors = [];

            // 1. Validasi Kategori
            $matchedCategory = $rawKategori !== ''
                ? ($categoryByNormalized[$this->normalizeText($rawKategori)] ?? null)
                : null;
            if ($rawKategori === '') {
                $errors[] = 'Kolom Kategori kosong.';
            } elseif (!$matchedCategory) {
                $errors[] = "Kategori \"{$rawKategori}\" tidak ditemukan di daftar kategori sistem.";
            }

            // 2. Validasi Pertanyaan & Jawaban
            if ($rawPertanyaan === '') {
                $errors[] = 'Kolom Pertanyaan tidak boleh kosong.';
            }
            if ($rawJawaban === '') {
                $errors[] = 'Kolom Jawaban tidak boleh kosong.';
            }

            $status = 'valid';
            $duplicateDetail = null;

            // 3. Cek Duplikat intra-file dan terhadap database jika pertanyaan terisi
            if ($rawPertanyaan !== '') {
                $intraDuplicate = $this->findDuplicateInList($rawPertanyaan, $seenInFile);
                if ($intraDuplicate !== null) {
                    $status = 'duplikat';
                    $duplicateDetail = "Terdeteksi duplikat ({$intraDuplicate['score']}%) dengan baris #{$intraDuplicate['row']} di file Excel ini.";
                } else {
                    $dbMatch = $similarityService->findSimilar($rawPertanyaan, $userUnit, null, 70.0);
                    if ($dbMatch !== null) {
                        $status = 'duplikat';
                        $duplicateDetail = "Terdeteksi mirip ({$dbMatch['kemiripan']}%) dengan Q&A yang sudah ada: \"{$dbMatch['judul_pertanyaan']}\".";
                    }
                }
            }

            if (!empty($errors)) {
                $status = 'invalid';
            }

            if ($rawPertanyaan !== '' && in_array($status, ['valid', 'duplikat'], true)) {
                $seenInFile[] = [
                    'row' => $rowNum,
                    'judul' => $rawPertanyaan,
                ];
            }

            $summary['total']++;
            $summary[$status]++;

            $parsedRows[] = [
                'row_number' => $rowNum,
                'kategori_input' => $rawKategori,
                'kategori_id' => $matchedCategory?->id,
                'kategori_nama' => $matchedCategory?->nama_kategori ?? ($rawKategori ?: '-'),
                'unit_kode' => $userUnit,
                'unit_nama' => $userUnitName,
                'pertanyaan' => $rawPertanyaan,
                'jawaban' => $rawJawaban,
                'tags_input' => $rawTags,
                'tags' => $this->parseTagsInput($rawTags),
                'status' => $status,
                'errors' => $errors,
                'duplicate_detail' => $duplicateDetail,
            ];
        }

        return [
            'rows' => $parsedRows,
            'summary' => $summary,
        ];
    }

    /**
     * Membaca worksheet pertama dari file .xlsx dan mengembalikan baris berindeks kolom.
     *
     * @return array<int, array{row_number: int, cells: array<int, string>}>
     */
    public function readRowsFromXlsx(string $filePath): array
    {
        if (!is_file($filePath)) {
            throw new RuntimeException('File Excel tidak ditemukan.');
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('File tidak dapat dibuka sebagai dokumen .xlsx yang valid.');
        }

        try {
            $sharedStrings = $this->extractSharedStrings($zip);
            $sheetPath = $this->resolveFirstWorksheetPath($zip);
            $sheetXmlString = $zip->getFromName($sheetPath);
            if ($sheetXmlString === false) {
                throw new RuntimeException('Worksheet utama pada file Excel tidak ditemukan.');
            }

            $prevErrors = libxml_use_internal_errors(true);
            $sheetXml = simplexml_load_string($sheetXmlString);
            libxml_clear_errors();
            libxml_use_internal_errors($prevErrors);

            if (!$sheetXml instanceof SimpleXMLElement) {
                throw new RuntimeException('Struktur XML pada file Excel tidak valid.');
            }

            $rows = [];
            if (!isset($sheetXml->sheetData->row)) {
                return [];
            }

            foreach ($sheetXml->sheetData->row as $rowNode) {
                $rowNumAttr = (int) ($rowNode['r'] ?? 0);
                $rowCells = [];
                $sequentialIndex = 0;

                foreach ($rowNode->c as $cellNode) {
                    $cellRef = (string) ($cellNode['r'] ?? '');
                    $colIndex = $cellRef !== ''
                        ? $this->columnLettersToIndex($cellRef)
                        : $sequentialIndex;
                    $sequentialIndex = $colIndex + 1;

                    $rowCells[$colIndex] = trim($this->extractCellValue($cellNode, $sharedStrings));
                }

                $rows[] = [
                    'row_number' => $rowNumAttr > 0 ? $rowNumAttr : (count($rows) + 1),
                    'cells' => $rowCells,
                ];
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private function extractSharedStrings(ZipArchive $zip): array
    {
        $xmlString = $zip->getFromName('xl/sharedStrings.xml');
        if ($xmlString === false) {
            return [];
        }

        $prevErrors = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlString);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        if (!$xml instanceof SimpleXMLElement) {
            return [];
        }

        $strings = [];
        foreach ($xml->si as $si) {
            if (isset($si->r)) {
                $combined = '';
                foreach ($si->r as $run) {
                    $combined .= (string) ($run->t ?? '');
                }
                $strings[] = $combined;
            } else {
                $strings[] = (string) ($si->t ?? '');
            }
        }

        return $strings;
    }

    private function resolveFirstWorksheetPath(ZipArchive $zip): string
    {
        $workbookString = $zip->getFromName('xl/workbook.xml');
        $relsString = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbookString !== false && $relsString !== false) {
            $prevErrors = libxml_use_internal_errors(true);
            $wb = simplexml_load_string($workbookString);
            $rels = simplexml_load_string($relsString);
            libxml_clear_errors();
            libxml_use_internal_errors($prevErrors);

            if ($wb instanceof SimpleXMLElement && $rels instanceof SimpleXMLElement) {
                $wb->registerXPathNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $firstSheet = $wb->sheets->sheet[0] ?? null;
                if ($firstSheet) {
                    $rAttrs = $firstSheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                    $rid = (string) ($rAttrs['id'] ?? '');
                    foreach ($rels->Relationship as $rel) {
                        if ((string) $rel['Id'] === $rid) {
                            $target = ltrim((string) $rel['Target'], '/');
                            return str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                        }
                    }
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private function extractCellValue(SimpleXMLElement $cellNode, array $sharedStrings): string
    {
        $type = (string) ($cellNode['t'] ?? '');

        if ($type === 's') {
            $idx = (int) ($cellNode->v ?? 0);
            return (string) ($sharedStrings[$idx] ?? '');
        }

        if ($type === 'inlineStr') {
            if (isset($cellNode->is->r)) {
                $combined = '';
                foreach ($cellNode->is->r as $run) {
                    $combined .= (string) ($run->t ?? '');
                }
                return $combined;
            }
            return (string) ($cellNode->is->t ?? '');
        }

        if ($type === 'b') {
            return ((string) ($cellNode->v ?? '0')) === '1' ? 'TRUE' : 'FALSE';
        }

        return (string) ($cellNode->v ?? '');
    }

    private function columnLettersToIndex(string $cellRef): int
    {
        if (!preg_match('/^([A-Z]+)/i', $cellRef, $matches)) {
            return 0;
        }

        $letters = strtoupper($matches[1]);
        $index = 0;
        $length = strlen($letters);
        for ($i = 0; $i < $length; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    private function indexToColumnLetters(int $index): string
    {
        $letters = '';
        $n = $index + 1;
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $letters = chr(ord('A') + $rem) . $letters;
            $n = intdiv($n - 1, 26);
        }

        return $letters;
    }

    /**
     * @param array<int, string> $firstRowCells
     * @return array{has_header: bool, kategori: int, pertanyaan: int, jawaban: int, tags: int}
     */
    private function detectColumnMap(array $firstRowCells): array
    {
        $map = [
            'kategori' => null,
            'pertanyaan' => null,
            'jawaban' => null,
            'tags' => null,
        ];

        foreach ($firstRowCells as $idx => $label) {
            $norm = $this->normalizeText($label);
            if ($norm === '') {
                continue;
            }

            if ($map['kategori'] === null && str_contains($norm, 'kategori')) {
                $map['kategori'] = (int) $idx;
            } elseif ($map['pertanyaan'] === null && (str_contains($norm, 'pertanyaan') || str_contains($norm, 'judul') || str_contains($norm, 'soal'))) {
                $map['pertanyaan'] = (int) $idx;
            } elseif ($map['jawaban'] === null && (str_contains($norm, 'jawaban') || str_contains($norm, 'respon'))) {
                $map['jawaban'] = (int) $idx;
            } elseif ($map['tags'] === null && (str_contains($norm, 'kata kunci') || str_contains($norm, 'tag') || str_contains($norm, 'keyword'))) {
                $map['tags'] = (int) $idx;
            }
        }

        $hasHeader = $map['pertanyaan'] !== null && $map['jawaban'] !== null;

        return [
            'has_header' => $hasHeader,
            'kategori' => $map['kategori'] ?? 0,
            'pertanyaan' => $map['pertanyaan'] ?? 1,
            'jawaban' => $map['jawaban'] ?? 2,
            'tags' => $map['tags'] ?? 3,
        ];
    }

    /**
     * Memecah dan menormalisasi daftar kata kunci (dipisah koma, titik koma, atau baris baru).
     *
     * @return list<string>
     */
    private function parseTagsInput(string $rawTags): array
    {
        if (trim($rawTags) === '') {
            return [];
        }

        $parts = preg_split('/[,;\r\n]+/u', $rawTags) ?: [];
        $cleaned = [];
        foreach ($parts as $part) {
            $tag = ltrim(trim((string) $part), '#');
            if ($tag !== '') {
                $cleaned[] = mb_substr($tag, 0, 100, 'UTF-8');
            }
        }

        return app(PembaruanKebijakanService::class)->normalisasiDaftarTag($cleaned);
    }

    /**
     * @param array<int, array{row: int, judul: string}> $existingRows
     * @return array{row: int, score: int}|null
     */
    private function findDuplicateInList(string $judul, array $existingRows): ?array
    {
        $cleanInput = $this->normalizeText($judul);
        if ($cleanInput === '') {
            return null;
        }

        $first = mb_substr($cleanInput, 0, 255, 'UTF-8');

        foreach ($existingRows as $entry) {
            $cleanTarget = $this->normalizeText($entry['judul']);
            if ($cleanTarget === '') {
                continue;
            }

            if ($cleanInput === $cleanTarget) {
                return ['row' => $entry['row'], 'score' => 100];
            }

            if (mb_strlen($cleanInput, 'UTF-8') < 5 || mb_strlen($cleanTarget, 'UTF-8') < 5) {
                continue;
            }

            $second = mb_substr($cleanTarget, 0, 255, 'UTF-8');
            $maxLength = max(strlen($first), strlen($second));
            if ($maxLength === 0) {
                continue;
            }

            similar_text($first, $second, $simPct);
            $levPct = (1 - (levenshtein($first, $second) / $maxLength)) * 100;
            $score = max($levPct, (float) $simPct);

            if ($score >= 70.0) {
                return ['row' => $entry['row'], 'score' => (int) round($score)];
            }
        }

        return null;
    }

    private function normalizeText(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    /**
     * @param array<int, array{
     *     name: string,
     *     cols: array<int, int|float>,
     *     rows: array<int, array<int, array{col: int, val: string, style: int}>>,
     *     validations: array<int, array{sqref: string, formula: string}>
     * }> $sheets
     */
    private function writeWorkbookXlsx(array $sheets): string
    {
        $tmpBase = tempnam(sys_get_temp_dir(), 'ask_ubaya_xlsx_');
        if ($tmpBase === false) {
            throw new RuntimeException('Tidak dapat membuat file sementara untuk Excel.');
        }

        $xlsxPath = $tmpBase . '.xlsx';
        @unlink($tmpBase);

        $zip = new ZipArchive();
        if ($zip->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal mengemas file .xlsx.');
        }

        try {
            $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml(count($sheets)));
            $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml($sheets));
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml(count($sheets)));
            $zip->addFromString('xl/styles.xml', $this->buildStylesXml());

            foreach ($sheets as $index => $sheet) {
                $sheetNum = $index + 1;
                $zip->addFromString(
                    "xl/worksheets/sheet{$sheetNum}.xml",
                    $this->buildWorksheetXml($sheet)
                );
            }
        } finally {
            $zip->close();
        }

        return $xlsxPath;
    }

    private function escapeXml(string $value): string
    {
        $clean = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value);

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function buildContentTypesXml(int $sheetCount): string
    {
        $overrides = '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';

        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= "<Override PartName=\"/xl/worksheets/sheet{$i}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . $overrides
            . '</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function buildWorkbookXml(array $sheets): string
    {
        $sheetsXml = '';
        foreach ($sheets as $idx => $sheet) {
            $sheetId = $idx + 1;
            $rId = "rId{$sheetId}";
            $name = $this->escapeXml(mb_substr($sheet['name'], 0, 31));
            $sheetsXml .= "<sheet name=\"{$name}\" sheetId=\"{$sheetId}\" r:id=\"{$rId}\"/>";
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheetsXml . '</sheets>'
            . '</workbook>';
    }

    private function buildWorkbookRelsXml(int $sheetCount): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= "<Relationship Id=\"rId{$i}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet{$i}.xml\"/>";
        }
        $stylesRid = $sheetCount + 1;
        $rels .= "<Relationship Id=\"rId{$stylesRid}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/>";

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="3">'
            . '<font><sz val="11"/><color rgb="FF1F2937"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF741228"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF741228"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFAF0F2"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFE5E7EB"/></left>'
            . '<right style="thin"><color rgb="FFE5E7EB"/></right>'
            . '<top style="thin"><color rgb="FFE5E7EB"/></top>'
            . '<bottom style="thin"><color rgb="FFE5E7EB"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="4">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private function buildWorksheetXml(array $sheet): string
    {
        $colsXml = '';
        if (!empty($sheet['cols'])) {
            $colsXml .= '<cols>';
            foreach ($sheet['cols'] as $idx => $width) {
                $colNum = $idx + 1;
                $colsXml .= "<col min=\"{$colNum}\" max=\"{$colNum}\" width=\"{$width}\" customWidth=\"1\"/>";
            }
            $colsXml .= '</cols>';
        }

        $rowsXml = '';
        $rows = $sheet['rows'] ?? [];
        ksort($rows);
        foreach ($rows as $rowNum => $cells) {
            usort($cells, fn ($a, $b) => $a['col'] <=> $b['col']);
            $cellsXml = '';
            foreach ($cells as $cell) {
                $coord = $this->indexToColumnLetters((int) $cell['col']) . $rowNum;
                $styleAttr = isset($cell['style']) ? ' s="' . (int) $cell['style'] . '"' : '';
                $text = $this->escapeXml((string) $cell['val']);
                $cellsXml .= "<c r=\"{$coord}\" t=\"inlineStr\"{$styleAttr}><is><t xml:space=\"preserve\">{$text}</t></is></c>";
            }
            $rowsXml .= "<row r=\"{$rowNum}\">{$cellsXml}</row>";
        }

        $validationsXml = '';
        $validations = $sheet['validations'] ?? [];
        if (!empty($validations)) {
            $validationsXml .= '<dataValidations count="' . count($validations) . '">';
            foreach ($validations as $val) {
                $sqref = $this->escapeXml($val['sqref']);
                $formula = $this->escapeXml($val['formula']);
                $validationsXml .= "<dataValidation type=\"list\" allowBlank=\"1\" showErrorMessage=\"1\" sqref=\"{$sqref}\">"
                    . "<formula1>{$formula}</formula1>"
                    . '</dataValidation>';
            }
            $validationsXml .= '</dataValidations>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . $validationsXml
            . '</worksheet>';
    }
}
