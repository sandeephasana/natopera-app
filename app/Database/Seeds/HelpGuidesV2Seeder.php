<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Help Center — verified workflow guides for Classes, Students, Attendance and Events (v2).
 *
 * SOURCE OF TRUTH for the guide text. Every statement was checked against the code
 * (routes, controllers, services, views) on 2026-10-27; nothing here documents a
 * feature that does not exist. Where something is NOT available (e.g. grouping
 * performers into teams), the guide says so.
 *
 * Upserts by slug: an existing guide is snapshotted to nato_help_revisions and then
 * updated, its steps replaced; a new slug is inserted. Re-running is safe.
 * database_migration/78_help_guides_v2.sql is GENERATED from this file
 * (scratchpad build script) and is what production applies.
 *
 * Roles: admin screens are reachable by school_admin, affiliate_admin and staff.
 * Narrower actions are tagged narrower (event resources: school_admin + staff;
 * split expenses and vendor payments: school_admin only).
 */
class HelpGuidesV2Seeder extends Seeder
{
    public const VERSION = '2.0';

    private const ADMIN = 'school_admin,affiliate_admin,staff';
    private const SCHOOL_STAFF = 'school_admin,staff';
    private const SCHOOL_ADMIN = 'school_admin';

    /** Older guides replaced by the verified ones below. */
    public const SUPERSEDED = ['admin-classes-create', 'admin-enrollments-create', 'admin-absence-tracker', 'admin-students-form', 'student-360-profile'];

