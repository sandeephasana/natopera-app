# NATOPERA — Changelog
*Tracks epics and significant changes. Most recent first.*

---

## Dashboard status banner removed — 2026-12-19 (V5.9.606)

- Removed the "N things need you today" banner (it linked to `#sec-attn`) from the school dashboard header, on both desktop and phone. The Today's Attention section below still shows the same items.
- The header grid no longer has a "banner" slot, so no gap is left behind.
- **Files:** `app/Views/admin/school_dashboard.php` only. No SQL. The original is in `_backup-2026-12-19/dashboard-banner-before/`.

---

## Classes page — by semester, team roles, archive — 2026-12-19 (V5.9.605)

**No SQL. 3 modified files, no new files.** Originals are in `_backup-2026-12-19/classes-page-before/`. Built on the other session's 2026-12-19 00:50 changes (New Class tile, Total Revenue KPI), which are kept.

- **Active Classes KPI** replaces "Total Classes". It uses the same rule as the dashboard's Classes KPI (active lifecycle, all semesters or the chosen one), so the two numbers match. "Classes Shown" says how many classes, in how many semesters, are in the current view.
- **Grouped by semester** in both List and Card views. Each group has a "Semester" title, its own class/active/upcoming counts and an "Only this semester" link. In Card view the semesters stack in one column, and drag-to-reorder stays within a semester.
- **Header buttons:** Copy Center (`admin/academic`) and Archive (opens the Archived tab, with a count). The List/Cards toggle stays.
- **Search** now has a blue "Search" label.
- **Teaching team:** every class shows Lead, Teacher and Asst. Teacher with role tags (ClassTeamService, `nato_class_teachers`).
- **Class ⋮ menu:** adds Assign Teacher, Assign Resources (they open the class page with the team or resource dialog already open) and Archive / Restore. "Duplicate" is renamed "Copy class".
- **Archive** uses the existing `archived_at` column. It is refused while the class is active or upcoming and still has enrolled students. Archive and restore are audit-logged.
- The "Current" tab now shows its count.
- **Files:** `app/Controllers/Admin/Classes.php` (index + setStatus), `app/Views/admin/classes/index.php`, `app/Views/admin/classes/view.php` (`?open=team|resource` deep link).

---

## School Resource Reports redesign — 2026-12-19 (V5.9.604)

**View only, one file (`app/Views/admin/products/reports.php`). No SQL.** It uses the same controller data, element ids and scripts as before. The original is in `_backup-2026-12-19/resource-reports-before/`.

- The dashboard's Iris glass style in logo blue, with dark mode.
- One compact header: title, action pills, date presets and a custom range on one row.
- Four wide KPI tiles with full amounts (the old 7-tile strip clipped "$2,…"):
  - Total Billed, with a settlement meter.
  - Collected, split into sales and rentals.
  - Unpaid Dues, with clickable Purchase and Rental boxes.
  - Pending Returns, with on-time and overdue counts.
- Unpaid Dues Breakdown is full width; Student and Resource wrap, so all ten columns fit at 1440px.
- Cards are paired so row heights match: Mix 5 + Issued 7, and Returns health 5 + Overdue 7. The bar chart grows to fill its row.
- Rental dues are now navy blue. Red is kept for overdue items and other problems.
- Date presets opt out of the phone tabs-to-dropdown conversion (`m-keep`).
- Print hides the controls.

## Dashboard labels, Semester Management and Classes pages — 2026-12-17 (V5.9.603)

**No SQL, no schema change.** It uses existing columns only: `nato_semesters.location_id` / `status='archived'` and `nato_classes.archived_at` / `archived_by`.

