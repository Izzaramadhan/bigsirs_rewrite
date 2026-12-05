<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

final class SimpleXlsxWriter
{
    /**
     * Hasilkan isi biner berkas .xlsx dari daftar baris.
     *
     * Setiap sel bernilai array `['type' => 'string'|'number'|'currency', 'value' => string|int|float, 'style' => int|null]`.
     * Baris pertama diformat sebagai header (tebal, latar #E2E8F0) dengan freeze pane di baris 2 dan auto-filter.
     *
     * @param  array<int, array<int, array{type: 'string'|'number'|'currency', value: string|int|float}>>  $rows
     * @param  array<int, float>  $colWidths
     */
    public static function toBinary(
        array $rows,
        string $sheetName = 'Sheet1',
        array $colWidths = [],
    ): string {
        $tmpFile = sys_get_temp_dir().DIRECTORY_SEPARATOR.'xlsx-'.bin2hex(random_bytes(8)).'.xlsx';

        $zip = new ZipArchive;
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuka arsip XLSX.');
        }

        try {
            $rowCount = count($rows);
            $colCount = $rowCount > 0 ? count($rows[0]) : 1;
            $lastColLetter = self::columnLetter(max(1, $colCount));

            $zip->addFromString('[Content_Types].xml', self::contentTypesXml());
            $zip->addFromString('_rels/.rels', self::rootRelsXml());
            $zip->addFromString('xl/workbook.xml', self::workbookXml($sheetName));
            $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelsXml());
            $zip->addFromString('xl/styles.xml', self::stylesXml());
            $zip->addFromString('xl/worksheets/sheet1.xml', self::worksheetXml($rows, $colWidths, $lastColLetter, max(1, $rowCount)));
            $zip->close();

            $binary = file_get_contents($tmpFile);
            if ($binary === false) {
                throw new RuntimeException('Gagal membaca hasil berkas Excel.');
            }

            return $binary;
        } finally {
            if (is_file($tmpFile)) {
                @unlink($tmpFile);
            }
        }
    }

    public static function sanitizeFormula(?string $value): string
    {
        if ($value === null) {
            return '-';
        }

        $trimmed = trim($value);
        if ($trimmed === '' || $trimmed === '-') {
            return '-';
        }

        $firstChar = $trimmed[0];
        if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$trimmed;
        }

        return $trimmed;
    }

    private static function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $index = intdiv($index - $mod - 1, 26);
        }

        return $letter;
    }

    private static function escapeXml(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private static function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private static function workbookXml(string $sheetName): string
    {
        $safeName = self::escapeXml(mb_substr($sheetName, 0, 31));

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            .'<sheet name="'.$safeName.'" sheetId="1" r:id="rId1"/>'
            .'</sheets>'
            .'</workbook>';
    }

    private static function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private static function stylesXml(): string
    {
        // style 0 = default, style 1 = bold header (#E2E8F0), style 2 = currency "Rp "#,##0
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1">'
            .'<numFmt numFmtId="164" formatCode="&quot;Rp &quot;#,##0"/>'
            .'</numFmts>'
            .'<fonts count="2">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="1">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'</borders>'
            .'<cellStyleXfs count="1">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>'
            .'</cellStyleXfs>'
            .'<cellXfs count="3">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment vertical="top" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"><alignment vertical="top"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"><alignment horizontal="right" vertical="top"/></xf>'
            .'</cellXfs>'
            .'</styleSheet>';
    }

    /**
     * @param  array<int, array<int, array{type: 'string'|'number'|'currency', value: string|int|float}>>  $rows
     * @param  array<int, float>  $colWidths
     */
    private static function worksheetXml(
        array $rows,
        array $colWidths,
        string $lastColLetter,
        int $rowCount,
    ): string {
        $colsXml = '';
        if ($colWidths !== []) {
            $colsXml .= '<cols>';
            foreach ($colWidths as $index => $width) {
                $colNum = $index + 1;
                $colsXml .= '<col min="'.$colNum.'" max="'.$colNum.'" width="'.$width.'" customWidth="1"/>';
            }
            $colsXml .= '</cols>';
        }

        $sheetDataXml = '<sheetData>';
        foreach ($rows as $rowIndex => $row) {
            $r = $rowIndex + 1;
            $sheetDataXml .= '<row r="'.$r.'">';
            foreach ($row as $colIndex => $cell) {
                $ref = self::columnLetter($colIndex + 1).$r;
                $isHeader = $rowIndex === 0;

                if ($cell['type'] === 'string') {
                    $style = $isHeader ? ' s="1"' : ' s="0"';
                    $val = self::escapeXml((string) $cell['value']);
                    $sheetDataXml .= '<c r="'.$ref.'" t="inlineStr"'.$style.'><is><t xml:space="preserve">'.$val.'</t></is></c>';
                } else {
                    $style = $isHeader ? ' s="1"' : ($cell['type'] === 'currency' ? ' s="2"' : ' s="0"');
                    $num = (string) $cell['value'];
                    $sheetDataXml .= '<c r="'.$ref.'" t="n"'.$style.'><v>'.$num.'</v></c>';
                }
            }
            $sheetDataXml .= '</row>';
        }
        $sheetDataXml .= '</sheetData>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews>'
            .'<sheetView workbookViewId="0">'
            .'<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            .'</sheetView>'
            .'</sheetViews>'
            .$colsXml
            .$sheetDataXml
            .'<autoFilter ref="A1:'.$lastColLetter.$rowCount.'"/>'
            .'</worksheet>';
    }
}
