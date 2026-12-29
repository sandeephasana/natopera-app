<?php

namespace App\Services;

use App\Libraries\PlanLimitService;
use App\Models\AdminStudentModel;
use App\Models\AuditModel;

/**
 * ImportService — E013.2 §1 reusable Import Wizard framework.
 *
 *   Upload → Validate → Preview → Resolve → Import → Summary
 *
 * The framework owns only what every import shares: parsing (SpreadsheetReader),
 * column mapping, row validation, the batch/row records, tenant scoping and the
 * audit entry. Everything entity-specific is DECLARED in self::TYPES and the
 * actual write is delegated to the module that already owns it
 * (AdminStudentModel::createStudent, …) — no create logic is reimplemented here,
 * which is what keeps an import identical to a hand-typed record.
 *
 * Adding a module = one entry in TYPES + one create closure. Nothing else.
 *
 * Validation never stops at the first error (§4): every row is checked, every
 * problem on that row is collected, and only valid rows are committed (§5).
 */
class ImportService
{
    /** Rows committed per transaction chunk (§9). */
    private const CHUNK = 100;

    /**
     * Declarative import definitions.
     *
     * required  — must be present and non-empty
     * optional  — mapped when supplied
     * unique    — [column => [table, column]] duplicate checks, in-file and in-DB
     * feature   — feature flag gating this import (null = ungated)
     * limit     — PlanLimitService resource whose headroom applies (null = none)
     * roles     — who may run it
     */
    public const TYPES = [
        'student' => [
            'label'    => 'Students',
            'icon'     => 'ri-user-line',
            // V2.4.001 — date_of_birth and grade_level are MANDATORY, matching the
            // Add Student form and the public registration form, so no import can
            // create a student who immediately lands in "Profiles Incomplete".
            'required' => ['first_name', 'date_of_birth', 'grade_level'],
            // `email` stays accepted (older files still parse) but is no longer
            // required: V2.0.012 removed nato_students.email — students log in with
            // a Student Login ID and the parent's address is the contact — so the
            // column has no destination and mapStudent() has always dropped it.
            'optional' => ['last_name', 'email', 'phone', 'student_code', 'gender',
                           'parent_name', 'parent_email', 'parent_phone', 'address', 'password'],
            // Was also keyed on ['nato_students','email'] — a column that does not
            // exist, so existingValues() threw "Unknown column 'email'" and EVERY
            // student import died before validating a single row. student_code is
            // the real unique key on this table.
            'unique'   => [
                'student_code' => ['nato_students', 'student_code'],
            ],
            'dates'    => ['date_of_birth'],
            'emails'   => ['email', 'parent_email'],
            'feature'  => null,
            'limit'    => 'students',
            'roles'    => ['school_admin', 'affiliate_admin', 'staff'],
        ],
        'teacher' => [
            'label'    => 'Teachers',
            'icon'     => 'ri-user-star-line',
            'required' => ['first_name', 'email'],
            'optional' => ['last_name', 'phone', 'role', 'password'],
            'unique'   => ['email' => ['nato_users', 'email']],
            'dates'    => [],
            'emails'   => ['email'],
            'feature'  => null,
            'limit'    => 'teachers',
            'roles'    => ['school_admin', 'affiliate_admin'],
        ],
        'product' => [
            'label'    => 'Products',
            'icon'     => 'ri-box-3-line',
            'required' => ['name', 'kind'],
            'optional' => ['sku', 'category', 'description', 'price', 'rental_fee',
                           'security_deposit', 'stock_qty'],
            'unique'   => ['sku' => ['nato_products', 'sku']],
            'dates'    => [],
            'emails'   => [],
            'feature'  => 'products',
            'limit'    => null,
            'roles'    => ['school_admin', 'affiliate_admin'],
        ],
        'event' => [
            'label'    => 'Events',
            'icon'     => 'ri-mic-2-line',
            'required' => ['name', 'event_date'],
            'optional' => ['type', 'venue', 'description', 'start_time', 'end_time', 'status'],
            'unique'   => [],
            'dates'    => ['event_date'],
            'emails'   => [],
            'feature'  => 'events',
            'limit'    => null,
            'roles'    => ['school_admin', 'affiliate_admin'],
        ],
    ];

    private \CodeIgniter\Database\BaseConnection $db;
    private int    $tenantId;
    private string $role;
    private PlanLimitService $plans;

