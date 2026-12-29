# NATOPERA SaaS Onboarding & Business Workflow Specification
**Version:** 1.0
**Status:** Approved for Implementation
**Target Release:** Before Production Go-Live

---

# 1. Purpose

This document defines the official onboarding workflow for NATOPERA SaaS.

It is the single source of truth for:

- School Registration
- School Approval
- School Activation
- School Setup
- Affiliate Creation
- Initial Platform Configuration

All future development should follow this document.

---

# 2. Core Business Rules

## Rule 1

One School = One Tenant

There is NO separate Tenant entity.

The School itself represents the tenant.

Every record in the system belongs to a School.

---

## Rule 2

Only approved schools can access NATOPERA.

Visitors cannot create active schools directly.

Every registration must be reviewed by the Super Admin.

---

## Rule 3

Affiliates cannot register publicly.

Affiliates are always created or invited by an existing School.

---

## Rule 4

The Super Admin manages the platform.

The School Admin manages everything inside the school.

---

# 3. User Hierarchy

```
Platform

└── Super Admin
      │
      ├── School A
      │      │
      │      ├── School Admin
      │      ├── Teachers
      │      ├── Students
      │      ├── Parents
      │      └── Affiliates
      │
      └── School B
             │
             ├── School Admin
             ├── Teachers
             ├── Students
             ├── Parents
             └── Affiliates
```

---

# 4. School Registration Workflow

```
Visitor

↓

School Registration Form

↓

Registration Request

↓

Status = Pending

↓

Super Admin Review

↓

Approve / Reject
```

No School is created during registration.

Only a registration request is created.

---

# 5. School Registration Form

The public registration form will contain:

- School Name
- Contact First Name
- Contact Last Name
- Preferred Language
- School Type
- Website
- Email Address
- Phone Number
- Password
- Confirm Password
- Address
- Country
- State
- City
- Zipcode
- Marketing Consent
- Terms & Conditions Acceptance

---

# 6. Registration Status

Possible registration statuses:

```
Draft

Pending

Approved

Rejected
```

Only Pending requests are visible in the approval queue.

---

# 7. Super Admin Approval Workflow

```
Pending Registration

↓

Super Admin Review

↓

Approve

↓

System Creates School

↓

System Creates School Admin

↓

Assign Default Subscription

↓

Generate Default Settings

↓

Send Welcome Email

↓

Ready
```

The Super Admin only approves or rejects.

The system performs all provisioning automatically.

---

# 8. School Creation

When approved, NATOPERA automatically creates:

## School

- School Record

## User

- School Admin

## Subscription

- Trial Plan or Assigned Plan

## Default Settings

- Currency
- Timezone
- Language
- Notification Settings
- Email Settings

## Roles

- School Admin

## Permissions

Default School Permissions

## Audit

Registration Approval Log

---

# 9. School Status

Possible School statuses:

```
Pending

Active

Suspended

Expired

Cancelled
```

Only Active schools can fully operate.

---

# 10. School Admin First Login

After login, the School Admin completes the setup.

Recommended order:

```
School Profile

↓

Locations

↓

Academic Year

↓

Semesters

↓

Classes

↓

Teachers

↓

Students

↓

Parents

↓

Affiliates

↓

Products

↓

Events

↓

Daily Operations
```

---

# 11. School Profile Setup

The School Admin configures:

- Logo
- Address
- Contact Details
- Timezone
- Currency
- Language
- School Information

---

# 12. Locations

The School creates one or more locations.

Example:

```
Main Branch

Downtown Branch

Hyderabad Branch

Warangal Branch
```

---

# 13. Academic Structure

Each Location contains:

```
Academic Year

↓

Semester

↓

Classes
```

Example:

```
Location

↓

Academic Year 2026

↓

Semester 1

↓

Beginner Bharatanatyam

↓

Intermediate Bharatanatyam
```

---

# 14. Teachers

Teachers can be added after:

- School exists
- School Admin login

