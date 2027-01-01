<?php
/**
 * "Support TeachLuma": the free-for-everyone switch and donations towards a
 * fundraising goal (support.php, Admin > Donations).
 *
 * Free mode (setting free_mode, on unless an admin turns it off) makes every
 * resource downloadable with a free account. The per-resource is_free flag
 * is never rewritten, so turning free mode off restores the old Free /
 * Members split exactly. Existing Pro memberships keep running until their
 * expiry date; nothing is cancelled or refunded here.
 *
 * Donations are always in baht. PromptPay gifts come with a slip and count
 * once an admin approves them; card gifts through Stripe count as soon as
 * Stripe confirms the payment (stripe/webhook.php).
 *
 * Requires settings-functions.php (and stripe-functions.php for card gifts).
 */

require_once __DIR__ . '/settings-functions.php';

const DONATION_MIN_THB = 20;
const DONATION_MAX_THB = 100000;
const DONATION_DEFAULT_GOAL_THB = 20000;

/**
 * The total raised, the goal, the progress bar and the gift count stay
 * hidden everywhere on the public site until at least this many real
 * (non-test) gifts have been approved. Change this number to move the line.
 */
const DONATION_PUBLIC_MIN_GIFTS = 5;

/**
 * Suggested amounts: [baht, label, icon]. Used on support.php and in the
 * after-download message, so both always offer the same choices.
 */
const DONATION_PRESETS = [
    [50,  'A coffee',          'fa-mug-hot'],
    [100, 'Two coffees',       'fa-mug-saucer'],
    [300, 'A big thank you',   'fa-heart'],
];

/** Events the browser may report to api/donation-event.php (see record_donation_event()). */
const DONATION_CLIENT_EVENTS = ['ask_shown', 'ask_amount_click', 'ask_maybe_later'];

/** Whether every resource is free to download with an account (the donation model). */
function site_is_free(): bool
{
    return get_setting('free_mode', '1') === '1';
}

/**
 * Whether this resource downloads without Pro. Use this instead of reading
 * $resource['is_free'] directly anywhere a visitor's access or a badge is
 * decided.
 */
function resource_is_free(array $resource): bool
{
    return site_is_free() || !empty($resource['is_free']);
}

/** Whether the support page, header link and goal bar are shown. */
function fundraising_enabled(): bool
{
    return get_setting('fundraising_enabled', '1') === '1';
}

function fundraising_goal(): float
{
    $goal = (float)get_setting('fundraising_goal', (string)DONATION_DEFAULT_GOAL_THB);

    return $goal > 0 ? $goal : DONATION_DEFAULT_GOAL_THB;
}

/** Money raised outside the site (cash, a bank transfer...) that the admin adds to the bar by hand. */
function fundraising_offline_total(): float
{
    return max(0.0, (float)get_setting('fundraising_offline_total', '0'));
}

/**
 * Whether migrations/add_donations.sql has been run. Pages degrade to
 * "no donations yet" instead of a fatal error until it has.
 */
function donations_table_ready(): bool
{
    static $ready = null;

    if ($ready === null) {
        try {
            getDB()->query('SELECT 1 FROM donations LIMIT 1');
            $ready = true;
        } catch (PDOException $e) {
            $ready = false;
        }
    }

    return $ready;
}

/**
 * Whether migrations/add_donation_tracking.sql has added donations.is_test.
 * Until it has, nothing can be marked as a test yet, and the code still
 * runs (it just can't leave test rows out).
 */
function donations_has_test_flag(): bool
{
    static $has = null;

    if ($has === null) {
        $has = false;
        if (donations_table_ready()) {
            try {
                $has = (bool)getDB()->query("SHOW COLUMNS FROM donations LIKE 'is_test'")->fetch();
            } catch (PDOException $e) {
                $has = false;
            }
        }
    }

    return $has;
}

/** SQL condition that leaves test gifts out ("1=1" before the migration has run). */
function donation_real_sql(string $alias = ''): string
{
    return donations_has_test_flag() ? ($alias !== '' ? $alias . '.' : '') . 'is_test = 0' : '1=1';
}