    public function __construct(int $tenantId, string $role)
    {
        $this->db       = \Config\Database::connect();
        $this->tenantId = $tenantId;
        $this->role     = $role;
        $this->plans    = new PlanLimitService();
    }

    public static function isValidType(string $t): bool
    {
        return array_key_exists($t, self::TYPES);
    }

    /** Import types this user may actually run — drives the UI (§10). */
    public function availableTypes(): array
    {
        $out = [];
        foreach (self::TYPES as $key => $cfg) {
            if (!in_array($this->role, $cfg['roles'], true)) continue;
            if ($cfg['feature'] !== null && !$this->plans->featureEnabled($this->tenantId, $cfg['feature'])) continue;
            $out[$key] = $cfg;
        }
        return $out;
    }

    public function can(string $type): bool
    {
        return array_key_exists($type, $this->availableTypes());
    }

    // ── Step 1–2: parse + validate ──────────────────────────────────────────

    /**
     * Parse and validate an upload, persisting a batch the preview can read.
     * Nothing is written to the target module at this stage.
     *
     * @return array{ok:bool, batch_id:?int, error:?string, summary:?array}
     */
    public function validateFile(string $type, string $path, string $originalName): array
    {
        if (!$this->can($type)) {
            return ['ok' => false, 'batch_id' => null, 'error' => 'You do not have access to this import.', 'summary' => null];
        }
        $cfg  = self::TYPES[$type];
        $read = (new SpreadsheetReader())->read($path, $originalName);
        if (!$read['ok']) {
            return ['ok' => false, 'batch_id' => null, 'error' => $read['error'], 'summary' => null];
        }

        // Every required column must exist as a heading.
        $missing = array_diff($cfg['required'], $read['header']);
        if ($missing) {
            return ['ok' => false, 'batch_id' => null, 'summary' => null,
                'error' => 'Missing required column(s): ' . implode(', ', $missing)
                         . '. Download the sample template for the exact headings.'];
        }

        $rows = $this->mapRows($read['header'], $read['rows'], $cfg);

        // Pre-load existing values once per unique column — an in-loop lookup
        // would be a query per row (§9).
        $existing = $this->existingValues($cfg);

        $seen = [];   // in-file duplicate detection
        $validated = [];
        foreach ($rows as $i => $row) {
            $errors = $this->validateRow($row, $cfg, $existing, $seen, $type);
            $warnings = $this->warnRow($row, $cfg);

            $status = 'valid';
            if ($errors !== []) {
                $status = array_filter($errors, static fn ($e) => ($e['kind'] ?? '') === 'duplicate') ? 'duplicate' : 'invalid';
            }
            $validated[] = [
                'row_number' => $i + 1,
                'raw'        => $row,
                'errors'     => $errors,
                'warnings'   => $warnings,
                'status'     => $status,
            ];
        }

        $batchId = $this->persistBatch($type, $originalName, $read['type'], filesize($path) ?: 0, $validated);

        return ['ok' => true, 'batch_id' => $batchId, 'error' => null, 'summary' => $this->summary($batchId)];
    }

    /** Map each source line onto the definition's known columns. */
    private function mapRows(array $header, array $rows, array $cfg): array
    {
        $known = array_merge($cfg['required'], $cfg['optional']);
        $index = [];
        foreach ($header as $pos => $name) {
            if ($name !== '' && in_array($name, $known, true)) $index[$name] = $pos;
        }
        $out = [];
        foreach ($rows as $line) {
            $row = [];
            foreach ($index as $name => $pos) {
                $row[$name] = isset($line[$pos]) ? trim((string) $line[$pos]) : '';
            }
            $out[] = $row;
        }
        return $out;
    }

