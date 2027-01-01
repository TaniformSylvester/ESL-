// After-download gift message (includes/donation-ask.php).
//
// Runs AFTER the click on a .js-download-link and never calls
// preventDefault, so the download starts exactly as it always did. All it
// does is un-hide the message, unless this browser said "Maybe later"
// (7 days) or gave (90 days, set on support.php).
//
// Counts go to api/donation-event.php with navigator.sendBeacon, which
// never delays the page or a link. Only the event name and the amount are
// sent.
(function () {
    'use strict';

    var KEY = 'tlGiftAskHiddenUntil';
    var DAY = 86400000;

    function hiddenUntil() {
        try { return parseInt(localStorage.getItem(KEY) || '0', 10) || 0; } catch (e) { return 0; }
    }
    function hideFor(days) {
        try {
            var until = Date.now() + days * DAY;
            if (until > hiddenUntil()) { localStorage.setItem(KEY, String(until)); }
        } catch (e) {}
    }
    window.tlGiftAskHideFor = hideFor; // used by support.js after a gift

    var box = document.querySelector('.js-donation-ask');
    if (!box) { return; }

    function send(event, amount) {
        var data = new FormData();
        data.append('csrf_token', box.dataset.csrf || '');
        data.append('event', event);
        if (amount !== undefined) { data.append('amount', amount); }
        try {
            if (navigator.sendBeacon && navigator.sendBeacon(box.dataset.endpoint, data)) { return; }
        } catch (e) {}
        try { fetch(box.dataset.endpoint, { method: 'POST', body: data, keepalive: true, credentials: 'same-origin' }); } catch (e) {}
    }
    function ga(name, params) {
        if (typeof gtag === 'function') { gtag('event', name, params || {}); }
    }

    function close() {
        if (box.hidden) { return; }
        box.hidden = true;
        hideFor(7);
        send('ask_maybe_later');
        ga('donation_ask_later');
        var link = document.querySelector('.js-download-link');
        if (link && box.contains(document.activeElement)) { link.focus(); }
    }

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.js-download-link')) { return; }
        if (!box.hidden || box.dataset.shown === '1' || hiddenUntil() > Date.now()) { return; }
        // Let the browser start the download first, then show the message.
        window.setTimeout(function () {
            box.hidden = false;
            box.dataset.shown = '1';
            // Seeing it once is enough: don't show it again for 7 days, even
            // if the visitor never closes it and moves on to another resource.
            hideFor(7);
            // Screen readers: announce the message without moving focus
            // away from where the visitor is.
            var live = document.querySelector('.js-donation-ask-live');
            if (live) {
                live.textContent = 'Your download has started. This resource is free. If it saved you time, a small gift helps us make the next one. Gift options follow the download button.';
            }
            send('ask_shown');
            ga('donation_ask_shown');
        }, 400);
    });

    box.querySelectorAll('.js-donation-ask-later').forEach(function (btn) {
        btn.addEventListener('click', close);
    });
    box.querySelectorAll('.js-donation-ask-amount').forEach(function (a) {
        a.addEventListener('click', function () {
            send('ask_amount_click', a.dataset.amount === 'other' ? 'other' : a.dataset.amount);
        });
    });
    box.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { close(); }
    });
})();
