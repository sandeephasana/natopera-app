<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\WfhRequest;

class Wfh extends BaseController
{
    private $wfhModel;

    public function __construct()
    {
        $this->wfhModel = new WfhRequest();
    }

    public function index()
    {
        $status = $this->request->getGet('status');
        $filters = [];
        if ($status) {
            $filters['status'] = $status;
        }

        $data = [
            'requests' => $this->wfhModel->getAllRequests($filters),
            'title' => 'Manage WFH Requests'
        ];
        return view('admin/wfh/index', $data);
    }

    public function updateStatus($id)
    {
        $status = $this->request->getPost('status');
        $remarks = $this->request->getPost('remarks');
        $adminId = session()->get('user_id');

        if (!in_array($status, ['approved', 'rejected'])) {
            return redirect()->back()->with('error', 'Invalid status.');
        }

        $this->wfhModel->updateStatus($id, $status, $adminId, $remarks);
        
        return redirect()->back()->with('success', 'Request ' . ucfirst($status) . ' successfully.');
    }
}