/**
 * Whether the site is using Stripe test keys. Every gift started while it
 * is gets is_test = 1, so test-mode payments never reach a public total.
 */
function stripe_is_test_mode(): bool
{
    $key = defined('STRIPE_SECRET_KEY') ? (string)STRIPE_SECRET_KEY : '';

    return str_starts_with($key, 'sk_test_') || str_starts_with($key, 'rk_test_');
}

/**
 * Everything the goal bar needs. Test gifts are never counted.
 *
 * 'public' is false until DONATION_PUBLIC_MIN_GIFTS real gifts are in: the
 * public pages then show no total, no goal, no bar and no count at all.
 *
 * @return array{raised: float, goal: float, percent: int, supporters: int, remaining: float, public: bool}
 */
function fundraising_progress(): array
{
    $raised = fundraising_offline_total();
    $supporters = 0;

    if (donations_table_ready()) {
        $row = getDB()->query(
            "SELECT COALESCE(SUM(amount), 0) AS total, COUNT(*) AS gifts
             FROM donations WHERE status = 'approved' AND currency = 'THB' AND " . donation_real_sql()
        )->fetch();
        $raised += (float)$row['total'];
        $supporters = (int)$row['gifts'];
    }

    $goal = fundraising_goal();

    return [
        'raised'     => $raised,
        'goal'       => $goal,
        'percent'    => (int)min(100, floor($raised / $goal * 100)),
        'supporters' => $supporters,
        'remaining'  => max(0.0, $goal - $raised),
        'public'     => $supporters >= DONATION_PUBLIC_MIN_GIFTS,
    ];
}

/** The amount a ?amount= link asks for: a whole-baht amount, 'other', or null. */
function requested_donation_amount($raw)
{
    $raw = trim((string)$raw);
    if ($raw === 'other') {
        return 'other';
    }

    return parse_donation_amount($raw);
}

/** Whether the "About me" section on support.php has both a photo and a story. */
function support_story(): ?array
{
    $photo = trim(get_setting('support_story_photo', ''));
    $text = trim(get_setting('support_story_text', ''));

    return ($photo !== '' && $text !== '') ? ['photo' => $photo, 'text' => $text] : null;
}

function format_baht(float $amount): string
{
    return '฿' . number_format($amount, fmod($amount, 1.0) == 0.0 ? 0 : 2);
}

/** Whole-baht amount from user input, or null when outside the allowed range. */
function parse_donation_amount($raw): ?int
{
    $raw = trim(str_replace([',', '฿', ' '], '', (string)$raw));

    if ($raw === '' || !ctype_digit($raw)) {
        return null;
    }

    $amount = (int)$raw;

    return ($amount >= DONATION_MIN_THB && $amount <= DONATION_MAX_THB) ? $amount : null;
}

/**
 * Name, email, message and "show my name" from the support form, cleaned.
 * Errors are keyed by field.
 *
 * @return array{0: array{donor_name: ?string, donor_email: ?string, message: ?string, show_name: int}, 1: array<string,string>}
 */
