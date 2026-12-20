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

/** Suggested amounts on support.php: [baht, label, icon]. */
const DONATION_PRESETS = [
    [50,  'A coffee',               'fa-mug-hot'],
    [150, 'A lunch',                'fa-bowl-rice'],
    [300, 'A new lesson pack',      'fa-book-open'],
    [1000, 'A month of hosting',    'fa-server'],
];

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
 * Everything the goal bar needs.
 *
 * @return array{raised: float, goal: float, percent: int, supporters: int, remaining: float}
 */
function fundraising_progress(): array
{
    $raised = fundraising_offline_total();
    $supporters = 0;

    if (donations_table_ready()) {
        $row = getDB()->query(
            "SELECT COALESCE(SUM(amount), 0) AS total, COUNT(*) AS gifts
             FROM donations WHERE status = 'approved' AND currency = 'THB'"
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
    ];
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
 * approved, so a repeated webhook can't count a gift twice.
 */
function record_stripe_donation(int $donationId, string $sessionId, ?int $amountTotalSatang): bool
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

    return $stmt->rowCount() > 0;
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
         WHERE status = 'approved' AND show_name = 1 AND donor_name IS NOT NULL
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
