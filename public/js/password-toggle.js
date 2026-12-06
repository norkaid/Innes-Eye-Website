/*
 * Show / hide password: every <input type="password"> gets an eye button inside the box.
 * Clicking it switches the box between dots and plain text (and back); focus stays in the box.
 * Works for fields added later too (e.g. shown by Alpine), and on public, sign-in and admin pages.
 */
(function () {
    'use strict';
    var EYE = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    var EYE_OFF = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.1 4.1M6.6 6.6C3.8 8.4 2 12 2 12s3.6 7 10 7a10 10 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';

    function enhance(input) {
        if (input.dataset.pwToggle) return;
        input.dataset.pwToggle = '1';
        var wrap = document.createElement('span');
        wrap.className = 'ie-pw';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ie-pw__btn';
        btn.setAttribute('aria-pressed', 'false');
        if (input.id) btn.setAttribute('aria-controls', input.id);
        function render(shown) {
            btn.innerHTML = shown ? EYE_OFF : EYE;
            btn.setAttribute('aria-label', shown ? 'Hide password' : 'Show password');
            btn.title = shown ? 'Hide password' : 'Show password';
            btn.setAttribute('aria-pressed', shown ? 'true' : 'false');
        }
        render(false);
        btn.addEventListener('mousedown', function (e) { e.preventDefault(); }); // keep the cursor in the box
        btn.addEventListener('click', function () {
            var shown = input.type === 'password';
            input.type = shown ? 'text' : 'password';
            render(shown);
            input.focus();
        });
        wrap.appendChild(btn);
    }

    function scan(root) {
        if (root.matches && root.matches('input[type="password"]')) enhance(root);
        if (root.querySelectorAll) root.querySelectorAll('input[type="password"]').forEach(enhance);
    }

    // Hide the passwords again before the form is sent, so the browser does not offer to save them as plain text fields.
    document.addEventListener('submit', function (e) {
        e.target.querySelectorAll && e.target.querySelectorAll('input[data-pw-toggle]').forEach(function (i) { i.type = 'password'; });
    }, true);

    function start() {
        scan(document);
        new MutationObserver(function (list) {
            list.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1) scan(n); }); });
        }).observe(document.body, { childList: true, subtree: true });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
