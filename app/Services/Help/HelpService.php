<?php

namespace App\Services\Help;

use App\Models\HelpArticleModel;
use App\Models\HelpCategoryModel;
use App\Models\HelpFaqModel;
use App\Models\HelpScreenshotModel;
use App\Models\HelpStepModel;
use App\Models\HelpTourModel;

/**
 * Single entry point for every Help Center read operation (V1.1 Phase 2).
 *
 * Controllers, view cells and AJAX endpoints all go through this class; none of
 * them touch the Help models directly. That keeps the role filter in exactly
 * one place, which matters because it is the only thing standing between a
 * student and school-administration documentation.
 *
 * DESIGN NOTES
 *
 * Role resolution is centralised in currentRole(). Callers may pass a role
 * explicitly (the CRUD previews content as another role), but the default is
 * derived from the session, so a caller cannot accidentally widen its own
 * visibility by forgetting an argument.
 *
 * No inherited roles. A teacher does not implicitly receive school_admin
 * content; authors opt in by tagging an article "school_admin,teacher". An
 * implicit hierarchy would leak administrative guidance the first time someone
 * forgot to narrow a tag, and the failure would be silent.
 *
 * Reads are defensive throughout: a missing article, an empty search, an
 * unknown role or a deleted screenshot all return an empty result rather than
 * raising. The Help Center is auxiliary UI — it must never take down the page
 * that embeds it.
 */
class HelpService
{
    /** Roles that may be addressed by help content. */
    public const ROLES = [
        'super_admin',
        'school_admin',
        'affiliate_admin',
        // Admin-portal staff. Previously absent, so a staff user fell through to
        // the 'student' default and was shown student guides inside the admin
        // portal. Guides opt staff in explicitly, like every other role.
        'staff',
        'teacher',
        'parent',
        'student',
    ];

    /** Sentinel used by authors for "everyone" — stored as an empty roles CSV. */
    public const ROLE_UNIVERSAL = 'universal';

    /** Category lists change rarely and are read on every page; worth caching. */
    private const CACHE_TTL = 300;

    private HelpCategoryModel $categories;
    private HelpArticleModel $articles;
    private HelpStepModel $steps;
    private HelpFaqModel $faq;
    private HelpScreenshotModel $screenshots;
    private HelpTourModel $tours;

    public function __construct()
    {
        $this->categories  = new HelpCategoryModel();
        $this->articles    = new HelpArticleModel();
        $this->steps       = new HelpStepModel();
        $this->faq         = new HelpFaqModel();
        $this->screenshots = new HelpScreenshotModel();
        $this->tours       = new HelpTourModel();
    }

    // ── Role resolution ──────────────────────────────────────────────────

    /**
     * The role to filter by. Falls back to the most restrictive option rather
     * than the most permissive: an unrecognised or absent session yields
     * 'student', so a bug can only ever show too little, never too much.
     */
    public function currentRole(?string $override = null): string
    {
        if ($override !== null && in_array($override, self::ROLES, true)) {
            return $override;
        }

        $session = session();
        $role    = (string) ($session->get('role') ?? $session->get('user_role') ?? '');

        if (in_array($role, self::ROLES, true)) {
            return $role;
        }

        // Portals that identify their audience without a `role` key.
        if ($session->get('student_id')) {
            return 'student';
        }
        if ($session->get('parent_account_id')) {
            return 'parent';
        }

        return 'student';
    }

    /** Identity tuple for tour tracking, spanning the three identity tables. */
    public function currentIdentity(): array
    {
        $session = session();

        if ($session->get('student_id')) {
            return [HelpTourModel::TYPE_STUDENT, (int) $session->get('student_id')];
        }
        if ($session->get('parent_account_id')) {
            return [HelpTourModel::TYPE_PARENT, (int) $session->get('parent_account_id')];
        }

        return [HelpTourModel::TYPE_USER, (int) ($session->get('user_id') ?? 0)];
    }

    // ── Categories ───────────────────────────────────────────────────────