**Dashboard (items 1–31):**
- Relabelled the quick actions, attention cards and KPIs.
- The search bar no longer shows ⌘K.
- The global labels are now "Add" (was "Create") and "How To" (was "Guide").
- The KPI header names the selected semester.
- The Enroll Student shortcut now opens a class picker (`admin/enrollments/pick_class`) instead of failing with "Class not found".
- New School Resources card shows purchase dues, rental dues and pending returns (`ProductAssignmentModel::dashboardResources`).
- The "People" card heading now reads "Students".
- Today's Schedule shows the whole teaching team with Lead, Teacher and Asst. Teacher tags.
- New Affiliates card (school and rental affiliates, amounts owed).
- New Studio Availability card (today's timeline for each studio).
- The desktop card order follows the owner's annotated layout.

**ClassTeamService (new):**
- Holds the team rule that used to live in SchoolAttendance (`forDate`), plus `members()`, the standing team without session substitutes.

**Semester Management:**
- Big buttons: Add Semester, Add Location, Go to Classes, Copy Center.
- Alert for semesters that end within 15 days.
- The four statuses now have clearly different colours, plus a legend.
- The "Current" tab is now "Active & Upcoming".
- "Classes Remaining" is now "Classes Not Finished X of Y", showing how many are completed.
- Visible Archive button on completed semesters, and Restore on archived ones.
- The semester form can add a new location on the spot. It checks the plan limit and never creates a duplicate.
- The semester form now rejects a location that belongs to another school.
- Clone is renamed Copy here, in the nav ("Copy Center") and on the Copy Center page.
- The Attendance and Students links were removed from the semester "More" menu; they were not specific to the semester.

**Classes page:** these changes were reverted the same day at the owner's request. The page, `Admin\Classes.php` and `classes/view.php` are back to their pre-V5.9.603 versions. The reverted copy is kept in `_backup-2026-12-17/classes-v59603-reverted/`.

## Logo-blue palette for the Iris pages — 2026-12-15 (V5.9.602)

**Views only. No SQL.** On the user's request, the Iris purple palette is replaced with the NATOPERA logo blue (`#3DB1FF`; scale `#0284c7` → `#0ea5e9` → `#3DB1FF`) in:

- `admin/school_dashboard.php`: the desktop Iris dashboard. The chart series are now sky, royal, green, amber, rose and slate; the "purple" attention card is now royal blue.
- `admin/attendance/summary.php` and `admin/attendance/index.php`, including the avatar hues.
- `admin/insights/_style.php` (used by both insight pages) and `admin/insights/revenue_momentum.php`.

Light tints, shadows and the dark-mode background (`#07111f`) were moved to matching blues. Status colors (green, amber, rose) and the categorical pink and teal cards are unchanged. Originals are in `_backup-2026-12-15/logo-blue-palette-before/`.

---

## Attendance (day page) — redesign + teaching teams — 2026-12-15 (V5.9.601)

**Code only. No SQL.** Files changed: `app/Controllers/Admin/SchoolAttendance.php`, `app/Views/admin/attendance/index.php`, `app/Views/admin/attendance/_roster.php`.

- **Redesign of `admin/school-attendance`** (take attendance for one day) in the Iris glass style of the Summary page:
  - hero with a classes-marked ring, date navigation with a Today button, and a link to the Semester summary;
  - a Mon–Sun week strip showing classes held and marked each day;
  - 4 KPIs (with an attendance-mix bar);
  - All / To mark / Marked tabs plus search;
  - rows with time and an In progress / Upcoming / Finished / Makeup tag, the whole teaching team, a status of marked count out of enrolled with P/L/A/E chips and the marker, and Mark / Edit;
  - the Manage modal restyled.
- **Teams:** the new `sessionTeams()` reads `nato_class_teachers`, uses the same lead rule as the Summary, and puts a substitute from a teacher-change or makeup override in place of the lead. Only users in the same tenant are shown. The roster modal lists the whole team.
- After a save the row, counters, ring and filters update without reloading the page. Save logic and endpoints are unchanged, and the tours.js hooks are kept.
- The week strip uses `heldOnDate`, so marks on classes outside their term are not counted, matching the Summary.

---

## Attendance Summary — teaching teams + redesign — 2026-12-15 (V5.9.600)

**Code only. No SQL.** 2 files: `app/Services/AttendanceComplianceService.php`, `app/Views/admin/attendance/summary.php`.

- **Fix: one teacher per class.** The summary used only `nato_classes.teacher_id`. It now reads the whole teaching team from `nato_class_teachers` (lead / teacher / assistant).
  - Each team member is responsible for the class sessions. On teacher-change and makeup overrides the substitute replaces the lead.
  - Semester 27 now lists 13 teachers instead of 6.
- **Class totals and the dashboard KPI are unchanged.** Each class is still counted once per session; checked old vs new: 61/238 marked, rate 78.6%.
  - Per-teacher figures overlap by design, because a session belongs to every member of the team.
- **Name labels.** A marker or team member who is not a teacher shows their role, e.g. "(School Admin)". Only teacher accounts link to the teacher profile.
- **Redesign.** Iris glass style with:
  - a marking ring and 5 KPIs (with an attendance-mix bar) and a "Most behind" strip;
  - By class / By teacher / Marked by tabs, plus search and an "only not fully marked" filter;
  - team chips with role badges, and expandable missing dates grouped by month;
  - a per-teacher class list;
  - responsive layouts for 1440 / 1024 / 390 / 360 px, and dark mode.

---

## Attendance P1 fixes (T1/T2/B1/S4/B3/B4) — 2026-12-10 (V5.9.102)

**Code only. No SQL, no schema change.** Builds on V5.9.101.

- **T1, all-or-nothing saves.** `NatoAttendanceModel::bulkMark()` saves a class session in ONE transaction. Any error rolls back every record and is re-thrown.
  - Admin save, Teacher save, the student note and QR now show "could not be saved — nothing was changed" instead of a 500.
- **T2, simultaneous saves.**
  - `bulkMark()` first locks the class row (`SELECT … FOR UPDATE`), so saves of the same class queue instead of racing.
  - It reads existing rows with a locking read.
  - It inserts with `ON DUPLICATE KEY UPDATE id = id`, so a row created by another writer in between is re-read and updated.
  - Tested with 10 simultaneous saves: all succeeded, one row per student.
- **B1 + S4, student attendance note** (`Admin\Students::attendanceNote()`).
  - A class is now required. The "— General —" option is removed from `admin/students/view.php`.
  - The class must be one the student is actively enrolled in, in this tenant.
  - The date is validated strictly.
  - An existing record for that class and date is updated instead of a duplicate insert.
  - Everything goes through `bulkMark()`, so the marker, transaction and lock apply.
- **B3, QR check-in** (`Admin\QrAttendance::checkin()`).
  - present/late: nothing is written ("already marked …").
  - excused: left unchanged, with a message.
  - absent: becomes present, keeping its note.
  - No record: created with "QR check-in".
  - A malformed date is refused.
- **B4, bulk attendance** (`BulkOperationService::attendance()`, only this method).
  - A blank note keeps each student's existing note.
  - A student not enrolled in the class is reported as failed, not counted as a success.
  - A malformed date is refused.
- **Model API.**
  - `bulkMark()` now returns `created` as well.
  - A record without a `note` key keeps the existing note.
  - `upsert()` now returns the result, and `upsert(…, null)` keeps the note.
- **Test.** `AttendanceComplianceTest` writer guard updated: Calendar is now the only direct writer. A `validDate` strictness test was added.
- **Files changed since V5.9.101:**
  - `app/Models/NatoAttendanceModel.php`
  - `app/Controllers/Admin/SchoolAttendance.php`
  - `app/Controllers/Teacher/Attendance.php`
  - `app/Controllers/Admin/Students.php`
  - `app/Views/admin/students/view.php`
  - `app/Controllers/Admin/QrAttendance.php` (**new to the deploy manifest**)
  - `app/Services/BulkOperationService.php` (**new to the deploy manifest**)
- **Backup:** `_backup-2026-12-10/attendance-p1-before/`.

## Attendance security fixes (S1/S2/S3/B5) — 2026-12-10 (V5.9.101)

**Code only. No SQL, no schema change.** Closes the P0 findings of the V5.9.100 security gate.

- **S1, SQL injection.**
  - New `NatoAttendanceModel::validDate()` accepts only a real `YYYY-MM-DD`.
  - `getClassRoster()` escapes the date (`$db->escape`) and refuses an invalid one.
  - Admin roster and save, and Teacher mark and save, reject malformed dates with "Invalid date".
  - Admin `index()` and `forClass()` fall back to today, as before.
- **S2, forged students.**
  - `bulkMark()` writes only students with an ACTIVE enrollment in that class and tenant.
  - Other students are skipped and counted in the "N student(s) skipped" message.
- **S3, forged enrollment.**
  - The posted `enrollment_id` is ignored.
  - The stored value is the verified server-side enrollment id.
- **B5, repeat notifications.**
  - Admin save notifies only absent/late records that were created now or whose status changed.
  - Re-saves and note-only edits send nothing.
- **B2, teacher crash.** `Teacher\Attendance::mark()` return type now allows its redirect, which was a TypeError.
- **`bulkMark()` contract.**
  - It now returns `{saved, skipped, changed}`.
  - It throws `InvalidArgumentException` for a malformed date.
  - Marked-by rules are unchanged.
  - `upsert()` (QR, bulk ops) shares it.
  - Bulk attendance therefore skips students not enrolled in the class, but its success count still includes them (`BulkOperationService` is not changed).
- **Files:**
  - `app/Models/NatoAttendanceModel.php`
  - `app/Controllers/Admin/SchoolAttendance.php`
  - `app/Controllers/Teacher/Attendance.php`

  All three are already in the V5.9.100 manifest.
- **Backup:** `_backup-2026-12-10/attendance-p0-before/`.

## Who marked attendance: `marked_by` — 2026-12-08 (V5.8.500)

**Schema change. Run `database_migration/83_attendance_marked_by.sql` on live BEFORE uploading the code.** It is idempotent and checks each step first.
- **New columns**:
  - `nato_attendance.marked_by`: INT UNSIGNED NULL, FK → `nato_users.id` ON DELETE SET NULL, indexed.
  - `nato_attendance.marked_at`: DATETIME NULL.
  - A mirror migration `2026-12-08-100001_AddAttendanceMarkedBy` exists for parity; it is not used to deploy.
- **Backfill**: the latest audit-log save ("N record(s) saved for class #C on DATE") of each class + date fills that session's empty rows. Locally that gave 409 of 915 rows (46 sessions, all by the school admin). Teacher-portal saves were never audited, so older rows stay NULL and show as "Not recorded".
- **Every write path sets the marker**:
  - Admin Attendance page, teacher portal, QR check-in and bulk operations through `NatoAttendanceModel::bulkMark()` (new optional `$markedBy`, default `currentMarker()`).
  - Calendar quick-mark (raw upsert).
  - Student 360 attendance note.
- `currentMarker()` is the signed-in staff user (`nato_users`). Student, parent and CLI sessions give NULL, so the foreign key can never receive a non-staff id.
- On an update, the marker changes **only when status or note actually changes**, so re-saving an untouched roster keeps the real marker.
- Teacher-portal saves are now audited (`attendance_changed`, same wording as admin saves).
- **UI**:
  - Manage Attendance popup: "Marked by NAME · time" (one entry per person, with record counts when mixed).
  - Attendance Summary: class rows show "last marked DATE by NAME".
  - Teacher rows show "Marked themselves n / By NAME n / Not recorded n".
  - New **Marked by** tab: per person, sessions marked, own classes vs others' classes, class count and last marked.
  - Non-teacher markers carry their role, e.g. "Jane Smith (School Admin)": an admin account and a teacher account can share a name.
- Tests: `AttendanceComplianceTest` checks the marker is null from CLI and that every direct `nato_attendance` writer sets `marked_by`.
- **Deploy**:
  - Run first: `database_migration/83_attendance_marked_by.sql`
  - New: `app/Database/Migrations/2026-12-08-100001_AddAttendanceMarkedBy.php`
  - Changed:
    - `app/Models/NatoAttendanceModel.php`
    - `app/Controllers/Admin/SchoolAttendance.php`
    - `app/Controllers/Admin/Calendar.php`
    - `app/Controllers/Admin/Students.php`
    - `app/Controllers/Teacher/Attendance.php`
    - `app/Services/AttendanceComplianceService.php`
    - `app/Views/admin/attendance/summary.php`
    - `app/Views/admin/attendance/_roster.php`
- Backups:
  - Code: `_backup-2026-12-07/attendance-marked-by-v5.8.500-before/`
  - Local table: `_backup-2026-12-07/attendance-summary-v5.8.400-before/nato_attendance_before_83.sql`

---

## Attendance Summary: marked vs not marked, by class and teacher — 2026-12-08 (V5.8.400)

The dashboard's Attendance KPI ("73.6% present rate") and the Attendance Summary card linked to today's class list, which can't explain the number. The present rate also hid the real problem: it counts only sessions someone marked. Semester 27 had 61 of 225 sessions marked (27.1%).
- **New page** `admin/school-attendance/summary` (`SchoolAttendance::summary`; school admin, affiliate admin and staff, as before), following the shared semester selector:
  - KPIs: sessions marked %, sessions not marked, classes fully marked, teachers up to date, present rate.
  - **By class**: teacher, marking % bar, "x of y sessions · last marked", unmarked sessions (expandable dates; each date opens the Manage Attendance popup for that class and day), present rate.
  - **By teacher**: the same per responsible teacher, with unmarked sessions listed as date · class.
  - Search, an "only not fully marked" filter, and a phone card layout.
- **New `App\Services\AttendanceComplianceService`** (read-only):
  - Due sessions are schedule days inside the class term ∩ semester term, up to now. Today counts once the class start time has passed.
  - Cancelled and missed overrides are removed; makeup and rescheduled dates are added; a substitute (teacher_change) is the responsible teacher.
  - Marked dates with no scheduled session still count as marked sessions.
  - Classes with no students and no attendance are listed separately, not counted as gaps.
  - Present rate uses the dashboard definition (present ÷ all records), so the numbers match.
- **Dashboard**: the Attendance KPI and the card's "Open" now go to the summary. The card shows "Sessions marked x% · m of n" plus how many sessions aren't marked yet (memoised 60s like the other trend reads).
- **Attendance KPI** now shows the sessions-marked rate, e.g. "27.1% · 61 of 225 marked", instead of the present rate (73.6%), which only describes marked sessions. The present rate stays on the card and the summary page. If nothing is due yet, it falls back to the present rate.
- The attendance day page has a **Summary** button.
- There is no `marked_by` column, so "teacher-wise" means the teacher responsible for the session, not who clicked Save. There is no schema change.
- Tests: `tests/unit/AttendanceComplianceTest.php`.
- **Deploy**:
  - New: `app/Services/AttendanceComplianceService.php`, `app/Views/admin/attendance/summary.php`
  - Changed: `app/Config/Routes.php`, `app/Controllers/Admin/SchoolAttendance.php`, `app/Controllers/Admin/Dashboard.php`, `app/Views/admin/dashboard/_kpis.php`, `app/Views/admin/dashboard/_attendance_summary.php`, `app/Views/admin/school_dashboard.php`, `app/Views/admin/attendance/index.php`
- Backups: `_backup-2026-12-07/attendance-summary-v5.8.400-before/`.

---

## Modern glass charts on every phone dashboard — 2026-12-07 (V5.8.300)

The V5.8.200 chart style now covers the other dashboards, phones only. Desktop is pixel-identical: student, parent and teacher at 1366 and 1920; super admin differs only in the live login count and activity feed.
- New `public/assets/js/mobile-charts.js` (no library): `MC.trend`, `MC.bars` (single or stacked), `MC.gauge`, `MC.ranked`, plus `MC.months` / `MC.days` to fill months or days with no data. Each dashboard draws these only when `MC.on` (≤600px) is true, otherwise its desktop chart.
- **Super admin**:
  - Subscription, Schools, Affiliates and Student Growth are 12-month trend lines with the 12-month total as the headline.
  - Monthly Revenue and Daily Logins are rounded bars.
  - Active vs Expired is a gauge.
  - Plan Distribution is a ranked list.
- **Student**: Weekly Attendance is stacked rounded bars, and the monthly Attendance donut is a gauge (the count strip is hidden on phones).
- **Teacher**: the monthly Attendance Summary is a gauge.
- **Parent**: each child's attendance rate is a coloured ring instead of a thin bar.
- **All five dashboards**: frosted-glass cards over soft colour patches, in light and dark mode (`mobile-dash.css`).
- Touch tooltips stay open when the finger lifts and close when you tap elsewhere.
- **Fixed**: the V5.8.000 phone KPI grid rule in `mobile-app.css` re-showed KPI strips that dashboards hide on phones, such as the teacher's duplicate KPI row. It now skips `.md-hide`.
- **Fixed**: parent dashboard `.pg-2col` children get `min-width:0` on phones as a guard against long no-wrap class names.
- **Tests**: `MobileLayerTest` adds `mobile-dash.css` phone-only, `MC.on` gating and hidden-strip guards (28 tests OK).
- **Deploy**:
  - new: `public/assets/js/mobile-charts.js`
  - changed: `public/assets/css/mobile-dash.css`, `public/assets/css/mobile-app.css`, `app/Views/admin/super_dashboard.php`, `app/Views/student/dashboard.php`, `app/Views/teacher/dashboard.php`, `app/Views/parent/dashboard.php`

## Modern glass charts on the phone dashboard — 2026-12-07 (V5.8.200)

School / staff / affiliate dashboard, phones only (`app/Views/admin/school_dashboard.php`; desktop keeps its Apex charts — verified pixel-identical at 1920, only the live activity feed differs at 1366).
- **Collection Rate**: half-donut gauge (Paid / Pending / Overdue segments, striped fills) with the rate in the centre and a three-column legend.
- **Revenue Mix**: one tile per source — accent dash, amount, share of billed, share bar.
- **Top Classes**: ranked list (#1 highlighted) with full class names, gradient bars and student counts — no truncated axis labels.
- **Revenue / Enrollment / Attendance trends**: latest value + up/down change chip, gradient area with a glowing latest point, dark glass tooltip on touch.
- **Plan Usage** rings use a gradient sweep; cards are frosted glass over soft colour blobs (light and dark).
- Backup: `_backup-2026-12-07/dashboard-mobile/school_dashboard.v6-before-modern-charts.php`.

---

## Phone design system for every page — 2026-12-07 (V5.8.100)

Follow-up to V5.8.000: every page now gets an intentional phone structure, not just a responsive layer. Phones only (≤600px); desktop verified pixel-identical (see below). No routes, controllers, models, permissions or database changes.

- **Page structure** (`mobile-app.js` §9–13 + `mobile-app.css`): the script recognises each page's header, title, subtitle, back link, Guide button and header actions whatever their class names, and the stylesheet gives them one design — soft blue page band, 27px title, back pill, primary action full width with the rest as an even 2-up grid. Content cards get one card style and section headers with round icons; label → value lists (detail pages) become divider rows; empty states get an icon disc; form fields 48px with a blue focus ring.
- **Tabs**: tab strips, filter chips and view switchers become a segmented control when they fit, otherwise a "Section"/"Show" picker that drives the original tabs (links navigate, script tabs click). Chip runs that share a row with other controls get their own wrapper.
- **Forms**: field grids with 3+ columns → 2 columns; floating save bar handles 3 actions (two on top, Cancel below).
- **Tables**: also carded when a 4+ column table's rows or header wrap; div-built header/row lists of any class (not only `.tbl-hd`); `<dl>`s that wrap each pair in a div become divider rows.
- **Dialogs**: page-gutter padding no longer narrows sheets; messaging composer is a bottom sheet; sheet headers put the title on its own line; the tab bar steps aside while any sheet/drawer is open.
- **Other**: Week/Resource calendar opens in the phone Month view; flex rows holding a sentence wrap it; grids with tracks wider than the screen collapse to one column; in dark mode, text a page hard-codes near-black on a dark surface becomes readable.
- **Page fixes**: Task Center (task rows → cards), Bulk Reports (format buttons), Promotion wizard (stepper), Affiliate billing invoice (overview), Subscription invoice (printable page), Rental affiliate agreements (380px grid track).
- **Test data** (via the app's own forms, marked ZZQA18): rental agreement + 4 invoices, additional-hours request, 3 message threads, 2 inventory units, affiliate terms v1 — so every detail page could be opened.
- **Verified**: 206 pages × 8 roles at 360/375/390/414/430 light and 360/390 dark (screenshots reviewed), every dialog on every page opened (0 problems), 52-step mobile end-to-end workflow test, desktop A/B at 1366 (all roles) and 1920 (school, super) — only chart anti-aliasing differs. New `tests/unit/MobileLayerTest.php` guards that the phone layer stays phone-only.
- Backups: `_backup-2026-12-07/mobile-app/`.

---

## Application-wide phone layer (all roles, all modules) — 2026-12-07 (V5.8.000)

Phones only (≤600px). Desktop and tablet are unchanged: every new rule sits inside `@media (max-width:600px)` and the script does nothing unless that media query matches when the page loads. No routes, controllers, models, permissions or database changes.

- **New shared files**: `public/assets/css/mobile-app.css`, `public/assets/js/mobile-app.js`, `app/Views/partials/nav/tabbar.php`. Loaded by `layouts/admin.php`, `layouts/app.php`, `layouts/parent.php`.
- **Tables → cards** (script): a data table that does not fit becomes a stack of cards — label/value rows, first column as the title, row actions as a footer, bulk-select checkbox in the corner, fields beyond the first five behind "More details", long values with the label above. Sortable headers become a "Sort by" select. Div-built tables (`.tbl-hd` / `.tbl-row`, platform pages) get the same treatment. Tables a page already styles for phones, DataTables grids (kept as a controlled sideways scroll) and calendars are left alone; opt out with `m-keep`.
- **Filters**: GET filter forms with 3+ fields keep search visible and fold the rest behind "Filters (n)".
- **Forms**: 16px inputs everywhere (no iOS zoom), 44px fields, 20px checkboxes, selects never wider than the screen; long POST forms get a floating Save/Cancel bar.
- **Modals**: Bootstrap modals and the custom overlay families (`np-overlay`, `modal-bg`, `nmodal`, `ds-modal`, `ds-drawer`) open as bottom sheets with the page behind locked.
- **KPI tiles**: shared `.ds-kpi` rows and page grids that collapsed to one column become compact 2-up grids; text under 12px is lifted to 12px.
- **Navigation**: bottom tab bar for student (Home, Classes, Fees, Messages, Menu), teacher (Home, Classes, Attendance, Messages, Menu) and parent (Home, Child, Fees, Messages, Menu) — tabs come from each role's existing menu; admin roles keep the drawer. Parent drawer restyled as the glass panel.
- **Page fixes**: Messages (all roles) — on phones the conversation list is the page when no thread is open (it was unreachable); Semesters context switcher overflow; Parent Child 360 tabs/quick actions as scroll strips; Help Articles active tab (undefined `--primary`) visible; student dashboard stat values no longer truncated.
- **Verified**: 192 unique pages × 8 roles crawled at 390px and 360px — 0 pages scroll sideways, wide tables 28 → 1 (DataTables report, intentional), zoom-triggering inputs 97 → 2 pages, 0 JS errors, every role reaches the same pages as before. Desktop A/B (each page with the phone layer loaded vs blocked, animations off) at 1366px for all roles and 1920px for school/super — see report.
- Backups: `_backup-2026-12-07/mobile-app/`.

---

## Glass menus on phones + dark-mode switch — 2026-12-07

- **Menu drawer (☰, under 992px)** (`partials/nav/mobile.php`, `saas-nav.css`): floating frosted panel with rounded corners, blurred backdrop, smoother slide-in, sections fading in one after another, round section icons (active = blue), eased accordion. New **Dark mode switch** at the bottom of the drawer.
- **Top-bar dropdowns (≤600px)**: avatar, notifications and + menus are frosted cards with a soft spring-in; notifications open as a full-width sheet under the bar. Avatar menu's Dark mode item shows the same switch.
- **Dark mode** styles for all of the above. Respects reduced-motion settings. Desktop unchanged.

---

## Phone top bar + compact dashboard KPIs — 2026-12-07

Phones only (≤600px); desktop unchanged.

- **Top bar redesigned** (`partials/nav/topbar.php`, `assets/css/saas-nav.css`) for every school, staff, teacher, student, rental-affiliate and super-admin page: round menu button, logo and page title on the left; round search, + quick-create, notifications (badge) and avatar on the right. Calendar, Help Center and Dark mode moved into the avatar menu on phones. On dashboards the bar takes the header band's deep blue (title hidden, the greeting names the page); elsewhere it stays white. Dark mode covered. The parent portal has its own top bar (unchanged here).
- **School dashboard KPIs shorter**: Semester Performance cards put the icon beside the label and value, with a smaller "See more" tab (≈125px → 90px). Today's Attention tiles are 2-up with icon beside count and label (≈110px → 58px); full labels now fit.
- **Other dashboards' header stats** (`mobile-dash.css`) use the same icon-beside-text layout.
- Backups: `_backup-2026-12-07/mobile-topbar/`, `_backup-2026-12-07/dashboard-mobile/school_dashboard.v5-before-compact-kpi.php`.

---

## All dashboards: phone layout (teacher, student, parent, rental affiliate, super admin) — 2026-12-07

The school dashboard's phone design (below) now covers every role's dashboard. Phones only (≤600px); desktop views and EB Garamond unchanged.

- **Shared header** `app/Views/partials/mobile_hero.php` (new): school/platform pill, avatar, date, greeting, stat cards with ↗ links, a status banner (what needs attention, or "all caught up"), and quick-action tiles. Each dashboard passes its own stats/banner/actions. No `<h1>` inside, so the Guide button still attaches to the desktop heading.
- **Shared styles** `public/assets/css/mobile-dash.css` (new): gradient band, white cards, divider rows, title-case section headings, dark mode. `.md-light` keeps a page light in dark mode (student dashboard, which is light-only on desktop too).
- **Teacher**: stats (classes, students, attendance %), banner for today's classes, tiles Mark Attendance / My Students / My Classes / Profile; class rows fit 390px (was 712px wide).
- **Student**: 5 stats; banner = fees due → missing profile details → low attendance → all set; Recent Attendance becomes stacked rows; an empty weekly chart becomes a one-line note.
- **Parent**: 6 stats; banner = balance due → unread messages → all caught up; card headers right-align their links. `layouts/parent.php`: phone top bar shows brand icon + child avatar only (it overflowed to 572px).
- **Rental affiliate**: 6 stats (word values such as "None" use a smaller font), banner = attention items → outstanding → next session, 5 tiles.
- **Super admin**: 6 stats (MRR, ARR, plans, schools, affiliates, renewals); KPI tiles stacked 2-up; Recent Platform Activity and Recently Registered Schools become stacked rows; activity time never shows a negative "-5m ago" (prints "just now").
- **Verified** at 390px and 340px in light and dark, and at 1280px desktop: no horizontal overflow, no JS errors, desktop unchanged.
- Backups: `_backup-2026-12-07/mobile-all/`. No SQL.

---

## School dashboard mobile header + per-school timezone — 2026-12-07

- **Phone layout, lower sections (pass 4)**: lists (payments, pending fees, enrollments, birthdays, insights, activity) as divider rows with round icons, first five rows instead of inner scroll boxes; Collection Rate, Revenue Mix and Attendance Summary as a big figure plus one segmented bar and legend (donuts stay on desktop); trend charts as soft area charts; Top Classes sized to its rows; Plan Usage rows with progress rings; card links read like "View All ›". Touches `_attendance_summary.php` (phone-only block).
- **Phone layout, third pass**: blue gradient header band with white greeting, school pill, glass semester picker, a status banner ("3 things need you today" / "You're all caught up") and white quick-action tiles; title-case section headings; attention tiles with ↗; Semester KPIs as notched "See more" cards with the first one featured in deep blue. Adds phone-only markup in `admin/dashboard/_kpis.php` and `_attention.php` (hidden on desktop).
- **Mobile glass layout (≤600px), second pass**: the whole dashboard, not just the header. Frosted translucent cards over a soft light-blue wash, tighter side gutters (the layout's forced 14px phone padding is overridden for this page only), Today's Attention as 3-up mini tiles, Semester KPIs as compact 2-up cards with the first one tinted, quick actions as glass tiles with icon discs, schedule rows rebuilt for phones, plan usage 2-up, and shorter charts on phones. EB Garamond unchanged; dark mode covered.
- **Mobile hero (≤600px) redesigned** in `app/Views/admin/school_dashboard.php`: date eyebrow, compact greeting, icon-only Guide button in the card corner, school name truncated beside an "Active" chip, quick actions as a 4-up icon-tile grid (3-up ≤360px) instead of a clipped sideways scroller. Desktop is visually unchanged; the Guide button is now rendered server-side (`help_button(help_page_key())`) in the same spot the help script used to inject it.
- **Per-school timezone applied**: `BaseController::applyTenantTimezone()` switches PHP (and therefore the MySQL session offset) to `nato_tenants.timezone` on every signed-in request. Previously the column was stored but ignored and everything ran on America/New_York. The login request itself still uses the app default.
- **Data**: `database_migration/81_tenant_timezone_central.sql` sets Natyanjali (Frisco, TX) and its affiliates to America/Chicago. Run it on prod.
- Backups: `_backup-2026-12-07/dashboard-mobile/`.

---

## App re-theme: light blue · black · gray, EB Garamond — 2026-11-23

Same brand change as natopera.com (2026-11-12), now across the application. Layout, behaviour and markup are unchanged; only colours and the typeface.

- **Tokens** (`theme.css` / `dark-theme.css` / `saas-nav.css`): accent `#0ea5e9` (light blue), accent text `#0369a1`, tints `#e0f2fe`, text `#111111`, neutral gray surfaces/borders. New `--accent-grad` = black (`#111111 → #2b2f36`) drives primary buttons and selected states; in dark mode it swaps to deep blue so buttons stay visible. New `--font` token; `body { font-family: var(--font) }`.
- **Sweep** (`_backup-2026-11-23-theme/apply-theme.php`, idempotent) over 250+ files: views, project CSS/JS, email/notification PHP and models. Purple text → deep blue; solid purple buttons and purple→purple gradients → black; violet/indigo → blue scale; pink → slate; teal → deep blue; navy/lavender grays → true grays; 8-digit hex and rgba() handled; long-tail purple hues re-hued by lightness. Semantic green/amber/red untouched.
- **Font:** Plus Jakarta Sans → EB Garamond everywhere (140 views, nav, components, parent layout); admin/app layouts now load it from Google Fonts; login pages drop Playfair/Inter; print pages load it too. Certificates keep their own serif.
- **Emails:** black header/buttons, deep-blue links, light-blue panel accent (`EmailTemplate`), reminder buttons black.
- **Not changed:** logo files (already blue/black); colours saved in the database (`nato_event_calendar.color`, `nato_student_achievements.badge_color`, `nato_product_units.color`) keep their stored values — new defaults are blue.
- **Verified:** 35/35 browser checks on an isolated server — 6 public/auth pages, 14 admin pages at desktop and 9 at phone width, 3 pages in dark mode — each for HTTP 200, EB Garamond loaded, no horizontal overflow, no JS errors, and a runtime scan for any purple still rendered; static scan of every file reports 0 purple-hue colours.
- **Rollback:** originals of every changed file are in `_backup-2026-11-23-theme/` (same relative paths). Upload list: `THEME-2026-11-23-UPLOAD-LIST.txt`. No SQL.

### Same day — bigger type, KPI colour variety

- **Font size +2px everywhere** (`_backup-2026-11-23-theme/apply-font-size.php`): 5,940 px sizes and 162 rem sizes (`calc(Xrem + 2px)`) across views, project CSS and JS; Bootstrap base for legacy pages 14→16px (`body`, `.btn`, `.form-control`, `.form-select`), `small` 12→14px; body weight 500 so Garamond body text does not read thin. Nav rail widened 84→96px with two-line labels. Overflows this caused were fixed: calendar KPI strip (`minmax(0,1fr)` + wrapping labels), students table (cell padding 20→14px), student profile grid (`minmax(0,1fr)`, enrollment rows wrap).
- **KPI tiles no longer share one colour.** Blue-led categorical palette: sky `#0284c7`, royal `#2563eb` (the old purple slot), cyan `#0891b2` (old teal), slate `#475569` (old pink), plus semantic green/amber/red. Applied to the dashboard (`.t-*`, `.sd-kpi-*`), the shared `.ds-kpi-ic.*` classes and tokens (`--ic-*`, new `--color-royal`, `--color-cyan`), with dark-mode variants. The former teal/indigo colours elsewhere in the app were restored from the originals to cyan/royal, so pages keep their category distinctions.
- **Verified:** 35/35 browser checks again (fonts, overflow, purple scan, JS errors, dark mode) plus a clipped-element scan of 18 admin pages at 1440 / 1280 / 390 px.

## School registration email workflow — 2026-11-04

Every step of a public school registration now emails the right person, once.

| Step | Trigger | Recipient | Subject |
|---|---|---|---|
| Verify email | Send OTP | school email | NATOPERA School Registration - Email Verification OTP |
| Submitted | `registration.submitted` | school email (verified) | NATOPERA – School Registration Submitted Successfully |
| Review alert | `registration.submitted` | `REG_REVIEW_NOTIFY_EMAIL` (support@natopera.com) | New School Registration Received – {school} |
| Approved | `registration.approved` (**new listener**) | school contact email | NATOPERA – School Registration Approved – {school} |
| Rejected | `registration.rejected` (**new listener**) | school contact email | NATOPERA – School Registration Status – {school} |
| Provisioned | `school.provisioned` → InvitationService | `admin_email` | Welcome to NATOPERA – Activate your {school} account |

- **One composer:** the existing `RegistrationNotificationService` now builds every registration email from the approved texts, as HTML through `EmailTemplate` plus a plain-text part, with the NATOPERA brand.
  - Applicant text has angle brackets removed before escaping, because `EmailService` decodes entities.
  - This also fixes a real injection path: a `<script>` in a school name was revived inside the email preheader.
  - URLs are http(s) only.
- **Welcome email** follows the new template: account details (school, admin name, login email, school login URL), Step 1 activate (button + plain link, 72 h, single use), Step 2 sign in, Step 3 eight setup steps, user guide, support. It never contains a password. The old double-wrapped layout is fixed.
- **User guide:** there is no standalone public guide URL; the Help Center is an in-app drawer. The email points to the Help Center articles "Welcome to NATOPERA", "Your First Sign-In" and "School Setup". Set `REG_USER_GUIDE_URL` once a public guide exists and the email links it instead.
- **OTP:** the expiry default is now 10 minutes (`REG_OTP_TTL_SECONDS`, still clamped 60–900). The greeting uses the contact name from the form (`contact_name`, greeting only). Hash-only storage, cooldown, attempt limits and invalidate-on-resend are unchanged.
- **Duplicates, reliability and security:**
  - New `nato_registration_email_log`: a UNIQUE dedupe key per email, plus status (sent / failed / skipped), attempts and last error. Never bodies, codes or links.
  - A replayed event sends nothing. The same decision (approve or reject again after reopen) is not re-sent; a changed decision is.
  - Approve and Reject are conditional updates in a transaction (only a still-pending request can be decided), and their events fire after commit.
  - Provisioning takes a row lock (`SELECT … FOR UPDATE`) and re-checks status inside its transaction; `provisioned_tenant_id` is now UNIQUE.
  - Email failures never roll back approval or provisioning.
  - **Super Admin review page:** a new **Emails** card shows each email's status with **Retry** (`POST admin/school-registrations/email-retry/{logId}`, same dedupe key). Activation emails use the existing **Resend invite**, which issues a fresh link.
- **Schema:** standalone `database_migration/79_registration_email_log.sql` (phpMyAdmin; no spark migrate, no migration file). Idempotent.
- **Tests:**
  - 84/84 CLI checks in a rolled-back transaction: OTP send / invalid / expired / resend / verify, all six emails' recipients and content, duplicate events, double approve and provision, Brevo off, Brevo 500 + retry, contact ≠ admin, no placeholders left, no OTP or token in logs.
  - 4 simultaneous provision processes on a throwaway DB copy → exactly 1 school, 1 invitation, 1 welcome email.
  - 17/17 browser checks of the full public flow through activation and first sign-in, on the throwaway copy.
- Files:
  - NEW `app/Models/RegistrationEmailLogModel.php`, `database_migration/79_registration_email_log.sql`.
  - Modified `app/Services/RegistrationNotificationService.php`, `RegistrationOtpService.php`, `RegistrationReviewService.php`, `SchoolProvisioningService.php`, `InvitationService.php`, `app/Config/Events.php`, `app/Config/Registration.php`, `app/Config/Routes.php`, `app/Controllers/SchoolRegistration.php`, `app/Controllers/Admin/SchoolRegistrations.php`, `app/Views/auth/school_register.php` (JS only), `app/Views/admin/school_registrations/view.php`.

## Affiliate billing: missed months are generated automatically — 2026-11-01

**Root cause.** Recurring affiliate invoices were only created two ways:
- the **Generate Invoice** button, for one chosen month;
- `php spark affiliate-billing:generate`, which billed only the **current calendar month**. It was documented as a once-a-month cron on the 1st and, per the production checklist, was never scheduled.

A month in which the cron did not run was therefore never billed. A later run only looked at its own month, so October was lost once November started. The eligibility rules themselves were correct: affiliate #4's window, from the priority semester Sept26_Nov26, passes Sep, Oct and Nov and correctly refuses Aug and Dec.

**Fix**
- New `App\Services\AffiliateBillingGenerator`, the single place a recurring invoice is created. The button, the cron and the new safety net all use it. It replaces two copies of the insert code (controller `createInvoice()` and the command).
  - `missingMonths()` returns every month inside the billing window up to today that passes the existing gate (active, auto-generate on, not custom, in window, quarterly = quarter-start months) and has no recurring invoice.
  - Catch-up never starts before the month the billing setting was created: months from before billing was configured are not back-billed. It never looks more than 12 months back (`--lookback`) and never bills future months.
  - A setting with no window keeps the old behaviour: current month only.
  - `generate()` runs the duplicate check and the insert in a transaction holding a row lock on the billing setting, so the cron and a button click cannot race. The existing unique key `uq_recurring_period` is the backstop; a duplicate-key error (1062, thrown or returned with DBDebug off) is reported as "already invoiced", not as a failure.
  - Amount maths (`AffiliateBillingCalculator`), invoice numbering (`ABI-YYYYMM-AAAA`), due-date rule and snapshot columns are unchanged. The notification and audit happen after commit.
- `affiliate-billing:generate` now catches up by default. `--year --month` still bills one month, and `--dry-run` lists what it would create. One affiliate or month failing is logged and retried on the next run; the others continue.
- **Affiliate Billing page:** a banner lists months that should be invoiced but aren't, with **Generate missing invoices** (`POST admin/affiliate-billing/generate-missing`). Same rules; existing invoices are never touched.
- Docs: the cron is now **daily** (`30 2 * * *`) in DEPLOYMENT.md, PRODUCTION-DEPLOYMENT.md, PRODUCTION-CHECKLIST.md and README.md.
- No schema change: the unique key already exists.
- Tests:
  - 33 scenario checks in a rolled-back transaction, covering Sep skip, Oct/Nov creation, repeat runs, manual twice, DB backstop, window end, inactive / auto-off / custom / expired / quarterly / lookback / legacy, multiple affiliates, failure isolation and retry, archived affiliate, and the paid September invoice byte-identical;
  - a browser test of the banner, button and duplicate refusal (test rows removed).

## Celebrations: paper blast in front of the popup, bigger and slower — 2026-10-30

- The confetti canvas now sits above the celebration card (`z-index` 12600 vs the card host's 12500). It still ignores clicks, so Continue / Got it / × work through it.
- **Bigger:**
  - paper pieces about 1.6× larger, streamers 26–40 px, stars and emoji larger;
  - about 1.6× more pieces;
  - every paper / clap / thumbs / stars blast also fires two side cannons from the lower screen edges.
- **Slower:** air drag on both axes plus a capped fall speed, so paper flutters down instead of dropping. A burst lasts about 3.5 s and the full-screen "Payment Successful" about 6 s, with a 0.9 s fade at the end.
- Turn off confetti and prefers-reduced-motion still disable it. Low-end devices still get fewer pieces.
- Files: `public/assets/js/celebrate.js`, `public/assets/css/celebrate.css`. The browser cache refreshes automatically (`?v=filemtime`).

## Event Overview: Students & Costumes list with reminders and actions — 2026-10-28

- The event Overview has a new **Students & Costumes** card under Event readiness. It has one row per student and costume:
  - costume/resource and type, Buy/Rent;
  - amount with a Paid? badge;
  - return status with the due date;
  - event fee with a paid badge (only when the budget is split).
- Chips above the table show how many students owe and how much, costumes paid of total, event fees paid of total, and rentals not returned.
- **Send reminder (N):** opens the shared Send Payment Reminders dialog (`partials/remind_dialog`), limited to THIS event. Each student's message lists only this event's unpaid costume invoices and event-fee shares.
  - Sent through the shared PaymentReminderService: email to the parent plus an in-app notification, logged as "the event …".
  - New route: `POST admin/school-events/remind-event/{id}`. The recipient set is re-read on the server.
  - The Performers tab's **Remind participants** button now opens the same event-scoped dialog. The old button reminded students of ALL their school dues.
- **Row actions** (icon buttons with tooltips and a legend):
  - 🔔 Remind this student: opens the dialog with only them ticked;
  - $ Collect costume payment: opens the costume invoice to record a payment;
  - ⚖ Collect event fee: opens the fee invoice;
  - ↩ Return: records a rental return from a drawer, using the same endpoint and rules as Product Rentals → Outstanding, then comes back to the event.
- `ProductRentals::returnItem` returns to the event page when the request comes from an event the item was issued for.
- Verified in the browser: single-student remind, send, return, collect link, no-dues event, 1440/390 layouts. All test notifications, audit rows and the temp rental were removed.
- Files: `app/Services/EventReportService.php`, `app/Controllers/Admin/SchoolEvents.php`, `app/Controllers/Admin/ProductRentals.php`, `app/Config/Routes.php`, `app/Views/admin/school_events/view.php`. No schema change.

## Event Report is now per event (simple, one page) — 2026-10-28

Replaces the multi-event Event Report from the two entries below. Users found the all-events list with tabs and filters confusing.

- **Where:**
  - a **Report** button on every event card in Events → All Events;
  - **Event Report** on the event page, plus Download Excel/PDF in its ⋯ menu.
- The menu link and the multi-event page are gone. The old URLs `admin/school-events/report` and `admin/reports/events` redirect to the events list.
- **Page** (`admin/school-events/report/{id}`): one event, everything stacked on one page, no tabs or filters.
  - Event details.
  - Summary tiles: students, costumes (buy/rent), costume payments, rentals not returned, event fees (only when costs are split), team, checklist, budget.
  - **Students & Costumes:** each student with their costume/resource, type, Buy / Rent, qty, amount, Paid?, Return By, Return Status (Returned date / Not returned yet / Overdue / Lost / Damaged), and Event Fee + Paid? when the budget is split.
  - Team & Organisers, Checklist, and Budget (who pays, paid/collected, balance, totals).
- **Downloads:**
  - Excel, with sheets Event, Students & Costumes, Team & Organisers, Checklist and Budget;
  - PDF / Print, landscape.
- Files:
  - NEW `app/Views/admin/school_events/report.php` and `report_print.php`.
  - REWRITTEN `app/Services/EventReportService.php` and `app/Controllers/Admin/EventReport.php`.
  - Modified `app/Config/Routes.php`, `app/Helpers/saasnav_helper.php`, `app/Filters/FeatureGate.php`, `app/Views/admin/school_events/index.php` and `view.php`.
  - REMOVED `app/Views/admin/reports/events.php` and `events_print.php`.

## Event Report → Events menu + Consolidated list with student payments — 2026-10-28 (superseded)

- The report moved from Reports to **Events → Event Report** at `admin/school-events/report`. Export: `admin/school-events/report/export/{xlsx|csv|pdf|print}`. The old `admin/reports/events` URL redirects.
- New default **Consolidated** section, like the School Consolidated Report: one row per student per event, in this column order:
  - Event, Date;
  - Performer, Student ID, Performer Status;
  - Budget Split? (Split / School pays / No budget);
  - Student Share, Paid, Due, Payment Status (Paid / Partially paid / Unpaid / Overdue / No charge), Invoice #;
  - Verification (proof awaiting approval);
  - Resources, Resources Amount, Resources Paid?;
  - then Type, Event Status, Time, Venue, Student/Guest, Performance, Team, Checklist, Budget Items.
- Money comes from the student's live split-expense invoices (`nato_event_budget_allocations` → `nato_orders`), the same ones the Budget tab reads. Cancelled and refunded invoices are ignored.
- A student charged for an event but no longer in its lineup still gets a row ("Not in lineup"). An event with no performers gets one row of event details.
- New filters:
  - **Budget:** has split expenses / school pays only / no budget items;
  - **Student payment:** paid / partially paid / not paid (unpaid + overdue) / no charge.
- New KPIs: Students paid, Students not paid, Split to students. Excel adds a Consolidated sheet plus payment lines on the Summary sheet; the PDF summary shows paid / not paid.
- Verified:
  - in a rolled-back transaction: Paid, Partially paid ($10 of $28.57), Overdue, every filter, and tenant isolation;
  - in the browser at 1440 and 390, with downloads.
- Files: `app/Services/EventReportService.php`, `app/Controllers/Admin/EventReport.php`, `app/Views/admin/reports/events.php`, `events_print.php`, `app/Config/Routes.php`, `app/Helpers/saasnav_helper.php`, `app/Views/admin/school_events/view.php`, `index.php`. No schema change.

## Event page redesign + new Event Report with downloads — 2026-10-28

- **Event page** (`admin/school-events/view/{id}`):
  - New header: type, status and countdown ("In 13 days" / "Today" / "3 days ago"); date, time and venue; Edit details; Event Report.
  - A **⋯ menu** holds Download Excel/PDF, Mark as cancelled and Delete event, so Delete is no longer a one-click button next to Edit.
  - The status dropdown is now a **step-by-step status bar**: Planning → Open → Closed → Completed. Click a step to move to it. A cancelled event shows a banner with "Reopen as Planning".
  - The section nav has pill tabs with counts and a readiness dot (green done, amber needs attention, grey to do); Checklist shows done/total; the Budget icon is now $ (was rupee).
  - **Overview** is now "Event readiness":
    - a % ring and one row per step (Performers, Team, Checklist, Budget, Resources), each with a status and a button that opens the right tab or drawer, plus a highlighted **next action**;
    - previews of Event details, Lineup, Open tasks (overdue in red), Budget (estimated/actual/over-under) and Team.
  - Unchanged: Quick Actions, all tab bodies, drawers, forms, JS and tour anchors.
- **Event Report** (`admin/reports/events`, new, under Reports and an "Event Report" button on the Events list):
  - Filters: Event(s) multi-select, Status, Type, From/To date.
  - 8 summary tiles; tabs for Events, Performers, Team, Checklist, Budget and Resources, each with search.
  - **Downloads:**
    - Excel workbook with a Summary sheet plus one sheet per section, with autofilter;
    - CSV;
    - PDF/Print (landscape);
    - per-section Excel/CSV/PDF.
  - Tenant-bound: another school's event id shows nothing. Gated by the Events feature.
- `XlsxWriter` gained `buildWorkbook()` for multi-sheet files. `build()` is unchanged for existing callers; the Consolidated Report export was re-checked.
- Files: NEW `app/Services/EventReportService.php`, `app/Controllers/Admin/EventReport.php`, `app/Views/admin/reports/events.php`, `app/Views/admin/reports/events_print.php`. Modified `app/Libraries/XlsxWriter.php`, `app/Config/Routes.php`, `app/Filters/FeatureGate.php`, `app/Helpers/saasnav_helper.php`, `app/Views/admin/school_events/view.php`, `index.php`, `form.php`. No schema change.

## Event page: Quick Actions at the top; performers default to Confirmed — 2026-10-28

- Quick Actions moved from the bottom of Overview to a tile row under the event header, shown on every tab. Each tile shows a live count (in lineup, on the team, checklist done, $ estimated, assigned), the current tab's tile is highlighted, and the tiles reflow to 3 or 2 columns on smaller screens. Tour markers are kept. File: `app/Views/admin/school_events/view.php`.
- New performers default to **Confirmed** instead of Pending: the Add Performer drawer pre-selects it, and the server default covers Student 360° Register Event, which sends no status. The status is checked against confirmed/pending, and Pending is still selectable. File: `app/Controllers/Admin/SchoolEvents.php`.
- Help text updated to match, in the seeder plus scripts 78 and LIVE.

## School Consolidated Report: multi-select Location and Semester, new column order — 2026-10-27

- Location and Semester are multi-selects, using the same component as Class. The semester list shows ACTIVE semesters only, narrowed to the chosen locations, and classes follow the chosen locations and semesters. Every id is still re-checked against the school.
- New URL and export params `location_ids`, `semester_ids` (CSV). Old `location_id` / `semester_id` links still work. The export header lists the chosen Location(s) and Semester(s).
- Column order: #, Student ID, Full Name, Location, Semester, Start Date, End Date, Class, Teacher, Login ID, First Name, Last Name, then the rest unchanged.
- Class schedule columns after Class: Class Start Date, Class End Date, Class Start Time, Class End Time, from `nato_classes`. Times are in US format and sort chronologically. In the one-row-per-student view: earliest start date, latest end date, and the list of times. The semester dates are relabelled "Semester Start Date" and "Semester End Date".
- Column picker: "Click to hide columns" replaces the DataTables "Columns" list, which the table card clipped so the lower columns could not be reached. It is a floating, scrollable panel with a checkbox for every column grouped by section, plus find-a-column, Show all, Hide all and Done. It shows how many columns are hidden, and hidden columns are remembered across Apply and refresh in this browser. Exports follow the picker.
- Files: `app/Services/ConsolidatedReportService.php`, `app/Controllers/Admin/ConsolidatedReport.php`, `app/Views/admin/reports/consolidated.php`. No schema change.

## Celebrations: a closed message stays closed — 2026-10-27

- Opening a notification no longer replays a celebration you already saw and closed for the same moment. The match needs the same kind, written within ±5 minutes, naming the same student, amount or invoice: `CelebrationService::alreadyCelebrated()` and `identityTokens()`. A different student or payment still celebrates on click, once.
- The real-time alert toast is skipped when the same moment was already shown as a celebration (`Celebrations::alerts`). The notification stays unread in the bell.
- Celebration cards wait while a guided tour is open, and onboarding waits until the celebration queue is empty (`NatoCelebrate.isBusy()`). A card can no longer get stuck under a tour overlay.
- Dev QA: test fixtures no longer pop up on real staff accounts of the shared dev database.

## Interactive Guided Tours — 2026-10-27

Details and root cause: `HELP-CENTER-GUIDES.md` §9. Not deployed.

- New tour engine `public/assets/js/tours.js`: spotlight on the real control, popup beside it, auto-scroll and reposition, keyboard, reduced motion, missing-target handling. It replaces the old inline first-login tour.
- "? Guide" pill beside page titles opens Start or Resume guided tour, Restart tour and View written instructions.
- Tours: Student Management (list → 360°), Class Management (list → class page), Events (list → event page), the student, class and event forms, and Attendance. Cross-page steps confirm, save their progress, and resume only on the destination page.
- Onboarding runs on dashboards only and waits for celebration alerts. Skip hides it for this session only; Never show again affects onboarding only.
- Fixed: "Remember me" on student login threw "Undefined variable $student" (Auth.php).

## Contextual Help Guides v2 + Event Audio/Video Resources — 2026-10-27

Full report, guide inventory, security notes and video-recording steps: `HELP-CENTER-GUIDES.md`. Not deployed.

- **Help:** 38 verified guides for Classes, Students, Attendance, Events and School Resources (13 rewritten, 25 new, 5 inaccurate ones archived with revision snapshots). Content source: `app/Database/Seeds/HelpGuidesV2Seeder.php`; production applies the generated `database_migration/78_help_guides_v2.sql`.
- **Help:** guides gain "Before you start" (prerequisites plus "Who can do this") and an optional tutorial video (YouTube nocookie, Vimeo dnt, or local .mp4/.webm; anything else refused). SQL 76.
- **Help:** help icon added on class and student create/edit/view pages; event form uses separate create and edit keys; page help lists up to 10 related guides; search matches every word in any order; staff are a help role (previously shown student guides).
- **Resources:** a resource type of Costume, Material, Audio or Video, stored in the existing unused `nato_products.type` (enum extended, SQL 77, no rows rewritten). Audio and video are digital: no stock, rental or return, a matching file is required, and files are stored privately and streamed through `admin/products/media/{id}` (school-scoped, Range support). Free media is shared without a $0 invoice; priced media uses the normal purchase invoice.
- **Events:** the Costumes tab is now **Resources**, with type filters, a grouped picker, "+ Add New" per type, inline audio/video preview and a type column. Costume and material behaviour is unchanged.
- **Fixed:** "Both (Sell & Rent)" resources could not be created and were silently saved as Purchase on edit.

## School Consolidated Report — 2026-10-27

New report at **Reports → School Consolidated Report** (`admin/reports/consolidated`, Reports feature flag). Read-only; no schema change.

- Filters: Status (enrollment or student status), Location, Semester/Batch (depends on location), Class Name (multi-select, depends on location + semester), View Mode (one row per student / one row per enrollment). Apply, Reset, Export; filters kept in the URL.
- 46 columns across student, parent, academic, financial and attendance groups; server-side search, sort, paging, page size, column visibility, frozen ID/name columns.
- Summary tiles (students, enrollments, payable, paid, outstanding, awaiting verification, avg attendance) computed from the same filtered dataset.
- Exports respect filters, search, sort and visible columns, and include all matching rows: Copy, Excel (.xlsx, new dependency-free `App\Libraries\XlsxWriter`), CSV (UTF-8 BOM, formula-injection safe), PDF and Print (print-optimised page, browser Save as PDF). Current-page Excel/CSV also available.
- Finance: payable/paid/balance from live invoices (cancelled and refunded excluded); submitted-but-unverified payments shown separately, never as paid; aggregates pre-grouped so payments/attendance never duplicate rows.
- New files: `app/Services/ConsolidatedReportService.php`, `app/Controllers/Admin/ConsolidatedReport.php`, `app/Libraries/XlsxWriter.php`, `app/Views/admin/reports/consolidated.php`, `app/Views/admin/reports/consolidated_print.php`. Modified: `app/Config/Routes.php`, `app/Filters/FeatureGate.php`, `app/Helpers/saasnav_helper.php`.

## v1.2.0 — Smart Celebrations, Real-Time Action Alerts & Full-Screen Confetti — 2026-10-23

One unified celebration system across all portals (admin / teacher / student / parent / rental affiliate).
Design, trigger matrix, assumptions and the new-file manifest: `CELEBRATIONS.md`. Schema: `database_migration/74_celebrations.sql`.

### Added
- **Celebration manager** (`assets/js/celebrate.js` + `celebrate.css`, `window.NatoCelebrate`, aliases
  `CelebrationManager.show(type, data)` / `showCelebration(type, message, options)`): three levels — `full` (full-screen
  paper-confetti blast + centred success panel with drawn checkmark, amount, invoice/method/reference; reserved for a
  *confirmed successful payment*; no dark backdrop, page stays interactive), `burst` (themed 1–2 s pop + non-blocking banner:
  👏 registration, ⭐ enrollment, 🎉 payments, 👍🎉 events, compact for milestones) and `toast` (no particles). Vanilla JS,
  one canvas, reduced-motion aware, aria-live announcements, per-browser "Turn off confetti", held while the user is typing,
  bottom-sheet on phones, sized to the visual viewport.
- **`CelebrationService`** — the only writer of the new `nato_celebrations` queue; one domain method per business event,
  called strictly after the operation succeeds. Payment states stay distinct: submission → toast, verification → full,
  confirmed online success → full.
- **Real-time action alerts** — new unread `nato_notifications` rows surface as clickable toasts while a tab is visible;
  the bell badge is kept fresh. Reuses `Notifier`, the notification center and `notify/open` unchanged.
- **Endpoints** `GET celebrate/pending`, `POST celebrate/ack` (any signed-in principal; rows scoped per principal).
- Triggers: online fee payment (payer full-screen, family burst, finance "Payment verified successfully." burst), manual
  payment submitted (restrained burst, "Awaiting verification") / approved (payer full-screen, approver burst with balance),
  staff-recorded payment, invoice settled (finance), enrollment/transfer (⭐, class/semester/school, class-details link),
  new student registration received (school-side 👏, Pending approval, Review registration), registration approved
  (+ new in-app alert, student welcome on first sign-in), self-registration submitted (public one-shot), event created,
  event lineup (👍🎉), achievements, paid/free subscription activation, affiliate/rental payment approvals, onboarding
  checklist complete, bulk import finished (verified count).
- `notify_category()` (notify_helper): derived `success / info / warning / action_required` for alerts — no schema change.
- **Action feedback toasts** (2026-10-25): every authenticated page's `success/error/warning/info` flash is also shown as an
  auto-hiding "Success!/Error!" toast (inline banners unchanged; a success toast is skipped when a celebration already carries
  the feedback). `NatoCelebrate.flash(type, text)` for pages.
- **Click a notification → celebrate once** (2026-10-25): opening a registration / enrollment / approved-payment / event /
  achievement notification plays 👏 / ⭐ / 🎉 / 👍🎉 on the landing page, deduplicated per notification; pending, rejected,
  reminder and informational notifications never celebrate (`CelebrationService::celebrateOnOpen()`).
- Event lineup celebrations now also fire from the class view (`Classes::assignEvent`) and the calendar
  (`Calendar::assignEventFromCalendar`), not only from the event page.
- **Fixed:** background AJAX requests (help-tour status, bell count, celebration poll) could age away a page's flash message
  when they landed between an action's redirect and its landing page; `BaseController` now keeps flashdata across AJAX
  requests that carry the session cookie.

### Duplicate prevention
- UNIQUE `dedupe_key` + `INSERT … ON DUPLICATE KEY UPDATE`; deterministic keys per business id and principal;
  acknowledgement on display; poll path claims never-shown rows with `SELECT … FOR UPDATE` (exactly-once across
  tabs); same-invoice items coalesce into one card.

### Fixed (readiness audit + release gate)
- `Admin\Students::toggle` referenced an undefined `$this->userId` after approving a pending registration → notice → 500
  (the approval email had already been sent). Now reads the session. Found by the browser audit, see `CELEBRATIONS-READINESS.md`.
- Replayed approvals (`RentalBilling::reviewSubmission`, `AffiliateBilling::reviewPayment`): applying the SAME decision
  twice is now a no-op (no second review write, recompute, notification, audit row or celebration). A different decision
  still goes through. Regression-tested over HTTP and at model level, see `CELEBRATIONS-RELEASE-GATE.md`.
- `CelebrationService::queue()` uses a plain INSERT and treats only MySQL error 1062 as the duplicate no-op, so the
  outcome no longer depends on the driver's found-rows flag and every other DB error is logged.

### Unchanged
- Gateways, approval rules, invoice maths, subscription logic, `nato_notifications` schema and every existing notification.

## v1.1.1 — Email OTP for public school registration — 2026-09-24

An applicant must now prove their email address with a one-time code before `/register-school` accepts a request.
Verification alone activates nothing — the request still goes to the Super Admin queue as *Pending Review*.
Deployment steps: `DEPLOYMENT-EMAIL-OTP.md`.

### Added
- **Email OTP:** 6 digits (CSPRNG), valid 5 min, 5 attempts, 60 s resend cooldown, new code invalidates the previous one,
  single-use. Only an HMAC of the code is stored (keyed by the per-session attempt token, so a DB leak alone cannot reveal it).
  Bound to browser session + address. Rate-limited per IP and per address. `POST /register-school/otp/{send,verify}`.
- **Database:** `nato_registration_email_otps` (one new table; applied via the controlled method).
- **Review alert:** the existing `registration.submitted` event now emails **support@natopera.com** (`REG_REVIEW_NOTIFY_EMAIL`).
  Applicant-supplied text is sanitised (EmailService `html_entity_decode()`s bodies, so angle brackets are stripped before escaping).
- `DuplicateDetectionService::emailInUse()` — an address already used by any registration request (any status), login or school
  is refused at Send OTP and again at submit.
- Existing `email_verified_at` column is now populated; the review center already showed it as a *Verified* badge.

### Fixed
- `/register-school` could not be submitted: the `<form>` tag never closed its `action` quote, so the CSRF field ended up
  inside the attribute (POST → 400). Same defect fixed on `/activate/{token}`, which blocked the applicant from setting a password.

### Known
- The same broken `<form … action="<?= base_url(...) ?>` + `<?= csrf_field() ?>"` pattern exists in other views
  (leaves, documentation, product inventory, product rentals, import). Not changed in this release.

---

## v1.1.0-rc1 — School Onboarding Pipeline — 2026-07-19

Public school signup → super-admin review → provisioning → admin activation →
setup checklist. **Ships disabled** (`REG_PUBLIC_ENABLED=false` → `/register-school` 404s).

### Added
- **Database (V1.1-003/003A):** `nato_school_registration_requests`, `nato_security_events`, `nato_school_admin_invitations`. Applied via the controlled method (backup → dry-run → apply → migration row) because `spark migrate` remains unsafe on this database (TECH-DEBT D1). Collation pinned `utf8mb4_unicode_ci` to match `nato_users`/`nato_tenants`.
- **Public registration (V1.1-004):** `/register-school` creating a *request only* — no tenant. Layered `botprotection` filter (honeypot → rate limit → CAPTCHA → duplicates → disposable email → country), all logic in services/filters, all thresholds in `.env`. Cloudflare Turnstile or reCAPTCHA v3, switchable.
- **Review center (V1.1-005):** `admin/school-registrations` — search/filter/sort/paginate, detail with metadata, duplicate warnings, reviewer notes, timeline; approve / reject / request-info / archive / reopen. Super-admin only.
- **Provisioning (V1.1-006):** explicit *Provision School* button (separate from Approve). Single transaction reusing `TenantModel::createSchool()` and `SubscriptionModel::assignPlan()` unmodified. Rollback verified by fault injection — no partial tenant possible.
- **Activation (V1.1-007):** one-time SHA-256-hashed invitation tokens (72 h, single-use, `hash_equals`), branded welcome email, public `/activate/{token}` password setup, super-admin resend. Hooked via the `school.provisioned` event so provisioning code is untouched.
- **Setup dashboard (V1.1-008):** `admin/school-setup` — 12-item checklist computed live (never stored), linking into existing module pages; first-login redirect, dismissible dashboard banner, school status panel.

### Notes
- No new CRUD: the checklist links to existing modules; no wizard, no duplicate forms.
- **v1.0 schema is byte-identical** before and after the programme (hash `d0e4ba64a1efd1ac`).
- `TenantModel::createSchool()`, `SubscriptionModel::assignPlan()`, `Admin\Schools`, `Auth`, `PlanLimitService`, `AdminAuth` all unmodified.

---

## v1.0.0 — Official Release / Repository Freeze (E019) — 2026-07-17

**Version 1.0.0 frozen and ready for tag `v1.0.0`.**

### Release-blocking fix
- **Removed QA authentication backdoors** in `app/Controllers/Auth.php` — the `qa_backdoor_*` magic-password strings allowed logging in as any role (admin/school/affiliate/teacher/parent/student) without a real password. A total auth bypass; now removed. Verified: backdoor rejected, real login intact.

### Repository freeze cleanup
- Removed debug scripts (`get_emails.php`, `get_session_debug.php`), stray curl cookie jars (`cookie.txt`, `cookie3.txt`), `error_out.html`, and all `.DS_Store` files.
- Excluded the legacy CI3 application (`admin/`, `auth/`, `employee/`, `code/`, `config/`, `cron/`, root `assets/`, `old code/`, `build/`, `cgi-bin/`) from the release tag via `.gitignore` (preserved on disk; `database_migration/` intentionally kept).

### Version metadata
- `composer.json`: name → `natopera/natopera`, description updated, `version: 1.0.0`, license → `proprietary` (was inherited `MIT`).
- Added `VERSION` (1.0.0); README updated RC1 → Version 1.0.0.

### Verified
- All 16 release artifacts present; all doc cross-references resolve.
- Full `app/` lint clean; 507 routes resolve; autoload OK.

---

## E018 — Production Hardening & Operational Readiness — 2026-07-17

Security hardening (root-cause fixes only) + operational docs. No features, no logic changes.

### Security fixes
- **Stored XSS** in the shared messaging inbox: message bodies inlined into `onclick` via `addslashes()` (HTML-attribute breakout) → replaced with `esc(..., 'js')` in `app/Views/communication/inbox.php` (fixes all 4 portals).
- **Password-reset token** now stored SHA-256-hashed at rest (`NatoUserModel::createPasswordReset`/`getValidResetToken`) — was plaintext; mirrors the remember-me pattern.
- **Reset token no longer logged in production** (`Auth::forgotPasswordProcess`) — dev-only debug log.
- **Uploads hardened**: added `public/uploads/.htaccess` disabling script execution across the whole uploads tree (defense-in-depth against uploaded-`.php` RCE).

### Reviews (no change needed)
- Tenant isolation, SQLi (bound params), file-download authz, rate limiting, remember-me tokens: all confirmed strong.
- Performance: comprehensive composite indexes; hot pages 30–75 ms; no N+1; lists paginate — no optimization required.

### Docs added
- `SECURITY.md`, `TECH-DEBT.md`, `TROUBLESHOOTING.md`.

---

## E017 — Production Deployment Package (v1.0) — 2026-07-17

Documentation & deployment artifacts only — **no code, logic, or schema changes.**

- Added `.env.production.example` — every required/optional/dev/secret variable, verified against the code's `env()` references.
- Added `PRODUCTION-CHECKLIST.md`, `DEPLOYMENT.md`, `ENVIRONMENT.md`, `BACKUP-RECOVERY.md`, `OPERATIONS.md`, `RELEASE-NOTES-v1.0.md`.
- Added `.gitignore` protecting `.env`, `vendor/`, `writable/*` runtime, and `public/uploads/`.
- Documented: PHP 8.1+/8.2, CI4 4.6.4, MySQL 8; 5 cron commands; no queue system; file sessions/cache; `public/uploads` (~570 MB) as the upload store; encryption-key and HTTPS/secure-cookie cutover steps.

---

## E015 — v1.0 Release Candidate (RC1) — 2026-07-17

### Design System completion (no new features)
- **Badge variants** — added ~49 semantic status variants to `components.css` (`.ds-badge-paid`, `-overdue`, `-present`, `-active`, `-inactive`, `-suspended`, …), all reusing existing state tokens; base anatomy applied via `[class^="ds-badge-"]` so variants are standalone-safe. Removed ~145 duplicated/dead `.badge-*` rules from 32 views.
- **Component gaps filled** — added `.ds-alert*`, `.ds-progress`/`-bar`, `.ds-grid`/`-2..4`/`-span-2`, `.ds-card-title`/`-subtitle`, `.ds-link`, `.ds-help`, `.ds-dl`, `.ds-input-sm`, `.ds-modal-close`/`-lg`, `.ds-pre-wrap`, and the `partials/ds_modal_js.php` overlay driver.
- **Legacy view migration** — `admin/affiliate_billing/*` (5 files) + `admin/school_payments/*` (2 files) migrated off a non-existent Bootstrap-style vocabulary to the real `ds-*` classes. **Result: zero undefined `ds-*` classes application-wide.**

### RC1 hardening
- Fixed money-input `value`/`max` in billing forms to use `number_format(..., '.', '')` so `<input type=number>` never receives a thousands-separated value.
- Demo data polish (tenant 1): renamed placeholder records `Test`→`Practice Ghungroo…`, `test event`→`Annual Recital 2026`, `Tryambaam test`→`Tryambakam`.
- Full regression: 493 routed handlers resolve; all views/assets present; six portals (super/school/affiliate/teacher/parent/student) authenticate and render with zero PHP warnings.
- `DESIGN-SYSTEM.md` updated to reflect the completed vocabulary; `README.md` replaced the CodeIgniter appstarter stub with a real project overview.

---

## Pre-E008.5 Fixes — 2026-07-05

### L1 — Pink CSS Tokens
- Added `--color-pink: #db2777`, `--bg-pink: #fce7f3`, `--text-pink: #be185d` to `theme.css`
- Added dark overrides `--bg-pink: rgba(219,39,119,.18)`, `--text-pink: #f9a8d4` to `dark-theme.css`
- Updated `components.css` `.ds-kpi-ic.pink` to use `var(--color-pink)` (was hardcoded `#db2777`)
- Replaced all `#db2777`/`#be185d` in `parent/dashboard.php` and `parent/child.php` with new tokens

### L4 — Parent Auth Tenant Scoping
- `ParentModel::authenticate()` — added optional `?int $tenantId` parameter; scopes query when provided
- `ParentModel::authenticateAll()` — new method; returns all accounts matching email+password across all tenants; used by public login form
- `ParentModel::claim()` — fixed exists check to scope by `(email, tenant_id)`; same parent email can now claim at multiple schools independently
- `Auth::parentLoginProcess()` — now calls `authenticateAll()`; single match logs in directly; multiple matches redirect to school picker
- `Auth::parentSchoolPicker()` + `Auth::parentSchoolSelect()` — new methods; session-flash-based school selection after multi-tenant auth
- `Auth::parentClaimProcess()` — auto-login now calls `authenticate($email, $password, $tenantId)` (scoped)
- Routes: `GET/POST parent/school-picker` added to `Routes.php`
- View: `app/Views/auth/parent_school_picker.php` — minimal school-chooser matching parent login design

---

## E008.3 — Parent QA & Final Polish — 2026-07-04

- **Parent Dashboard**: Replaced all hardcoded hex in KPI strip, TODAY badge, event date pill, Pay button, balance colors, notification badge with CSS vars (`--ic-*`, `--color-*`, `--text-*`); `$tlColor` closure returns `var(--*)` strings for dark-mode compatibility
- **Child 360°**: Gated messaging (teachers list, school var, compose modal HTML, all JS functions) behind `$msgEnabled`; replaced active tab hardcode `#7c3aed` with `var(--accent)`; added `.nt-*` and `.pstat-*` CSS classes; replaced attendance pills, performance cards, progress note pills, event performer pill with CSS var tokens
- **Dashboard controller**: Replaced 4-line DB lookup for parentId with `session()->get('parent_account_id')`
- **Child controller**: Added `MessageModel::getSettings()` call; passes `$messagingEnabled`; nullifies `$schoolAdmin` when messaging disabled
- All 9 parent portal PHP files lint clean

---

## E008.2 — Parent Portal Communication Integration — 2026-07-04

- **`parent/child.php`**: Quick-actions strip (Message School, Message Teacher per unique teacher); compose modal; hash tab routing; message buttons in Schedule/Attendance/Fees/Products/Events/Progress tabs; `$teachers` array deduped by `teacher_id`
- **`parent/notifications.php`**: Full CSS var conversion (`.ncard`, `.nbtn`, `.item`, `.ic`, `.empty`); US date format (`M j, Y, g:i A`)
- **`layouts/parent.php`**: 4-tuple navItems with badge counts; `ConversationModel::totalUnread` for message badge; mobile hamburger drawer
- **`Parents/Notifications::read()`**: Smart deep-link routing by notification type (message → view conversation, payment → fees, attendance/event/product → child tab)
- **`StudentModel::getEnrolledClasses()`**: Added `c.teacher_id AS teacher_id` to select
- **`parent_account_id` FK**: Added `parent_account_id INT UNSIGNED NULL` to `nato_students`; migration `2026-07-05-000001`; FK `ON DELETE SET NULL`; backfill via `CONVERT(USING utf8mb4)` (collation mismatch fix); `ParentModel::claim()` sets FK on new activations

---

## E008.1 — Parent Portal Initial Build — 2026-07-03

- New namespace `App\Controllers\Parents` (Parent is reserved PHP keyword)
- Per-role login URL: `/parent` prefix; `BaseParent` with `pEmail`, `pTenant`, `pChild` properties
- `nato_parent_accounts` table: auth-only; `(email, tenant_id)` identity
- `ParentModel`: `claim()`, `authenticate()`, `children()`, `familyFees()`, `notifications()`, `thisWeekSchedule()`, `upcomingEvents()`, `attendanceSummary()`, `familyTimeline()`
- Pages: `parent/dashboard`, `parent/child`, `parent/notifications`, `parent/fees`, `parent/payments`, `parent/calendar`
- `Parents/Communication` (messaging); `Parents/Fees`; `Parents/Payments`
- `auth/parent_login.php` + `auth/parent_claim.php` views

---

## E007.2 — Communication Center Polish — 2026-07-02

- 3-panel inbox UI (conversation list / thread / composer)
- Emoji picker; load-more (`loadMore()` AJAX + `/messages/load-more/(:num)` routes, all 4 portals)
- Dark mode CSS vars throughout `inbox.php`
- Image previews in composer
- Mobile hamburger for conversation list
- Message buttons on Student 360 + Teacher Dashboard
- `nato_conversations`, `nato_conversation_participants`, `nato_conversation_attachments`, `nato_conversation_settings`, `nato_broadcasts` tables

---

## E007.1 — Communication Center Foundation — prior

- User-to-user messaging (NOT notifications)
- Admin/teacher/student/parent portals; shared `inbox.php` view
- AJAX polling; broadcasts one-way only

---

## Design System — ongoing

- `public/assets/css/theme.css` — all `--*` CSS custom properties
- `public/assets/css/dark-theme.css` — `html[data-bs-theme="dark"]` overrides
- `public/assets/css/components.css` — `ds-*` component classes (KPI, table, badge, modal, etc.)
- `public/assets/css/light-theme.css`
- `public/assets/css/saas-dark.css` — section 21 `.pg`/`.cal` white-background fixes (`!important`)

---

## Performance Reviews & Advanced Reports

- `nato_performance_reviews` / `nato_performance_scores`: 12-criteria scorecards (5/10 scale)
- Teacher + admin entry (`teachesStudent` authz)
- Student 360 Performance section; Report Card PDF (admin/parent/student portals)
- Added to 360 Excel export
- `admin/reports-advanced` (ReportModel): unified filter bar + 6 tabs (students/attendance/payments/products/events/rangapravesham) + Excel/CSV/PDF export
- Existing `admin/analytics` (SchoolReports) left intact

---

## Progress Notes

- `nato_progress_notes`: feedback/review/practice/progress; `shared` flag
- Teacher Dashboard: roster / notes / performance (`teachesStudent` authz)
- Surfaced in admin 360, parent Child 360, student dashboard
- Timeline reused across portals

---

## Subscriptions v2

- School + affiliate plan tiers: audience + per-resource limits
- `PlanLimitService`: `canCreate()`, `isExpired()`, `usage()`
- Create-point enforcement + expiry read-only; dashboard usage bars
- Self-serve upgrade: `admin/plan-usage/plans → checkout` (PayPal simulated)
- `subscriptions:remind` command (expiry + usage warnings)
- Super-admin subscription dashboard (`admin/subscriptions`)
- **Prod TODO**: real PayPal in `PaymentGatewayService::chargeLive` + cron the remind command

---

## Payment Separation

- Super Admin PayPal (`.env`) = subscriptions ONLY via `SubscriptionPaymentService`
- Per-tenant gateways (`nato_tenant_gateways` + `admin/payment-gateways` UI) collect student fees into the school/affiliate's own account via `TenantPaymentGatewayService`
- Shared creds-injected `PayPalClient`
- Student/parent online fees repointed (redirect → capture → settle)

---

## School Payment Profile

- `payment_url`, `payment_qr`, `payment_instructions`, `payment_contact`, `payment_bank`, `payment_zelle`, `payment_upi`, `payment_signature` on `nato_tenants` (migrations 30+31)
- `admin/school-settings` Payment card
- Student + parent pay view shows school info on manual payment

---

## Class Calendar Drawer

- Interactive mini Class-360 drawer on `admin/calendar` (school + affiliate only)
- Per-occurrence reschedule / makeup / cancel via `nato_class_session_overrides`
- Never modifies `nato_classes`; student + parent notify on change

---

## Finance / Inventory / QR Attendance

- `admin/finance`: revenue dashboard; reuses `AnalyticsModel`
- `admin/products/inventory`: low-stock alerts
- QR Attendance: `student/qr` + `admin/qr-attendance` scan → check-in

---

## Products Module

- `nato_products` + `nato_product_assignments`: purchase + rental catalogue
- Per-student issuance lifecycle
- Student 360 Products section
- Overdue dashboard alert
- Reports

---

## Attendance Module

- `admin/school-attendance`: date + schedule driven
- Manage Attendance: AJAX modal (no separate page)

---

## Calendar Isolation

- `admin/calendar`: strict tenant isolation (school / affiliate / rental_affiliate modes)
- Cross-tenant slots anonymized (Occupied / Available)

---

## Academic Year

- Clone semester + classes bulk operation
- Bulk student promotion
- Overlapping active semesters intentional (`setActive` no longer deactivates others)

---

## DB Refactor (migrations 09–14)

- Students split: `nato_students` (identity) + `nato_student_accounts` (auth)
- Auto-increment IDs + display codes (`student_code`)
- Models / auth / RBAC updated

---

## SaaS Navigation

- Two-panel rail + context nav (default-on via `nav_mode` toggle)
- Classic sidebar untouched
- Nav tree in `saasnav_helper.php`

---

## Auth Portals

- Per-role login URLs: `/school`, `/affiliate`, `/rental-affiliate`, `/admin`, `/student`, `/teacher`, `/parent`
- Landing dashboards + isolation filters
- Additive — no `app/Modules` restructure

---

## NATOPERA Admin Login

- Dance-themed split-layout login at `app/Views/auth/admin_login.php`

---

## NATOPERA Schema

- 39-table `nato_` schema
- Single `nato_users` login + `nato_tenants` org table
- Replaced 81 legacy tables from `application` DB