    /**
     * All the reasons this row cannot be imported. Collects every problem — §4
     * explicitly forbids stopping at the first.
     *
     * @return array<int, array{field:string,message:string,fix:string,kind:string}>
     */
    private function validateRow(array $row, array $cfg, array $existing, array &$seen, string $type): array
    {
        $errors = [];
        $err = static function (string $f, string $m, string $fix, string $kind = 'invalid') use (&$errors) {
            $errors[] = ['field' => $f, 'message' => $m, 'fix' => $fix, 'kind' => $kind];
        };

        foreach ($cfg['required'] as $f) {
            if (($row[$f] ?? '') === '') {
                $err($f, ucfirst(str_replace('_', ' ', $f)) . ' is required.', 'Add a value in the ' . $f . ' column.');
            }
        }
        foreach ($cfg['emails'] as $f) {
            $v = $row[$f] ?? '';
            if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                $err($f, '"' . $v . '" is not a valid email address.', 'Use the form name@example.com.');
            }
        }
        foreach ($cfg['dates'] as $f) {
            $v = $row[$f] ?? '';
            if ($v !== '' && $this->normaliseDate($v) === null) {
                $err($f, '"' . $v . '" is not a recognisable date.', 'Use YYYY-MM-DD (e.g. 2026-03-14).');
            }
        }
        // Duplicates — both against the database and earlier rows in this file.
        foreach ($cfg['unique'] as $f => [$table, $col]) {
            $v = strtolower(trim((string) ($row[$f] ?? '')));
            if ($v === '') continue;
            if (isset($existing[$f][$v])) {
                $err($f, ucfirst(str_replace('_', ' ', $f)) . ' "' . $row[$f] . '" already exists.',
                     'Remove this row, or change the ' . $f . '.', 'duplicate');
            } elseif (isset($seen[$f][$v])) {
                $err($f, ucfirst(str_replace('_', ' ', $f)) . ' "' . $row[$f] . '" is repeated in this file (row ' . $seen[$f][$v] . ').',
                     'Keep one row per ' . $f . '.', 'duplicate');
            }
            $seen[$f][$v] = ($seen[$f][$v] ?? count($seen[$f] ?? []) + 1);
        }
        // Entity-specific rules that need a lookup.
        if ($type === 'product') {
            $kind = strtolower((string) ($row['kind'] ?? ''));
            if ($kind !== '' && !in_array($kind, ['purchase', 'rental', 'both'], true)) {
                $err('kind', '"' . $row['kind'] . '" is not a valid kind.', 'Use purchase, rental or both.');
            }
        }
        // V2.4.001 — student profile rules. Missing values are already caught by
        // the required-column loop above and an unparseable date by the `dates`
        // loop, so these two add only what those cannot express. Both delegate to
        // the shared format_helper functions the Add Student form, the profile
        // update and the dashboard's incomplete-profile card all use — the rule
        // lives in exactly one place.
        if ($type === 'student') {
            $rawDob = $row['date_of_birth'] ?? '';
            $dob    = $rawDob === '' ? null : $this->normaliseDate($rawDob);
            // The zero date needs naming explicitly: normaliseDate() hands it to
            // strtotime(), which reads "0000-00-00" as year -1 and returns the
            // real-looking date -0001-11-30 — student_age() would then report an
            // age of 2000+ instead of null. to_datetime() already treats the zero
            // date as "no date", so rejecting it here keeps import agreeing with
            // student_age() and with the Profiles Incomplete predicate.
            $isZeroDate = in_array($rawDob, ['0000-00-00', '0000-00-00 00:00:00'], true);
            if ($isZeroDate || ($dob !== null && student_age($dob) === null)) {
                $err('date_of_birth', '"' . $rawDob . '" is not a usable date of birth.',
                     'Use a past date, formatted YYYY-MM-DD (e.g. 2014-12-10).');
            }
            $grade = $row['grade_level'] ?? '';
            if ($grade !== '' && !valid_grade_level($grade)) {
                $err('grade_level', '"' . $grade . '" is not a valid Grade / Class.',
                     'Use a whole number from 1 to 50.');
            }
        }
        if ($type === 'teacher') {
            $r = strtolower((string) ($row['role'] ?? ''));
            if ($r !== '' && !in_array($r, ['teacher', 'asst_teacher'], true)) {
                $err('role', '"' . $row['role'] . '" is not a valid role.', 'Use teacher or asst_teacher.');
            }
        }
        return $errors;
    }

    /** Non-blocking notes (§5 warnings). */
    private function warnRow(array $row, array $cfg): array
    {
        $w = [];
        if (array_key_exists('password', $row) && ($row['password'] ?? '') === '') {
            $w[] = 'No password supplied — the record is created without a portal login.';
        }
        if (array_key_exists('parent_email', $row) && ($row['parent_email'] ?? '') === '') {
            $w[] = 'No parent email — the parent will not be able to claim a portal account.';
        }
        return $w;
    }

    /**
     * Existing values per unique column, fetched once (§9 — no per-row lookup).
     *
     * @return array<string, array<string,bool>>
     */
    private function existingValues(array $cfg): array
    {
        $out = [];
        foreach ($cfg['unique'] as $field => [$table, $col]) {
            $rows = $this->db->table($table)->select($col)
                ->where('tenant_id', $this->tenantId)      // tenant-scoped: another
                ->where($col . ' IS NOT NULL', null, false) // tenant's email is not a clash
                ->get()->getResultArray();
            foreach ($rows as $r) {
                $v = strtolower(trim((string) $r[$col]));
                if ($v !== '') $out[$field][$v] = true;
            }
        }
        return $out;
    }

    // ── Persistence of a validated batch ────────────────────────────────────

    private function persistBatch(string $type, string $file, string $fileType, int $size, array $rows): int
    {
        $counts = ['valid' => 0, 'invalid' => 0, 'duplicate' => 0, 'warn' => 0];
        foreach ($rows as $r) {
            $counts[$r['status'] === 'valid' ? 'valid' : $r['status']] =
                ($counts[$r['status'] === 'valid' ? 'valid' : $r['status']] ?? 0) + 1;
            if ($r['warnings']) $counts['warn']++;
        }

        $this->db->table('nato_import_batches')->insert([
            'tenant_id'      => $this->tenantId,
            'entity_type'    => $type,
            'file_name'      => mb_substr($file, 0, 255),
            'file_type'      => $fileType,
            'file_size'      => $size,
            'total_rows'     => count($rows),
            'valid_rows'     => $counts['valid'],
            'invalid_rows'   => $counts['invalid'],
            'duplicate_rows' => $counts['duplicate'],
            'warning_rows'   => $counts['warn'],
            'status'         => 'validated',
            'actor_id'       => (int) session()->get('user_id') ?: null,
            'actor_name'     => session()->get('user_name') ?: null,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        $batchId = (int) $this->db->insertID();

        // Batched insert — one query per CHUNK rows, not one per row (§9).
        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
            $payload = [];
            foreach ($chunk as $r) {
                $payload[] = [
                    'batch_id'   => $batchId,
                    'tenant_id'  => $this->tenantId,
                    'row_number' => $r['row_number'],
                    'raw'        => json_encode($r['raw']),
                    'errors'     => $r['errors']   ? json_encode($r['errors'])   : null,
                    'warnings'   => $r['warnings'] ? json_encode($r['warnings']) : null,
                    'status'     => $r['status'],
                    'created_at' => date('Y-m-d H:i:s'),
                ];
            }
            $this->db->table('nato_import_rows')->insertBatch($payload);
        }

        AuditModel::record('import_validated', [
            'tenant_id'   => $this->tenantId,
            'entity_type' => $type,
            'entity_id'   => $batchId,
            'description' => 'Validated "' . $file . '" — ' . count($rows) . ' row(s), '
                           . $counts['valid'] . ' importable',
        ]);
        return $batchId;
    }

    // ── Step 3: preview ─────────────────────────────────────────────────────

    public function batch(int $batchId): ?array
    {
        $b = $this->db->table('nato_import_batches')
            ->where('id', $batchId)->where('tenant_id', $this->tenantId)   // tenant isolation
            ->get()->getRowArray();
        return $b ?: null;
    }

    /** @return array<int, array<string,mixed>> */
    public function rows(int $batchId, ?string $status = null, int $limit = 200): array
    {
        $b = $this->db->table('nato_import_rows')
            ->where('batch_id', $batchId)->where('tenant_id', $this->tenantId);
        if ($status !== null) $b->where('status', $status);
        $rows = $b->orderBy('row_number', 'ASC')->limit($limit)->get()->getResultArray();

        foreach ($rows as &$r) {
            $r['raw']      = json_decode((string) $r['raw'], true) ?: [];
            $r['errors']   = $r['errors']   ? (json_decode($r['errors'], true) ?: []) : [];
            $r['warnings'] = $r['warnings'] ? (json_decode($r['warnings'], true) ?: []) : [];
        }
        return $rows;
    }

    public function summary(int $batchId): ?array
    {
        $b = $this->batch($batchId);
        if (!$b) return null;

        $lim = null;
        $cfg = self::TYPES[$b['entity_type']] ?? null;
        if ($cfg && $cfg['limit']) {
            $l = $this->plans->checkLimit($this->tenantId, $cfg['limit']);
            $lim = ['unlimited' => $l['unlimited'], 'remaining' => $l['remaining'], 'max' => $l['max'], 'current' => $l['current']];
        }
        return [
            'batch'      => $b,
            'total'      => (int) $b['total_rows'],
            'valid'      => (int) $b['valid_rows'],
            'invalid'    => (int) $b['invalid_rows'],
            'duplicates' => (int) $b['duplicate_rows'],
            'warnings'   => (int) $b['warning_rows'],
            'plan_limit' => $lim,
        ];
    }

    // ── Step 4: import (valid rows only) ────────────────────────────────────

    /**
     * Commit the valid rows of a validated batch.
     *
     * @return array{ok:bool, imported:int, failed:int, skipped:int, message:string, errors:array}
     */
    public function import(int $batchId): array
    {
        $started = microtime(true);
        $b = $this->batch($batchId);
        if (!$b)                            return $this->fail('Import batch not found.');
        if ($b['status'] !== 'validated')   return $this->fail('This file has already been imported.');
        if (!$this->can($b['entity_type'])) return $this->fail('You do not have access to this import.');

        $type = $b['entity_type'];
        $cfg  = self::TYPES[$type];

        // Subscription expiry blocks creation for the whole run (reuses the same
        // gate the manual create screens use).
        if ($cfg['limit'] !== null) {
            $gate = $this->plans->canCreate($this->tenantId, $cfg['limit']);
            if (!$gate['allowed'] && $this->plans->isExpired($this->tenantId)) {
                return $this->fail($gate['reason']);
            }
        }

        // Plan headroom computed ONCE — canCreate() counts live, so calling it per
        // row would be a query per row (§9) and would still race with itself.
        $headroom = null;
        if ($cfg['limit'] !== null) {
            $l = $this->plans->checkLimit($this->tenantId, $cfg['limit']);
            $headroom = $l['unlimited'] ? null : (int) $l['remaining'];
        }

        $rows = $this->rows($batchId, 'valid', 5000);
        $imported = 0; $failed = 0; $skipped = 0; $errors = [];

        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
            foreach ($chunk as $r) {
                if ($headroom !== null && $imported >= $headroom) {
                    $skipped++;
                    $this->markRow((int) $r['id'], 'skipped', null,
                        [['field' => '_plan', 'message' => 'Plan limit reached.', 'fix' => 'Upgrade the plan, then re-import the remaining rows.', 'kind' => 'invalid']]);
                    continue;
                }
                try {
                    $id = $this->createOne($type, $r['raw']);
                    if ($id > 0) {
                        $imported++;
                        $this->markRow((int) $r['id'], 'imported', $id);
                    } else {
                        $failed++;
                        $errors[] = 'Row ' . $r['row_number'] . ': the record could not be created.';
                        $this->markRow((int) $r['id'], 'failed', null,
                            [['field' => '_row', 'message' => 'The record could not be created.', 'fix' => 'Check the values and retry this row.', 'kind' => 'invalid']]);
                    }
                } catch (\Throwable $e) {
                    $failed++;
                    $msg = $e->getMessage();
                    log_message('error', '[Import] row ' . $r['row_number'] . ': ' . $msg);
                    $errors[] = 'Row ' . $r['row_number'] . ': ' . $msg;
                    $this->markRow((int) $r['id'], 'failed', null,
                        [['field' => '_row', 'message' => $msg, 'fix' => 'Correct the row and re-import it.', 'kind' => 'invalid']]);
                }
            }
        }

        $status = $failed === 0 && $skipped === 0 ? 'imported' : ($imported === 0 ? 'failed' : 'partial');
        $this->db->table('nato_import_batches')->where('id', $batchId)->update([
            'imported_rows' => $imported,
            'failed_rows'   => $failed + $skipped,
            'status'        => $status,
            'duration_ms'   => (int) round((microtime(true) - $started) * 1000),
            'imported_at'   => date('Y-m-d H:i:s'),
        ]);

        AuditModel::record('import_completed', [
            'tenant_id'   => $this->tenantId,
            'entity_type' => $type,
            'entity_id'   => $batchId,
            'description' => 'Imported "' . $b['file_name'] . '" — ' . $imported . ' created, '
                           . $failed . ' failed, ' . $skipped . ' skipped (plan limit)',
        ]);

        return [
            'ok'       => $imported > 0,
            'imported' => $imported,
            'failed'   => $failed,
            'skipped'  => $skipped,
            'errors'   => array_slice($errors, 0, 20),
            'message'  => $imported . ' of ' . count($rows) . ' row(s) imported'
                        . ($failed  ? ', ' . $failed . ' failed' : '')
                        . ($skipped ? ', ' . $skipped . ' skipped (plan limit reached)' : '') . '.',
        ];
    }

    /**
     * Delegate the actual write to the module that owns it. Nothing here inserts
     * directly when a create service already exists (§6) — so search indexing,
     * code generation and password hashing all keep happening exactly once, in
     * the place that already does them.
     */
    private function createOne(string $type, array $row): int
    {
        return match ($type) {
            'student' => (new AdminStudentModel())->createStudent(
                [
                    'tenant_id'  => $this->tenantId,
                    'first_name' => $row['first_name'],
                    'last_name'  => $row['last_name'] ?? '',
                    'email'      => $row['email'],
                    'phone'      => $row['phone'] ?? null,
                    'uid'        => ($row['student_code'] ?? '') ?: null,
                    'password'   => ($row['password'] ?? '') ?: null,
                    'status'     => 'active',
                ],
                array_filter([
                    // The spreadsheet column is date_of_birth (what a human writes),
                    // but nato_students stores it as `dob` — AdminStudentModel::mapStudent
                    // intersects against its column list, so a wrong key here would be
                    // silently DROPPED rather than error.
                    'dob'          => $this->normaliseDate($row['date_of_birth'] ?? ''),
                    // V2.4.001 — already proven 1–50 by validateRow(); re-checked
                    // here so this writer can never persist an out-of-range grade
                    // regardless of how the row reached it.
                    'grade_level'  => valid_grade_level($row['grade_level'] ?? null)
                                          ? (int) $row['grade_level'] : null,
                    'gender'       => $row['gender'] ?? null,
                    'parent_name'  => $row['parent_name'] ?? null,
                    'parent_email' => $row['parent_email'] ?? null,
                    'parent_phone' => $row['parent_phone'] ?? null,
                    'address'      => $row['address'] ?? null,
                ], static fn ($v) => $v !== null && $v !== '')
            ),
            'teacher' => (new \App\Models\TeacherModel())->createTeacher(
                [
                    'tenant_id'  => $this->tenantId,
                    'first_name' => $row['first_name'],
                    'last_name'  => $row['last_name'] ?? '',
                    'email'      => $row['email'],
                    'phone'      => $row['phone'] ?? null,
                    'role'       => ($row['role'] ?? '') ?: 'teacher',
                    // Imported staff get a random password; they use "forgot password"
                    // to set their own. Never a predictable default.
                    'password'   => ($row['password'] ?? '') ?: bin2hex(random_bytes(9)),
                    'status'     => 'active',
                ],
                []
            ),
            'product' => $this->createProduct($row),
            'event'   => (new \App\Models\NatoEventModel())->createEvent([
                'tenant_id'   => $this->tenantId,
                'name'        => $row['name'],
                'type'        => ($row['type'] ?? '') ?: 'other',
                'event_date'  => $this->normaliseDate($row['event_date']),
                'venue'       => $row['venue'] ?? null,
                'description' => $row['description'] ?? null,
                'start_time'  => ($row['start_time'] ?? '') ?: null,
                'end_time'    => ($row['end_time'] ?? '') ?: null,
                'status'      => ($row['status'] ?? '') ?: 'planning',
                'created_by'  => (int) session()->get('user_id') ?: null,
            ]),
            default => 0,
        };
    }

    /** ProductModel has no create method — use its own allowedFields insert. */
    private function createProduct(array $row): int
    {
        $m = new \App\Models\ProductModel();
        $m->insert([
            'tenant_id'        => $this->tenantId,
            'name'             => $row['name'],
            'kind'             => strtolower($row['kind']),
            'sku'              => ($row['sku'] ?? '') ?: null,
            'category'         => $row['category'] ?? null,
            'description'      => $row['description'] ?? null,
            'price'            => (float) ($row['price'] ?? 0),
            'rental_fee'       => (float) ($row['rental_fee'] ?? 0),
            'security_deposit' => (float) ($row['security_deposit'] ?? 0),
            // Spreadsheet column is stock_qty; nato_products stores `quantity`.
            // ProductModel::$allowedFields would silently drop the wrong key.
            'quantity'         => (int) ($row['stock_qty'] ?? 0),
            'status'           => 1,
        ]);
        $id = (int) $m->getInsertID();
        if ($id > 0) SearchIndexService::index('product', $id);
        return $id;
    }

    private function markRow(int $rowId, string $status, ?int $entityId = null, ?array $errors = null): void
    {
        $set = ['status' => $status, 'entity_id' => $entityId];
        if ($errors !== null) $set['errors'] = json_encode($errors);
        $this->db->table('nato_import_rows')->where('id', $rowId)->update($set);
    }

    // ── §7 history / §8 error report ────────────────────────────────────────

    public function history(int $limit = 100): array
    {
        return $this->db->table('nato_import_batches')
            ->where('tenant_id', $this->tenantId)
            ->orderBy('created_at', 'DESC')->limit($limit)
            ->get()->getResultArray();
    }

    /** Failed/invalid rows as CSV: original row + error + suggested fix (§8). */
    public function errorReport(int $batchId): ?string
    {
        $b = $this->batch($batchId);
        if (!$b) return null;

        $rows = $this->db->table('nato_import_rows')
            ->where('batch_id', $batchId)->where('tenant_id', $this->tenantId)
            ->whereIn('status', ['invalid', 'duplicate', 'failed', 'skipped'])
            ->orderBy('row_number', 'ASC')->get()->getResultArray();
        if ($rows === []) return null;

        // Columns of the original file, recovered from the stored rows.
        $cols = [];
        foreach ($rows as $r) {
            foreach (array_keys(json_decode((string) $r['raw'], true) ?: []) as $k) $cols[$k] = true;
        }
        $cols = array_keys($cols);

        $out = fopen('php://temp', 'r+');
        fputcsv($out, array_merge(['row'], $cols, ['error', 'suggested_fix']), ',', '"', '');
        foreach ($rows as $r) {
            $raw  = json_decode((string) $r['raw'], true) ?: [];
            $errs = json_decode((string) $r['errors'], true) ?: [];
            $line = [$r['row_number']];
            foreach ($cols as $c) $line[] = $raw[$c] ?? '';
            $line[] = implode(' | ', array_column($errs, 'message'));
            $line[] = implode(' | ', array_column($errs, 'fix'));
            fputcsv($out, $line, ',', '"', '');
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);
        return $csv;
    }

    /** Sample template for a type (§3). */
    public function template(string $type): ?string
    {
        if (!self::isValidType($type)) return null;
        $cfg  = self::TYPES[$type];
        $cols = array_merge($cfg['required'], $cfg['optional']);

        $samples = [
            // Order must match required + optional above:
            // first_name, date_of_birth, grade_level, last_name, email, phone,
            // student_code, gender, parent_name, parent_email, parent_phone, address, password
            'student' => ['Ada', '2014-12-10', '7', 'Lovelace', 'ada@example.com', '5551234567', '',
                          'female', 'Anne Byron', 'anne@example.com', '5559876543', '12 Main St', ''],
            'teacher' => ['Grace', 'grace@example.com', 'Hopper', '5551112222', 'teacher', ''],
            'product' => ['Practice Saree', 'purchase', 'SAR-001', 'costume', 'Cotton practice saree', '45.00', '0', '0', '20'],
            'event'   => ['Spring Recital', '2026-05-16', 'recital', 'Main Auditorium', 'Annual spring showcase', '18:00', '20:00', 'planning'],
        ];

        $out = fopen('php://temp', 'r+');
        fputcsv($out, $cols, ',', '"', '');
        $sample = $samples[$type] ?? [];
        // Pad/trim the sample to the column count so the template always lines up.
        $sample = array_slice(array_pad($sample, count($cols), ''), 0, count($cols));
        fputcsv($out, $sample, ',', '"', '');
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);
        return $csv;
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    /** Accepts the formats humans actually type; returns Y-m-d or null. */
    public function normaliseDate(string $v): ?string
    {
        $v = trim($v);
        if ($v === '') return null;

        foreach (['Y-m-d', 'Y-m-d H:i', 'd/m/Y', 'm/d/Y', 'd-m-Y', 'd M Y', 'j M Y', 'Y/m/d'] as $fmt) {
            $d = \DateTime::createFromFormat($fmt, $v);
            if ($d && $d->format($fmt) === $v) return $d->format('Y-m-d');
        }
        $ts = strtotime($v);
        return $ts !== false ? date('Y-m-d', $ts) : null;
    }

    private function fail(string $msg): array
    {
        return ['ok' => false, 'imported' => 0, 'failed' => 0, 'skipped' => 0, 'errors' => [$msg], 'message' => $msg];
    }
}
