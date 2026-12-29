<?php

namespace App\Libraries;

/**
 * EmailTemplate — enterprise-quality, mobile-responsive, school-branded email
 * builder. Single source of truth for header/footer/buttons/branding so every
 * NATOPERA email looks consistent.
 *
 * Usage:
 *   $brand = EmailTemplate::brandFor($tenantId);   // logo + name + colour
 *   $html  = EmailTemplate::build([
 *       'school'    => $brand,
 *       'title'     => 'Payment received',
 *       'intro'     => 'We have received your payment. Thank you!',
 *       'rows'      => ['Amount' => '$50.00', 'Method' => 'Card'],
 *       'cta'       => ['label' => 'View My Fees', 'url' => base_url('student/fees')],
 *       'note'      => 'This is an automated receipt.',
 *       'preheader' => 'Receipt for your NATOPERA payment',
 *   ]);
 *
 * The master shell (wrap) is also what EmailService uses to brand every email,
 * so callers can pass just a content fragment and still get full branding.
 */
class EmailTemplate
{
    /** Resolve a school's branding (logo, name, colour, address) from nato_tenants. */
    public static function brandFor(?int $tenantId): array
    {
        $brand = [
            'name'    => 'NATOPERA',
            'logo'    => null,
            'address' => null,
            'website' => null,
            'color'   => '#111111',
            'color2'  => '#2b2f36',
        ];
        if ($tenantId) {
            $t = \Config\Database::connect()->table('nato_tenants')
                ->select('name, logo, address, city, website')->where('id', $tenantId)->get()->getRowArray();
            if ($t) {
                $brand['name'] = $t['name'] ?: 'NATOPERA';
                if (!empty($t['logo']) && is_file(FCPATH . ltrim((string) $t['logo'], '/'))) {
                    $brand['logo'] = base_url($t['logo']);
                }
                $brand['address'] = trim(implode(', ', array_filter([$t['address'] ?? '', $t['city'] ?? '']))) ?: null;
                $brand['website'] = $t['website'] ?: null;
            }
        }
        return $brand;
    }

