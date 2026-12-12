<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

class WorkbookXlsxService
{
    /**
     * Membuat file .xlsx multi-sheet dari definisi sheet terstruktur.
     *
     * @param array<int, array{
     *     name: string,
     *     cols: array<int, int|float>,
     *     rows: array<int, array<int, array{col: int, val: string, style?: int}>>,
     *     validations?: array<int, array{sqref: string, formula: string}>
     * }> $sheets
     */
    public function writeWorkbook(array $sheets, string $tempPrefix = 'ask_ubaya_xlsx_'): string
    {
        $tmpBase = tempnam(sys_get_temp_dir(), $tempPrefix);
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

    /**
     * Konversi matriks 2D baris teks menjadi struktur rows ber-style untuk writeWorkbook().
     *
     * @param array<int, array<int, scalar|null>> $matrix
     * @param array<int, int> $rowStyles Map nomor baris 1-based ke style index (1=header maroon, 2=sub-banner, 3=data)
     * @return array<int, array<int, array{col: int, val: string, style: int}>>
     */
    public function formatMatrixRows(array $matrix, array $rowStyles = []): array
    {
        $formatted = [];
        $rowNumber = 1;

        foreach ($matrix as $row) {
            $defaultStyle = $rowStyles[$rowNumber] ?? ($rowNumber === 1 ? 1 : 3);
            $cells = [];
            foreach (array_values($row) as $colIndex => $val) {
                $cells[] = [
                    'col' => $colIndex,
                    'val' => (string) ($val ?? ''),
                    'style' => $defaultStyle,
                ];
            }
            $formatted[$rowNumber] = $cells;
            $rowNumber++;
        }

        return $formatted;
    }

    public function indexToColumnLetters(int $index): string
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
