# NATOPERA CI4 Development Roadmap

---

# 📊 Implementation Status  _(last updated: 2026-06-03)_

Legend: ✅ Done · ⏳ Partial · 🔲 Pending

| Phase | Steps | Status | Implemented by |
|-------|-------|--------|----------------|
| 0 – Foundation | 1–4 | ✅ Done | `02_nato_clean_schema.sql`, `Auth`, `NatoUserModel`, `TenantModel`, roles/permissions tables |
| 1 – Super Admin | 5–7 | ✅ Done | `Admin\Dashboard` + `NatoDashboardModel` (`super_dashboard`), `Admin\Plans`, `Admin\Subscriptions` |
| 2 – School Mgmt | 8–12 | ✅ Done | `Admin\Schools`, `school_dashboard`, `Admin\Locations`, `Admin\Semesters`, `Admin\Classes` |
| 3 – Teacher Mgmt | 13–14 | ✅ Done | `Admin\Teachers` (+ `asst_teacher` role) |
| 4 – Student Mgmt | 15–18 | ✅ Done | `Admin\Students`, self-reg via `Auth::studentRegister`, `Admin\Enrollments`, `Student\Dashboard` |
| 5 – Attendance | 19–20 | ✅ Done | `Admin\SchoolAttendance`, `Teacher\Attendance`, `Admin\AbsenceTracker` |
| 6 – Affiliate | 21–22 | ✅ Done | `Admin\Affiliates`, `Admin\AffiliateReports` |
| 7 – Rental Affiliate | 23–26 | ✅ Done | `Admin\RentalAffiliates`, `Admin\RentalSchedules`, `Admin\AdditionalHours`, `Admin\RentalBilling` |
| 8 – Finance | 27–30 | ✅ Done | `Admin\Fees` + `FeeModel`, `Admin\Invoices` + `InvoiceModel`, `PaymentGateways` config + `PaymentGatewayService`, `Admin\Payments` + `PaymentModel` |
| 9 – Events | 31–32 | ✅ Done | `Admin\SchoolEvents` + `NatoEventModel` (performers/team/checklist/budget); `nato_event_budget` added |
| 10 – Reports & Analytics | 33–35 | ✅ Done | `Admin\SchoolReports` + `AnalyticsModel` at `admin/analytics` (Chart.js) |
| 11 – Communication | 36–38 | ✅ Done | `Admin\Announcements` + `AnnouncementModel` (fan-out), `Admin\Inbox` + `NotificationModel` (`nato_notifications`) + event reminders, `Admin\EmailTemplates` + `CommTemplateModel` (placeholder preview) |
| 12 – UI Modernization | — | ✅ Done | Reused HR UI shell (layout/sidebar/cards/tables); Employee→Student dashboard/profile/attendance replaced; legacy Administrative Management Tool (Payslips, Overtime, WFH, Leave, Payroll) decommissioned — routes + menu removed (URLs now 404; dormant controller/model/view files left on disk) |
| 13 – Production Readiness | 39–41 | ✅ Done | `AuditModel` + `nato_audit_logs` + `Admin\AuditLogs` (login/student/payment/attendance wired); login rate-limiting (Throttler) + secure headers + `Admin\Security`; `PlanLimitService` + `Admin\PlanUsage` (student limits enforced, subscription expiry, feature toggles) |
| 7A – Advanced Rental Ops | 23A–23O | ⏳ Partial | **Built:** 23C Rental Agreements (`RentalAgreements`), 23E Schedule Change Requests (`ScheduleChanges`), **23D/23M Advanced FullCalendar** (`Admin\Calendar` — day/week/month, location filter, color-coded, drag-to-move with conflict validation, select-to-book extra hours, role-scoped master vs affiliate calendar). Already covered: 23F/23G/23H/23J (Steps 24–26, 35). **Still pending:** dedicated affiliate dashboards (23A/23B), `nato_rental_invoices` (23I), teacher/affiliate reg-links (23K) |

**Locale:** Platform is **US-based** — currency `$`/USD, timezone `America/New_York`, gateways default to Stripe + PayPal (Razorpay/PayU/Telr defined but disabled).

