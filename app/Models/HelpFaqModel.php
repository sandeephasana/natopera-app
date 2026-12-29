<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Searchable FAQ entries (V1.1).
 *
 * `tags` widens search beyond the question wording — someone typing "password"
 * should find "How do I reset my login?" even though the words differ.
 */
class HelpFaqModel extends Model
{
    protected $table         = 'nato_help_faq';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = ['question', 'answer', 'category_id', 'tags', 'roles', 'sort_order', 'is_active'];

    protected $validationRules = [
        'question' => 'required|max_length[255]',
        'answer'   => 'required',
    ];

    private function scopeRole(string $role): self
    {
        // Super admin authors and reviews everything.
        if ($role === 'super_admin') {
            return $this;
        }

        return $this->groupStart()
            ->where("FIND_IN_SET(" . $this->db->escape($role) . ", roles) >", 0, false)
            ->orWhere('roles', '')
            ->groupEnd();
    }

    /**
     * FAQs for a role, optionally narrowed to one category.
     * Passing null returns every FAQ the role may see, general ones included.
     */
    public function forRole(string $role, ?int $categoryId = null): array
    {
        $this->where('is_active', 1)->scopeRole($role);

        if ($categoryId !== null) {
            $this->where('category_id', $categoryId);
        }

        return $this->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    public function search(string $term, string $role, int $limit = 10): array
    {
        $term = trim($term);
        if ($term === '') {
            return [];
        }

        return $this->where('is_active', 1)
            ->scopeRole($role)
            ->groupStart()
                ->like('question', $term)
                ->orLike('answer', $term)
                ->orLike('tags', $term)
            ->groupEnd()
            ->orderBy('sort_order', 'ASC')
            ->findAll($limit);
    }
}
