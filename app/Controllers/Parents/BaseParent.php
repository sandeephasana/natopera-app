<?php

namespace App\Controllers\Parents;

use App\Controllers\BaseController;
use App\Models\ParentModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Shared base for the Parent Portal. Resolves the parent identity (email +
 * tenant) and the currently-selected child from the session, and provides
 * ownership guards so a parent can only ever touch their own children.
 *
 * NOTE: namespace is "Parents" (not "Parent") because `parent` is a reserved
 * PHP keyword and cannot be a namespace segment. The URL prefix is still /parent.
 */
abstract class BaseParent extends BaseController
{
    protected ParentModel $pm;
    protected string $pEmail;
    protected int    $pTenant;
    protected int    $pChild;     // active child id

    public function __construct()
    {
        $this->pm      = new ParentModel();
        $this->pEmail  = (string) session()->get('parent_email');
        $this->pTenant = (int) session()->get('tenant_id');
        $this->pChild  = (int) session()->get('active_child_id');
    }

    /** Guard: the given student must be one of this parent's children. */
    protected function ownChildOr404(int $studentId): void
    {
        if (!$this->pm->ownsChild($this->pEmail, $this->pTenant, $studentId)) {
            throw PageNotFoundException::forPageNotFound('Not your child.');
        }
    }
}
