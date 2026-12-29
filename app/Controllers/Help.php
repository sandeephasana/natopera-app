<?php

namespace App\Controllers;

use App\Services\Help\HelpService;

/**
 * Help Center presentation layer (V1.1 Phase 3).
 *
 * Every method delegates to HelpService — there is no SQL, no model access and
 * no business logic here. The controller's only jobs are: confirm someone is
 * logged in, hand the service a role, and render.
 *
 * AUTH NOTE
 * The Help Center spans all six portals, and no existing filter covers that
 * union: `auth` allows only student/teacher/staff, `adminAuth` only the admin
 * portal. Rather than widen an existing filter (which would change gating for
 * unrelated routes), each action calls guard(), which accepts any of the three
 * portal identities. Without this the routes would be public, and
 * HelpService::currentRole() defaults to 'student' — so anonymous visitors
 * would silently receive the student documentation set.
 *
 * Most actions return HTML fragments rather than full pages: the Help Center is
 * a drawer injected into whatever page the user is already on.
 */
class Help extends BaseController
{
    private HelpService $help;

    public function __construct()
    {
        $this->help = new HelpService();
    }

    // ── Access ───────────────────────────────────────────────────────────

    /** True when any portal identity is present in the session. */
    private function isLoggedIn(): bool
    {
        $s = session();

        return (bool) ($s->get('user_id') || $s->get('student_id') || $s->get('parent_account_id'));
    }

    /**
     * Returns null when access is allowed, or a response to send back.
     * AJAX callers get a 401 fragment; direct hits get redirected to login.
     */
    private function guard()
    {
        if ($this->isLoggedIn()) {
            return null;
        }

        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(401)
                ->setJSON(['error' => 'Please sign in to view help.']);
        }

        return redirect()->to(base_url('admin/login'))->with('error', 'Please login first.');
    }

    // ── Help Center home ─────────────────────────────────────────────────

    /**
     * Drawer contents: welcome, search, popular, recently updated, categories,
     * quick actions and FAQ — assembled from the service in one pass.
     */
    public function index()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $role     = $this->help->currentRole();
        $articles = $this->help->getArticles($role);

        // Popular / recent are derived from the same already-fetched set rather
        // than issuing extra queries for what is a small, role-filtered list.
        $popular = $articles;
        usort($popular, static fn ($a, $b) => (int) $b['view_count'] <=> (int) $a['view_count']);

        $recent = $articles;
        usort($recent, static fn ($a, $b) => strcmp((string) $b['updated_at'], (string) $a['updated_at']));

        return view('help/center', [
            'role'       => $role,
            'roleLabel'  => $this->roleLabel($role),
            'categories' => $this->help->getCategories($role),
            'popular'    => array_slice($popular, 0, 5),
            'recent'     => array_slice($recent, 0, 5),
            'faqs'       => array_slice($this->help->getFaq(null, $role), 0, 6),
            'total'      => count($articles),
        ]);
    }

    /** Articles within one category. */
    public function category(string $slug = '')
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $role     = $this->help->currentRole();
        $category = $this->help->getCategoryBySlug($slug, $role);

        if ($category === null) {
            return $this->notFound('That help category is not available.');
        }

        return view('help/category', [
            'role'     => $role,
            'category' => $category,
            'articles' => $this->help->getArticlesByCategory((int) $category['id'], $role),
            'faqs'     => $this->help->getFaq((int) $category['id'], $role),
        ]);
    }

    // ── Article / workflow ───────────────────────────────────────────────

    /**
     * A single article. Workflows additionally render their ordered steps.
     * Access failures and missing slugs are indistinguishable by design — a
     * "permission denied" message would confirm the article exists.
     */
    public function article(string $slug = '')
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $role    = $this->help->currentRole();
        $article = $this->help->getArticleBySlug($slug, $role);

        if ($article === null) {
            return $this->notFound('That guide is not available.');
        }

        return view('help/article', [
            'role'    => $role,
            'article' => $article,
            'steps'   => $article['is_workflow']
                ? $this->help->getWorkflowSteps((int) $article['id'], $role)
                : [],
            'related' => $this->help->getRelatedArticles((int) $article['id'], $role),
        ]);
    }

    // ── Page help — the (?) button on a screen ───────────────────────────

    /**
     * Guide bound to a screen via page_key, e.g. "admin.students.index".
     * A screen with no article yet renders an empty state, not an error: the
     * (?) button is present on every page before the content is written.
     */
    public function page(string $pageKey = '')
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $role    = $this->help->currentRole();
        $article = $this->help->getArticlesByScreen($pageKey, $role);

        return view('help/page_help', [
            'role'    => $role,
            'pageKey' => $pageKey,
            'article' => $article,
            'steps'   => ($article && $article['is_workflow'])
                ? $this->help->getWorkflowSteps((int) $article['id'], $role)
                : [],
            // The page panel lists more guides than an article does: a screen's
            // overview is the entry point to every task performed on it.
            'related' => $article
                ? $this->help->getRelatedArticles((int) $article['id'], $role, 10)
                : [],
        ]);
    }

    // ── Search ───────────────────────────────────────────────────────────

    /** Instant search fragment. Short/empty terms render a prompt, not an error. */
    public function search()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $role = $this->help->currentRole();
        $q    = trim((string) $this->request->getGet('q'));

        return view('help/search_results', [
            'role'      => $role,
            'roleLabel' => $this->roleLabel($role),
            'q'         => $q,
            'results'   => $q === '' ? [] : $this->help->search($q, $role),
            'tooShort'  => $q !== '' && mb_strlen($q) < 2,
        ]);
    }

    /** FAQ accordion, optionally scoped to a category. */
    public function faq()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $role       = $this->help->currentRole();
        $categoryId = $this->request->getGet('category');

        return view('help/faq', [
            'role' => $role,
            'faqs' => $this->help->getFaq($categoryId !== null ? (int) $categoryId : null, $role),
        ]);
    }

    // ── Tour APIs ────────────────────────────────────────────────────────

    /** Whether the first-login tour should run for the current user. */
    public function tourStatus()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $key = (string) ($this->request->getGet('key') ?: 'first_login');

        return $this->response->setJSON([
            'show' => $this->help->shouldShowTour($key),
            'role' => $this->help->currentRole(),
        ]);
    }

    /** Mark the tour finished or skipped. Idempotent at the service layer. */
    public function tourComplete()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        [$type, $id]   = $this->help->currentIdentity();
        $key           = (string) ($this->request->getPost('key') ?: 'first_login');
        $skipped       = (bool) $this->request->getPost('skipped');

        $ok = $this->help->recordTourCompletion($type, $id, $key, $skipped);

        return $this->response->setJSON(['ok' => $ok]);
    }

    /** Replay the tour — "Restart tour" from the Help Center. */
    public function tourRestart()
    {
        if ($r = $this->guard()) {
            return $r;
        }

        $this->help->resetTour((string) ($this->request->getPost('key') ?: 'first_login'));

        return $this->response->setJSON(['ok' => true]);
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    /** Consistent empty/error fragment for the drawer. */
    private function notFound(string $message)
    {
        return $this->response->setStatusCode(404)
            ->setBody(view('help/not_found', ['message' => $message]));
    }

    private function roleLabel(string $role): string
    {
        return [
            'super_admin'     => 'Super Admin',
            'school_admin'    => 'School Admin',
            'affiliate_admin' => 'Affiliate',
            'staff'           => 'Staff',
            'teacher'         => 'Teacher',
            'parent'          => 'Parent',
            'student'         => 'Student',
        ][$role] ?? 'User';
    }
}