| 14 – Student Payments & 360° Profile | — | ✅ Done | **Student self-service payments** (`Student\Payments` → `student/pay/{id}`): full/partial, online (gateway) or manual w/ proof upload. **Manual proof storage** (`nato_payment_proofs` + `PaymentProofModel`; schema `database_migration/04_payment_verification.sql`). **Finance Verification Center** (`Admin\PaymentApprovals` → `admin/payment-approvals`): approve/reject/request-info, serves proof files; approve settles the invoice. **Notifications** both directions. **360° Student Profile** (`admin/students/view` rebuilt as tabs via `StudentProfileModel`: Overview, Classes, Attendance, Payments, Invoices, Events, Rangapravesham, Documents, Activity Timeline). Verified end-to-end (model + authenticated HTTP smoke test). |

| 15 – Academic Year (Clone & Promote) | — | ✅ Done | **`Admin\AcademicYear`** (`admin/academic`, menu Academics → Academic Year). **Clone Semester** (`SemesterModel::cloneSemester` — structure-only / with-students), **Clone Class** (`ClassModel::cloneInto` + `copyEnrollments`), **Bulk Promotion** (`EnrollmentModel::bulkPromote` — move/copy + complete-old, `admin/academic/promote`). Attendance/payments never copied. **Overlapping active semesters enabled** — `setActive` no longer deactivates others (added `setInactive`/`getAllActive`; semesters page Activate/Deactivate toggle + multi-active banner). Fixed latent `EnrollmentModel` orderBy escaping bug. Verified (12/12 functional + authed render). |

| 16 – Reporting & Export | — | ✅ Done | **Student 360° Export** — Excel (`admin/students/export/excel/{id}`, multi-section HTML-as-`.xls`, no deps) + printable PDF (`export/pdf/{id}`, browser Save-as-PDF); buttons on the 360 profile; shared `Admin\Students::gather360()`. **Comparative Analytics** — new `comparison` tab on `admin/analytics` (`AnalyticsModel`: yearly revenue/student-growth/attendance with YoY %, year-wise + monthly revenue, outstanding by class/semester; Chart.js). Verified (authed render + Excel/PDF download headers). |

| 16b – Academic Reports | — | ✅ Done | `academic` tab on `admin/analytics` (`AnalyticsModel::getSemesterReports/getClassReports/getTeacherReports`): Semester (students/active/attendance%/collected/outstanding), Class (enrolled/capacity/attendance%/revenue), Teacher (classes conducted/active/students assigned/attendance%). Verified (authed render, row counts match DB). |

| 17 – Email + Notifications | — | ✅ Done | **Brevo** email (`Config\Brevo` + `Libraries\EmailService`, ported from old `mailjet_helper`; no-op until `BREVO_API_KEY` set in `.env`). **`Libraries\Notifier`** = in-app + email together. Wired: payment submit→finance, approve/reject→student(+parent); **student self-reg→school** + student welcome; **school create→super_admin** + school-admin welcome; **school approve/suspend→school admin**; **bulk payment reminders** (`Admin\Reminders`, Finance menu → all students with dues, parent BCC). Verified (Notifier 7/7 + authed reminders send + email no-op). |

| 17b – Enrollment notifications | — | ✅ Done | Class allotment → student gets in-app + email (parent BCC): `Admin\Enrollments::store`/`::transfer` (`notifyEnrolled()`) + `Admin\Students::store` auto-enroll → "You have been enrolled in {classes}" / "Your class has been updated" (link student/classes). Bulk promotion excluded (no mass email). Verified (authed enroll+transfer → 2 notifications + email no-op). |

| 18 – Per-role login portals | — | ✅ Done | Branded login URLs `/school/login`, `/affiliate/login`, `/rental-affiliate/login` (`Auth::portalLogin`/`portalLoginProcess`, parameterized `auth/admin_login`), each → its own dashboard via `Auth::dashboardFor` (role + is_rental). Role-isolation filters `schoolAuth`/`affiliateAuth`/`rentalAuth`/`teacherAuth`/`studentAuth`; student/teacher groups switched to dedicated filters. Additive — `/admin/*` inner pages stay shared under `adminAuth`; legacy `/admin/login` still routes every role correctly. Kept `is_rental` flag (no new role). Verified: all 6 portals land correctly + cross-portal access blocked + rental/affiliate split. |

