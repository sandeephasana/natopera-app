<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\FeeModel;

/**
 * Step 27 — Fee Structure
 * Manages reusable fee items (nato_products), discount rules (nato_discounts),
 * and provides a read-only overview of per-class fees.
 */
class Fees extends BaseController
{
    private FeeModel $model;
    private string $role;
    private int    $tenantId;

    public function __construct()
    {
        $this->role     = session()->get('user_role') ?? '';
        $this->tenantId = (int) session()->get('tenant_id');

        if (!in_array($this->role, ['school_admin', 'affiliate_admin', 'staff'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->model = new FeeModel();
    }

    // ── Index (tabbed: fee items | discounts | class fees) ────────────────

    public function index(): string
    {
        return view('admin/fees/index', [
            'title'      => 'Fee Structure',
            'role'       => $this->role,
            'feeItems'   => $this->model->getFeeItems($this->tenantId),
            'discounts'  => $this->model->getDiscounts($this->tenantId),
            'classFees'  => $this->model->getClassFees($this->tenantId),
            'stats'      => $this->model->getStats($this->tenantId),
            'tab'        => $this->request->getGet('tab') ?: 'items',
        ]);
    }

    // ── Fee items ─────────────────────────────────────────────────────────

    public function storeItem(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'name'  => 'required|min_length[2]|max_length[255]',
            'price' => 'required|numeric|greater_than_equal_to[0]',
            'type'  => 'required|in_list[class,merchandise,costume,other]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->model->createFeeItem([
            'tenant_id'   => $this->tenantId,
            'name'        => trim($this->request->getPost('name')),
            'description' => $this->request->getPost('description'),
            'price'       => (float) $this->request->getPost('price'),
            'type'        => $this->request->getPost('type'),
            'status'      => 1,
        ]);
        return redirect()->to(base_url('admin/fees?tab=items'))->with('success', 'Fee item added.');
    }

    public function updateItem(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!$this->model->getFeeItem($id, $this->tenantId)) {
            return redirect()->to(base_url('admin/fees?tab=items'))->with('error', 'Fee item not found.');
        }
        $rules = [
            'name'  => 'required|min_length[2]|max_length[255]',
            'price' => 'required|numeric|greater_than_equal_to[0]',
            'type'  => 'required|in_list[class,merchandise,costume,other]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->model->updateFeeItem($id, $this->tenantId, [
            'name'        => trim($this->request->getPost('name')),
            'description' => $this->request->getPost('description'),
            'price'       => (float) $this->request->getPost('price'),
            'type'        => $this->request->getPost('type'),
        ]);
        return redirect()->to(base_url('admin/fees?tab=items'))->with('success', 'Fee item updated.');
    }

    public function toggleItem(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $item = $this->model->getFeeItem($id, $this->tenantId);
        if ($item) {
            $this->model->updateFeeItem($id, $this->tenantId, ['status' => $item['status'] ? 0 : 1]);
        }
        return redirect()->to(base_url('admin/fees?tab=items'))->with('success', 'Status updated.');
    }

    public function deleteItem(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!$this->model->deleteFeeItem($id, $this->tenantId)) {
            return redirect()->to(base_url('admin/fees?tab=items'))
                ->with('error', 'Cannot delete — this item is used on existing invoices. Deactivate it instead.');
        }
        return redirect()->to(base_url('admin/fees?tab=items'))->with('success', 'Fee item deleted.');
    }

    // ── Discounts ─────────────────────────────────────────────────────────

    public function storeDiscount(): \CodeIgniter\HTTP\RedirectResponse
    {
        $rules = [
            'name'       => 'required|min_length[2]|max_length[200]',
            'type'       => 'required|in_list[percentage,fixed]',
            'value'      => 'required|numeric|greater_than[0]',
            'applies_to' => 'required|in_list[class_fee,cc_fee,all]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Percentage discount cannot exceed 100
        if ($this->request->getPost('type') === 'percentage' && (float) $this->request->getPost('value') > 100) {
            return redirect()->back()->withInput()->with('errors', ['value' => 'Percentage cannot exceed 100.']);
        }

        $this->model->createDiscount([
            'tenant_id'  => $this->tenantId,
            'name'       => trim($this->request->getPost('name')),
            'type'       => $this->request->getPost('type'),
            'value'      => (float) $this->request->getPost('value'),
            'applies_to' => $this->request->getPost('applies_to'),
            'status'     => 1,
        ]);
        return redirect()->to(base_url('admin/fees?tab=discounts'))->with('success', 'Discount added.');
    }

    public function updateDiscount(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!$this->model->getDiscount($id, $this->tenantId)) {
            return redirect()->to(base_url('admin/fees?tab=discounts'))->with('error', 'Discount not found.');
        }
        $rules = [
            'name'       => 'required|min_length[2]|max_length[200]',
            'type'       => 'required|in_list[percentage,fixed]',
            'value'      => 'required|numeric|greater_than[0]',
            'applies_to' => 'required|in_list[class_fee,cc_fee,all]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        if ($this->request->getPost('type') === 'percentage' && (float) $this->request->getPost('value') > 100) {
            return redirect()->back()->withInput()->with('errors', ['value' => 'Percentage cannot exceed 100.']);
        }

        $this->model->updateDiscount($id, $this->tenantId, [
            'name'       => trim($this->request->getPost('name')),
            'type'       => $this->request->getPost('type'),
            'value'      => (float) $this->request->getPost('value'),
            'applies_to' => $this->request->getPost('applies_to'),
        ]);
        return redirect()->to(base_url('admin/fees?tab=discounts'))->with('success', 'Discount updated.');
    }

    public function toggleDiscount(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $d = $this->model->getDiscount($id, $this->tenantId);
        if ($d) {
            $this->model->updateDiscount($id, $this->tenantId, ['status' => $d['status'] ? 0 : 1]);
        }
        return redirect()->to(base_url('admin/fees?tab=discounts'))->with('success', 'Status updated.');
    }

    public function deleteDiscount(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->model->deleteDiscount($id, $this->tenantId);
        return redirect()->to(base_url('admin/fees?tab=discounts'))->with('success', 'Discount deleted.');
    }
}
