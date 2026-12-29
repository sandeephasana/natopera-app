# Contextual Help, User Guides and Event Media Resources

**Status:** implemented and tested on dev, 2026-10-27. **Not deployed.** No production migration has been run.

This document is for the NATOPERA team: developers deploying the change, the super admin who maintains the guides, and whoever records the tutorial videos.

---

## 1. Audit findings and feature status

### Help system (already existed before this work)

The Help Center was already built. This work extends it rather than adding a parallel system.

| Capability | Before | After |
|---|---|---|
| Help icon beside the page title | Auto-injected on most pages; missing on class and student create/edit/view pages | Explicit icon on those pages too |
| Help drawer with page guide | Yes, one guide per screen key | Yes, and it lists up to 10 related guides |
| Searchable Help Center with categories | Yes, but exact-phrase only | Every word must match, in any order |
| Steps, tips, related guides, updated date | Yes | Yes |
| Annotated screenshots | Supported (Screenshot Library with highlight box) | Unchanged; no screenshots are attached yet (see section 5) |
| Prerequisites and "Who can do this" | No | New "Before you start" section |
| Common problems and solutions | Called "Common mistakes" | Relabelled; guides now use a Problem/Solution format |
| Video tutorials | No | YouTube, Vimeo, or a local .mp4/.webm file |
| Role filtering | Yes, but staff users fell back to student guides | `staff` is a proper help role |
| Guide management (create, edit, publish, unpublish, order, revisions, import/export) | Yes: super admin only, Documentation module | Plus the two new fields |

### Workflows documented

Each guide was written from the code, not from assumptions. These are the gaps found. The guides state them plainly rather than describing missing features.

| Area | Status | Notes the guides call out |
|---|---|---|
| Create and edit class | Implemented | Fee change re-prices only unpaid invoices; CC and late fees are not propagated |
| Copy class without students | Implemented (Duplicate, Clone Center) | Additional staff are not copied, only the Class Lead |
| Copy class with students | Implemented (Clone Center only) | No confirmation dialog; copied students are billed immediately |
| Enrol students | Implemented | Capacity is shown but not enforced |
| Remove or transfer student | Implemented | "Only This Class" deletes paid invoices too; transfer never refunds |
| Class resources, attendance | Implemented | Admin register has no note field, so saving clears notes |
| Review attendance | Partial | Absence Tracker "Notify" only logs the contact; it does not send anything |
| Parent details | Partial | Fields on the student record; no admin screen for parent accounts |
| Messaging | Implemented | A parent cannot be picked directly; message the student and the parent is emailed |
| Discounts | Partial | Percentage per enrolment; changing it does not change an existing invoice; the Fee Structure "Discounts" list is never applied |
| Event teams | Partial | The Team tab is the organising staff team. **Grouping performers into teams is not implemented.** |
| Event budgets, with and without split | Implemented | Split invoices every eligible performer on save; rounding is in cents |
| Event resources | Costumes and materials only | **Now also audio and video (section 4).** |

### Defects found during the audit

| # | Defect | Action |
|---|---|---|
| 1 | Creating a "Both (Sell & Rent)" resource failed, and editing one silently saved it as Purchase. | **Fixed** |
| 2 | Uploaded audio/video files were stored under the public web folder and linked directly. | **Fixed:** new files are stored privately |
| 3 | Staff users saw student guides in the admin portal. | **Fixed** |
| 4 | Help Center search failed on multi-word queries. | **Fixed** |
| 5 | Two screen keys could never match a URL (`admin.students.form`, `admin.school_events.form`), so those screens had no guide. | **Fixed** |
| 6 | Five older guides were inaccurate (e.g. "the email becomes their login"; "Student 360 tabs"). | **Archived**, with a revision snapshot |
| 7 | Cancelled performers can still be selected when assigning event resources. | Not changed, reported. One-line fix in `NatoEventModel::isEventPerformer` and the view's eligible list. |
| 8 | Assigning resources from a class page is not blocked when the school's plan has no resources module. | Not changed, reported |
| 9 | Clone and duplicate do not check that the target semester belongs to the school; `Enrollments::store` does not check posted class ids. | Not changed, reported. Tenant-scoping hardening candidate. |
| 10 | The class page declares a page-global `$` that hides jQuery, so the theme's `app.js` throws there. | Not changed, reported |
| 11 | The Student 360° page is 472px wide on a 390px phone (a profile info row), so fixed drawers sit partly off screen. | Not changed, reported |
| 12 | Student 360° "Record Payment" shows "Payment recorded." without checking the server response. | Not changed, reported |

