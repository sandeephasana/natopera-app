<?php

namespace App\Services;

use App\Models\SecurityEventModel;
use Config\Registration as RegistrationConfig;

/**
 * Records security/abuse signals for the public registration funnel and answers
 * "is this IP currently blocked?".
 *
 * Recording must never break a legitimate submission — every write is wrapped
 * so a logging failure cannot bubble up into the request.
 */
class SecurityEventService
{
    private SecurityEventModel $events;
    private RegistrationConfig $config;

    public function __construct(?RegistrationConfig $config = null)
    {
        $this->events = new SecurityEventModel();
        $this->config = $config ?? config('Registration');
    }

    /**
     * Record one signal. Context accepts: ip, user_agent, email,
     * registration_request_id, reason, metadata (array).
     */
    public function record(string $eventType, array $ctx = []): void
    {
        try {
            $request = service('request');
            $isHttp  = $request instanceof \CodeIgniter\HTTP\IncomingRequest;

            $this->events->insert([
                'event_type'              => $eventType,
                'ip_address'              => $ctx['ip'] ?? ($isHttp ? $request->getIPAddress() : null),
                'user_agent'              => $ctx['user_agent'] ?? ($isHttp ? substr((string) $request->getUserAgent(), 0, 255) : null),
                'email'                   => isset($ctx['email']) ? substr((string) $ctx['email'], 0, 190) : null,
                'registration_request_id' => $ctx['registration_request_id'] ?? null,
                'reason'                  => isset($ctx['reason']) ? substr((string) $ctx['reason'], 0, 255) : null,
                'metadata'                => isset($ctx['metadata']) ? json_encode($ctx['metadata']) : null,
            ]);
        } catch (\Throwable $e) {
            // Never let telemetry break the funnel.
            log_message('error', 'SecurityEventService::record failed: ' . $e->getMessage());
        }
    }

    /**
     * True when this IP has produced more abuse signals than the configured
     * threshold inside the configured window.
     */
    public function isBlocked(string $ip): bool
    {
        if ($ip === '' || $this->config->blockThreshold <= 0) {
            return false;
        }

        try {
            $since = date('Y-m-d H:i:s', time() - ($this->config->blockWindowMinutes * 60));

            $count = $this->events
                ->where('ip_address', $ip)
                ->where('created_at >=', $since)
                ->whereIn('event_type', SecurityEventModel::ABUSE_TYPES)
                ->countAllResults();

            return $count >= $this->config->blockThreshold;
        } catch (\Throwable $e) {
            log_message('error', 'SecurityEventService::isBlocked failed: ' . $e->getMessage());
            return false; // fail open — never lock out real users on a query error
        }
    }
}
