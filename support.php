<?php
/**
 * "Support TeachLuma": the fundraising page that replaces paid plans.
 * Every resource is free (see includes/donation-functions.php); this page
 * shows the goal, the reasons, and takes gifts by PromptPay QR (slip,
 * approved in Admin > Donations) or by card through Stripe (approved
 * automatically by stripe/webhook.php).
 */
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/upload-functions.php';
require_once __DIR__ . '/includes/promptpay-functions.php';
require_once __DIR__ . '/includes/stripe-functions.php';
require_once __DIR__ . '/includes/donation-functions.php';
require_once __DIR__ . '/includes/resource-functions.php';

if (!fundraising_enabled()) {
    redirect('resources.php');
}

$isLoggedIn = is_logged_in();
$userId = $isLoggedIn ? (int)$_SESSION['user_id'] : null;
$scanToPay = scan_to_pay_config();
$cardOn = STRIPE_ENABLED;
$tableReady = donations_table_ready();
$canGive = $tableReady && ($scanToPay !== null || $cardOn);

$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canGive) {
    require_csrf();
    $old = $_POST;
    $action = (string)($_POST['action'] ?? '');

    if (too_many_attempts('donation', 8, 3600)) {
        $errors['form'] = 'That was a lot of attempts in a short time. Please wait a little and try again.';
    } elseif ($action === 'card' && $cardOn) {
        record_attempt('donation');
        $result = create_donation_checkout($userId, $_POST);
        if ($result['success']) {
            header('Location: ' . $result['url'], true, 303);
            exit;
        }
        $errors = $result['errors'];
    } elseif ($action === 'promptpay' && $scanToPay !== null) {
        record_attempt('donation');
        $result = submit_donation_slip($userId, $_POST, $_FILES['slip'] ?? []);
        if ($result['success']) {
            redirect('support.php?thanks=promptpay#give');
        }
        $errors = $result['errors'];
    } else {
        $errors['form'] = 'Please choose how you would like to give.';
    }
}

$thanks = (string)($_GET['thanks'] ?? '');
$progress = fundraising_progress();
$supporters = get_public_supporters(12);
$totalResources = get_published_resource_count();

$selectedAmount = parse_donation_amount($old['amount'] ?? '') ?? DONATION_PRESETS[0][0];
$isPreset = in_array($selectedAmount, array_column(DONATION_PRESETS, 0), true);
$openTab = (($old['action'] ?? '') === 'card' || $scanToPay === null) ? 'card' : 'promptpay';
$promptTarget = $scanToPay !== null && $scanToPay['mode'] === 'generated' ? promptpay_target($scanToPay['promptpay_id']) : null;

// Why the money is needed. Plain and specific: what a gift pays for.
$reasons = [
    ['fa-server', 'Keep the site online', 'Hosting, storage and bandwidth for thousands of downloads every month, so files open fast wherever you teach.'],
    ['fa-book-open', 'Make new resources every week', 'Worksheets, lesson packs, slides and answer keys, checked and laid out ready to print.'],
    ['fa-gamepad', 'Build more classroom games and tools', 'Games that run in the browser on a classroom screen, with no downloads and no sign-up for students.'],
    ['fa-unlock', 'Keep everything free', 'No paywalls and no "members only" locks, for teachers who can\'t pay for resources.'],
];

$pageTitle = 'Support ' . SITE_NAME . ' — Help Us Raise ' . format_baht($progress['goal']);
$pageDescription = 'Every ' . SITE_NAME . ' resource is free for teachers. Help us raise ' . format_baht($progress['goal'])
    . ' to keep the site online and keep making new worksheets, lesson packs and classroom games. Give by PromptPay QR or card.';