---

## 2. Routes and files

**New routes:**
- `GET admin/products/media/{id}`: school-scoped inline audio/video stream with HTTP Range support. It sits in the existing `admin` group and products feature gate, and is used for previews.

**New files:**

| File | Purpose |
|---|---|
| `app/Libraries/ResourceType.php` | Costume / Material / Audio / Video type rules, file-path resolver |
| `app/Libraries/MediaStream.php` | Range-aware private media streaming |
| `app/Database/Seeds/HelpGuidesV2Seeder.php` | **Source of truth** for the 38 guides |
| `app/Database/Migrations/2026-10-27-100001_AddHelpGuideFields.php` | Mirror of SQL 76 |
| `app/Database/Migrations/2026-10-27-110001_ExtendProductResourceTypes.php` | Mirror of SQL 77 |
| `database_migration/76_help_guide_fields.sql` | Adds `prerequisites` and `video_url` to `nato_help_articles` |
| `database_migration/77_resource_media_types.sql` | Appends material, audio and video to `nato_products.type` |
| `database_migration/78_help_guides_v2.sql` | Guide content, generated from the seeder |
| `HELP-CENTER-GUIDES.md` | This document |

**Modified files:**

| File | Change |
|---|---|
| `app/Services/Help/HelpService.php` | `staff` role, `videoEmbed()` allow-list, video in decorate |
| `app/Models/HelpArticleModel.php` | New fields; word-by-word search |
| `app/Controllers/Help.php` | Page help lists 10 related guides; Staff label |
| `app/Controllers/Admin/Documentation.php` | Saves and validates the new fields |
| `app/Views/admin/documentation/article_form.php` | "Before you start" and "Tutorial video" inputs |
| `app/Views/help/_partials/article_body.php` | Before you start, Who can do this, Video tutorial, problem/solution label |
| `public/assets/css/help.css` | Styles for the above |
| `app/Controllers/Admin/Products.php` | Resource type, media validation, private storage, `media()`, Both fix, media sale has no stock change |
| `app/Models/ProductModel.php` | `type` allowed |
| `app/Services/ProductIssueService.php` | Free media is shared without a $0 invoice |
| `app/Controllers/Admin/SchoolEvents.php` | Media assignment rules |
| `app/Models/NatoEventModel.php` | Event resources include audio and video |
| `app/Controllers/Student/Store.php` | Private file resolver |
| `app/Config/Routes.php` | Media route |
| `app/Views/admin/products/index.php` | Resource type field, audio/video form mode, preview chip |
| `app/Views/admin/school_events/view.php` | Resources tab, type filters, grouped picker, "+ Add New" per type, preview player |
| `app/Views/admin/school_events/form.php` | Help keys for create and edit |
| `app/Views/admin/classes/form.php`, `app/Views/admin/classes/view.php` | Explicit help icon |
| `app/Views/admin/students/form.php`, `app/Views/admin/students/view.php` | Explicit help icon |

> Manual deploys miss **new** files. Copy every file in the "New files" table, not only the modified ones.

---

## 3. Guide inventory and coverage by page

There are 38 guides: 13 rewrites of existing guides and 25 new ones. Each screen key is bound to exactly one published guide.

| Screen (help icon) | Screen key | Guide |
|---|---|---|
| Classes | `admin.classes` | Class List |
| New Class | `admin.classes.create` | Create a class |
| Edit Class | `admin.classes.edit` | Edit class details |
| Class page | `admin.classes.view` | Class page (view class details) |
| Enroll Students | `admin.enrollments.create` | Assign (enrol) students in a class |
| Clone Center | `admin.academic` | Clone Center |
| Students | `admin.students` | Students |
| Add Student | `admin.students.create` | Add a student |
| Edit Student | `admin.students.edit` | Edit a student |
| Student 360° | `admin.students.view` | Student 360° page |
| Attendance | `admin.school-attendance` | Attendance |
| Absence Tracker | `admin.absence-tracker` | Review attendance and class information |
| Events | `admin.school-events` | Events |
| New Event | `admin.school-events.create` | Create an event |
| Edit Event | `admin.school-events.edit` | Edit, change status or delete an event |
| Event page | `admin.school-events.view` | Event page: review performers, budget and resources |
| School Resources | `admin.products` | School Resources |

