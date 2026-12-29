<?php
/**
 * NATOPERA deployment guard — alias-aware `nato_orders.class_id` detector.
 *
 * WHY THIS EXISTS
 * ---------------
 * `nato_orders` has NO `class_id` column. The only path from an order to a
 * class is:
 *
 *     nato_orders.enrollment_id -> nato_enrollments.id
 *     nato_enrollments.class_id -> nato_classes.id
 *     nato_classes.semester_id  -> nato_semesters.id
 *
 * A query that writes `o.class_id` where `o` is `nato_orders` fails at runtime
 * with "Unknown column 'o.class_id'".
 *
 * WHY A PLAIN grep IS WRONG
 * -------------------------
 * The literal string `o.class_id` is LEGITIMATE elsewhere, because this
 * codebase also aliases these tables as `o`, and they DO own a `class_id`:
 *
 *     nato_class_session_overrides o   ->  o.class_id   OK
 *     nato_enrollments o               ->  o.class_id   OK
 *     nato_attendance o                ->  o.class_id   OK
 *     nato_classes o                   ->  o.class_id   OK
 *
 * A naive grep flags 4 correct lines in app/ and would be switched off within
 * a week. This guard resolves each alias instead.
 *
 * WHY RESOLUTION IS QUERY-SCOPED, NOT FILE-SCOPED
 * -----------------------------------------------
 * app/Controllers/Admin/Calendar.php binds `o` to BOTH families in one file:
 *     line  994 : nato_orders o
 *     line 1662 : nato_class_session_overrides o
 *     line 1736 : nato_class_session_overrides o
 * File-scoped resolution would treat `o` as "safe" for the whole file and
 * silently miss a real bug near line 994. So every `<alias>.class_id` is
 * resolved against the NEAREST PRECEDING binding of that alias.
 *
 * USAGE
 *     php guard-orders-class-id.php <directory> [strip-prefix]
 * EXIT
 *     0 = clean, 1 = violation(s) found, 2 = bad invocation
 */

declare(strict_types=1);

// Tables that legitimately own a `class_id` column. Verified against the live
// schema — do not extend this list without re-checking information_schema.
const TABLES_OWNING_CLASS_ID = [
    'nato_class_session_overrides',
    'nato_enrollments',
    'nato_attendance',
    'nato_classes',
];

// Words that can follow a table name but are never aliases. Keeps a bare
// `FROM nato_orders WHERE ...` from binding the alias "WHERE" to nato_orders.
const SQL_KEYWORDS = [
    'as', 'on', 'where', 'and', 'or', 'set', 'values', 'group', 'order', 'by',
    'limit', 'join', 'left', 'right', 'inner', 'outer', 'using', 'having',
    'select', 'from', 'into', 'union',
];

$root  = $argv[1] ?? null;
$strip = $argv[2] ?? '';

if ($root === null || !is_dir($root)) {
    fwrite(STDERR, "usage: guard-orders-class-id.php <directory> [strip-prefix]\n");
    exit(2);
}

$violations = [];   // hard failures
$review     = [];   // non-fatal: ambiguous aliases worth a human glance
$scanned    = 0;

$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

