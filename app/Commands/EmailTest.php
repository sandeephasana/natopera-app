<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Libraries\EmailService;

/**
 * Verify Brevo email config. Usage:
 *   php spark email:test you@example.com
 */
class EmailTest extends BaseCommand
{
    protected $group       = 'NATOPERA';
    protected $name        = 'email:test';
    protected $description = 'Send a test email via Brevo to confirm configuration.';
    protected $usage       = 'email:test <recipient@example.com>';

    public function run(array $params)
    {
        $to = $params[0] ?? null;
        if (!$to) {
            CLI::error('Usage: php spark email:test you@example.com');
            return;
        }
        $svc = new EmailService();
        if (!$svc->isConfigured()) {
            CLI::error('Brevo is NOT configured. Set BREVO_API_KEY (and a verified BREVO_SENDER_EMAIL) in .env.');
            return;
        }
        CLI::write('Sending test email to ' . $to . ' …', 'yellow');
        $ok = $svc->send($to, 'NATOPERA — Brevo test ✓', '<p>Your NATOPERA email integration is working. 🎉</p><p>Sent ' . date('d M Y, g:i A') . '.</p>');
        $ok ? CLI::write('✓ Sent (Brevo returned 2xx). Check the inbox.', 'green')
            : CLI::error('✗ Send failed — check writable/logs for the Brevo error (often: sender email not verified in Brevo).');
    }
}
