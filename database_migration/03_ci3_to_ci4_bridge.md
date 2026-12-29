# NATOPERA — CI3 Old Site → CI4 New Schema Integration Bridge

## The Core Problem

The old CI3 site uses 7 separate login/registration tables and
dual-namespace duplication (school_* / affiliate_*). The new schema
collapses all of this into ~40 clean tables under the `nato_` prefix.

This document explains exactly how to wire the old CI3 code to the
new tables — whether you're migrating gradually or doing a full cutover.

---

## 1. Authentication Mapping

### Old CI3 code (SchoolModule.php)
```php
// Old — queries tbl_school_registration
$this->db->where('email_id', $email);
$result = $this->db->get('tbl_school_registration')->row();
if (password_verify($password, $result->password)) { ... }

// Sets these session keys:
$this->session->set_userdata([
    'admin_user_id' => $result->id,
    'school_id'     => $result->id,
    'school_email_id' => $result->email_id,
    'school_name'   => $result->school_name,
    'school_logo'   => $result->school_logo,
    'pro_status'    => $result->pro_status,
]);
```

### New CI4 query (nato_users + nato_tenants)
```php
// In your new CI4 model:
$user = $this->db->table('nato_users u')
    ->join('nato_tenants t', 't.id = u.tenant_id', 'left')
    ->where('u.email', $email)
    ->where('u.role', 'school_admin')
    ->where('u.status', 'active')
    ->get()->getRowObject();

if ($user && password_verify($password, $user->password)) {
    session()->set([
        'user_id'     => $user->id,
        'tenant_id'   => $user->tenant_id,
        'role'        => $user->role,
        'email'       => $user->email,
        'name'        => $user->first_name . ' ' . $user->last_name,
        'tenant_name' => $user->name,       // from nato_tenants
        'tenant_logo' => $user->logo,       // from nato_tenants
    ]);
}
```

### Session key translation table

| Old CI3 key             | New CI4 key       | Source table    |
|-------------------------|-------------------|-----------------|
| `admin_user_id`         | `user_id`         | nato_users.id   |
| `school_id`             | `tenant_id`       | nato_tenants.id |
| `school_email_id`       | `email`           | nato_users.email|
| `school_name`           | `tenant_name`     | nato_tenants.name|
| `school_logo`           | `tenant_logo`     | nato_tenants.logo|
| `pro_status`            | `plan_id`         | nato_tenants.plan_id|
| `premium_days`          | (calculate from)  | nato_subscriptions.expires_at|
| `numof_students`        | (calculate from)  | COUNT nato_enrollments|

---

## 2. Table Name Mapping (Old → New)

### Authentication / Users

| Old table (CI3)                     | New table        | Discriminator              |
|-------------------------------------|------------------|----------------------------|
| `tbl_school_registration`           | `nato_users`     | `role = 'school_admin'`    |
| `tbl_affiliate_registration`        | `nato_users`     | `role = 'affiliate_admin'` |
| `tbl_teacher_registration`          | `nato_users`     | `role = 'teacher'`         |
| `tbl_student_registration`          | `nato_users`     | `role = 'student'`         |
| `tbl_school_employes`               | `nato_users`     | `role = 'staff'`           |
| `tbl_affiliate_employes`            | `nato_users`     | `role = 'staff'`           |
| `tbl_gsa_admin`                     | `nato_users`     | `role = 'super_admin'`     |

### Academic

| Old CI3                             | New table        | `tenant_id` replaces       |
|-------------------------------------|------------------|----------------------------|
| `tbl_school_semesters`              | `nato_semesters` | `school_rid`               |
| `tbl_affiliate_semesters`           | `nato_semesters` | `affiliate_rid`            |
| `tbl_school_locations`              | `nato_locations` | (school_rid implied)       |
| `tbl_affiliate_locations`           | `nato_locations` | `affiliate_rid`            |
| `tbl_school_classes`                | `nato_classes`   | `school_rid`               |
| `tbl_affiliate_classes`             | `nato_classes`   | `affiliate_rid`            |
| `tbl_student_classes`               | `nato_enrollments`| `school_rid`              |
| `tbl_affiliate_student_classes`     | `nato_enrollments`| `affiliate_rid`           |
| `tbl_school_absent_tracker`         | `nato_attendance`| `school_rid`               |
| `tbl_affiliate_absent_tracker`      | `nato_attendance`| `affiliate_rid`            |

