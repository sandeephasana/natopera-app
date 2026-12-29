/**
 * CSRF token shim (V1.3.006).
 *
 * CodeIgniter's CSRF filter rejects any unsafe request without a valid token.
 * The application makes AJAX calls from ~20 places using fetch, XHR and jQuery;
 * patching each call site individually would be error-prone and easy to regress
 * the next time someone adds one. Instead this wraps the three transports once,
 * so every same-origin state-changing request carries the token automatically.
 *
 * Must load BEFORE any script that issues requests.
 */
(function () {
    'use strict';

    var meta = document.querySelector('meta[name="csrf-token"]');
    if (!meta) { return; }

    var NAME  = meta.getAttribute('data-name') || 'csrf_test_name';
    var HEAD  = meta.getAttribute('data-header') || 'X-CSRF-TOKEN';
    var token = meta.getAttribute('content');

    var UNSAFE = /^(POST|PUT|PATCH|DELETE)$/i;

    /* Same-origin only: never leak the token to a third party. */
    function sameOrigin(url) {
        if (!url) { return true; }
        try { return new URL(url, window.location.href).origin === window.location.origin; }
        catch (e) { return true; }
    }

    /* CI regenerates the token when configured to; keep ours current so a
       second request on the same page does not fail with a stale value. */
    function refresh(v) { if (v) { token = v; meta.setAttribute('content', v); } }
    window.natoCsrfToken   = function () { return token; };
    window.natoCsrfRefresh = refresh;

    /* ── fetch ─────────────────────────────────────────────────────────── */
    var _fetch = window.fetch;
    if (_fetch) {
        window.fetch = function (input, init) {
            init = init || {};
            var url    = (typeof input === 'string') ? input : (input && input.url);
            var method = init.method || (input && input.method) || 'GET';

            if (UNSAFE.test(method) && sameOrigin(url)) {
                var h = new Headers(init.headers || (input && input.headers) || {});
                if (!h.has(HEAD)) { h.set(HEAD, token); }
                init.headers = h;

                // FormData also gets the field, so controllers reading POST work.
                if (init.body instanceof FormData && !init.body.has(NAME)) {
                    init.body.append(NAME, token);
                }
            }

            return _fetch.call(this, input, init).then(function (res) {
                var t = res.headers && res.headers.get(HEAD);
                if (t) { refresh(t); }
                return res;
            });
        };
    }

    /* ── XMLHttpRequest ───────────────────────────────────────────────── */
    var _open = XMLHttpRequest.prototype.open;
    var _send = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.open = function (method, url) {
        this.__nato = { unsafe: UNSAFE.test(method || ''), same: sameOrigin(url) };
        return _open.apply(this, arguments);
    };
    XMLHttpRequest.prototype.send = function (body) {
        if (this.__nato && this.__nato.unsafe && this.__nato.same) {
            try { this.setRequestHeader(HEAD, token); } catch (e) { /* already sent */ }
            if (body instanceof FormData && !body.has(NAME)) { body.append(NAME, token); }
        }
        return _send.apply(this, arguments);
    };

    /* ── jQuery, when present ─────────────────────────────────────────── */
    if (window.jQuery) {
        window.jQuery.ajaxSetup({
            beforeSend: function (xhr, settings) {
                if (UNSAFE.test(settings.type || '') && sameOrigin(settings.url)) {
                    xhr.setRequestHeader(HEAD, token);
                }
            }
        });
    }
})();