require_once __DIR__ . '/includes/header.php';
?>
<div class="support-hero py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <p class="text-uppercase fw-bold small text-primary mb-2"><i class="fa-solid fa-heart me-1" aria-hidden="true"></i>Free for every teacher</p>
                <h1 class="fw-bold mb-3">Help keep <?= e(SITE_NAME) ?> free</h1>
                <p class="lead text-secondary mb-4">
                    All <?= number_format($totalResources) ?> resources on <?= e(SITE_NAME) ?> are free to download with a free account.
                    We're raising <strong><?= e(format_baht($progress['goal'])) ?></strong> to keep the site running and keep new resources coming.
                    If our worksheets have saved you an evening of planning, you can buy us a coffee.
                </p>

                <div class="support-goal card border-0 shadow-sm text-start mx-auto">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-2">
                            <div>
                                <span class="display-6 fw-bold text-primary"><?= e(format_baht($progress['raised'])) ?></span>
                                <span class="text-secondary">raised of <?= e(format_baht($progress['goal'])) ?></span>
                            </div>
                            <span class="fw-bold"><?= (int)$progress['percent'] ?>%</span>
                        </div>
                        <div class="progress support-progress support-progress-lg mb-2" role="progressbar" aria-label="Fundraising goal"
                             aria-valuenow="<?= (int)$progress['percent'] ?>" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar" style="width: <?= max(2, (int)$progress['percent']) ?>%"></div>
                        </div>
                        <p class="small text-secondary mb-0">
                            <?php if ($progress['remaining'] > 0): ?>
                                <?= e(format_baht($progress['remaining'])) ?> to go<?= $progress['supporters'] > 0 ? ' &middot; ' . number_format($progress['supporters']) . ' ' . ($progress['supporters'] === 1 ? 'gift' : 'gifts') . ' so far' : '' ?>.
                            <?php else: ?>
                                We reached our goal. Thank you! Gifts now go towards the next round of resources.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <a href="#give" class="btn btn-warning btn-lg mt-4 px-4"><i class="fa-solid fa-mug-hot me-2" aria-hidden="true"></i>Buy us a coffee</a>
            </div>
        </div>
    </div>
</div>

