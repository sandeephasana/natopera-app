<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Team;

class Teams extends BaseController
{
    private $teamModel;

    public function __construct()
    {
        $this->teamModel = new Team();
    }

    public function index()
    {
        if (!has_permission('teams_view') && !has_permission('teams_fullaccess') && !has_permission('teams_create') && !has_permission('teams_edit') && !has_permission('teams_delete')) {
             return redirect()->to('admin/dashboard')->with('error', 'Access Denied');
        }

        $data = [
            'teams' => $this->teamModel->getAllTeams()
        ];
        return view('admin/teams/index', $data);
    }

    public function store()
    {
        if (!has_permission('teams_create')) {
             return redirect()->to('admin/teams')->with('error', 'Access Denied');
        }

        $name = $this->request->getPost('team_name');
        $holidays = $this->request->getPost('holidays'); // Array from checkboxes

        if ($name) {
            $holidays = $holidays ?? []; // Ensure array
            // Convert strings to ints if needed, though JSON encode handles it
            $this->teamModel->createTeam($name, $holidays);
            return redirect()->to('admin/teams')->with('success', 'Team created successfully.');
        }

        return redirect()->back()->with('error', 'Team name is required.');
    }

    public function update()
    {
        if (!has_permission('teams_edit')) {
             return redirect()->to('admin/teams')->with('error', 'Access Denied');
        }

        $id = $this->request->getPost('id');
        $name = $this->request->getPost('team_name');
        $holidays = $this->request->getPost('holidays');

        if ($id && $name) {
            $holidays = $holidays ?? [];
            $this->teamModel->updateTeam($id, $name, $holidays);
            return redirect()->to('admin/teams')->with('success', 'Team updated successfully.');
        }

        return redirect()->back()->with('error', 'Invalid data.');
    }

    public function delete($id)
    {
        if (!has_permission('teams_delete')) {
             return redirect()->to('admin/teams')->with('error', 'Access Denied');
        }

        if ($this->teamModel->deleteTeam($id)) {
            return redirect()->to('admin/teams')->with('success', 'Team deleted successfully.');
        }
        return redirect()->back()->with('error', 'Failed to delete team.');
    }
}
