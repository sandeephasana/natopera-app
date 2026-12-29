<?php

namespace App\Controllers\Parents;

use App\Models\StudentModel;
use App\Models\StudentProfileModel;
use App\Models\StudentClassProfileModel;
use App\Models\ProductAssignmentModel;
use App\Models\ProgressNoteModel;

/**
 * Consolidated "Child 360°" for the parent — reuses the same models that power
 * the admin Student 360 and the student-facing class hub, scoped to the
 * currently-selected (or explicitly chosen) child.
 */
class Child extends BaseParent
{
    public function view(?int $studentId = null): string
    {
        if ($studentId !== null) {
            $this->ownChildOr404($studentId);
            session()->set('active_child_id', $studentId);
            $this->pChild = $studentId;
        }
        $sid = $this->pChild;

        $sm  = new StudentModel();
        $spm = new StudentProfileModel();

        // Resolve school admin for "Message School" button
        $db          = \Config\Database::connect();
        $schoolAdmin = $db->query(
            "SELECT id, CONCAT(first_name,' ',last_name) AS name FROM nato_users
             WHERE tenant_id = ? AND status = 'active' AND role = 'school_admin' ORDER BY id ASC LIMIT 1",
            [$this->pTenant]
        )->getRowArray();

        // Gate messaging buttons — hide them entirely if the tenant has disabled parent messaging
        $msgSettings      = (new \App\Models\MessageModel())->getSettings($this->pTenant);
        $messagingEnabled = (bool) ($msgSettings['allow_parent_messaging'] ?? true);

        return view('parent/child', [
            'title'        => 'Child 360°',
            'student'      => $sm->getStudentById($sid),
            'classes'      => $sm->getEnrolledClasses($sid),  // now includes teacher_id
            'attendance'   => $spm->attendance($sid),
            'financials'   => $spm->financials($sid),
            'invoices'     => $spm->invoices($sid),
            'payments'     => $spm->payments($sid),
            'events'       => $spm->events($sid),
            'rangapravesham' => $spm->rangapravesham($sid),
            'documents'    => $spm->documents($sid),
            'timeline'     => $spm->timeline($sid),
            'products'     => (new ProductAssignmentModel())->forStudent($sid),
            'progress'       => (new ProgressNoteModel())->forStudent($sid, true),
            'performance'    => (new \App\Models\PerformanceModel())->card($sid),
            'certificates'   => (new \App\Models\CertificateModel())->forStudent($sid),
            'schoolAdmin'       => $messagingEnabled ? $schoolAdmin : null,
            'messagingEnabled'  => $messagingEnabled,
        ]);
    }

    /** Printable performance report card for the active child. */
    public function reportCard(): string
    {
        return view('performance/report_card', (new \App\Models\PerformanceModel())->card($this->pChild) + ['backUrl' => 'parent/child']);
    }
}
