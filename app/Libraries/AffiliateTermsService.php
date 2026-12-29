<?php

namespace App\Libraries;

/**
 * AffiliateTermsService — V6.6.001 School → Affiliate Terms & Conditions,
 * INDIVIDUAL PER AFFILIATE.
 *
 * Sibling of ConsentService (student consent) and the single source of truth
 * for "which terms apply to THIS affiliate?" and "has THIS affiliate accepted
 * them?". The school's manage pages, the affiliate's accept screen, the
 * AffiliateAuth gate and the affiliate list/detail pages all ask this class,
 * so the answer can never drift between them.
 *
 * STRUCTURE — School → Affiliate → Version → Acceptance:
 *   nato_policies          one row per PUBLISHED VERSION of ONE affiliate's terms
 *                          tenant_id    = the school that authored it
 *                          affiliate_id = the affiliate it applies to (migration 67)
 *                          type = 'terms', version = "1","2",… PER AFFILIATE,
 *                          is_active = 1 on exactly that affiliate's current version.
 *   nato_terms_acceptance  one row per ACCEPTANCE (never updated, never deleted)
 *                          user_id   = the affiliate admin (nato_users) who accepted
 *                          policy_id = the version accepted; accepted_at; ip_address.
 *
 * ISOLATION: every read joins the version on BOTH (tenant_id = school AND
 * affiliate_id = affiliate) and the acceptor on nato_users.tenant_id =
 * affiliate. A version can therefore only ever belong to one affiliate, and an
 * acceptance by affiliate A's admin can never satisfy affiliate B's terms —
 * the two would fail the join. Rows with affiliate_id NULL (legacy, none exist)
 * are excluded everywhere and never deleted.
 *
 * VERSIONING is per affiliate: publishing v2 for A deactivates A's v1 only;
 * B's rows are untouched. A version is immutable once published — "editing"
 * publishes the next one; earlier versions and their acceptances stay as they
 * were, and the affiliate must accept the new version again.
 *
 * Student consent could not use these tables (students are not nato_users —
 * see 62_student_consent.sql); affiliate admins ARE nato_users.
 */
class AffiliateTermsService
{
    public const TYPE = 'terms';

    public const DEFAULT_TITLE = 'Affiliate Terms & Conditions';

    /** Human labels for status()['state']. */
    public const LABELS = [
        'accepted' => 'Accepted',
        'outdated' => 'Acceptance Required',
        'none'     => 'Not Accepted',
        'no_terms' => 'No Terms Published',
    ];

    private \CodeIgniter\Database\BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    // ── Affiliates ───────────────────────────────────────────────────────────

    /**
     * The school an affiliate belongs to — from the affiliate's OWN tenant row,
     * never from the request. Null for non-affiliates, rental affiliates and
     * legacy rows without a parent.
     */
    public function schoolOf(int $affiliateId): ?int
    {
        if ($affiliateId < 1) {
            return null;
        }
        $row = $this->db->table('nato_tenants')->select('parent_tenant_id')
            ->where('id', $affiliateId)->where('type', 'affiliate')->where('is_rental', 0)
            ->get()->getRowArray();
        $school = (int) ($row['parent_tenant_id'] ?? 0);
        return $school > 0 ? $school : null;
    }

    /** One (non-rental) affiliate — only if it belongs to $schoolId. */
    public function affiliateRow(int $schoolId, int $affiliateId): ?array
    {
        if ($schoolId < 1 || $affiliateId < 1) {
            return null;
        }
        return $this->db->table('nato_tenants')->select('id, name, status, email, parent_tenant_id')
            ->where('id', $affiliateId)->where('type', 'affiliate')->where('is_rental', 0)
            ->where('parent_tenant_id', $schoolId)
            ->get()->getRowArray() ?: null;
    }

    /** Non-rental affiliates of a school: id, name, status, email. */
    public function affiliatesOf(int $schoolId): array
    {
        if ($schoolId < 1) {
            return [];
        }
        return $this->db->table('nato_tenants')->select('id, name, status, email')
            ->where('parent_tenant_id', $schoolId)->where('type', 'affiliate')->where('is_rental', 0)
            ->orderBy('name')->get()->getResultArray();
    }

    // ── Documents (nato_policies, per affiliate) ─────────────────────────────

