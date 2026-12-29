<?php

namespace App\Services\Insights;

/**
 * Smart Insights provider contract (V2.2.000).
 *
 * The dashboard renders whatever an implementation returns and knows nothing
 * about HOW the statements were produced. That is the whole point: today the
 * only implementation is RuleBasedInsightProvider (deterministic, derived from
 * data the dashboard already loaded, zero extra queries). Swapping in an LLM
 * later — OpenAI, Claude, Gemini — means adding a second implementation and
 * changing ONE line in Admin\Dashboard; no view or markup changes at all.
 *
 * Implementations MUST NOT query the database. They receive an already-built
 * $context (the dashboard's own data set) and return presentation-ready rows.
 */
interface InsightProviderInterface
{
    /**
     * @param array $context The dashboard data set (see Admin\Dashboard::buildSchoolDashboardData()).
     *
     * @return array<int,array{
     *     tone:string,            // 'danger'|'warning'|'success'|'info'
     *     icon:string,            // Remix icon class
     *     text:string,            // one plain sentence, already human-readable
     *     link:string|null,       // optional absolute URL for a "View" affordance
     *     link_label:string|null
     * }>
     */
    public function insights(array $context): array;
}
