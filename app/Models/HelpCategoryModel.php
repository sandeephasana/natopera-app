<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Help Center categories (V1.1).
 *
 * Visibility is a CSV of roles matched with FIND_IN_SET rather than a junction
 * table — there are six fixed roles and no per-tenant variation, so the extra
 * table would buy nothing.
 */
class HelpCategoryModel extends Model
{
    protected $table         = 'nato_help_categories';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'slug', 'title', 'description', 'icon', 'roles', 'sort_order', 'is_active',
    ];

    protected $validationRules = [
        'slug'  => 'required|max_length[100]|regex_match[/^[a-z0-9][a-z0-9-]*$/]',
        'title' => 'required|max_length[150]',
    ];

    /** Active categories a given role may see, in display order. */
    public function forRole(string $role): array
    {
        return $this->where('is_active', 1)
            ->groupStart()
                ->where("FIND_IN_SET(" . $this->db->escape($role) . ", roles) >", 0, false)
                // An empty roles list means "everyone" — avoids having to list
                // all six roles on general-purpose categories.
                ->orWhere("roles", '')
            ->groupEnd()
            ->orderBy('sort_order', 'ASC')
            ->orderBy('title', 'ASC')
            ->findAll();
    }

    public function bySlug(string $slug): ?array
    {
        return $this->where('slug', $slug)->first();
    }
}
