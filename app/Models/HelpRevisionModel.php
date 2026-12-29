<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Article revision history (V1.1 Phase 5).
 *
 * Each row is a whole-row JSON snapshot of nato_help_articles taken *before*
 * an edit is applied, so revision N holds the state the article had prior to
 * save N. Restoring writes the snapshot back and records a fresh revision, so
 * a restore is itself undoable rather than destroying the history it came from.
 */
class HelpRevisionModel extends Model
{
    protected $table         = 'nato_help_revisions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = ['article_id', 'revision', 'snapshot', 'status', 'note', 'created_by', 'created_at'];

    /** Fields excluded from snapshots — volatile counters, not editorial content. */
    private const IGNORE = ['view_count', 'created_at', 'updated_at'];

    /** Next revision number for an article. */
    public function nextRevision(int $articleId): int
    {
        $row = $this->selectMax('revision', 'mx')->where('article_id', $articleId)->first();

        return (int) ($row['mx'] ?? 0) + 1;
    }

    /**
     * Snapshot an article's current state.
     * Silent on failure: losing a history entry must never block a save.
     */
    public function snapshot(array $article, ?string $note = null, ?int $userId = null): bool
    {
        $id = (int) ($article['id'] ?? 0);
        if ($id <= 0) {
            return false;
        }

        try {
            return (bool) $this->insert([
                'article_id' => $id,
                'revision'   => $this->nextRevision($id),
                'snapshot'   => json_encode($article, JSON_UNESCAPED_UNICODE),
                'status'     => $article['status'] ?? null,
                'note'       => $note !== null ? mb_substr($note, 0, 255) : null,
                'created_by' => $userId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'HelpRevisionModel::snapshot failed: ' . $e->getMessage());

            return false;
        }
    }

    public function forArticle(int $articleId): array
    {
        return $this->where('article_id', $articleId)->orderBy('revision', 'DESC')->findAll(50);
    }

    /** Decoded snapshot, or null when the row is missing or unparseable. */
    public function decoded(int $revisionId): ?array
    {
        $row = $this->find($revisionId);
        if ($row === null) {
            return null;
        }

        $data = json_decode((string) $row['snapshot'], true);

        return is_array($data) ? $data : null;
    }

    /**
     * Field-level differences between two article states.
     * Returns [field => ['old' => …, 'new' => …]] for the "View Changes" screen.
     */
    public function diff(array $old, array $new): array
    {
        $out  = [];
        $keys = array_unique(array_merge(array_keys($old), array_keys($new)));

        foreach ($keys as $k) {
            if (in_array($k, self::IGNORE, true) || $k === 'id') {
                continue;
            }

            $a = (string) ($old[$k] ?? '');
            $b = (string) ($new[$k] ?? '');

            if ($a !== $b) {
                $out[$k] = ['old' => $a, 'new' => $b];
            }
        }

        return $out;
    }
}
