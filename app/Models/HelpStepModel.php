<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Ordered steps belonging to a workflow guide (V1.1).
 *
 * Steps carry no `roles` of their own — they inherit visibility from their
 * parent article, which is the only thing that can be reached directly.
 */
class HelpStepModel extends Model
{
    protected $table         = 'nato_help_steps';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = ['article_id', 'step_no', 'title', 'body', 'screenshot_id'];

    protected $validationRules = [
        'article_id' => 'required|is_natural_no_zero',
        'title'      => 'required|max_length[200]',
    ];

    /**
     * Steps for an article, each with its screenshot joined in (or nulls when
     * none has been uploaded yet — the view renders an empty state).
     */
    public function forArticle(int $articleId): array
    {
        return $this->select('nato_help_steps.*,
                s.file_path AS shot_path, s.alt_text AS shot_alt,
                s.title AS shot_title, s.description AS shot_desc,
                s.highlight_x, s.highlight_y, s.highlight_w, s.highlight_h')
            ->join('nato_help_screenshots s', 's.id = nato_help_steps.screenshot_id', 'left')
            ->where('nato_help_steps.article_id', $articleId)
            ->orderBy('nato_help_steps.step_no', 'ASC')
            ->findAll();
    }

    /** Next step number for an article, so the CRUD can default sensibly. */
    public function nextStepNo(int $articleId): int
    {
        $row = $this->selectMax('step_no', 'mx')->where('article_id', $articleId)->first();

        return (int) ($row['mx'] ?? 0) + 1;
    }
}