**Task guides, reached from related links and search:**
- **Classes:** copy without students, copy with students, remove or transfer, assign resources to a class, mark attendance.
- **Students:** update parent details, message the family, assign to an event, discounts, transfer, attendance note, invoices and payments, student resources.
- **Events:** add performers, teams, expense paid by school, expense split among performers, budget totals, assign existing resources, add a new resource, costumes/materials/audio/video.

**Visibility:**
- **Admin screens:** `school_admin`, `affiliate_admin` and `staff`.
- **Event resource guides:** `school_admin` and `staff`, matching who can assign.
- **Split-expense guide:** `school_admin` only.
- **Teachers and students:** do not see admin guides. Super admin sees everything.

**Archived (superseded):** `admin-classes-create`, `admin-enrollments-create`, `admin-absence-tracker`, `admin-students-form`, `student-360-profile`. Restore any of them from Documentation → article → History.

---

## 4. Resource type changes and schema

**No new table and no parallel catalogue.** The existing `nato_products.type` column was unused: every row held the default `class`. SQL 77 appends `material`, `audio` and `video` to its enum. This is metadata-only, and no row is rewritten; the dev checksum of all product rows was identical before and after.

**Effective type** (`ResourceType::of`):
1. An explicit type wins.
2. Otherwise the type comes from the category: Audio Files → Audio, Video Courses → Video, Costumes → Costume.
3. Otherwise an attached audio or video file sets it.
4. Otherwise the resource is Material.

Existing resources therefore show the right type without a data migration.

**Audio and video are digital, not inventory:**
- They are saved as purchase-kind with no stock, rental fee or deposit, and require a matching file.
- Assigned to performers, they give one shared copy per student: no quantity, no return date and no stock change.
- A free resource raises **no** invoice, and the student can open the file immediately.
- A priced resource uses the normal purchase invoice. The file unlocks once that invoice is paid, which is the existing Student Store rule.

**Costumes and materials:** sale, rental, quantities, deposits and invoices are unchanged. This was verified by a costume rental regression with quantity 2 and an RNT invoice equal to the fee × 2.

**Schema changes, all additive and idempotent:**

| Script | Change |
|---|---|
| 76 | Two nullable columns on `nato_help_articles` |
| 77 | Enum values appended on `nato_products.type` |
| 78 | Help content only; no business table |

---

## 5. Screenshots and video tutorial strategy

**Screenshots:**
- Use the existing Screenshot Library (Documentation → Screenshots). It supports alt text, captions and a percentage-positioned highlight box, and screenshots can be attached to a guide or to individual steps.
- No screenshots are attached yet, deliberately. Every school on dev holds real student names, so capture them on a **demo school with fictional data** instead.

**Videos:**
- Each guide has a "Tutorial video" field that accepts only these sources:
  - a YouTube link, embedded from `youtube-nocookie.com`;
  - a Vimeo link, embedded with do-not-track;
  - an `.mp4`/`.webm` file uploaded to `public/uploads/help/videos/`.
- Any other URL is refused on save. If one reaches the database anyway, it is still never embedded.

**Steps to record and publish the tutorial videos:**
1. **Prepare a demo school** with fictional students, parents and email addresses. Never record a real school, real names, real invoices or real phone numbers.
2. **Prepare the browser:** sign in as a demo School Admin (or Staff, for staff-specific guides). Set it to 1440×900 at 100% zoom, light mode, with no extensions or bookmarks bar.
3. **Record:** follow the guide's numbered steps exactly, one guide per video, 60–120 seconds. Include the "Before you start" items on screen at the beginning.
4. **Check the footage:** blur or crop anything personal. Leave out the notification bell contents and email previews.
5. **Upload:** use YouTube (Unlisted) or Vimeo under the school's account, or export H.264 .mp4 and copy it to `public/uploads/help/videos/<guide-slug>.mp4`.
6. **Attach:** as super admin open Documentation → Help Articles → the guide → Tutorial video. Paste the link or `uploads/help/videos/<guide-slug>.mp4`, add a revision note, and save. The previous version is kept in History.
7. **Verify:** open the page, click the help icon, and play the video in the drawer.

