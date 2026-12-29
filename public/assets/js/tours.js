/**
 * NATOPERA guided tours — one engine for page tours and first-login onboarding.
 *
 * WHY THIS FILE EXISTS
 * help-center.js used to carry a single, generic 5-step "first login" tour whose
 * first step matched ANY <h1> (so on /student/consent it circled "Required School
 * Agreements" and called it "Your dashboard"), never scrolled to a target, never
 * repositioned, and treated Skip exactly like Never-show-again. The (?) icon only
 * opened the written guide. Page-specific, interactive tours did not exist.
 *
 * WHAT IT DOES
 *  • Page tours (Students, Classes, Events, forms, Attendance) highlight the REAL
 *    controls, which carry data-tour="…" attributes in the views.
 *  • The (?) beside a page title opens a small menu: Start / Resume guided tour,
 *    Restart tour, View written instructions (the existing Help Center guide).
 *  • Cross-page steps ask first (Continue / Cancel), save {tour, step, expected
 *    page} in sessionStorage, and resume ONLY when that page loads and the next
 *    target exists. Navigation is always a plain GET to a link already on the
 *    page — a tour never submits a form or changes a record.
 *  • The spotlight sits over the page and swallows clicks, so a user cannot
 *    trigger the highlighted button by accident while the tour runs.
 *  • Onboarding runs automatically only on a dashboard. Skip hides it for this
 *    browser session; Finish and "Never show again" are saved to the server.
 *    Neither ever blocks a manual tour.
 *
 * Public API: window.NatoTour.{start(id, opts), stop(), maybeOnboard(), restartOnboarding(), tours}
 */