### Finance

| Old CI3                             | New table           | Note                    |
|-------------------------------------|---------------------|-------------------------|
| `tbl_school_orders`                 | `nato_orders`       | both merge here         |
| `tbl_affiliate_orders`              | `nato_orders`       |                         |
| `tbl_school_part_payment`           | `nato_payments`     | both merge here         |
| `tbl_affiliate_part_payment`        | `nato_payments`     |                         |
| `tbl_cc_transaction`                | `nato_payments`     | method='card'           |
| `tbl_affiliate_cc_transaction`      | `nato_payments`     | method='card'           |
| `tbl_discounts`                     | `nato_discounts`    |                         |
| `tbl_aff_discounts`                 | `nato_discounts`    |                         |
| `tbl_membership`                    | `nato_plans`        |                         |
| `tbl_membership_orders`             | `nato_subscriptions`|                         |

### Events

| Old CI3                                  | New table               |
|------------------------------------------|-------------------------|
| `tbl_rangapravesham_events`              | `nato_events`           |
| `tbl_rangapravesham_a_events`            | `nato_events`           |
| `tbl_rangapravesham_event_calendar`      | `nato_event_calendar`   |
| `tbl_rangapravesham_a_event_calendar`    | `nato_event_calendar`   |
| `tbl_school_event_calendar`              | `nato_event_calendar`   |
| `tbl_affiliate_event_calendar`           | `nato_event_calendar`   |
| `tbl_rangapravesham_event_checklist`     | `nato_event_checklist`  |
| `tbl_rangapravesham_a_event_checklist`   | `nato_event_checklist`  |
| `tbl_rangapravesham_event_org_team`      | `nato_event_team`       |
| `tbl_rangapravesham_a_event_org_team`    | `nato_event_team`       |
| `tbl_rangapravesham_event_performers`    | `nato_event_performers` |
| `tbl_rangapravesham_a_event_performers`  | `nato_event_performers` |

---

## 3. Column Name Mapping

### nato_users ← tbl_school_registration

| Old column          | New column                              |
|---------------------|-----------------------------------------|
| `id`                | `id`                                    |
| `email_id`          | `email`                                 |
| `password`          | `password`                              |
| `school_name`       | → `nato_tenants.name`                   |
| `school_logo`       | → `nato_tenants.logo`                   |
| `pro_status`        | → `nato_tenants.plan_id`                |
| `status`            | `status`                                |
| `school_url`        | → `nato_tenants.slug`                   |
| `phone`             | `phone`                                 |
| `address`           | → `nato_user_profiles.address`          |

### nato_users ← tbl_student_registration

| Old column          | New column                              |
|---------------------|-----------------------------------------|
| `id`                | `id`                                    |
| `student_uid`       | `uid`                                   |
| `student_email`     | `email`                                 |
| `txtpwd`            | ⚠ MIGRATE to bcrypt in `password`      |
| `first_name`        | `first_name`                            |
| `last_name`         | `last_name`                             |
| `school_rid`        | `tenant_id`                             |
| `status`            | `status`                                |
| `dob`               | → `nato_user_profiles.dob`              |
| `parent_email`      | → `nato_user_profiles.parent_email`     |
| `parent_phone`      | → `nato_user_profiles.parent_phone`     |

### nato_users ← tbl_teacher_registration

| Old column          | New column                              |
|---------------------|-----------------------------------------|
| `id`                | `id`                                    |
| `email`             | `email`                                 |
| `password`          | `password`                              |
| `school_rid`        | `tenant_id`                             |
| `type`              | role = 'teacher' or 'asst_teacher'      |
| `status`            | `status`                                |

