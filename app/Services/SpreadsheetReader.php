<?php

namespace App\Services;

/**
 * SpreadsheetReader — E013.2 §3.
 *
 * Reads a CSV or XLSX upload into `[header[], rows[][]]`, detecting the format
 * from the file's own bytes rather than its extension or the browser's mime.
 *
 * WHY HAND-ROLLED: this project deliberately carries no third-party runtime
 * dependencies — composer.json requires only php + codeigniter4/framework, and
 * the existing Excel exports are hand-built rather than pulling a library in.
 * An .xlsx is a ZIP of XML, and both ZipArchive and SimpleXML are available, so
 * a reader is ~150 lines instead of a ~10MB dependency tree.
 *
 * This class is the ONLY place that knows a file format. If PhpSpreadsheet is
 * ever wanted (for .xls, formulas, or multi-sheet), swap the body of readXlsx()
 * — nothing else in the Import Wizard touches a file.
 *
 * Deliberate limits (documented, not accidental):
 *   - first worksheet only (imports are single-table by definition)
 *   - cached formula values are read; formulas are not evaluated
 *   - .xls (BIFF, pre-2007) is not supported — it is not a ZIP
 */
class SpreadsheetReader
{
    public const MAX_BYTES = 10485760; // 10 MB
    public const MAX_ROWS  = 5000;

    /** Magic bytes — trusted over the extension and the client's mime. */
    private const ZIP_MAGIC = "PK\x03\x04";

    /**
     * @return array{ok:bool, type:?string, header:array, rows:array, error:?string}
     */
    public function read(string $path, ?string $originalName = null): array
    {
        if (!is_readable($path)) {
            return $this->fail('The uploaded file could not be read.');
        }
        $size = filesize($path);
        if ($size === 0) {
            return $this->fail('The file is empty.');
        }
        if ($size > self::MAX_BYTES) {
            return $this->fail('File is larger than ' . round(self::MAX_BYTES / 1048576) . ' MB.');
        }

        $type = $this->detect($path, $originalName);
        if ($type === null) {
            return $this->fail('Unsupported file. Please upload a .csv or .xlsx file.');
        }

        try {
            [$header, $rows] = $type === 'xlsx' ? $this->readXlsx($path) : $this->readCsv($path);
        } catch (\Throwable $e) {
            log_message('error', '[Import] ' . $type . ' parse failed: ' . $e->getMessage());
            return $this->fail('The file could not be parsed. Please re-save it as CSV or XLSX and try again.');
        }

        $header = $this->normaliseHeader($header);
        if ($header === []) {
            return $this->fail('No column headings were found in the first row.');
        }
        if ($rows === []) {
            return $this->fail('The file has headings but no data rows.');
        }
        if (count($rows) > self::MAX_ROWS) {
            return $this->fail('Too many rows (' . count($rows) . '). The limit is ' . self::MAX_ROWS . ' per file.');
        }

        return ['ok' => true, 'type' => $type, 'header' => $header, 'rows' => $rows, 'error' => null];
    }

    /**
     * Detect by content: an .xlsx always begins with the ZIP magic number. The
     * extension is only a tie-breaker for text files.
     */
    public function detect(string $path, ?string $originalName = null): ?string
    {
        $fh = fopen($path, 'rb');
        if (!$fh) return null;
        $magic = fread($fh, 4);
        fclose($fh);

        if ($magic === self::ZIP_MAGIC) {
            // A ZIP is only an xlsx if it actually contains a workbook.
            $zip = new \ZipArchive();
            if ($zip->open($path) !== true) return null;
            $isXlsx = $zip->locateName('xl/workbook.xml') !== false;
            $zip->close();
            return $isXlsx ? 'xlsx' : null;
        }

        $ext = strtolower(pathinfo((string) $originalName, PATHINFO_EXTENSION));
        if (in_array($ext, ['csv', 'txt', ''], true) || $ext === 'csv') {
            return 'csv';
        }
        // No magic, non-csv extension: accept only if it looks like text.
        return $this->looksLikeText($path) ? 'csv' : null;
    }

    private function looksLikeText(string $path): bool
    {
        $fh = fopen($path, 'rb');
        $chunk = (string) fread($fh, 512);
        fclose($fh);
        return $chunk !== '' && !preg_match('/[\x00-\x08\x0E-\x1F]/', $chunk);
    }

    // ── CSV ─────────────────────────────────────────────────────────────────