(function () {
  'use strict';

  var BASE = (window.NATO_HELP && window.NATO_HELP.base) || '';
  var STATE = 'natoTourState';
  var SKIPKEY = 'natoOnboardSkip';
  var REDUCED = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ── Page key (mirrors help_page_key() / help-center.js) ──────────────
  function pageKey() {
    var path = location.pathname || '';
    try {
      var bp = new URL(BASE || '/', location.origin).pathname;
      if (bp !== '/' && path.indexOf(bp) === 0) { path = path.slice(bp.length); }
    } catch (e) { }
    var segs = path.split('/').filter(function (s) { return s !== '' && !/^\d+$/.test(s) && s.length < 40; });
    if (!segs.length) { return 'dashboard'; }
    segs = segs.slice(0, 3);
    if (segs.length > 1 && segs[segs.length - 1] === 'index') { segs.pop(); }
    return segs.map(function (s) { return s.replace(/[^a-z0-9_-]/gi, '').toLowerCase().replace(/_/g, '-'); }).join('.');
  }

  function url(path) { return (BASE || '') + '/' + path.replace(/^\//, ''); }

  // ── Tour definitions ─────────────────────────────────────────────────
  // step: { page, sel, title, text, optional, missing, nav:{label, confirm, page} , final }
  var T = {};

  T.students = {
    title: 'Student Management',
    pages: { 'admin.students': 'admin/students', 'admin.students.view': null },
    steps: [
      {
        page: 'admin.students', sel: '[data-tour="student-add"]', title: 'Add Student',
        text: "This button lets you register a new student. Enter the student's details and parent/guardian information, complete the required fields, and save."
      },
      {
        page: 'admin.students', sel: '[data-tour="student-search"]', title: 'Search and filters',
        text: 'Use search and filters to find a student quickly.'
      },
      {
        page: 'admin.students', sel: '[data-tour="student-360"]', title: 'Student 360°',
        text: "Open Student 360° to review the student's available profile, parent details, class enrollment, attendance, payments, invoices, and other records."
      },
      {
        page: 'admin.students', sel: '[data-tour="student-edit"]', title: 'Edit Student',
        text: "Use Edit Student to update the student's information. Review your changes before saving."
      },
      {
        page: 'admin.students', sel: '[data-tour="student-360"]', title: 'Continue on Student 360°',
        text: "The next actions — message, event, discount, transfer and attendance — are on a student's 360° page. Continue opens the first student in this list. Nothing is changed.",
        missing: 'There are no students in this list yet, so the 360° steps cannot be shown. Add a student first, then restart the tour.',
        nav: { label: 'Continue', page: 'admin.students.view' }
      },
      {
        page: 'admin.students.view', sel: '[data-tour="student-message"]', title: 'Send Message',
        text: 'Use this action to contact the student or family through the communication options supported by NATOPERA.', optional: true
      },
      {
        page: 'admin.students.view', sel: '[data-tour="student-assign-event"]', title: 'Assign Event',
        text: 'Choose an event and assign the student, checking the event dates and existing assignment before confirming.'
      },
      {
        page: 'admin.students.view', sel: '[data-tour="student-discount"]', title: 'Add Discount',
        text: 'Review the applicable enrollment and billing rules before applying a discount. The discount is a percentage on this class enrolment and does not change an invoice that already exists.',
        missing: 'Discount appears on each class under Active Classes. This student has no active class, so there is nothing to discount here.'
      },
      {
        page: 'admin.students.view', sel: '[data-tour="student-transfer"]', title: 'Transfer Student',
        text: 'Transfer the student to the appropriate class, location, or semester using the available transfer workflow. Check the confirmation details before proceeding.',
        missing: 'Transfer appears on each class under Active Classes. This student has no active class to transfer from.'
      },
      {
        page: 'admin.students.view', sel: '[data-tour="student-attendance"]', title: 'Mark Attendance',
        text: 'Select the correct class and session before marking attendance. Day-to-day registers are taken per class on the Attendance page.'
      },
      {
        page: 'admin.students.view', final: true, title: 'Tour complete',
        text: 'You have completed the Student Management tour. You can restart it from the tour icon whenever you need help.'
      }
    ]
  };

  T.classes = {
    title: 'Class Management',
    pages: { 'admin.classes': 'admin/classes', 'admin.classes.view': null },
    steps: [
      {
        page: 'admin.classes', sel: '[data-tour="class-add"]', title: 'Add Class',
        text: 'Create a new class: name, location and semester, staff, schedule and fees. Nothing is billed until students are enrolled.'
      },
      {
        page: 'admin.classes', sel: '[data-tour="class-more"]', title: 'Edit or copy a class (without students)',
        text: 'This menu has Edit and Duplicate. Duplicate copies the schedule, Class Lead and fees into a semester you choose — WITHOUT students, attendance or payments, and without billing anyone.'
      },
      {
        page: 'admin.classes', sel: '[data-tour="nav-clone-center"], a[href$="/admin/academic"]', title: 'Copy a class with students',
        text: 'The Clone Center can also copy a class WITH its active students. That enrols them in the new class and bills each one immediately — use it only when you mean to roll students over.',
        optional: true
      },
      {
        page: 'admin.classes', sel: '[data-tour="class-open"]', title: 'Open Class Details',
        text: 'Click a class name to open its page: students, fees, schedule and quick actions. Continue opens the first class here. Nothing is changed.',
        missing: 'There are no classes in this list yet. Create one first, then restart the tour.',
        nav: { label: 'Continue', page: 'admin.classes.view' }
      },
      {
        page: 'admin.classes.view', sel: '[data-tour="class-enroll"]', title: 'Assign Students',
        text: 'Enroll Student opens the enrolment page for this class. Each enrolment raises a class-fee invoice and notifies the family, so check the discount before you confirm.'
      },
      {
        page: 'admin.classes.view', sel: '[data-tour="class-overview"]', title: 'Class details at a glance',
        text: 'Total students, attendance, due, assigned resources and upcoming events for this class.'
      },
      {
        page: 'admin.classes.view', sel: '[data-tour="class-resource"]', title: 'Assign products or resources',
        text: 'Give every student — or selected students — a costume, book or other resource. Purchases and rentals with a fee raise invoices.'
      },
      {
        page: 'admin.classes.view', sel: '[data-tour="class-attendance"]', title: 'Mark Attendance',
        text: "Opens today's register for this class. Mark each student Present, Absent, Late or Excused, then save."
      },
      {
        page: 'admin.classes.view', sel: '[data-tour="class-timeline"]', title: 'Review attendance and class information',
        text: 'Session Timeline shows what happened on any date. The Absence Tracker lists streaks and at-risk students across classes.', optional: true
      },
      {
        page: 'admin.classes.view', final: true, title: 'Tour complete',
        text: 'You have completed the Class Management tour. You can restart it from the tour icon whenever you need help.'
      }
    ]
  };

  T.events = {
    title: 'Events',
    pages: { 'admin.school-events': 'admin/school-events', 'admin.school-events.view': null },
    steps: [
      {
        page: 'admin.school-events', sel: '[data-tour="event-add"]', title: 'Create Event',
        text: 'Start a new recital, competition, workshop or Rangapravesam. Nothing is billed and no family is notified until you add performers or expenses.'
      },
      {
        page: 'admin.school-events', sel: '[data-tour="event-open"]', title: 'Enter event information',
        text: 'On the event form, Event Name and Type are required; venue, date, times and description are optional. Each event card shows that information. Continue opens this event. Nothing is changed.',
        missing: 'There are no events yet. Create one with New Event, then restart the tour.',
        nav: { label: 'Continue', page: 'admin.school-events.view' }
      },
      {
        page: 'admin.school-events.view', sel: '[data-tour="event-performers"]', title: 'Add Performers',
        text: 'Pick one or many students (or type a guest name) to build the lineup. Each student and family is told they are registered. No invoice is raised.'
      },
      {
        page: 'admin.school-events.view', sel: '[data-tour="event-team"]', title: 'Team',
        text: 'The Team is the organising crew — staff or external helpers with a role and phone. Grouping performers into teams is NOT available; use the Performance name and Order on the lineup instead.'
      },
      {
        page: 'admin.school-events.view', sel: '[data-tour="event-budget"]', title: 'Budget without a split',
        text: 'Add Budget Item with “School Expense”: the school pays the vendor and no student is charged. Record vendor payments on the line afterwards.'
      },
      {
        page: 'admin.school-events.view', sel: '[data-tour="event-budget"]', title: 'Budget with a split',
        text: '“Split Among Performers” (School Admins only) divides the Actual amount equally among eligible student performers and invoices each of them the moment you save. Guests and cancelled performers are never charged.'
      },
      {
        page: 'admin.school-events.view', sel: '[data-tour="event-resources"]', title: 'Select existing resources',
        text: 'Assign Resource gives performers something already in School Resources. Filter by Costume, Material, Audio or Video and tick the performers.'
      },
      {
        page: 'admin.school-events.view', sel: '[data-tour="event-resources-tab"]', title: 'Add new resources',
        text: 'On the Resources tab, “+ Add New” creates a costume, material, audio or video resource and brings you straight back here to assign it.'
      },
      {
        page: 'admin.school-events.view', sel: '[data-tour="event-resources"]', title: 'Costumes and materials',
        text: 'Physical items are sold or rented using the resource’s own rules: purchases and fee-paying rentals raise invoices, rentals get a return date. Stock is not reduced when assigning to an event.'
      },
      {
        page: 'admin.school-events.view', sel: '[data-tour="event-resources-tab"]', title: 'Audio and video',
        text: 'Audio and video are shared files: one copy per performer, no stock and no return. A free file is shared without an invoice; a priced one is invoiced and unlocks once paid. Use Preview to check it first.'
      },
      {
        page: 'admin.school-events.view', sel: '[data-tour="event-review"]', title: 'Review assignments',
        text: 'Counts for performers, team, checklist, budget items and resource assignments. Open each tab to review the details.'
      },
      {
        page: 'admin.school-events.view', final: true, title: 'Tour complete',
        text: 'You have completed the Events tour. You can restart it from the tour icon whenever you need help.'
      }
    ],
    // Quick actions live on the Overview tab only.
    prepare: function () {
      if (pageKey() === 'admin.school-events.view' && /[?&]tab=(?!overview)/.test(location.search)) {
        return { text: 'This tour follows the Overview tab. Switch to it now?', href: location.pathname };
      }
      return null;
    }
  };

  T['student-form'] = {
    title: 'Student form',
    pages: { 'admin.students.create': null, 'admin.students.edit': null },
    steps: [
      {
        sel: '[data-tour="student-form-details"]', title: 'Student Details',
        text: 'First Name, Date of Birth and Grade / Class are required. Leave Student Login ID blank to generate one; set a password of at least 6 characters.'
      },
      {
        sel: '[data-tour="student-form-parent"]', title: 'Parent / Guardian',
        text: "The Parent Email links the child to the family's parent portal and receives the welcome email with the login details."
      },
      {
        sel: '[data-tour="student-form-enroll"]', title: 'Enroll in Classes', optional: true,
        text: 'Optional. Each ticked class enrols the student and raises a class-fee invoice.'
      },
      {
        sel: '[data-tour="student-form-save"]', title: 'Save',
        text: 'Review the form, then save. Nothing is stored until you click this button.'
      }
    ]
  };

  T['class-form'] = {
    title: 'Class form',
    pages: { 'admin.classes.create': null, 'admin.classes.edit': null },
    steps: [
      {
        sel: '[data-tour="class-form-info"]', title: 'Class Information',
        text: 'Class Name is required. Choose a location, then the semester, and add staff — only one Class Lead.'
      },
      {
        sel: '[data-tour="class-form-schedule"]', title: 'Schedule',
        text: 'Class days, start and end dates and times decide when the class appears on the Attendance page. Capacity is shown but not enforced.'
      },
      {
        sel: '[data-tour="class-form-fees"]', title: 'Fee Structure',
        text: 'Class Fee is required. Changing it later re-prices only unpaid invoices; paid ones never change.'
      },
      {
        sel: '[data-tour="class-form-save"]', title: 'Save',
        text: 'Save the class. On edit, Save & Send Notification also emails enrolled families.'
      }
    ]
  };

  T['event-form'] = {
    title: 'Event form',
    pages: { 'admin.school-events.create': null, 'admin.school-events.edit': null },
    steps: [
      {
        sel: '[data-tour="event-form-name"]', title: 'Name and type',
        text: 'Event Name and Type are required.'
      },
      {
        sel: '[data-tour="event-form-details"]', title: 'Event details',
        text: 'Venue, date, start and end time and description are optional and can be added later.'
      },
      {
        sel: '[data-tour="event-form-save"]', title: 'Save',
        text: 'Save the event. You can then add performers, team, budget and resources from the event page.'
      }
    ]
  };

  T.attendance = {
    title: 'Attendance',
    pages: { 'admin.school-attendance': null },
    steps: [
      {
        sel: '[data-tour="attendance-date"]', title: 'Pick the date',
        text: 'Choose the day. Only classes that meet that weekday, inside their dates, with a Class Lead and an active semester and location are listed.'
      },
      {
        sel: '[data-tour="attendance-mark"]', title: 'Mark or edit',
        text: "Opens the register for that class and date. Unmarked students are saved as Present; saving replaces that day's register.",
        missing: 'No class meets on this date. Use the arrows to move to a teaching day.'
      },
      { final: true, title: 'Tour complete', text: 'You can restart this tour from the tour icon whenever you need help.' }
    ]
  };

  T.first_login = {
    title: 'Welcome',
    onboarding: true,
    steps: [
      { sel: '[data-tour="page-title"]', title: 'Your dashboard', text: 'Your starting point — a summary of what needs attention today.' },
      { sel: '[data-tour="sidebar"]', title: 'Navigation', text: 'Move between sections of NATOPERA from here.', optional: true },
      { sel: '[data-tour="search"]', title: 'Search', text: 'Find pages and actions quickly. Shortcut: ⌘K / Ctrl+K.', optional: true },
      { sel: '[data-tour="notifications"]', title: 'Notifications', text: 'Alerts about payments, attendance and messages appear here.', optional: true },
      { sel: '[data-tour="help"]', title: 'Help, any time', text: 'Open the Help Center whenever you need a guide. On most pages, the (?) beside the title also starts a guided tour.', optional: true },
      { sel: '[data-tour="profile"]', title: 'Your profile', text: 'Account settings and sign out.', optional: true }
    ]
  };

  // Which tour belongs to the current page
  function tourForPage(key) {
    for (var id in T) {
      if (T[id].onboarding) { continue; }
      if (Object.prototype.hasOwnProperty.call(T[id].pages, key)) { return id; }
    }
    return null;
  }

  // ── Session state (cross-page) ───────────────────────────────────────
  function getState() {
    try {
      var s = JSON.parse(sessionStorage.getItem(STATE) || 'null');
      if (s && Date.now() - s.at > 30 * 60 * 1000) { sessionStorage.removeItem(STATE); return null; }
      return s;
    } catch (e) { return null; }
  }
  function setState(s) { try { s.at = Date.now(); sessionStorage.setItem(STATE, JSON.stringify(s)); } catch (e) { } }
  function clearState() { try { sessionStorage.removeItem(STATE); } catch (e) { } }

  // ── Engine ───────────────────────────────────────────────────────────
  var cur = null;     // { id, tour, steps, idx, el }
  var ui = null;
  var lastFocus = null;

  function visibleEl(sel) {
    if (!sel) { return null; }
    var list = document.querySelectorAll(sel);
    for (var i = 0; i < list.length; i++) {
      var r = list[i].getBoundingClientRect(), cs = getComputedStyle(list[i]);
      if (r.width > 0 && r.height > 0 && cs.visibility !== 'hidden' && !list[i].closest('[hidden]')) { return list[i]; }
    }
    return null;
  }

  function build() {
    var w = document.createElement('div');
    w.className = 'help-tour nt-tour';
    w.innerHTML =
      '<div class="help-tour-mask"></div>' +
      '<div class="help-tour-ring" aria-hidden="true"></div>' +
      '<div class="help-tour-pop nt-pop" role="dialog" aria-modal="true" aria-labelledby="ntTitle" aria-describedby="ntText" tabindex="-1">' +
      '<p class="help-tour-step" id="ntStep"></p>' +
      '<h3 class="help-tour-t" id="ntTitle"></h3>' +
      '<p class="help-tour-x" id="ntText"></p>' +
      '<div class="nt-ft">' +
      '<div class="nt-ft-l">' +
      '<button type="button" class="ds-btn ds-btn-light ds-btn-sm" data-nt="skip">Skip tour</button>' +
      '<button type="button" class="help-tour-never" data-nt="never" hidden>Never show again</button>' +
      '</div>' +
      '<div class="nt-ft-r">' +
      '<button type="button" class="ds-btn ds-btn-light ds-btn-sm" data-nt="prev">Previous</button>' +
      '<button type="button" class="ds-btn ds-btn-primary ds-btn-sm" data-nt="next">Next</button>' +
      '</div>' +
      '</div>' +
      '<button type="button" class="nt-x" data-nt="exit" aria-label="Exit tour"><i class="ri-close-line" aria-hidden="true"></i></button>' +
      '</div>';
    document.body.appendChild(w);
    ui = {
      wrap: w, ring: w.querySelector('.help-tour-ring'), pop: w.querySelector('.nt-pop'),
      step: w.querySelector('#ntStep'), title: w.querySelector('#ntTitle'), text: w.querySelector('#ntText'),
      prev: w.querySelector('[data-nt="prev"]'), next: w.querySelector('[data-nt="next"]'),
      skip: w.querySelector('[data-nt="skip"]'), never: w.querySelector('[data-nt="never"]')
    };
    w.addEventListener('click', function (e) {
      var b = e.target.closest('[data-nt]');
      if (!b) { return; }   // clicks on the mask do nothing — the page underneath is never triggered
      var a = b.getAttribute('data-nt');
      if (a === 'next') { next(); }
      else if (a === 'prev') { prev(); }
      else if (a === 'skip' || a === 'exit') { finish('skip'); }
      else if (a === 'never') { finish('never'); }
    });
    w.addEventListener('keydown', onKey);
    window.addEventListener('resize', reposition);
    window.addEventListener('scroll', reposition, true);
    if (window.visualViewport) { window.visualViewport.addEventListener('resize', reposition); }
  }

  function destroy() {
    if (!ui) { return; }
    window.removeEventListener('resize', reposition);
    window.removeEventListener('scroll', reposition, true);
    if (window.visualViewport) { window.visualViewport.removeEventListener('resize', reposition); }
    ui.wrap.remove(); ui = null;
    document.documentElement.classList.remove('nt-open');
    if (lastFocus && document.contains(lastFocus)) { try { lastFocus.focus(); } catch (e) { } }
  }

  function onKey(e) {
    if (e.key === 'Escape') { e.preventDefault(); finish('skip'); return; }
    if (e.key === 'ArrowRight') { e.preventDefault(); next(); return; }
    if (e.key === 'ArrowLeft') { e.preventDefault(); prev(); return; }
    if (e.key === 'Tab') {   // keep focus inside the popup
      var f = Array.prototype.filter.call(ui.pop.querySelectorAll('button'), function (b) { return !b.hidden && b.offsetParent !== null; });
      if (!f.length) { return; }
      var i = f.indexOf(document.activeElement);
      if (e.shiftKey && (i <= 0)) { e.preventDefault(); f[f.length - 1].focus(); }
      else if (!e.shiftKey && i === f.length - 1) { e.preventDefault(); f[0].focus(); }
    }
  }

  /** Steps usable on THIS page (other pages' steps stay in the list for numbering). */
  function start(id, opts) {
    opts = opts || {};
    var tour = T[id];
    if (!tour) { return false; }
    stop(true);

    var steps = tour.steps;
    var here = pageKey();
    var idx = typeof opts.step === 'number' ? opts.step : -1;

    if (idx < 0) {
      // Begin at the first step that belongs to this page (or step 0 for single-page tours).
      idx = 0;
      for (var i = 0; i < steps.length; i++) { if (!steps[i].page || steps[i].page === here) { idx = i; break; } }
      if (steps[idx].page && steps[idx].page !== here) { idx = 0; }
    }

    // Starting a multi-page tour away from its first page: offer to go there.
    if (opts.fromStart && steps[0].page === here) { idx = 0; }
    if (opts.fromStart && steps[0].page && steps[0].page !== here && tour.pages[steps[0].page]) {
      cur = { id: id, tour: tour, steps: steps, idx: 0 };
      lastFocus = document.activeElement;
      build();
      confirmNav('This tour starts on the ' + tour.title.replace(/ Management$/, '') + ' list. Go there now? Nothing on this page is changed.',
        url(tour.pages[steps[0].page]), { id: id, step: 0, expect: steps[0].page });
      return true;
    }

    if (tour.prepare) {
      var p = tour.prepare();
      if (p) {
        cur = { id: id, tour: tour, steps: steps, idx: idx };
        lastFocus = document.activeElement;
        build();
        confirmNav(p.text, p.href, { id: id, step: idx, expect: here });
        return true;
      }
    }

    cur = { id: id, tour: tour, steps: steps, idx: idx };
    lastFocus = document.activeElement;
    build();
    document.documentElement.classList.add('nt-open');
    show(1);
    return true;
  }

  function stop(silent) { destroy(); cur = null; if (!silent) { clearState(); } }

  function next() {
    if (!cur) { return; }
    if (cur.navOverride && cur.navHref) {   // confirmed "go to another page"
      setState(cur.navOverride); ui.next.disabled = true; location.href = cur.navHref; return;
    }
    var s = cur.steps[cur.idx];
    if (s.nav && cur.navHref) {   // cross-page step: save, then go
      setState({ id: cur.id, step: cur.idx + 1, expect: s.nav.page });
      ui.next.disabled = true;
      location.href = cur.navHref;
      return;
    }
    if (s.final || cur.idx >= cur.steps.length - 1) { finish('done'); return; }
    cur.idx++; show(1);
  }

  function prev() {
    if (!cur || cur.idx === 0) { return; }
    var target = cur.idx - 1;
    // Never step back onto another page's step — stop at the first step of this page.
    while (target >= 0 && cur.steps[target].page && cur.steps[target].page !== pageKey()) { target--; }
    if (target < 0) { return; }
    cur.idx = target; show(-1);
  }

  function stepNumber() {
    var total = cur.steps.length;
    return 'Step ' + (cur.idx + 1) + ' of ' + total;
  }

  /** Render the current step; dir = +1/-1 for skipping optional/missing steps. */
  function show(dir) {
    var s = cur.steps[cur.idx];
    cur.navHref = null;

    // A step for another page (only reachable via an explicit nav step) → stop here.
    if (s.page && s.page !== pageKey()) { finish('skip'); return; }

    var el = s.final ? null : visibleEl(s.sel);
    if (!el && !s.final && !s.missing) {
      // Optional or absent control: skip it, never highlight nothing.
      var n = cur.idx + dir;
      if (n < 0 || n >= cur.steps.length) { finish(dir > 0 ? 'done' : 'skip'); return; }
      cur.idx = n; show(dir); return;
    }

    cur.el = el;
    ui.step.textContent = s.final ? 'Finish' : stepNumber();
    ui.title.textContent = s.title;
    ui.text.textContent = el || s.final ? s.text : s.missing;

    var firstHere = cur.idx === 0 || (cur.steps[cur.idx - 1].page && cur.steps[cur.idx - 1].page !== pageKey());
    ui.prev.hidden = firstHere;
    ui.never.hidden = !cur.tour.onboarding;
    ui.skip.hidden = !!s.final;

    var isLast = s.final || cur.idx === cur.steps.length - 1;
    if (s.nav && el) {
      cur.navHref = el.getAttribute('href') || (el.closest('a') && el.closest('a').getAttribute('href'));
      ui.next.textContent = cur.navHref ? s.nav.label : 'Next';
      ui.skip.textContent = 'Cancel';
    } else if (s.nav && !el) {
      ui.next.textContent = 'Finish';      // nothing to navigate to — the tour ends here
      cur.idx = cur.steps.length - 1;
      ui.skip.hidden = true;
    } else {
      ui.next.textContent = isLast ? 'Finish' : 'Next';
      ui.skip.textContent = 'Skip tour';
    }

    ui.wrap.classList.toggle('nt-center', !el);
    if (el) {
      scrollToEl(el, function () { place(); focusPop(); });
    } else {
      place(); focusPop();
    }
  }

  function focusPop() {
    if (!ui) { return; }
    try { ui.next.focus({ preventScroll: true }); } catch (e) { ui.next.focus(); }
  }

  function scrollToEl(el, done) {
    var r = el.getBoundingClientRect(), vh = window.innerHeight, vw = window.innerWidth;
    var inView = r.top >= 70 && r.bottom <= vh - 20 && r.left >= 0 && r.right <= vw;
    if (inView) { done(); return; }
    el.scrollIntoView({ block: 'center', inline: 'nearest', behavior: REDUCED ? 'auto' : 'smooth' });
    // Wait until the target has stopped moving (smooth scroll length varies), max ~1.5 s.
    var last = null, still = 0, t0 = Date.now();
    (function poll() {
      var r2 = el.getBoundingClientRect(), k = Math.round(r2.top) + ':' + Math.round(r2.left);
      still = (k === last) ? still + 1 : 0; last = k;
      if (still >= 3 || Date.now() - t0 > 1500) { done(); return; }
      requestAnimationFrame(poll);
    })();
  }

  var rafId = 0;
  function reposition() {
    if (!ui) { return; }
    cancelAnimationFrame(rafId);
    rafId = requestAnimationFrame(place);
  }

  /** Ring around the target; popup on the side with the most room, clamped to the viewport. */
  function place() {
    if (!ui) { return; }
    var vw = window.innerWidth, vh = window.innerHeight, m = 12, gap = 14, pad = 6;
    var pop = ui.pop;
    pop.style.left = '0px'; pop.style.top = '0px';
    var pw = pop.offsetWidth, ph = pop.offsetHeight;

    if (!cur.el || !document.contains(cur.el)) {
      ui.ring.style.display = 'none';
      pop.style.left = Math.max(m, (vw - pw) / 2) + 'px';
      pop.style.top = Math.max(m, (vh - ph) / 2) + 'px';
      return;
    }
    ui.ring.style.display = '';
    var r = cur.el.getBoundingClientRect();
    // Very tall targets (e.g. the sidebar) are clipped so the ring stays on screen.
    var top = Math.max(r.top - pad, 4), bottom = Math.min(r.bottom + pad, vh - 4);
    var left = Math.max(r.left - pad, 4), right = Math.min(r.right + pad, vw - 4);
    ui.ring.style.top = top + 'px'; ui.ring.style.left = left + 'px';
    ui.ring.style.width = Math.max(0, right - left) + 'px'; ui.ring.style.height = Math.max(0, bottom - top) + 'px';

    var cx = Math.min(Math.max((left + right) / 2 - pw / 2, m), vw - pw - m);
    var cy = Math.min(Math.max((top + bottom) / 2 - ph / 2, m), vh - ph - m);
    var opts = [
      { side: 'bottom', x: Math.min(Math.max(left, m), vw - pw - m), y: bottom + gap, ok: bottom + gap + ph <= vh - m },
      { side: 'top', x: Math.min(Math.max(left, m), vw - pw - m), y: top - gap - ph, ok: top - gap - ph >= m },
      { side: 'right', x: right + gap, y: cy, ok: right + gap + pw <= vw - m },
      { side: 'left', x: left - gap - pw, y: cy, ok: left - gap - pw >= m }
    ];
    var pick = null;
    for (var i = 0; i < opts.length; i++) { if (opts[i].ok) { pick = opts[i]; break; } }
    if (!pick) {   // no side fits (phones, huge targets): pin to the bottom or top edge, away from the target
      var below = vh - bottom, above = top;
      pick = { side: 'edge', x: Math.max(m, (vw - pw) / 2), y: below >= above ? vh - ph - m : m };
    }
    pop.style.left = Math.round(pick.x) + 'px';
    pop.style.top = Math.round(pick.y) + 'px';
    pop.setAttribute('data-side', pick.side);
    if (pick.side === 'bottom' || pick.side === 'top') {
      pop.style.setProperty('--nt-arrow', Math.round(Math.min(Math.max((left + right) / 2 - pick.x, 18), pw - 18)) + 'px');
    }
  }

  function confirmNav(text, href, state) {
    ui.wrap.classList.add('nt-center');
    ui.ring.style.display = 'none';
    ui.step.textContent = cur.tour.title;
    ui.title.textContent = 'Go to another page?';
    ui.text.textContent = text;
    ui.prev.hidden = true; ui.never.hidden = true; ui.skip.hidden = false;
    ui.skip.textContent = 'Cancel';
    ui.next.textContent = 'Continue';
    cur.el = null;
    cur.navHref = href;
    cur.navOverride = state;   // next() saves this state and navigates
    document.documentElement.classList.add('nt-open');
    place(); focusPop();
  }

  function finish(how) {
    var t = cur && cur.tour, id = cur && cur.id;
    stop(false);
    if (t && t.onboarding) {
      if (how === 'skip') { try { sessionStorage.setItem(SKIPKEY, '1'); } catch (e) { } }
      else { saveOnboarding(how === 'never'); }
    }
    if (id && how === 'done') { announce('Tour complete.'); }
  }

  function announce(msg) {
    var a = document.getElementById('ntLive');
    if (!a) { a = document.createElement('div'); a.id = 'ntLive'; a.className = 'visually-hidden'; a.setAttribute('aria-live', 'polite'); document.body.appendChild(a); }
    a.textContent = msg;
  }

  // ── Onboarding persistence (server: /help/tour/*) ────────────────────
  function post(path, data) {
    var fd = new FormData();
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    return fetch(BASE + path, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
  }
  function saveOnboarding(never) {
    var d = { key: 'first_login' }; if (never) { d.skipped = '1'; }
    post('/help/tour/complete', d).catch(function () { });
  }
  function maybeOnboard() {
    // Only on a dashboard — never on consent, forms or record pages.
    if (!/(^|\.)dashboard$/.test(pageKey())) { return; }
    try { if (sessionStorage.getItem(SKIPKEY)) { return; } } catch (e) { }
    if (getState()) { return; }   // a page tour is mid-flight
    fetch(BASE + '/help/tour/status', { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) { if (d && d.show) { whenQuiet(function () { if (!cur) { start('first_login'); } }); } })
      .catch(function () { });
  }
  /** Run fn once no celebration / alert overlay is on screen (they would cover the welcome tour). */
  function whenQuiet(fn) {
    var t0 = Date.now();
    (function check() {
      var busy = Array.prototype.some.call(document.querySelectorAll('.ncf-overlay, .modal.show, .ov.open'), function (e) {
        var r = e.getBoundingClientRect(); return r.width > 0 && r.height > 0;
      });
      if (!busy && window.NatoCelebrate && typeof window.NatoCelebrate.isBusy === 'function') { busy = window.NatoCelebrate.isBusy(); }
      if (!busy) {
        // Re-check after the settle delay: the next queued card may appear in between.
        setTimeout(function () {
          var again = window.NatoCelebrate && typeof window.NatoCelebrate.isBusy === 'function' && window.NatoCelebrate.isBusy();
          if (again || document.querySelector('.ncf-overlay')) { setTimeout(check, 600); } else { fn(); }
        }, 700);
        return;
      }
      if (Date.now() - t0 < 60000) { setTimeout(check, 600); }
    })();
  }

  function restartOnboarding() {
    try { sessionStorage.removeItem(SKIPKEY); } catch (e) { }
    return post('/help/tour/restart', { key: 'first_login' }).then(function () { start('first_login'); }).catch(function () { start('first_login'); });
  }

  // ── (?) menu beside the page title ───────────────────────────────────
  var menu = null;
  function closeMenu() { if (menu) { menu.remove(); menu = null; } }

  function openMenu(btn) {
    closeMenu();
    var key = pageKey(), id = tourForPage(key), st = getState();
    var written = btn.getAttribute('data-help-page') || key;
    var resumable = id && st && st.id === id && st.expect === key;

    menu = document.createElement('div');
    menu.className = 'nt-menu';
    menu.setAttribute('role', 'menu');
    var html = '';
    if (id) {
      html += '<button type="button" role="menuitem" data-ntm="start"><i class="ri-play-circle-line"></i><span>' +
        (resumable ? 'Resume guided tour' : 'Start guided tour') + '<small>' + T[id].title + '</small></span></button>';
      html += '<button type="button" role="menuitem" data-ntm="restart"><i class="ri-restart-line"></i><span>Restart tour<small>From step 1</small></span></button>';
    } else {
      html += '<button type="button" role="menuitem" data-ntm="welcome"><i class="ri-compass-3-line"></i><span>Welcome tour<small>The basics of NATOPERA</small></span></button>';
    }
    html += '<button type="button" role="menuitem" data-help-page="' + written.replace(/"/g, '') + '" data-ntm="written"><i class="ri-book-open-line"></i><span>View written instructions<small>Step-by-step guide</small></span></button>';
    menu.innerHTML = html;
    document.body.appendChild(menu);

    var r = btn.getBoundingClientRect(), mw = menu.offsetWidth, mh = menu.offsetHeight;
    var x = Math.min(Math.max(8, r.left), window.innerWidth - mw - 8);
    var y = r.bottom + 8 + mh > window.innerHeight - 8 ? Math.max(8, r.top - mh - 8) : r.bottom + 8;
    menu.style.left = x + 'px'; menu.style.top = y + 'px';
    btn.setAttribute('aria-expanded', 'true');
    var first = menu.querySelector('button'); if (first) { first.focus(); }

    menu.addEventListener('click', function (e) {
      var b = e.target.closest('[data-ntm]'); if (!b) { return; }
      var a = b.getAttribute('data-ntm');
      btn.setAttribute('aria-expanded', 'false');
      if (a === 'written') { closeMenu(); return; }     // help-center.js opens the guide (data-help-page)
      closeMenu();
      if (a === 'start') { if (resumable) { start(id, { step: st.step }); clearState(); } else { start(id, {}); } }
      if (a === 'restart') { clearState(); start(id, { fromStart: true, step: 0 }); }
      if (a === 'welcome') { start('first_login'); }
    });
    menu.addEventListener('keydown', function (e) {
      var items = Array.prototype.slice.call(menu.querySelectorAll('button')), i = items.indexOf(document.activeElement);
      if (e.key === 'Escape') { closeMenu(); btn.focus(); }
      if (e.key === 'ArrowDown') { e.preventDefault(); items[(i + 1) % items.length].focus(); }
      if (e.key === 'ArrowUp') { e.preventDefault(); items[(i - 1 + items.length) % items.length].focus(); }
    });
  }

  // Capture phase: the (?) opens the tour menu instead of jumping straight to the written guide.
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.help-page-btn');
    if (btn) {
      e.preventDefault(); e.stopPropagation();
      if (menu) { closeMenu(); btn.setAttribute('aria-expanded', 'false'); } else { openMenu(btn); }
      return;
    }
    if (menu && !e.target.closest('.nt-menu')) { closeMenu(); }
  }, true);

  // ── Boot ─────────────────────────────────────────────────────────────
  function boot() {
    Array.prototype.forEach.call(document.querySelectorAll('.help-page-btn'), function (b) {
      b.setAttribute('aria-haspopup', 'menu'); b.setAttribute('aria-expanded', 'false');
      b.setAttribute('title', 'Guided tour & help'); b.setAttribute('aria-label', 'Guided tour and help for this page');
    });

    var key = pageKey(), st = getState();
    if (st) {
      if (st.expect === key && T[st.id]) {
        clearState();
        // Resume only if the destination's first usable target is really here.
        setTimeout(function () { start(st.id, { step: st.step }); }, 600);
        return;
      }
      // Not the destination (user went elsewhere): keep the state; it expires by itself.
    }
    var m = /[?&]tour=([a-z_-]+)/.exec(location.search);
    if (m && T[m[1]]) { setTimeout(function () { start(m[1], {}); }, 600); return; }
    maybeOnboard();
  }

  // help-center.js injects the auto (?) on DOM ready; boot after it.
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { setTimeout(boot, 0); }); }
  else { setTimeout(boot, 0); }

  window.NatoTour = { start: start, stop: function () { stop(false); }, maybeOnboard: maybeOnboard, restartOnboarding: restartOnboarding, tours: T, pageKey: pageKey };
})();
