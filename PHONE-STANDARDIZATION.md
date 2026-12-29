# NATOPERA — Global Phone Number Standardization
**V1.4.003**

One reusable phone component, one storage rule, one display format, everywhere.

---

## 1 · The standard

Every phone in the ERP is now **stored split** — a national number plus a
`*_country_code` column (`+91`, `+1`, …) — entered through **one shared component**
and displayed as **`+91 9876543210`**.

- **Component:** `app/Views/partials/phone_input.php`, rendered by the
  `phone_field()` helper. No form writes phone markup by hand.
- **Helper:** `app/Helpers/format_helper.php` (autoloaded) — `phone_field()`,
  `country_codes()`, `phone_countries()` (40 countries, flag + code + name),
  `default_country_code()`, `format_phone()`, `split_phone()`, `validate_phone()`,
  `phone_digits()`, `iso_dialing_code()`.

## 2 · The component

`<?= phone_field(['name'=>'phone','value'=>…,'cc'=>…]) ?>` renders:
`[ 🇮🇳 +91 India ▾ ] [ national number ]` submitting `phone` + `phone_country_code`.

- **Searchable:** a native `<select>` (type-ahead, mobile-friendly, selection always
  visible) progressively upgraded to a filterable combobox — assets emitted **once
  per page**. If JS is unavailable the native select still works, so it's never
  broken. Modal-safe via `window.phSync()` for JS-populated edit forms.
- **Default country:** from the school's country (`nato_tenants.country_id` →
  ISO → dialing code), else `+1`. **Never hardcodes +91.**
- **Responsive:** flex layout, code selector narrows on small screens.

## 3 · Every page updated (14 form views, 18 phone fields)

| # | View | Field(s) |
|---|---|---|
| 1 | admin/students/form.php | phone, parent_phone, emergency_contact |
| 2 | admin/teachers/form.php | phone |
| 3 | admin/profile.php | phone |
| 4 | student/profile.php | phone, parent_phone |
| 5 | teacher/profile.php | phone |
| 6 | admin/schools/form.php | phone |
| 7 | admin/affiliates/form.php | phone |
| 8 | admin/rental_affiliates/form.php | phone |
| 9 | admin/school_settings.php | phone, alt_contact_phone, payment_contact_phone |
| 10 | admin/locations/index.php | phone (add + edit modals) |
| 11 | admin/semesters/index.php | phone (location quick-add) |
| 12 | admin/school_events/view.php | event-team phone |
| 13 | auth/student_register.php | phone, parent_phone |
| 14 | auth/school_register.php | phone |

**Verification:** a project-wide scan for a standalone phone `<input>` returns
**zero** — every phone field now uses the shared component. ✅

## 4 · Controllers & models wired (save the country code)

- `Admin/Students` + `AdminStudentModel` (studentCols + mapStudent) + `StudentModel`
  (updateProfile whitelist) — phone, parent_phone, emergency all split.
- `Admin/Teachers` + `Teacher/Dashboard` (updateProfile) → nato_users.phone_country_code.
- `Student/Profile` → nato_students split fields.
- `Admin/Schools`, `Admin/Affiliates`, `Admin/RentalAffiliates` → nato_tenants
  (TenantModel already allowed `phone_country_code`).
- `Admin/Locations` + `LocationModel` (allowedFields).
- `Admin/SchoolEvents::addTeam` → nato_event_team.
- `Auth::studentRegisterProcess` → nato_students (public registration).
- `RegistrationService` + `SchoolRegistrationRequestModel` → school registration.

## 5 · Database

Reused existing `*_country_code` columns on `nato_students`, `nato_tenants`,
`nato_users` (no change needed). **Migration 52** adds the missing companions to the
remaining tables — additive, idempotent, `varchar(10)`:

```
nato_locations.phone_country_code
nato_event_team.phone_country_code
nato_school_registration_requests.phone_country_code
nato_parent_accounts.phone_country_code
```
Applied and verified on the dev DB.

## 6 · Validation

`validate_phone($number, $cc, $required)` — required check, rejects letters, trims,
digits-only, sensible international length (national ≥4, total 6–15). Client side:
`type="tel" inputmode="numeric"` + native `required`.

## 7 · Display

`format_phone($number, $cc)` → `+91 9876543210`. Applied on the visible surfaces:
Student 360 (`students/view.php`), student list (`students/index.php`), and the
Excel + PDF exports (`export_excel.php`, `export_pdf.php`). List/detail queries now
select the `*_country_code` columns.

## 8 · Search

Student search matches phone **with or without a country code**. Verified: a stored
`9454004728` is found by `9454004728`, `+91 9454004728`, `919454004728` and
`+19454004728` (query normalized to digits, matched on the national tail).

## 9 · Import / Export / API — status

- **Export (Student 360 Excel/PDF):** now show `+cc number`. ✅
- **CSV/bulk import (`ImportService`):** maps a `phone` column; `split_phone()` is
  available to de-combine a `+cc number` cell into split storage — **recommended
  follow-up** to wire into the importer's column mapping.
- **API:** NATOPERA exposes **no public REST API**; phone appears only in internal
  AJAX responses (roster/search) which already return `phone`. Backward-compatible
  by construction — nothing was removed. Adding `country_code` + `formatted_phone`
  to those payloads is a low-risk follow-up where a client needs it.

## 10 · Verification summary

- All changed PHP files lint-clean.
- `default_country_code()` resolves from school country → `+1` fallback.
- Component: 40 countries, assets-once, selection persists (value `+44` confirmed),
  `window.phSync()` exposed for modals.
- Zero standalone phone inputs remain across all views.
- Phone search verified across 4 input formats.

**Follow-ups (non-blocking):** wire `split_phone()` into CSV import column mapping;
extend `format_phone` display to teacher/affiliate/location list views and the
remaining export templates; add `formatted_phone` to internal AJAX payloads if a
client needs it.
