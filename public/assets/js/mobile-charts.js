/* ═══════════════════════════════════════════════════════════════════════════
   mobile-charts.js — V5.8.300 phone-only modern charts (≤600px), no library.
   Shared by the student, super-admin and other phone dashboards, matching the
   school dashboard's V5.8.200 look (styles live in mobile-dash.css, .mc-*).

   window.MC.on is true only on phones; callers do  if (MC.on) MC.x(...) else <desktop chart>
   so desktop keeps its own charts untouched.

     MC.trend(el, {rows:[{label,value,tip?}], color, fmt, name, period, head?, chip?})
     MC.bars (el, {rows:[{label,value,tip?}] | stacked:{labels, series:[{name,color,data}]}, color, fmt, name, head, sub, chip})
     MC.gauge(el, {labels, vals, colors, top, sub, fmt})
     MC.ranked(el, {rows:[{name,value,note}], unit})
   ═══════════════════════════════════════════════════════════════════════════ */
(function () {
  'use strict';
  var on = !!(window.matchMedia && window.matchMedia('(max-width: 600px)').matches);
  var NS = 'http://www.w3.org/2000/svg', uid = 0;
  var esc = function (t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var num = function (v) { return Math.max(0, +v || 0); };
  var plain = function (v) { return Math.round(v).toLocaleString(); };
  var $el = function (el) { return typeof el === 'string' ? document.querySelector(el) : el; };

  function chip(last, prev, fmt) {
    if (prev === null || prev === undefined) return '';
    var d = last - prev, up = d >= 0, pct = prev ? Math.round(100 * d / Math.abs(prev)) : null;
    return '<span class="mc-chip ' + (up ? 'up' : 'down') + '"><i class="ri-arrow-' + (up ? 'right-up' : 'right-down') + '-line"></i>' +
      (pct === null ? fmt(Math.abs(d)) : Math.abs(pct) + '%') + '</span>';
  }
  // pick ≤ n label indexes at an even step, counted back from the latest point
  function labelIdx(len, n) {
    var out = [], step = len <= 7 ? 1 : Math.max(1, Math.ceil(len / n));
    for (var i = len - 1; i >= 0; i -= step) out.unshift(i);
    return out;
  }
  // re-render when the card width changes (rotation, sheet resize)
  function watch(el, draw) {
    var w = 0;
    var go = function () { var cw = el.clientWidth; if (cw && cw !== w) { w = cw; draw(cw); } };
    go();
    if (window.ResizeObserver) new ResizeObserver(function () { clearTimeout(el._mcT); el._mcT = setTimeout(go, 80); }).observe(el);
  }
  // tooltip + crosshair shared by trend and bars
  function interact(wrap, svgW, xs, onPick) {
    var tip = wrap.querySelector('.mc-tip');
    var pick = function (ev) {
      var r = wrap.getBoundingClientRect(), x = (ev.touches ? ev.touches[0].clientX : ev.clientX) - r.left;
      var best = 0;
      xs.forEach(function (px, i) { if (Math.abs(px - x) < Math.abs(xs[best] - x)) best = i; });
      onPick(best);
      tip.style.left = Math.min(Math.max(xs[best], 60), svgW - 60) + 'px';
      tip.classList.add('on');
    };
    wrap.addEventListener('pointerdown', pick);
    wrap.addEventListener('pointermove', function (e) { if (e.pointerType === 'mouse' || e.buttons) pick(e); });
    // a lifted finger also fires pointerleave: hide only when a mouse really left the plot (taps elsewhere hide it below)
    wrap.addEventListener('pointerleave', function (e) {
      if (e.pointerType !== 'mouse') return;
      var r = wrap.getBoundingClientRect();
      if (e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom) return;
      tip.classList.remove('on'); onPick(-1);
    });
    document.addEventListener('pointerdown', function (e) { if (!wrap.contains(e.target)) { tip.classList.remove('on'); onPick(-1); } });
  }
  function tipHtml(label, value, name) { return '<span>' + esc(label) + '</span><b>' + esc(value) + '</b>' + (name ? '<em>' + esc(name) + '</em>' : ''); }

  // smooth path through points (Catmull-Rom → Bézier, clamped to the plot)
  function smooth(p, yMin, yMax) {
    var d = 'M' + p[0][0] + ' ' + p[0][1];
    for (var i = 0; i < p.length - 1; i++) {
      var a = p[i - 1] || p[i], b = p[i], c = p[i + 1], e = p[i + 2] || c;
      var c1y = Math.min(yMax, Math.max(yMin, b[1] + (c[1] - a[1]) / 6)), c2y = Math.min(yMax, Math.max(yMin, c[1] - (e[1] - b[1]) / 6));
      d += ' C' + (b[0] + (c[0] - a[0]) / 6).toFixed(1) + ' ' + c1y.toFixed(1) + ' ' + (c[0] - (e[0] - b[0]) / 6).toFixed(1) + ' ' + c2y.toFixed(1) + ' ' + c[0].toFixed(1) + ' ' + c[1].toFixed(1);
    }
    return d;
  }

  var MC = {
    on: on,

    // rows keyed by '%b %Y' labels → one row per month for the last n months (missing months = 0)
    months: function (rows, n, key) {
      var m = {}, out = [], d = new Date();
      (rows || []).forEach(function (r) { m[r.label] = (m[r.label] || 0) + num(r[key || 'total']); });
      d.setDate(1);
      for (var i = n - 1; i >= 0; i--) {
        var t = new Date(d.getFullYear(), d.getMonth() - i, 1), mo = t.toLocaleDateString('en-US', { month: 'short' }), lab = mo + ' ' + t.getFullYear();
        out.push({ label: mo, tip: lab, value: m[lab] || 0 });
      }
      return out;
    },
    // rows keyed by 'YYYY-MM-DD' → one row per day for the last n days
    days: function (rows, n, dayKey, key) {
      var m = {}, out = [], now = new Date(), p = function (x) { return (x < 10 ? '0' : '') + x; };
      (rows || []).forEach(function (r) { m[r[dayKey]] = num(r[key]); });
      for (var i = n - 1; i >= 0; i--) {
        var t = new Date(now.getFullYear(), now.getMonth(), now.getDate() - i), k = t.getFullYear() + '-' + p(t.getMonth() + 1) + '-' + p(t.getDate());
        out.push({ label: t.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }), tip: t.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' }), value: m[k] || 0 });
      }
      return out;
    },
    sum: function (rows) { return (rows || []).reduce(function (a, r) { return a + num(r.value); }, 0); },

    trend: function (el, o) {
      el = $el(el); if (!el) return;
      var rows = o.rows || [], fmt = o.fmt || plain, color = o.color || '#2563eb';
      var vals = rows.map(function (r) { return num(r.value); });
      var last = vals.length ? vals[vals.length - 1] : 0, prev = vals.length > 1 ? vals[vals.length - 2] : null;
      el.innerHTML = '<div class="mc-trend-top"><span class="mc-big">' + esc(o.head !== undefined ? o.head : fmt(last)) + '</span>' + (o.chip === false ? '' : chip(last, prev, fmt)) +
        '<span class="mc-sub">' + esc(o.period || '') + '</span></div><div class="mc-plot"><div class="mc-tip"></div></div>';
      var wrap = el.querySelector('.mc-plot'), id = 'mc' + (++uid);
      if (!vals.length) { wrap.innerHTML = '<div class="mc-empty">No data yet.</div>'; return; }
      watch(wrap, function (W) {
        var H = 150, L = 16, R = 18, T = 16, B = 26, ph = H - T - B, max = Math.max.apply(null, vals) || 1;
        var xs = vals.map(function (_, i) { return vals.length === 1 ? W / 2 : L + i * (W - L - R) / (vals.length - 1); });
        var pts = vals.map(function (v, i) { return [xs[i], T + ph - ph * v / (max * 1.12)]; });
        var line = smooth(pts, T, T + ph), area = line + ' L' + xs[xs.length - 1] + ' ' + (T + ph) + ' L' + xs[0] + ' ' + (T + ph) + ' Z';
        var idx = labelIdx(vals.length, W < 340 ? 5 : 6);
        var grid = idx.map(function (i) { return '<line x1="' + xs[i] + '" x2="' + xs[i] + '" y1="' + T + '" y2="' + (T + ph) + '" class="mc-gl"/>'; }).join('');
        var labs = idx.map(function (i, k) {
          var anchor = k === 0 && xs[i] < 30 ? 'start' : (k === idx.length - 1 && W - xs[i] < 30 ? 'end' : 'middle');
          return '<text x="' + xs[i] + '" y="' + (H - 6) + '" text-anchor="' + anchor + '" class="mc-xl">' + esc(rows[i].label) + '</text>';
        }).join('');
        var lp = pts[pts.length - 1];
        var svg = '<svg class="mc-svg" width="' + W + '" height="' + H + '" viewBox="0 0 ' + W + ' ' + H + '" aria-hidden="true"><defs>' +
          '<linearGradient id="' + id + 'g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' + color + '" stop-opacity=".42"/><stop offset=".92" stop-color="' + color + '" stop-opacity="0"/></linearGradient>' +
          '<filter id="' + id + 'f" x="-10%" y="-30%" width="120%" height="180%"><feDropShadow dx="0" dy="7" stdDeviation="5" flood-color="' + color + '" flood-opacity=".32"/></filter></defs>' +
          grid + '<path d="' + area + '" fill="url(#' + id + 'g)"/>' +
          '<path d="' + line + '" fill="none" stroke="' + color + '" stroke-width="3.2" stroke-linecap="round" filter="url(#' + id + 'f)"/>' +
          '<circle cx="' + lp[0] + '" cy="' + lp[1] + '" r="11" fill="' + color + '" opacity=".18"/><circle cx="' + lp[0] + '" cy="' + lp[1] + '" r="5.5" fill="' + color + '" stroke="#fff" stroke-width="3"/>' +
          '<line class="mc-cross" y1="' + T + '" y2="' + (T + ph) + '"/><circle class="mc-hot" r="6" fill="' + color + '" stroke="#fff" stroke-width="3"/>' + labs + '</svg>';
        wrap.querySelectorAll('svg').forEach(function (s) { s.remove(); });
        wrap.insertAdjacentHTML('beforeend', svg);
        if (!wrap._mcI) {
          wrap._mcI = 1;
          interact(wrap, W, xs, function (i) {
            var s = wrap.querySelector('svg'), c = s.querySelector('.mc-cross'), h = s.querySelector('.mc-hot');
            s.classList.toggle('picking', i >= 0);
            if (i < 0) return;
            c.setAttribute('x1', xs[i]); c.setAttribute('x2', xs[i]); h.setAttribute('cx', pts[i][0]); h.setAttribute('cy', pts[i][1]);
            wrap.querySelector('.mc-tip').innerHTML = tipHtml(rows[i].tip || rows[i].label, fmt(vals[i]), o.name);
          });
        }
      });
    },

    bars: function (el, o) {
      el = $el(el); if (!el) return;
      var fmt = o.fmt || plain, st = o.stacked, rows = o.rows || [];
      var labels = st ? st.labels : rows.map(function (r) { return r.label; }), tips = st ? labels : rows.map(function (r) { return r.tip || r.label; });
      var series = st ? st.series : [{ name: o.name || '', color: o.color || '#2563eb', data: rows.map(function (r) { return r.value; }) }];
      var totals = labels.map(function (_, i) { return series.reduce(function (a, s) { return a + num(s.data[i]); }, 0); });
      var last = totals.length ? totals[totals.length - 1] : 0, prev = totals.length > 1 ? totals[totals.length - 2] : null;
      var head = o.head !== undefined ? o.head : fmt(last);
      el.innerHTML = '<div class="mc-trend-top"><span class="mc-big">' + esc(head) + '</span>' + (o.chip === false ? '' : chip(last, prev, fmt)) +
        '<span class="mc-sub">' + esc(o.sub || '') + '</span></div><div class="mc-plot"><div class="mc-tip"></div></div>' +
        (st ? '<div class="mc-leg">' + series.map(function (s) { return '<span><i style="background:' + s.color + '"></i>' + esc(s.name) + '</span>'; }).join('') + '</div>' : '');
      var wrap = el.querySelector('.mc-plot'), id = 'mc' + (++uid);
      if (!labels.length) { wrap.innerHTML = '<div class="mc-empty">No data yet.</div>'; return; }
      watch(wrap, function (W) {
        var H = 160, L = 4, R = 4, T = 12, B = 26, ph = H - T - B, n = labels.length, max = Math.max.apply(null, totals) || 1;
        var slot = (W - L - R) / n, bw = Math.max(3, Math.min(30, slot * (n > 14 ? .62 : .5))), rx = Math.min(8, bw / 2);
        var xs = labels.map(function (_, i) { return L + slot * (i + .5); });
        var body = '', defs = '';
        series.forEach(function (s, k) {
          defs += '<linearGradient id="' + id + 's' + k + '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' + s.color + '"/><stop offset="1" stop-color="' + s.color + '" stop-opacity=".55"/></linearGradient>';
        });
        var hiIdx = -1; totals.forEach(function (t, i) { if (t > 0) hiIdx = i; });
        labels.forEach(function (_, i) {
          var x = xs[i] - bw / 2, hTot = ph * totals[i] / (max * 1.08), y = T + ph;
          var isLast = i === hiIdx;
          body += '<rect x="' + x.toFixed(1) + '" y="' + T + '" width="' + bw.toFixed(1) + '" height="' + ph + '" rx="' + rx + '" class="mc-track"/>';
          if (hTot <= 0) return;
          defs += '<clipPath id="' + id + 'c' + i + '"><rect x="' + x.toFixed(1) + '" y="' + (y - hTot).toFixed(1) + '" width="' + bw.toFixed(1) + '" height="' + hTot.toFixed(1) + '" rx="' + rx + '"/></clipPath>';
          var g = '<g clip-path="url(#' + id + 'c' + i + ')" class="mc-bar' + (st || isLast ? ' hi' : '') + '" data-i="' + i + '">';
          series.forEach(function (s, k) {
            var h = ph * num(s.data[i]) / (max * 1.08); if (h <= 0) return;
            y -= h;
            g += '<rect x="' + x.toFixed(1) + '" y="' + y.toFixed(1) + '" width="' + bw.toFixed(1) + '" height="' + (h + .5).toFixed(1) + '" fill="url(#' + id + 's' + k + ')"/>';
          });
          body += g + '</g>';
        });
        var idx = labelIdx(n, W < 340 ? 5 : (n > 12 ? 6 : 7));
        var labs = idx.map(function (i) { return '<text x="' + xs[i] + '" y="' + (H - 6) + '" text-anchor="middle" class="mc-xl">' + esc(labels[i]) + '</text>'; }).join('');
        wrap.querySelectorAll('svg').forEach(function (s) { s.remove(); });
        wrap.insertAdjacentHTML('beforeend', '<svg class="mc-svg mc-bars' + (st ? ' is-stacked' : '') + '" width="' + W + '" height="' + H + '" viewBox="0 0 ' + W + ' ' + H + '" aria-hidden="true"><defs>' + defs + '</defs>' + body + labs + '</svg>');
        if (!wrap._mcI) {
          wrap._mcI = 1;
          interact(wrap, W, xs, function (i) {
            var s = wrap.querySelector('svg');
            s.classList.toggle('picking', i >= 0);
            s.querySelectorAll('.mc-bar').forEach(function (b) { b.classList.toggle('on', +b.getAttribute('data-i') === i); });
            if (i < 0) return;
            var t = wrap.querySelector('.mc-tip');
            if (st) t.innerHTML = '<span>' + esc(tips[i]) + '</span>' + series.map(function (sr) { return '<em><i style="background:' + sr.color + '"></i>' + esc(sr.name) + ' <b>' + esc(fmt(num(sr.data[i]))) + '</b></em>'; }).join('');
            else t.innerHTML = tipHtml(tips[i], fmt(totals[i]), o.name);
          });
        }
      });
    },

    gauge: function (el, o) {
      el = $el(el); if (!el) return;
      var v = o.vals.map(num), sum = v.reduce(function (a, b) { return a + b; }, 0), colors = o.colors, fmt = o.fmt || plain, key = 'mc' + (++uid);
      var R = 80, SW = 20, cx = 100, cy = 100, cap = (SW / 2) / R, gap = 0.05;
      var pt = function (a) { return [(cx + R * Math.cos(a)).toFixed(2), (cy - R * Math.sin(a)).toFixed(2)]; };
      var a0 = Math.PI, arcs = '', defs = '';
      var live = v.map(function (x, i) { return [x, i]; }).filter(function (p) { return p[0] > 0; });
      live.forEach(function (p, k) {
        var x = p[0], i = p[1], span = Math.PI * x / sum;
        var s0 = a0 - (k ? gap / 2 + cap : cap * .2), s1 = a0 - span + (k < live.length - 1 ? gap / 2 + cap : cap * .2);
        if (s1 > s0) s1 = s0 - 0.001;
        var A = pt(s0), Bp = pt(s1);
        defs += '<pattern id="' + key + i + '" width="7" height="7" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><rect width="7" height="7" fill="' + colors[i] + '"/><rect width="2.6" height="7" fill="rgba(255,255,255,.22)"/></pattern>';
        arcs += '<path d="M' + A[0] + ' ' + A[1] + ' A' + R + ' ' + R + ' 0 0 1 ' + Bp[0] + ' ' + Bp[1] + '" stroke="url(#' + key + i + ')" stroke-width="' + SW + '" stroke-linecap="round" fill="none"/>';
        a0 -= span;
      });
      if (!sum) arcs = '<path d="M' + pt(Math.PI - cap).join(' ') + ' A' + R + ' ' + R + ' 0 0 1 ' + pt(cap).join(' ') + '" stroke="rgba(148,163,184,.25)" stroke-width="' + SW + '" stroke-linecap="round" fill="none"/>';
      el.innerHTML = '<div class="mc-gauge"><div class="mc-gauge-svg"><svg viewBox="-4 -4 208 122" aria-hidden="true"><defs>' + defs + '</defs>' + arcs + '</svg>' +
        '<div class="mc-gauge-c"><b>' + esc(o.top) + '</b><span>' + esc(o.sub || '') + '</span></div></div>' +
        '<ul class="mc-gauge-leg" style="grid-template-columns:repeat(' + Math.min(o.labels.length, 4) + ',minmax(0,1fr))">' + o.labels.map(function (l, i) {
          return '<li><i style="background:' + colors[i] + '"></i><span>' + esc(l) + '</span><b>' + esc(fmt(v[i])) + '</b></li>';
        }).join('') + '</ul></div>';
    },

    ranked: function (el, o) {
      el = $el(el); if (!el) return;
      var rows = o.rows || [], max = Math.max.apply(null, [1].concat(rows.map(function (r) { return num(r.value); })));
      el.innerHTML = rows.length ? '<ol class="mc-rank">' + rows.map(function (r, i) {
        return '<li><span class="mc-rank-n">' + (i + 1) + '</span><div class="mc-rank-b"><span class="mc-rank-t">' + esc(r.name) + '</span>' +
          '<span class="mc-rank-trk"><i style="width:' + Math.max(4, Math.round(100 * num(r.value) / max)) + '%"></i></span></div>' +
          '<b class="mc-rank-v">' + esc(plain(num(r.value))) + '<small>' + esc(r.note || o.unit || '') + '</small></b></li>';
      }).join('') + '</ol>' : '<div class="mc-empty">' + esc(o.empty || 'No data yet.') + '</div>';
    }
  };
  window.MC = MC;
})();
