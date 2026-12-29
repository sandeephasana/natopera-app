<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;

/** Student's personal QR code for quick class check-in. */
class Qr extends BaseController
{
    public function index(): string
    {
        $sid = (int) session()->get('user_id');
        $row = \Config\Database::connect()->table('nato_students')
            ->select("student_code, CONCAT(first_name,' ',last_name) AS name, photo")
            ->where('id', $sid)->get()->getRowArray();

        return view('student/qr', [
            'title' => 'My QR Code',
            'code'  => $row['student_code'] ?? (string) $sid,
            'name'  => $row['name'] ?? 'Student',
        ]);
    }
}
