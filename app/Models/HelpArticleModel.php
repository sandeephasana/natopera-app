<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Help articles and workflow guides (V1.1).
 *
 * `kind` distinguishes a plain article from a workflow: both share this table,
 * but a workflow additionally renders its ordered rows from nato_help_steps.
 *
 * `page_key` is what binds a screen's (?) icon to its guide, e.g.
 * "admin.students.index". It is nullable — reference articles and FAQ-style
 * entries belong to no particular screen.
 */
class HelpArticleModel extends Model
{
    public const KIND_ARTICLE  = 'article';
    public const KIND_WORKFLOW = 'workflow';

    public const STATUS_DRAFT     = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED  = 'archived';

    public const DIFFICULTY_EASY     = 'easy';
    public const DIFFICULTY_MEDIUM   = 'medium';
    public const DIFFICULTY_ADVANCED = 'advanced';

    /** Average adult reading speed, used when reading_minutes is not set. */
    public const WORDS_PER_MINUTE = 200;

    protected $table         = 'nato_help_articles';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'category_id', 'slug', 'title', 'summary', 'kind', 'body', 'page_key',
        'when_to_use', 'prerequisites', 'tips', 'mistakes', 'related', 'roles', 'screenshot_id', 'video_url',
        'sort_order', 'is_active', 'view_count',
        'status', 'version', 'difficulty', 'reading_minutes', 'created_by', 'keywords', 'featured',
    ];

    protected $validationRules = [
        'category_id' => 'required|is_natural_no_zero',
        'slug'        => 'required|max_length[120]|regex_match[/^[a-z0-9][a-z0-9-]*$/]',
        'title'       => 'required|max_length[200]',
        'kind'        => 'required|in_list[article,workflow]',
        'status'      => 'permit_empty|in_list[draft,published,archived]',
        'difficulty'  => 'permit_empty|in_list[easy,medium,advanced]',
    ];

    /**
     * Restrict a query to rows the role may see.
     *
     * An empty `roles` value means "visible to everyone" (Universal). Role
     * inheritance is deliberately NOT implied here — a teacher does not
     * automatically inherit school_admin content, because that would leak
     * administrative guidance the moment someone forgot to narrow a tag.
     * Authors opt in explicitly by listing both roles, e.g. "school_admin,teacher".
     */
    private function scopeRole(string $role): self
    {
        // Super admin authors and reviews everything, so bypass the filter.
        if ($role === 'super_admin') {
            return $this;
        }

        // Columns are table-qualified because search() joins
        // nato_help_categories, which carries its own `roles` column — an
        // unqualified filter there is ambiguous and MySQL rejects the query.
        return $this->groupStart()
            ->where('FIND_IN_SET(' . $this->db->escape($role) . ', nato_help_articles.roles) >', 0, false)
            ->orWhere('nato_help_articles.roles', '')
            ->groupEnd();
    }

    /**
     * Only published, active rows are ever returned to a reader. Drafts and
     * archived articles remain reachable through the CRUD, which queries the
     * model directly rather than through these read helpers.
     */
    private function scopeReadable(): self
    {
        return $this->where('nato_help_articles.is_active', 1)
            ->where('nato_help_articles.status', self::STATUS_PUBLISHED);
    }

    /**
     * Estimated reading time. Uses the stored override when an author set one,
     * otherwise derives it from the body word count. Always at least 1 minute,
     * so a short article never reads "0 min".
     */
    public static function readingMinutes(array $article): int
    {
        if (! empty($article['reading_minutes'])) {
            return (int) $article['reading_minutes'];
        }

        $text  = trim(strip_tags((string) ($article['body'] ?? '')));
        $words = $text === '' ? 0 : str_word_count($text);

        return max(1, (int) ceil($words / self::WORDS_PER_MINUTE));
    }

    /** Every published article the role may see, across all categories. */
    public function forRoleAll(string $role): array
    {
        return $this->scopeReadable()
            ->scopeRole($role)
            ->orderBy('category_id', 'ASC')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('title', 'ASC')
            ->findAll();
    }

    /**
     * Published article counts per category for a role, as [category_id => n].
     *
     * Lives here rather than in HelpService because $db is protected on CI4's
     * BaseModel. One grouped query replaces what would otherwise be a count per
     * category on the Help Center landing page — the module's most obvious N+1.
     */
    public function countsByCategory(string $role): array
    {
        $builder = $this->builder()
            ->select('category_id, COUNT(*) AS n')
            ->where('is_active', 1)
            ->where('status', self::STATUS_PUBLISHED);

        if ($role !== 'super_admin') {
            $builder->groupStart()
                ->where('FIND_IN_SET(' . $this->db->escape($role) . ', roles) >', 0, false)
                ->orWhere('roles', '')
                ->groupEnd();
        }

        $out = [];
        foreach ($builder->groupBy('category_id')->get()->getResultArray() as $r) {
            $out[(int) $r['category_id']] = (int) $r['n'];
        }

        return $out;
    }

    /** Articles in a category, filtered to the role. */
    public function forCategory(int $categoryId, string $role): array
    {
        return $this->scopeReadable()
            ->where('category_id', $categoryId)
            ->scopeRole($role)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('title', 'ASC')
            ->findAll();
    }

    public function bySlug(string $slug, string $role): ?array
    {
        return $this->scopeReadable()->where('slug', $slug)->scopeRole($role)->first();
    }

    /**
     * The guide bound to a screen, for the (?) slide-over.
     * Returns null when the page has no article yet — callers must render an
     * empty state rather than assuming content exists.
     */
    /**
     * Canonical form of a page key.
     *
     * Three places derive keys and they disagreed on separators: help_button()
     * in a view derives from the file path (app/Views/admin/school_attendance
     * -> "admin.school_attendance"), while the JS auto-injector and authored
     * articles derive from the URL (admin/school-attendance ->
     * "admin.school-attendance"). Matching literally meant the (?) icon opened
     * an empty state on every page whose route or folder contains a separator.
     *
     * Normalising underscores to hyphens on both sides makes the two forms
     * equivalent without having to rewrite every view or re-key every article.
     */
    public static function normaliseKey(string $pageKey): string
    {
        return str_replace('_', '-', strtolower(trim($pageKey)));
    }

    public function byPageKey(string $pageKey, string $role): ?array
    {
        // Compare on the normalised form so "admin.school_attendance" and
        // "admin.school-attendance" resolve to the same article.
        $key = $this->db->escape(self::normaliseKey($pageKey));

        return $this->scopeReadable()
            ->where("REPLACE(LOWER(nato_help_articles.page_key), '_', '-') = {$key}", null, false)
            ->scopeRole($role)
            ->first();
    }

    /**
     * Ranked free-text search across title, summary, body, keywords, page_key
     * and the parent category's title.
     *
     * Deliberately LIKE-based: the corpus is a few hundred short rows, so a
     * FULLTEXT index would add operational weight — and MySQL's 4-character
     * minimum word length would silently drop searches like "fee", which is a
     * real term in this product.
     *
     * Ranking is a weighted CASE rather than separate queries, so the whole
     * result set comes back in one round trip:
     *   0 title · 1 keywords · 2 summary · 3 category · 4 body/page_key
     */
    public function search(string $term, string $role, int $limit = 20): array
    {
        $term = trim($term);
        if ($term === '') {
            return [];
        }

        $like = $this->db->escape('%' . $term . '%');
        $rank = "CASE
                WHEN nato_help_articles.title    LIKE {$like} THEN 0
                WHEN nato_help_articles.keywords LIKE {$like} THEN 1
                WHEN nato_help_articles.summary  LIKE {$like} THEN 2
                WHEN c.title                     LIKE {$like} THEN 3
                ELSE 4 END";

        // Every word must appear somewhere (title, summary, body, keywords, page
        // key or category), in any order — so "split performers" finds a guide
        // that says "split among performers". The whole phrase still ranks first.
        $words = array_slice(array_values(array_unique(array_filter(
            preg_split('/\s+/u', mb_strtolower($term)) ?: [],
            static fn ($w) => mb_strlen($w) >= 2
        ))), 0, 6);
        if ($words === []) {
            $words = [$term];
        }

        $b = $this->select('nato_help_articles.*, c.title AS category_title, c.slug AS category_slug')
            ->join('nato_help_categories c', 'c.id = nato_help_articles.category_id', 'left')
            ->where('nato_help_articles.is_active', 1)
            ->where('nato_help_articles.status', self::STATUS_PUBLISHED)
            ->scopeRole($role);
        foreach ($words as $w) {
            $b->groupStart()
                ->like('nato_help_articles.title', $w)
                ->orLike('nato_help_articles.summary', $w)
                ->orLike('nato_help_articles.body', $w)
                ->orLike('nato_help_articles.keywords', $w)
                ->orLike('nato_help_articles.page_key', $w)
                ->orLike('c.title', $w)
            ->groupEnd();
        }

        return $b
            ->orderBy($rank, 'ASC', false)
            ->orderBy('nato_help_articles.view_count', 'DESC')
            ->findAll($limit);
    }

    /** Non-blocking popularity counter; failure must never break a page view. */
    public function recordView(int $id): void
    {
        try {
            $this->db->table($this->table)->where('id', $id)->increment('view_count');
        } catch (\Throwable $e) {
            log_message('debug', 'HelpArticleModel::recordView failed: ' . $e->getMessage());
        }
    }

    /**
     * Automatically discover related articles — no hardcoded relationships.
     *
     * Relatedness is scored in SQL so ranking happens in one query rather than
     * fetching candidates and sorting in PHP:
     *   +4 same category
     *   +3 shares any keyword
     *   +2 same screen area (page_key up to the last dot, e.g. "admin.students")
     *   +1 same difficulty
     *
     * The manual `related` CSV is retained as an author override: anything
     * listed there is force-ranked to the top. That is a deliberate escape
     * hatch, not the mechanism — with no CSV set, discovery is fully automatic.
     */
    public function relatedTo(array $article, string $role, int $limit = 5): array
    {
        $id         = (int) ($article['id'] ?? 0);
        $categoryId = (int) ($article['category_id'] ?? 0);
        $pageKey    = (string) ($article['page_key'] ?? '');
        $difficulty = (string) ($article['difficulty'] ?? '');

        // Screen area: "admin.students.index" -> "admin.students"
        $area = '';
        if ($pageKey !== '' && str_contains($pageKey, '.')) {
            $area = substr($pageKey, 0, strrpos($pageKey, '.'));
        }

        $score = ['0'];
        $score[] = $categoryId > 0 ? "CASE WHEN category_id = {$categoryId} THEN 4 ELSE 0 END" : '0';
        $score[] = $area !== ''
            ? 'CASE WHEN page_key LIKE ' . $this->db->escape($area . '%') . ' THEN 2 ELSE 0 END'
            : '0';
        $score[] = $difficulty !== ''
            ? 'CASE WHEN difficulty = ' . $this->db->escape($difficulty) . ' THEN 1 ELSE 0 END'
            : '0';

        // Each keyword contributes independently, so an article sharing three
        // keywords outranks one sharing a single keyword.
        foreach ($this->keywordList($article) as $kw) {
            $score[] = 'CASE WHEN keywords LIKE ' . $this->db->escape('%' . $kw . '%') . ' THEN 3 ELSE 0 END';
        }

        // Author override, ranked above everything discovered.
        $manual = array_filter(array_map('trim', explode(',', (string) ($article['related'] ?? ''))));
        $boost  = $manual === []
            ? '0'
            : 'CASE WHEN slug IN (' . implode(',', array_map(fn ($s) => $this->db->escape($s), $manual)) . ') THEN 100 ELSE 0 END';

        $expr = '(' . implode(' + ', $score) . ' + ' . $boost . ')';

        $rows = $this->select("nato_help_articles.*, {$expr} AS rel_score")
            ->where('nato_help_articles.is_active', 1)
            ->where('nato_help_articles.status', self::STATUS_PUBLISHED)
            ->where('nato_help_articles.id !=', $id)
            ->scopeRole($role)
            ->having('rel_score >', 0)
            ->orderBy('rel_score', 'DESC')
            ->orderBy('nato_help_articles.view_count', 'DESC')
            ->findAll($limit);

        return $rows;
    }

    /** Normalised keyword list for an article (keywords CSV + title words). */
    private function keywordList(array $article): array
    {
        $raw = (string) ($article['keywords'] ?? '');
        $kws = array_filter(array_map('trim', explode(',', $raw)));

        // Ignore very short tokens — they match almost everything.
        return array_values(array_filter($kws, static fn ($k) => mb_strlen($k) >= 3));
    }
}
