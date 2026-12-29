<?php
/**
 * NATOPERA — post-deployment integrity verifier.
 *
 * Re-hashes the deployed app/ tree on the server and compares it against the
 * MANIFEST.txt produced by build-deploy.sh. Reports three failure classes:
 *
 *   MISSING   in the manifest, absent on the server
 *             -> the "newly created file never uploaded" failure mode
 *   EXTRA     on the server, not in the manifest
 *             -> stale leftovers such as Classes-old.php or Views-old/
 *   MISMATCH  present but different bytes
 *             -> partial or interrupted upload
 *
 * READ-ONLY. It hashes and compares. It never writes, moves, or deletes.
 *
 * USAGE (CLI — preferred)
 *     cd ~/public_html
 *     php tools/deploy/verify-remote.php MANIFEST.txt
 *
 * USAGE (browser — only if the host gives you no shell)
 *     1. set ALLOW_WEB to true below
 *     2. set WEB_TOKEN to a long random string
 *     3. visit  https://your-site/tools/deploy/verify-remote.php?token=THAT_STRING
 *     4. DELETE THIS FILE FROM THE SERVER IMMEDIATELY AFTERWARDS
 *
 * EXIT
 *     0 = deployment matches the manifest exactly
 *     1 = discrepancies found
 *     2 = bad invocation / manifest not found
 */

declare(strict_types=1);

// ── Browser access: OFF by default. See header notes before enabling. ───────
const ALLOW_WEB = false;
const WEB_TOKEN = 'change-me-to-a-long-random-string';

$isCli = PHP_SAPI === 'cli';

if (!$isCli) {
    header('Content-Type: text/plain; charset=utf-8');
    if (!ALLOW_WEB) {
        http_response_code(403);
        exit("Browser access disabled. Run from the command line, or set ALLOW_WEB = true.\n");
    }
    if (!hash_equals(WEB_TOKEN, (string) ($_GET['token'] ?? ''))) {
        http_response_code(403);
        exit("Forbidden.\n");
    }
}

// ── Locate the project root and the manifest ───────────────────────────────
$root = dirname(__DIR__, 2);                       // tools/deploy -> project root

$manifestArg = $isCli ? ($argv[1] ?? null) : ($_GET['manifest'] ?? null);
$candidates  = array_filter([
    $manifestArg,
    $root . '/MANIFEST.txt',
    $root . '/app/../MANIFEST.txt',
    __DIR__ . '/MANIFEST.txt',
]);

$manifestPath = null;
foreach ($candidates as $c) {
    if (is_file($c)) { $manifestPath = $c; break; }
}

if ($manifestPath === null) {
    fwrite($isCli ? STDERR : STDOUT,
        "MANIFEST.txt not found. Pass its path:\n  php verify-remote.php /path/to/MANIFEST.txt\n");
    exit(2);
}

$appDir = $root . '/app';
if (!is_dir($appDir)) {
    fwrite($isCli ? STDERR : STDOUT, "app/ not found at {$appDir}\n");
    exit(2);
}

// ── Read the manifest: "<sha256>  <path>" ──────────────────────────────────
$expected = [];
$meta     = [];
foreach (file($manifestPath, FILE_IGNORE_NEW_LINES) as $line) {
    if ($line === '') {
        continue;
    }
    if ($line[0] === '#') {
        $meta[] = $line;
        continue;
    }
    if (preg_match('/^([0-9a-f]{64})\s+(.+)$/i', $line, $m)) {
        $expected[$m[2]] = strtolower($m[1]);
    }
}

if (!$expected) {
    fwrite($isCli ? STDERR : STDOUT, "Manifest contains no checksum lines: {$manifestPath}\n");
    exit(2);
}

// ── Hash what is actually on disk ──────────────────────────────────────────
$actual = [];
$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($appDir, FilesystemIterator::SKIP_DOTS)
);
foreach ($it as $f) {
    if (!$f->isFile()) {
        continue;
    }
    $rel = 'app/' . ltrim(str_replace($appDir, '', $f->getPathname()), '/');
    $actual[$rel] = strtolower((string) hash_file('sha256', $f->getPathname()));
}

// ── Compare ────────────────────────────────────────────────────────────────
$missing = $mismatch = $extra = [];

foreach ($expected as $path => $hash) {
    if (!isset($actual[$path]))          { $missing[]  = $path; }
    elseif ($actual[$path] !== $hash)    { $mismatch[] = $path; }
}
foreach ($actual as $path => $hash) {
    if (!isset($expected[$path]))        { $extra[]    = $path; }
}

sort($missing); sort($mismatch); sort($extra);

// ── Report ─────────────────────────────────────────────────────────────────
$nl = "\n";
echo "NATOPERA deployment verification{$nl}";
echo str_repeat('=', 60) . $nl;
foreach ($meta as $m) { echo $m . $nl; }
echo "# verified  : " . date('Y-m-d H:i:s') . $nl;
echo "# app dir   : {$appDir}{$nl}";
echo str_repeat('=', 60) . $nl . $nl;

printf("  expected : %d file(s)%s", count($expected), $nl);
printf("  on disk  : %d file(s)%s%s", count($actual), $nl, $nl);

$report = static function (string $label, array $rows, string $hint) use ($nl) {
    printf("  %-9s: %d%s", $label, count($rows), $nl);
    if ($rows) {
        echo "             ({$hint}){$nl}";
        foreach ($rows as $r) { echo "             - {$r}{$nl}"; }
    }
    echo $nl;
};

$report('MISSING',  $missing,  'in manifest, NOT on server — re-upload these');
$report('EXTRA',    $extra,    'on server, NOT in manifest — stale leftovers, review before removing');
$report('MISMATCH', $mismatch, 'different bytes — upload was partial or overwritten');

$bad = count($missing) + count($mismatch) + count($extra);

echo str_repeat('=', 60) . $nl;
if ($bad === 0) {
    echo "RESULT: PASS — deployment matches the manifest exactly.{$nl}";
} else {
    echo "RESULT: FAIL — {$bad} discrepancy/discrepancies found.{$nl}";
}
echo str_repeat('=', 60) . $nl;

if (!$isCli) {
    echo $nl . "REMINDER: delete this file from the server now.{$nl}";
}

exit($bad === 0 ? 0 : 1);