### nato_classes ← tbl_school_classes

| Old column          | New column            |
|---------------------|-----------------------|
| `id`                | `id`                  |
| `school_rid`        | `tenant_id`           |
| `sem_id`            | `semester_id`         |
| `teacherid`         | `teacher_id`          |
| `class_fee`         | `class_fee`           |
| `cc_fee`            | `cc_fee`              |
| `late_fee`          | `late_fee`            |
| `fee_due_date`      | `fee_due_day`         |
| `status`            | `status`              |

---

## 4. How to Use the New Tables from the Old CI3 Site

If you want the old CI3 site to read/write the new `nato_` tables
**without** rewriting all the PHP right away, use MySQL VIEWs as an
adapter layer.

### Step A — Create compatibility VIEWs in MySQL

```sql
-- Makes old CI3 code querying tbl_school_registration work transparently

CREATE OR REPLACE VIEW `tbl_school_registration` AS
SELECT
    u.id,
    t.name          AS school_name,
    u.email         AS email_id,
    u.password,
    u.phone,
    t.logo          AS school_logo,
    t.slug          AS school_url,
    t.plan_id       AS pro_status,
    u.status,
    u.created_at
FROM nato_users u
JOIN nato_tenants t ON t.id = u.tenant_id
WHERE u.role = 'school_admin';
```

```sql
CREATE OR REPLACE VIEW `tbl_student_registration` AS
SELECT
    u.id,
    u.uid           AS student_uid,
    u.email         AS student_email,
    u.first_name,
    u.last_name,
    u.tenant_id     AS school_rid,
    p.dob,
    p.parent_email,
    p.parent_phone,
    u.status,
    u.created_at
FROM nato_users u
LEFT JOIN nato_user_profiles p ON p.user_id = u.id
WHERE u.role = 'student';
```

```sql
CREATE OR REPLACE VIEW `tbl_teacher_registration` AS
SELECT
    u.id,
    u.email,
    u.password,
    u.first_name,
    u.last_name,
    u.tenant_id AS school_rid,
    CASE u.role
        WHEN 'asst_teacher' THEN 'assistant'
        ELSE 'main'
    END AS type,
    u.status
FROM nato_users u
WHERE u.role IN ('teacher', 'asst_teacher');
```

```sql
CREATE OR REPLACE VIEW `tbl_school_semesters` AS
SELECT
    id,
    tenant_id AS school_rid,
    name,
    start_date,
    end_date,
    status,
    priority,
    created_at
FROM nato_semesters;
```

> **Views are read-only for complex queries.** For INSERT/UPDATE you have
> two options: (a) rewrite those CI3 model methods to use the new table
> names directly, or (b) create INSTEAD OF triggers on the views.

### Step B — Update the CI3 database config to point to the new DB

In `application/config/database.php` in the old CI3 site:
```php
$db['default']['hostname'] = 'localhost';
$db['default']['database'] = 'natopera';  // <-- same DB that holds nato_* tables
$db['default']['username'] = 'root';
$db['default']['password'] = '';
```

Both old CI3 and new CI4 share the same MySQL database. CI3 sees the
views with old table names; CI4 queries the real `nato_*` tables.

---

## 5. Premium Check Migration

Old CI3 top-header.php checks:
```php
if ($this->session->userdata('numof_students') > '30') {
    if ($this->session->userdata('premium_days') == '0') {
        redirect(base_url('schools/membership'));
    }
}
```

These session values must be populated at login time in CI3 or via
a session-refresh hook. With the new tables:

```php
// In SchoolModule.php school_login() — after authentication succeeds:

// Count active students
$student_count = $this->db
    ->where('tenant_id', $tenant_id)
    ->where('role', 'student')
    ->where('status', 'active')
    ->count_all_results('nato_users');

// Get premium days remaining
$sub = $this->db
    ->where('tenant_id', $tenant_id)
    ->where('status', 'active')
    ->order_by('expires_at', 'DESC')
    ->get('nato_subscriptions')->row();

$premium_days = 0;
if ($sub && $sub->expires_at) {
    $premium_days = max(0, (int) ceil(
        (strtotime($sub->expires_at) - time()) / 86400
    ));
}

$this->session->set_userdata([
    'numof_students' => $student_count,
    'premium_days'   => $premium_days,
    // ... other keys
]);
```

---

## 6. Migration Script Outline (Data Migration)

Run once to copy old data into new tables:

```sql
-- 1. Migrate tenants (schools)
INSERT INTO nato_tenants (id, type, name, email, phone, logo, status, created_at)
SELECT id, 'school', school_name, email_id, phone, school_logo,
       IF(status='1','active','inactive'), created_at
FROM tbl_school_registration;

-- 2. Migrate tenants (affiliates)
INSERT INTO nato_tenants (type, name, email, phone, status, created_at)
SELECT 'affiliate', affiliate_name, email_id, phone,
       IF(status='1','active','inactive'), created_at
FROM tbl_affiliate_registration;

-- 3. Migrate school_admin users
INSERT INTO nato_users (tenant_id, role, email, password, first_name, status, created_at)
SELECT id, 'school_admin', email_id, password, school_name,
       IF(status='1','active','inactive'), created_at
FROM tbl_school_registration;

-- 4. Migrate students (⚠ txtpwd = plaintext — hash during migration!)
INSERT INTO nato_users (tenant_id, role, email, password, uid, first_name, last_name, status, created_at)
SELECT school_rid, 'student', student_email,
       -- Re-hash plaintext passwords to bcrypt
       -- Run PHP script for this step, not raw SQL
       txtpwd,
       student_uid, first_name, last_name,
       IF(status='1','active','inactive'), created_at
FROM tbl_student_registration;

-- 5. Migrate teachers
INSERT INTO nato_users (tenant_id, role, email, password, first_name, last_name, status)
SELECT school_rid,
       IF(type='assistant','asst_teacher','teacher'),
       email, password, first_name, last_name,
       IF(status='1','active','inactive')
FROM tbl_teacher_registration;

-- 6. Continue for semesters, classes, enrollments, payments, etc.
-- Pattern is always: INSERT INTO nato_X SELECT ... FROM tbl_school_X
--                 UNION ALL             SELECT ... FROM tbl_affiliate_X
```

> **⚠ Student password security issue:** `tbl_student_registration.txtpwd`
> stores plaintext passwords. During migration, run a PHP script that
> iterates each student record and replaces with `password_hash($txtpwd, PASSWORD_DEFAULT)`.

---

## 7. File Structure for New CI4 Models

Suggested model structure (mirrors the new schema):

```
app/Models/
├── TenantModel.php       ← nato_tenants
├── UserModel.php         ← nato_users
├── UserProfileModel.php  ← nato_user_profiles
├── SemesterModel.php     ← nato_semesters
├── LocationModel.php     ← nato_locations
├── ClassModel.php        ← nato_classes
├── EnrollmentModel.php   ← nato_enrollments
├── AttendanceModel.php   ← nato_attendance
├── OrderModel.php        ← nato_orders
├── PaymentModel.php      ← nato_payments
├── EventModel.php        ← nato_events (already exists in repo!)
└── ...
```

The `app/Models/User.php` already exists in the hrmodule CI4 codebase —
verify its table name and extend or replace as needed.

---

## 8. Quick Reference — tenant_id vs school_rid

Every query in the old CI3 code that filters by `school_rid` or
`affiliate_rid` maps to `tenant_id` in the new schema.

Old:
```php
$this->db->where('school_rid', $this->session->userdata('school_id'));
```

New CI4:
```php
->where('tenant_id', session()->get('tenant_id'))
```

The old CI3 code with views:
```php
// Views expose school_rid column, so no change needed
$this->db->where('school_rid', $this->session->userdata('school_id'));
```
