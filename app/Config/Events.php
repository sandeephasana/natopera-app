<?php

namespace Config;

use CodeIgniter\Events\Events;
use CodeIgniter\Exceptions\FrameworkException;
use CodeIgniter\HotReloader\HotReloader;

/*
 * --------------------------------------------------------------------
 * Application Events
 * --------------------------------------------------------------------
 * Events allow you to tap into the execution of the program without
 * modifying or extending core files. This file provides a central
 * location to define your events, though they can always be added
 * at run-time, also, if needed.
 *
 * You create code that can execute by subscribing to events with
 * the 'on()' method. This accepts any form of callable, including
 * Closures, that will be executed when the event is triggered.
 *
 * Example:
 *      Events::on('create', [$myInstance, 'myMethod']);
 */

Events::on('pre_system', static function (): void {
    if (ENVIRONMENT !== 'testing' && !headers_sent()) {
        if (ini_get('zlib.output_compression')) {
            throw FrameworkException::forEnabledZlibOutputCompression();
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        ob_start(static fn ($buffer) => $buffer);
    }

    /*
     * --------------------------------------------------------------------
     * Debug Toolbar Listeners.
     * --------------------------------------------------------------------
     * If you delete, they will no longer be collected.
     */
    if (CI_DEBUG && ! is_cli()) {
        Events::on('DBQuery', 'CodeIgniter\Debug\Toolbar\Collectors\Database::collect');
        service('toolbar')->respond();
        // Hot Reload route - for framework use on the hot reloader.
        if (ENVIRONMENT === 'development') {
            service('routes')->get('__hot-reload', static function (): void {
                (new HotReloader())->run();
            });
        }
    }
});

/*
 * --------------------------------------------------------------------
 * V1.1-007 — School-admin activation invitation.
 * --------------------------------------------------------------------
 * SchoolProvisioningService fires `school.provisioned` AFTER its
 * transaction commits. Listening here issues the activation invitation
 * without touching the provisioning code path: if this listener fails,
 * the school still exists and a super admin can simply resend.
 */
Events::on('school.provisioned', static function (array $payload): void {
    try {
        if (empty($payload['user_id']) || empty($payload['tenant_id'])) {
            return;
        }

        (new \App\Services\InvitationService())->issue(
            (int) $payload['user_id'],
            (int) $payload['tenant_id'],
            isset($payload['registration_id']) ? (int) $payload['registration_id'] : null,
            (int) (session()->get('user_id') ?: 0) ?: null
        );
    } catch (\Throwable $e) {
        // Never let invitation delivery break a completed provisioning.
        log_message('error', 'school.provisioned invitation listener failed: ' . $e->getMessage());
    }
});

/*
 * A public registration request was stored → confirmation to the school's verified email AND the
 * "New School Registration Received" alert to the review inbox (support@natopera.com by default).
 * Best-effort: a mail failure must never affect the applicant's submission, which is already committed.
 */
Events::on('registration.submitted', static function (array $payload): void {
    try {
        if (! empty($payload['id'])) {
            (new \App\Services\RegistrationNotificationService())->notifySubmitted((int) $payload['id']);
        }
    } catch (\Throwable $e) {
        log_message('error', 'registration.submitted notification listener failed: ' . get_class($e));
    }
});

/*
 * Super Admin approved / rejected a registration (fired by RegistrationReviewService AFTER its
 * transaction commits) → tell the school's contact email. Approval carries no credentials: the
 * activation link only goes out after provisioning (school.provisioned → InvitationService).
 * Deduplicated in nato_registration_email_log, so a replayed event never sends twice.
 */
Events::on('registration.approved', static function (array $payload): void {
    try {
        if (! empty($payload['id'])) {
            (new \App\Services\RegistrationNotificationService())->notifyApproved((int) $payload['id']);
        }
    } catch (\Throwable $e) {
        log_message('error', 'registration.approved notification listener failed: ' . get_class($e));
    }
});

Events::on('registration.rejected', static function (array $payload): void {
    try {
        if (! empty($payload['id'])) {
            (new \App\Services\RegistrationNotificationService())->notifyRejected((int) $payload['id']);
        }
    } catch (\Throwable $e) {
        log_message('error', 'registration.rejected notification listener failed: ' . get_class($e));
    }
});