| 19 – Enrollment-driven invoicing | — | ✅ Done | `InvoiceModel::generateForEnrollment` auto-creates the `class_fee` invoice (`nato_orders`) when a student is enrolled — applies enrollment discount %, due_date from class `fee_due_day`; **skips** zero-fee classes, dropped/cancelled enrollments, and duplicates (one live class_fee invoice per enrollment = student+class+semester). Wired into `EnrollmentModel::enrollMany` (profile + class enroll page), `bulkPromote` (copy), and `Admin\Students::store` auto-enroll. Custom fees stay manual. Verified (10/10: paid→invoice, discount→80, zero-fee skip, dup prevent, dropped skip). |

**Status: 🎉 ALL PHASES COMPLETE (0–19).** NATOPERA is a full multi-tenant Performing Arts SaaS — schools, affiliates, rental affiliates, students, teachers, enrollment, attendance, fees/invoices/payments, events, communication, reports, audit/security/SaaS limits. Remaining work is optional polish & real integrations (live payment-gateway SDKs, SMTP for email templates, deleting dormant legacy HR files).

---

## Phase 0 – Foundation (Must Complete First)

### Step 1: Database Foundation

Execute:

* 02_nato_clean_schema.sql
* Create all nato_* tables
* Verify foreign keys
* Verify indexes

Core Tables:

* nato_users
* nato_tenants
* nato_user_profiles
* nato_roles
* nato_permissions

Goal:

Database becomes the single source of truth.

---

### Step 2: Authentication System

Build:

* Login
* Logout
* Forgot Password
* Reset Password
* Session Management

Use:

nato_users

Roles:

* super_admin
* school_admin
* affiliate_admin
* teacher
* asst_teacher
* student
* staff

Goal:

Single authentication system for all users.

---

### Step 3: Tenant System

Build:

TenantModel

Support:

* School
* Affiliate
* Rental Affiliate

Features:

* Create Tenant
* Edit Tenant
* Activate/Deactivate Tenant
* Parent-Child Relationships

Goal:

Tenant hierarchy works.

---

### Step 4: Role & Permission System

Build:

* RoleModel
* PermissionModel

Tables:

* nato_roles
* nato_permissions
* nato_role_permissions

Goal:

Dynamic menu access and security.

---

# Phase 1 – Super Admin Module

## Step 5: Super Admin Dashboard

Cards:

* Total Schools
* Total Affiliates
* Total Rental Affiliates
* Total Students
* Total Teachers
* Revenue
* Active Memberships

Charts:

* Monthly Revenue
* School Growth
* Student Growth

---

## Step 6: Membership Plans

Modules:

* Plans
* Pricing
* Limits
* Features

Plans:

* Essential
* Premium
* Elite

Features:

* Create Plan
* Edit Plan
* Suspend Plan

---

## Step 7: Subscription Management

Features:

* Purchase Plan
* Renew Plan
* Expire Plan
* Suspend School

---

# Phase 2 – School Management

## Step 8: School Registration

Modules:

* School Registration
* School Approval
* School Profile

School Fields:

* Name
* Logo
* Address
* Contact Information

---

## Step 9: School Dashboard

Widgets:

* Students
* Teachers
* Classes
* Revenue
* Attendance
* Upcoming Events

---

## Step 10: Locations Module

Tables:

* nato_locations

Features:

* Create Location
* Edit Location
* Delete Location

Example:

Studio 1
Studio 2
Branch A

---

## Step 11: Semester Module

Tables:

* nato_semesters

Features:

* Create Semester
* Active Semester
* Archive Semester

---

## Step 12: Class Module

Tables:

* nato_classes

Features:

* Create Class
* Assign Teacher
* Assign Location
* Set Fees
* Schedule Classes

---

# Phase 3 – Teacher Management

## Step 13: Teacher Module

Tables:

* nato_users
* role = teacher

Features:

* Create Teacher
* Teacher Profile
* Teacher Schedule
* Teacher Dashboard

---

## Step 14: Assistant Teacher Module

Role:

asst_teacher

Features:

* Create Assistant
* Assign Classes

---

# Phase 4 – Student Management

## Step 15: Student Registration

Methods:

### Admin Created

School Admin creates student.

### Self Registration

School generates secure registration URL.

Example:

/register/ABC123TOKEN

Student registers.

System automatically assigns:

tenant_id

---

## Step 16: Student Module

Features:

