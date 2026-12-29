<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Uploaded screenshots used by articles and workflow steps (V1.1).
 *
 * Files live under FCPATH/uploads/help/ — the same FCPATH convention the rest
 * of the app uses. `file_path` is stored relative to FCPATH so the record stays
 * valid if the site moves domain or document root.
 *
 * Highlight coordinates are percentages, not pixels, so a callout box keeps
 * pointing at the right control when the image scales on smaller screens.
 */
class HelpScreenshotModel extends Model
{
    protected $table         = 'nato_help_screenshots';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'title', 'description', 'file_path', 'alt_text', 'screen',
        'highlight_x', 'highlight_y', 'highlight_w', 'highlight_h', 'uploaded_by',
    ];

    protected $validationRules = [
        'title'     => 'required|max_length[150]',
        'file_path' => 'required|max_length[255]',
    ];

    /** Public URL for a stored screenshot. */
    public static function urlFor(?string $filePath): ?string
    {
        return $filePath ? base_url($filePath) : null;
    }

    /** True when the row carries a usable highlight rectangle. */
    public static function hasHighlight(array $shot): bool
    {
        return $shot['highlight_w'] !== null && (float) $shot['highlight_w'] > 0
            && $shot['highlight_h'] !== null && (float) $shot['highlight_h'] > 0;
    }

    public function recent(int $limit = 50): array
    {
        return $this->orderBy('id', 'DESC')->findAll($limit);
    }

    /**
     * Delete the row and its file together. The FK is ON DELETE SET NULL, so
     * articles and steps survive with an empty image rather than vanishing.
     */
    public function deleteWithFile(int $id): bool
    {
        $row = $this->find($id);
        if ($row === null) {
            return false;
        }

        $abs = FCPATH . ltrim((string) $row['file_path'], '/');
        if (is_file($abs)) {
            @unlink($abs);
        }

        return (bool) $this->delete($id);
    }
}