    /** @return array{0:array,1:array} */
    private function readCsv(string $path): array
    {
        $fh = fopen($path, 'r');
        if (!$fh) throw new \RuntimeException('open failed');

        // Strip a UTF-8 BOM — Excel adds one and it corrupts the first heading.
        $bom = fread($fh, 3);
        if ($bom !== "\xEF\xBB\xBF") rewind($fh);

        $delimiter = $this->sniffDelimiter($path);
        // $escape is passed explicitly: PHP 8.4 deprecates the implicit default and
        // PHP 9 changes it. '' is also the correct CSV behaviour — RFC 4180 has no
        // escape character (quotes are doubled), and the historical '\' default
        // mangles any value containing a backslash.
        $header = fgetcsv($fh, 0, $delimiter, '"', '') ?: [];
        $rows   = [];
        while (($line = fgetcsv($fh, 0, $delimiter, '"', '')) !== false) {
            // fgetcsv yields [null] for a blank line.
            if ($line === [null] || $line === false) continue;
            if (count(array_filter($line, static fn ($v) => trim((string) $v) !== '')) === 0) continue;
            $rows[] = array_map(static fn ($v) => is_string($v) ? trim($v) : $v, $line);
        }
        fclose($fh);
        return [$header, $rows];
    }

    /** Excel in some locales exports semicolon-separated CSV. */
    private function sniffDelimiter(string $path): string
    {
        $fh = fopen($path, 'r');
        $first = (string) fgets($fh);
        fclose($fh);
        $counts = [',' => substr_count($first, ','), ';' => substr_count($first, ';'), "\t" => substr_count($first, "\t")];
        arsort($counts);
        $best = array_key_first($counts);
        return $counts[$best] > 0 ? $best : ',';
    }

    // ── XLSX ────────────────────────────────────────────────────────────────

