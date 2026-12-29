<?php

namespace App\Libraries;

/**
 * XlsxWriter — minimal, dependency-free Office Open XML (.xlsx) writer.
 *
 * The project has no spreadsheet library installed (exports elsewhere are HTML-as-.xls / CSV); this
 * writes a real .xlsx with ZipArchive (already required by SpreadsheetReader for imports): inline
 * strings, bold header row, frozen header, auto-filter, column widths, and number formats for
 * money / percent / integer cells. One sheet (build) or several (buildWorkbook). Enough for report
 * exports; not a general library.
 */
class XlsxWriter
{
    /**
     * Single-sheet workbook (sheet "Report").
     *
     * @param string $title     sheet title row
     * @param array  $meta      label => value lines printed under the title
     * @param array  $headers   [ ['label' => string, 'type' => text|money|int|pct|date], … ]
     * @param iterable $rows    each row a list of scalar values in header order
     * @return string           binary .xlsx content
     */
    public static function build(string $title, array $meta, array $headers, iterable $rows): string
    {
        return self::buildWorkbook([['name' => 'Report', 'title' => $title, 'meta' => $meta, 'headers' => $headers, 'rows' => $rows]]);
    }

    /**
     * Multi-sheet workbook. Each sheet: ['name' => tab name (≤31 chars, no []:*?/\), 'title',
     * 'meta' => [label => value], 'headers' => [...], 'rows' => iterable].
     */
    public static function buildWorkbook(array $sheets): string
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('The PHP zip extension is required for .xlsx export.');
        }
        if (!$sheets) {
            throw new \InvalidArgumentException('At least one sheet is required.');
        }

        $built = [];
        $used  = [];
        foreach (array_values($sheets) as $i => $s) {
            $name = trim(preg_replace('/[\[\]:*?\/\\\\]/', ' ', (string) ($s['name'] ?? ('Sheet' . ($i + 1)))));
            $name = mb_substr($name !== '' ? $name : 'Sheet' . ($i + 1), 0, 31);
            $base = $name; $n = 2;
            while (isset($used[mb_strtolower($name)])) { $name = mb_substr($base, 0, 28) . ' ' . $n++; }
            $used[mb_strtolower($name)] = true;
            $built[] = ['name' => $name] + self::sheetXml((string) ($s['title'] ?? $name), (array) ($s['meta'] ?? []), (array) ($s['headers'] ?? []), $s['rows'] ?? []);
        }

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="&quot;$&quot;#,##0.00"/></numFmts>'
            . '<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="14"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEDE9FE"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="7">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="1" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="10" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '</cellXfs></styleSheet>';

        $esc = static fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $overrides = ''; $sheetTags = ''; $rels = ''; $defined = '';
        foreach ($built as $i => $b) {
            $k = $i + 1;
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $k . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $sheetTags .= '<sheet name="' . $esc($b['name']) . '" sheetId="' . $k . '" r:id="rId' . $k . '"/>';
            $rels      .= '<Relationship Id="rId' . $k . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $k . '.xml"/>';
            if ($b['filter']) {
                $defined .= '<definedName name="_xlnm._FilterDatabase" localSheetId="' . $i . '" hidden="1">\'' . $esc(str_replace("'", "''", $b['name'])) . '\'!' . $b['filter'] . '</definedName>';
            }
        }
        $stylesRid = 'rId' . (count($built) + 1);

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . $overrides
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheetTags . '</sheets>'
            . ($defined ? '<definedNames>' . $defined . '</definedNames>' : '')
            . '</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '<Relationship Id="' . $stylesRid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        foreach ($built as $i => $b) {
            $zip->addFromString('xl/worksheets/sheet' . ($i + 1) . '.xml', $b['xml']);
        }
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->close();
        $bin = (string) file_get_contents($tmp);
        @unlink($tmp);
        return $bin;
    }

    /** @return array{xml:string,filter:?string} one worksheet's XML + its auto-filter range */
    private static function sheetXml(string $title, array $meta, array $headers, iterable $rows): array
    {
        $esc = static fn ($v) => htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $col = static function (int $i): string {           // 0 → A, 26 → AA
            $s = '';
            for ($n = $i + 1; $n > 0; $n = intdiv($n - 1, 26)) { $s = chr(65 + (($n - 1) % 26)) . $s; }
            return $s;
        };
        // style ids (see styles.xml): 0 default, 1 bold header, 2 money, 3 int, 4 pct, 5 title, 6 meta label
        $styleFor = ['money' => 2, 'int' => 3, 'pct' => 4];

        $xmlRows = [];
        $r = 1;
        $cell = static fn (string $ref, $v, int $s = 0) => '<c r="' . $ref . '" t="inlineStr"' . ($s ? ' s="' . $s . '"' : '') . '><is><t xml:space="preserve">' . $esc($v) . '</t></is></c>';
        $xmlRows[] = '<row r="' . $r . '">' . $cell('A' . $r, $title, 5) . '</row>'; $r++;
        foreach ($meta as $k => $v) {
            $xmlRows[] = '<row r="' . $r . '">' . $cell('A' . $r, $k, 6) . $cell('B' . $r, $v) . '</row>'; $r++;
        }
        $r++;                                                // blank spacer row
        $headerRow = $r;
        $h = '';
        foreach ($headers as $i => $hd) { $h .= $cell($col($i) . $r, $hd['label'], 1); }
        $xmlRows[] = '<row r="' . $r . '">' . $h . '</row>'; $r++;

        $widths = array_map(static fn ($hd) => max(8, min(40, mb_strlen($hd['label']) + 2)), $headers);
        foreach ($rows as $row) {
            $x = '';
            foreach (array_values($row) as $i => $v) {
                $type = $headers[$i]['type'] ?? 'text';
                $ref  = $col($i) . $r;
                if (isset($styleFor[$type]) && $v !== '' && $v !== null && is_numeric($v)) {
                    $num = $type === 'pct' ? ((float) $v) / 100 : (float) $v;
                    $x  .= '<c r="' . $ref . '" s="' . $styleFor[$type] . '"><v>' . $num . '</v></c>';
                    $len = 12;
                } else {
                    $x  .= $cell($ref, $v);
                    $len = mb_strlen((string) $v) + 2;
                }
                if (isset($widths[$i]) && $len > $widths[$i]) { $widths[$i] = min(50, $len); }
            }
            $xmlRows[] = '<row r="' . $r . '">' . $x . '</row>'; $r++;
        }
        $lastCol = $col(max(0, count($headers) - 1));
        $cols = '';
        foreach ($widths as $i => $w) { $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>'; }
        $filter = $r - 1 > $headerRow ? 'A' . $headerRow . ':' . $lastCol . ($r - 1) : null;

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $headerRow . '" topLeftCell="A' . ($headerRow + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . ($cols ? '<cols>' . $cols . '</cols>' : '')
            . '<sheetData>' . implode('', $xmlRows) . '</sheetData>'
            . ($filter ? '<autoFilter ref="' . $filter . '"/>' : '')
            . '</worksheet>';

        // The workbook-level _FilterDatabase name uses absolute refs.
        $abs = $filter ? '$' . preg_replace('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', '$1\$$2:\$$3\$$4', $filter) : null;
        return ['xml' => $xml, 'filter' => $abs];
    }
}
