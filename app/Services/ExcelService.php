<?php

namespace App\Services;

use ZipArchive;
use SimpleXMLElement;

class ExcelService
{
    /**
     * Parse an uploaded file (either .xlsx or .csv) and return array of rows
     */
    public function parseFile(string $filePath, ?string $originalName = null): array
    {
        $ext = strtolower(pathinfo($originalName ?? $filePath, PATHINFO_EXTENSION));

        if ($ext === 'xlsx') {
            return $this->readXlsx($filePath);
        }

        return $this->readCsv($filePath);
    }

    /**
     * Read an .xlsx file using native ZipArchive and SimpleXML
     */
    public function readXlsx(string $filePath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \Exception('Berkas Excel (.xlsx) tidak dapat dibuka atau rusak.');
        }

        // 1. Baca sharedStrings.xml jika tersedia
        $sharedStrings = [];
        $sharedStringsXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedStringsXml !== false) {
            $xml = @simplexml_load_string($sharedStringsXml);
            if ($xml) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $text = '';
                        foreach ($si->r as $r) {
                            $text .= (string) $r->t;
                        }
                        $sharedStrings[] = $text;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        // 2. Baca sheet1.xml
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
            // Coba cari sheet lain jika nama bukan sheet1.xml
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $filename = $zip->getNameIndex($i);
                if (str_starts_with($filename, 'xl/worksheets/sheet') && str_ends_with($filename, '.xml')) {
                    $sheetXml = $zip->getFromIndex($i);
                    break;
                }
            }
        }

        if ($sheetXml === false) {
            $zip->close();
            throw new \Exception('Lembar kerja (sheet) tidak ditemukan dalam berkas Excel.');
        }

        $xml = @simplexml_load_string($sheetXml);
        $zip->close();

        if (!$xml || !isset($xml->sheetData)) {
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $rowData = [];
            $currentCol = 0;

            foreach ($row->c as $c) {
                $cellRef = (string) $c['r']; // e.g. "A1", "B1"
                preg_match('/([A-Z]+)/', $cellRef, $matches);
                $colLetters = $matches[1] ?? 'A';
                $colIndex = $this->columnLetterToIndex($colLetters);

                // Isi kolom kosong di antara jika ada sel yang di-skip
                while ($currentCol < $colIndex) {
                    $rowData[] = '';
                    $currentCol++;
                }

                $type = (string) $c['t'];
                $val = '';

                if ($type === 's') {
                    $idx = (int) $c->v;
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr' && isset($c->is->t)) {
                    $val = (string) $c->is->t;
                } elseif (isset($c->v)) {
                    $val = (string) $c->v;
                }

                $rowData[] = trim($val);
                $currentCol++;
            }

            if (!empty(array_filter($rowData, fn($v) => $v !== ''))) {
                $rows[] = $rowData;
            }
        }

        return $rows;
    }

    /**
     * Read a CSV file with automatic delimiter detection and UTF-8 handling
     */
    public function readCsv(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new \Exception('Gagal membaca berkas CSV.');
        }

        $firstLine = file_get_contents($filePath, false, null, 0, 1024);
        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

        // Strip UTF-8 BOM if present
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $rows = [];
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rows[] = array_map('trim', $data);
        }

        fclose($handle);
        return $rows;
    }

    /**
     * Create an .xlsx template file with headers and sample rows
     */
    public function generateTemplateXlsx(string $outputPath): bool
    {
        $headers = ['nama', 'nomor_identitas', 'peran', 'email', 'kelas'];
        $sampleData = [
            ['Andi Saputra', '202401010', 'siswa', 'andi@sekolah.sch.id', '12 IPA A'],
            ['Siti Aminah', '202401011', 'siswa', 'siti@sekolah.sch.id', '12 IPA C'],
            ['Budi Pratama', '202401012', 'siswa', 'budi.p@sekolah.sch.id', '10 IPS A'],
            ['Dewi Sartika, S.Pd', '198708202014022003', 'guru', 'dewi.sartika@sekolah.sch.id', ''],
        ];

        return $this->createXlsx($headers, $sampleData, $outputPath, true);
    }

    /**
     * Generate .xlsx package natively via ZipArchive
     */
    public function createXlsx(array $headers, array $rows, string $outputPath, bool $formatAsTable = false): bool
    {
        $zip = new ZipArchive();
        if ($zip->open($outputPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }

        // Shared strings dictionary
        $sharedStrings = [];
        $stringIndices = [];
        $stringReferenceCount = 0;

        $getStringIndex = function ($str) use (&$sharedStrings, &$stringIndices, &$stringReferenceCount) {
            $str = (string) $str;
            if (!isset($stringIndices[$str])) {
                $idx = count($sharedStrings);
                $sharedStrings[] = $str;
                $stringIndices[$str] = $idx;
            }
            $stringReferenceCount++;
            return $stringIndices[$str];
        };

        $formattedTable = $formatAsTable && count($headers) > 0;
        $lastRow = count($rows) + 1;
        $lastColumn = $this->indexToColumnLetter(max(count($headers) - 1, 0));

        // 1. Generate Sheet1 XML
        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
        if ($formattedTable) {
            $sheetXml .= ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"';
        }
        $sheetXml .= '>' . "\n";
        if ($formattedTable) {
            $sheetXml .= '<dimension ref="A1:' . $lastColumn . $lastRow . '"/>' . "\n";
            $sheetXml .= '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A2" sqref="A2"/></sheetView></sheetViews>' . "\n";
            $sheetXml .= '<sheetFormatPr defaultRowHeight="20"/>' . "\n";
            $sheetXml .= '<cols>' . "\n";
            foreach ($headers as $colIdx => $header) {
                $maxLength = function_exists('mb_strlen') ? mb_strlen((string) $header) : strlen((string) $header);
                foreach ($rows as $rowValues) {
                    $value = (string) ($rowValues[$colIdx] ?? '');
                    $length = function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
                    $maxLength = max($maxLength, $length);
                }
                $width = min(40, max(14, $maxLength + 3));
                $columnIndex = $colIdx + 1;
                $sheetXml .= '<col min="' . $columnIndex . '" max="' . $columnIndex . '" width="' . $width . '" customWidth="1"/>' . "\n";
            }
            $sheetXml .= '</cols>' . "\n";
        }
        $sheetXml .= '<sheetData>' . "\n";

        // Baris Header (Row 1)
        $sheetXml .= '<row r="1"' . ($formattedTable ? ' ht="26" customHeight="1"' : '') . '>' . "\n";
        foreach ($headers as $colIdx => $h) {
            if ((string) $h === '') {
                continue;
            }
            $colLetter = $this->indexToColumnLetter($colIdx);
            $strIdx = $getStringIndex($h);
            $style = $formattedTable ? ' s="1"' : '';
            $sheetXml .= "<c r=\"{$colLetter}1\"{$style} t=\"s\"><v>{$strIdx}</v></c>\n";
        }
        $sheetXml .= '</row>' . "\n";

        // Baris Data
        foreach ($rows as $rowIdx => $rowValues) {
            $rowNum = $rowIdx + 2;
            $sheetXml .= '<row r="' . $rowNum . '"' . ($formattedTable ? ' ht="21" customHeight="1"' : '') . ">\n";
            $columnCount = $formattedTable ? count($headers) : count($rowValues);
            for ($colIdx = 0; $colIdx < $columnCount; $colIdx++) {
                $val = $rowValues[$colIdx] ?? '';
                if ($val === null || (string) $val === '') {
                    if ($formattedTable) {
                        $colLetter = $this->indexToColumnLetter($colIdx);
                        $style = $rowIdx % 2 === 0 ? 2 : 3;
                        $sheetXml .= '<c r="' . $colLetter . $rowNum . '" s="' . $style . '"/>' . "\n";
                    }
                    continue;
                }
                $colLetter = $this->indexToColumnLetter($colIdx);
                $strIdx = $getStringIndex($val);
                $style = $formattedTable ? ' s="' . ($rowIdx % 2 === 0 ? 2 : 3) . '"' : '';
                $sheetXml .= "<c r=\"{$colLetter}{$rowNum}\"{$style} t=\"s\"><v>{$strIdx}</v></c>\n";
            }
            $sheetXml .= "</row>\n";
        }

        $sheetXml .= '</sheetData>' . "\n";
        if ($formattedTable) {
            $sheetXml .= '<tableParts count="1"><tablePart r:id="rId1"/></tableParts>' . "\n";
        }
        $sheetXml .= '</worksheet>';

        // 2. Generate sharedStrings XML
        $sharedStringsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $sharedStringsXml .= '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . $stringReferenceCount . '" uniqueCount="' . count($sharedStrings) . '">' . "\n";
        foreach ($sharedStrings as $str) {
            $escaped = htmlspecialchars($str, ENT_XML1, 'UTF-8');
            $sharedStringsXml .= "<si><t>{$escaped}</t></si>\n";
        }
        $sharedStringsXml .= '</sst>';

        // 3. Static OpenXML manifests
        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>
</Types>';

        $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';

        $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>
</Relationships>';

        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Data Pengguna" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>';

        $parts = [
            '[Content_Types].xml' => $contentTypesXml,
            '_rels/.rels' => $relsXml,
            'xl/_rels/workbook.xml.rels' => $workbookRelsXml,
            'xl/workbook.xml' => $workbookXml,
            'xl/sharedStrings.xml' => $sharedStringsXml,
            'xl/worksheets/sheet1.xml' => $sheetXml,
        ];

        if ($formattedTable) {
            $contentTypesXml = str_replace(
                '</Types>',
                '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/><Override PartName="/xl/tables/table1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.table+xml"/></Types>',
                $contentTypesXml
            );
            $workbookRelsXml = str_replace(
                '</Relationships>',
                '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
                $workbookRelsXml
            );
            $parts['[Content_Types].xml'] = $contentTypesXml;
            $parts['xl/_rels/workbook.xml.rels'] = $workbookRelsXml;
            $parts['xl/styles.xml'] = $this->formattedTableStylesXml();
            $parts['xl/worksheets/_rels/sheet1.xml.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/table" Target="../tables/table1.xml"/>
</Relationships>';
            $parts['xl/tables/table1.xml'] = $this->formattedTableXml($headers, $lastColumn, $lastRow);
        }

        foreach ($parts as $name => $contents) {
            if (!$zip->addFromString($name, $contents)) {
                $zip->close();
                return false;
            }
        }

        return $zip->close();
    }

    private function formattedTableStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="2">
    <font><sz val="11"/><name val="Calibri"/></font>
    <font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font>
  </fonts>
  <fills count="4">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF1F4E78"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFEAF2F8"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border><left style="thin"><color rgb="FFD9E2F3"/></left><right style="thin"><color rgb="FFD9E2F3"/></right><top style="thin"><color rgb="FFD9E2F3"/></top><bottom style="thin"><color rgb="FFD9E2F3"/></bottom><diagonal/></border>
  </borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="4">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>
    <xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>
  </cellXfs>
  <cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>
  <tableStyles count="0" defaultTableStyle="TableStyleMedium2" defaultPivotStyle="PivotStyleLight16"/>
</styleSheet>';
    }

    private function formattedTableXml(array $headers, string $lastColumn, int $lastRow): string
    {
        $columns = '';
        foreach ($headers as $index => $header) {
            $name = htmlspecialchars((string) $header, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $columns .= '<tableColumn id="' . ($index + 1) . '" name="' . $name . '"/>';
        }

        $reference = 'A1:' . $lastColumn . $lastRow;

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<table xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" id="1" name="DataPengguna" displayName="DataPengguna" ref="' . $reference . '" totalsRowShown="0">
  <autoFilter ref="' . $reference . '"/>
  <tableColumns count="' . count($headers) . '">' . $columns . '</tableColumns>
  <tableStyleInfo name="TableStyleMedium2" showFirstColumn="0" showLastColumn="0" showRowStripes="1" showColumnStripes="0"/>
</table>';
    }

    private function columnLetterToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $len = strlen($letters);
        $index = 0;
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }
        return $index - 1;
    }

    private function indexToColumnLetter(int $index): string
    {
        $letter = '';
        $index = $index + 1;
        while ($index > 0) {
            $modulo = ($index - 1) % 26;
            $letter = chr(65 + $modulo) . $letter;
            $index = (int) (($index - $modulo) / 26);
        }
        return $letter;
    }
}

