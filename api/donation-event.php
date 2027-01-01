<?php
/**
 * Saves one anonymous count from the after-download message
 * (assets/js/donation-ask.js) for Admin > Donation stats.
 *
 * Accepts only:
 *   event = ask_shown | ask_amount_click | ask_maybe_later
 *   amount = 50 | 100 | 300 for ask_amount_click (or empty for "Other amount")
 * Anything else is refused. "Payment started" and "Payment completed" are
 * never taken from here: they are read from the server's own donation
 * records, so a browser can't fake them.
 *
 * Spam protection, with no IP address stored anywhere:
 *   - POST only, with the page's session CSRF token
 *   - signed-in accounts only (the message only appears after a download,
 *     and downloads need an account)
 *   - at most 20 events per session per hour
 *   - a site-wide ceiling of 3,000 events per hour
 * The row holds only the event name, the amount and the time.
 */
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/donation-functions.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

function donation_event_reply(int $code, bool $ok, string $error = ''): void
{
    http_response_code($code);
    echo json_encode($ok ? ['success' => true] : ['success' => false, 'error' => $error]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    donation_event_reply(405, false, 'Method not allowed.');
}
if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    donation_event_reply(403, false, 'Invalid request.');
}
if (!is_logged_in()) {
    donation_event_reply(403, false, 'Not signed in.');
}

$event = (string)($_POST['event'] ?? '');
if (!in_array($event, DONATION_CLIENT_EVENTS, true)) {
    donation_event_reply(422, false, 'Unknown event.');
}

$amount = null;
if ($event === 'ask_amount_click') {
    $raw = trim((string)($_POST['amount'] ?? ''));
    if ($raw !== '' && $raw !== 'other') {
        if (!ctype_digit($raw) || !in_array((int)$raw, array_column(DONATION_PRESETS, 0), true)) {
            donation_event_reply(422, false, 'Invalid amount.');
        }
        $amount = (int)$raw;
    }
}

if (too_many_attempts('donation_event', 20, 3600)) {
    donation_event_reply(429, false, 'Too many events.');
}
record_attempt('donation_event');

if (donation_events_ready()) {
    $recent = (int)getDB()->query('SELECT COUNT(*) FROM donation_events WHERE created_at >= NOW() - INTERVAL 1 HOUR')->fetchColumn();
    if ($recent >= 3000) {
        donation_event_reply(429, false, 'Busy.');
    }
}

donation_event_reply(200, record_donation_event($event, $amount));
