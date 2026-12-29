<?php

namespace App\Services;

use App\Libraries\EmailService;
use App\Libraries\EmailTemplate;
use App\Models\AuditModel;
use App\Models\RegistrationEmailLogModel;
use App\Models\SchoolRegistrationRequestModel;

/**
 * School registration emails — the ONE composer/sender for the registration lifecycle.
 *
 *   OTP verification          → RegistrationOtpService (calls composeOtp(); never logged — it carries a code)
 *   registration.submitted    → notifySubmitted(): confirmation to the school's verified email
 *                               + "New School Registration Received" alert to Config\Registration::$reviewNotifyEmail
 *   registration.approved     → notifyApproved():  approval notice to the school's contact email (no credentials)
 *   registration.rejected     → notifyRejected():  rejection notice (+ public rejection_reason, never internal notes)
 *   school.provisioned        → InvitationService → composeWelcome(): activation link + sign-in steps to admin_email
 *
 * Sends through the EXISTING EmailService / EmailTemplate (NATOPERA brand). Every send goes
 * through deliver(): a UNIQUE dedupe key in nato_registration_email_log makes replays a no-op,
 * records sent / failed / skipped (email not configured), and lets a Super Admin retry.
 * Callers run AFTER their transaction commits; a mail failure never undoes a state change.
 *
 * Escaping: EmailService::send() runs html_entity_decode() on the body, so esc() alone would let
 * "&lt;" become "<" again. Applicant values have angle brackets removed BEFORE escaping (see h()).
 */
class RegistrationNotificationService
{
    public const KIND_SUBMITTED  = 'submitted';
    public const KIND_REVIEW     = 'review_alert';
    public const KIND_APPROVED   = 'approved';
    public const KIND_REJECTED   = 'rejected';
    public const KIND_ACTIVATION = 'activation';

    public const KIND_LABELS = [
        self::KIND_SUBMITTED  => 'Registration submitted (to school)',
        self::KIND_REVIEW     => 'New registration alert (to support)',
        self::KIND_APPROVED   => 'Approval notice (to school)',
        self::KIND_REJECTED   => 'Rejection notice (to school)',
        self::KIND_ACTIVATION => 'Welcome & activation (to administrator)',
    ];

    private RegistrationEmailLogModel $log;

    public function __construct()
    {
        $this->log = new RegistrationEmailLogModel();
    }

    // ═════════════════════════════════════════════════════════════════════
    // Event handlers (never throw)
    // ═════════════════════════════════════════════════════════════════════

    /**
     * registration.submitted — confirmation to the applicant + review alert to support.
     * Returns whether the review alert was accepted (kept for existing callers).
     */
    public function notifySubmitted(int $requestId): bool
    {
        $row = (new SchoolRegistrationRequestModel())->findAny($requestId);
        if ($row === null) {
            return false;
        }

        $this->safely(fn () => $this->deliver($requestId, self::KIND_SUBMITTED, 'req:' . $requestId . ':submitted',
            (string) $row['email'], $this->composeSubmitted($row)));

        $review = $this->safely(fn () => $this->deliver($requestId, self::KIND_REVIEW, 'req:' . $requestId . ':review_alert',
            (string) config('Registration')->reviewNotifyEmail, $this->compose($row)));

        return ($review['status'] ?? '') === 'sent';
    }

    /** registration.approved — approval notice to the school contact email. */
    public function notifyApproved(int $requestId): array
    {
        return $this->safely(fn () => $this->decision($requestId, self::KIND_APPROVED));
    }

    /** registration.rejected — rejection notice to the school contact email. */
    public function notifyRejected(int $requestId): array
    {
        return $this->safely(fn () => $this->decision($requestId, self::KIND_REJECTED));
    }

