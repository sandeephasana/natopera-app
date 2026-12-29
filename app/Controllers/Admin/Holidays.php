<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Holiday;

class Holidays extends BaseController
{
    private $holidayModel;

    public function __construct()
    {
        $this->holidayModel = new Holiday();
    }

    public function index()
    {
        if (!has_permission('holidays_view')) {
            return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        $year = $this->request->getGet('year') ?? date('Y');
        
        $data = [
            'holidays' => $this->holidayModel->getHolidays(null, $year),
            'selectedYear' => $year
        ];
        return view('admin/holidays', $data);
    }

    public function store()
    {
        if (!has_permission('holidays_add')) {
            return redirect()->to('admin/holidays')->with('error', 'Access Denied');
        }

        $date = $this->request->getPost('holiday_date');
        $title = $this->request->getPost('title');
        $description = $this->request->getPost('description');

        if ($this->holidayModel->add($date, $title, $description)) {
            return redirect()->to('admin/holidays')->with('success', 'Holiday added successfully.');
        } else {
            return redirect()->to('admin/holidays')->with('error', 'Failed to add holiday.');
        }
    }

    public function delete($id)
    {
        if (!has_permission('holidays_fullaccess')) {
            return redirect()->to('admin/holidays')->with('error', 'Access Denied');
        }

        if ($this->holidayModel->delete($id)) {
            return redirect()->to('admin/holidays')->with('success', 'Holiday deleted successfully.');
        } else {
             return redirect()->to('admin/holidays')->with('error', 'Failed to delete holiday.');
        }
    }
}
