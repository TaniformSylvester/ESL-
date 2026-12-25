<?php
/**
 * Admin > Donations: the free-for-everyone switch, the fundraising goal,
 * and the list of gifts from support.php. PromptPay gifts are approved or
 * rejected here after checking the slip; card gifts are settled by Stripe.
 */
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-functions.php';
require_once __DIR__ . '/../includes/donation-functions.php';
require_once __DIR__ . '/../includes/upload-functions.php';

require_admin();
$admin = current_user();
$tableReady = donations_table_ready();
$settingErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'settings') {
        $goal = trim((string)($_POST['fundraising_goal'] ?? ''));
        $offline = trim((string)($_POST['fundraising_offline_total'] ?? '0'));

        if (!ctype_digit($goal) || (int)$goal < 100 || (int)$goal > 10000000) {
            $settingErrors['fundraising_goal'] = 'Enter a whole number of baht, from 100 to 10,000,000.';
        }
        if ($offline === '') {
            $offline = '0';
        }
        if (!ctype_digit($offline) || (int)$offline > 10000000) {
            $settingErrors['fundraising_offline_total'] = 'Enter a whole number of baht (0 if none).';
        }

        if (!$settingErrors) {
            $values = [
                'free_mode'                 => !empty($_POST['free_mode']) ? '1' : '0',
                'fundraising_enabled'       => !empty($_POST['fundraising_enabled']) ? '1' : '0',
                'fundraising_goal'          => (string)(int)$goal,
                'fundraising_offline_total' => (string)(int)$offline,
            ];
            update_settings($values);
            log_admin_action($admin['id'], 'update_fundraising', sprintf(
                'Free mode %s, support page %s, goal ฿%s, raised elsewhere ฿%s',
                $values['free_mode'] === '1' ? 'on' : 'off',
                $values['fundraising_enabled'] === '1' ? 'on' : 'off',
                number_format((int)$values['fundraising_goal']),
                number_format((int)$values['fundraising_offline_total'])
            ));
            flash_set('success', 'Fundraising settings saved.');
            redirect('admin/donations.php');
        }
    } elseif ($action === 'story') {
        // "About me" on support.php: shown only once both a photo and a story are saved.
        $story = trim((string)($_POST['support_story_text'] ?? ''));
        $values = ['support_story_text' => mb_substr($story, 0, 1200)];
        if (!empty($_POST['remove_photo'])) {
            $values['support_story_photo'] = '';
        }
        if (!empty($_FILES['support_story_photo']['name'])) {
            $upload = handle_upload($_FILES['support_story_photo'], UPLOAD_THUMBNAIL_PATH, ALLOWED_IMAGE_MIME_TYPES, MAX_IMAGE_SIZE_BYTES);
            if ($upload['success'] && $upload['filename'] !== null) {
                $values['support_story_photo'] = $upload['filename'];
            } else {
                $settingErrors['support_story_photo'] = $upload['error'] ?? 'The photo failed to upload.';
            }
        }
        if (!$settingErrors) {
            update_settings($values);
            log_admin_action($admin['id'], 'update_support_story', 'Updated the About me section on the support page');
            flash_set('success', 'Saved. The About me section shows on the support page once it has both a photo and a story.');
            redirect('admin/donations.php');
        }
    } elseif (in_array($action, ['mark_test', 'mark_real'], true) && $tableReady) {
        $id = (int)($_POST['id'] ?? 0);
        if (set_donation_test_flag($id, $action === 'mark_test')) {
            log_admin_action($admin['id'], $action . '_donation', ($action === 'mark_test' ? 'Marked' : 'Unmarked') . " donation #{$id} as a test");
            flash_set('success', $action === 'mark_test' ? "Gift #{$id} is marked as a test. It no longer counts anywhere public." : "Gift #{$id} counts as a real gift again.");
        } else {
            flash_set('error', donations_has_test_flag() ? 'Nothing changed.' : 'Run migrations/add_donation_tracking.sql first.');
        }
        redirect('admin/donations.php?status=' . urlencode((string)($_POST['return_status'] ?? 'all')));
    } elseif (in_array($action, ['approve', 'reject'], true) && $tableReady) {
        $id = (int)($_POST['id'] ?? 0);
        $decision = $action === 'approve' ? 'approved' : 'rejected';
        $note = clean_input($_POST['admin_note'] ?? '');

        if (review_donation($id, $decision, (int)$admin['id'], $note)) {
            log_admin_action($admin['id'], $action . '_donation', ucfirst($decision) . " donation #{$id}");
            flash_set('success', $decision === 'approved' ? 'Gift approved. It now counts towards the goal.' : 'Gift rejected.');
        } else {
            flash_set('error', 'That gift could not be updated (it may already have been reviewed).');
        }
        redirect('admin/donations.php?status=pending');
    }
}

