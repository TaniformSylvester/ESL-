<?php
/**
 * Admin > Donation stats: does the after-download ask work? The last 30
 * days, test gifts always left out.
 *
 *   Downloads             downloads table (every real download is logged there)
 *   Unique downloaders    distinct accounts (or IPs) in it, admins left out
 *   Message shown         donation_events: ask_shown
 *   Amount clicked        donation_events: ask_amount_click (per amount, "Other")
 *   "Maybe later"         donation_events: ask_maybe_later
 *   Payment started       donations rows: a card checkout that opened at Stripe,
 *                         or a PromptPay slip that was uploaded
 *   Payment completed     donations rows approved by the Stripe webhook (card)
 *                         or by an admin in Admin > Donations (PromptPay)
 *
 * The first four come from the browser and are anonymous counts. The last
 * two come only from the server, so they can't be faked by a page visit.
 */
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-functions.php';
require_once __DIR__ . '/../includes/donation-functions.php';

require_admin();

$s = donation_funnel_stats(30);
$pct = static function (int $part, int $whole): string {
    return $whole > 0 ? number_format($part / $whole * 100, 1) . '%' : '–';
};
$clicksTotal = array_sum($s['amount_clicks']);
$startedTotal = $s['started']['promptpay'] + $s['started']['stripe'];
$completedTotal = $s['completed']['promptpay'] + $s['completed']['stripe'];

$pageTitle = 'Donation stats';
require_once __DIR__ . '/../includes/admin-header.php';
?>
<p class="text-secondary">The last <?= (int)$s['days'] ?> days. Test gifts are left out<?= $s['tests_left_out'] ? ' (' . (int)$s['tests_left_out'] . ' in this period)' : '' ?>.</p>

<?php if ($s['downloads_from'] !== null): ?>
    <p class="small text-secondary">The message has only been recorded since <?= e(format_date($s['downloads_from'])) ?>, so Downloads and Unique downloaders are counted from that day too. From <?= e(format_date(date('Y-m-d H:i:s', strtotime($s['downloads_from']) + (int)$s['days'] * 86400))) ?> on, all rows cover the full <?= (int)$s['days'] ?> days.</p>
<?php endif; ?>

<?php if (!$s['events_ready'] || !donations_has_test_flag()): ?>
    <div class="alert alert-warning">Run <code>migrations/add_donation_tracking.sql</code> in phpMyAdmin to start recording the message and to leave test gifts out.</div>
<?php endif; ?>

<div class="card shadow-sm border-0 mb-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th>Step</th><th class="text-end">Count</th><th class="text-end">Of the step above</th><th>Where it comes from</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-semibold">Downloads</td>
                    <td class="text-end"><?= number_format($s['downloads']) ?></td>
                    <td class="text-end text-secondary">–</td>
                    <td class="small text-secondary">Every download the server sent<?= $s['downloads_from'] !== null ? ' since ' . e(format_date($s['downloads_from'])) : '' ?></td>
                </tr>
                <tr>
                    <td class="fw-semibold">Unique downloaders</td>
                    <td class="text-end"><?= number_format($s['unique_downloaders']) ?></td>
                    <td class="text-end"><?= $pct($s['unique_downloaders'], $s['downloads']) ?></td>
                    <td class="small text-secondary">Different people who downloaded (by account), admins left out</td>
                </tr>
                <tr>
                    <td class="fw-semibold">Message shown</td>
                    <td class="text-end"><?= number_format($s['shown']) ?></td>
                    <td class="text-end"><?= $pct($s['shown'], $s['unique_downloaders']) ?></td>
                    <td class="small text-secondary">After-download message appeared (not shown again for 7 or 90 days, or to admins)</td>
                </tr>
                <tr>
                    <td class="fw-semibold">Amount clicked</td>
                    <td class="text-end"><?= number_format($clicksTotal) ?></td>
                    <td class="text-end"><?= $pct($clicksTotal, $s['shown']) ?></td>
                    <td class="small text-secondary">
                        <?php $parts = []; foreach ($s['amount_clicks'] as $k => $n) { $parts[] = ($k === 'other' ? 'Other amount' : format_baht((float)$k)) . ': ' . number_format($n); } ?>
                        <?= e(implode(' · ', $parts)) ?>
                    </td>
                </tr>
                <tr>
                    <td class="fw-semibold">"Maybe later" or closed</td>
                    <td class="text-end"><?= number_format($s['maybe_later']) ?></td>
                    <td class="text-end"><?= $pct($s['maybe_later'], $s['shown']) ?></td>
                    <td class="small text-secondary">Button, close (&times;) or Esc</td>
                </tr>
                <tr>
                    <td class="fw-semibold">Payment started</td>
                    <td class="text-end"><?= number_format($startedTotal) ?></td>
                    <td class="text-end text-secondary">–</td>
                    <td class="small text-secondary">PromptPay slip uploaded: <?= number_format($s['started']['promptpay']) ?> · Card checkout opened: <?= number_format($s['started']['stripe']) ?> (from any page, not only the message)</td>
                </tr>
                <tr>
                    <td class="fw-semibold">Payment completed</td>
                    <td class="text-end"><?= number_format($completedTotal) ?></td>
                    <td class="text-end"><?= $pct($completedTotal, $startedTotal) ?></td>
                    <td class="small text-secondary">
                        PromptPay, approved by you: <?= number_format($s['completed']['promptpay']) ?> (<?= e(format_baht($s['completed_baht']['promptpay'])) ?>)<br>
                        Card, confirmed by Stripe: <?= number_format($s['completed']['stripe']) ?> (<?= e(format_baht($s['completed_baht']['stripe'])) ?>)
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<p class="small text-secondary">The same steps are also sent to Google Analytics as events: <code>donation_ask_shown</code>, <code>donation_ask_amount</code>, <code>donation_ask_later</code> and <code>donation_submit</code>.</p>
<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
