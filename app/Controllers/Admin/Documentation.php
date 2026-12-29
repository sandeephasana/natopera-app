<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\HelpArticleModel;
use App\Models\HelpCategoryModel;
use App\Models\HelpFaqModel;
use App\Models\HelpRevisionModel;
use App\Models\HelpScreenshotModel;
use App\Models\HelpStepModel;
use App\Services\Help\HelpService;

/**
 * Help Content Management (V1.1 Phase 5) — Super Admin only.
 *
 * The authoring counterpart to the read-only Help Center. It writes directly
 * through the Help models rather than through HelpService: that service is a
 * *reader*, and every one of its methods filters to published + role-visible
 * rows. An editor must see drafts and archived content, so routing writes
 * through it would be both wrong and a change to frozen code.
 *
 * HelpService is still used for one thing — role/article preview — because
 * previewing "as a Teacher" should exercise exactly the same filtering a
 * teacher's browser would.
 *
 * PERMISSIONS: super_admin only, enforced in the constructor. Every other role
 * reaches help content solely through the read-only Help Center.
 */
class Documentation extends BaseController
{
    private HelpCategoryModel $categories;
    private HelpArticleModel $articles;
    private HelpStepModel $steps;
    private HelpFaqModel $faq;
    private HelpScreenshotModel $shots;
    private HelpRevisionModel $revisions;

    /** Screenshots live under FCPATH, matching the app-wide upload convention. */
    private const UPLOAD_DIR = 'uploads/help/';