    /**
     * Categories visible to the role, each with its article count.
     *
     * The count is a grouped sub-select rather than a query per category —
     * without it this is the module's most obvious N+1, since the Help Center
     * landing page renders every category at once.
     */
    public function getCategories(?string $role = null): array
    {
        $role = $this->currentRole($role);
        $key  = 'help_categories_' . $role;

        if ($cached = cache($key)) {
            return $cached;
        }

        $rows = $this->categories->forRole($role);
        if ($rows === []) {
            return [];
        }

        // One grouped query for all counts — see HelpArticleModel::countsByCategory.
        $counts = $this->articles->countsByCategory($role);
        foreach ($rows as &$row) {
            $row['article_count'] = (int) ($counts[$row['id']] ?? 0);
        }
        unset($row);

        cache()->save($key, $rows, self::CACHE_TTL);

        return $rows;
    }

    public function getCategoryBySlug(string $slug, ?string $role = null): ?array
    {
        $row = $this->categories->bySlug($slug);
        if ($row === null || (int) $row['is_active'] !== 1) {
            return null;
        }

        return $this->roleMaySee($row, $this->currentRole($role)) ? $row : null;
    }

    /**
     * Rental affiliates (affiliate_admin of an is_rental tenant) do not rent products/resources from the school
     * (business rule 2026-09-21) and the product module answers 404 to them, so help content for those screens
     * (page_key admin.products*, admin.product-rentals*, admin.product-inventory*) must not be offered to them
     * either. The articles stay tagged for plain affiliates and schools; nothing in the data changes.
     */
    private function hiddenFromRentalAffiliate(array $row): bool
    {
        $session = session();
        if ((string) ($session->get('user_role') ?? '') !== 'affiliate_admin' || (int) $session->get('is_rental') !== 1) {
            return false;
        }
        return str_starts_with((string) ($row['page_key'] ?? ''), 'admin.product');
    }

    /** Shared visibility test for a row carrying a `roles` CSV. */
    private function roleMaySee(array $row, string $role): bool
    {
        if ($this->hiddenFromRentalAffiliate($row)) {
            return false;
        }
        if ($role === 'super_admin') {
            return true;
        }

        $roles = trim((string) ($row['roles'] ?? ''));
        if ($roles === '') {
            return true; // universal
        }

        return in_array($role, array_map('trim', explode(',', $roles)), true);
    }

    // ── Articles ─────────────────────────────────────────────────────────

    /** Every published article the role may see. */
    public function getArticles(?string $role = null): array
    {
        return $this->decorateMany(
            $this->articles->forRoleAll($this->currentRole($role))
        );
    }

    public function getArticlesByRole(string $role): array
    {
        return $this->getArticles($role);
    }

    public function getArticlesByCategory(int $categoryId, ?string $role = null): array
    {
        return $this->decorateMany(
            $this->articles->forCategory($categoryId, $this->currentRole($role))
        );
    }

    /**
     * Fetch by primary key. Returns null — never throws — when the id does not
     * exist, is unpublished, or is outside the role's visibility.
     */
    public function getArticle(int $id, ?string $role = null): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $row = $this->articles->find($id);
        if ($row === null
            || (int) $row['is_active'] !== 1
            || $row['status'] !== HelpArticleModel::STATUS_PUBLISHED
            || ! $this->roleMaySee($row, $this->currentRole($role))) {
            return null;
        }