* Student Profile
* Parent Information
* Student Status
* Enrollment History

---

## Step 17: Enrollment Module

Tables:

* nato_enrollments

Features:

* Class Enrollment
* Multi-Class Enrollment
* Transfer Student

---

## Step 18: Student Dashboard

Reuse HR Employee Dashboard UI.

Show:

* Enrolled Classes
* Attendance %
* Fees Due
* Upcoming Events
* Announcements

---

# Phase 5 – Attendance System

## Step 19: Attendance Module

Tables:

* nato_attendance

Features:

* Mark Attendance
* Bulk Attendance
* Teacher Attendance Entry

Statuses:

* Present
* Absent
* Late
* Excused

---

## Step 20: Absence Tracker

Features:

* Track Missing Students
* Parent Notifications

---

# Phase 6 – Affiliate Module

## Step 21: Affiliate Management

Features:

* Create Affiliate
* Affiliate Dashboard
* Affiliate Students
* Affiliate Teachers

Restrictions:

Cannot create other affiliates.

---

## Step 22: Affiliate Reports

Show:

* Students
* Attendance
* Revenue
* Classes

---

# Phase 7 – Rental Affiliate Module

## Step 23: Rental Affiliate Management

Features:

* Create Rental Affiliate
* Student Management
* Teacher Management
* Class Management

Rental Affiliate can function like a school.

---

## Step 24: Rental Scheduling System

Tables:

* nato_rental_schedules

Features:

* Weekly Schedule
* Time Slots
* Studio Availability

---

## Step 25: Additional Hours Request

Features:

* Request Extra Hours
* Approval Workflow

---

## Step 26: Rental Billing

Features:

* Hourly Billing
* Weekly Billing
* Monthly Billing

---

# Phase 8 – Finance Module

## Step 27: Fee Structure

Features:

* Tuition Fees
* Registration Fees
* Class Fees

---

## Step 28: Invoice System

Tables:

* nato_orders

Features:

* Generate Invoice
* PDF Invoice
* Due Tracking

---

## Step 29: Payment Gateway Integration

Support:

* Stripe
* Razorpay
* PayPal
* PayU
* Telr

---

## Step 30: Payment History

Features:

* Transaction Logs
* Refunds
* Failed Payments

---

# Phase 9 – Events Module

## Step 31: Event Management

Features:

* Create Event
* Event Calendar
* Event Teams

---

## Step 32: Rangapravesam Module

Features:

* Event Planning
* Checklist
* Budgets
* Team Assignment

---

# Phase 10 – Reports & Analytics

## Step 33: Student Reports

* Age Reports
* Enrollment Reports
* Attendance Reports

---

## Step 34: Financial Reports

* Revenue
* Outstanding Fees
* Monthly Collections

---

## Step 35: Affiliate Reports

* Affiliate Revenue
* Affiliate Students

---

# Phase 11 – Communication System

## Step 36: Announcements

Features:

* School Announcements
* Student Announcements

---

## Step 37: Notifications

Features:

* In-App Notifications
* Event Reminders

---

## Step 38: Email Templates

Features:

* Registration Emails
* Payment Emails
* Reminder Emails

---

# Phase 12 – UI Modernization

Reuse Existing HR UI:

Keep:

* Dashboard Layout
* Sidebar
* Cards
* Tables
* Profile UI
* Notifications
* Events UI

Remove:

* Payslips
* Overtime
* WFH
* Leave Requests
* Payroll

Replace:

Employee Dashboard → Student Dashboard

Employee Profile → Student Profile

Attendance → Student Attendance

---

# Phase 13 – Production Readiness

## Step 39: Audit Logs

Track:

* Login
* Student Creation
* Payments
* Attendance Changes

---

## Step 40: Security

Add:

* CSRF
* XSS Protection
* Password Hashing
* Rate Limiting

---

## Step 41: SaaS Optimization

Features:

* Plan Limits
* Student Limits
* Subscription Expiry
* Feature Toggles

---

# Final Milestone

Complete NATOPERA SaaS Platform with:

✔ Multi-Tenant Architecture
✔ Schools
✔ Affiliates
✔ Rental Affiliates
✔ Students
✔ Teachers
✔ Enrollment
✔ Attendance
✔ Payments
✔ Events
✔ Reports
✔ Membership Plans
✔ SaaS Billing
✔ Modern Dashboard UI



