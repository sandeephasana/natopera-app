/*
 * NATOPERA — Smart Celebrations & Real-Time Action Alerts (V1.2.000)
 *
 * ONE shared celebration manager for every portal (admin / teacher / student /
 * parent / rental affiliate). Presentation only — it never changes data; the
 * server (App\Services\CelebrationService) decides who gets what, strictly
 * after the business operation succeeded, and this file renders it.
 *
 * Levels
 *   full   full-screen paper-confetti blast + centred success panel. The
 *          particle layer and the host are pointer-events:none — the page
 *          underneath stays usable; only the panel is interactive. No dark
 *          backdrop. Stays until dismissed or the workflow navigates away.
 *   burst  short (≈1–2 s) themed particle burst + non-blocking banner card
 *   toast  enhanced success toast, no particles
 *
 * Themes (particle sets): paper (rectangles + streamers), stars (⭐✨),
 * clap (👏), thumbs (👍 + paper), mini (a few paper pieces), none.
 *
 * Also: real-time ACTION ALERTS — new unread nato_notifications rows are
 * surfaced as clickable toasts while the tab is visible (20 s polling plus an
 * immediate poll on tab focus; near-real-time, not a socket), and the bell
 * badge is kept fresh. Click → marks read and follows the notification's link.
 *
 * Duplicate prevention: every celebration is acknowledged on the server the
 * moment it is handed to the UI (a refresh never replays it), ids shown in
 * this tab are remembered in sessionStorage, client-triggered items are keyed,
 * and alerts are keyed off the highest notification id already seen.
 *
 * Accessibility: panels are dialogs with focus management + Esc; everything is
 * keyboard-dismissable; an aria-live region announces each celebration;
 * prefers-reduced-motion disables particles and motion; "Turn off confetti" is
 * a persistent per-browser preference. No sound.
 *
 * Do-not-interrupt: a burst that arrives while the user is typing in a form
 * field is held until they leave the field (and after 90 s falls back to a toast).
 *
 * Vanilla JS, no dependencies. Boot config comes from window.NATO_CELEBRATE
 * (partials/celebrate.php). Public API: window.NatoCelebrate (+ aliases
 * window.CelebrationManager.show(type, data) and window.showCelebration(type, message, options)).
 */