    /**
     * Super Admin "Retry" for a failed / skipped email. Re-composes from the CURRENT request
     * (same dedupe key, so a retry can never produce a second copy of a sent email).
     * Activation emails are retried with "Resend invite" (a fresh one-time link), not here.
     */
    public function retry(int $logId): array
    {
        $entry = $this->log->find($logId);
        if ($entry === null || empty($entry['registration_request_id'])) {
            return ['status' => 'error', 'message' => 'Email record not found.'];
        }
        if ($entry['status'] === 'sent') {
            return ['status' => 'already_sent', 'message' => 'That email was already delivered.'];
        }
        $id  = (int) $entry['registration_request_id'];
        $row = (new SchoolRegistrationRequestModel())->findAny($id);
        if ($row === null) {
            return ['status' => 'error', 'message' => 'Registration request not found.'];
        }

        $msg = match ($entry['kind']) {
            self::KIND_SUBMITTED => $this->composeSubmitted($row),
            self::KIND_REVIEW    => $this->compose($row),
            self::KIND_APPROVED  => $row['status'] === SchoolRegistrationRequestModel::STATUS_APPROVED
                                    || $row['status'] === SchoolRegistrationRequestModel::STATUS_PROVISIONED ? $this->composeApproved($row) : null,
            self::KIND_REJECTED  => $row['status'] === SchoolRegistrationRequestModel::STATUS_REJECTED ? $this->composeRejected($row) : null,
            default              => null,
        };
        if ($msg === null) {
            return ['status' => 'error', 'message' => $entry['kind'] === self::KIND_ACTIVATION
                ? 'Use "Resend invite" to send a fresh activation link.'
                : 'The request is no longer in a state where this email applies.'];
        }
        $to = $entry['kind'] === self::KIND_REVIEW ? (string) config('Registration')->reviewNotifyEmail : (string) $row['email'];

        $res = $this->deliver($id, (string) $entry['kind'], (string) $entry['dedupe_key'], $to, $msg);
        $res['message'] = match ($res['status']) {
            'sent'    => 'Email sent to ' . $to . '.',
            'skipped' => 'Email is not configured — nothing was sent.',
            'failed'  => 'The email provider did not accept the message. Try again later.',
            default   => 'That email is already being sent or was delivered.',
        };
        return $res;
    }

    /** Approved / rejected notice: only while the request is still in that state, once per decision. */
    private function decision(int $requestId, string $kind): array
    {
        $row = (new SchoolRegistrationRequestModel())->findAny($requestId);
        if ($row === null) {
            return ['status' => 'not_found'];
        }
        $isApproval = $kind === self::KIND_APPROVED;
        $want       = $isApproval ? SchoolRegistrationRequestModel::STATUS_APPROVED : SchoolRegistrationRequestModel::STATUS_REJECTED;
        if ($row['status'] !== $want) {
            return ['status' => 'stale'];                     // replayed after reopen/provision — say nothing
        }
        $at  = (string) ($isApproval ? ($row['approved_at'] ?? '') : ($row['rejected_at'] ?? ''));
        // Don't repeat the same decision: if the last decision email already said the same thing, skip.
        $last = $this->log->latestOfKinds($requestId, [self::KIND_APPROVED, self::KIND_REJECTED]);
        if ($last !== null && $last['kind'] === $kind && $last['status'] === 'sent'
            && $last['dedupe_key'] !== 'req:' . $requestId . ':' . $kind . ':' . $at) {
            return ['status' => 'duplicate'];
        }

        return $this->deliver($requestId, $kind, 'req:' . $requestId . ':' . $kind . ':' . $at, (string) $row['email'],
            $isApproval ? $this->composeApproved($row) : $this->composeRejected($row));
    }

    // ═════════════════════════════════════════════════════════════════════
    // Delivery — claim → send → record. Never logs bodies, codes or links.
    // ═════════════════════════════════════════════════════════════════════

    /**
     * @param array{subject:string, html:string, text:string} $msg
     * @return array{status:string}  sent | failed | skipped | duplicate
     */
    public function deliver(?int $requestId, string $kind, string $dedupeKey, string $to, array $msg): array
    {
        $claim = $this->log->claim($requestId, $kind, $dedupeKey, $to, $msg['subject']);
        if (! $claim['ok']) {
            return ['status' => 'duplicate', 'reason' => $claim['reason']];
        }

        $mail = new EmailService();
        if (! $mail->isConfigured()) {
            $this->log->finish($claim['id'], 'skipped', 'email is not configured');
            $status = 'skipped';
        } else {
            try {
                $ok = $mail->send($to, $msg['subject'], $msg['html'], ['wrap' => false, 'text' => $msg['text']]);
            } catch (\Throwable $e) {
                $ok = false;
                log_message('error', 'Registration email "' . $kind . '" failed (' . get_class($e) . ') for request ' . ($requestId ?? '-'));
            }
            $status = $ok ? 'sent' : 'failed';
            $this->log->finish($claim['id'], $status, $ok ? null : 'provider did not accept the message');
        }

        AuditModel::record('school_registration_email', [
            'entity_type' => 'school_registration_request',
            'entity_id'   => $requestId,
            'description' => (self::KIND_LABELS[$kind] ?? $kind) . ' → ' . $to . ' — ' . strtoupper($status),
        ]);

        return ['status' => $status, 'log_id' => $claim['id']];
    }