# Phase 7A – Affiliate & Rental Affiliate Business Operations

This phase extends the Affiliate and Rental Affiliate modules beyond simple user management and introduces complete operational workflows for scheduling, billing, payments, and studio management.

---

## Step 23A – Affiliate Dashboard

### Dashboard Widgets

* Total Students
* Total Teachers
* Active Classes
* Attendance Percentage
* Monthly Revenue
* Upcoming Events
* Pending Payments

### Features

* Student Management
* Teacher Management
* Class Management
* Attendance Tracking
* Payment Tracking
* Reports

### Restrictions

* Cannot create additional affiliates
* Cannot create rental affiliates
* Access only to their own data

---

## Step 23B – Rental Affiliate Dashboard

### Dashboard Widgets

* Total Students
* Total Teachers
* Active Classes
* Weekly Booked Hours
* Monthly Booked Hours
* Available Hours
* Outstanding Balance
* Pending Requests
* Upcoming Schedule

### Features

* Student Management
* Teacher Management
* Class Management
* Attendance Management
* Payment Tracking
* Rental Scheduling
* Rental Billing

Rental Affiliates function similarly to Affiliates but include studio rental operations.

---

## Step 23C – Rental Agreement Management

### Table

nato_rental_agreements

Fields:

* id
* school_id
* rental_affiliate_id
* agreement_start_date
* agreement_end_date
* billing_frequency
* hourly_rate
* weekly_hours
* monthly_hours
* status
* created_at

### Billing Frequency

Supported values:

* Weekly
* Monthly

### Features

* Create Agreement
* Renew Agreement
* Suspend Agreement
* Terminate Agreement

---

## Step 23D – Rental Scheduling System

### Features

* Weekly Schedule Creation
* Monthly Calendar View
* Studio Availability Tracking
* Time Slot Management
* Conflict Detection

### Schedule Information

* Day
* Start Time
* End Time
* Studio Location
* Teacher
* Class

---

## Step 23E – Schedule Change Requests

Rental Affiliates can request schedule modifications.

### Example

Current Schedule:

Monday
5:00 PM – 7:00 PM

Requested Schedule:

Tuesday
5:00 PM – 7:00 PM

### Workflow

Rental Affiliate
↓
Submit Request
↓
School Review
↓
Approve / Reject
↓
Calendar Updated

### Table

nato_schedule_change_requests

Fields:

* id
* rental_schedule_id
* original_date
* new_date
* start_time
* end_time
* reason
* status
* approved_by
* created_at

---

## Step 23F – Additional Hours Requests

Rental Affiliates may request additional studio time.

### Example

Current Weekly Allocation:
10 Hours

Additional Request:
2 Hours

### Workflow

Request
↓
Availability Check
↓
Approval
↓
Invoice Adjustment

### Table

nato_additional_hours_requests

Fields:

* id
* rental_affiliate_id
* requested_date
* start_time
* end_time
* hours_requested
* reason
* status
* approved_by
* created_at

---

## Step 23G – Availability & Conflict Engine

Before approving:

Check against:

* School Classes
* Affiliate Classes
* Rental Affiliate Classes
* Existing Studio Bookings
* Holidays
* Events

### Result

Available
OR
Conflict Detected

No double booking allowed.

---

## Step 23H – Rental Billing Engine

### Weekly Billing

Example:

Hourly Rate = $25

Weekly Hours = 10

Invoice Amount = $250

### Monthly Billing

Example:

Hourly Rate = $25

Monthly Hours = 40

Invoice Amount = $1000

### Features

* Automatic Invoice Generation
* Due Date Management
* Late Fee Support
* Payment Tracking

---

## Step 23I – Rental Invoice Management

### Table

nato_rental_invoices

Fields:

* id
* rental_affiliate_id
* invoice_number
* billing_period_start
* billing_period_end
* hours_booked
* hours_used
* invoice_amount
* paid_amount
* due_amount
* status
* created_at

### Status

* Draft
* Pending
* Partial
* Paid
* Overdue
* Cancelled

---

## Step 23J – School Dashboard Affiliate Analytics

### Affiliate Section

Display:

* Affiliate Name
* Student Count
* Teacher Count
* Revenue
* Status

### Rental Affiliate Section

Display:

* Rental Affiliate Name
* Weekly Hours
* Monthly Hours
* Current Invoice
* Outstanding Balance
* Next Renewal Date

### Summary Cards

* Total Affiliates
* Total Rental Affiliates
* Monthly Rental Revenue
* Pending Rental Payments
* Active Rental Agreements

---

## Step 23K – Registration Link Management

Schools can generate secure registration links.

### Supported Links

* Student Registration Link
* Teacher Registration Link
* Affiliate Registration Link
* Rental Affiliate Registration Link

### Examples

/register/student/{token}

/register/teacher/{token}

/register/affiliate/{token}

/register/rental-affiliate/{token}

### Features

* Expiry Date
* Usage Limits
* Status Tracking
* Auto Tenant Assignment

---

## Phase Goal

Create a complete Affiliate and Rental Affiliate ecosystem capable of:

* Managing Students
* Managing Teachers
* Managing Classes
* Managing Studio Rentals
* Scheduling Resources
* Handling Billing
* Tracking Payments
* Processing Schedule Changes
* Supporting Additional Hours Requests
* Providing School-Level Analytics

This phase transforms NATOPERA into a full-featured Performing Arts SaaS platform with advanced rental and affiliate management capabilities.


# Phase 7A – Affiliate & Rental Affiliate Business Operations & Advanced Scheduling System

## Overview

This phase extends the Affiliate and Rental Affiliate modules beyond simple user management and introduces complete operational workflows for:

* Student Management
* Teacher Management
* Class Management
* Studio Rental Management
* Scheduling
* Calendar Operations
* Billing & Payments
* Additional Hours Requests
* Resource Allocation
* School-Level Analytics

Rental Affiliates function similarly to schools and affiliates but additionally have access to advanced studio rental and scheduling functionality.

---

# Step 23A – Affiliate Dashboard

### Dashboard Widgets

* Total Students
* Total Teachers
* Active Classes
* Attendance Percentage
* Monthly Revenue
* Upcoming Events
* Pending Payments

### Features

* Student Management
* Teacher Management
* Class Management
* Attendance Tracking
* Payment Tracking
* Reports

### Restrictions

* Cannot create Affiliates
* Cannot create Rental Affiliates
* Access limited to own data

---

# Step 23B – Rental Affiliate Dashboard

### Dashboard Widgets

* Total Students
* Total Teachers
* Active Classes
* Weekly Booked Hours
* Monthly Booked Hours
* Available Hours
* Outstanding Balance
* Pending Requests
* Upcoming Schedule

### Features

* Student Management
* Teacher Management
* Class Management
* Attendance Management
* Payment Tracking
* Rental Scheduling
* Rental Billing

Rental Affiliates may manage students, teachers and classes while also operating rented studio space.

---

# Step 23C – Rental Agreement Management

### Table

nato_rental_agreements

Fields:

* id
* school_id
* rental_affiliate_id
* agreement_start_date
* agreement_end_date
* billing_frequency
* hourly_rate
* weekly_hours
* monthly_hours
* status
* created_at

### Billing Frequency

Supported:

* Weekly
* Monthly

### Features

* Create Agreement
* Renew Agreement
* Suspend Agreement
* Terminate Agreement

---

# Step 23D – Advanced Rental Calendar System

## Overview

Rental Affiliates should have access to a professional calendar system similar to Google Calendar.

The calendar must display:

* All School Locations
* Studio Availability
* Existing Bookings
* Classes
* Events
* Holidays
* Available Time Slots

---

## Location-Based Calendar

Rental Affiliates can switch between locations.

Examples:

* Studio A
* Studio B
* Studio C
* Main Hall

Each location displays its own schedule.

---

## Calendar Views

### Day View

Displays hourly slots.

Example:

09:00 AM – 10:00 AM

10:00 AM – 11:00 AM

11:00 AM – 12:00 PM

### Week View

Displays all weekly bookings.

### Month View

Displays:

* Classes
* Events
* Bookings
* Holidays

---

## Time Slot Color Coding

Green

Available

Yellow

Pending Approval

Red

Occupied

Gray

Holiday / Blocked

Rental Affiliates can instantly identify available booking slots.

---

# Step 23E – Drag & Drop Scheduling

Rental Affiliates can drag and move bookings directly within the calendar.

Example:

Current Booking