    public function __construct()
    {
        // Mirrors the gate used by Admin\Subscriptions: a non-super-admin gets
        // a 404, not a 403 — the module's existence isn't disclosed.
        if (session()->get('user_role') !== 'super_admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->categories = new HelpCategoryModel();
        $this->articles   = new HelpArticleModel();
        $this->steps      = new HelpStepModel();
        $this->faq        = new HelpFaqModel();
        $this->shots      = new HelpScreenshotModel();
        $this->revisions  = new HelpRevisionModel();
    }

    private function uid(): ?int
    {
        $id = (int) session()->get('user_id');

        return $id > 0 ? $id : null;
    }

    /** Drop cached category lists after any content write. */
    private function bust(): void
    {
        (new HelpService())->clearCache();
    }

    // ── Dashboard ────────────────────────────────────────────────────────

    public function index()
    {
        return view('admin/documentation/index', [
            'title'  => 'Documentation',
            'counts' => [
                'categories' => $this->categories->countAllResults(),
                'articles'   => $this->articles->countAllResults(),
                'published'  => $this->articles->where('status', HelpArticleModel::STATUS_PUBLISHED)->countAllResults(),
                'drafts'     => $this->articles->where('status', HelpArticleModel::STATUS_DRAFT)->countAllResults(),
                'faq'        => $this->faq->countAllResults(),
                'shots'      => $this->shots->countAllResults(),
            ],
            'recent' => $this->articles->orderBy('updated_at', 'DESC')->findAll(8),
        ]);
    }

    // ── Categories ───────────────────────────────────────────────────────

    public function categories()
    {
        return view('admin/documentation/categories', [
            'title'      => 'Help Categories',
            'categories' => $this->categories->orderBy('sort_order', 'ASC')->findAll(),
            'counts'     => $this->articles->countsByCategory('super_admin'),
        ]);
    }

    public function categorySave()
    {
        $id   = (int) $this->request->getPost('id');
        $slug = $this->slugify((string) $this->request->getPost('slug'), (string) $this->request->getPost('title'));

        // Slug uniqueness is enforced here as well as by the unique index, so
        // the editor gets a readable message instead of a database error.
        if ($this->slugTaken('nato_help_categories', $slug, $id)) {
            return redirect()->back()->withInput()->with('error', 'That slug is already used by another category.');
        }

        $data = [
            'slug'        => $slug,
            'title'       => trim((string) $this->request->getPost('title')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'icon'        => trim((string) $this->request->getPost('icon')) ?: null,
            'roles'       => $this->rolesCsv(),
            'sort_order'  => (int) $this->request->getPost('sort_order'),
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ];

        $ok = $id > 0 ? $this->categories->update($id, $data) : $this->categories->insert($data);
        if (! $ok) {
            return redirect()->back()->withInput()
                ->with('error', implode(' ', $this->categories->errors()) ?: 'Could not save the category.');
        }

        $this->bust();

        return redirect()->to(base_url('admin/documentation/categories'))
            ->with('success', $id > 0 ? 'Category updated.' : 'Category created.');
    }

    /**
     * Delete a category.
     * Refused while articles still reference it: the FK is ON DELETE CASCADE,
     * so proceeding would silently destroy every article inside it.
     */
    public function categoryDelete(int $id)
    {
        $n = $this->articles->where('category_id', $id)->countAllResults();
        if ($n > 0) {
            return redirect()->back()->with('error',
                "Move or delete this category's {$n} article(s) first — deleting it would remove them too.");
        }

        $this->categories->delete($id);
        $this->bust();

        return redirect()->back()->with('success', 'Category deleted.');
    }

    // ── Articles ─────────────────────────────────────────────────────────

    public function articles()
    {
        $status = (string) ($this->request->getGet('status') ?? '');
        $cat    = (int) ($this->request->getGet('category') ?? 0);
        $q      = trim((string) ($this->request->getGet('q') ?? ''));

        $m = $this->articles->select('nato_help_articles.*, c.title AS category_title')
            ->join('nato_help_categories c', 'c.id = nato_help_articles.category_id', 'left');

        if ($status !== '') { $m->where('nato_help_articles.status', $status); }
        if ($cat > 0)       { $m->where('nato_help_articles.category_id', $cat); }
        if ($q !== '') {
            $m->groupStart()
                ->like('nato_help_articles.title', $q)
                ->orLike('nato_help_articles.slug', $q)
                ->orLike('nato_help_articles.page_key', $q)
                ->groupEnd();
        }

        return view('admin/documentation/articles', [
            'title'      => 'Help Articles',
            'articles'   => $m->orderBy('nato_help_articles.updated_at', 'DESC')->findAll(200),
            'categories' => $this->categories->orderBy('title')->findAll(),
            'filters'    => ['status' => $status, 'category' => $cat, 'q' => $q],
        ]);
    }

    public function articleForm(int $id = 0)
    {
        $article = $id > 0 ? $this->articles->find($id) : null;
        if ($id > 0 && $article === null) {
            return redirect()->to(base_url('admin/documentation/articles'))->with('error', 'Article not found.');
        }

        return view('admin/documentation/article_form', [
            'title'      => $article ? 'Edit Article' : 'New Article',
            'article'    => $article,
            'categories' => $this->categories->orderBy('title')->findAll(),
            'steps'      => $article ? $this->steps->forArticle($id) : [],
            'shots'      => $this->shots->recent(200),
            'revisions'  => $article ? $this->revisions->forArticle($id) : [],
            'allSlugs'   => $this->articles->select('slug, title')->orderBy('title')->findAll(300),
        ]);
    }

    public function articleSave()
    {
        $id   = (int) $this->request->getPost('id');
        $slug = $this->slugify((string) $this->request->getPost('slug'), (string) $this->request->getPost('title'));

        if ($this->slugTaken('nato_help_articles', $slug, $id)) {
            return redirect()->back()->withInput()->with('error', 'That slug is already used by another article.');
        }

        $pageKey = trim((string) $this->request->getPost('page_key')) ?: null;
        if ($pageKey !== null && $this->pageKeyTaken($pageKey, $id)) {
            return redirect()->back()->withInput()
                ->with('error', "Page key \"{$pageKey}\" is already bound to another article — a screen can only have one guide.");
        }

        $categoryId = (int) $this->request->getPost('category_id');
        if ($this->categories->find($categoryId) === null) {
            return redirect()->back()->withInput()->with('error', 'Choose a valid category.');
        }

        $related = $this->validRelated((string) $this->request->getPost('related'), $slug);

        $video = trim((string) $this->request->getPost('video_url'));
        if ($video !== '' && HelpService::videoEmbed($video) === null) {
            return redirect()->back()->withInput()->with('error',
                'Tutorial video must be a YouTube or Vimeo link, or an .mp4/.webm file already uploaded to uploads/help/videos/.');
        }

        $data = [
            'category_id'     => $categoryId,
            'slug'            => $slug,
            'title'           => trim((string) $this->request->getPost('title')),
            'summary'         => trim((string) $this->request->getPost('summary')) ?: null,
            'kind'            => $this->request->getPost('kind') === HelpArticleModel::KIND_WORKFLOW
                                    ? HelpArticleModel::KIND_WORKFLOW : HelpArticleModel::KIND_ARTICLE,
            'body'            => (string) $this->request->getPost('body'),
            'page_key'        => $pageKey,
            'when_to_use'     => trim((string) $this->request->getPost('when_to_use')) ?: null,
            'tips'            => trim((string) $this->request->getPost('tips')) ?: null,
            'mistakes'        => trim((string) $this->request->getPost('mistakes')) ?: null,
            'prerequisites'   => trim((string) $this->request->getPost('prerequisites')) ?: null,
            'video_url'       => trim((string) $this->request->getPost('video_url')) ?: null,
            'related'         => $related ?: null,
            'roles'           => $this->rolesCsv(),
            'keywords'        => trim((string) $this->request->getPost('keywords')) ?: null,
            'screenshot_id'   => (int) $this->request->getPost('screenshot_id') ?: null,
            'difficulty'      => in_array($this->request->getPost('difficulty'), ['easy', 'medium', 'advanced'], true)
                                    ? $this->request->getPost('difficulty') : 'easy',
            'reading_minutes' => (int) $this->request->getPost('reading_minutes') ?: null,
            'version'         => trim((string) $this->request->getPost('version')) ?: '1.0',
            'status'          => in_array($this->request->getPost('status'), ['draft', 'published', 'archived'], true)
                                    ? $this->request->getPost('status') : 'draft',
            'sort_order'      => (int) $this->request->getPost('sort_order'),
            'featured'        => $this->request->getPost('featured') ? 1 : 0,
            'is_active'       => $this->request->getPost('is_active') ? 1 : 0,
        ];

        if ($id > 0) {
            // Snapshot the pre-edit state so the change is reversible.
            $before = $this->articles->find($id);
            if ($before !== null) {
                $this->revisions->snapshot($before, (string) $this->request->getPost('revision_note'), $this->uid());
            }
            $ok = $this->articles->update($id, $data);
        } else {
            $data['created_by'] = $this->uid();
            $ok = $this->articles->insert($data);
            $id = $ok ? (int) $this->articles->getInsertID() : 0;
        }

        if (! $ok) {
            return redirect()->back()->withInput()
                ->with('error', implode(' ', $this->articles->errors()) ?: 'Could not save the article.');
        }

        $this->bust();

        return redirect()->to(base_url('admin/documentation/articles/edit/' . $id))
            ->with('success', 'Article saved.');
    }

    /** One-click status transitions from the list screen. */
    public function articleStatus(int $id, string $status)
    {
        if (! in_array($status, ['draft', 'published', 'archived'], true)) {
            return redirect()->back()->with('error', 'Unknown status.');
        }

        $before = $this->articles->find($id);
        if ($before === null) {
            return redirect()->back()->with('error', 'Article not found.');
        }

        $this->revisions->snapshot($before, 'Status → ' . $status, $this->uid());
        $this->articles->update($id, ['status' => $status]);
        $this->bust();

        return redirect()->back()->with('success', 'Article ' . $status . '.');
    }

    public function articleDelete(int $id)
    {
        // Steps and revisions cascade via FK; screenshots are SET NULL and stay
        // in the library for reuse.
        $this->articles->delete($id);
        $this->bust();

        return redirect()->to(base_url('admin/documentation/articles'))->with('success', 'Article deleted.');
    }

    // ── Workflow steps ───────────────────────────────────────────────────

    public function stepSave()
    {
        $articleId = (int) $this->request->getPost('article_id');
        if ($this->articles->find($articleId) === null) {
            return redirect()->back()->with('error', 'Article not found.');
        }

        $id   = (int) $this->request->getPost('id');
        $data = [
            'article_id'    => $articleId,
            'step_no'       => (int) $this->request->getPost('step_no') ?: $this->steps->nextStepNo($articleId),
            'title'         => trim((string) $this->request->getPost('title')),
            'body'          => trim((string) $this->request->getPost('body')) ?: null,
            'screenshot_id' => (int) $this->request->getPost('screenshot_id') ?: null,
        ];

        $ok = $id > 0 ? $this->steps->update($id, $data) : $this->steps->insert($data);
        if (! $ok) {
            return redirect()->back()->with('error', implode(' ', $this->steps->errors()) ?: 'Could not save the step.');
        }

        return redirect()->to(base_url('admin/documentation/articles/edit/' . $articleId) . '#steps')
            ->with('success', 'Step saved.');
    }

    public function stepDelete(int $id)
    {
        $step = $this->steps->find($id);
        $this->steps->delete($id);

        return redirect()->to(base_url('admin/documentation/articles/edit/' . (int) ($step['article_id'] ?? 0)) . '#steps')
            ->with('success', 'Step deleted.');
    }

    // ── FAQ ──────────────────────────────────────────────────────────────

    public function faqs()
    {
        return view('admin/documentation/faq', [
            'title'      => 'Help FAQ',
            'faqs'       => $this->faq->orderBy('sort_order', 'ASC')->findAll(500),
            'categories' => $this->categories->orderBy('title')->findAll(),
        ]);
    }

    public function faqSave()
    {
        $id   = (int) $this->request->getPost('id');
        $data = [
            'question'    => trim((string) $this->request->getPost('question')),
            'answer'      => trim((string) $this->request->getPost('answer')),
            'category_id' => (int) $this->request->getPost('category_id') ?: null,
            'tags'        => trim((string) $this->request->getPost('tags')) ?: null,
            'roles'       => $this->rolesCsv(),
            'sort_order'  => (int) $this->request->getPost('sort_order'),
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ];

        $ok = $id > 0 ? $this->faq->update($id, $data) : $this->faq->insert($data);
        if (! $ok) {
            return redirect()->back()->withInput()
                ->with('error', implode(' ', $this->faq->errors()) ?: 'Could not save the FAQ.');
        }

        return redirect()->to(base_url('admin/documentation/faq'))->with('success', 'FAQ saved.');
    }

    public function faqDelete(int $id)
    {
        $this->faq->delete($id);

        return redirect()->back()->with('success', 'FAQ deleted.');
    }

    // ── Screenshot library ───────────────────────────────────────────────

    public function screenshots()
    {
        return view('admin/documentation/screenshots', [
            'title' => 'Screenshot Library',
            'shots' => $this->shots->orderBy('id', 'DESC')->findAll(300),
        ]);
    }

    /**
     * Upload or replace a screenshot.
     *
     * Validated by extension AND MIME, and written with a generated name — an
     * attacker-supplied filename must never reach the filesystem, and uploads/
     * is inside the document root on this deployment.
     */
    public function screenshotSave()
    {
        $id   = (int) $this->request->getPost('id');
        $file = $this->request->getFile('image');

        $data = [
            'title'       => trim((string) $this->request->getPost('title')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'alt_text'    => trim((string) $this->request->getPost('alt_text')) ?: null,
            'screen'      => trim((string) $this->request->getPost('screen')) ?: null,
            'highlight_x' => $this->numOrNull($this->request->getPost('highlight_x')),
            'highlight_y' => $this->numOrNull($this->request->getPost('highlight_y')),
            'highlight_w' => $this->numOrNull($this->request->getPost('highlight_w')),
            'highlight_h' => $this->numOrNull($this->request->getPost('highlight_h')),
        ];

        if ($file !== null && $file->isValid() && ! $file->hasMoved()) {
            $ext  = strtolower($file->getClientExtension());
            $mime = (string) $file->getMimeType();

            if (! in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true)
                || ! in_array($mime, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true)) {
                return redirect()->back()->with('error', 'Upload a PNG, JPG, GIF or WEBP image.');
            }
            if ($file->getSize() > 5 * 1024 * 1024) {
                return redirect()->back()->with('error', 'Images must be 5 MB or smaller.');
            }

            $dir = FCPATH . self::UPLOAD_DIR;
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $name = bin2hex(random_bytes(8)) . '.' . $ext;   // never the client's name
            $file->move($dir, $name);

            // Replacing: remove the old file so the library doesn't accumulate orphans.
            if ($id > 0 && ($old = $this->shots->find($id)) !== null) {
                $abs = FCPATH . ltrim((string) $old['file_path'], '/');
                if (is_file($abs)) {
                    @unlink($abs);
                }
            }

            $data['file_path']   = self::UPLOAD_DIR . $name;
            $data['uploaded_by'] = $this->uid();
        } elseif ($id === 0) {
            return redirect()->back()->with('error', 'Choose an image to upload.');
        }

        $ok = $id > 0 ? $this->shots->update($id, $data) : $this->shots->insert($data);
        if (! $ok) {
            return redirect()->back()
                ->with('error', implode(' ', $this->shots->errors()) ?: 'Could not save the screenshot.');
        }

        return redirect()->to(base_url('admin/documentation/screenshots'))->with('success', 'Screenshot saved.');
    }

    public function screenshotDelete(int $id)
    {
        $this->shots->deleteWithFile($id);

        return redirect()->back()->with('success', 'Screenshot deleted.');
    }

    // ── Preview ──────────────────────────────────────────────────────────

    /**
     * Preview an article as a given role.
     *
     * Deliberately routed through HelpService so the preview exercises the same
     * filtering a real user's browser would — including returning nothing when
     * the article is invisible to that role, which is the case worth checking.
     */
    public function preview(int $id)
    {
        $role    = (string) ($this->request->getGet('role') ?? 'school_admin');
        $device  = (string) ($this->request->getGet('device') ?? 'desktop');
        $help    = new HelpService();
        $article = $this->articles->find($id);

        if ($article === null) {
            return redirect()->to(base_url('admin/documentation/articles'))->with('error', 'Article not found.');
        }

        $visible = $help->getArticleBySlug((string) $article['slug'], $role);

        return view('admin/documentation/preview', [
            'title'   => 'Preview · ' . $article['title'],
            'article' => $visible,
            'raw'     => $article,
            'role'    => $role,
            'device'  => in_array($device, ['desktop', 'tablet', 'mobile'], true) ? $device : 'desktop',
            'steps'   => $visible ? $help->getWorkflowSteps($id, $role) : [],
            'related' => $visible ? $help->getRelatedArticles($id, $role) : [],
            'roles'   => HelpService::ROLES,
        ]);
    }

    /** Live search preview while editing — how this content ranks for a term. */
    public function searchPreview()
    {
        $q    = trim((string) $this->request->getGet('q'));
        $role = (string) ($this->request->getGet('role') ?? 'school_admin');

        return view('admin/documentation/_search_preview', [
            'q'       => $q,
            'role'    => $role,
            'results' => $q === '' ? [] : (new HelpService())->search($q, $role, 10),
        ]);
    }

    // ── Revisions ────────────────────────────────────────────────────────

    public function revisions(int $articleId)
    {
        $article = $this->articles->find($articleId);
        if ($article === null) {
            return redirect()->to(base_url('admin/documentation/articles'))->with('error', 'Article not found.');
        }

        $revs = $this->revisions->forArticle($articleId);

        // Diff each revision against the one that followed it (newest against
        // the live article), so the list reads as "what this change did".
        $diffs = [];
        foreach ($revs as $i => $r) {
            $older = $this->revisions->decoded((int) $r['id']) ?? [];
            $newer = $i === 0 ? $article : ($this->revisions->decoded((int) $revs[$i - 1]['id']) ?? []);
            $diffs[$r['id']] = $this->revisions->diff($older, $newer);
        }

        return view('admin/documentation/revisions', [
            'title'     => 'History · ' . $article['title'],
            'article'   => $article,
            'revisions' => $revs,
            'diffs'     => $diffs,
        ]);
    }

    /** Restore a revision. The pre-restore state is snapshotted, so this is undoable. */
    public function revisionRestore(int $revisionId)
    {
        $snap = $this->revisions->decoded($revisionId);
        if ($snap === null) {
            return redirect()->back()->with('error', 'That revision could not be read.');
        }

        $articleId = (int) ($snap['id'] ?? 0);
        $current   = $this->articles->find($articleId);
        if ($current === null) {
            return redirect()->back()->with('error', 'The article no longer exists.');
        }

        $this->revisions->snapshot($current, 'Before restoring revision #' . $revisionId, $this->uid());

        unset($snap['id'], $snap['created_at'], $snap['updated_at'], $snap['view_count']);
        $this->articles->update($articleId, $snap);
        $this->bust();

        return redirect()->to(base_url('admin/documentation/articles/edit/' . $articleId))
            ->with('success', 'Revision restored. The previous state was saved to history.');
    }

    // ── Import / Export ──────────────────────────────────────────────────

    /** Full documentation backup as JSON. */
    public function export(string $what = 'all')
    {
        $payload = ['exported_at' => date('c'), 'version' => 1];

        if ($what === 'all' || $what === 'categories') { $payload['categories'] = $this->categories->findAll(); }
        if ($what === 'all' || $what === 'articles') {
            $payload['articles'] = $this->articles->findAll();
            $payload['steps']    = $this->steps->orderBy('article_id')->orderBy('step_no')->findAll();
        }
        if ($what === 'all' || $what === 'faq')         { $payload['faq'] = $this->faq->findAll(); }
        if ($what === 'all' || $what === 'screenshots') { $payload['screenshots'] = $this->shots->findAll(); }

        $name = 'natopera-help-' . $what . '-' . date('Ymd-His') . '.json';

        return $this->response
            ->setHeader('Content-Type', 'application/json')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $name . '"')
            ->setBody(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /** CSV export — articles or FAQ, for editing outside the app. */
    public function exportCsv(string $what = 'articles')
    {
        if ($what === 'faq') {
            $cols = ['id', 'question', 'answer', 'category_id', 'tags', 'roles', 'sort_order', 'is_active'];
            $rows = $this->faq->findAll();
        } else {
            $cols = ['id', 'category_id', 'slug', 'title', 'summary', 'kind', 'status', 'roles',
                     'page_key', 'keywords', 'difficulty', 'version', 'sort_order', 'featured', 'is_active', 'body'];
            $rows = $this->articles->findAll();
        }

        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, $cols);
        foreach ($rows as $r) {
            fputcsv($fh, array_map(static fn ($c) => $r[$c] ?? '', $cols));
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $this->response
            ->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', 'attachment; filename="natopera-help-' . $what . '-' . date('Ymd') . '.csv"')
            ->setBody($csv);
    }

    public function importForm()
    {
        return view('admin/documentation/import', ['title' => 'Import Documentation']);
    }

    /**
     * Import a JSON export.
     *
     * Upsert by slug rather than id: ids differ between environments, and
     * matching on them would either collide with unrelated rows or duplicate
     * everything. Categories are imported first so articles can resolve theirs.
     */
    public function import()
    {
        $file = $this->request->getFile('file');
        if ($file === null || ! $file->isValid()) {
            return redirect()->back()->with('error', 'Choose a JSON file to import.');
        }
        if (strtolower($file->getClientExtension()) !== 'json') {
            return redirect()->back()->with('error', 'Only .json exports can be imported.');
        }

        $data = json_decode((string) file_get_contents($file->getTempName()), true);
        if (! is_array($data)) {
            return redirect()->back()->with('error', 'That file is not valid JSON.');
        }

        $dry     = (bool) $this->request->getPost('dry_run');
        $report  = ['categories' => 0, 'articles' => 0, 'faq' => 0, 'skipped' => 0];
        $slugMap = [];

        foreach (($data['categories'] ?? []) as $c) {
            if (empty($c['slug'])) { $report['skipped']++; continue; }
            $existing = $this->categories->bySlug($c['slug']);
            if (! $dry) {
                unset($c['id']);
                $existing ? $this->categories->update($existing['id'], $c) : $this->categories->insert($c);
            }
            $slugMap[$c['slug']] = $existing['id'] ?? null;
            $report['categories']++;
        }

        // Re-read so freshly inserted categories are resolvable by slug.
        $catBySlug = [];
        foreach ($this->categories->findAll() as $c) {
            $catBySlug[$c['slug']] = (int) $c['id'];
        }
        $catById = [];
        foreach (($data['categories'] ?? []) as $c) {
            if (isset($c['id'], $c['slug'])) { $catById[(int) $c['id']] = $c['slug']; }
        }

        foreach (($data['articles'] ?? []) as $a) {
            if (empty($a['slug'])) { $report['skipped']++; continue; }

            // Remap the foreign category id through its slug.
            $srcSlug = $catById[(int) ($a['category_id'] ?? 0)] ?? null;
            $newCat  = $srcSlug !== null ? ($catBySlug[$srcSlug] ?? null) : null;
            if ($newCat === null) { $report['skipped']++; continue; }

            $a['category_id'] = $newCat;
            $existing = $this->articles->where('slug', $a['slug'])->first();
            if (! $dry) {
                unset($a['id']);
                $existing ? $this->articles->update($existing['id'], $a) : $this->articles->insert($a);
            }
            $report['articles']++;
        }

        foreach (($data['faq'] ?? []) as $f) {
            if (empty($f['question'])) { $report['skipped']++; continue; }
            $existing = $this->faq->where('question', $f['question'])->first();
            if (! $dry) {
                unset($f['id'], $f['category_id']);   // category ids are not portable
                $existing ? $this->faq->update($existing['id'], $f) : $this->faq->insert($f);
            }
            $report['faq']++;
        }

        $this->bust();

        $msg = ($dry ? 'Dry run: ' : 'Imported: ')
            . "{$report['categories']} categories, {$report['articles']} articles, {$report['faq']} FAQs"
            . ($report['skipped'] > 0 ? ", {$report['skipped']} skipped" : '');

        return redirect()->back()->with($dry ? 'info' : 'success', $msg);
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    private function rolesCsv(): string
    {
        $roles = (array) ($this->request->getPost('roles') ?? []);
        $roles = array_values(array_intersect($roles, HelpService::ROLES));

        // Empty means Universal — visible to everyone.
        return implode(',', $roles);
    }

    private function slugify(string $slug, string $fallback): string
    {
        $src = trim($slug) !== '' ? $slug : $fallback;
        $out = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $src), '-'));

        return $out !== '' ? mb_substr($out, 0, 120) : 'untitled-' . substr(bin2hex(random_bytes(3)), 0, 6);
    }

    private function slugTaken(string $table, string $slug, int $exceptId): bool
    {
        $row = db_connect()->table($table)->select('id')->where('slug', $slug)->get()->getRowArray();

        return $row !== null && (int) $row['id'] !== $exceptId;
    }

    private function pageKeyTaken(string $key, int $exceptId): bool
    {
        $row = $this->articles->select('id')->where('page_key', $key)->first();

        return $row !== null && (int) $row['id'] !== $exceptId;
    }

    /** Keep only related slugs that actually exist, and never self-reference. */
    private function validRelated(string $csv, string $ownSlug): string
    {
        $want = array_filter(array_map('trim', explode(',', $csv)));
        if ($want === []) {
            return '';
        }

        $found = array_column($this->articles->select('slug')->whereIn('slug', $want)->findAll(), 'slug');

        return implode(',', array_values(array_diff($found, [$ownSlug])));
    }

    private function numOrNull($v): ?float
    {
        return ($v === null || $v === '') ? null : (float) $v;
    }
}