    /**
     * Minimal Office Open XML reader.
     *
     * An .xlsx is a ZIP containing xl/worksheets/sheetN.xml, where each cell
     * carries a reference (A1, B2 …) and a type. Strings usually live in a
     * shared table (xl/sharedStrings.xml) referenced by index (t="s"); inline
     * strings (t="inlineStr") and booleans/numbers appear literally.
     *
     * @return array{0:array,1:array}
     */
    private function readXlsx(string $path): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) throw new \RuntimeException('zip open failed');

        try {
            $shared = $this->sharedStrings($zip);
            $styles = $this->dateStyles($zip);
            $sheetXml = $this->firstSheetXml($zip);
            if ($sheetXml === null) throw new \RuntimeException('no worksheet');

            $xml = simplexml_load_string($sheetXml, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
            if ($xml === false) throw new \RuntimeException('bad sheet xml');

            $grid = [];
            $maxCol = 0;
            foreach ($xml->sheetData->row as $row) {
                $r = (int) $row['r'] ?: (count($grid) + 1);
                foreach ($row->c as $c) {
                    $ref  = (string) $c['r'];
                    $col  = $this->colIndex($ref);
                    $maxCol = max($maxCol, $col);
                    $grid[$r][$col] = $this->cellValue($c, $shared, $styles);
                }
            }
            if ($grid === []) return [[], []];

            // Normalise to a dense rectangle: absent cells are empty strings.
            ksort($grid);
            $out = [];
            foreach ($grid as $cells) {
                $line = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $line[] = $cells[$i] ?? '';
                }
                $out[] = $line;
            }
            $header = array_shift($out);
            // Drop rows that are entirely blank.
            $out = array_values(array_filter($out, static fn ($l) =>
                count(array_filter($l, static fn ($v) => trim((string) $v) !== '')) > 0));

            return [$header, $out];
        } finally {
            $zip->close();
        }
    }

    /** @return string[] */
    private function sharedStrings(\ZipArchive $zip): array
    {
        $raw = $zip->getFromName('xl/sharedStrings.xml');
        if ($raw === false || $raw === '') return [];
        $xml = simplexml_load_string($raw, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
        if ($xml === false) return [];

        $out = [];
        foreach ($xml->si as $si) {
            // A string can be split across runs (<r><t>..</t></r>) when parts of
            // the cell are styled differently — concatenate them.
            if (isset($si->r)) {
                $s = '';
                foreach ($si->r as $r) $s .= (string) $r->t;
                $out[] = $s;
            } else {
                $out[] = (string) $si->t;
            }
        }
        return $out;
    }

    /**
     * Style indexes whose number format is a date/time. Excel stores dates as
     * serial numbers, so without this a date column imports as "45678".
     *
     * @return array<int,bool>
     */
    private function dateStyles(\ZipArchive $zip): array
    {
        $raw = $zip->getFromName('xl/styles.xml');
        if ($raw === false || $raw === '') return [];
        $xml = simplexml_load_string($raw, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
        if ($xml === false) return [];

        // Built-in numFmtIds that are dates (14-22 date/time, 45-47 elapsed time).
        $builtinDate = array_merge(range(14, 22), range(45, 47));

        // Custom formats: treat as a date if the code contains date tokens.
        $customDate = [];
        if (isset($xml->numFmts->numFmt)) {
            foreach ($xml->numFmts->numFmt as $f) {
                $code = (string) $f['formatCode'];
                if (preg_match('/[dmyhs]/i', $code) && !preg_match('/^[#0.,%\s]+$/', $code)) {
                    $customDate[(int) $f['numFmtId']] = true;
                }
            }
        }

        $out = [];
        $i = 0;
        if (isset($xml->cellXfs->xf)) {
            foreach ($xml->cellXfs->xf as $xf) {
                $id = (int) $xf['numFmtId'];
                $out[$i++] = in_array($id, $builtinDate, true) || isset($customDate[$id]);
            }
        }
        return $out;
    }

    private function firstSheetXml(\ZipArchive $zip): ?string
    {
        // Prefer the workbook's declared first sheet; fall back to sheet1.xml.
        foreach (['xl/worksheets/sheet1.xml'] as $candidate) {
            $raw = $zip->getFromName($candidate);
            if ($raw !== false && $raw !== '') return $raw;
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_starts_with((string) $name, 'xl/worksheets/') && str_ends_with((string) $name, '.xml')) {
                $raw = $zip->getFromName((string) $name);
                if ($raw !== false && $raw !== '') return $raw;
            }
        }
        return null;
    }

    /** @param string[] $shared @param array<int,bool> $styles */
    private function cellValue(\SimpleXMLElement $c, array $shared, array $styles): string
    {
        $t = (string) $c['t'];

        if ($t === 's') {                       // shared string
            $i = (int) $c->v;
            return $shared[$i] ?? '';
        }
        if ($t === 'inlineStr') {
            if (isset($c->is->r)) {
                $s = '';
                foreach ($c->is->r as $r) $s .= (string) $r->t;
                return $s;
            }
            return (string) $c->is->t;
        }
        if ($t === 'str') {                     // cached formula result
            return (string) $c->v;
        }
        if ($t === 'b') {
            return ((string) $c->v) === '1' ? 'TRUE' : 'FALSE';
        }
        if ($t === 'e') {                       // #REF!, #N/A …
            return '';
        }

        $v = (string) $c->v;
        if ($v === '') return '';

        // Numeric: a date only if its style says so.
        $styleIdx = isset($c['s']) ? (int) $c['s'] : -1;
        if ($styleIdx >= 0 && !empty($styles[$styleIdx]) && is_numeric($v)) {
            return $this->excelSerialToDate((float) $v);
        }
        return $v;
    }

    /**
     * Excel serial → Y-m-d (or Y-m-d H:i when it carries a time).
     *
     * Day 1 is 1900-01-01, but Excel wrongly treats 1900 as a leap year, so
     * serials > 59 are one day ahead of reality — hence the 25569 epoch offset
     * (days between 1900-01-01 and 1970-01-01, accounting for the phantom day).
     */
    private function excelSerialToDate(float $serial): string
    {
        if ($serial <= 0) return '';
        $unix = ($serial - 25569) * 86400;
        $hasTime = fmod($serial, 1) > 0;
        return gmdate($hasTime ? 'Y-m-d H:i' : 'Y-m-d', (int) round($unix));
    }

    /** "BC12" → 54 (0-based column index). */
    private function colIndex(string $ref): int
    {
        if (!preg_match('/^([A-Z]+)/i', $ref, $m)) return 0;
        $letters = strtoupper($m[1]);
        $n = 0;
        for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
            $n = $n * 26 + (ord($letters[$i]) - 64);
        }
        return $n - 1;
    }

    // ── Shared ──────────────────────────────────────────────────────────────

    /** Lower-case, underscore-separated headings so "First Name" == "first_name". */
    private function normaliseHeader(array $header): array
    {
        $out = [];
        foreach ($header as $h) {
            $h = trim((string) $h);
            if ($h === '') { $out[] = ''; continue; }
            $h = preg_replace('/^\xEF\xBB\xBF/', '', $h);
            $h = strtolower(trim($h));
            $h = preg_replace('/[^a-z0-9]+/', '_', $h);
            $out[] = trim((string) $h, '_');
        }
        // Trailing empty columns are noise from spreadsheet editors.
        while ($out !== [] && end($out) === '') array_pop($out);
        return $out;
    }

    private function fail(string $msg): array
    {
        return ['ok' => false, 'type' => null, 'header' => [], 'rows' => [], 'error' => $msg];
    }
}
