# NATOPERA — Module Status
*Last updated: 2026-07-05 (through E008.3 + pre-E008.5 fixes)*

Legend: ✅ Complete · ⚠️ Partial · 🔜 Next · ❌ Not started / simulated

---

## Core Infrastructure

| Module | Status | Notes |
|---|---|---|
| nato_ Schema (39 tables, multi-tenant) | ✅ | Migrations 01–14 applied |
| Design System (theme/dark/components CSS) | ✅ | `--color-pink/bg-pink/text-pink` added 2026-07-05 |
| SaaS Navigation (rail + context panel) | ✅ | `saasnav_helper.php`; classic sidebar preserved |
| Auth / RBAC (all roles + session isolation) | ✅ | super_admin, school_admin, affiliate, teacher, student, parent |
| Email / Brevo integration | ✅ | No-op without `BREVO_API_KEY`; all triggers wired |
| Notification System (nato_notifications) | ✅ | Bell + center; all 4 portals; SMS/WhatsApp hooks ready |
| Audit Logs | ✅ | AuditModel::record on all sensitive actions |
| format_helper (MM/DD/YYYY, intl phone) | ✅ | Autoloaded |

---

## Admin Portal

| Module | URL | Status | Notes |
|---|---|---|---|
| Super Dashboard | admin/dashboard | ✅ | KPI strip, school growth chart |
| Schools Management | admin/schools | ✅ | CRUD + tenant isolation |
| Affiliates | admin/affiliates | ✅ | Pink brand theme; school-owned |
| Rental Affiliates | admin/rental-affiliates | ✅ | `is_rental` flag separation |
| Super Affiliates Panel | admin/super-affiliates | ✅ | Plan assign, resource usage |
| Teachers | admin/teachers | ✅ | CRUD + roster + payroll view |
| Students | admin/students | ✅ | 360° profile + display codes |
| Classes | admin/classes | ✅ | Class view management (bulk assign, CSV, notify) |
| Enrollments | admin/enrollments | ✅ | |
| Attendance | admin/school-attendance | ✅ | Date+schedule driven; AJAX Manage modal |
| QR Attendance | admin/qr-attendance | ✅ | Scan → check-in; matches student/qr |
| Calendar | admin/calendar | ✅ | Tenant-isolated; class drawer (reschedule/makeup/cancel) |
| Events | admin/school-events | ✅ | |
| Fee Management | admin/fees | ✅ | |
| Payment Verification | admin/payment-approvals | ✅ | Finance Verification Center |
| Payment Gateways | admin/payment-gateways | ✅ | Per-tenant; PayPal/Stripe/manual |
| Products Catalogue | admin/products | ✅ | Purchase + rental; issuance lifecycle; overdue alerts |
| Products Inventory | admin/products/inventory | ✅ | Low-stock alerts |
| Finance Dashboard | admin/finance | ✅ | Revenue dashboard; AnalyticsModel |
| Academic Year | admin/academic | ✅ | Clone semester/class; bulk student promotion |
| Reports (basic) | admin/reports | ✅ | Student/attendance/payments |
| Advanced Reports | admin/reports-advanced | ✅ | 6 tabs + Excel/CSV/PDF export |
| Performance Reviews | admin/students → 360 | ✅ | 12-criteria scorecards; report card PDF |
| Report Card PDF | admin/students/report-card | ✅ | Admin + parent + student access |
| Progress Notes | admin/students → 360 | ✅ | feedback/review/practice/progress; shared flag |
| Communication Center | admin/inbox | ✅ | 3-panel; broadcasts; emoji; load-more; dark mode |
| Notifications Center | admin/notify | ✅ | Unified bell feed |
| Subscriptions v2 | admin/subscriptions | ✅ | School + affiliate plan tiers; expiry enforcement |
| Plan Usage | admin/plan-usage | ✅ | Usage bars; create-point enforcement |
| Self-Serve Upgrade | admin/plan-usage/plans | ✅ | PayPal simulated — **swap to live before prod** |
| School Payment Profile | admin/school-settings | ✅ | Zelle/UPI/bank/QR/signature on nato_tenants |
| Certificates | admin/certificates | ⚠️ | CRUD + list; PDF generation not implemented |
| School Dashboard | admin/school-dashboard | ✅ | School-admin role landing page |
| School Settings | admin/school-settings | ✅ | |
| System Settings | admin/system-settings | ✅ | Email, branding, SMS |
| Audit Logs | admin/audit | ✅ | |
| Support Panel | admin/support | ✅ | System logs, notification logs, super-user impersonation |
| Tenant Analytics | admin/tenant-analytics | ✅ | |
| Email Templates | admin/email-templates | ✅ | |
| Locations | admin/locations | ✅ | |
| Announcements | admin/announcements | ✅ | |
| Reminders | admin/reminders | ✅ | |
| Class Calendar Drawer | admin/calendar | ✅ | Per-occurrence reschedule/makeup/cancel; parent notify |

