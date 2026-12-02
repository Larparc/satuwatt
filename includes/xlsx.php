<?php
/**
 * Pembuat file Excel (.xlsx) sederhana tanpa library tambahan (butuh ekstensi zip PHP — sudah aktif di Laragon).
 *
 * xlsx_kirim('nama.xlsx', [
 *   'Rekap' => ['lebar' => [14, 10, 18], 'baris' => [ [ ['Judul', X_JUDUL] ], [ ['Tanggal', X_HEAD], ['Total', X_HEAD] ], ['2026-11-14', 125000] ]],
 * ]);
 * Sel = nilai biasa (angka → format ribuan, teks → rata kiri) atau [nilai, gaya].
 */
const X_JUDUL = 1, X_HEAD = 2, X_TEKS = 3, X_ANGKA = 4, X_TOTAL = 5, X_TOTALTEKS = 6, X_CATATAN = 7;

function xlsx_tersedia(): bool { return class_exists('ZipArchive'); }

function xlsx_kolom(int $i): string { $s = ''; for ($i++; $i > 0; $i = intdiv($i - 1, 26)) $s = chr(65 + ($i - 1) % 26) . $s; return $s; }

function xlsx_esc(string $t): string { return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $t), ENT_XML1 | ENT_QUOTES, 'UTF-8'); }

function xlsx_sheet_xml(array $sheet): string
{
    $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0" showGridLines="1"/></sheetViews><sheetFormatPr defaultRowHeight="16"/>';
    if (!empty($sheet['lebar'])) {
        $x .= '<cols>';
        foreach ($sheet['lebar'] as $i => $w) $x .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . (float)$w . '" customWidth="1"/>';
        $x .= '</cols>';
    }
    $x .= '<sheetData>';
    $merge = [];
    foreach ($sheet['baris'] as $r => $row) {
        $x .= '<row r="' . ($r + 1) . '">';
        foreach (array_values($row) as $c => $cell) {
            [$v, $st] = is_array($cell) ? [$cell[0], $cell[1] ?? null] : [$cell, null];
            $ref = xlsx_kolom($c) . ($r + 1);
            if ($v === null || $v === '') { $x .= '<c r="' . $ref . '"' . ($st ? ' s="' . $st . '"' : '') . '/>'; continue; }
            if (is_int($v) || is_float($v)) $x .= '<c r="' . $ref . '" s="' . ($st ?? X_ANGKA) . '"><v>' . $v . '</v></c>';
            else $x .= '<c r="' . $ref . '" s="' . ($st ?? X_TEKS) . '" t="inlineStr"><is><t xml:space="preserve">' . xlsx_esc((string)$v) . '</t></is></c>';
        }
        $x .= '</row>';
    }
    $x .= '</sheetData>';
    foreach (($sheet['gabung'] ?? []) as $m) $merge[] = '<mergeCell ref="' . $m . '"/>';
    if ($merge) $x .= '<mergeCells count="' . count($merge) . '">' . implode('', $merge) . '</mergeCells>';
    return $x . '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/><pageSetup orientation="landscape" fitToHeight="0"/></worksheet>';
}

function xlsx_kirim(string $namaFile, array $sheets): void
{
    $names = array_keys($sheets);
    $tmp = tempnam(sys_get_temp_dir(), 'swx');
    $z = new ZipArchive();
    $z->open($tmp, ZipArchive::OVERWRITE);

    $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
    $wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
    $rel = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
    foreach ($names as $i => $n) {
        $k = $i + 1;
        $ct  .= '<Override PartName="/xl/worksheets/sheet' . $k . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $wb  .= '<sheet name="' . xlsx_esc(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $n), 0, 31)) . '" sheetId="' . $k . '" r:id="rId' . $k . '"/>';
        $rel .= '<Relationship Id="rId' . $k . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $k . '.xml"/>';
        $z->addFromString('xl/worksheets/sheet' . $k . '.xml', xlsx_sheet_xml($sheets[$n]));
    }
    $k = count($names) + 1;
    $rel .= '<Relationship Id="rId' . $k . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    $z->addFromString('[Content_Types].xml', $ct . '</Types>');
    $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $z->addFromString('xl/workbook.xml', $wb . '</sheets></workbook>');
    $z->addFromString('xl/_rels/workbook.xml.rels', $rel);

    // gaya: 0 biasa | 1 judul | 2 header | 3 teks bergaris | 4 angka bergaris (#,##0) | 5 total angka | 6 total teks | 7 catatan
    $b = '<border><left style="thin"><color rgb="FF9AA3B2"/></left><right style="thin"><color rgb="FF9AA3B2"/></right><top style="thin"><color rgb="FF9AA3B2"/></top><bottom style="thin"><color rgb="FF9AA3B2"/></bottom><diagonal/></border>';
    $z->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
      . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>'
      . '<fonts count="4"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="14"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
      . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF283A82"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE8ECF8"/><bgColor indexed="64"/></patternFill></fill></fills>'
      . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>' . $b . '</borders>'
      . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
      . '<cellXfs count="8">'
      . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
      . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
      . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
      . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
      . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top"/></xf>'
      . '<xf numFmtId="164" fontId="3" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>'
      . '<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
      . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
      . '</cellXfs></styleSheet>');
    $z->close();

    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $namaFile . '"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    @unlink($tmp);
    exit;
}