        return $this->decorate($row);
    }

    public function getArticleBySlug(string $slug, ?string $role = null): ?array
    {
        $slug = trim($slug);
        if ($slug === '') {
            return null;
        }

        $row = $this->articles->bySlug($slug, $this->currentRole($role));

        return $row === null || $this->hiddenFromRentalAffiliate($row) ? null : $this->decorate($row);
    }

    /**
     * The guide bound to a screen, for the (?) slide-over.
     * Null when that screen has no article — callers render an empty state.
     */
    public function getArticlesByScreen(string $screen, ?string $role = null): ?array
    {
        $screen = trim($screen);
        if ($screen === '') {
            return null;
        }

        $row = $this->articles->byPageKey($screen, $this->currentRole($role));

        return $row === null || $this->hiddenFromRentalAffiliate($row) ? null : $this->decorate($row);
    }

    /** Ranked LIKE search across articles. Empty term yields an empty array. */
    public function searchArticles(string $keyword, ?string $role = null, int $limit = 20): array
    {
        $keyword = trim($keyword);
        if ($keyword === '' || mb_strlen($keyword) < 2) {
            return [];
        }

        return $this->decorateMany(
            $this->articles->search($keyword, $this->currentRole($role), $limit)
        );
    }

    /**
     * Combined search across articles and FAQ, for the Help Center search box.
     * Returns a single ranked list with a `result_type` discriminator.
     */
    public function search(string $keyword, ?string $role = null, int $limit = 20): array
    {
        $keyword = trim($keyword);
        if ($keyword === '' || mb_strlen($keyword) < 2) {
            return [];
        }

        $role = $this->currentRole($role);

        $out = [];
        foreach ($this->searchArticles($keyword, $role, $limit) as $a) {
            $a['result_type'] = 'article';
            $out[]            = $a;
        }
        foreach ($this->faq->search($keyword, $role, 10) as $f) {
            $f['result_type'] = 'faq';
            $out[]            = $f;
        }

        return $out;
    }

    // ── Workflow steps ───────────────────────────────────────────────────

    /**
     * Ordered steps for a workflow, screenshots joined in one query.
     *
     * Access is re-checked through getArticle() first: a step is only as
     * private as its parent, and callers pass an article id straight from a
     * URL, so trusting it would let anyone read any workflow.
     */
    public function getWorkflowSteps(int $articleId, ?string $role = null): array
    {
        if ($this->getArticle($articleId, $role) === null) {
            return [];
        }

        $rows = $this->steps->forArticle($articleId);

        foreach ($rows as &$row) {
            $row['screenshot'] = $this->shotFromJoin($row);
        }
        unset($row);

        return $rows;
    }

    /**
     * Rebuild a screenshot payload from the joined columns.
     * Returns null when no screenshot is attached, or when the row survives but
     * its file has been removed from disk — a deleted image must degrade to an
     * empty state, not a broken <img>.
     */
    private function shotFromJoin(array $row): ?array
    {
        if (empty($row['shot_path'])) {
            return null;
        }

        if (! is_file(FCPATH . ltrim((string) $row['shot_path'], '/'))) {
            return null;
        }

        return [
            'url'         => HelpScreenshotModel::urlFor($row['shot_path']),
            'title'       => $row['shot_title'] ?? null,
            'description' => $row['shot_desc'] ?? null,
            'alt'         => $row['shot_alt'] ?? ($row['shot_title'] ?? ''),
            'highlight'   => $this->highlightFrom($row),
        ];
    }

    private function highlightFrom(array $row): ?array
    {
        if (empty($row['highlight_w']) || empty($row['highlight_h'])) {
            return null;
        }

        return [
            'x' => (float) $row['highlight_x'],
            'y' => (float) $row['highlight_y'],
            'w' => (float) $row['highlight_w'],
            'h' => (float) $row['highlight_h'],
        ];
    }

    // ── Screenshots (metadata only — no upload, no resizing) ─────────────

    /** Screenshot metadata for an article, or null. */
    public function getScreenshot(?int $screenshotId): ?array
    {
        if (! $screenshotId) {
            return null;
        }

        $shot = $this->screenshots->find($screenshotId);
        if ($shot === null) {
            return null;
        }

        if (! is_file(FCPATH . ltrim((string) $shot['file_path'], '/'))) {
            return null;
        }

        return [
            'url'         => HelpScreenshotModel::urlFor($shot['file_path']),
            'title'       => $shot['title'],
            'description' => $shot['description'],
            'alt'         => $shot['alt_text'] ?: $shot['title'],
            'highlight'   => HelpScreenshotModel::hasHighlight($shot)
                ? ['x' => (float) $shot['highlight_x'], 'y' => (float) $shot['highlight_y'],
                   'w' => (float) $shot['highlight_w'], 'h' => (float) $shot['highlight_h']]
                : null,
        ];
    }

    // ── FAQ ──────────────────────────────────────────────────────────────

    /** FAQs for the role, optionally narrowed to a category. */
    public function getFaq(?int $categoryId = null, ?string $role = null): array
    {
        return $this->faq->forRole($this->currentRole($role), $categoryId);
    }

    // ── Related articles ─────────────────────────────────────────────────

    /** Automatically discovered related articles. Empty array when none. */
    public function getRelatedArticles(int $articleId, ?string $role = null, int $limit = 5): array
    {
        $role    = $this->currentRole($role);
        $article = $this->getArticle($articleId, $role);

        if ($article === null) {
            return [];
        }

        return $this->decorateMany($this->articles->relatedTo($article, $role, $limit));
    }

    // ── Tours ────────────────────────────────────────────────────────────

    /**
     * Record that a user finished (or skipped) a tour.
     * Idempotent: relies on the unique index, so duplicate tabs cannot create
     * a second row or raise.
     */
    public function recordTourCompletion(
        string $userType,
        int $userId,
        string $tourKey = HelpTourModel::TOUR_FIRST_LOGIN,
        bool $skipped = false
    ): bool {
        if ($userId <= 0 || $userType === '') {
            return false;
        }

        return $this->tours->markSeen($userType, $userId, $tourKey, $skipped);
    }

    public function hasCompletedTour(
        string $userType,
        int $userId,
        string $tourKey = HelpTourModel::TOUR_FIRST_LOGIN
    ): bool {
        if ($userId <= 0 || $userType === '') {
            // Treat an unidentified visitor as "already seen" so the tour never
            // fires for someone we cannot record completion against — otherwise
            // it would replay on every page load.
            return true;
        }

        return $this->tours->hasSeen($userType, $userId, $tourKey);
    }

    /** Should the tour run for whoever is logged in right now? */
    public function shouldShowTour(string $tourKey = HelpTourModel::TOUR_FIRST_LOGIN): bool
    {
        [$type, $id] = $this->currentIdentity();

        return ! $this->hasCompletedTour($type, $id, $tourKey);
    }

    public function resetTour(string $tourKey = HelpTourModel::TOUR_FIRST_LOGIN): void
    {
        [$type, $id] = $this->currentIdentity();
        if ($id > 0) {
            $this->tours->reset($type, $id, $tourKey);
        }
    }

    // ── Decoration ───────────────────────────────────────────────────────

    /** Attach derived, view-ready fields without a query per article. */
    private function decorate(array $article): array
    {
        $article['reading_minutes'] = HelpArticleModel::readingMinutes($article);
        $article['is_workflow']     = ($article['kind'] ?? '') === HelpArticleModel::KIND_WORKFLOW;
        $article['screenshot']      = $this->getScreenshot($article['screenshot_id'] ?? null);
        $article['version']         = $article['version'] ?? '1.0';
        $article['difficulty']      = $article['difficulty'] ?? HelpArticleModel::DIFFICULTY_EASY;
        $article['video']           = self::videoEmbed($article['video_url'] ?? null);

        return $article;
    }

    /**
     * Decorate a list. Screenshot lookups are skipped here deliberately: a
     * listing shows titles only, and resolving every thumbnail would reintroduce
     * the N+1 this service exists to avoid. Detail views call decorate().
     */
    private function decorateMany(array $rows): array
    {
        $rows = array_values(array_filter($rows, fn ($r) => ! $this->hiddenFromRentalAffiliate($r)));
        foreach ($rows as &$row) {
            $row['reading_minutes'] = HelpArticleModel::readingMinutes($row);
            $row['is_workflow']     = ($row['kind'] ?? '') === HelpArticleModel::KIND_WORKFLOW;
        }
        unset($row);

        return $rows;
    }

    /**
     * Turn an author-supplied tutorial link into something safe to embed, or null.
     *
     * Only three sources are accepted: YouTube (embedded from the privacy-enhanced
     * youtube-nocookie.com host), Vimeo (with do-not-track) and an .mp4/.webm file
     * stored under public/uploads/help/videos/. Anything else returns null, so a
     * pasted arbitrary URL can never become an <iframe> on every admin page.
     *
     * @return array{type:string,src:string}|null
     */
    public static function videoEmbed(?string $url): ?array
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        if (preg_match('~^https://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&#].*)?$~', $url, $m)) {
            return ['type' => 'iframe', 'src' => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0'];
        }
        if (preg_match('~^https://(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d{6,12})(?:[/?#].*)?$~', $url, $m)) {
            return ['type' => 'iframe', 'src' => 'https://player.vimeo.com/video/' . $m[1] . '?dnt=1'];
        }
        if (preg_match('~^/?(uploads/help/videos/[A-Za-z0-9][A-Za-z0-9._-]{0,150}\.(mp4|webm))$~i', $url, $m)
            && ! str_contains($m[1], '..') && is_file(FCPATH . $m[1])) {
            return ['type' => 'file', 'src' => base_url($m[1]), 'mime' => 'video/' . strtolower($m[2])];
        }

        return null;
    }

    /** Drop cached category lists after content changes. */
    public function clearCache(): void
    {
        foreach (self::ROLES as $role) {
            cache()->delete('help_categories_' . $role);
        }
    }
}