Teachers are assigned to:

- Location
- Classes

---

# 15. Students

Students should be added after:

- Academic Year
- Semester
- Class

Each Student belongs to:

- School
- Location
- Academic Year
- Semester
- Class

---

# 16. Parents

Parents are invited by the School.

No public parent registration.

---

# 17. Affiliates

Affiliates cannot register publicly.

Workflow:

```
School Admin

↓

Create Affiliate

↓

Invitation Email

↓

Affiliate Sets Password

↓

Affiliate Login
```

Affiliates always belong to exactly one School.

---

# 18. School Rejection Workflow

```
Registration

↓

Rejected

↓

Reason Stored

↓

Rejection Email

↓

History Maintained
```

No School is created.

No School Admin is created.

No Subscription is assigned.

---

# 19. Subscription Workflow

When approved:

```
School

↓

Assign Trial Plan

or

Assign Paid Plan
```

The subscription controls:

- Student Limit
- Teacher Limit
- Affiliate Limit
- Storage
- Features

---

# 20. Subscription Expiry

When expired:

```
Subscription Expired

↓

School Status = Expired

↓

School Admin Login Allowed

↓

Read-Only Mode

↓

Renew Subscription

↓

Back to Active
```

Recommended restrictions:

- No new Students
- No new Teachers
- No new Payments
- No new Enrollments

Existing data remains accessible.

---

# 21. Daily Operations Begin

Once setup is complete, Schools may begin:

- Admissions
- Attendance
- Fees
- Events
- Products
- Communication
- Reports
- Parent Portal
- Teacher Portal
- Affiliate Management

---

# 22. Complete Business Workflow

```
Visitor

↓

School Registration

↓

Pending

↓

Super Admin Review

↓

Approve

↓

Create School

↓

Create School Admin

↓

Assign Subscription

↓

Welcome Email

↓

School Admin Login

↓

School Profile

↓

Locations

↓

Academic Year

↓

Semesters

↓

Classes

↓

Teachers

↓

Students

↓

Parents

↓

Affiliates

↓

Daily Operations
```

---

# 23. Responsibilities

## Super Admin

- Review registrations
- Approve schools
- Reject schools
- Manage subscriptions
- Suspend schools
- View platform reports

---

## School Admin

- Configure school
- Manage locations
- Manage academic years
- Manage semesters
- Manage classes
- Manage teachers
- Manage students
- Invite parents
- Create affiliates
- Manage events
- Manage products
- Manage communication
- Manage payments

---

## Affiliate

- Login
- View assigned students
- View commissions
- Manage assigned responsibilities
- Communicate with School

---

## Teacher

- Attendance
- Classes
- Student Progress
- Communication

---

## Parent

- View child
- Attendance
- Fees
- Events
- Communication

---

# 24. Before Go-Live Checklist

- Public School Registration
- Registration Approval Center
- Automatic School Provisioning
- School Setup Wizard / Checklist
- Email Templates
- Subscription Assignment
- SMTP Configuration
- SSL
- Backup Strategy
- Queue / Cron
- Demo Data
- Production Smoke Testing

---

# 25. Future Enhancements (Post Go-Live)

Version 1.1

- Registration Analytics
- Approval Notes
- Email Verification
- Better Onboarding Dashboard

Version 1.2

- Affiliate Analytics
- Commission Reports
- Referral Tracking
- Payout Requests

Version 1.3

- Workflow Automation
- Scheduled Reports
- Auto Notifications
- Certificate Generation

Version 2.0

- Unified Organization Model
- Public APIs
- Webhooks
- Plugin Architecture
- AI Assistant

---

# 26. Final Principle

The onboarding philosophy of NATOPERA is:

> **The Platform approves Schools.**
>
> **Schools manage their own organization.**
>
> **Affiliates are created by Schools.**
>
> **Teachers, Students, and Parents exist within a School.**
>
> **One School represents one Tenant.**
>
> **The Super Admin manages the platform, not the school's daily operations.**