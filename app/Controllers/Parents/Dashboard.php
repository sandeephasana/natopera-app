<?php

namespace App\Controllers\Parents;

use App\Models\StudentModel;

class Dashboard extends BaseParent
{
    public function index(): string
    {
        $convModel = new \App\Models\ConversationModel();

        // Fetch base family data once
        $children = $this->pm->children($this->pEmail, $this->pTenant);
        $childIds = array_column($children, 'id');
        $family   = $this->pm->familyFees($this->pEmail, $this->pTenant);

        // Event count for KPI strip
        $eventsCount = 0;
        if ($childIds) {
            $db          = \Config\Database::connect();
            $ph          = implode(',', array_fill(0, count($childIds), '?'));
            $eventsCount = (int)($db->query(
                "SELECT COUNT(DISTINCT ev.id) n FROM nato_events ev
                 JOIN nato_event_performers ep ON ep.event_id=ev.id
                 WHERE ev.tenant_id=? AND ev.event_date >= CURDATE() AND ep.student_id IN ($ph)",
                array_merge([$this->pTenant], $childIds)
            )->getRow()->n ?? 0);
        }

        // New section data
        $schedule       = $this->pm->thisWeekSchedule($this->pChild, $this->pTenant);
        $upcomingEvents = $this->pm->upcomingEvents($this->pEmail, $this->pTenant, 30);
        $attendance     = $this->pm->attendanceSummary($this->pEmail, $this->pTenant);
        $timeline       = $this->pm->familyTimeline($this->pEmail, $this->pTenant, 20);

        // Parent account ID is already in the session — no extra DB round-trip needed
        $parentId = (int) session()->get('parent_account_id');

        $unreadMsgs    = $parentId ? $convModel->totalUnread($this->pTenant, $parentId, 'parent') : 0;
        $conversations = $parentId
            ? array_slice($convModel->getForParticipant($this->pTenant, $parentId, 'parent', 'inbox'), 0, 4)
            : [];

        // Aggregate attendance rate across all children — MetricRules rule
        // (late = attended, excused not counted), pooled over every child's sessions.
        $avgAttendance = \App\Services\MetricRules::attendanceRate(
            array_sum(array_column($attendance, 'present')), array_sum(array_column($attendance, 'late')),
            array_sum(array_column($attendance, 'absent')),  array_sum(array_column($attendance, 'excused')), 0);
        $avgAttendance = $avgAttendance === null ? null : (int) $avgAttendance;

        $counts = [
            'total_children'  => count($children),
            'pending_fees'    => $family['combined'],
            'upcoming_events' => $eventsCount,
        ];

        return view('parent/dashboard', [
            'title'           => 'Family Dashboard',
            'children'        => $children,
            'counts'          => $counts,
            'family'          => $family,
            'schedule'        => $schedule,
            'upcomingClasses' => count($schedule),
            'upcomingEvents'  => $upcomingEvents,
            'attendance'      => $attendance,
            'avgAttendance'   => $avgAttendance,
            'timeline'        => $timeline,
            'conversations'   => $conversations,
            'unreadMsgs'      => $unreadMsgs,
            'notifs'          => $this->pm->notifications($this->pEmail, $this->pTenant, 6),
            'unread'          => $this->pm->unreadCount($this->pEmail, $this->pTenant),
        ]);
    }

    /** Switch the active child (must belong to this parent). */
    public function switchChild(int $studentId): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->ownChildOr404($studentId);
        session()->set('active_child_id', $studentId);
        $back = $this->request->getServer('HTTP_REFERER');
        return redirect()->to($back && str_contains($back, '/parent/') ? $back : base_url('parent/dashboard'));
    }
}
