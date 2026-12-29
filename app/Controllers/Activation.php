<?php

namespace App\Controllers;

use App\Services\InvitationService;

/**
 * PUBLIC school-admin account activation (V1.1-007).
 *
 * A provisioned administrator opens their emailed invitation, sets a password,
 * and the account becomes usable. Thin controller — token handling, validation
 * and consumption all live in InvitationService.
 *
 * Does not touch provisioning, subscriptions, or the existing password-reset
 * flow (which remains at /forgot-password and /reset-password).
 */
class Activation extends BaseController
{
    private InvitationService $invitations;

    public function __construct()
    {
        $this->invitations = new InvitationService();
    }

    /** GET /activate/{token} — show the password-setup form. */
    public function show(string $token = '')
    {
        if (! $this->withinRateLimit()) {
            return $this->problem('Too many attempts from this network. Please try again shortly.');
        }

        $check = $this->invitations->validate($token);

        if (! $check['valid']) {
            $this->invitations->recordFailure($check['reason'] ?? 'invalid', $token);
            return $this->problem($this->invitations->reasonMessage($check['reason']));
        }

        return view('auth/activate', [
            'token'      => $token,
            'schoolName' => $check['tenant']['name'] ?? 'your school',
            'adminName'  => trim(($check['user']['first_name'] ?? '') . ' ' . ($check['user']['last_name'] ?? '')),
            'email'      => $check['user']['email'] ?? '',
            'minLength'  => config('Registration')->invitationMinPasswordLength,
            'expiresAt'  => $check['invitation']['expires_at'] ?? null,
        ]);
    }

    /** POST /activate — set the password and consume the invitation. */
    public function submit()
    {
        if (! $this->withinRateLimit()) {
            return $this->problem('Too many attempts from this network. Please try again shortly.');
        }

        $token    = (string) $this->request->getPost('token');
        $password = (string) $this->request->getPost('password');
        $min      = config('Registration')->invitationMinPasswordLength;

        $rules = [
            'password' => "required|min_length[{$min}]|max_length[128]"
                        . '|regex_match[/[A-Za-z]/]|regex_match[/[0-9]/]',
            'confirm_password' => 'required|matches[password]',
        ];
        $messages = [
            'password' => [
                'required'    => 'Please choose a password.',
                'min_length'  => "Password must be at least {$min} characters.",
                'regex_match' => 'Password must contain both letters and numbers.',
            ],
            'confirm_password' => [
                'required' => 'Please confirm your password.',
                'matches'  => 'The two passwords do not match.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->to(base_url('activate/' . $token))
                ->with('errors', $this->validator->getErrors());
        }

        $result = $this->invitations->activate($token, $password);

        if (! $result['success']) {
            $this->invitations->recordFailure('activation_failed', $token);
            return $this->problem($result['message']);
        }

        return view('auth/activate_success', ['message' => $result['message']]);
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    /** Friendly terminal page — never exposes internals. */
    private function problem(string $message): string
    {
        return view('auth/activate_problem', ['message' => $message]);
    }

    /** Throttle activation attempts per IP (brute-force protection). */
    private function withinRateLimit(): bool
    {
        $perHour = config('Registration')->invitationRatePerHour;
        if ($perHour <= 0) {
            return true;
        }

        return service('throttler')
            ->check('activate_' . md5($this->request->getIPAddress()), $perHour, HOUR) !== false;
    }
}
