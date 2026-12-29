<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EventModel;
use App\Models\EventParticipantModel;
use App\Models\EventRatingModel;
use App\Models\Employee;

class Events extends BaseController
{
    protected $eventModel;
    protected $participantModel;
    protected $ratingModel;
    protected $employeeModel;

    public function __construct()
    {
        $this->eventModel = new EventModel();
        $this->participantModel = new EventParticipantModel();
        $this->ratingModel = new EventRatingModel();
        $this->employeeModel = new Employee();
    }

    public function index()
    {
        $data['events'] = $this->eventModel->findAll();
        $data['title'] = 'Manage Events';
        return view('admin/events/index', $data);
    }

    public function create()
    {
        $data['title'] = 'Create Event';
        return view('admin/events/form', $data);
    }

    public function store()
    {
        $rules = [
            'title' => 'required|min_length[3]',
            'start_time' => 'required',
            'end_time' => 'required',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->eventModel->save([
            'title' => $this->request->getPost('title'),
            'description' => $this->request->getPost('description'),
            'start_time' => $this->request->getPost('start_time'),
            'end_time' => $this->request->getPost('end_time'),
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
        ]);

        return redirect()->to('admin/events')->with('success', 'Event created successfully.');
    }

    public function edit($id)
    {
        $data['event'] = $this->eventModel->find($id);
        if (!$data['event']) {
            return redirect()->to('admin/events')->with('error', 'Event not found.');
        }
        $data['title'] = 'Edit Event';
        return view('admin/events/form', $data);
    }

    public function update($id)
    {
        $rules = [
            'title' => 'required|min_length[3]',
            'start_time' => 'required',
            'end_time' => 'required',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->eventModel->update($id, [
            'title' => $this->request->getPost('title'),
            'description' => $this->request->getPost('description'),
            'start_time' => $this->request->getPost('start_time'),
            'end_time' => $this->request->getPost('end_time'),
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
        ]);

        return redirect()->to('admin/events')->with('success', 'Event updated successfully.');
    }

    public function participants($id)
    {
        $data['event'] = $this->eventModel->find($id);
        if (!$data['event']) {
            return redirect()->to('admin/events')->with('error', 'Event not found.');
        }

        // Get all active employees for selection
        $data['employees'] = $this->employeeModel->getActiveEmployees();
        
        // Get current participants
        $data['participants'] = $this->participantModel->where('event_id', $id)->findAll();
        $participantIds = array_column($data['participants'], 'employee_id');
        $data['participantIds'] = $participantIds;
        
        $data['title'] = 'Manage Participants: ' . $data['event']['title'];
        return view('admin/events/participants', $data);
    }

    public function updateParticipants($id)
    {
        $selectedEmployees = $this->request->getPost('participants'); // Array of employee IDs
        
        // Transaction start
        $db = \Config\Database::connect();
        $db->transStart();

        // Remove existing participants not in new list? 
        // Or just sync. Simple sync: delete all for this event and re-insert.
        // BUT we need to be careful if voting has started. 
        // For this temp module, let's assume admin edits participants BEFORE voting.
        // If voting started, deleting participants will break ratings potentially or orphan them.
        
        // Safer approach: 
        // 1. Get existing
        // 2. Add new ones
        // 3. Remove unchecked ones (if no ratings? or just remove)
        
        $existing = $this->participantModel->where('event_id', $id)->findAll();
        $existingIds = array_column($existing, 'employee_id');
        
        if (empty($selectedEmployees)) {
            $selectedEmployees = [];
        }

        // To Add
        $toAdd = array_diff($selectedEmployees, $existingIds);
        foreach ($toAdd as $empId) {
            $this->participantModel->insert([
                'event_id' => $id,
                'employee_id' => $empId,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }

        // To Remove
        $toRemove = array_diff($existingIds, $selectedEmployees);
        if (!empty($toRemove)) {
            $this->participantModel->where('event_id', $id)->whereIn('employee_id', $toRemove)->delete();
        }

        $db->transComplete();

        return redirect()->back()->with('success', 'Participants updated successfully.');
    }

    public function results($id)
    {
        $data['event'] = $this->eventModel->find($id);
        if (!$data['event']) {
            return redirect()->to('admin/events')->with('error', 'Event not found.');
        }

        $results = $this->ratingModel->getResults($id);
        
        // Enrich with employee details
        foreach ($results as &$row) {
             $emp = $this->employeeModel->getEmployeeById($row['participant_id']);
             $row['name'] = $emp['empName'];
             $row['photo'] = $emp['profile_image'];
             $row['designation'] = $emp['empDesignation'];
        }
        
        $data['results'] = $results;
        $data['title'] = 'Results: ' . $data['event']['title'];
        return view('admin/events/results', $data);
    }

    public function delete($id)
    {
        // Optional: Implement delete
        $this->eventModel->delete($id);
        return redirect()->to('admin/events')->with('success', 'Event deleted.');
    }
}