foreach ($it as $file) {
    if (strtolower($file->getExtension()) !== 'php') {
        continue;
    }
    $path = $file->getPathname();
    if (str_contains($path, '__MACOSX')) {
        continue;
    }

    $scanned++;
    $lines    = file($path);
    $bind     = [];   // alias => ['table' => ..., 'line' => ...]
    $families = [];   // alias => ['orders' => bool, 'owner' => bool]

    foreach ($lines as $i => $line) {
        $no = $i + 1;

        // ── 1. Record every alias binding as we walk the file downward ──────
        // Matches `nato_orders o`, `nato_orders AS o`, `'nato_orders o'`, etc.
        if (preg_match_all('/\b(nato_[a-z_]+)\s+(?:as\s+)?([a-zA-Z_]\w*)\b/i', $line, $m, PREG_SET_ORDER)) {
            foreach ($m as $set) {
                $table = strtolower($set[1]);
                $alias = $set[2];

                // Skip SQL keywords captured where no alias was written.
                if (in_array(strtolower($alias), SQL_KEYWORDS, true)) {
                    continue;
                }

                $bind[$alias] = ['table' => $table, 'line' => $no];

                $families[$alias]['orders'] = ($families[$alias]['orders'] ?? false)
                    || $table === 'nato_orders';
                $families[$alias]['owner'] = ($families[$alias]['owner'] ?? false)
                    || in_array($table, TABLES_OWNING_CLASS_ID, true);
            }
        }

        // ── 2. Literal form: nato_orders.class_id ──────────────────────────
        if (preg_match('/\bnato_orders\s*\.\s*class_id\b/i', $line)) {
            $violations[] = [
                'file'   => str_replace($strip, '', $path),
                'line'   => $no,
                'why'    => 'literal `nato_orders.class_id`',
                'source' => trim($line),
            ];
        }

        // ── 3. Aliased form: <alias>.class_id, resolved to nearest binding ──
        if (preg_match_all('/\b([a-zA-Z_]\w*)\s*\.\s*class_id\b/i', $line, $m2)) {
            foreach ($m2[1] as $alias) {
                if (strtolower($alias) === 'nato_orders') {
                    continue;   // already reported by rule 2
                }
                if (!isset($bind[$alias])) {
                    continue;   // unbound in this file — nothing to resolve against
                }
                if ($bind[$alias]['table'] === 'nato_orders') {
                    $violations[] = [
                        'file'   => str_replace($strip, '', $path),
                        'line'   => $no,
                        'why'    => sprintf(
                            "alias '%s' is bound to nato_orders at line %d",
                            $alias,
                            $bind[$alias]['line']
                        ),
                        'source' => trim($line),
                    ];
                }
            }
        }

        // ── 4. Builder form: ->where('class_id', …) on a nato_orders table() ─
        if (preg_match("/->\s*(?:or)?[wW]here\w*\(\s*['\"]class_id['\"]/", $line)) {
            for ($b = $i; $b >= max(0, $i - 12); $b--) {
                if (preg_match("/->\s*table\(\s*['\"]nato_orders['\"]/i", $lines[$b])
                    || preg_match("/\\\$this->table\s*=\s*['\"]nato_orders['\"]/i", $lines[$b])) {
                    $violations[] = [
                        'file'   => str_replace($strip, '', $path),
                        'line'   => $no,
                        'why'    => "->where('class_id') on a builder rooted at nato_orders (line " . ($b + 1) . ')',
                        'source' => trim($line),
                    ];
                    break;
                }
            }
        }
    }

    // ── 5. Non-fatal: one alias bound to both families in a single file ─────
    foreach ($families as $alias => $f) {
        if (($f['orders'] ?? false) && ($f['owner'] ?? false)) {
            $review[] = sprintf(
                "%s — alias '%s' is bound to nato_orders AND to a class_id-owning table",
                str_replace($strip, '', $path),
                $alias
            );
        }
    }
}

// ── Report ─────────────────────────────────────────────────────────────────
echo "  scanned : {$scanned} PHP file(s)\n";

if ($review) {
    echo "\n  REVIEW (not a failure — ambiguous aliases, resolution is per-query):\n";
    foreach (array_unique($review) as $r) {
        echo "    - {$r}\n";
    }
}

if (!$violations) {
    echo "\n  RESULT  : PASS — no nato_orders.class_id references\n";
    exit(0);
}

echo "\n  RESULT  : FAIL — " . count($violations) . " violation(s)\n\n";
foreach ($violations as $v) {
    printf("    %s:%d\n      reason : %s\n      source : %s\n\n", $v['file'], $v['line'], $v['why'], $v['source']);
}
echo "  nato_orders has no class_id column. Use:\n";
echo "    JOIN nato_enrollments e ON e.id = o.enrollment_id ... WHERE e.class_id = ?\n";
exit(1);
