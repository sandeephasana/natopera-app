<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use App\Models\StudentModel;
use App\Models\StudentClassProfileModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Classes extends BaseController
{
    private StudentModel $studentModel;

    public function __construct()
    {
        $this->studentModel = new StudentModel();
    }

    public function index(): string
    {
        $userId  = (int) session()->get('user_id');
        $classes = $this->studentModel->getEnrolledClasses($userId);
        $history = $this->studentModel->getEnrollmentHistory($userId);
        $past    = array_filter($history, fn($e) => $e['enrollment_status'] !== 'active');

        return view('student/classes', [
            'title'   => 'My Classes',
            'classes' => $classes,
            'past'    => array_values($past),
        ]);
    }

    /** Class 360° — single page with everything about one enrolled class. */
    public function view(int $classId): string
    {
        $userId = (int) session()->get('user_id');
        $data   = (new StudentClassProfileModel())->assemble($userId, $classId);

        if ($data === null) {
            throw PageNotFoundException::forPageNotFound('You are not enrolled in this class.');
        }

        return view('student/class_view', [
            'title' => $data['info']['class_name'],
            'd'     => $data,
        ]);
    }

    /** Gated stream/download of a class material (own enrolled class only). */
    public function material(int $fileId)
    {
        $userId = (int) session()->get('user_id');
        $db     = \Config\Database::connect();

        $file = $db->table('nato_work_files')
            ->select('class_id, title, file_url, file_type')
            ->where('id', $fileId)->where('status', 1)->get()->getRowArray();

        if (!$file) {
            throw PageNotFoundException::forPageNotFound();
        }

        $enrolled = $db->table('nato_enrollments')
            ->where('student_id', $userId)->where('class_id', $file['class_id'])
            ->countAllResults();
        if (!$enrolled) {
            return redirect()->to('student/classes')->with('error', 'You do not have access to that file.');
        }

        // External links (e.g. a YouTube/Vimeo video lesson) → send the student there.
        if (preg_match('#^https?://#i', (string) $file['file_url'])) {
            return redirect()->to($file['file_url']);
        }

        $path = FCPATH . ltrim((string) $file['file_url'], '/');
        if (!is_file($path)) {
            return redirect()->back()->with('error', 'File is no longer available.');
        }

        // Inline so it plays in the browser (audio/video/pdf); the UI offers explicit download too.
        $download = $this->request->getGet('dl') !== null;
        $mime     = function_exists('mime_content_type') ? (mime_content_type($path) ?: 'application/octet-stream') : 'application/octet-stream';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Length', (string) filesize($path))
            ->setHeader('Content-Disposition', ($download ? 'attachment' : 'inline') . '; filename="' . basename($path) . '"')
            ->setBody(file_get_contents($path));
    }
}