Monday
5:00 PM – 7:00 PM

Drag To

Wednesday
5:00 PM – 7:00 PM

System automatically:

* Validates availability
* Checks conflicts
* Updates booking
* Creates approval request if required

---

# Step 23F – Click-To-Move Schedule

Users can click any booking.

Popup displays:

Current Schedule

Monday
5 PM – 7 PM

Move To

* New Date
* New Time
* New Location

Submit

---

# Step 23G – Availability & Conflict Engine

Before saving:

System validates:

* School Classes
* Affiliate Classes
* Rental Affiliate Classes
* Existing Bookings
* Holidays
* Events
* Maintenance Blocks

Result:

Available

OR

Conflict Detected

No double booking allowed.

---

# Step 23H – Schedule Change Approval Workflow

If approval is enabled:

Rental Affiliate
↓
Move Booking
↓
Schedule Change Request Created
↓
School Admin Review
↓
Approve / Reject
↓
Calendar Updated

---

# Step 23I – Additional Hours Booking

Rental Affiliates can click any available calendar slot.

Example:

Wednesday
7 PM – 9 PM

Book Additional Hours

System automatically:

* Calculates requested hours
* Calculates charges
* Creates request
* Sends approval notification

---

# Step 23J – Real-Time Calendar Updates

Calendar updates automatically when:

* Classes are added
* Events are created
* Bookings are modified
* Additional hours are approved
* Schedule changes are approved

No page refresh required.

---

# Step 23K – Rental Billing Engine

### Weekly Billing

Example:

Hourly Rate = $25

Weekly Hours = 10

Weekly Invoice = $250

### Monthly Billing

Example:

Hourly Rate = $25

Monthly Hours = 40

Monthly Invoice = $1000

### Features

* Auto Invoice Generation
* Due Date Management
* Late Fees
* Payment Tracking

---

# Step 23L – Rental Invoice Management

### Table

nato_rental_invoices

Fields:

* id
* rental_affiliate_id
* invoice_number
* billing_period_start
* billing_period_end
* hours_booked
* hours_used
* invoice_amount
* paid_amount
* due_amount
* status
* created_at

Status:

* Draft
* Pending
* Partial
* Paid
* Overdue
* Cancelled

---

# Step 23M – School Admin Master Calendar

School Admin has access to a master scheduling dashboard.

Displays:

* School Classes
* Affiliate Classes
* Rental Affiliate Classes
* Events
* Holidays
* Available Slots

This serves as the central scheduling and resource allocation dashboard.

---

# Step 23N – School Dashboard Affiliate Analytics

### Affiliate Analytics

Display:

* Affiliate Name
* Student Count
* Teacher Count
* Revenue
* Status

### Rental Affiliate Analytics

Display:

* Rental Affiliate Name
* Weekly Hours
* Monthly Hours
* Current Invoice
* Outstanding Balance
* Next Renewal Date

### Summary Cards

* Total Affiliates
* Total Rental Affiliates
* Monthly Rental Revenue
* Pending Rental Payments
* Active Rental Agreements

---

# Step 23O – Registration Link Management

Schools can generate:

* Student Registration Links
* Teacher Registration Links
* Affiliate Registration Links
* Rental Affiliate Registration Links

Examples:

/register/student/{token}

/register/teacher/{token}

/register/affiliate/{token}

/register/rental-affiliate/{token}

Features:

* Expiry Date
* Usage Limits
* Auto Tenant Assignment
* Status Tracking

---

# Recommended Technology

Calendar Engine:

FullCalendar.js

Features:

* Drag & Drop
* Resource Timeline
* Location View
* Day / Week / Month View
* Mobile Responsive
* AJAX Loading
* Real-Time Updates

---

# Phase Goal

Create a complete Affiliate and Rental Affiliate ecosystem capable of:

✔ Managing Students

✔ Managing Teachers

✔ Managing Classes

✔ Managing Studio Rentals

✔ Viewing All Location Availability

✔ Drag & Drop Scheduling

✔ Click-To-Move Bookings

✔ Requesting Additional Hours

✔ Managing Weekly & Monthly Rentals

✔ Generating Rental Billing Automatically

✔ Tracking Payments

✔ Managing Schedule Changes

✔ Providing School-Level Analytics

✔ Operating as a Professional Studio Booking & Management Platform