    private function safely(callable $fn): array
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            log_message('error', 'RegistrationNotificationService failed (' . get_class($e) . ')');
            return ['status' => 'failed'];
        }
    }

    // ═════════════════════════════════════════════════════════════════════
    // Composers (pure — also what the tests read)
    // ═════════════════════════════════════════════════════════════════════

    /** OTP verification email (sent by RegistrationOtpService). */
    public static function composeOtp(string $contactName, string $otp, int $minutes): array
    {
        $name = self::one($contactName);
        return self::render(RegistrationOtpService::SUBJECT, 'Verify your email address',
            'Your NATOPERA school registration verification code', [
                ['p', $name !== '' ? 'Dear ' . $name . ',' : 'Hello,'],
                ['p', 'Thank you for choosing NATOPERA!'],
                ['p', 'To continue with your school registration, please verify your email address using the One-Time Password (OTP) below.'],
                ['h', 'Your verification code:'],
                ['code', preg_replace('/\D/', '', $otp)],
                ['panel', 'This OTP is valid for ' . $minutes . ' minutes. Please do not share this code with anyone.'],
                ['p', 'If you did not initiate this registration, you can safely ignore this email.'],
                ['sign', 'NATOPERA Team'],
            ]);
    }

    /** Registration submitted — to the school's verified email. No credentials. */
    public function composeSubmitted(array $row): array
    {
        $contact = self::contactName($row);
        return self::render('NATOPERA – School Registration Submitted Successfully', 'School Registration Submitted',
            'We received your NATOPERA school registration', [
                ['p', 'Dear ' . ($contact !== '' ? $contact : 'Applicant') . ','],
                ['p', 'Congratulations! Your school registration has been successfully submitted to NATOPERA.'],
                ['p', 'Your email address has been verified, and your registration details have been received by our administration team.'],
                ['h', 'Registration Details'],
                ['rows', [
                    'School Name'            => $row['school_name'] ?? '',
                    'Contact Person'         => $contact,
                    'Registered Email'       => $row['email'] ?? '',
                    'Email Verified'         => ! empty($row['email_verified_at']) ? 'Yes — ' . self::when($row['email_verified_at']) : 'Yes',
                    'Registration Reference' => $row['reference_code'] ?? '',
                    'Submitted'              => self::when($row['created_at'] ?? null),
                    'Status'                 => 'Pending Admin Approval',
                ]],
                ['h', 'What happens next?'],
                ['ol', [
                    'Our administration team will review your registration.',
                    'Once approved, your NATOPERA school account will be created.',
                    'You will receive a welcome email with your account activation link and login instructions.',
                ]],
                ['panel', 'Please wait for our approval notification before attempting to log in.'],
                ['p', 'Thank you for choosing NATOPERA!'],
                ['sign', 'NATOPERA Administration Team'],
            ]);
    }

    /** "New School Registration Received" — to the review inbox (support@natopera.com). */
    public function compose(array $row): array
    {
        $cfg   = config('Registration');
        $notes = json_decode((string) ($row['review_notes'] ?? ''), true);
        $type  = $cfg->schoolTypes[is_array($notes) ? (string) ($notes['school_type'] ?? '') : ''] ?? '';
        $phone = trim(($row['phone_country_code'] ?? '') . ' ' . ($row['phone'] ?? ''));
        $place = implode(', ', array_filter([$row['city'] ?? '', $row['state'] ?? '', $row['country'] ?? '']));
        $link  = base_url('admin/school-registrations/view/' . (int) $row['id']);

        $rows = ['School Name' => $row['school_name'] ?? ''];
        if ($type !== '') {
            $rows['School Type'] = $type;
        }
        $rows += [
            'Contact Person'         => self::contactName($row),
            'School Email'           => $row['email'] ?? '',
            'Email Verified'         => ! empty($row['email_verified_at']) ? 'Yes — one-time code, ' . self::when($row['email_verified_at']) : 'No',
            'Phone'                  => $phone,
            'Location'               => $place,
        ];
        if (! empty($row['website'])) {
            $rows['Website'] = $row['website'];
        }
        $rows += [
            'Registration Reference' => $row['reference_code'] ?? '',
            'Submitted Date'         => self::when($row['created_at'] ?? null),
            'Status'                 => 'Pending Approval',
        ];

        $msg = self::render('New School Registration Received – ' . mb_substr(self::one($row['school_name'] ?? ''), 0, 80),
            'New School Registration Received', self::one($row['school_name'] ?? 'A school') . ' has registered on NATOPERA', [
                ['p', 'Hello NATOPERA Administration Team,'],
                ['p', 'A new school has successfully completed registration and verified its email address.'],
                ['h', 'School Registration Details'],
                ['rows', $rows],
                ['p', 'Please log in to the Super Admin portal to review and approve or reject this registration.'],
                ['cta', 'Review Registration', $link],
                ['url', $link, 'Review Registration'],
                ['note', 'The link requires a Super Admin sign-in. The school is not active until it is approved and provisioned.'],
                ['sign', 'NATOPERA Registration System', false],
            ]);
        $msg['to'] = (string) $cfg->reviewNotifyEmail;
        return $msg;
    }

    /** Approval notice — to the school contact email. Explains provisioning is next; no credentials. */
    public function composeApproved(array $row): array
    {
        $contact = self::contactName($row);
        $school  = self::one($row['school_name'] ?? '');
        return self::render('NATOPERA – School Registration Approved – ' . mb_substr($school, 0, 80), 'Your School Registration Is Approved',
            'Good news — ' . $school . ' has been approved on NATOPERA', [
                ['p', 'Dear ' . ($contact !== '' ? $contact : 'Applicant') . ','],
                ['p', 'Good news! Your school registration has been approved by the NATOPERA administration team.'],
                ['h', 'Registration Details'],
                ['rows', [
                    'School Name'            => $row['school_name'] ?? '',
                    'Registration Reference' => $row['reference_code'] ?? '',
                    'Application Status'     => 'Approved — account setup in progress',
                ]],
                ['h', 'What happens next?'],
                ['ol', [
                    'We are now setting up your NATOPERA school account.',
                    'Your school administrator will receive a separate welcome email with a secure account activation link and sign-in instructions.',
                    'The activation link lets the administrator set their own password — NATOPERA never sends passwords by email.',
                ]],
                ['panel', 'No action is needed right now. Please wait for the welcome email before trying to sign in.'],
                ['p', 'Thank you for choosing NATOPERA!'],
                ['sign', 'NATOPERA Administration Team'],
            ]);
    }

    /** Rejection notice — public rejection_reason only, never internal reviewer notes. */
    public function composeRejected(array $row): array
    {
        $contact = self::contactName($row);
        $reason  = trim((string) ($row['rejection_reason'] ?? ''));
        $rows    = [
            'School Name'            => $row['school_name'] ?? '',
            'Registration Reference' => $row['reference_code'] ?? '',
            'Application Status'     => 'Not Approved',
        ];
        if ($reason !== '') {
            $rows['Reason'] = $reason;
        }
        return self::render('NATOPERA – School Registration Status – ' . mb_substr(self::one($row['school_name'] ?? ''), 0, 80),
            'School Registration Update', 'An update on your NATOPERA school registration', [
                ['p', 'Dear ' . ($contact !== '' ? $contact : 'Applicant') . ','],
                ['p', 'Thank you for your interest in NATOPERA.'],
                ['p', 'After reviewing your school registration, we regret to inform you that your application has not been approved at this time.'],
                ['h', 'Registration Details'],
                ['rows', $rows],
                ['p', 'If you need clarification or would like assistance with your registration, please contact our support team at ' . self::support() . '.'],
                ['p', 'Thank you for your understanding.'],
                ['sign', 'NATOPERA Administration Team'],
            ]);
    }

    /**
     * Welcome + activation — to admin_email (InvitationService). Never contains a password.
     *
     * @param array{school_name:string, admin_name:string, admin_email:string, activation_url:string, expires_at:string, hours:int} $d
     */
    public static function composeWelcome(array $d): array
    {
        $cfg      = config('Registration');
        $login    = base_url('school/login');
        $guideUrl = self::safeUrl((string) $cfg->userGuideUrl);
        $admin    = self::one($d['admin_name'] ?? '');

        $guide = $guideUrl !== ''
            ? [['p', 'We have prepared a user guide to help you understand and use the application.'], ['url', $guideUrl, 'Open the NATOPERA User Guide'],
               ['p', 'We recommend reviewing the guide before starting your school setup.']]
            : [['p', 'The NATOPERA User Guide is built into the application. After you sign in, open the Help Center with the "Guide" (?) button at the top of any page. Start with "Welcome to NATOPERA", "Your First Sign-In" and "School Setup".'],
               ['p', 'We recommend reviewing these guides before starting your school setup.']];

        return self::render('Welcome to NATOPERA – Activate your ' . mb_substr(self::one($d['school_name'] ?? ''), 0, 80) . ' account',
            'Welcome to NATOPERA', 'Activate your administrator account for ' . self::one($d['school_name'] ?? 'your school'), array_merge([
                ['p', 'Dear ' . ($admin !== '' ? $admin : 'School Administrator') . ','],
                ['p', 'Welcome to NATOPERA!'],
                ['p', 'We are delighted to inform you that your school registration has been approved and your school account has been successfully created.'],
                ['p', 'Your school can now start using NATOPERA to manage its dance and performing arts activities.'],
                ['h', 'Your Account Details'],
                ['rows', [
                    'School Name'            => $d['school_name'] ?? '',
                    'Administrator Name'     => $admin,
                    'Username / Login Email' => $d['admin_email'] ?? '',
                    'School Login URL'       => $login,
                ]],
                ['h', 'Step 1 – Activate Your Account'],
                ['p', 'Click the button below to set your password and activate your administrator account.'],
                ['cta', 'Activate my account', $d['activation_url']],
                ['url', $d['activation_url'], 'Activation link'],
                ['panel', 'This activation link is valid for ' . (int) ($d['hours'] ?? 72) . ' hours (until '
                          . self::when($d['expires_at'] ?? null) . ') and can only be used once.'],
                ['h', 'Step 2 – Sign in to NATOPERA'],
                ['p', 'After setting your password, visit:'],
                ['url', $login, 'School login'],
                ['p', 'Sign in using your administrator email and newly created password.'],
                ['h', 'Step 3 – Set Up Your School'],
                ['p', 'Once logged in, we recommend completing these initial setup steps:'],
                ['ol', [
                    'Update your school profile, logo and contact information.',
                    'Configure your school locations and studios.',
                    'Create semesters and class schedules.',
                    'Add teachers and staff members.',
                    'Configure student registration and enrollment settings.',
                    'Set up payment methods, invoices and billing.',
                    'Add students and parents.',
                    'Configure events, attendance and notifications.',
                ]],
                ['h', 'Your NATOPERA User Guide'],
            ], $guide, [
                ['p', 'If you need any assistance, please contact our support team: ' . self::support()],
                ['p', 'We are excited to have you as part of NATOPERA and look forward to supporting your school\'s growth.'],
                ['note', 'If you did not expect this email you can safely ignore it. NATOPERA will never ask for your password.'],
                ['sign', 'NATOPERA Administration Team', true, 'Warm regards,'],
            ]));
    }

    // ═════════════════════════════════════════════════════════════════════
    // Rendering — one block list → branded HTML + plain text
    // ═════════════════════════════════════════════════════════════════════

    /**
     * Blocks: ['p', text] ['h', text] ['rows', [label => value]] ['ol', [items]] ['code', digits]
     *         ['panel', text] ['cta', label, url] ['url', url, label] ['note', text] ['sign', team, withContacts=true, closing='Best regards,']
     * All text is treated as untrusted and escaped here; URLs must be app-generated or config values.
     *
     * @return array{subject:string, html:string, text:string}
     */
    public static function render(string $subject, string $title, string $preheader, array $blocks): array
    {
        $html = '';
        $text = [];
        foreach ($blocks as $b) {
            switch ($b[0]) {
                case 'p':
                    $html  .= EmailTemplate::paragraph(self::h($b[1], true));
                    $text[] = self::one($b[1], true);
                    break;
                case 'h':
                    $html  .= '<p style="margin:20px 0 8px;font-size:15px;font-weight:800;color:#111111;">' . self::h($b[1]) . '</p>';
                    $text[] = "\n" . self::one($b[1]);
                    break;
                case 'rows':
                    $rows = [];
                    foreach ($b[1] as $k => $v) {
                        $v = self::one($v);
                        $rows[self::one($k)] = $v !== '' ? self::h($v) : '—';
                        $text[] = '- ' . self::one($k) . ': ' . ($v !== '' ? $v : '-');
                    }
                    $html .= EmailTemplate::infoTable($rows);
                    break;
                case 'ol':
                    $li = '';
                    foreach (array_values($b[1]) as $i => $item) {
                        $li .= '<li style="margin:0 0 6px;">' . self::h($item) . '</li>';
                        $text[] = ($i + 1) . '. ' . self::one($item);
                    }
                    $html .= '<ol style="margin:0 0 14px;padding-left:22px;font-size:14px;line-height:1.6;color:#374151;">' . $li . '</ol>';
                    break;
                case 'code':
                    $digits = preg_replace('/\D/', '', (string) $b[1]);
                    $html  .= '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:14px 0 18px;"><tr>'
                            . '<td align="center" style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:12px;padding:20px 10px;">'
                            . '<span style="font-family:Consolas,Menlo,Monaco,monospace;font-size:36px;font-weight:800;letter-spacing:10px;color:#111111;">'
                            . $digits . '</span></td></tr></table>';
                    $text[] = '    ' . $digits;
                    break;
                case 'panel':
                    $html  .= EmailTemplate::panel(self::h($b[1]));
                    $text[] = self::one($b[1]);
                    break;
                case 'cta':
                    $url = self::safeUrl($b[2]);
                    if ($url !== '') {
                        $html .= EmailTemplate::button(self::one($b[1]), $url);
                    }
                    break;
                case 'url':
                    $url = self::safeUrl($b[1]);
                    if ($url !== '') {
                        $html  .= '<p style="margin:0 0 14px;font-size:13px;line-height:1.5;word-break:break-all;"><a href="' . $url . '" style="color:#0369a1;">' . $url . '</a></p>';
                        $text[] = ($b[2] ?? 'Link') . ': ' . $url;
                    }
                    break;
                case 'note':
                    $html  .= '<p style="margin:14px 0 0;font-size:12px;line-height:1.6;color:#5b6172;">' . self::h($b[1]) . '</p>';
                    $text[] = self::one($b[1]);
                    break;
                case 'sign':
                    $lines = [self::one($b[1])];
                    if ($b[2] ?? true) {
                        $lines[] = self::support();
                        $lines[] = self::safeUrl((string) config('Registration')->publicSiteUrl);
                    }
                    $lines = array_values(array_filter($lines));
                    $closing = $b[3] ?? (($b[2] ?? true) ? 'Best regards,' : 'Regards,');
                    $html  .= '<p style="margin:22px 0 0;font-size:14px;line-height:1.6;color:#374151;">' . self::h($closing) . '<br>'
                            . implode('<br>', array_map(static fn ($l) => self::h($l), $lines)) . '</p>';
                    $text[] = "\n" . $closing . "\n" . implode("\n", $lines);
                    break;
            }
        }

        return [
            'subject' => self::one($subject),
            // Title / preheader are escaped by wrap(); strip angle brackets too, or the sender's decode revives them.
            'html'    => EmailTemplate::wrap(EmailTemplate::brandFor(null), self::one($title), $html, self::one($preheader)),
            'text'    => trim(implode("\n", $text)) . "\n",
        ];
    }

    // ── value helpers ────────────────────────────────────────────────────

    /**
     * One line of plain text (or multi-line when $keepLines): control characters removed and angle
     * brackets neutralised, so applicant text is inert in the subject, the plain-text part and the HTML.
     */
    private static function one($v, bool $keepLines = false): string
    {
        $v = str_replace(['<', '>'], ' ', (string) $v);
        $v = $keepLines ? preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/', ' ', $v) : preg_replace('/[\x00-\x1F\x7F]+/', ' ', $v);
        return trim((string) $v);
    }

    /** HTML-safe even after EmailService's html_entity_decode(): angle brackets go before escaping. */
    private static function h($v, bool $keepLines = false): string
    {
        $out = esc(self::one($v, $keepLines));
        return $keepLines ? nl2br($out, false) : $out;
    }

    /** Only http(s) URLs, with nothing that could break out of an attribute after the decode. */
    private static function safeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '' || ! preg_match('#^https?://#i', $url) || preg_match('/["\'<>\s]/', $url)) {
            return '';
        }
        return $url;
    }

    private static function contactName(array $row): string
    {
        return self::one(trim(($row['admin_first_name'] ?? '') . ' ' . ($row['admin_last_name'] ?? '')));
    }

    private static function when($dt): string
    {
        $t = $dt ? strtotime((string) $dt) : time();
        return date('M j, Y g:i A T', $t ?: time());
    }

    private static function support(): string
    {
        return self::one((string) config('Registration')->supportEmail);
    }
}