function donation_donor_fields(array $input): array
{
    $errors = [];
    $name = clean_input($input['donor_name'] ?? '');
    $email = trim((string)($input['donor_email'] ?? ''));
    $message = clean_input($input['message'] ?? '');

    if (mb_strlen($name) > 100) {
        $errors['donor_name'] = 'Please keep your name under 100 characters.';
    }
    if ($email !== '' && (mb_strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        $errors['donor_email'] = 'Please enter a valid email address, or leave it empty.';
    }
    if (mb_strlen($message) > 300) {
        $errors['message'] = 'Please keep your message under 300 characters.';
    }

    $showName = !empty($input['show_name']) && $name !== '' ? 1 : 0;

    return [[
        'donor_name'  => $name !== '' ? $name : null,
        'donor_email' => $email !== '' ? $email : null,
        'message'     => $message !== '' ? $message : null,
        'show_name'   => $showName,
    ], $errors];
}

/**
 * Records a PromptPay gift with its slip, as 'pending' until an admin
 * checks it. The slip goes into the protected payment-proofs folder.
 *
 * @return array{success: bool, errors: array<string,string>, donation_id: ?int}
 */
function submit_donation_slip(?int $userId, array $input, array $file): array
{
    [$donor, $errors] = donation_donor_fields($input);

    $amount = parse_donation_amount($input['amount'] ?? '');
    if ($amount === null) {
        $errors['amount'] = 'Please enter an amount from ' . DONATION_MIN_THB . ' to ' . number_format(DONATION_MAX_THB) . ' baht.';
    }

    $slip = null;
    if (empty($file['name'])) {
        $errors['slip'] = 'Please add your payment slip (a screenshot is fine) so we can match your gift.';
    } elseif (empty($errors)) {
        $upload = handle_upload($file, UPLOAD_BASE_PATH . '/payment-proofs', ALLOWED_IMAGE_MIME_TYPES, MAX_IMAGE_SIZE_BYTES);
        if (!$upload['success'] || $upload['filename'] === null) {
            $errors['slip'] = $upload['error'] ?? 'The slip failed to upload. Please try again.';
        } else {
            $slip = $upload['filename'];
        }
    }

    if (!empty($errors)) {
        return ['success' => false, 'errors' => $errors, 'donation_id' => null];
    }

    $db = getDB();
    $db->prepare(
        "INSERT INTO donations (user_id, donor_name, donor_email, amount, currency, method, message, show_name, slip_path, status)
         VALUES (?, ?, ?, ?, 'THB', 'promptpay', ?, ?, ?, 'pending')"
    )->execute([$userId, $donor['donor_name'], $donor['donor_email'], $amount, $donor['message'], $donor['show_name'], $slip]);

    return ['success' => true, 'errors' => [], 'donation_id' => (int)$db->lastInsertId()];
}

/**
 * Starts a one-off Stripe Checkout for a gift (card, plus Stripe's own
 * PromptPay). A 'pending' row is written first so the webhook can approve
 * exactly that row; abandoned checkouts simply stay pending and never count.
 *
 * @return array{success: bool, url: ?string, errors: array<string,string>}
 */
function create_donation_checkout(?int $userId, array $input): array
{
    [$donor, $errors] = donation_donor_fields($input);

    $amount = parse_donation_amount($input['amount'] ?? '');
    if ($amount === null) {
        $errors['amount'] = 'Please enter an amount from ' . DONATION_MIN_THB . ' to ' . number_format(DONATION_MAX_THB) . ' baht.';
    }
    if (!STRIPE_ENABLED) {
        $errors['method'] = 'Card payments are not available right now. Please use the PromptPay QR.';
    }
    if (!empty($errors)) {
        return ['success' => false, 'url' => null, 'errors' => $errors];
    }

    $db = getDB();
    $db->prepare(
        "INSERT INTO donations (user_id, donor_name, donor_email, amount, currency, method, message, show_name, status)
         VALUES (?, ?, ?, ?, 'THB', 'stripe', ?, ?, 'pending')"
    )->execute([$userId, $donor['donor_name'], $donor['donor_email'], $amount, $donor['message'], $donor['show_name']]);
    $donationId = (int)$db->lastInsertId();
    if (stripe_is_test_mode() && donations_has_test_flag()) {
        $db->prepare('UPDATE donations SET is_test = 1 WHERE id = ?')->execute([$donationId]);
    }

    $params = [
        'mode'                 => 'payment',
        'payment_method_types' => stripe_payment_methods_for('THB'),
        'submit_type'          => 'donate',
        'success_url'          => base_url('support.php?thanks=card'),
        'cancel_url'           => base_url('support.php?cancelled=1'),
        'line_items'           => [[
            'quantity'   => 1,
            'price_data' => [
                'currency'     => 'thb',
                'unit_amount'  => $amount * 100,
                'product_data' => ['name' => 'Support ' . SITE_NAME],
            ],
        ]],
        'metadata' => [
            'type'        => 'donation',
            'donation_id' => (string)$donationId,
        ],
    ];
    if ($donor['donor_email'] !== null) {
        $params['customer_email'] = $donor['donor_email'];
    }

    $result = stripe_api_request('POST', 'checkout/sessions', $params);

    if (!$result || isset($result['error']) || empty($result['url'])) {
        error_log('Stripe donation checkout failed: ' . ($result['error']['message'] ?? 'unknown error'));
        $db->prepare("UPDATE donations SET status = 'rejected', admin_note = 'Checkout could not start' WHERE id = ?")->execute([$donationId]);
        return ['success' => false, 'url' => null, 'errors' => ['method' => 'Could not start the card payment. Please try again, or use the PromptPay QR.']];
    }

    $db->prepare('UPDATE donations SET stripe_session_id = ? WHERE id = ?')->execute([(string)$result['id'], $donationId]);

    return ['success' => true, 'url' => (string)$result['url'], 'errors' => []];
}

/**
 * Called by the webhook once Stripe confirms the money cleared. Takes the
 * amount Stripe actually charged, and only ever moves a row from pending to
 * approved, so a repeated webhook can't count a gift twice. A payment made
 * in Stripe test mode ($livemode false) is marked as a test.
 */
function record_stripe_donation(int $donationId, string $sessionId, ?int $amountTotalSatang, bool $livemode = true): bool
{
    if ($donationId <= 0 || $sessionId === '' || !donations_table_ready()) {
        return false;
    }

    // $amountTotalSatang is null when the donor paid in another currency
    // (Adaptive Pricing): the row keeps the baht amount they chose.
    $stmt = getDB()->prepare(
        "UPDATE donations SET status = 'approved', amount = COALESCE(?, amount), stripe_session_id = ?, reviewed_at = NOW()
         WHERE id = ? AND method = 'stripe' AND status = 'pending'
           AND (stripe_session_id IS NULL OR stripe_session_id = ?)"
    );
    $stmt->execute([$amountTotalSatang === null ? null : $amountTotalSatang / 100, $sessionId, $donationId, $sessionId]);
    $approved = $stmt->rowCount() > 0;

    if (!$livemode && donations_has_test_flag()) {
        getDB()->prepare("UPDATE donations SET is_test = 1 WHERE id = ? AND method = 'stripe'")->execute([$donationId]);
    }

    return $approved;
}

/**
 * Approved supporters who chose to show their name, newest first.
 *
 * @return list<array{donor_name: string, message: ?string, created_at: string}>
 */
function get_public_supporters(int $limit = 12): array
{
    if (!donations_table_ready()) {
        return [];
    }

    $stmt = getDB()->prepare(
        "SELECT donor_name, message, created_at FROM donations
         WHERE status = 'approved' AND show_name = 1 AND donor_name IS NOT NULL AND " . donation_real_sql() . "
         ORDER BY COALESCE(reviewed_at, created_at) DESC LIMIT ?"
    );
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

// -----------------------------------------------------------------------
// ADMIN
// -----------------------------------------------------------------------

function get_donation_by_id(int $id): ?array
{
    $stmt = getDB()->prepare('SELECT * FROM donations WHERE id = ?');
    $stmt->execute([$id]);

    return $stmt->fetch() ?: null;
}

/**
 * @return array{rows: array, total: int}
 */
function get_donations_paginated(string $status, int $page, int $perPage): array
{
    $where = '';
    $params = [];
    if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
        $where = 'WHERE d.status = ?';
        $params[] = $status;
    }
    // Card checkouts that were opened but never paid are noise in the
    // pending list: they can't be approved by hand anyway.
    if ($status === 'pending') {
        $where .= " AND d.method = 'promptpay'";
    }

    $db = getDB();
    $count = $db->prepare("SELECT COUNT(*) FROM donations d $where");
    $count->execute($params);

    $stmt = $db->prepare(
        "SELECT d.*, CONCAT(u.first_name, ' ', u.last_name) AS user_name, u.email AS user_email
         FROM donations d LEFT JOIN users u ON u.id = d.user_id
         $where ORDER BY d.created_at DESC LIMIT ? OFFSET ?"
    );
    $i = 1;
    foreach ($params as $p) {
        $stmt->bindValue($i++, $p);
    }
    $stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
    $stmt->bindValue($i, max(0, ($page - 1) * $perPage), PDO::PARAM_INT);
    $stmt->execute();

    return ['rows' => $stmt->fetchAll(), 'total' => (int)$count->fetchColumn()];
}

function count_pending_donations(): int
{
    if (!donations_table_ready()) {
        return 0;
    }

    return (int)getDB()->query("SELECT COUNT(*) FROM donations WHERE status = 'pending' AND method = 'promptpay'")->fetchColumn();
}

/** Marks a gift as a test (left out of every public total and count), or back as real. */
function set_donation_test_flag(int $id, bool $isTest): bool
{
    if (!donations_has_test_flag()) {
        return false;
    }
    $stmt = getDB()->prepare('UPDATE donations SET is_test = ? WHERE id = ?');
    $stmt->execute([$isTest ? 1 : 0, $id]);

    return $stmt->rowCount() > 0;
}

/** Approves or rejects a PromptPay gift. Card gifts are settled by Stripe only. */
function review_donation(int $id, string $decision, int $adminId, string $note = ''): bool
{
    if (!in_array($decision, ['approved', 'rejected'], true)) {
        return false;
    }

    $stmt = getDB()->prepare(
        "UPDATE donations SET status = ?, admin_note = ?, reviewed_by = ?, reviewed_at = NOW()
         WHERE id = ? AND method = 'promptpay' AND status = 'pending'"
    );
    $stmt->execute([$decision, $note !== '' ? mb_substr($note, 0, 255) : null, $adminId, $id]);

    return $stmt->rowCount() > 0;
}

// -----------------------------------------------------------------------
// MEASURING THE ASK (api/donation-event.php, Admin > Donation stats)
// -----------------------------------------------------------------------

/** Whether migrations/add_donation_tracking.sql has created donation_events. */
function donation_events_ready(): bool
{
    static $ready = null;

    if ($ready === null) {
        try {
            getDB()->query('SELECT 1 FROM donation_events LIMIT 1');
            $ready = true;
        } catch (PDOException $e) {
            $ready = false;
        }
    }

    return $ready;
}

/**
 * Saves one anonymous event from the after-download message: only the event
 * name, the amount (for an amount click; null for "Other amount") and the
 * time. No user, email, IP address or browser details are stored.
 *
 * Returns false for anything not on the list, so the table can only ever
 * hold these three kinds of row.
 */
function record_donation_event(string $event, ?int $amount = null): bool
{
    if (!in_array($event, DONATION_CLIENT_EVENTS, true) || !donation_events_ready()) {
        return false;
    }
    if ($event === 'ask_amount_click') {
        $presets = array_column(DONATION_PRESETS, 0);
        if ($amount !== null && !in_array($amount, $presets, true)) {
            return false;
        }
    } else {
        $amount = null;
    }

    getDB()->prepare('INSERT INTO donation_events (event, amount) VALUES (?, ?)')->execute([$event, $amount]);

    return true;
}

/**
 * The numbers for Admin > Donation stats, for the last $days days.
 * Test gifts are always left out.
 *
 * @return array<string, mixed>
 */
/**
 * When the message tracking began: the earlier of the day donation_events
 * was created (information_schema) and its first recorded event. Null if
 * neither is known.
 */
function donation_tracking_started(): ?string
{
    $db = getDB();
    $dates = [];
    try {
        $created = $db->query(
            "SELECT CREATE_TIME FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'donation_events'"
        )->fetchColumn();
        if ($created) {
            $dates[] = (string)$created;
        }
    } catch (PDOException $e) {
        // Some hosts hide information_schema; the first event still works.
    }
    $first = $db->query('SELECT MIN(created_at) FROM donation_events')->fetchColumn();
    if ($first) {
        $dates[] = (string)$first;
    }
    // The earlier one: a rebuilt table gets a newer CREATE_TIME.
    return $dates ? min($dates) : null;
}

function donation_funnel_stats(int $days = 30): array
{
    $db = getDB();
    $since = date('Y-m-d H:i:s', time() - $days * 86400);
    $stats = [
        'days'            => $days,
        'downloads'       => 0,
        'unique_downloaders' => 0,
        'downloads_from'  => null,   // set when tracking began inside the period
        'events_ready'    => donation_events_ready(),
        'shown'           => 0,
        'maybe_later'     => 0,
        'amount_clicks'   => [],
        'started'         => ['promptpay' => 0, 'stripe' => 0],
        'completed'       => ['promptpay' => 0, 'stripe' => 0],
        'completed_baht'  => ['promptpay' => 0.0, 'stripe' => 0.0],
        'tests_left_out'  => 0,
    ];
    foreach (DONATION_PRESETS as [$baht]) {
        $stats['amount_clicks'][(string)$baht] = 0;
    }
    $stats['amount_clicks']['other'] = 0;

    // The message is only recorded since donation_events was created. Until
    // that is a full period ago, count downloads from the same day, so the
    // percentages compare the same days.
    $downloadsSince = $since;
    $trackingStart = $stats['events_ready'] ? donation_tracking_started() : null;
    if ($trackingStart !== null && $trackingStart > $since) {
        $downloadsSince = $trackingStart;
        $stats['downloads_from'] = $trackingStart;
    }

    $stmt = $db->prepare('SELECT COUNT(*) FROM downloads WHERE downloaded_at >= ?');
    $stmt->execute([$downloadsSince]);
    $stats['downloads'] = (int)$stmt->fetchColumn();

    // Different people who downloaded (by account, or by IP for any download
    // without one), admins left out: they never see the message.
    $stmt = $db->prepare(
        "SELECT COUNT(DISTINCT COALESCE(CONCAT('u', d.user_id), CONCAT('ip', d.ip_address)))
         FROM downloads d LEFT JOIN users u ON u.id = d.user_id
         WHERE d.downloaded_at >= ? AND (u.role IS NULL OR u.role <> 'admin')"
    );
    $stmt->execute([$downloadsSince]);
    $stats['unique_downloaders'] = (int)$stmt->fetchColumn();

    if ($stats['events_ready']) {
        $stmt = $db->prepare('SELECT event, amount, COUNT(*) AS n FROM donation_events WHERE created_at >= ? GROUP BY event, amount');
        $stmt->execute([$since]);
        foreach ($stmt->fetchAll() as $row) {
            $n = (int)$row['n'];
            if ($row['event'] === 'ask_shown') {
                $stats['shown'] += $n;
            } elseif ($row['event'] === 'ask_maybe_later') {
                $stats['maybe_later'] += $n;
            } elseif ($row['event'] === 'ask_amount_click') {
                $key = $row['amount'] === null ? 'other' : (string)(int)$row['amount'];
                if (isset($stats['amount_clicks'][$key])) {
                    $stats['amount_clicks'][$key] += $n;
                }
            }
        }
    }

    if (donations_table_ready()) {
        $real = donation_real_sql();
        // Started: a card checkout that actually opened at Stripe, or a
        // PromptPay slip that was uploaded. Each creates one row.
        $stmt = $db->prepare(
            "SELECT method, COUNT(*) FROM donations
             WHERE created_at >= ? AND $real
               AND NOT (method = 'stripe' AND status = 'rejected' AND stripe_session_id IS NULL)
             GROUP BY method"
        );
        $stmt->execute([$since]);
        foreach ($stmt->fetchAll(PDO::FETCH_NUM) as [$method, $n]) {
            $stats['started'][$method] = (int)$n;
        }

        // Completed: card gifts approved by the Stripe webhook, PromptPay
        // gifts approved by hand in Admin > Donations. Dated by approval.
        $stmt = $db->prepare(
            "SELECT method, COUNT(*), COALESCE(SUM(amount), 0) FROM donations
             WHERE status = 'approved' AND COALESCE(reviewed_at, created_at) >= ? AND $real
             GROUP BY method"
        );
        $stmt->execute([$since]);
        foreach ($stmt->fetchAll(PDO::FETCH_NUM) as [$method, $n, $sum]) {
            $stats['completed'][$method] = (int)$n;
            $stats['completed_baht'][$method] = (float)$sum;
        }

        if (donations_has_test_flag()) {
            $stmt = $db->prepare('SELECT COUNT(*) FROM donations WHERE is_test = 1 AND created_at >= ?');
            $stmt->execute([$since]);
            $stats['tests_left_out'] = (int)$stmt->fetchColumn();
        }
    }

    return $stats;
}