(function () {
  'use strict';
  if (window.NatoCelebrate && window.NatoCelebrate.__init) return;

  var cfg = window.NATO_CELEBRATE || {};
  var isPublic = !cfg.pendingUrl;
  var reduceMQ = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;

  function reduced() { return !!(reduceMQ && reduceMQ.matches); }
  function store(get, key, val) {
    try {
      if (get) return window.localStorage.getItem(key);
      if (val === null) window.localStorage.removeItem(key); else window.localStorage.setItem(key, val);
    } catch (e) { return null; }
    return null;
  }
  function isQuiet() { return store(true, 'nato_celebrate_quiet') === '1'; }
  function setQuiet(on) { store(false, 'nato_celebrate_quiet', on ? '1' : null); }
  function noMotion() { return reduced() || isQuiet(); }

  var LEVEL_RANK = { full: 3, burst: 2, toast: 1 };
  var ICON_RE = /^[a-z0-9-]+$/i;
  function safeIcon(ic, fallback) { return (ic && ICON_RE.test(ic)) ? ic : fallback; }
  function safeUrl(u) {
    if (!u) return '';
    try { var x = new URL(u, window.location.href); return /^https?:$/.test(x.protocol) ? x.href : ''; } catch (e) { return ''; }
  }
  function money(n) {
    n = Number(n);
    if (!isFinite(n)) return '';
    return '$' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }

  /* Size + place a position:fixed element on the VISUAL viewport. On phones the
     layout viewport can be larger than what is actually visible (wide content,
     pinch-zoom, on-screen keyboard), and `inset: 0` would then anchor a bottom
     sheet below the screen. Re-applied while the element lives. */
  var vv = window.visualViewport || null;
  function vpBox() {
    return vv ? { x: vv.offsetLeft, y: vv.offsetTop, w: vv.width, h: vv.height }
              : { x: 0, y: 0, w: window.innerWidth, h: window.innerHeight };
  }
  var fitted = [];
  function fit(node) {
    var b = vpBox();
    node.style.left = b.x + 'px'; node.style.top = b.y + 'px';
    node.style.width = b.w + 'px'; node.style.height = b.h + 'px';
    node.style.right = 'auto'; node.style.bottom = 'auto';
  }
  function keepFit(node) { fit(node); if (fitted.indexOf(node) < 0) fitted.push(node); }
  function refit() { fitted = fitted.filter(function (n) { return n.isConnected; }); fitted.forEach(fit); if (canvas) sizeCanvas(); }
  if (vv) { vv.addEventListener('resize', refit); vv.addEventListener('scroll', refit); }
  window.addEventListener('resize', refit);

  /* ── Screen-reader announcements ─────────────────────────────────────── */
  var live = null;
  function announce(text) {
    if (!live) { live = el('div', 'ncf-sr'); live.setAttribute('aria-live', 'polite'); live.setAttribute('role', 'status'); document.body.appendChild(live); }
    live.textContent = '';
    setTimeout(function () { live.textContent = text; }, 40);
  }

  /* ════════════════════════════════════════════════════════════════════════
     Particle engine — one canvas, requestAnimationFrame, plain objects.
     Shapes: rect (paper / streamer), star, emoji. Stops itself when every
     piece has left the viewport or the max duration passed, and whenever the
     tab is hidden.
     ════════════════════════════════════════════════════════════════════════ */
  var COLORS = ['#0ea5e9', '#38bdf8', '#7dd3fc', '#f59e0b', '#fbbf24', '#64748b', '#94a3b8', '#10b981', '#34d399', '#0ea5e9', '#f97316'];
  var STAR_COLORS = ['#fbbf24', '#f59e0b', '#fde68a', '#38bdf8', '#7dd3fc', '#fff7ed'];
  var EMOJI_FONT = '"Apple Color Emoji","Segoe UI Emoji","Noto Color Emoji",sans-serif';
  var canvas = null, ctx = null, pieces = [], spawners = [], raf = 0, lastT = 0, endAt = 0, W = 0, H = 0, DPR = 1;

  function ensureCanvas() {
    if (canvas) return;
    canvas = document.createElement('canvas');
    canvas.className = 'ncf-canvas';
    canvas.setAttribute('aria-hidden', 'true');
    document.body.appendChild(canvas);
    ctx = canvas.getContext('2d');
    sizeCanvas();
  }
  function sizeCanvas() {
    if (!canvas) return;
    var b = vpBox();
    W = Math.max(1, Math.round(b.w)); H = Math.max(1, Math.round(b.h));
    DPR = Math.min(2, window.devicePixelRatio || 1);
    fit(canvas);
    canvas.width = Math.floor(W * DPR); canvas.height = Math.floor(H * DPR);
    ctx.setTransform(DPR, 0, 0, DPR, 0, 0);
  }
  function destroyCanvas() {
    if (raf) cancelAnimationFrame(raf);
    raf = 0; pieces = []; spawners = [];
    if (canvas) { canvas.remove(); canvas = null; ctx = null; }
  }
  function rnd(a, b) { return a + Math.random() * (b - a); }
  function makePiece(x, y, angle, speed, kind) {
    var p = {
      x: x, y: y, vx: Math.cos(angle) * speed, vy: Math.sin(angle) * speed,
      rot: rnd(0, Math.PI * 2), rotV: rnd(-0.22, 0.22), tilt: rnd(0, Math.PI * 2), tiltV: rnd(0.10, 0.28),
      wob: rnd(0, Math.PI * 2), wobV: rnd(0.02, 0.05), drag: rnd(0.955, 0.975), g: rnd(0.07, 0.11),
      fall: rnd(1.6, 2.8), alpha: 1, shape: 'rect'          // fall = terminal speed: paper flutters down slowly
    };
    if (kind === 'star') {
      p.shape = 'star'; p.r = rnd(8, 15); p.color = STAR_COLORS[(Math.random() * STAR_COLORS.length) | 0];
      p.rotV = rnd(-0.08, 0.08); p.tiltV = rnd(0.04, 0.10); p.g = rnd(0.06, 0.09); p.drag = rnd(0.955, 0.972); p.fall = rnd(1.8, 3);
    } else if (kind && kind.length <= 4 && /[^\x00-\x7f]/.test(kind)) {
      p.shape = 'emoji'; p.glyph = kind; p.size = kind === '👏' ? rnd(30, 48) : rnd(26, 40);
      p.rotV = rnd(-0.06, 0.06); p.tiltV = 0; p.g = rnd(0.07, 0.10); p.drag = rnd(0.955, 0.972); p.fall = rnd(2.2, 3.4);
    } else {
      var strip = Math.random() < 0.22;
      p.w = strip ? rnd(5, 7) : rnd(10, 17); p.h = strip ? rnd(26, 40) : rnd(14, 24);
      p.color = COLORS[(Math.random() * COLORS.length) | 0];
    }
    return p;
  }
  function cannon(x, y, deg, spread, count, vmin, vmax, kinds) {
    for (var i = 0; i < count; i++) {
      var a = (deg + rnd(-spread / 2, spread / 2)) * Math.PI / 180;
      var k = kinds ? kinds[(Math.random() * kinds.length) | 0] : 'rect';
      pieces.push(makePiece(x, y, a, rnd(vmin, vmax), k));
    }
  }
  function rain(count, ms, kinds) { spawners.push({ until: performance.now() + ms, rate: count / ms, acc: 0, kinds: kinds || null }); }

  function drawStar(p) {
    ctx.beginPath();
    for (var i = 0; i < 10; i++) {
      var r = (i % 2 === 0) ? p.r : p.r * 0.45, a = -Math.PI / 2 + i * Math.PI / 5;
      ctx.lineTo(Math.cos(a) * r, Math.sin(a) * r);
    }
    ctx.closePath(); ctx.fillStyle = p.color; ctx.fill();
  }
  function tick(t) {
    if (!ctx) { raf = 0; return; }
    var dt = Math.min(40, t - (lastT || t)) / 16.667; lastT = t;
    var now = performance.now();
    for (var s = spawners.length - 1; s >= 0; s--) {
      var sp = spawners[s];
      if (now > sp.until) { spawners.splice(s, 1); continue; }
      sp.acc += sp.rate * dt * 16.667;
      while (sp.acc >= 1) {
        sp.acc -= 1;
        var k = sp.kinds ? sp.kinds[(Math.random() * sp.kinds.length) | 0] : 'rect';
        pieces.push(makePiece(rnd(0, W), -30, rnd(60, 120) * Math.PI / 180, rnd(1, 2.5), k));
      }
    }
    ctx.clearRect(0, 0, W, H);
    var fadeFrom = endAt - 900;
    for (var i = pieces.length - 1; i >= 0; i--) {
      var p = pieces[i];
      p.vy += p.g * dt; p.vx *= Math.pow(p.drag, dt); p.vy *= Math.pow(p.drag, dt);
      if (p.vy > p.fall) p.vy = p.fall;
      p.wob += p.wobV * dt;
      p.x += (p.vx + Math.sin(p.wob) * 0.7) * dt; p.y += p.vy * dt;
      p.rot += p.rotV * dt; p.tilt += p.tiltV * dt;
      if (now > fadeFrom) p.alpha = Math.max(0, (endAt - now) / 900);
      if (p.y > H + 30 || p.alpha <= 0 || p.x < -60 || p.x > W + 60) { pieces.splice(i, 1); continue; }
      ctx.save();
      ctx.globalAlpha = p.alpha;
      ctx.translate(p.x, p.y);
      ctx.rotate(p.rot);
      if (p.shape === 'emoji') {
        ctx.font = p.size + 'px ' + EMOJI_FONT; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText(p.glyph, 0, 0);
      } else if (p.shape === 'star') {
        ctx.scale(1, Math.max(0.35, Math.abs(Math.cos(p.tilt))));
        drawStar(p);
      } else {
        ctx.scale(1, Math.max(0.12, Math.abs(Math.cos(p.tilt))));
        ctx.fillStyle = p.color;
        ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
      }
      ctx.restore();
    }
    if ((pieces.length === 0 && spawners.length === 0) || now > endAt + 50) { destroyCanvas(); return; }
    raf = requestAnimationFrame(tick);
  }
  function startEngine(durationMs) {
    endAt = Math.max(endAt, performance.now() + durationMs);
    if (!raf) { lastT = 0; raf = requestAnimationFrame(tick); }
  }

  /**
   * confetti('full')                 → big paper blast: centre + both sides + top rain, ≈6 s
   * confetti('burst', {x, y, theme}) → themed blast from a point (the card's badge) + side cannons, ≈3.5 s
   * Pieces are drawn ABOVE the card and fall slowly (air drag + capped fall speed).
   * Piece counts scale with viewport area and are capped for low-end devices.
   */
  function confetti(mode, opts) {
    if (noMotion() || typeof document.createElement('canvas').getContext !== 'function') return;
    opts = opts || {};
    ensureCanvas();
    var area = W * H;
    var cores = navigator.hardwareConcurrency || 4;
    var budget = cores <= 2 ? 0.55 : (cores <= 4 ? 0.8 : 1);
    var vScale = Math.sqrt(Math.max(420, H) / 800);
    var theme = opts.theme || 'paper';
    if (theme === 'none') return;
    // two cannons from the lower screen edges, angled in and up — makes every paper blast "big"
    function sides(count, kinds) {
      cannon(-10, H * 0.78, -58, 34, Math.round(count / 2), 16 * vScale, 27 * vScale, kinds);
      cannon(W + 10, H * 0.78, -122, 34, Math.round(count / 2), 16 * vScale, 27 * vScale, kinds);
    }
    if (mode === 'full') {
      var n = Math.round(Math.min(420, Math.max(160, area / 3600)) * budget);
      cannon(W / 2, H * 0.4, -90, 360, Math.round(n * 0.4), 9 * vScale, 22 * vScale);   // centre blast, every direction
      sides(Math.round(n * 0.35));
      rain(Math.round(n * 0.25), 2600);                                                  // top rain while it settles
      startEngine(6000);
      return;
    }
    var ox = opts.x != null ? opts.x : W / 2;
    var oy = opts.y != null ? opts.y : Math.min(H * 0.3, 160);
    var base = Math.min(160, Math.max(70, area / 9000)) * budget;
    if (theme === 'stars') {
      cannon(ox, oy, -90, 170, Math.round(base * 0.6), 7 * vScale, 16 * vScale, ['star', 'star', 'star', '✨']);
      sides(Math.round(base * 0.4), ['star', 'star', '✨']);
      startEngine(3500);
    } else if (theme === 'clap') {
      // "several clapping hands": a generous fan of 👏 plus paper
      cannon(ox, oy, -90, 150, Math.round(Math.min(30, Math.max(18, base * 0.25))), 7 * vScale, 15 * vScale, ['👏']);
      cannon(ox, oy, -90, 150, Math.round(base * 0.45), 8 * vScale, 18 * vScale);
      sides(Math.round(base * 0.4));
      startEngine(3500);
    } else if (theme === 'thumbs') {
      cannon(ox, oy, -90, 120, Math.round(Math.min(14, base * 0.12)), 7 * vScale, 14 * vScale, ['👍']);
      cannon(ox, oy, -90, 150, Math.round(base * 0.6), 8 * vScale, 18 * vScale);
      sides(Math.round(base * 0.4));
      startEngine(3500);
    } else if (theme === 'mini') {
      cannon(ox, oy, -90, 140, Math.round(base * 0.5), 7 * vScale, 15 * vScale);
      startEngine(3000);
    } else {
      cannon(ox, oy, -90, 160, Math.round(base), 8 * vScale, 19 * vScale);
      sides(Math.round(base * 0.7));
      startEngine(3500);
    }
  }
  document.addEventListener('visibilitychange', function () { if (document.hidden) destroyCanvas(); });

  /* ════════════════════════════════════════════════════════════════════════
     Toast stack — enhanced success toasts + real-time action alerts
     ════════════════════════════════════════════════════════════════════════ */
  var CAT = {
    success:         { color: '#059669', label: 'Success' },
    warning:         { color: '#d97706', label: 'Needs attention' },
    action_required: { color: '#dc2626', label: 'Action required' },
    info:            { color: '#0ea5e9', label: 'Update' }
  };
  function toastWrap() {
    var w = document.querySelector('.ncf-toast-wrap');
    if (!w) { w = el('div', 'ncf-toast-wrap'); document.body.appendChild(w); }
    if (vv) { var b = vpBox(); w.style.left = b.x + 'px'; w.style.top = b.y + 'px'; w.style.width = b.w + 'px'; w.style.right = 'auto'; }
    return w;
  }
  function pushToast(opts) {
    var wrap = toastWrap();
    while (wrap.children.length >= 3) wrap.firstChild.remove();
    var t = el('div', 'ncf-toast' + (opts.success ? ' ncf-success' : '') + (opts.href ? ' ncf-link' : ''));
    t.setAttribute('role', 'status');
    if (opts.color) t.style.setProperty('--ncf-c', opts.color);
    var ic = el('span', 'ncf-toast-ic'); ic.appendChild(el('i', safeIcon(opts.icon, 'ri-checkbox-circle-line')));
    var bd = el('div', 'ncf-toast-bd');
    if (opts.kicker) bd.appendChild(el('div', 'ncf-toast-k', opts.kicker));
    bd.appendChild(el('div', 'ncf-toast-t', opts.title || ''));
    if (opts.message) bd.appendChild(el('div', 'ncf-toast-m', opts.message));
    if (opts.time) bd.appendChild(el('div', 'ncf-toast-time', opts.time));
    var x = el('button', 'ncf-toast-x', '×'); x.type = 'button'; x.setAttribute('aria-label', 'Dismiss');
    t.appendChild(ic); t.appendChild(bd); t.appendChild(x);
    wrap.appendChild(t);
    announce((opts.kicker ? opts.kicker + ': ' : '') + (opts.title || '') + (opts.message ? '. ' + opts.message : ''));

    var timer = 0, gone = false;
    function remove() {
      if (gone) return; gone = true; clearTimeout(timer);
      if (noMotion()) { t.remove(); return; }
      t.classList.add('ncf-out'); setTimeout(function () { t.remove(); }, 230);
    }
    function arm() { clearTimeout(timer); timer = setTimeout(remove, opts.duration || 7000); }
    arm();
    t.addEventListener('mouseenter', function () { clearTimeout(timer); });
    t.addEventListener('mouseleave', arm);
    x.addEventListener('click', function (e) { e.stopPropagation(); remove(); });
    if (opts.href) {
      t.setAttribute('tabindex', '0');
      var go = function () { window.location.href = opts.href; };
      t.addEventListener('click', go);
      t.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
    }
    return t;
  }

  /* ════════════════════════════════════════════════════════════════════════
     Celebration cards (full = centred success panel, burst = banner)
     ════════════════════════════════════════════════════════════════════════ */
  var KICKER = {
    payment_confirmed: 'Payment confirmed', payment_verified: 'Payment verified', payment_verified_staff: 'Payment verified',
    payment_recorded: 'Payment recorded', payment_submitted: 'Payment submitted', payment_approved: 'Payment verified',
    invoice_settled: 'Invoice settled', enrollment: 'Enrollment confirmed', class_transfer: 'Class update', welcome: 'Welcome',
    registration_received: 'New registration', registration_approved: 'Registration approved', registration_submitted: 'Registration',
    event_lineup: 'Event registration', event_created: 'Event', achievement: 'Achievement', subscription: 'Subscription',
    student_approved: 'Approved', rental_payment_verified: 'Payment verified', affiliate_payment_verified: 'Payment verified',
    onboarding_complete: 'Onboarding', import_complete: 'Import'
  };
  var SUCCESS_KINDS = { payment_confirmed: 1, payment_verified: 1, payment_verified_staff: 1, payment_recorded: 1, invoice_settled: 1, payment_approved: 1, rental_payment_verified: 1, affiliate_payment_verified: 1, subscription: 1, import_complete: 1 };
  var TONE = { stars: 'ncf-amber', clap: 'ncf-violet', thumbs: 'ncf-sky' };
  var CHECK_SVG = '<svg viewBox="0 0 48 48" aria-hidden="true" focusable="false"><path class="ncf-check-path" d="M12 25 L21 33 L37 15" fill="none" stroke="currentColor" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';

  var lastFocus = null;
  function showCard(item, done) {
    var full = item.level === 'full';
    var meta = item.meta || {};
    var theme = meta.theme || 'paper';
    var ov = el('div', 'ncf-overlay ' + (full ? 'ncf-full' : 'ncf-burst') + ' ncf-theme-' + theme);
    var card = el('div', 'ncf-card');
    var tid = 'ncf-t-' + (item.id || 0) + '-' + Date.now(), mid = tid + '-m';
    card.setAttribute('role', full ? 'dialog' : 'status');
    card.setAttribute('aria-labelledby', tid);
    card.setAttribute('aria-describedby', mid);
    card.setAttribute('tabindex', '-1');

    var close = el('button', 'ncf-close', '×'); close.type = 'button'; close.setAttribute('aria-label', 'Dismiss');
    card.appendChild(close);

    var isSuccess = !!SUCCESS_KINDS[item.kind];
    var badge = el('div', 'ncf-badge' + (isSuccess ? ' ncf-ok' : (TONE[theme] ? ' ' + TONE[theme] : '')));
    if (meta.color && /^#[0-9a-f]{3,8}$/i.test(meta.color)) badge.style.background = meta.color;
    if (full && isSuccess) { badge.classList.add('ncf-has-check'); badge.innerHTML = CHECK_SVG; }
    else badge.appendChild(el('i', safeIcon(item.icon, 'ri-sparkling-2-line')));
    badge.setAttribute('aria-hidden', 'true');
    card.appendChild(badge);

    if (KICKER[item.kind]) card.appendChild(el('div', 'ncf-kicker', KICKER[item.kind]));
    var h = el('h2', 'ncf-title', item.title || 'Success'); h.id = tid; card.appendChild(h);
    var m = el('p', 'ncf-msg', item.message || ''); m.id = mid; card.appendChild(m);
    if (item.amount != null && item.amount > 0) card.appendChild(el('div', 'ncf-amount', money(item.amount)));

    var chips = el('div', 'ncf-chips');
    if (meta.settled) { var c1 = el('span', 'ncf-chip'); c1.appendChild(el('i', 'ri-checkbox-circle-fill')); c1.appendChild(document.createTextNode(' Paid in full')); chips.appendChild(c1); }
    if (meta.chip) { var c2 = el('span', 'ncf-chip' + (meta.chip_tone === 'pending' ? ' ncf-chip-pending' : ' ncf-chip-muted')); c2.appendChild(el('i', meta.chip_tone === 'pending' ? 'ri-time-line' : 'ri-information-line')); c2.appendChild(document.createTextNode(' ' + meta.chip)); chips.appendChild(c2); }
    if (chips.children.length) card.appendChild(chips);

    var rows = meta.rows && typeof meta.rows === 'object' ? Object.keys(meta.rows) : [];
    if (rows.length) {
      var dl = el('dl', 'ncf-rows');
      rows.slice(0, 5).forEach(function (k) {
        var v = meta.rows[k]; if (v == null || v === '') return;
        dl.appendChild(el('dt', null, String(k))); dl.appendChild(el('dd', null, String(v)));
      });
      if (dl.children.length) card.appendChild(dl);
    }
    if (item.also && item.also.length) {
      var ul = el('ul', 'ncf-also');
      item.also.slice(0, 3).forEach(function (a) { var li = el('li'); li.appendChild(el('i', 'ri-arrow-right-s-line')); li.appendChild(document.createTextNode(a)); ul.appendChild(li); });
      card.appendChild(ul);
    }

    var actions = el('div', 'ncf-actions');
    var href = safeUrl(item.link);
    var primary = null;
    if (href) { primary = el('a', 'ncf-btn ncf-btn-primary', item.linkLabel || 'View'); primary.href = href; actions.appendChild(primary); }
    var dis = el('button', 'ncf-btn' + (href ? '' : ' ncf-btn-primary'), href ? (full ? 'Continue' : 'Dismiss') : (full ? 'Continue' : 'Got it')); dis.type = 'button'; actions.appendChild(dis);
    card.appendChild(actions);

    if (full && !reduced()) {
      var q = el('button', 'ncf-quiet', isQuiet() ? 'Turn confetti back on' : 'Turn off confetti'); q.type = 'button';
      q.addEventListener('click', function () { setQuiet(!isQuiet()); q.textContent = isQuiet() ? 'Turn confetti back on' : 'Turn off confetti'; if (isQuiet()) destroyCanvas(); });
      card.appendChild(q);
    }

    ov.appendChild(card);
    document.body.appendChild(ov);
    keepFit(ov);
    announce((KICKER[item.kind] ? KICKER[item.kind] + ': ' : '') + (item.title || '') + (item.message ? '. ' + item.message : ''));

    var closed = false, timer = 0;
    function finish() {
      if (closed) return; closed = true; clearTimeout(timer);
      document.removeEventListener('keydown', onKey);
      if (full) destroyCanvas();                      // never keep animating after dismissal
      var rm = function () { ov.remove(); if (lastFocus && lastFocus.focus && document.contains(lastFocus)) { try { lastFocus.focus({ preventScroll: true }); } catch (e) {} } done && done(); };
      if (noMotion()) rm(); else { ov.classList.add('ncf-out'); setTimeout(rm, 230); }
    }
    function onKey(e) { if (e.key === 'Escape') { e.preventDefault(); finish(); } }
    document.addEventListener('keydown', onKey);
    close.addEventListener('click', finish);
    dis.addEventListener('click', finish);
    if (primary) primary.addEventListener('click', function () { setTimeout(finish, 0); });

    // A burst auto-dismisses (the user can keep working); a full panel stays until dismissed / navigation.
    if (!full) {
      var life = 7500;
      var arm = function () { clearTimeout(timer); timer = setTimeout(finish, life); };
      arm();
      card.addEventListener('mouseenter', function () { clearTimeout(timer); });
      card.addEventListener('mouseleave', arm);
      card.addEventListener('focusin', function () { clearTimeout(timer); });
    }

    // Focus: the full panel is the primary content after the payer's own action → focus its first action.
    // Bursts never steal focus (the user may be typing).
    if (full) { lastFocus = document.activeElement; setTimeout(function () { var f = primary || dis; try { f.focus({ preventScroll: true }); } catch (e) { f.focus(); } }, 60); }
    else lastFocus = null;

    // Particles
    if (full) confetti('full', { theme: theme });
    else {
      var r = badge.getBoundingClientRect();
      confetti('burst', { x: r.left + r.width / 2, y: r.top + r.height / 2, theme: theme });
    }
  }

  function showToastItem(item) {
    var href = safeUrl(item.link);
    pushToast({
      icon: item.icon, title: item.title, message: item.message, kicker: KICKER[item.kind] || '',
      success: !!SUCCESS_KINDS[item.kind], href: href, duration: 8000,
      color: item.kind === 'payment_submitted' ? '#d97706' : (SUCCESS_KINDS[item.kind] ? '#059669' : '#0ea5e9')
    });
  }

  /* ════════════════════════════════════════════════════════════════════════
     Queue: cards are sequential (one panel at a time), toasts are immediate.
     Items sharing meta.group collapse into the highest-level one. Items that
     arrive while the user is typing are held (do-not-interrupt).
     ════════════════════════════════════════════════════════════════════════ */
  var queue = [], active = false, holdSince = 0, holdTimer = 0;
  var seenKey = 'nato_cel_seen';
  var recentKeys = {};
  function seenIds() { try { return JSON.parse(window.sessionStorage.getItem(seenKey) || '[]'); } catch (e) { return []; } }
  function markSeen(id) {
    if (!id) return;
    try { var s = seenIds(); s.push(id); window.sessionStorage.setItem(seenKey, JSON.stringify(s.slice(-60))); } catch (e) {}
  }
  function ack(ids) {
    ids = ids.filter(function (i) { return i > 0; });
    if (isPublic || !ids.length || !cfg.ackUrl) return;
    var fd = new FormData();
    ids.forEach(function (i) { fd.append('ids[]', i); });
    if (window.natoCsrfToken) {
      var meta = document.querySelector('meta[name="csrf-token"]');
      fd.append((meta && meta.getAttribute('data-name')) || 'csrf_test_name', window.natoCsrfToken());
    }
    try { fetch(cfg.ackUrl, { method: 'POST', body: fd, keepalive: true, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).catch(function () {}); } catch (e) {}
  }
  function coalesce(items) {
    var byGroup = {}, out = [];
    items.forEach(function (it) {
      var g = it.meta && it.meta.group;
      if (!g) { out.push(it); return; }
      if (!byGroup[g]) { byGroup[g] = it; out.push(it); return; }
      var keep = byGroup[g];
      // Higher level wins; on a tie the NEWER item (items arrive oldest first) becomes the face of
      // the card, so figures such as "outstanding balance" reflect the latest state.
      if ((LEVEL_RANK[it.level] || 0) >= (LEVEL_RANK[keep.level] || 0)) {
        it.also = (it.also || []).concat(keep.also || [], [keep.title]);
        it.absorbed = (it.absorbed || []).concat(keep.absorbed || [], [keep.id]);
        out[out.indexOf(keep)] = it; byGroup[g] = it;
      } else {
        keep.also = (keep.also || []).concat([it.title]);
        keep.absorbed = (keep.absorbed || []).concat([it.id]);
      }
    });
    return out;
  }
  function typing() {
    var a = document.activeElement;
    if (!a || !document.hasFocus()) return false;
    var tag = (a.tagName || '').toLowerCase();
    return (tag === 'input' && !/^(button|submit|checkbox|radio|range|file|color|reset)$/i.test(a.type || '')) || tag === 'textarea' || tag === 'select' || a.isContentEditable;
  }
  function enqueue(items, fromPoll) {
    if (!items || !items.length) return;
    var seen = seenIds();
    var fresh = items.filter(function (it) {
      if (!it) return false;
      if (it.id) return seen.indexOf(it.id) < 0;
      var k = (it.kind || '') + '|' + (it.title || '') + '|' + (it.amount || '');   // client-triggered: ignore repeats for 8 s
      if (recentKeys[k] && Date.now() - recentKeys[k] < 8000) return false;
      recentKeys[k] = Date.now(); return true;
    });
    if (!fresh.length) return;
    fresh = coalesce(fresh);
    fresh.sort(function (a, b) { return (LEVEL_RANK[b.level] || 0) - (LEVEL_RANK[a.level] || 0); });
    fresh.forEach(function (it) {
      it.fromPoll = !!fromPoll;
      if (it.level === 'toast') { ackItem(it); showToastItem(it); } else queue.push(it);
    });
    next();
  }
  /* Marked seen + acknowledged the moment it is actually DISPLAYED (not merely
     queued): a refresh never replays it, while an item still waiting in the
     queue when the user navigates away is re-delivered on the next page. */
  function ackItem(it) { var ids = [it.id].concat(it.absorbed || []); ids.forEach(markSeen); ack(ids); }
  function next() {
    if (active) return;
    var it = queue[0];
    if (!it) return;
    // A guided tour is on screen: wait. A card shown underneath the tour's overlay could not be
    // dismissed, and one drawn over it would hide the step the user is reading.
    if (document.querySelector('.nt-tour')) { clearTimeout(holdTimer); holdTimer = setTimeout(next, 1500); return; }
    // Do-not-interrupt: something that arrived mid-session waits while the user is typing.
    if (it.fromPoll && typing()) {
      if (!holdSince) holdSince = Date.now();
      if (Date.now() - holdSince > 90000) { queue.shift(); holdSince = 0; ackItem(it); showToastItem(it); setTimeout(next, 0); return; }
      clearTimeout(holdTimer); holdTimer = setTimeout(next, 1500); return;
    }
    holdSince = 0;
    queue.shift();
    active = true;
    ackItem(it);
    showCard(it, function () { active = false; setTimeout(next, 250); });
  }

  /* ════════════════════════════════════════════════════════════════════════
     Real-time action alerts (new notifications) + bell badge
     ════════════════════════════════════════════════════════════════════════ */
  var alertKey = 'nato_alert_seen:' + (cfg.principal || 'anon');
  var stored0 = store(true, alertKey);
  var initialised = stored0 !== null;            // '0' is a valid initialised value (no history yet)
  var after = parseInt(stored0 || '0', 10) || 0;
  var polling = false;

  function updateBadge(unread) {
    if (!cfg.badge) return;
    var b = document.querySelector(cfg.badge);
    if (unread > 0) {
      if (!b && cfg.badgeHost) {
        var host = document.querySelector(cfg.badgeHost);
        if (host) {
          b = el('span', cfg.badge.indexOf('ds-badge') >= 0 ? 'ds-badge' : 'tb-badge');
          if (cfg.badge.charAt(0) === '#') b.id = cfg.badge.slice(1);
          host.appendChild(b);
        }
      }
      if (b) { b.style.display = ''; b.textContent = unread > 99 ? '99+' : String(unread); }
    } else if (b) {
      b.style.display = 'none';
    }
  }
  function showAlert(a) {
    var cat = CAT[a.category] || null;
    pushToast({
      icon: a.icon, color: cat ? cat.color : a.color, kicker: (a.label || 'Notification') + (cat && a.category !== 'info' ? ' · ' + cat.label : ''),
      title: a.title, message: a.body, time: a.ago, success: a.category === 'success',
      href: cfg.openUrl ? safeUrl(cfg.openUrl + a.id) : '', duration: a.category === 'action_required' ? 12000 : 9000
    });
  }
  function poll() {
    if (isPublic || polling || document.hidden || !cfg.pendingUrl) return;
    polling = true;
    var s0 = store(true, alertKey);
    if (s0 !== null) { initialised = true; var sv = parseInt(s0, 10) || 0; if (sv > after) after = sv; }   // another tab moved the marker
    fetch(cfg.pendingUrl + (initialised ? '?after=' + after : '?boot=1'), { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) return;
        var maxId = parseInt(d.max_id, 10) || 0;
        if (!initialised) {
          after = maxId; initialised = true;          // first contact: never replay history as alerts
        } else {
          (d.alerts || []).forEach(function (a) { if (a.id > after) showAlert(a); });
          if (maxId > after) after = maxId;
        }
        store(false, alertKey, String(after));
        if (typeof d.unread === 'number') updateBadge(d.unread);
        if (d.celebrations && d.celebrations.length) enqueue(d.celebrations, true);
      })
      .catch(function () {})
      .then(function () { polling = false; });
  }

  /* ════════════════════════════════════════════════════════════════════════
     Public API — presets so pages can trigger a celebration from a verified
     server response: NatoCelebrate.show('payment_success', {...}) etc.
     ════════════════════════════════════════════════════════════════════════ */
  var PRESETS = {
    payment_success:       { level: 'full',  kind: 'payment_confirmed',     icon: 'ri-checkbox-circle-line', theme: 'paper',  title: 'Payment Successful! 🎉', message: 'Your payment has been completed successfully.' },
    payment_approved:      { level: 'burst', kind: 'payment_approved',      icon: 'ri-checkbox-circle-line', theme: 'paper',  title: 'Payment verified successfully.' },
    payment_submitted:     { level: 'burst', kind: 'payment_submitted',     icon: 'ri-time-line',            theme: 'mini',   title: 'Payment submitted successfully.', chip: 'Awaiting verification', chip_tone: 'pending' },
    enrollment_success:    { level: 'burst', kind: 'enrollment',            icon: 'ri-graduation-cap-line',  theme: 'stars',  title: 'Congratulations! Your enrollment is confirmed.' },
    enrollment:            { level: 'burst', kind: 'enrollment',            icon: 'ri-graduation-cap-line',  theme: 'stars',  title: 'Congratulations! Your enrollment is confirmed.' },
    registration_received: { level: 'burst', kind: 'registration_received', icon: 'ri-user-add-line',        theme: 'clap',   title: 'New student registration received!' },
    registration:          { level: 'burst', kind: 'registration_received', icon: 'ri-user-add-line',        theme: 'clap',   title: 'New student registration received!' },
    event_enrollment:      { level: 'burst', kind: 'event_lineup',          icon: 'ri-thumb-up-line',        theme: 'thumbs', title: "You're registered for the event!" },
    success:               { level: 'burst', kind: 'generic',               icon: 'ri-checkbox-circle-line', theme: 'mini',   title: 'Success' }
  };
  function fromPreset(type, data) {
    var p = PRESETS[type] || PRESETS.success;
    data = data || {};
    var meta = Object.assign({ theme: p.theme }, data.meta || {});
    if (p.chip && !meta.chip) { meta.chip = p.chip; meta.chip_tone = p.chip_tone; }
    if (data.rows) meta.rows = data.rows;
    if (data.settled) meta.settled = true;
    return {
      id: 0, level: data.level || p.level, kind: p.kind, icon: data.icon || p.icon,
      title: data.title || p.title, message: data.message || p.message || '',
      amount: data.amount != null ? data.amount : null, link: data.link || '', linkLabel: data.linkLabel || data.link_label || '',
      meta: meta
    };
  }
  function show(typeOrSpec, data) {
    if (typeof typeOrSpec === 'string') { enqueue([fromPreset(typeOrSpec, data)]); return; }
    enqueue([Object.assign({ id: 0, level: 'burst', kind: 'generic', meta: {} }, typeOrSpec || {})]);
  }

  /* ── Action feedback ("sweet alert"): flash messages as auto-hiding toasts ─────────────────
     A success flash is skipped when a celebration for the same page load is already queued (the card or
     celebration toast IS the success feedback); errors / warnings / notices always show. */
  var FLASH = {
    success: { title: 'Success!', icon: 'ri-check-line',       color: '#059669', duration: 8000 },
    error:   { title: 'Error!',   icon: 'ri-close-line',       color: '#dc2626', duration: 12000 },
    warning: { title: 'Warning',  icon: 'ri-alert-line',       color: '#d97706', duration: 10000 },
    info:    { title: 'Notice',   icon: 'ri-information-line', color: '#0ea5e9', duration: 8000 }
  };
  function flashToast(type, text) {
    var f = FLASH[type] || FLASH.info;
    var t = pushToast({ icon: f.icon, color: f.color, title: f.title, message: text, success: type === 'success', duration: f.duration });
    t.classList.add('ncf-flash', 'ncf-flash-' + (FLASH[type] ? type : 'info'));
    return t;
  }
  function showFlashes(list, hadPending) {
    (list || []).forEach(function (f) {
      if (!f || !f.text) return;
      if (f.type === 'success' && hadPending) return;
      flashToast(f.type, f.text);
    });
  }

  function boot() {
    var hadPending = !!(cfg.pending && cfg.pending.length);
    if (hadPending) enqueue(cfg.pending, false);
    showFlashes(cfg.flash, hadPending);
    if (!isPublic && cfg.pendingUrl) {
      setTimeout(poll, 1500);
      setInterval(poll, Math.max(8000, parseInt(cfg.pollMs, 10) || 20000));
      document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
    }
  }
  if (document.readyState !== 'loading') boot(); else document.addEventListener('DOMContentLoaded', boot);

  window.NatoCelebrate = {
    /** True while a celebration card is on screen or waiting in the queue (tours.js waits for this). */
    isBusy: function () { return active || queue.length > 0; },
    __init: true,
    show: show,
    enqueue: function (items) { enqueue(items, false); },
    confetti: confetti,
    toast: function (spec) { showToastItem(Object.assign({ id: 0, level: 'toast', kind: 'generic' }, spec || {})); },
    /** Action feedback toast: NatoCelebrate.flash('success'|'error'|'warning'|'info', text). */
    flash: flashToast,
    alert: showAlert,
    poll: poll,
    isQuiet: isQuiet,
    setQuiet: setQuiet,
    types: Object.keys(PRESETS)
  };
  // Aliases matching the specification wording.
  window.CelebrationManager = window.CelebrationManager || { show: show };
  window.showCelebration = window.showCelebration || function (type, message, options) { show(type, Object.assign({ message: message }, options || {})); };
})();