**Suggested first recordings**, the highest-risk workflows:
- Copy a class with its students
- Remove or transfer a student
- Add an event expense split among performers
- Assign existing resources to an event
- Add a new resource (audio/video)

---

## 6. Security and permissions

- **Media access:** media files are stored in `writable/uploads/products/files/` and have no public URL (verified 404).
- **Preview route:** checks the school; another school's admin gets 404 even with the module enabled, and a signed-out request is redirected to login.
- **Student download:** the existing route checks ownership and payment.
- **Upload validation:** the extension must match the type, and the content type is sniffed:
  - an HTML file renamed `.mp3` is refused;
  - a video uploaded as audio, or audio uploaded as video, is refused;
  - `.html` is refused;
  - a forged "existing file" path on edit is ignored, because the stored value is taken from the row.
- **Assigning resources:** another school's resource id is refused. The same media cannot be assigned twice to a performer for one event.
- **Help access:** guides are filtered by role in one place, `HelpService::roleMaySee`. Archived guides are not served, and a signed-out help request gets 401.
- **Video embeds:** only `youtube-nocookie` and `player.vimeo.com` embeds, or local files under `uploads/help/videos/`. Look-alike hosts, plain http, `javascript:` and path traversal are refused.

---

## 7. Automated test results (dev, isolated server, email disabled)

| Suite | Result |
|---|---|
| Units: video allow-list, resource types, path resolver, guide integrity, role visibility, search | 30 / 30 |
| Event media (create, validate, private storage, streaming, isolation, assign, invoice, student download, costume regression, Both fix) | 49 / 49 |
| Contextual help (17 screens, guide contents, related links, search, video, archived, staff, student, signed-out, mobile) | 37 / 37 |
| Celebrations service harness | 85 / 85 |
| Consolidated report harness | 63 / 63 |
| Rentals harness | 3 / 3 |
| Search-index harness | 5 / 5 |
| Rental return flow (browser) | 22 / 22 |
| School Resources page, desktop and phone (browser) | 20 / 20 |
| Resource Insights reports page (browser) | 50 / 50 |

**Known, pre-existing, not caused by this work:** the class page logs one JavaScript error, defect #10 in section 1.

All test data was removed afterwards: no ZZCEL products, events, staff user or media files remain.

---

## 8. Deployment (when authorised)

1. Back up `nato_products` and the four `nato_help_*` tables.
2. Copy the new and modified files (section 2).
3. Apply `76_help_guide_fields.sql`, then `77_resource_media_types.sql`, then `78_help_guides_v2.sql`. All three are idempotent.
4. Make sure `writable/uploads/products/files/` is writable by PHP. It is created on the first upload.
5. **Smoke test:**
   - Help icon on Classes, Students, Events and the event page.
   - Create a free audio resource and assign it to a test performer.
   - Preview it.
   - Check that the stored file has no public URL.

**Rollback:**
- **Files:** restore the previous files.
- **Script 78:** restore guides from History, or reload the tables backed up in step 1.
- **Script 77:** the enum can be reverted only while no row uses the new values (see the script header).
- **Script 76:** drop the two nullable columns.

---

## 9. Interactive guided tours (added 2026-10-27)

### Why the tour icon and content were missing

These root causes were established in a live browser, with console and network checked:

1. **No page tours existed.** The only tour was a generic five-step first-login tour inside `help-center.js`. No page had a `data-tour` attribute.
2. **The (?) beside the title only opened the written guide.** Nothing started a tour from a page, and "Restart tour" was buried in the Help Center home.
3. **Step 1 matched any `<h1>`.** On `/student/consent` it circled "Required School Agreements" and called it "Your dashboard". The onboarding also ran on non-dashboard pages.
4. **Skip and Never show again did the same thing.** Both saved a permanent dismissal.
5. **The engine was fragile:**
   - it never scrolled to a target;
   - it never repositioned on scroll or resize;
   - it animated the ring between targets, so a tall target left a misleading frame;
   - it could sit underneath celebration alerts.

**Not the cause:** the tour scripts loaded, there were no JavaScript errors, and persistence calls returned 200. The CSRF header is added by `csrf.js`. Role filtering did not block it.

### What changed

**One engine,** `public/assets/js/tours.js` (`window.NatoTour`), loaded after `help-center.js` in the admin and parent layouts. `help-center.js` now hands its old tour over to it. It provides:

- a dark overlay with a spotlight on the real control;
- a white popup beside it, placed on the side with room and kept inside the screen;
- auto-scroll that waits until the target stops moving, and repositioning on scroll and resize;
- Previous, Next, Skip tour and Finish;
- keyboard support (→ ← Esc, focus kept in the popup), reduced motion and missing-target handling.

**Clicks are blocked while a tour runs.** The overlay absorbs clicks, so a tour can never trigger the highlighted button, submit a form or change a record.

**The tour icon:** a visible "? Guide" pill beside the page title. It opens a menu with:
- **Start guided tour,** or **Resume guided tour** when there is saved progress;
- **Restart tour;**
- **View written instructions,** which opens the existing Help Center guide.

Pages without a tour offer the Welcome tour and the written guide.

**Cross-page steps:**
- The tour says what will happen and shows Continue and Cancel.
- On Continue it saves `{tour, step, expected page}` in sessionStorage and follows a link already on the page; this is a plain GET.
- It resumes only when that page loads and the next target exists. Saved progress expires after 30 minutes.

**Onboarding:**
- It runs automatically only on a dashboard, and waits until celebration alerts are closed.
- **Skip** hides it for this browser session only.
- **Finish** and **Never show again** are saved on the server.
- Neither affects manual tours.
- **Reset for support:** Help Center → Restart tour. Adding `?tour=<id>` to a URL starts a tour.

### Tours and the controls they highlight

| Tour | Pages | Steps (real controls, `data-tour`) |
|---|---|---|
| Student Management | Students → Student 360° | Add Student `student-add` · Search and filters `student-search` · Student 360° `student-360` · Edit `student-edit` · (Continue to 360°) · Message `student-message` · Assign Event `student-assign-event` · Discount `student-discount` · Transfer `student-transfer` · Attendance `student-attendance` · Finish |
| Class Management | Classes → Class page | Add Class `class-add` · Edit/Duplicate menu `class-more` (copy **without** students) · Clone Center link (copy **with** students, billed) · Open class `class-open` · (Continue) · Enroll Student `class-enroll` · Overview `class-overview` · Assign School Resource `class-resource` · Mark Attendance `class-attendance` · Session Timeline `class-timeline` · Finish |
| Events | Events → Event page (Overview tab) | New Event `event-add` · Event card `event-open` · (Continue) · Add Performer `event-performers` · Team `event-team` (states that performer grouping is **not available**) · Budget without and with split `event-budget` · Existing resources `event-resources` · Add new resources `event-resources-tab` · Costumes and materials · Audio and video · Review `event-review` · Finish |
| Student form | Add / Edit Student | Details · Parent / Guardian · Enroll in Classes (create only) · Save |
| Class form | Add / Edit Class | Class Information · Schedule · Fee Structure · Save |
| Event form | Create / Edit Event | Name and type · Details · Save |
| Attendance | Attendance | Date picker · Mark/Edit (or "no class meets on this date") |
| Welcome (onboarding) | Any dashboard | Page title · Navigation · Search · Notifications · Help · Profile |

**Missing controls:** when a control does not exist (for example Discount or Transfer for a student with no active class, or no students yet), the tour shows a plain "not available here" note or skips the step. It never highlights nothing.

### Files

| Status | Files |
|---|---|
| **New** | `public/assets/js/tours.js` |
| **Modified** | `public/assets/js/help-center.js`, `public/assets/css/help.css`, `app/Views/layouts/admin.php`, `app/Views/layouts/parent.php` |
| **`data-tour` attributes on existing controls only** | `app/Views/partials/nav/topbar.php`, `app/Views/partials/nav/primary-rail.php`, `app/Views/admin/students/{index,view,form}.php`, `app/Views/admin/classes/{index,view,form}.php`, `app/Views/admin/school_events/{index,view,form}.php`, `app/Views/admin/attendance/index.php` |

No schema change. No new route.

### Known limitations

- **Step counts include the "Continue" and "Finish" steps,** so the Student tour shows "Step 6 of 11" on Send Message.
- **Students and parents get only the Welcome tour.** Their portals have no page tours.
- **A tour cannot open a menu or drawer for you,** because it never clicks. The Duplicate option is explained on the ⋮ button rather than shown open.