    public function run()
    {
        $db   = $this->db;
        $now  = date('Y-m-d H:i:s');
        $cats = array_column($db->table('nato_help_categories')->select('id, slug')->get()->getResultArray(), 'id', 'slug');

        // Older guides that these verified ones replace (their screen keys move to the
        // new guides, and two of them described behaviour the app does not have —
        // students logging in by email, a tabbed 360° page). Archived, not deleted:
        // each is snapshotted first and can be restored from its revision history.
        foreach (self::SUPERSEDED as $slug) {
            $old = $db->table('nato_help_articles')->where('slug', $slug)->where('status !=', 'archived')->get()->getRowArray();
            if (! $old) {
                continue;
            }
            $rev = (int) ($db->table('nato_help_revisions')->selectMax('revision')->where('article_id', $old['id'])->get()->getRow()->revision ?? 0) + 1;
            $db->table('nato_help_revisions')->insert([
                'article_id' => $old['id'], 'revision' => $rev, 'snapshot' => json_encode($old, JSON_UNESCAPED_UNICODE),
                'status' => $old['status'], 'note' => 'Archived by Help Guides v2 (superseded)', 'created_at' => $now,
            ]);
            $db->table('nato_help_articles')->where('id', $old['id'])->update(['status' => 'archived', 'page_key' => null, 'updated_at' => $now]);
        }

        foreach (self::guides() as $order => $g) {
            $catId = (int) ($cats[$g['category']] ?? 0);
            if ($catId === 0) {
                continue;
            }
            $row = [
                'category_id'   => $catId,
                'slug'          => $g['slug'],
                'title'         => $g['title'],
                'summary'       => $g['summary'],
                'kind'          => empty($g['steps']) ? 'article' : 'workflow',
                'body'          => $g['body'],
                'page_key'      => $g['page_key'] ?? null,
                'when_to_use'   => $g['when'] ?? null,
                'prerequisites' => $g['prereq'] ?? null,
                'tips'          => $g['tips'] ?? null,
                'mistakes'      => $g['problems'] ?? null,
                'related'       => $g['related'] ?? null,
                'roles'         => $g['roles'],
                'keywords'      => $g['keywords'] ?? null,
                'difficulty'    => $g['difficulty'] ?? 'easy',
                'version'       => self::VERSION,
                'status'        => 'published',
                'is_active'     => 1,
                'sort_order'    => $g['sort'] ?? (100 + $order),
                'updated_at'    => $now,
            ];

            $existing = $db->table('nato_help_articles')->where('slug', $g['slug'])->get()->getRowArray();
            if ($existing) {
                $rev = (int) ($db->table('nato_help_revisions')->selectMax('revision')->where('article_id', $existing['id'])->get()->getRow()->revision ?? 0) + 1;
                $db->table('nato_help_revisions')->insert([
                    'article_id' => $existing['id'], 'revision' => $rev,
                    'snapshot'   => json_encode($existing, JSON_UNESCAPED_UNICODE),
                    'status'     => $existing['status'], 'note' => 'Before Help Guides v2 (verified rewrite)',
                    'created_at' => $now,
                ]);
                $db->table('nato_help_articles')->where('id', $existing['id'])->update($row);
                $id = (int) $existing['id'];
            } else {
                $row['created_at'] = $now;
                $row['view_count'] = 0;
                $row['featured']   = 0;
                $db->table('nato_help_articles')->insert($row);
                $id = (int) $db->insertID();
            }

            $db->table('nato_help_steps')->where('article_id', $id)->delete();
            foreach ($g['steps'] ?? [] as $i => [$title, $body]) {
                $db->table('nato_help_steps')->insert([
                    'article_id' => $id, 'step_no' => $i + 1, 'title' => $title, 'body' => $body,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        // Page keys that no URL can produce (a screen's key is derived from its URL):
        // release them so the forms' real keys can be bound to the workflows above.
        $db->table('nato_help_articles')->whereIn('page_key', ['admin.students.form', 'admin.school_events.form'])
            ->whereNotIn('slug', array_column(self::guides(), 'slug'))->update(['page_key' => null]);

        foreach (\App\Services\Help\HelpService::ROLES as $r) {
            cache()->delete('help_categories_' . $r);
        }
    }

    /** @return list<array<string,mixed>> */
    public static function guides(): array
    {
        return [

            // ══════════════════════════ CLASSES ══════════════════════════
            [
                'slug' => 'admin-classes', 'category' => 'classes', 'page_key' => 'admin.classes', 'roles' => self::ADMIN, 'sort' => 1,
                'title' => 'Class List',
                'summary' => 'Every class your school runs, with the actions to create, edit, duplicate and manage them.',
                'keywords' => 'classes, class list, batches, sections, duplicate, copy class, clone',
                'body' => "The Class List shows every class in your school. Open it from Academics → Classes.\n\nAvailable actions:\n• New Class (header button) — create a class.\n• Click a class name, or Manage — open the class page with its students, fees, schedule and quick actions.\n• ⋮ More menu on a class — Edit, Duplicate, Set Active / Mark Completed, Reports.\n\nThe Clone Center (Academics → Clone Center) is the other place to copy a class, and the only one that can copy its students too.",
                'when' => 'Use it at the start of a term to set up classes, and whenever you need to find a class quickly.',
                'prereq' => "A semester to put the class in (Academics → Semesters).\nA location, if your classes are tied to a studio.",
                'tips' => 'Duplicate is the quickest way to start next term’s version of a class: it copies the schedule, Class Lead and fees, but never students, attendance or payments.',
                'problems' => "Problem: A class does not appear on the Attendance page.\nSolution: Attendance only lists classes that are active, inside their start/end dates, scheduled on that weekday, with a Class Lead and an active semester and location. Check those on the class.\n\nProblem: “Your plan limit has been reached” when creating a class.\nSolution: Your subscription caps the number of classes. Mark old classes completed or upgrade the plan (Plan & Usage).",
                'related' => 'create-class,edit-class,copy-class-without-students,copy-class-with-students,enroll-students-in-class,admin-classes-view',
            ],
            [
                'slug' => 'create-class', 'category' => 'classes', 'page_key' => 'admin.classes.create', 'roles' => self::ADMIN, 'sort' => 2, 'difficulty' => 'easy',
                'title' => 'Create a class',
                'summary' => 'Add a new class with its schedule, staff and fees.',
                'keywords' => 'create class, new class, add class, fee, schedule, capacity',
                'body' => 'Creating a class records what is taught, when, by whom and what it costs. Nothing is billed when a class is created — invoices are raised later, when students are enrolled.',
                'prereq' => "The semester the class belongs to.\nThe staff member who will lead it (their staff record must exist).",
                'steps' => [
                    ['Open the form', 'Go to Academics → Classes and click New Class. The “Create Class” page opens.'],
                    ['Fill in Class Information', 'Enter the Class Name (required, 2–255 characters). Choose a Location, then a Semester (the list is filtered by the location). Add Staff from the search box — only one person can be the Class Lead. The Description is optional.'],
                    ['Set the Schedule', 'Toggle the Class Days, then set Class Start Date, Class End Date, Start Time and End Time. Capacity is optional; leave it blank for unlimited. Capacity is shown on the enrolment page as seats left, but enrolments are not blocked when it is full.'],
                    ['Enter the Fee Structure', 'Class Fee ($) is required and must be a number. Costume/CC Fee ($) and Late Fee ($) are optional. The Fee Summary updates as you type.'],
                    ['Save', 'Click Create Class. You land on the new class page with “Class created successfully.” The class starts as Active.'],
                ],
                'tips' => 'The Class Lead is the teacher who sees and marks this class in the Teacher portal, so set it before the first lesson.',
                'problems' => "Problem: The class does not show on the Attendance page.\nSolution: It needs Class Days, start/end dates covering today, a Class Lead, and an active semester and location.\n\nProblem: Creation is blocked by a plan limit.\nSolution: Your plan caps the number of classes — see Plan & Usage.",
                'related' => 'edit-class,enroll-students-in-class,admin-classes',
            ],
            [
                'slug' => 'edit-class', 'category' => 'classes', 'page_key' => 'admin.classes.edit', 'roles' => self::ADMIN, 'sort' => 3, 'difficulty' => 'medium',
                'title' => 'Edit class details',
                'summary' => 'Change a class’s schedule, staff or fees — and understand what happens to existing invoices.',
                'keywords' => 'edit class, change fee, update class, reprice, notify class',
                'body' => 'Editing uses the same form as creating a class. Changing the Class Fee re-prices only invoices that nobody has paid yet; paid, part-paid and cancelled invoices never change.',
                'prereq' => 'The class already exists.',
                'steps' => [
                    ['Open the class for editing', 'On the class page click Edit, or use ⋮ More → Edit on the Class List.'],
                    ['Make your changes', 'Update any field. Leave fields you do not want to change as they are.'],
                    ['Choose how to save', 'Save Changes saves quietly. Save & Send Notification also emails and notifies every actively enrolled student and family with the class details. If nobody is enrolled you will see “Class updated. No enrolled students to notify.”'],
                    ['Check the invoices if you changed the fee', 'A new Class Fee is applied to class-fee invoices that are pending or overdue with nothing paid, keeping each student’s discount. Changes to the Costume/CC Fee or Late Fee are not applied to existing invoices.'],
                ],
                'tips' => 'To mark a class finished, use the Status dropdown on the class page (Active / Completed) rather than editing it.',
                'problems' => "Problem: A student’s invoice still shows the old fee.\nSolution: It was already paid or part-paid, so it was left alone on purpose. Adjust it from Invoices if needed.",
                'related' => 'create-class,admin-classes-view',
            ],
            [
                'slug' => 'copy-class-without-students', 'category' => 'classes', 'roles' => self::ADMIN, 'sort' => 4, 'difficulty' => 'easy',
                'title' => 'Copy a class without students',
                'summary' => 'Duplicate a class into a semester — schedule, Class Lead and fees, no students.',
                'keywords' => 'duplicate class, copy class, clone class, next term, new semester',
                'body' => 'There are two ways to copy a class without its students. Neither copies attendance or payments, and no invoices are created. Only the Class Lead is carried over; any additional staff on the original are not copied.',
                'prereq' => 'The target semester exists.',
                'steps' => [
                    ['Option A — Duplicate from the Class List', 'On Academics → Classes, open the ⋮ More menu on the class and choose Duplicate. The “Duplicate Class” dialog explains: “Copies the class (schedule, teacher, fees) into the chosen semester. You’ll be taken to edit the copy.”'],
                    ['Pick the target semester', 'Choose the Target semester (required) and click Duplicate Class.'],
                    ['Review the copy', 'You land on the copy’s edit form with “Class duplicated. Review and activate.” It is named “<original> (Copy)” — rename it and adjust dates, then save.'],
                    ['Option B — Clone Center', 'Go to Academics → Clone Center → Clone Individual Class. Choose the Class to clone and the Target semester, optionally type a New class name (blank adds “(Copy)”), leave “Check to Copy With Enrolled Students” unticked, and click Clone Class.'],
                ],
                'tips' => 'Duplicate does not check your plan’s class limit, so watch Plan & Usage if you copy many classes.',
                'related' => 'copy-class-with-students,edit-class,admin-academic',
            ],
            [
                'slug' => 'copy-class-with-students', 'category' => 'classes', 'roles' => self::ADMIN, 'sort' => 5, 'difficulty' => 'medium',
                'title' => 'Copy a class with its students',
                'summary' => 'Clone a class and enrol its current students in the copy — this bills them at once.',
                'keywords' => 'clone class with students, copy enrollments, roll over, next semester',
                'body' => "Only the Clone Center can copy students. It copies ACTIVE enrolments only, keeping each student’s discount. Attendance and payments are never copied.\n\nImportant: copying students enrols them in the new class, which raises a class-fee invoice for each of them straight away (at the class’s current fee). The one exception is a target semester that is still in setup review — then billing waits until that semester’s Setup Complete.\n\nThere is no extra confirmation dialog: clicking Clone Class acts immediately.",
                'prereq' => "The target semester exists.\nThe source class has active enrolments.",
                'steps' => [
                    ['Open the Clone Center', 'Go to Academics → Clone Center and find Clone Individual Class.'],
                    ['Choose source and target', 'Pick the Class to clone and the Target semester. Optionally type a New class name.'],
                    ['Tick “Check to Copy With Enrolled Students”', 'Read the note: attendance and payments are never copied, but each copied student is billed for the new class.'],
                    ['Clone', 'Click Clone Class. The result reads “Class cloned — N student(s) copied.”'],
                    ['Check the result', 'Open the new class and confirm the student list and the new invoices (Finance → Invoices).'],
                ],
                'tips' => 'To move a whole group to the next level instead of copying, use the Promotion tool (Academics → Clone Center → Open Promotion Tool), which offers copy or move.',
                'problems' => "Problem: Fewer students were copied than expected.\nSolution: Only active enrolments are copied; completed or removed students are skipped, as is anyone already enrolled in the target.\n\nProblem: Families received new invoices.\nSolution: That is expected — enrolment in the new class bills the class fee.",
                'related' => 'copy-class-without-students,enroll-students-in-class,promote-student',
            ],
            [
                'slug' => 'enroll-students-in-class', 'category' => 'classes', 'page_key' => 'admin.enrollments.create', 'roles' => self::ADMIN, 'sort' => 6, 'difficulty' => 'easy',
                'title' => 'Assign (enrol) students in a class',
                'summary' => 'Enrol one or many students; each enrolment raises a class-fee invoice and notifies the family.',
                'keywords' => 'enroll, enrol, add student to class, bulk enroll, discount',
                'body' => "Enrolling a student:\n• creates a class-fee invoice for the Class Fee minus the discount (no invoice if the fee is $0);\n• notifies the student and family in the app and by email, and notifies the Class Lead.\nThe Costume/CC Fee and Late Fee are not invoiced on enrolment. A student who is already active in the class is skipped.",
                'prereq' => "The class exists and is active.\nThe students exist (Staff/Students → Students).",
                'steps' => [
                    ['Open the enrolment page', 'On the class page, click Enroll Student in the “Students” card header. The “Enroll Students” page opens for that class.'],
                    ['Set a discount (optional)', 'Discount % applies to everyone you enrol in this pass (0–100). Leave it at 0 for full price.'],
                    ['Find the students', 'Use the search, the status filter, or “Not enrolled only”.'],
                    ['Enrol one student', 'Click Enroll on the row. This happens immediately, without a confirmation.'],
                    ['Or enrol several', 'Tick the checkboxes, then click Enroll selected in the bar at the bottom. Confirm “Enroll N student(s) into this class?”.'],
                ],
                'tips' => 'You can also enrol from a student’s 360° page: Enroll in Classes lets you pick several classes at once, with a semester and discount.',
                'problems' => "Problem: “already enrolled”.\nSolution: The student is already active in this class — nothing was changed.\n\nProblem: The invoice due date is not the class’s Fee Due Date.\nSolution: Enrolment invoices take their due day from the school’s fee due-day setting.",
                'related' => 'apply-enrollment-discount,remove-or-transfer-student,admin-classes-view',
            ],
            [
                'slug' => 'remove-or-transfer-student', 'category' => 'classes', 'roles' => self::ADMIN, 'sort' => 7, 'difficulty' => 'advanced',
                'title' => 'Remove or transfer a student from a class',
                'summary' => 'The removal options on the class page, what each deletes, and how class transfer re-prices invoices.',
                'keywords' => 'remove student, unenroll, transfer class, move student, delete enrollment',
                'body' => "Removal is permanent — choose carefully.\n\nFrom the class page (bin icon on the student row) you get two options:\n• Only This Class — deletes this enrolment AND all its invoices, payments and payment proofs, including paid ones. Attendance, resources and other classes are kept.\n• Delete All Classes & Make Inactive — deletes every enrolment the student has, cancels unpaid/part-paid invoices (paid invoices and payments are kept) and sets the student Inactive.\n\nTransferring is done from the student’s 360° page (Transfer on the class row), not from the class page.",
                'prereq' => 'Check the student’s invoices first (Student 360° → Payment Summary) so you know what will be deleted or re-priced.',
                'steps' => [
                    ['To remove: open the class page', 'Find the student in the Students table and click the bin icon.'],
                    ['Choose how far the removal goes', 'Read “Choose how far this removal should go. Both options are permanent — this cannot be undone.” Pick Only This Class or Delete All Classes & Make Inactive.'],
                    ['To transfer: open the student’s 360° page', 'Click the eye icon on the student row, or open them from Students.'],
                    ['Start the transfer', 'In Active Classes, click Transfer on the class. The “Transfer Class” dialog shows “Moving from: …”.'],
                    ['Pick the new class and confirm', 'Choose Transfer to Class and click Transfer Student. If nothing was paid, the old invoice is cancelled and a new one is raised at the new class fee (discount kept). If something was paid, the invoice is re-priced in place — payments are never changed and nothing is refunded if the new class is cheaper. The family is emailed; if a balance is now due they also get a payment link.'],
                ],
                'problems' => "Problem: “Transfer failed — student may already be in that class.”\nSolution: The student is already active in the target class.\n\nProblem: After moving to a cheaper class the invoice shows a negative balance.\nSolution: Transfers never refund. Record a refund or credit from Finance if one is owed.\n\nProblem: Removed from the 360° page but the invoice is still there.\nSolution: The 360° bin icon (“Remove this enrollment?”) removes only the enrolment row and leaves invoices untouched — cancel them from Invoices if needed.",
                'related' => 'transfer-student-class,enroll-students-in-class,student-fees-and-payments',
            ],
            [
                'slug' => 'admin-classes-view', 'category' => 'classes', 'page_key' => 'admin.classes.view', 'roles' => self::ADMIN, 'sort' => 8,
                'title' => 'Class page (view class details)',
                'summary' => 'Everything about one class — students, fees, schedule — and its quick actions.',
                'keywords' => 'class view, class details, class 360, roster, class page',
                'body' => "Open a class from its name or Manage on the Class List.\n\nHeader: Edit, and the Status dropdown (Active / Completed).\n\nQuick actions: Assign School Resource, Assign Event, Send Notification, Send Fee Reminder, Send Class Notification, Mark Attendance, Export Student List (CSV).\n\nOverview cards: Total Students, Attendance, Pending Fees, Assigned School Resources, Upcoming Events.\n\nStudents table: fee status, resources and events per student. Row actions: eye icon (Student 360°), bin icon (remove), ⋮ menu with School Resource, Remind and Reset Fee.\n\nRight column: Schedule, Fees, and Session Timeline (pick a date and click Load). Class Materials lets you add files for enrolled students, who are notified.",
                'when' => 'Use it to run a class day to day: check who is enrolled and paid, take attendance, and send messages.',
                'tips' => 'Reset Fee re-issues one student’s class-fee invoice at the current fee and discount. It is refused once any payment or payment proof exists.',
                'related' => 'enroll-students-in-class,assign-resources-to-class,record-attendance,remove-or-transfer-student,edit-class',
            ],
            [
                'slug' => 'assign-resources-to-class', 'category' => 'classes', 'roles' => self::ADMIN, 'sort' => 9, 'difficulty' => 'medium',
                'title' => 'Assign school resources to a class',
                'summary' => 'Give every student — or selected students — a costume, book or other resource from the class page.',
                'keywords' => 'assign resource, class costume, products to class, issue to class',
                'body' => 'Assigning from a class issues the resource to each chosen student through the normal School Resources rules: a purchase raises an invoice for the price × quantity; a rental raises an invoice for the rental fee × quantity when that fee is above $0, and records the deposit. Each student is notified.',
                'prereq' => "The resource exists on School Resources and is active.\nStudents are enrolled in the class.",
                'steps' => [
                    ['Open the class page', 'Go to Academics → Classes and open the class.'],
                    ['Start the assignment', 'Click Assign School Resource in the quick actions — or tick students and use the bulk bar, or use ⋮ → School Resource on one student.'],
                    ['Fill in the dialog', 'Choose the School Resource. For items that can be sold or rented choose Assign as (Purchase / Rental). Set Quantity, and a Return Date for rentals (default 30 days). Choose Apply to: All students or Selected.'],
                    ['Confirm', 'Click Assign & Notify.'],
                ],
                'problems' => "Problem: A student got an invoice you did not expect.\nSolution: Every purchase, and every rental with a fee, is invoiced. Cancel the invoice from Invoices if it was a mistake.",
                'related' => 'admin-products,assign-event-resources,admin-classes-view',
            ],

            // ══════════════════════════ ATTENDANCE ══════════════════════════
            [
                'slug' => 'attendance-overview', 'category' => 'attendance', 'page_key' => 'admin.school-attendance', 'roles' => self::ADMIN, 'sort' => 1,
                'title' => 'Attendance',
                'summary' => 'Mark and correct attendance for each class session by date.',
                'keywords' => 'attendance, register, mark present, absent, late, excused',
                'body' => "Attendance works by date. Pick a day with the date picker (‹ › moves a day) and you see every class that meets that day.\n\nA class is listed only when it is active, inside its start and end dates, scheduled on that weekday, has a Class Lead, and belongs to an active semester and location.\n\nEach row has Mark (or Edit, once taken), which opens “Manage Attendance”. Statuses are Present, Absent, Late and Excused.",
                'when' => 'Use it during or after each lesson.',
                'related' => 'record-attendance,review-attendance,student-attendance-note',
            ],
            [
                'slug' => 'record-attendance', 'category' => 'attendance', 'roles' => 'school_admin,affiliate_admin,staff,teacher', 'sort' => 2, 'difficulty' => 'easy',
                'title' => 'Mark attendance for a session',
                'summary' => 'Record Present / Absent / Late / Excused for a class on a given date.',
                'keywords' => 'mark attendance, take attendance, register, session',
                'body' => "Admins mark attendance from Attendance (or Mark Attendance on the class page, which opens today’s register). Teachers use Mark Attendance in the Teacher portal for classes where they are the Class Lead.\n\nSaving overwrites any earlier record for that class and date. Students marked Absent or Late are notified in the app and by email when an admin saves; saves from the Teacher portal send no notifications.",
                'prereq' => 'The class meets on the chosen date (see Attendance for the listing rules).',
                'steps' => [
                    ['Pick the date', 'Open Attendance and choose the date with the date picker.'],
                    ['Open the register', 'Click Mark on the class row. “Manage Attendance” opens.'],
                    ['Set each student', 'Choose P, A, L or E for each student. Anyone you leave unmarked is saved as Present. Mark All Present sets everyone at once.'],
                    ['Save', 'Click Save Attendance.'],
                ],
                'problems' => "Problem: A class is missing for the day.\nSolution: Check its Class Days, start/end dates, Class Lead, and that its semester and location are active.\n\nProblem: A note on a student’s attendance disappeared.\nSolution: The admin register has no note field, so saving it clears existing notes for that date. Add notes from the student’s 360° page instead.",
                'related' => 'review-attendance,attendance-overview,teacher-attendance-mark',
            ],
            [
                'slug' => 'review-attendance', 'category' => 'attendance', 'page_key' => 'admin.absence-tracker', 'roles' => self::ADMIN, 'sort' => 3, 'difficulty' => 'easy',
                'title' => 'Review attendance and class information',
                'summary' => 'Find absences, streaks and at-risk students, and see attendance per class and per student.',
                'keywords' => 'absence tracker, attendance report, at risk, consecutive absences, review attendance',
                'body' => "Absence Tracker (Academics → Absence Tracker) shows: Absent / Late for a date; Consecutive Absences (3+ days); At-Risk Students below 75% attendance; and a Monthly Summary. Open a student for their own absence history.\n\nThe Notify button opens “Notify Parent” to LOG that you contacted the family (Manual, WhatsApp, SMS or Email) with a note — it records the contact, it does not send a message.\n\nOther places: the class page’s Attendance card and Session Timeline; the student’s 360° Attendance Summary; and Attendance Reports under Reports (if your plan includes reports).",
                'tips' => 'To actually message a family, use Message on the student’s 360° page or Comms → Messages.',
                'related' => 'record-attendance,message-student-family,student-attendance-note',
            ],

            // ══════════════════════════ STUDENTS ══════════════════════════
            [
                'slug' => 'admin-students', 'category' => 'students', 'page_key' => 'admin.students', 'roles' => self::ADMIN, 'sort' => 1,
                'title' => 'Students',
                'summary' => 'Your student list — add, find, open and edit students.',
                'keywords' => 'students, student list, roster, add student, reg links',
                'body' => "Open Staff/Students → Students.\n\nHeader: Reg Links (public registration links) and Add Student.\nEach row: View 360 Profile (eye), Edit Student, and Deactivate / Activate — or Approve for registrations waiting for approval. Pending registrations can also be deleted.",
                'related' => 'create-student,edit-student,admin-students-view',
            ],
            [
                'slug' => 'create-student', 'category' => 'students', 'page_key' => 'admin.students.create', 'roles' => self::ADMIN, 'sort' => 2, 'difficulty' => 'easy',
                'title' => 'Add a student',
                'summary' => 'Create a student with their login, parent details and (optionally) classes.',
                'keywords' => 'add student, new student, create student, login id, parent email',
                'body' => "Adding a student creates their record and portal login. If you enter a Parent Email, the family receives a welcome email with the login details (students themselves have no email). Ticking classes enrols the student and raises the class-fee invoices.\n\nThe duplicate check on first name + last name + date of birth applies to public self-registration only — it does not stop an admin adding the same child twice, so search first.",
                'prereq' => 'Search Students first to make sure the child is not already on file.',
                'steps' => [
                    ['Open the form', 'Go to Staff/Students → Students and click Add Student.'],
                    ['Student Details', 'First Name (required), Last Name, Phone. Date of Birth (required, not in the future). Grade / Class (required). Gender, Blood Group, Address and City are optional.'],
                    ['Login', 'Student Login ID is optional: 4–30 letters, numbers, _ or -, unique. Leave it blank to generate one from the student code. Set a Password (at least 6 characters).'],
                    ['Parent / Guardian', 'Parent Name, Parent Email, Parent Phone, Emergency Contact Phone. The Parent Email is what links the child to a parent portal account.'],
                    ['Enroll in Classes (optional)', 'Tick classes to enrol now. Each enrolment raises a class-fee invoice and notifies the family.'],
                    ['Save', 'Click Add Student. You land on the student’s 360° page with “Student added successfully.”'],
                ],
                'problems' => "Problem: “This Login ID is already in use.”\nSolution: Login IDs are unique — choose another or leave it blank.\n\nProblem: Creation is blocked by a plan limit.\nSolution: Your plan caps the number of students — see Plan & Usage.",
                'related' => 'edit-student,update-parent-details,admin-students-view',
            ],
            [
                'slug' => 'edit-student', 'category' => 'students', 'page_key' => 'admin.students.edit', 'roles' => self::ADMIN, 'sort' => 3, 'difficulty' => 'easy',
                'title' => 'Edit a student',
                'summary' => 'Update a student’s details, login, status or password.',
                'keywords' => 'edit student, update student, change login, reset password, deactivate',
                'body' => 'Editing uses the same form as adding. Changing the Student Login ID also changes the username the student signs in with. Leave New Password blank to keep the current one.',
                'steps' => [
                    ['Open the form', 'Click Edit on the student’s 360° page, or Edit Student on the Students list.'],
                    ['Change what you need', 'Update any field, including Status (Active / Inactive).'],
                    ['Save', 'Click Save Changes.'],
                ],
                'problems' => "Problem: The student cannot sign in after the edit.\nSolution: If you changed the Login ID, tell the family the new one.",
                'related' => 'create-student,update-parent-details',
            ],
            [
                'slug' => 'admin-students-view', 'category' => 'student-360', 'page_key' => 'admin.students.view', 'roles' => self::ADMIN, 'sort' => 1,
                'title' => 'Student 360° page',
                'summary' => 'One page for everything about a student: classes, fees, attendance, events and resources.',
                'keywords' => 'student 360, student profile, student view, student page',
                'body' => "Open it from the eye icon (View 360 Profile) on Students, or by clicking a student anywhere in the app.\n\nHeader: Message, Excel, PDF, Edit, Deactivate / Activate.\nSummary tiles: Active Classes, Attendance, Total Fees, Paid, Outstanding, Upcoming Events.\nQuick actions: Record Payment (or Payment Approval when a payment is waiting), Send Reminder, View Invoice, Download Receipt, Register Event, Add Attendance Note.\n\nLeft: Profile & Parent Details, Activity Timeline.\nRight: Active Classes (+ Enroll; Transfer, Discount, Complete and remove per class), Completed Classes, Promotion History, Payment Summary, Attendance Summary, Event Registrations (+ Register), Documents, School Resources (+ Issue / Sell), Progress Notes, Performance, Goals, Achievements and Certificates.",
                'related' => 'update-parent-details,message-student-family,register-student-for-event,apply-enrollment-discount,transfer-student-class,student-fees-and-payments,student-resources,student-attendance-note',
            ],
            [
                'slug' => 'update-parent-details', 'category' => 'parents', 'roles' => self::ADMIN, 'sort' => 1, 'difficulty' => 'easy',
                'title' => 'Update student and parent/guardian details',
                'summary' => 'Parent details live on the student record; the Parent Email links the parent portal.',
                'keywords' => 'parent details, guardian, parent email, parent phone, parent portal',
                'body' => "Parent / Guardian details (name, email, phone, emergency phone) are fields on the student record — there is no separate parent record to manage.\n\nThe Parent Email matters: a parent creates their portal account by claiming that email, and their portal shows every active child in your school with the same Parent Email. Changing it moves the child to a different parent account.",
                'steps' => [
                    ['Open the student', 'Open the student’s 360° page and click Edit.'],
                    ['Update the Parent / Guardian card', 'Change Parent Name, Parent Email, Parent Phone or Emergency Contact Phone.'],
                    ['Save', 'Click Save Changes.'],
                ],
                'problems' => "Problem: A parent cannot see a child in their portal.\nSolution: The child’s Parent Email must exactly match the email the parent signed up with, and the child must be active.",
                'related' => 'edit-student,admin-students-view',
            ],
            [
                'slug' => 'message-student-family', 'category' => 'communication', 'roles' => self::ADMIN, 'sort' => 1, 'difficulty' => 'easy',
                'title' => 'Send a message to a student’s family',
                'summary' => 'Message a student from their 360° page; the family is emailed.',
                'keywords' => 'message student, message parent, contact family, email parent',
                'body' => "Messages use the Communication Center. Messaging a student creates a conversation; the student gets an in-app “New message” notification and an email goes to the Parent Email.\n\nYou cannot pick a parent directly as a recipient — message the student and the family receives it by email. To reach many families at once use Comms → Messages → Broadcast, or Send Class Notification on a class page.",
                'prereq' => 'Your plan includes Communication.',
                'steps' => [
                    ['Open the student’s 360° page', 'Find the student and open their 360° page.'],
                    ['Click Message', 'The message composer opens with the student already chosen.'],
                    ['Write and send', 'Type your message (required). Attach a file if needed, then send.'],
                ],
                'tips' => 'For an overdue balance use Send Reminder on the 360° page instead — it sends a payment reminder with the amounts. It is refused when there is nothing outstanding.',
                'related' => 'messages-vs-notifications,admin-messages-broadcast,student-fees-and-payments',
            ],
            [
                'slug' => 'register-student-for-event', 'category' => 'events', 'roles' => self::ADMIN, 'sort' => 20, 'difficulty' => 'easy',
                'title' => 'Assign a student to an event',
                'summary' => 'Add a student as a performer from their 360° page, the event, or a class.',
                'keywords' => 'register event, add performer, student event, assign event',
                'body' => "Three places add a student to an event’s lineup:\n• Student 360° → Register Event — added as Confirmed; you are taken to the event’s Performers tab.\n• Event → Performers → Add Performer — pick one or many students.\n• Class page → Assign Event — adds students as Confirmed and notifies each one.\n\nAdding a performer does not create an invoice. Event costs are billed separately from the event’s Budget tab (Split Among Performers).",
                'prereq' => 'The event exists and its status is Planning or Open.',
                'steps' => [
                    ['Open the student’s 360° page', 'Find the student and open their 360° page.'],
                    ['Click Register Event', 'Choose the Event and optionally a Performance / Role.'],
                    ['Confirm', 'Click Register Student. You land on the event’s Performers tab, where you can set order and status.'],
                ],
                'related' => 'add-event-performers,event-budget-split',
            ],
            [
                'slug' => 'apply-enrollment-discount', 'category' => 'invoices', 'roles' => self::ADMIN, 'sort' => 20, 'difficulty' => 'medium',
                'title' => 'Add or change a student’s discount',
                'summary' => 'Discounts are a percentage on each class enrolment — and only apply when an invoice is raised.',
                'keywords' => 'discount, scholarship, fee reduction, percentage off, reset fee',
                'body' => "A discount is set per class enrolment, as a percentage (0–100). The class-fee invoice is Class Fee × (1 − discount %).\n\nChanging a discount does NOT change an invoice that already exists. To re-issue the invoice with the new discount, use Reset Fee on the class page — which is refused once any payment or payment proof exists.\n\nThe Discounts tab under Fee Structure is a reference list only; those entries are not applied to invoices automatically. Manual invoices have no discount field.",
                'prereq' => 'The student is enrolled in the class (or you are enrolling them now).',
                'steps' => [
                    ['When enrolling', 'Enter Discount % on the Enroll Students page, or Discount (%) in Enroll in Classes on the 360° page. The first invoice is raised with the discount.'],
                    ['For an existing enrolment', 'On the student’s 360° page, in Active Classes, click Discount on the class. In “Update Discount” enter the percentage and click Save Discount. The change is recorded in the audit log.'],
                    ['Re-issue the invoice if nothing is paid yet', 'Open the class page, use ⋮ → Reset Fee on the student. The unpaid invoice is cancelled and a new one is raised with the current fee and discount.'],
                    ['If something is already paid', 'Reset Fee is refused. Adjust the invoice from Finance → Invoices instead.'],
                ],
                'problems' => "Problem: “Discount must be between 0% and 100%.”\nSolution: Enter a whole percentage from 0 to 100.\n\nProblem: I changed the discount but the invoice did not change.\nSolution: Expected — use Reset Fee (unpaid invoices only).",
                'related' => 'enroll-students-in-class,student-fees-and-payments,admin-invoices',
            ],
            [
                'slug' => 'transfer-student-class', 'category' => 'student-360', 'roles' => self::ADMIN, 'sort' => 5, 'difficulty' => 'advanced',
                'title' => 'Transfer a student between classes or semesters',
                'summary' => 'Move a student to another class, and what happens to their invoice.',
                'keywords' => 'transfer student, change class, move class, semester transfer, promotion',
                'body' => "Class transfer (Student 360° → Transfer) moves the same enrolment to another class; its semester and location follow the new class. There is no separate “change location only” action — location always comes from the class.\n\nInvoice effect:\n• Nothing paid — the old invoice is cancelled (with a history note) and a new one is raised at the new fee and discount.\n• Something paid — the invoice is re-priced in place. Payments never change and nothing is refunded if the new class is cheaper.\n\nTo move a whole group to the next semester, use Academics → Student Promotion (promote, transfer, graduate, archive or drop). A promotion transfer creates a NEW enrolment and invoice; the old enrolment becomes inactive and keeps its invoices and payments.",
                'steps' => [
                    ['Open the student’s 360° page', 'Find the student and open their 360° page.'],
                    ['Click Transfer on the class', 'In Active Classes, click Transfer. “Transfer Class” shows “Moving from: …”.'],
                    ['Choose the new class', 'Pick Transfer to Class.'],
                    ['Confirm', 'Click Transfer Student. You see “Student transferred successfully — invoice updated to the new class fee.” (or a note if it could not be re-priced). The family is emailed; if a balance is now due they also get a payment link.'],
                ],
                'problems' => "Problem: “Transfer failed — student may already be in that class.”\nSolution: The student is already active in the target class.\n\nProblem: Negative balance after moving to a cheaper class.\nSolution: Transfers never refund — issue a refund or credit from Finance.",
                'related' => 'remove-or-transfer-student,promote-student,student-fees-and-payments',
            ],
            [
                'slug' => 'student-attendance-note', 'category' => 'student-360', 'roles' => self::ADMIN, 'sort' => 6, 'difficulty' => 'easy',
                'title' => 'Mark and review a student’s attendance',
                'summary' => 'Add an attendance note from the 360° page and review the student’s record.',
                'keywords' => 'attendance note, student attendance, excused, late note',
                'body' => "Day-to-day registers are taken per class on the Attendance page. From a student’s 360° page you can add a single dated entry with a note, and review their record.\n\nAdd Attendance Note always adds a NEW entry; it does not replace one already recorded for that date.",
                'steps' => [
                    ['Open the student’s 360° page', 'Find the student and open their 360° page.'],
                    ['Click Add Attendance Note', 'Choose the Class (or “— General —”), the Date and the Status (Present, Absent, Late, Excused).'],
                    ['Write the note and save', 'The Note is required. Click Save Note.'],
                    ['Review', 'The Attendance Summary card shows the attendance rate, counts and the latest records. Absence Tracker → the student shows their full absence history.'],
                ],
                'related' => 'record-attendance,review-attendance',
            ],
            [
                'slug' => 'student-fees-and-payments', 'category' => 'student-360', 'roles' => self::ADMIN, 'sort' => 7, 'difficulty' => 'medium',
                'title' => 'View a student’s invoices, payments and balance',
                'summary' => 'Read the 360° Payment Summary, record a payment, and send a reminder.',
                'keywords' => 'student invoices, outstanding balance, payment history, record payment, receipt',
                'body' => "On the 360° page the tiles show Total Fees, Paid and Outstanding. The Payment Summary card splits pending amounts into Class Fee, Event Fee, Rangapravesham and Other, and lists up to 8 invoices.\n\nEach invoice’s ⋮ menu: View Invoice, Download Invoice, View Timeline, Record Payment (or Payment Approval while a family’s payment is waiting for verification), Send Reminder, and Delete Pending Invoice (only for an unpaid class-fee invoice with no payment proof — “This action cannot be undone.”).\n\nThe 360° page does not list individual payments; use View Timeline on an invoice, the Excel/PDF export, or Finance → Payments for full history.",
                'steps' => [
                    ['Open the student’s 360° page', 'Look at the Total Fees, Paid and Outstanding tiles.'],
                    ['Open an invoice', 'In Payment Summary, use ⋮ → View Invoice or View Timeline for its history.'],
                    ['Record a payment', 'Use ⋮ → Record Payment (or the Record Payment quick action). Enter the Amount (not more than the balance), Method, and optionally Reference and Notes, then save.'],
                    ['Verify a family’s payment', 'If the menu shows Payment Approval, a payment is waiting — approve it there instead of recording a second one.'],
                    ['Remind the family', 'Send Reminder emails the family with the balance. It is refused when nothing is outstanding.'],
                ],
                'problems' => "Problem: Record Payment is replaced by Payment Approval.\nSolution: The family already submitted a payment; approving it avoids recording the money twice.",
                'related' => 'record-payment,verify-payment,apply-enrollment-discount',
            ],
            [
                'slug' => 'student-resources', 'category' => 'products', 'roles' => self::ADMIN, 'sort' => 20, 'difficulty' => 'medium',
                'title' => 'Manage a student’s school resources',
                'summary' => 'Sell, rent, return and settle resources from the student’s 360° page.',
                'keywords' => 'student resources, issue product, sell, rent, return, costume, lost, damaged',
                'body' => "The School Resources card on the 360° page lists what the student has bought or borrowed.\n\nIssue / Sell from here records a hand-over at the desk:\n• Sell — reduces stock and is recorded as already paid. No invoice is raised.\n• Rent — records the loan with its fee and deposit. No invoice is raised and stock is not reduced.\nTo bill the family instead, assign the resource from the class page or the event (those raise invoices).\n\nAudio and video resources are shared files: selling one records a single copy and never changes stock.",
                'prereq' => 'The resource exists on School Resources and is active.',
                'steps' => [
                    ['Open the student’s 360° page', 'Scroll to School Resources.'],
                    ['Click + Issue / Sell', 'Choose the School Resource. For items that can be both, choose Sell or Rent.'],
                    ['Fill in the details', 'Quantity and Issue Date. For Rent: Expected Return (default 14 days), Rental Fee and Security Deposit. For Sell: Price.'],
                    ['Confirm', 'Click Issue School Resource.'],
                    ['Later: return or settle', 'On a rental row: Return (“Mark this rental returned?”), Extend, Collect fee, Mark damaged, or Mark lost (also reduces stock). On an unpaid purchase: Collect payment.'],
                ],
                'related' => 'admin-products,assign-resources-to-class,return-product',
            ],

            // ══════════════════════════ EVENTS ══════════════════════════
            [
                'slug' => 'admin-school-events', 'category' => 'events', 'page_key' => 'admin.school-events', 'roles' => self::ADMIN, 'sort' => 1,
                'title' => 'Events',
                'summary' => 'Recitals, competitions, workshops and Rangapravesams — your event list.',
                'keywords' => 'events, event list, recital, competition, workshop, rangapravesham',
                'body' => "The Events list shows every event in your school. Open an event to manage its Performers, Team, Checklist, Budget and Resources.\n\nAn event’s status is one of Planning, Open, Closed, Completed or Cancelled. Students can only be registered from their 360° page while the event is Planning or Open.",
                'prereq' => 'Your plan includes Events.',
                'related' => 'create-event,admin-school-events-view,add-event-performers',
            ],
            [
                'slug' => 'create-event', 'category' => 'events', 'page_key' => 'admin.school-events.create', 'roles' => self::ADMIN, 'sort' => 2, 'difficulty' => 'easy',
                'title' => 'Create an event',
                'summary' => 'Add an event with its type, venue, date and times.',
                'keywords' => 'create event, new event, recital, schedule event',
                'body' => 'Creating an event sets up an empty event page. Nothing is billed and no family is notified until you add performers or expenses.',
                'steps' => [
                    ['Open the form', 'Go to Events and click New Event. The “Event Details” form opens.'],
                    ['Name and type', 'Event Name is required (2–255 characters). Type is required: Rangapravesam, Recital, Competition, Workshop or Other.'],
                    ['Details', 'Description, Venue, Date, Start Time and End Time are optional. Status starts as Planning.'],
                    ['Save', 'Click Create Event. You see “Event created.”'],
                ],
                'problems' => "Problem: “Your subscription has expired. Renew your plan to create new events.”\nSolution: Renew from Plan & Usage; existing events stay available.",
                'related' => 'edit-event,add-event-performers,admin-school-events-view',
            ],
            [
                'slug' => 'edit-event', 'category' => 'events', 'page_key' => 'admin.school-events.edit', 'roles' => self::ADMIN, 'sort' => 3, 'difficulty' => 'easy',
                'title' => 'Edit, change status or delete an event',
                'summary' => 'Update event details, move it through its statuses, or delete it safely.',
                'keywords' => 'edit event, event status, cancel event, delete event',
                'body' => "The event header has a Status dropdown that saves as soon as you change it, Edit, and Delete.\n\nDelete removes the event and all its data. It is refused while any student expense charge is still live: “Cancel the unpaid invoices first, or set the event status to Cancelled/Completed instead.”",
                'steps' => [
                    ['Open the event', 'Go to Events and open the event.'],
                    ['Edit details', 'Click Edit, change the fields, and click Update Event.'],
                    ['Change status', 'Use the Status dropdown in the header (Planning, Open, Closed, Completed, Cancelled). It saves immediately.'],
                    ['Delete (only if needed)', 'Click Delete and confirm “Delete this event and all its data?”. Prefer Cancelled or Completed when money has already been charged.'],
                ],
                'related' => 'create-event,event-budget-split',
            ],
            [
                'slug' => 'admin-school-events-view', 'category' => 'events', 'page_key' => 'admin.school-events.view', 'roles' => self::ADMIN, 'sort' => 4,
                'title' => 'Event page — review performers, budget and resources',
                'summary' => 'The tabs of an event and where to check every assignment.',
                'keywords' => 'event page, event tabs, review event, lineup, performers, resources',
                'body' => "Tabs:\n• Overview — counts (Performers, Team Members, Checklist Tasks, Budget Items, Resource Assignments, Estimated Budget) and quick actions.\n• Performers — the Performance Lineup (#, Performer, Performance, Status) with search and a status filter.\n• Team — the organising team (staff or external helpers with a role and phone).\n• Checklist — tasks with due dates.\n• Budget — expenses, who pays, student charges and vendor payments.\n• Resources — costumes, materials, audio and video assigned to performers, with search, a type filter and a status filter. Audio and video rows have a Preview button. The header shows the number of assignments and the total amount.",
                'when' => 'Use the Performers and Resources tabs before the event to confirm every performer has what they need.',
                'related' => 'add-event-performers,event-team,event-budget-school-expense,event-budget-split,assign-event-resources,event-audio-video',
            ],
            [
                'slug' => 'add-event-performers', 'category' => 'events', 'roles' => self::ADMIN, 'sort' => 5, 'difficulty' => 'easy',
                'title' => 'Assign performers to an event',
                'summary' => 'Build the lineup from your students, or add a guest performer.',
                'keywords' => 'add performer, lineup, performers, guest performer, event students',
                'body' => "Each newly added student — and their family — gets a “You’re registered for the event!” alert. No invoice is raised. Students already in the lineup are skipped, and students who are inactive or not in your school are ignored.\n\nPerformance, Order and Status entered in the drawer are applied to every student added in that batch; edit individuals afterwards.",
                'prereq' => 'The event exists.',
                'steps' => [
                    ['Open the Performers tab', 'Open the event and go to Performers (or Add Performer in the Overview quick actions).'],
                    ['Click Add Performer', 'In “Students (select one or many)” search and pick students — or type a Guest Name instead.'],
                    ['Optional details', 'Performance (e.g. Varnam), Order, and Status — Confirmed by default; choose Pending if the place is not settled yet.'],
                    ['Add', 'Click Add to Lineup. The message tells you how many were added and how many were already on the lineup.'],
                    ['Adjust one performer', 'Use Edit Performer to change Performance, Order or Status (including Cancelled). To swap the person, remove the row (“Remove performer?”) and add the right one.'],
                ],
                'tips' => 'Remind participants sends a payment reminder only to student performers who have unpaid fees; guests are skipped.',
                'problems' => "Problem: “Pick a student or enter a guest name.”\nSolution: Select at least one student or type a guest name.",
                'related' => 'register-student-for-event,event-team,assign-event-resources',
            ],
            [
                'slug' => 'event-team', 'category' => 'events', 'roles' => self::ADMIN, 'sort' => 6, 'difficulty' => 'easy',
                'title' => 'Event teams',
                'summary' => 'The Team tab lists the organising team — staff and external helpers. Grouping performers into teams is not available.',
                'keywords' => 'event team, stage manager, crew, volunteers, performer groups',
                'body' => "The Team tab is for the people running the event: staff members or external helpers, each with a role and phone number.\n\nNot available: grouping performers into teams. There is no performer-to-team link. To organise performers, use the Performance field and Order on the Performers tab (for example the same Performance name for everyone in one item).",
                'steps' => [
                    ['Open the Team tab', 'Open the event and go to Team.'],
                    ['Add Team Member', 'Choose a Staff Member, or “— External —” and type an External Name.'],
                    ['Role and phone', 'Enter a Role (e.g. Stage Manager) and a Phone, then click Save.'],
                    ['Edit or remove', 'Use Edit Team Member, or remove the row (“Remove team member?”).'],
                ],
                'problems' => "Problem: “Pick a staff member or enter an external name.”\nSolution: Choose a staff member or type an external name.",
                'related' => 'add-event-performers,admin-school-events-view',
            ],
            [
                'slug' => 'event-budget-school-expense', 'category' => 'events', 'roles' => self::ADMIN, 'sort' => 7, 'difficulty' => 'medium',
                'title' => 'Add an event expense paid by the school (no split)',
                'summary' => 'Record a budget line the school pays, then record payments to the vendor.',
                'keywords' => 'event budget, expense, school expense, vendor payment, estimated, actual',
                'body' => "A School Expense line is paid by the school. No student is charged and no invoice is raised.\n\nRecording and removing vendor payments is for School Admins. Staff and affiliate admins can add budget lines, which are always saved as School Expense.",
                'steps' => [
                    ['Open the Budget tab', 'Open the event, go to Budget and click Add Budget / Expense.'],
                    ['Describe the expense', 'Item is required. Choose a Category (venue, costume, catering, decor, publicity, honorarium, logistics or other).'],
                    ['Amounts', 'Estimated $ and Actual $ (negatives become 0; rounded to cents).'],
                    ['Responsibility', 'Choose School Expense — “The school pays the vendor. No student is charged.”'],
                    ['Save', 'Click Add Expense. You see “Budget item added.”'],
                    ['Record vendor payments (School Admin)', 'Open the line and use Record payment: Amount (up to the balance), Payment date (not in the future), Payment method, Paid to, Reference number, Notes. The line moves from Unpaid to Partially Paid to Paid.'],
                ],
                'problems' => "Problem: “The payment (\$X) is more than the balance of \$Y.”\nSolution: Record no more than the remaining balance; set the Actual amount first.\n\nProblem: Record payment is missing.\nSolution: The line needs an Actual amount above 0, and you must be a School Admin.",
                'related' => 'event-budget-split,event-budget-totals',
            ],
            [
                'slug' => 'event-budget-split', 'category' => 'events', 'roles' => self::SCHOOL_ADMIN, 'sort' => 8, 'difficulty' => 'advanced',
                'title' => 'Add an event expense split among performers',
                'summary' => 'Divide an expense equally among student performers — each is invoiced immediately.',
                'keywords' => 'split expense, charge performers, event fee, divide cost, student charges',
                'body' => "Split Among Performers divides the Actual amount equally among the event’s eligible performers and invoices each of them THE MOMENT YOU SAVE. Each family is notified (“New event expense — {item}”) with a link to pay.\n\nWho is charged: student performers of your school whose status is not Cancelled. Guests are never charged; a student listed twice is charged once.\n\nHow it divides: in cents, each share is the total ÷ performers rounded down; the leftover cents go 1¢ each to the first students in lineup order. Example: $1,000 among 6 = four shares of $166.67 and two of $166.66 — always adding up exactly to the Actual amount.\n\nOnly School Admins can split an expense.",
                'prereq' => "Student performers are on the Performers tab, in the order you want.\nThe Actual amount is known.",
                'steps' => [
                    ['Open Add Budget / Expense', 'On the event’s Budget tab click Add Budget / Expense and fill in Item, Category, Estimated and Actual.'],
                    ['Choose Split Among Performers', 'The preview shows Expense amount, Eligible performers and Per student. Optionally set a Due date for the student invoices.'],
                    ['Save and charge', 'Click Add Expense & Charge N Students. The message lists the charges created, the total, the per-student amount and the notifications sent.'],
                    ['Performers changed later?', 'Open the line: Issue Missing Student Charges bills performers who have no charge yet. Recalculate / Adjust Student Charges re-splits what remains — invoices with any payment are never touched; unpaid ones are cancelled and re-issued if their amount changes; removed performers’ unpaid invoices are cancelled. Families are notified.'],
                    ['Changing the amount', 'Editing Actual never rewrites existing invoices — use Recalculate / Adjust afterwards. Who-pays is locked once a line has charges or payments.'],
                ],
                'problems' => "Problem: “No eligible performers are available for this split expense.”\nSolution: Add student performers (not guests) who are not Cancelled.\n\nProblem: “The amount is too small to split among N performers.”\nSolution: The amount must be at least 1¢ per performer.\n\nProblem: A budget line cannot be deleted.\nSolution: Lines with live student charges or recorded payments cannot be deleted — cancel the charges first.",
                'related' => 'event-budget-school-expense,event-budget-totals,add-event-performers',
            ],
            [
                'slug' => 'event-budget-totals', 'category' => 'events', 'roles' => self::ADMIN, 'sort' => 9, 'difficulty' => 'medium',
                'title' => 'Understand event budget totals',
                'summary' => 'What each figure on the Budget tab means.',
                'keywords' => 'budget totals, student collected, outstanding, over budget, allocations',
                'body' => "• Estimated — sum of every line’s Estimated amount.\n• Actual — sum of Actual; the note shows how far over or under budget you are.\n• Student Charges — total Actual of split lines; “not yet issued” is the part not yet invoiced.\n• School Expenses — total Actual of school-paid lines.\n• Student Collected — what families have paid on live (not cancelled or refunded) charges.\n• Student Outstanding — what families still owe on those charges.\n• School Paid — vendor payments recorded.\n• School Outstanding — what the school still owes vendors.\n\nLine status: split lines show Not issued, Pending, Partial, Paid or Overdue; school lines show Unpaid, Partially Paid or Paid. The Overview tab’s Estimated Budget is the plain sum of Estimated.",
                'related' => 'event-budget-school-expense,event-budget-split',
            ],
            [
                'slug' => 'assign-event-resources', 'category' => 'events', 'roles' => self::SCHOOL_STAFF, 'sort' => 10, 'difficulty' => 'medium',
                'title' => 'Assign existing resources to an event',
                'summary' => 'Give performers costumes, materials, audio or video from your School Resources.',
                'keywords' => 'assign costume, event resources, costume assignment, materials, performers costume',
                'body' => "The Resources tab (Assign Resource) issues a resource to the selected performers through the normal School Resources rules:\n• Costumes and materials — a purchase raises an invoice for the price × quantity; a rental raises an invoice for the rental fee × quantity (when above $0), records the deposit, and has a return date (default 30 days).\n• Audio and video — shared once per performer; no quantity, stock or return date; an invoice only if the resource has a price.\nEach performer is notified. A performer who already holds that resource for this event is skipped.\n\nStock is not checked or reduced when assigning to an event — check availability on School Resources first.",
                'prereq' => "Student performers are on the Performers tab (guests cannot receive resources).\nThe resource exists and is active on School Resources.",
                'steps' => [
                    ['Open the Resources tab', 'Open the event and go to Resources, then click Assign Resource.'],
                    ['Filter by type', 'Use the Resource type buttons — All, Costume, Material, Audio, Video — to narrow the list.'],
                    ['Choose the resource', 'Pick it under School Resource. For an item that can be sold or rented, choose Issue as.'],
                    ['Quantity and return date (physical items)', 'Set Quantity and, for rentals, Return by.'],
                    ['Pick performers', 'Tick performers, or use all / none.'],
                    ['Assign', 'Click Assign and confirm “Assign this resource to the selected performer(s)?”.'],
                ],
                'problems' => "Problem: “… is already assigned to the selected performer(s) for this event.”\nSolution: They already have it; nothing was duplicated.\n\nProblem: Removing an assignment left the invoice.\nSolution: By design — removal never deletes money records. Cancel the invoice from Invoices.",
                'related' => 'add-new-event-resource,event-audio-video,admin-school-events-view',
            ],
            [
                'slug' => 'add-new-event-resource', 'category' => 'events', 'roles' => self::SCHOOL_STAFF, 'sort' => 11, 'difficulty' => 'medium',
                'title' => 'Add a new resource and assign it to an event',
                'summary' => 'Create a costume, material, audio or video resource from the event and come straight back to assign it.',
                'keywords' => 'add resource, new costume, new material, upload audio, upload video, event',
                'body' => 'From the event you can jump to the Add School Resource form with the type already chosen. After saving you return to the event’s Resources tab with “School resource added — now select it and the performers below.” The new resource is not assigned to anyone until you do it.',
                'steps' => [
                    ['Start from the event', 'On the event’s Resources tab open Assign Resource and click + Add New, then choose Costume, Material, Audio or Video.'],
                    ['Fill in the resource', 'The Add School Resource form opens with Resource type set. Enter the School Resource Name. For costumes and materials choose Type (Purchase, Rental or Both), stock, price, rental fee and deposit.'],
                    ['Audio or video', 'Attach the file (required). Audio accepts mp3, wav, m4a, aac, ogg; video accepts mp4, webm, mov, m4v. Stock and rental fields are hidden; set a Price only if families should pay for it.'],
                    ['Save', 'Click Save School Resource. You return to the event.'],
                    ['Assign it', 'Open Assign Resource, pick the new resource and the performers, and click Assign.'],
                ],
                'problems' => "Problem: “That file is not a valid audio file” (or video).\nSolution: The file’s content must really be audio/video of the chosen type — renaming another file does not work.\n\nProblem: “The upload was too large for the server.”\nSolution: Use a smaller file or ask your administrator to raise the upload limit.",
                'related' => 'assign-event-resources,event-audio-video,admin-products',
            ],
            [
                'slug' => 'event-audio-video', 'category' => 'events', 'roles' => self::SCHOOL_STAFF, 'sort' => 12, 'difficulty' => 'medium',
                'title' => 'Choose costumes, materials, audio and video for an event',
                'summary' => 'How the four resource types behave when given to performers.',
                'keywords' => 'audio, video, music track, costume, material, event media, preview',
                'body' => "Every school resource has a type:\n• Costume and Material — physical items. They can be sold, rented, or both, have stock, and rentals are returned.\n• Audio and Video — digital files (for example the music track or a reference video). They are shared, not lent: each performer gets access to the file, nothing leaves stock, and there is no return. If the resource has no price, no invoice is raised and the performer can open it straight away; if it has a price, an invoice is raised and the file unlocks once it is paid.\n\nFiles are stored privately and are only played through the app — there is no public link. Resources created before types existed get their type from the category (Audio Files → Audio, Video Courses → Video, Costumes → Costume, anything else → Material) until you set it.",
                'steps' => [
                    ['Open Assign Resource', 'On the event’s Resources tab click Assign Resource.'],
                    ['Pick a type', 'Click Costume, Material, Audio or Video to filter the list.'],
                    ['Preview audio or video', 'Choosing an audio or video resource shows a player so you can check it is the right file before assigning.'],
                    ['Assign', 'Tick performers and click Assign.'],
                    ['Review', 'The Resources table shows a Resource type column and a Preview button for audio and video. Use the type filter to see, for example, only audio.'],
                ],
                'tips' => 'Never upload recordings that show students unless your school has the families’ consent.',
                'related' => 'assign-event-resources,add-new-event-resource,admin-products',
            ],

            // ══════════════════════════ RESOURCES / ACADEMIC ══════════════════════════
            [
                'slug' => 'admin-products', 'category' => 'products', 'page_key' => 'admin.products', 'roles' => self::ADMIN, 'sort' => 1,
                'title' => 'School Resources',
                'summary' => 'Your catalogue of costumes, materials, audio and video — sold, rented or shared.',
                'keywords' => 'school resources, products, catalogue, costume, rental, audio, video, stock',
                'body' => "School Resources lists everything the school sells, rents or shares.\n\nEach resource has:\n• a Resource type — Costume, Material, Audio or Video (or “Auto — from category” for older resources);\n• a Type — Purchase, Rental or Both (Sell & Rent) — for physical items;\n• stock, price, rental fee and deposit as relevant.\n\nAudio and video are digital: no stock, no rental, no return; they need an audio/video file and can be previewed from the card. Files are kept private.\n\nCard actions: Sell/Issue, Edit and Delete. Delete is refused for resources already sold or issued — set them Inactive instead.",
                'related' => 'add-new-event-resource,student-resources,assign-resources-to-class,event-audio-video',
            ],
            [
                'slug' => 'admin-academic', 'category' => 'academic', 'page_key' => 'admin.academic', 'roles' => self::ADMIN, 'sort' => 2,
                'title' => 'Clone Center',
                'summary' => 'Copy semesters and classes into a new term — with or without students.',
                'keywords' => 'clone center, academic year, clone class, clone semester, promotion',
                'body' => "Clone Individual Class copies one class into a target semester. Tick “Check to Copy With Enrolled Students” to copy its active students too — they are billed for the new class. Attendance and payments are never copied.\n\nOpen Promotion Tool moves or copies groups of students into next term’s classes.",
                'related' => 'copy-class-without-students,copy-class-with-students,promote-student',
            ],
        ];
    }
}