    /** THIS affiliate's current (active) version, or null when none published. */
    public function current(int $schoolId, int $affiliateId): ?array
    {
        if ($schoolId < 1 || $affiliateId < 1) {
            return null;
        }
        return $this->db->table('nato_policies')
            ->where('tenant_id', $schoolId)->where('affiliate_id', $affiliateId)
            ->where('type', self::TYPE)->where('is_active', 1)
            ->orderBy('id', 'DESC')->get()->getRowArray() ?: null;
    }

    /** Every version of THIS affiliate's terms, newest first, with its acceptance count. */
    public function versions(int $schoolId, int $affiliateId): array
    {
        if ($schoolId < 1 || $affiliateId < 1) {
            return [];
        }
        return $this->db->table('nato_policies p')
            ->select('p.*, (SELECT COUNT(*) FROM nato_terms_acceptance a WHERE a.policy_id = p.id AND a.student_id IS NULL) AS acceptance_count')
            ->where('p.tenant_id', $schoolId)->where('p.affiliate_id', $affiliateId)->where('p.type', self::TYPE)
            ->orderBy('CAST(p.version AS UNSIGNED)', 'DESC', false)->orderBy('p.id', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * One version — only if the SCHOOL owns it, and, when $affiliateId is given,
     * only if it is that affiliate's. The id is never a lookup key on its own.
     * Legacy rows (affiliate_id NULL) are never returned.
     */
    public function version(int $schoolId, int $policyId, ?int $affiliateId = null): ?array
    {
        if ($schoolId < 1 || $policyId < 1) {
            return null;
        }
        $q = $this->db->table('nato_policies p')
            ->select('p.*, t.name AS affiliate_name,
                      (SELECT COUNT(*) FROM nato_terms_acceptance a WHERE a.policy_id = p.id AND a.student_id IS NULL) AS acceptance_count')
            ->join('nato_tenants t', 't.id = p.affiliate_id', 'left')
            ->where('p.id', $policyId)->where('p.tenant_id', $schoolId)->where('p.type', self::TYPE)
            ->where('p.affiliate_id IS NOT NULL', null, false);
        if ($affiliateId !== null) {
            $q->where('p.affiliate_id', $affiliateId);
        }
        return $q->get()->getRowArray() ?: null;
    }

    /**
     * Text to pre-fill an affiliate's FIRST version with: the free-form
     * "School–Affiliate Terms" template from School Settings. Read once at
     * publish time and copied — later edits to the template never touch a
     * published version.
     */
    public function seedText(int $schoolId): string
    {
        $row = $this->db->table('nato_tenants')->select('affiliate_terms_template')
            ->where('id', $schoolId)->get()->getRowArray();
        return trim((string) ($row['affiliate_terms_template'] ?? ''));
    }

    /**
     * Publish a new version FOR ONE AFFILIATE. Only that affiliate's previous
     * active version is deactivated (row and acceptances untouched); the new
     * one becomes its current version, so only that affiliate's acceptance
     * becomes outstanding. Other affiliates are not touched in any way.
     *
     * @return array{ok:bool, msg:string, id?:int, version?:string}
     */
    public function publish(int $schoolId, int $affiliateId, string $title, string $content, ?int $byUserId = null): array
    {
        $title   = trim($title) !== '' ? trim($title) : self::DEFAULT_TITLE;
        $content = trim(str_replace("\r\n", "\n", $content));

        $aff = $this->affiliateRow($schoolId, $affiliateId);
        if (!$aff) {
            return ['ok' => false, 'msg' => 'That affiliate does not belong to this school.'];
        }
        if ($content === '') {
            return ['ok' => false, 'msg' => 'The terms text cannot be empty.'];
        }
        if (mb_strlen($title) > 255) {
            return ['ok' => false, 'msg' => 'The title is too long (255 characters max).'];
        }

        $cur = $this->current($schoolId, $affiliateId);
        if ($cur && trim(str_replace("\r\n", "\n", (string) $cur['content'])) === $content && trim((string) $cur['title']) === $title) {
            return ['ok' => false, 'msg' => 'Nothing changed — the text is identical to ' . $aff['name'] . "'s current version v" . $cur['version'] . '.'];
        }

        $this->db->transBegin();
        try {
            $max = $this->db->query(
                'SELECT COALESCE(MAX(CAST(version AS UNSIGNED)), 0) AS m FROM nato_policies
                  WHERE tenant_id = ? AND affiliate_id = ? AND type = ?',
                [$schoolId, $affiliateId, self::TYPE]
            )->getRow()->m ?? 0;
            $next = (string) ((int) $max + 1);

            // Deactivate ONLY this affiliate's current version.
            $this->db->table('nato_policies')
                ->where('tenant_id', $schoolId)->where('affiliate_id', $affiliateId)
                ->where('type', self::TYPE)->where('is_active', 1)
                ->update(['is_active' => 0]);

            $this->db->table('nato_policies')->insert([
                'tenant_id'    => $schoolId,
                'affiliate_id' => $affiliateId,
                'type'         => self::TYPE,
                'title'        => $title,
                'content'      => $content,
                'version'      => $next,
                'is_active'    => 1,
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
            // (school, affiliate, version) is unique by construction — safer than insertID() in every harness.
            $id = (int) ($this->db->table('nato_policies')->select('id')
                ->where('tenant_id', $schoolId)->where('affiliate_id', $affiliateId)
                ->where('type', self::TYPE)->where('version', $next)
                ->orderBy('id', 'DESC')->get()->getRow()->id ?? 0);

            if ($id < 1 || $this->db->transStatus() === false) {
                $this->db->transRollback();
                return ['ok' => false, 'msg' => 'Could not publish the new version.'];
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return ['ok' => false, 'msg' => 'Could not publish the new version.'];
        }

        return ['ok' => true, 'msg' => 'Version v' . $next . ' published for ' . $aff['name'] . '. They must accept it on their next sign-in.',
                'id' => $id, 'version' => $next];
    }

    // ── Acceptance ───────────────────────────────────────────────────────────

    /**
     * Every acceptance of THIS affiliate's terms, newest first. The version is
     * joined on (school, affiliate) and the acceptor on the affiliate's own
     * tenant, so nothing from another affiliate can appear here.
     */
    public function history(int $affiliateId, ?int $schoolId = null): array
    {
        $schoolId ??= $this->schoolOf($affiliateId);
        if ($affiliateId < 1 || !$schoolId) {
            return [];
        }
        return $this->db->query(
            'SELECT a.id, a.policy_id, a.accepted_at, a.ip_address, a.user_id,
                    u.first_name, u.last_name, u.email AS user_email, u.tenant_id AS affiliate_id,
                    p.version, p.title, p.is_active, p.created_at AS published_at
               FROM nato_terms_acceptance a
               JOIN nato_users    u ON u.id = a.user_id  AND u.tenant_id = ?
               JOIN nato_policies p ON p.id = a.policy_id AND p.tenant_id = ? AND p.affiliate_id = ? AND p.type = ?
              WHERE a.student_id IS NULL
              ORDER BY a.accepted_at DESC, a.id DESC',
            [$affiliateId, $schoolId, $affiliateId, self::TYPE]
        )->getResultArray();
    }

    /**
     * Where one affiliate stands against ITS OWN current terms.
     *
     * @return array{state:string,label:string,current:?array,accepted:?array,latest:?array,school_id:?int}
     *   state: accepted | outdated | none | no_terms
     *   accepted: the acceptance row for the CURRENT version (null unless state=accepted)
     *   latest:   the most recent acceptance of ANY of this affiliate's versions
     */
    public function status(int $affiliateId): array
    {
        $schoolId = $this->schoolOf($affiliateId);
        $current  = $schoolId ? $this->current($schoolId, $affiliateId) : null;
        $history  = $schoolId ? $this->history($affiliateId, $schoolId) : [];
        return $this->reduce($current, $history) + ['school_id' => $schoolId];
    }

    /**
     * status() for many affiliates of ONE school in two queries — for the
     * affiliate list. Each affiliate is judged against ITS OWN current version.
     * Keyed by affiliate id; every requested id gets an entry.
     */
    public function statusForAffiliates(int $schoolId, array $affiliateIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $affiliateIds))));
        $out = [];
        if ($schoolId < 1 || !$ids) {
            return $out;
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));

        $currentBy = [];
        foreach ($this->db->query(
            "SELECT * FROM nato_policies
              WHERE tenant_id = ? AND type = ? AND is_active = 1 AND affiliate_id IN ($ph)",
            array_merge([$schoolId, self::TYPE], $ids)
        )->getResultArray() as $p) {
            $currentBy[(int) $p['affiliate_id']] = $p;
        }

        $byAff = [];
        foreach ($this->db->query(
            "SELECT a.id, a.policy_id, a.accepted_at, a.ip_address, a.user_id,
                    u.first_name, u.last_name, u.email AS user_email, u.tenant_id AS affiliate_id,
                    p.version, p.title, p.is_active, p.created_at AS published_at
               FROM nato_terms_acceptance a
               JOIN nato_users    u ON u.id = a.user_id  AND u.tenant_id IN ($ph)
               JOIN nato_policies p ON p.id = a.policy_id AND p.tenant_id = ? AND p.type = ? AND p.affiliate_id = u.tenant_id
              WHERE a.student_id IS NULL
              ORDER BY a.accepted_at DESC, a.id DESC",
            array_merge($ids, [$schoolId, self::TYPE])
        )->getResultArray() as $r) {
            $byAff[(int) $r['affiliate_id']][] = $r;
        }

        foreach ($ids as $id) {
            $out[$id] = $this->reduce($currentBy[$id] ?? null, $byAff[$id] ?? []) + ['school_id' => $schoolId];
        }
        return $out;
    }

    /** True when THIS affiliate has current terms it has not accepted. */
    public function outstanding(int $affiliateId): bool
    {
        $s = $this->status($affiliateId);
        return in_array($s['state'], ['outdated', 'none'], true);
    }

    /**
     * Record acceptance of THIS affiliate's CURRENT version by one of its admins.
     *
     * Everything is re-derived server-side: the user row (must be an active
     * affiliate_admin OF this affiliate), the affiliate's school, and that
     * affiliate's current version. $expectedPolicyId, when given, must equal
     * it — a staleness check, never a lookup key. A second acceptance of the
     * same version for the same affiliate is refused.
     *
     * @return array{ok:bool, msg:string, policy?:array}
     */
    public function accept(int $affiliateId, int $userId, ?string $ip = null, ?int $expectedPolicyId = null): array
    {
        if ($affiliateId < 1 || $userId < 1) {
            return ['ok' => false, 'msg' => 'Not signed in as an affiliate admin.'];
        }
        $user = $this->db->table('nato_users')->select('id, tenant_id, role, status')
            ->where('id', $userId)->get()->getRowArray();
        if (!$user || $user['role'] !== 'affiliate_admin' || $user['status'] !== 'active'
            || (int) $user['tenant_id'] !== $affiliateId) {
            return ['ok' => false, 'msg' => 'Only an active admin of this affiliate can accept its terms.'];
        }

        $schoolId = $this->schoolOf($affiliateId);
        if (!$schoolId) {
            return ['ok' => false, 'msg' => 'This affiliate is not linked to a school.'];
        }
        $current = $this->current($schoolId, $affiliateId);
        if (!$current) {
            return ['ok' => false, 'msg' => 'Your school has not published terms for your affiliate yet.'];
        }
        if ($expectedPolicyId !== null && $expectedPolicyId !== (int) $current['id']) {
            return ['ok' => false, 'msg' => 'The terms were updated while this page was open. Please review the new version and accept again.'];
        }

        $already = $this->db->query(
            'SELECT COUNT(*) AS n FROM nato_terms_acceptance a
               JOIN nato_users u ON u.id = a.user_id AND u.tenant_id = ?
              WHERE a.policy_id = ? AND a.student_id IS NULL',
            [$affiliateId, (int) $current['id']]
        )->getRow()->n ?? 0;
        if ((int) $already > 0) {
            return ['ok' => false, 'msg' => 'Version v' . $current['version'] . ' has already been accepted for this affiliate.'];
        }

        $this->db->table('nato_terms_acceptance')->insert([
            'user_id'     => $userId,
            'student_id'  => null,
            'policy_id'   => (int) $current['id'],
            'accepted_at' => date('Y-m-d H:i:s'),
            'ip_address'  => ($ip !== null && $ip !== '') ? mb_substr($ip, 0, 45) : null,
        ]);

        return ['ok' => true, 'msg' => 'Thank you — version v' . $current['version'] . ' has been accepted and recorded.', 'policy' => $current];
    }

    // ── Internals ────────────────────────────────────────────────────────────

    /** Collapse (this affiliate's current version, its acceptance history) into one status. */
    private function reduce(?array $current, array $history): array
    {
        $latest = $history[0] ?? null;
        if (!$current) {
            return ['state' => 'no_terms', 'label' => self::LABELS['no_terms'], 'current' => null, 'accepted' => null, 'latest' => $latest];
        }
        foreach ($history as $h) {
            if ((int) $h['policy_id'] === (int) $current['id']) {
                return ['state' => 'accepted', 'label' => self::LABELS['accepted'], 'current' => $current, 'accepted' => $h, 'latest' => $latest];
            }
        }
        $state = $latest ? 'outdated' : 'none';
        return ['state' => $state, 'label' => self::LABELS[$state], 'current' => $current, 'accepted' => null, 'latest' => $latest];
    }
}
