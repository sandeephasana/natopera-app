<?php
/**
 * NATOPERA deployment guard — database relationship assertions.
 *
 * READ-ONLY. Issues SELECT statements against information_schema and one
 * COUNT(*) join smoke test. It never writes, alters, or drops anything.
 *
 * Asserts the invariant that the alias guard depends on:
 *
 *     nato_orders.enrollment_id -> nato_enrollments.id
 *     nato_enrollments.class_id -> nato_classes.id
 *     nato_classes.semester_id  -> nato_semesters.id
 *
 * and specifically that nato_orders carries NO class_id / semester_id column.
 *
 * Credentials are read from the project .env (database.default.*).
 *
 * USAGE
 *     php guard-schema.php [/path/to/project-root]
 * EXIT
 *     0 = all assertions pass, 1 = assertion failed or DB unreachable
 */

declare(strict_types=1);

$root    = rtrim($argv[1] ?? dirname(__DIR__, 2), '/');
$envFile = $root . '/.env';

if (!is_file($envFile)) {
    fwrite(STDERR, "  RESULT  : FAIL — .env not found at {$envFile}\n");
    exit(1);
}

// ── Parse the CI4 .env (only the keys we need) ─────────────────────────────
$cfg = ['hostname' => '127.0.0.1', 'database' => '', 'username' => '', 'password' => '', 'port' => '3306'];
foreach (file($envFile, FILE_IGNORE_NEW_LINES) as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] === '#') {
        continue;                       // commented-out keys must not win
    }
    if (!preg_match('/^database\.default\.(\w+)\s*=\s*(.*)$/', $line, $m)) {
        continue;
    }
    $key = $m[1];
    $val = trim($m[2], " \t'\"");
    if (array_key_exists($key, $cfg)) {
        $cfg[$key] = $val;
    }
}

if ($cfg['database'] === '') {
    fwrite(STDERR, "  RESULT  : FAIL — database.default.database is empty in .env\n");
    exit(1);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = new mysqli(
        $cfg['hostname'],
        $cfg['username'],
        $cfg['password'],
        $cfg['database'],
        (int) $cfg['port']
    );
} catch (Throwable $e) {
    fwrite(STDERR, "  RESULT  : FAIL — cannot connect to '{$cfg['database']}': " . $e->getMessage() . "\n");
    fwrite(STDERR, "            (start MySQL, or build with --skip-db to bypass this guard)\n");
    exit(1);
}

/** Count matching columns in information_schema. */
$colCount = static function (mysqli $db, string $table, array $columns): int {
    $in  = implode(',', array_fill(0, count($columns), '?'));
    $sql = "SELECT COUNT(*) FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name = ? AND column_name IN ($in)";
    $st = $db->prepare($sql);
    $st->bind_param(str_repeat('s', 1 + count($columns)), ...array_merge([$table], $columns));
    $st->execute();
    $n = (int) $st->get_result()->fetch_row()[0];
    $st->close();
    return $n;
};

// ── Assertions ─────────────────────────────────────────────────────────────
$assertions = [
    ['nato_orders has NO class_id',                        fn () => $colCount($db, 'nato_orders', ['class_id']) === 0],
    ['nato_orders has NO semester_id',                     fn () => $colCount($db, 'nato_orders', ['semester_id']) === 0],
    ['nato_orders HAS enrollment_id',                      fn () => $colCount($db, 'nato_orders', ['enrollment_id']) === 1],
    ['nato_enrollments HAS class_id + semester_id',        fn () => $colCount($db, 'nato_enrollments', ['class_id', 'semester_id']) === 2],
    ['nato_classes HAS semester_id',                       fn () => $colCount($db, 'nato_classes', ['semester_id']) === 1],
    ['nato_class_session_overrides HAS class_id',          fn () => $colCount($db, 'nato_class_session_overrides', ['class_id']) === 1],
];

$failed = 0;
echo "  database: {$cfg['database']} @ {$cfg['hostname']}:{$cfg['port']}\n\n";

foreach ($assertions as [$label, $test]) {
    $ok = false;
    try {
        $ok = $test();
    } catch (Throwable $e) {
        $ok = false;
    }
    printf("    %-4s %s\n", $ok ? 'PASS' : 'FAIL', $label);
    if (!$ok) {
        $failed++;
    }
}

// ── Join-path smoke test (read-only) ───────────────────────────────────────
try {
    $n = (int) $db->query(
        'SELECT COUNT(*) FROM nato_orders o
         JOIN nato_enrollments e ON e.id = o.enrollment_id
         JOIN nato_classes c     ON c.id = e.class_id'
    )->fetch_row()[0];
    printf("    %-4s join path orders->enrollments->classes resolves (%d rows)\n", 'PASS', $n);
} catch (Throwable $e) {
    printf("    %-4s join path orders->enrollments->classes: %s\n", 'FAIL', $e->getMessage());
    $failed++;
}

$db->close();

echo "\n  RESULT  : " . ($failed === 0 ? "PASS — schema invariants hold\n" : "FAIL — {$failed} assertion(s) failed\n");
exit($failed === 0 ? 0 : 1);