<div class="container py-5">
    <h2 class="h3 fw-bold text-center mb-2">What <?= e(format_baht($progress['goal'])) ?> pays for</h2>
    <p class="text-secondary text-center mb-4 mx-auto" style="max-width:600px;">Every baht goes back into the site.</p>
    <div class="row g-4 mb-5">
        <?php foreach ($reasons as [$icon, $title, $text]): ?>
            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="support-reason-icon mb-3"><i class="fa-solid <?= e($icon) ?>" aria-hidden="true"></i></div>
                        <h3 class="h6 fw-bold"><?= e($title) ?></h3>
                        <p class="small text-secondary mb-0"><?= e($text) ?></p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <section id="give" class="row justify-content-center scroll-mt" aria-labelledby="give-title">
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <h2 class="h3 fw-bold mb-1" id="give-title"><i class="fa-solid fa-mug-hot me-2 text-warning" aria-hidden="true"></i>Buy us a coffee</h2>
                    <p class="text-secondary mb-4">Any amount helps. You don't need an account to give.</p>

                    <?php if ($thanks === 'promptpay'): ?>
                        <div class="alert alert-success" role="status">
                            <strong>Thank you so much!</strong> We've got your slip. Once we've matched it, usually within a day, your gift is added to the total above.
                        </div>
                    <?php elseif ($thanks === 'card'): ?>
                        <div class="alert alert-success" role="status">
                            <strong>Thank you so much!</strong> Your card payment went through. It can take a minute to appear in the total above.
                        </div>
                    <?php elseif (isset($_GET['cancelled'])): ?>
                        <div class="alert alert-secondary" role="status">The card payment was cancelled, and nothing was charged. You can try again, or use the PromptPay QR.</div>
                    <?php endif; ?>

                    <?php if (!$canGive): ?>
                        <div class="alert alert-info mb-0">
                            Online giving opens very soon. In the meantime, the best way to help is to share <?= e(SITE_NAME) ?> with other teachers.
                            Questions? Email <a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a>.
                        </div>
                    <?php else: ?>

                    <?php if ($errors): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= e($errors['form'] ?? $errors['method'] ?? 'Please check the highlighted fields and try again.') ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(base_url('support.php')) ?>#give" enctype="multipart/form-data" id="donation-form" novalidate
                          data-min="<?= (int)DONATION_MIN_THB ?>" data-max="<?= (int)DONATION_MAX_THB ?>">
                        <?php csrf_field(); ?>

                        <fieldset class="mb-4">
                            <legend class="h6 fw-bold">1. Choose an amount</legend>
                            <div class="row g-2 support-amounts">
                                <?php foreach (DONATION_PRESETS as $i => [$baht, $label, $icon]): ?>
                                    <div class="col-6 col-md-3">
                                        <input type="radio" class="btn-check" name="amount_choice" id="amount-<?= $i ?>" value="<?= (int)$baht ?>"
                                               <?= $isPreset && $selectedAmount === $baht ? 'checked' : '' ?>>
                                        <label class="btn btn-outline-primary w-100 support-amount" for="amount-<?= $i ?>">
                                            <i class="fa-solid <?= e($icon) ?> d-block mb-1" aria-hidden="true"></i>
                                            <span class="fw-bold d-block"><?= e(format_baht($baht)) ?></span>
                                            <span class="small"><?= e($label) ?></span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="mt-3" style="max-width:260px;">
                                <label class="form-label small fw-semibold" for="amount">Or enter your own amount (baht)</label>
                                <div class="input-group">
                                    <span class="input-group-text">฿</span>
                                    <input type="number" class="form-control <?= isset($errors['amount']) ? 'is-invalid' : '' ?>" id="amount" name="amount"
                                           min="<?= (int)DONATION_MIN_THB ?>" max="<?= (int)DONATION_MAX_THB ?>" step="1" inputmode="numeric"
                                           value="<?= (int)$selectedAmount ?>" required>
                                </div>
                                <?php if (isset($errors['amount'])): ?><div class="invalid-feedback d-block"><?= e($errors['amount']) ?></div><?php endif; ?>
                            </div>
                        </fieldset>

                        <fieldset class="mb-4">
                            <legend class="h6 fw-bold">2. About you <span class="fw-normal text-secondary small">(all optional)</span></legend>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="donor_name">Your name</label>
                                    <input type="text" class="form-control <?= isset($errors['donor_name']) ? 'is-invalid' : '' ?>" id="donor_name" name="donor_name" maxlength="100"
                                           value="<?= e($old['donor_name'] ?? ($isLoggedIn ? trim((current_user()['first_name'] ?? '')) : '')) ?>" autocomplete="name">
                                    <?php if (isset($errors['donor_name'])): ?><div class="invalid-feedback d-block"><?= e($errors['donor_name']) ?></div><?php endif; ?>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="donor_email">Email <span class="fw-normal text-secondary">(only to say thank you)</span></label>
                                    <input type="email" class="form-control <?= isset($errors['donor_email']) ? 'is-invalid' : '' ?>" id="donor_email" name="donor_email" maxlength="255"
                                           value="<?= e($old['donor_email'] ?? ($isLoggedIn ? (current_user()['email'] ?? '') : '')) ?>" autocomplete="email">
                                    <?php if (isset($errors['donor_email'])): ?><div class="invalid-feedback d-block"><?= e($errors['donor_email']) ?></div><?php endif; ?>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold" for="message">A message for us</label>
                                    <textarea class="form-control <?= isset($errors['message']) ? 'is-invalid' : '' ?>" id="message" name="message" rows="2" maxlength="300"
                                              placeholder="What do you teach? What should we make next?"><?= e($old['message'] ?? '') ?></textarea>
                                    <?php if (isset($errors['message'])): ?><div class="invalid-feedback d-block"><?= e($errors['message']) ?></div><?php endif; ?>
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="show_name" name="show_name" value="1" <?= !empty($old['show_name']) ? 'checked' : '' ?>>
                                        <label class="form-check-label small" for="show_name">Show my name and message on the supporters list (we never show amounts)</label>
                                    </div>
                                </div>
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend class="h6 fw-bold">3. Give</legend>
                            <?php if ($scanToPay !== null && $cardOn): ?>
                                <ul class="nav nav-pills gap-2 mb-3" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link <?= $openTab === 'promptpay' ? 'active' : '' ?>" id="tab-promptpay" data-bs-toggle="pill" data-bs-target="#pay-promptpay" type="button" role="tab"
                                                aria-controls="pay-promptpay" aria-selected="<?= $openTab === 'promptpay' ? 'true' : 'false' ?>"><i class="fa-solid fa-qrcode me-2" aria-hidden="true"></i>PromptPay QR</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link <?= $openTab === 'card' ? 'active' : '' ?>" id="tab-card" data-bs-toggle="pill" data-bs-target="#pay-card" type="button" role="tab"
                                                aria-controls="pay-card" aria-selected="<?= $openTab === 'card' ? 'true' : 'false' ?>"><i class="fa-solid fa-credit-card me-2" aria-hidden="true"></i>Card</button>
                                    </li>
                                </ul>
                            <?php endif; ?>

                            <div class="tab-content">
                                <?php if ($scanToPay !== null): ?>
                                <div class="tab-pane fade <?= $openTab === 'promptpay' ? 'show active' : '' ?>" id="pay-promptpay" role="tabpanel" aria-labelledby="tab-promptpay" tabindex="0">
                                    <div class="row g-4 align-items-start">
                                        <div class="col-md-5">
                                            <div class="scan-qr-card text-center">
                                                <div class="scan-qr-brand">PromptPay</div>
                                                <?php if ($promptTarget !== null): ?>
                                                    <div class="scan-qr" data-donation-qr
                                                         data-pp-tag="<?= e($promptTarget['tag']) ?>" data-pp-value="<?= e($promptTarget['value']) ?>">
                                                        <noscript><p class="small text-secondary p-3 mb-0">Turn on JavaScript to see the QR code, or pay the PromptPay number below.</p></noscript>
                                                    </div>
                                                <?php else: ?>
                                                    <img class="scan-qr scan-qr-image" src="<?= e($scanToPay['qr_image_url']) ?>" alt="PromptPay QR code" width="240" height="240">
                                                <?php endif; ?>
                                                <p class="scan-qr-amount mb-0" data-donation-amount-label><?= e(format_baht($selectedAmount)) ?></p>
                                                <?php if ($promptTarget === null): ?>
                                                    <p class="small text-secondary mb-0">Type this amount when you pay.</p>
                                                <?php endif; ?>
                                                <?php if ($scanToPay['account_name'] !== ''): ?>
                                                    <p class="small mb-0 mt-2">To <strong><?= e($scanToPay['account_name']) ?></strong></p>
                                                <?php endif; ?>
                                                <?php if ($promptTarget !== null): ?>
                                                    <p class="small text-secondary mb-0">PromptPay <?= e(format_promptpay_id($scanToPay['promptpay_id'])) ?></p>
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($promptTarget !== null): ?>
                                                <a class="btn btn-soft w-100 mt-3" href="#" data-donation-qr-save hidden><i class="fa-solid fa-download me-2" aria-hidden="true"></i>Save QR image</a>
                                                <p class="small text-secondary mt-2 mb-0">Giving from this phone? Save the QR, then choose <em>Scan from photo</em> in your banking app.</p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-7">
                                            <ol class="scan-steps">
                                                <li><strong>Scan the QR</strong> with any Thai banking app.</li>
                                                <li><strong>Check the amount<?= $scanToPay['account_name'] !== '' ? ' and name' : '' ?></strong>, then confirm.</li>
                                                <li><strong>Add your slip</strong> below so we can match your gift and add it to the total.</li>
                                            </ol>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold" for="slip">Payment slip</label>
                                                <input type="file" class="form-control <?= isset($errors['slip']) ? 'is-invalid' : '' ?>" id="slip" name="slip" accept="image/jpeg,image/png,image/webp">
                                                <div class="form-text">A screenshot of the slip from your banking app (JPG, PNG or WebP).</div>
                                                <?php if (isset($errors['slip'])): ?><div class="invalid-feedback d-block"><?= e($errors['slip']) ?></div><?php endif; ?>
                                            </div>
                                            <button type="submit" name="action" value="promptpay" class="btn btn-accent btn-lg w-100"
                                                    data-ga-event="donation_submit" data-ga-params="<?= e(json_encode(['method' => 'promptpay'])) ?>">
                                                <i class="fa-solid fa-paper-plane me-2" aria-hidden="true"></i>Send my slip &middot; <span data-donation-amount-label><?= e(format_baht($selectedAmount)) ?></span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if ($cardOn): ?>
                                <div class="tab-pane fade <?= $openTab === 'card' ? 'show active' : '' ?>" id="pay-card" role="tabpanel" aria-labelledby="tab-card" tabindex="0">
                                    <p class="text-secondary">Pay securely by card through Stripe. Any card from any country works; the amount is charged in Thai baht and your bank converts it.</p>
                                    <button type="submit" name="action" value="card" class="btn btn-accent btn-lg w-100"
                                            data-ga-event="donation_submit" data-ga-params="<?= e(json_encode(['method' => 'card'])) ?>">
                                        <i class="fa-solid fa-lock me-2" aria-hidden="true"></i>Give <span data-donation-amount-label><?= e(format_baht($selectedAmount)) ?></span> by card
                                    </button>
                                </div>
                                <?php endif; ?>
                            </div>
                        </fieldset>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <?php if ($supporters): ?>
    <section class="mt-5" aria-labelledby="supporters-title">
        <h2 class="h4 fw-bold text-center mb-4" id="supporters-title">Thank you to our supporters</h2>
        <div class="row g-3 justify-content-center">
            <?php foreach ($supporters as $s): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <p class="fw-bold mb-1"><i class="fa-solid fa-heart text-danger me-1" aria-hidden="true"></i><?= e($s['donor_name']) ?></p>
                            <?php if (!empty($s['message'])): ?>
                                <p class="small text-secondary mb-0">&ldquo;<?= e($s['message']) ?>&rdquo;</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="mt-5 row justify-content-center" aria-labelledby="support-faq-title">
        <div class="col-lg-8">
            <h2 class="h4 fw-bold mb-3" id="support-faq-title">Questions</h2>
            <div class="accordion" id="supportFaq">
                <?php
                $faqs = [
                    ['Are all the resources really free?', 'Yes. Every worksheet, lesson pack and answer key can be downloaded with a free account. Giving is completely optional and doesn\'t unlock anything extra.'],
                    ['Why do I need an account to download?', 'A free account lets you keep favorites and your download history, and helps us see which resources teachers use most, so we know what to make next.'],
                    ['How long does a PromptPay gift take to show?', 'We match each slip by hand, usually within a day. Card gifts are added automatically as soon as the payment goes through.'],
                    ['Can I give from outside Thailand?', $cardOn ? 'Yes. Choose Card and pay with any card; your bank converts the baht amount for you.' : 'Card giving is coming soon. For now, PromptPay works from any Thai bank account.'],
                    ['I paid for Teacher Pro before. What happens now?', 'Your membership carries on until its end date, and you won\'t be charged again. Everything you could download before is still there, along with the rest of the library.'],
                ];
                foreach ($faqs as $i => [$q, $a]): ?>
                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sfaq-<?= $i ?>" aria-expanded="false" aria-controls="sfaq-<?= $i ?>"><?= e($q) ?></button>
                        </h3>
                        <div id="sfaq-<?= $i ?>" class="accordion-collapse collapse" data-bs-parent="#supportFaq">
                            <div class="accordion-body small text-secondary"><?= e($a) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</div>
<?php if ($canGive && $promptTarget !== null): ?>
    <script src="<?= e(versioned_asset_url('js/vendor/qrcode-generator.js')) ?>" defer></script>
<?php endif; ?>
<?php if ($canGive): ?>
    <script src="<?= e(versioned_asset_url('js/support.js')) ?>" defer></script>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
