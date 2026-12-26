/**
 * Donation form on support.php.
 *
 * - Preset amount buttons fill the amount box; typing a custom amount clears
 *   the preset selection.
 * - Every "฿…" label follows the chosen amount.
 * - The PromptPay QR is rebuilt for the chosen amount (Thai QR / EMVCo
 *   payload, the same format as includes/promptpay-functions.php), so the
 *   banking app fills in the amount itself.
 * - "Save QR image" saves a PNG for "scan from photo" on a phone.
 */
(function () {
    'use strict';

    // Just gave (PromptPay slip uploaded, or back from a paid card
    // checkout): don't show the after-download gift message for 90 days.
    if (/[?&]thanks=(promptpay|card)\b/.test(window.location.search)) {
        try {
            var until = Date.now() + 90 * 86400000;
            if (until > (parseInt(localStorage.getItem('tlGiftAskHiddenUntil') || '0', 10) || 0)) {
                localStorage.setItem('tlGiftAskHiddenUntil', String(until));
            }
        } catch (e) {}
    }

    var form = document.getElementById('donation-form');
    if (!form) {
        return;
    }

    var amountInput = form.querySelector('#amount');
    var presets = form.querySelectorAll('input[name="amount_choice"]');
    var labels = form.querySelectorAll('[data-donation-amount-label]');
    var qrBox = form.querySelector('[data-donation-qr]');
    var saveLink = form.querySelector('[data-donation-qr-save]');
    var min = parseInt(form.getAttribute('data-min'), 10) || 1;
    var max = parseInt(form.getAttribute('data-max'), 10) || 100000;
    var timer = null;

    function tlv(tag, value) {
        var len = String(value.length);
        return tag + (len.length < 2 ? '0' + len : len) + value;
    }

    // CRC-16/CCITT-FALSE (poly 0x1021, init 0xFFFF).
    function crc16(data) {
        var crc = 0xFFFF;
        for (var i = 0; i < data.length; i++) {
            crc ^= data.charCodeAt(i) << 8;
            for (var b = 0; b < 8; b++) {
                crc = (crc & 0x8000) ? ((crc << 1) ^ 0x1021) : (crc << 1);
                crc &= 0xFFFF;
            }
        }
        var hex = crc.toString(16).toUpperCase();
        while (hex.length < 4) {
            hex = '0' + hex;
        }
        return hex;
    }

    function payload(tag, value, amount) {
        var p = tlv('00', '01')
            + tlv('01', '12')
            + tlv('29', tlv('00', 'A000000677010111') + tlv(tag, value))
            + tlv('58', 'TH')
            + tlv('53', '764')
            + tlv('54', amount.toFixed(2))
            + '6304';
        return p + crc16(p);
    }

    function validAmount() {
        var n = parseInt(amountInput.value, 10);
        return (isFinite(n) && n >= min && n <= max) ? n : null;
    }

    function formatBaht(n) {
        return '฿' + n.toLocaleString('en-US');
    }

    function buildQr(text) {
        var qr = window.qrcode(0, 'M');
        qr.addData(text);
        qr.make();
        return qr;
    }

    function qrSvg(qr) {
        var count = qr.getModuleCount();
        var margin = 4;
        var size = count + margin * 2;
        var path = '';
        for (var r = 0; r < count; r++) {
            for (var c = 0; c < count; c++) {
                if (qr.isDark(r, c)) {
                    path += 'M' + (c + margin) + ' ' + (r + margin) + 'h1v1h-1z';
                }
            }
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + size + ' ' + size + '" role="img" aria-label="PromptPay QR code" shape-rendering="crispEdges">'
            + '<rect width="' + size + '" height="' + size + '" fill="#fff"/><path d="' + path + '" fill="#000"/></svg>';
    }

    function qrPng(qr, caption) {
        var count = qr.getModuleCount();
        var cell = 10;
        var margin = 4 * cell;
        var qrSize = count * cell + margin * 2;
        var canvas = document.createElement('canvas');
        canvas.width = qrSize;
        canvas.height = qrSize + 56;
        var ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#000';
        for (var r = 0; r < count; r++) {
            for (var c = 0; c < count; c++) {
                if (qr.isDark(r, c)) {
                    ctx.fillRect(margin + c * cell, margin + r * cell, cell, cell);
                }
            }
        }
        ctx.fillStyle = '#172A6E';
        ctx.font = 'bold 26px Nunito, Arial, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(caption, qrSize / 2, qrSize + 22);
        return canvas.toDataURL('image/png');
    }

    function render() {
        var n = validAmount();
        for (var i = 0; i < labels.length; i++) {
            labels[i].textContent = n !== null ? formatBaht(n) : '฿–';
        }
        if (!qrBox || typeof window.qrcode !== 'function') {
            return;
        }
        if (n === null) {
            qrBox.innerHTML = '<p class="small text-secondary p-3 mb-0">Enter an amount from ' + formatBaht(min) + ' to ' + formatBaht(max) + ' to see the QR code.</p>';
            if (saveLink) {
                saveLink.hidden = true;
            }
            return;
        }
        var qr = buildQr(payload(qrBox.getAttribute('data-pp-tag'), qrBox.getAttribute('data-pp-value'), n));
        qrBox.innerHTML = qrSvg(qr);
        if (saveLink) {
            saveLink.hidden = false;
            saveLink.onclick = function (ev) {
                ev.preventDefault();
                var a = document.createElement('a');
                a.href = qrPng(qr, 'PromptPay ' + formatBaht(n));
                a.download = 'teachluma-support-' + n + '-baht.png';
                document.body.appendChild(a);
                a.click();
                a.remove();
            };
        }
    }

    for (var i = 0; i < presets.length; i++) {
        presets[i].addEventListener('change', function () {
            amountInput.value = this.value;
            amountInput.classList.remove('is-invalid');
            render();
        });
    }

    amountInput.addEventListener('input', function () {
        var v = amountInput.value;
        for (var j = 0; j < presets.length; j++) {
            presets[j].checked = presets[j].value === v;
        }
        clearTimeout(timer);
        timer = setTimeout(render, 250);
    });

    // Arrived from "Other amount" in the after-download message.
    // Focus once the page (and its #give jump) has finished loading, or the
    // browser's own scroll-to-#give can take focus back.
    if (form.getAttribute('data-focus-other') === '1') {
        var focusOther = function () { amountInput.focus({ preventScroll: true }); };
        if (document.readyState === 'complete') {
            focusOther();
        } else {
            window.addEventListener('load', function () { window.setTimeout(focusOther, 0); });
        }
    }

    // The QR library loads with defer as well; draw once everything is in.
    if (document.readyState === 'complete') {
        render();
    } else {
        window.addEventListener('load', render);
        render();
    }
})();