---

## Student Portal

| Module | URL | Status | Notes |
|---|---|---|---|
| Student Login | student/login | ✅ | |
| Student Dashboard | student/dashboard | ✅ | 5-KPI strip + class hub link |
| Class Hub (360) | student/classes/view/{id} | ✅ | Info/teacher/attendance/fees/materials/announcements/events/sessions |
| My Classes | student/classes | ✅ | |
| Attendance View | student/attendance | ✅ | |
| Fees & Payments | student/fees | ✅ | Online + manual; school payment profile shown |
| QR Self Check-in | student/qr | ✅ | |
| Communication | student/inbox | ✅ | Shared inbox.php view |
| Performance / Report Card | student/report-card | ✅ | |
| Calendar | student/calendar | ✅ | |
| Store | student/store | ✅ | Product catalogue; rental |
| Profile | student/profile | ✅ | |

---

## Teacher Portal

| Module | URL | Status | Notes |
|---|---|---|---|
| Teacher Login | teacher/login | ✅ | |
| Teacher Dashboard | teacher/dashboard | ✅ | Today's classes, schedule, attendance summary, recent notes |
| My Students (Roster) | teacher/students | ✅ | Notes summary, attendance %; authz: teachesStudent |
| Student Notes | teacher/students/{id} | ✅ | View notes + add form; performance reviews; authz enforced |
| Progress Note Entry | teacher/students/{id} | ✅ | 4 types; 1–5 rating; shared flag → student/parent notify |
| Performance Review Entry | teacher/students/{id} | ✅ | 12-criteria scorecard (5/10 scale) |
| My Classes | teacher/classes | ✅ | |
| Attendance Management | teacher/attendance | ✅ | |
| Communication | teacher/inbox | ✅ | Shared inbox.php; message buttons on student roster |
| Calendar | teacher/calendar | ✅ | |
| My Profile | teacher/profile | ✅ | Bio, specialization, avatar upload |
| **E008.5 — Teacher Experience** | — | 🔜 | **Next epic; UX polish + missing gaps** |

---

## Parent Portal

| Module | URL | Status | Notes |
|---|---|---|---|
| Parent Claim (first-time) | parent/claim | ✅ | Email-based; multi-school safe (tenant-scoped check) |
| Parent Login | parent/login | ✅ | `authenticateAll()` — multi-tenant safe as of 2026-07-05 |
| School Picker | parent/school-picker | ✅ | Shown when same email+password exists at 2+ schools |
| Family Dashboard | parent/dashboard | ✅ | KPI strip; schedule; events; timeline; unread messages |
| Child 360° | parent/child | ✅ | All tabs: profile/attendance/schedule/fees/products/events/progress/certs |
| Child Switcher | parent/child/{id} | ✅ | Active child stored in session |
| Notifications | parent/notifications | ✅ | Deep-link routing on read; US date format |
| Fees Overview | parent/fees | ✅ | Per-child outstanding + family combined |
| Payments | parent/payments | ✅ | Online (PayPal) + manual; school payment profile shown |
| Communication | parent/inbox | ✅ | Shared inbox.php; gated by `allow_parent_messaging` setting |
| Calendar | parent/calendar | ✅ | Child schedule + events |
| parent_account_id FK | nato_students | ✅ | Lazy: NULL until parent claims; backfill on claim() |

---

## Pre-v1.0 Checklist

| Item | Priority | Status |
|---|---|---|
| E008.5 — Teacher Experience polish | High | 🔜 Next |
| E009 — Student Performance Engine | High | ❌ |
| Real PayPal in `PaymentGatewayService::chargeLive` | High | ❌ (simulated) |
| Cron: `php spark subscriptions:remind` | Medium | ❌ (manual only) |
| Certificate PDF generation | Medium | ⚠️ (CRUD only) |
| Event Ticketing | Low | ❌ (deferred) |
| Full `parent_account_id` session optimization in BaseParent | Low | ⚠️ (deferred) |
| Real PayPal for tenant gateways (TenantPaymentGatewayService) | High | ❌ (redirect→capture wired, needs live creds) |