$status = in_array($_GET['status'] ?? '', ['pending', 'approved', 'rejected', 'all'], true) ? $_GET['status'] : 'pending';
$page = max(1, (int)($_GET['page'] ?? 1));
$list = $tableReady ? get_donations_paginated($status, $page, ADMIN_ROWS_PER_PAGE) : ['rows' => [], 'total' => 0];
$totalPages = max(1, (int)ceil($list['total'] / ADMIN_ROWS_PER_PAGE));
$progress = fundraising_progress();
$pendingCount = count_pending_donations();

$pageTitle = 'Donations';
require_once __DIR__ . '/../includes/admin-header.php';
?>
<?php if (!$tableReady): ?>
    <div class="alert alert-warning">
        <strong>One step left:</strong> run <code>migrations/add_donations.sql</code> in phpMyAdmin
        (select the TeachLuma database &gt; SQL tab &gt; paste &gt; Go). Until then the support page shows the goal but can't take gifts.
    </div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold text-uppercase text-secondary mb-3">Goal</h2>
                <p class="mb-1"><span class="h3 fw-bold"><?= e(format_baht($progress['raised'])) ?></span> <span class="text-secondary">of <?= e(format_baht($progress['goal'])) ?></span></p>
                <div class="progress mb-2" style="height:.75rem;" role="progressbar" aria-label="Fundraising goal"
                     aria-valuenow="<?= (int)$progress['percent'] ?>" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar bg-warning" style="width: <?= (int)$progress['percent'] ?>%"></div>
                </div>
                <p class="small text-secondary mb-2"><?= (int)$progress['percent'] ?>% &middot; <?= number_format($progress['supporters']) ?> real approved <?= $progress['supporters'] === 1 ? 'gift' : 'gifts' ?> (tests left out)<?= $pendingCount ? ' &middot; <strong>' . $pendingCount . ' waiting for review</strong>' : '' ?></p>
                <p class="small mb-3">
                    <?php if ($progress['public']): ?>
                        <span class="badge bg-success">Public</span> The total, goal and bar are shown on the site.
                    <?php else: ?>
                        <span class="badge bg-secondary">Hidden</span> The total, goal and bar stay hidden on the site until <?= (int)DONATION_PUBLIC_MIN_GIFTS ?> real gifts are in.
                    <?php endif; ?>
                </p>
                <?php if (!donations_has_test_flag() && $tableReady): ?>
                    <div class="alert alert-warning small py-2">Run <code>migrations/add_donation_tracking.sql</code> to be able to mark test gifts.</div>
                <?php endif; ?>
                <a href="<?= e(base_url('support.php')) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i>View support page</a>
                <a href="<?= e(base_url('admin/donation-stats.php')) ?>" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-chart-simple me-1"></i>Donation stats</a>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold text-uppercase text-secondary mb-3">Settings</h2>
                <form method="post" action="<?= e(base_url('admin/donations.php')) ?>" novalidate>
                    <?php csrf_field(); ?>
                    <input type="hidden" name="action" value="settings">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="free_mode" name="free_mode" value="1" <?= site_is_free() ? 'checked' : '' ?>>
                        <label class="form-check-label" for="free_mode"><strong>Everything free</strong> &mdash; every resource downloads with a free account; Pro plans and upgrade prompts are hidden</label>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="fundraising_enabled" name="fundraising_enabled" value="1" <?= fundraising_enabled() ? 'checked' : '' ?>>
                        <label class="form-check-label" for="fundraising_enabled"><strong>Show the support page</strong> &mdash; "Support Us" in the menu, the goal bar and "Buy us a coffee" notes</label>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold" for="fundraising_goal">Goal (baht)</label>
                            <input type="number" min="100" step="1" class="form-control <?= isset($settingErrors['fundraising_goal']) ? 'is-invalid' : '' ?>" id="fundraising_goal" name="fundraising_goal"
                                   value="<?= e($_POST['fundraising_goal'] ?? (string)(int)fundraising_goal()) ?>">
                            <?php if (isset($settingErrors['fundraising_goal'])): ?><div class="invalid-feedback"><?= e($settingErrors['fundraising_goal']) ?></div><?php endif; ?>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold" for="fundraising_offline_total">Raised elsewhere (baht)</label>
                            <input type="number" min="0" step="1" class="form-control <?= isset($settingErrors['fundraising_offline_total']) ? 'is-invalid' : '' ?>" id="fundraising_offline_total" name="fundraising_offline_total"
                                   value="<?= e($_POST['fundraising_offline_total'] ?? (string)(int)fundraising_offline_total()) ?>">
                            <div class="form-text">Cash or transfers not made through the site. Added to the bar.</div>
                            <?php if (isset($settingErrors['fundraising_offline_total'])): ?><div class="invalid-feedback"><?= e($settingErrors['fundraising_offline_total']) ?></div><?php endif; ?>
                        </div>
                    </div>
                    <p class="small text-secondary mt-3 mb-3">The PromptPay number and QR used on the support page are the ones in <a href="<?= e(base_url('admin/settings.php')) ?>">Settings</a>. Card giving appears automatically when Stripe is switched on.</p>
                    <button type="submit" class="btn btn-primary">Save</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php $storyPhoto = get_setting('support_story_photo', ''); $storyText = get_setting('support_story_text', ''); ?>
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <h2 class="h6 fw-bold text-uppercase text-secondary mb-1">About me (support page)</h2>
        <p class="small text-secondary mb-3">Your photo and a short story, in your own words. This section stays hidden on the support page until both are filled in.
            <?= support_story() ? '<span class="badge bg-success">Shown</span>' : '<span class="badge bg-secondary">Hidden</span>' ?></p>
        <form method="post" action="<?= e(base_url('admin/donations.php')) ?>" enctype="multipart/form-data">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="story">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold" for="support_story_photo">Photo</label>
                    <?php if ($storyPhoto !== ''): ?>
                        <div class="mb-2"><img src="<?= e(UPLOAD_THUMBNAIL_URL . '/' . rawurlencode($storyPhoto)) ?>" alt="" style="width:96px;height:96px;object-fit:cover;border-radius:50%;"></div>
                        <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="remove_photo"><label class="form-check-label small" for="remove_photo">Remove photo</label></div>
                    <?php endif; ?>
                    <input type="file" class="form-control <?= isset($settingErrors['support_story_photo']) ? 'is-invalid' : '' ?>" id="support_story_photo" name="support_story_photo" accept="image/jpeg,image/png,image/webp">
                    <?php if (isset($settingErrors['support_story_photo'])): ?><div class="invalid-feedback"><?= e($settingErrors['support_story_photo']) ?></div><?php endif; ?>
                </div>
                <div class="col-md-8">
                    <label class="form-label small fw-semibold" for="support_story_text">Your story (up to 1,200 characters)</label>
                    <textarea class="form-control" id="support_story_text" name="support_story_text" rows="4" maxlength="1200" placeholder="Who you are and why you started TeachLuma."><?= e($storyText) ?></textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-primary mt-3">Save</button>
        </form>
    </div>
