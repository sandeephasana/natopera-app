<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Models\StudentModel;

class Profile extends BaseController
{
    private StudentModel $studentModel;

    public function __construct()
    {
        $this->studentModel = new StudentModel();
    }

    public function index(): string
    {
        $userId  = (int) session()->get('user_id');
        $student = $this->studentModel->getStudentById($userId);
        $stats   = $this->studentModel->getProfileStats($userId);
        $history = $this->studentModel->getEnrollmentHistory($userId);

        return view('student/profile', [
            'title'   => 'My Profile',
            'student' => $student,
            'stats'   => $stats,
            'history' => $history,
        ]);
    }

    public function update(): \CodeIgniter\HTTP\RedirectResponse
    {
        $studentId = (int) session()->get('user_id');

        // V2.0.012: a student may change their Student Login ID (the canonical login
        // is nato_student_accounts.username; nato_students.student_login_id mirrors it).
        // Validate: required-if-changed, 4–30 chars of letters/numbers/_/-, unique per tenant.
        $db      = \Config\Database::connect();
        $cur     = $db->table('nato_students')->select('student_login_id, tenant_id')->where('id', $studentId)->get()->getRowArray();
        $tenantId = (int) ($cur['tenant_id'] ?? session()->get('tenant_id'));
        $loginId  = trim((string) $this->request->getPost('student_login_id'));
        if ($loginId !== '' && $loginId !== (string) ($cur['student_login_id'] ?? '')) {
            if (!preg_match('/^[A-Za-z0-9_-]{4,30}$/', $loginId)) {
                return redirect()->back()->withInput()
                    ->with('error', 'Login ID must be 4–30 characters using only letters, numbers, _ or -.');
            }
            $dupTenant = $db->table('nato_students')
                ->where('tenant_id', $tenantId)->where('student_login_id', $loginId)
                ->where('id !=', $studentId)->countAllResults();
            $dupLogin = $db->table('nato_student_accounts')
                ->where('username', $loginId)->where('student_id !=', $studentId)->countAllResults();
            if ($dupTenant > 0 || $dupLogin > 0) {
                return redirect()->back()->withInput()
                    ->with('error', 'This Login ID is already in use. Please choose another one.');
            }
            $db->table('nato_students')->where('id', $studentId)->update(['student_login_id' => $loginId]);
            $db->table('nato_student_accounts')->where('student_id', $studentId)->update(['username' => $loginId]);
            session()->set('user_login_id', $loginId);
        }

        // V2.4.002 — Date of Birth is mandatory platform-wide, and this
        // self-service form was the one write path that could still clear or
        // corrupt it. Validated BEFORE any write, using the same student_age()
        // definition the Admin form, Registration, CSV Import and the Profiles
        // Incomplete predicate all use — no separate rule is implemented here.
        //
        // Without this an empty value reached nato_students.dob directly: on a
        // server with STRICT_TRANS_TABLES that is an uncaught "Incorrect date
        // value: ''" (a 500 on a student-facing form), and without strict mode
        // it silently stored 0000-00-00.
        $dob = trim((string) $this->request->getPost('dob'));
        if ($dob === '') {
            return redirect()->back()->withInput()
                ->with('error', 'Date of Birth is required.');
        }
        if (student_age($dob) === null) {
            return redirect()->back()->withInput()
                ->with('error', 'Enter a valid Date of Birth that is not in the future.');
        }

        // V2.6.003 — Grade / Class is mandatory here too, validated with the same
        // valid_grade_level() the Admin form, Registration and CSV Import use.
        $grade = trim((string) $this->request->getPost('grade_level'));
        if ($grade === '') {
            return redirect()->back()->withInput()->with('error', 'Grade / Class is required.');
        }
        if (!valid_grade_level($grade)) {
            return redirect()->back()->withInput()
                ->with('error', 'Please select a valid Grade / Class.');
        }

        $data = [
            'first_name'       => $this->request->getPost('first_name'),
            'last_name'        => $this->request->getPost('last_name'),
            'phone'            => $this->request->getPost('phone'),
            'phone_country_code' => $this->request->getPost('phone_country_code') ?: default_country_code(),
            'dob'              => $dob,
            'grade_level'      => (int) $grade,
            'gender'           => $this->request->getPost('gender'),
            'blood_group'      => $this->request->getPost('blood_group'),
            'address'          => $this->request->getPost('address'),
            'city'             => $this->request->getPost('city'),
            'parent_name'      => $this->request->getPost('parent_name'),
            'parent_email'     => $this->request->getPost('parent_email'),
            'parent_phone'     => $this->request->getPost('parent_phone'),
            'parent_phone_country_code' => $this->request->getPost('parent_phone_country_code') ?: default_country_code(),
            'emergency_contact'=> $this->request->getPost('emergency_contact'),
        ];

        // Handle avatar upload
        $file = $this->request->getFile('avatar');
        $b64  = $this->request->getPost('avatar_base64');
        $uploadPath = 'uploads/students/';
        if (!is_dir(FCPATH . $uploadPath)) mkdir(FCPATH . $uploadPath, 0777, true);

        if (!empty($b64)) {
            $parts = explode(',', $b64);
            if (count($parts) === 2) {
                $fname = 'student_' . $studentId . '_' . time() . '.jpg';
                file_put_contents(FCPATH . $uploadPath . $fname, base64_decode($parts[1]));
                $data['avatar'] = $uploadPath . $fname;
                session()->set('user_avatar', $data['avatar']);
            }
        } elseif ($file && $file->isValid() && !$file->hasMoved()
                  // E014.3: only store real images. Without this, a self-service
                  // student could move an arbitrary file (e.g. a .php) into the
                  // web-served uploads dir — the same allow-list the logo/proof
                  // uploads already enforce.
                  && in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            $fname = 'student_' . $studentId . '_' . time() . '.' . $file->getExtension();
            $file->move(FCPATH . $uploadPath, $fname);
            $data['avatar'] = $uploadPath . $fname;
            session()->set('user_avatar', $data['avatar']);
        }

        $this->studentModel->updateProfile($studentId, $data);
        session()->setFlashdata('success', 'Profile updated successfully.');
        return redirect()->to(base_url('student/profile'));
    }
}