    /**
     * Resolve a student's identity for the student/parent email footer block.
     *
     * SINGLE source of the identity lookup — every student/parent-facing email
     * reads through here so the three fields can never disagree between screens.
     * Reads ONLY from nato_students:
     *     name              <- first_name + last_name
     *     student_login_id  <- nato_students.student_login_id
     *     parent_email      <- nato_students.parent_email
     *
     * Returns null when the student cannot be resolved, so callers degrade to
     * "no block" rather than rendering blanks. Never returns credentials.
     *
     * @param int|null $studentId nato_students.id
     */
    public static function studentIdentity(?int $studentId): ?array
    {
        if (!$studentId) {
            return null;
        }
        static $cache = [];
        if (array_key_exists($studentId, $cache)) {
            return $cache[$studentId];
        }

        $s = \Config\Database::connect()->table('nato_students')
            ->select('first_name, last_name, student_login_id, parent_email')
            ->where('id', $studentId)->get()->getRowArray();

        if (!$s) {
            return $cache[$studentId] = null;
        }

        return $cache[$studentId] = [
            'name'             => trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? '')),
            'student_login_id' => $s['student_login_id'] ?? null,
            'parent_email'     => $s['parent_email'] ?? null,
        ];
    }

    /**
     * Standard "who this email is about" block appended to every student/parent
     * -facing email (V3.3.000).
     *
     * Presentation only — it neither selects nor alters recipients. Accepts
     * either a nato_students.id or an already-resolved array from
     * studentIdentity(). Renders nothing when identity cannot be resolved.
     *
     * NOTE: never render passwords or tokens here. Login ID is an identifier,
     * not a credential.
     *
     * @param int|array|null $student student id, or ['name','student_login_id','parent_email']
     */
    public static function studentIdentityBlock($student): string
    {
        $id = is_array($student) ? $student : self::studentIdentity($student === null ? null : (int) $student);
        if (!$id) {
            return '';
        }

        $rows = array_filter([
            'Student Name'           => !empty($id['name'])             ? esc($id['name'])             : null,
            'Student Login ID'       => !empty($id['student_login_id']) ? esc($id['student_login_id']) : null,
            'Registered Parent Email' => !empty($id['parent_email'])    ? esc($id['parent_email'])     : null,
        ]);
        if (!$rows) {
            return '';
        }

        return self::paragraph('<strong style="font-size:15px;color:#111111;">Student Details</strong>')
            . self::infoTable($rows)
            . self::panel(
                'This is the registered email address for this student. All student-related emails, '
                . 'including reminders, approvals, payment notifications, enrollment notifications, and '
                . 'other student portal communications, will be sent to this email address.',
                '#0ea5e9',
                '#f0f9ff'
            );
    }

    // ── Reusable components ────────────────────────────────────────────────

    /** Bulletproof CTA button (table-based for Outlook). */
    public static function button(string $label, string $url, ?string $color = null): string
    {
        $color = $color ?: '#0ea5e9';
        $url   = esc($url, 'attr');
        return '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0;"><tr><td align="center" bgcolor="' . $color . '" style="border-radius:10px;">'
            . '<a href="' . $url . '" target="_blank" style="display:inline-block;padding:13px 26px;font-family:Segoe UI,Helvetica,Arial,sans-serif;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:10px;background:' . $color . ';">'
            . esc($label) . '</a></td></tr></table>';
    }

    /** Key/value info table (e.g. credentials, receipt details). */
    public static function infoTable(array $rows): string
    {
        if (!$rows) {
            return '';
        }
        $tr = '';
        foreach ($rows as $k => $v) {
            $tr .= '<tr>'
                . '<td style="padding:7px 14px 7px 0;color:#8a8f9c;font-size:13px;white-space:nowrap;vertical-align:top;">' . esc((string) $k) . '</td>'
                . '<td style="padding:7px 0;color:#111111;font-size:14px;font-weight:600;">' . $v . '</td>'
                . '</tr>';
        }
        return '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:6px 0 4px;background:#f6f9fc;border:1px solid #eaf2f7;border-radius:10px;padding:6px 14px;border-collapse:separate;">'
            . '<tr><td style="padding:8px 14px;"><table role="presentation" cellpadding="0" cellspacing="0" width="100%">' . $tr . '</table></td></tr></table>';
    }

    /** A coloured callout panel (e.g. status / warning). */
    public static function panel(string $html, string $accent = '#0ea5e9', string $bg = '#f0f9ff'): string
    {
        return '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:14px 0;"><tr>'
            . '<td style="background:' . $bg . ';border-left:4px solid ' . $accent . ';border-radius:8px;padding:12px 16px;font-size:14px;line-height:1.6;color:#374151;">'
            . $html . '</td></tr></table>';
    }

    public static function paragraph(string $html): string
    {
        return '<p style="margin:0 0 14px;font-size:14px;line-height:1.65;color:#374151;">' . $html . '</p>';
    }

    /**
     * Per-class detail block for enrollment / semester-ready emails (V2.0.011).
     * SINGLE source of the class-summary layout so Manual Enrollment and the
     * "Notify Parents" action never duplicate presentation. Each $row may carry:
     *   class_name, semester_name, teacher_name, location_name, schedule_day,
     *   start_time, end_time, start_date, fee, due_date.
     * Values are escaped here (infoTable treats values as raw HTML).
     */
    public static function classSummaryBlock(array $classRows): string
    {
        $dow = ['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun'];
        $out = '';
        foreach ($classRows as $c) {
            $days  = array_filter(array_map('trim', explode(',', strtolower((string) ($c['schedule_day'] ?? '')))));
            $sched = implode(', ', array_map(static fn ($d) => $dow[$d] ?? ucfirst($d), $days));
            if (!empty($c['start_time'])) {
                $sched = trim($sched . ' · ' . date('g:i A', strtotime($c['start_time']))
                    . (!empty($c['end_time']) ? '–' . date('g:i A', strtotime($c['end_time'])) : ''), ' ·');
            }
            $teacher = trim((string) ($c['teacher_name'] ?? ''));
            $fee     = (isset($c['fee']) && $c['fee'] !== null && (float) $c['fee'] > 0)
                ? '$' . number_format((float) $c['fee'], 2) : null;

            $rows = array_filter([
                'Semester' => !empty($c['semester_name']) ? esc($c['semester_name']) : null,
                'Teacher'  => $teacher !== '' ? esc($teacher) : null,
                'Location' => !empty($c['location_name']) ? esc($c['location_name']) : null,
                'Schedule' => $sched !== '' ? esc($sched) : null,
                'Starts'   => !empty($c['start_date']) ? esc(date('M j, Y', strtotime($c['start_date']))) : null,
                'Ends'     => !empty($c['end_date']) ? esc(date('M j, Y', strtotime($c['end_date']))) : null,
                'Fee'      => $fee,
                'Due date' => !empty($c['due_date']) ? esc(date('M j, Y', strtotime($c['due_date']))) : null,
            ]);
            $out .= self::paragraph('<strong style="font-size:15px;color:#111111;">' . esc($c['class_name'] ?? 'Class') . '</strong>');
            $out .= self::infoTable($rows);
        }
        return $out;
    }

    // ── High-level builder ─────────────────────────────────────────────────

    /**
     * Compose a standard branded email from parts.
     * @param array $o school, title, greeting, intro, rows, cta(label,url), panel, note, preheader, body(raw html),
     *                 identity (nato_students.id or array — renders the standard student identity block)
     */
    public static function build(array $o): string
    {
        $school = $o['school'] ?? self::brandFor(null);
        $body   = '';

        if (!empty($o['greeting'])) $body .= self::paragraph(esc($o['greeting']));
        if (!empty($o['intro']))    $body .= self::paragraph($o['intro']);   // intro may be pre-escaped/HTML
        if (!empty($o['rows']))     $body .= self::infoTable($o['rows']);
        if (!empty($o['panel']))    $body .= self::panel($o['panel'], '#0ea5e9');
        if (!empty($o['body']))     $body .= $o['body'];
        if (!empty($o['cta']['url'])) $body .= self::button($o['cta']['label'] ?? 'Open', $o['cta']['url'], $school['color']);
        // V3.3.000 — standard student identity block, after the CTA so the primary
        // action stays prominent. Renders nothing unless 'identity' is supplied.
        if (!empty($o['identity'])) $body .= self::studentIdentityBlock($o['identity']);
        if (!empty($o['note']))     $body .= '<p style="margin:14px 0 0;font-size:12px;line-height:1.6;color:#000;">' . esc($o['note']) . '</p>';

        return self::wrap($school, $o['title'] ?? '', $body, $o['preheader'] ?? '');
    }

    // ── Master responsive shell (header + body + footer) ───────────────────

    public static function wrap(array $school, string $title, string $bodyHtml, string $preheader = ''): string
    {
        $name  = esc($school['name'] ?? 'NATOPERA');
        $color = $school['color'] ?? '#111111';
        $color2 = $school['color2'] ?? '#2b2f36';
        $link  = '#0369a1';
        $year  = date('Y');
        $title = esc($title);

        // Header brand: logo image if available, else the school name as text.
        $brandBlock = !empty($school['logo'])
            ? '<img src="' . esc($school['logo'], 'attr') . '" alt="' . $name . '" height="40" style="height:40px;max-height:48px;width:auto;display:block;border:0;">'
            : '<span style="color:#ffffff;font-size:20px;font-weight:800;letter-spacing:.3px;">' . $name . '</span>';

        $footerBits = array_filter([
            !empty($school['address']) ? esc($school['address']) : null,
            !empty($school['website']) ? '<a href="' . esc($school['website'], 'attr') . '" style="color:#000;">' . esc($school['website']) . '</a>' : null,
        ]);
        $footerLine = $footerBits ? implode(' &nbsp;·&nbsp; ', $footerBits) . '<br>' : '';

        $pre = $preheader !== ''
            ? '<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;height:0;width:0;">' . esc($preheader) . '</div>'
            : '';

        return <<<HTML
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="x-apple-disable-message-reformatting">
<title>{$title}</title>
<style>
  @media only screen and (max-width:600px){
    .ed-card{width:100%!important;border-radius:0!important;}
    .ed-pad{padding-left:22px!important;padding-right:22px!important;}
  }
  body{margin:0;padding:0;background:#eef0f6;}
  a{color:{$link};}
</style>
</head>
<body style="margin:0;padding:0;background:#eef0f6;font-family:Segoe UI,Helvetica,Arial,sans-serif;">
{$pre}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef0f6;padding:26px 12px;">
  <tr><td align="center">
    <table role="presentation" width="600" cellpadding="0" cellspacing="0" class="ed-card" style="max-width:600px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 2px 14px rgba(60, 128, 160,.10);">
      <!-- header -->
      <tr><td class="ed-pad" style="background:linear-gradient(135deg,{$color},{$color2});padding:24px 32px;" bgcolor="{$color}">
        {$brandBlock}
      </td></tr>
      <!-- title + body -->
      <tr><td class="ed-pad" style="padding:30px 32px 10px;">
        <h1 style="margin:0 0 16px;font-size:19px;font-weight:800;color:#111111;">{$title}</h1>
        {$bodyHtml}
      </td></tr>
      <!-- footer -->
      <tr><td class="ed-pad" style="padding:18px 32px 28px;">
        <hr style="border:none;border-top:1px solid #eee;margin:6px 0 14px;">
        <p style="margin:0;font-size:11px;line-height:1.6;color:#000;">
          {$footerLine}
          This is an automated message from <strong style="color:#000;">{$name}</strong>, sent via NATOPERA. &copy; {$year}.
        </p>
      </td></tr>
    </table>
    <p style="margin:14px 0 0;font-size:11px;color:#b6bccb;">Powered by NATOPERA · Performing Arts Management</p>
  </td></tr>
</table>
</body></html>
HTML;
    }
}