</div>

<ul class="nav nav-pills mb-3">
    <?php foreach (['pending' => 'Waiting for review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $value => $label): ?>
        <li class="nav-item">
            <a class="nav-link <?= $status === $value ? 'active' : '' ?>" href="<?= e(base_url('admin/donations.php?status=' . $value)) ?>">
                <?= e($label) ?><?= $value === 'pending' && $pendingCount ? ' <span class="badge bg-warning text-dark ms-1">' . $pendingCount . '</span>' : '' ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>From</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Message</th>
                    <th>Slip</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($list['rows'])): ?>
                    <tr><td colspan="8" class="text-center text-secondary py-4"><?= $status === 'pending' ? 'Nothing waiting for review.' : 'No gifts yet.' ?></td></tr>
                <?php endif; ?>
                <?php foreach ($list['rows'] as $d): ?>
                    <tr>
                        <td class="small text-secondary text-nowrap"><?= e(format_date($d['created_at'], 'd M Y H:i')) ?></td>
                        <td>
                            <?= e($d['donor_name'] ?? ($d['user_name'] ?? 'Anonymous')) ?>
                            <?php if (!empty($d['show_name'])): ?><span class="badge bg-light text-dark border ms-1" title="Name shown on the supporters list">public</span><?php endif; ?>
                            <?php $email = $d['donor_email'] ?? $d['user_email'] ?? null; ?>
                            <?php if ($email): ?><div class="small text-secondary"><?= e($email) ?></div><?php endif; ?>
                        </td>
                        <td class="fw-semibold text-nowrap"><?= e(format_baht((float)$d['amount'])) ?></td>
                        <td class="small"><?= $d['method'] === 'stripe' ? 'Card (Stripe)' : 'PromptPay QR' ?></td>
                        <td class="small" style="max-width:260px;"><?= e($d['message'] ?? '') ?></td>
                        <td>
                            <?php if (!empty($d['slip_path'])): ?>
                                <a href="<?= e(base_url('admin/donation-slip.php?id=' . (int)$d['id'])) ?>" target="_blank" class="small">View</a>
                            <?php else: ?>
                                <span class="text-secondary small">&mdash;</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                            $badge = match ($d['status']) { 'approved' => 'bg-success', 'rejected' => 'bg-secondary', default => 'bg-warning text-dark' };
                            $label = $d['status'] === 'pending' && $d['method'] === 'stripe' ? 'Not paid' : ucfirst($d['status']);
                            ?>
                            <span class="badge <?= e($badge) ?>"><?= e($label) ?></span>
                            <?php if (!empty($d['is_test'])): ?><span class="badge bg-dark ms-1" title="Left out of every public total and count">Test</span><?php endif; ?>
                            <?php if (!empty($d['admin_note'])): ?><div class="small text-secondary mt-1"><?= e($d['admin_note']) ?></div><?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <?php if ($d['status'] === 'pending' && $d['method'] === 'promptpay'): ?>
                                <form method="post" action="<?= e(base_url('admin/donations.php')) ?>" class="d-inline">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                </form>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#reject-<?= (int)$d['id'] ?>">Reject</button>
                                <div class="collapse mt-2" id="reject-<?= (int)$d['id'] ?>">
                                    <form method="post" action="<?= e(base_url('admin/donations.php')) ?>" onsubmit="return confirm('Reject this gift?');">
                                        <?php csrf_field(); ?>
                                        <input type="hidden" name="action" value="reject">
                                        <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                                        <input type="text" name="admin_note" class="form-control form-control-sm mb-2" placeholder="Note (for your records)" maxlength="255" style="min-width:200px;">
                                        <button type="submit" class="btn btn-sm btn-danger">Confirm Reject</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                            <?php if (donations_has_test_flag()): ?>
                                <form method="post" action="<?= e(base_url('admin/donations.php')) ?>" class="d-inline"
                                      onsubmit="return confirm(<?= e(json_encode(sprintf('%s gift #%d (%s, %s, %s)?', !empty($d['is_test']) ? 'Count as real:' : 'Mark as a test:', (int)$d['id'], format_date($d['created_at'], 'd M Y H:i'), format_baht((float)$d['amount']), $d['method'] === 'stripe' ? 'card' : 'PromptPay'))) ?>);">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="action" value="<?= !empty($d['is_test']) ? 'mark_real' : 'mark_test' ?>">
                                    <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                                    <input type="hidden" name="return_status" value="<?= e($status) ?>">
                                    <button type="submit" class="btn btn-sm btn-link text-secondary p-0 ms-1"><?= !empty($d['is_test']) ? 'Not a test' : 'Mark as test' ?></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4"><?= render_pagination($page, $totalPages) ?></div>
<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
