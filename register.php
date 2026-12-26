<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/email.php';
require_once __DIR__ . '/includes/download-functions.php';

require_guest();

// Where to return after signing up, e.g. the resource a logged-out visitor
// tried to download (member/download.php sends them here). Internal paths
// only (safe_internal_path), passed on through login.
$redirectPath = safe_internal_path($_POST['redirect'] ?? $_GET['redirect'] ?? null, '');

$errors = [];
$old = [
    'first_name' => '', 'last_name' => '', 'email' => '',
    'school_name' => '', 'country' => 'Thailand', 'phone' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    if (too_many_attempts('register_form:' . ($_SERVER['REMOTE_ADDR'] ?? ''), 5, 900)) {
        $errors['general'] = 'Too many registration attempts from this connection. Please wait a few minutes and try again.';
    } else {
        record_attempt('register_form:' . ($_SERVER['REMOTE_ADDR'] ?? ''));
        $result = register_teacher($_POST);

        if ($result['success']) {
            $newTeacher = [
                'first_name' => clean_input($_POST['first_name'] ?? ''),
                'last_name'  => clean_input($_POST['last_name'] ?? ''),
                'email'      => strtolower(clean_input($_POST['email'] ?? '')),
            ];
            // Both are queued and sent after the redirect has gone to the
            // browser (send_email_deferred()), so a slow mail server never
            // delays sign-up; failures are logged to logs/php-error.log.
            send_welcome_drip_email((int)$result['user_id'], $newTeacher['email'], $newTeacher['first_name']);
            send_admin_new_registration_email($newTeacher);

            flash_set('success', 'Your account has been created. Please log in to continue.');
            redirect('login.php?registered=1' . ($redirectPath !== '' ? '&redirect=' . urlencode('/' . $redirectPath) : ''));
        }

        $errors = $result['errors'];
    }

    foreach ($old as $key => $value) {
        $old[$key] = clean_input($_POST[$key] ?? $value);
    }
}

$pageTitle = 'Register';
$pageDescription = 'Create your free ' . SITE_NAME . ' account to download teaching resources, save favorites and track your downloads.';
$pageRobots = 'noindex, follow';

// Fires only on the initial GET landing, not on a form re-submission
// after a validation error, so retrying doesn't re-count the same start.
$gaCustomEvents = $_SERVER['REQUEST_METHOD'] !== 'POST'
    ? [['name' => 'registration_started', 'params' => []]]
    : [];
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && str_starts_with($redirectPath, 'resource.php')) {
    $gaCustomEvents[] = ['name' => 'download_login_required', 'params' => ['page' => 'register']];
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h3 fw-bold mb-1">Create Your Account</h1>
                    <p class="text-secondary mb-<?= str_starts_with($redirectPath, 'resource.php') ? '3' : '4' ?>">Join <?= e(SITE_NAME) ?> to browse and download teaching resources.</p>
                    <?php if (str_starts_with($redirectPath, 'resource.php') && site_is_free()): ?>
                        <div class="alert alert-info small mb-4">
                            <i class="fa-solid fa-gift me-1"></i>Every resource on <?= e(SITE_NAME) ?> is free with an account. You'll go straight back to your resource afterwards.
                        </div>
                    <?php elseif (str_starts_with($redirectPath, 'resource.php')): ?>
                        <div class="alert alert-info small mb-4">
                            <i class="fa-solid fa-gift me-1"></i>A free account downloads free resources (<?= e(free_download_allowance_inline()) ?>) and includes
                            <strong><?= (int)PRO_TRIAL_CREDITS_TOTAL ?> Free Pro Previews</strong> of members-only resources. You'll go straight back to your resource afterwards.
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($errors['general'])): ?>
                        <div class="alert alert-danger"><?= e($errors['general']) ?></div>
                    <?php endif; ?>

                    <?php if (GOOGLE_ENABLED): ?>
                        <a href="<?= e(base_url('google-login.php' . ($redirectPath !== '' ? '?redirect=' . urlencode('/' . $redirectPath) : ''))) ?>" class="btn btn-outline-secondary w-100 py-2 mb-3 d-flex align-items-center justify-content-center gap-2">
                            <i class="fa-brands fa-google"></i> Continue with Google
                        </a>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <hr class="flex-grow-1"><span class="text-secondary small">or</span><hr class="flex-grow-1">
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(base_url('register.php')) ?>" novalidate>
                        <?php csrf_field(); ?>
                        <?php if ($redirectPath !== ''): ?>
                            <input type="hidden" name="redirect" value="<?= e('/' . $redirectPath) ?>">
                        <?php endif; ?>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="first_name">First Name</label>
                                <input type="text" class="form-control <?= isset($errors['first_name']) ? 'is-invalid' : '' ?>"
                                       id="first_name" name="first_name" value="<?= e($old['first_name']) ?>" required maxlength="100">
                                <?php if (isset($errors['first_name'])): ?><div class="invalid-feedback"><?= e($errors['first_name']) ?></div><?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="last_name">Last Name</label>
                                <input type="text" class="form-control <?= isset($errors['last_name']) ? 'is-invalid' : '' ?>"
                                       id="last_name" name="last_name" value="<?= e($old['last_name']) ?>" required maxlength="100">
                                <?php if (isset($errors['last_name'])): ?><div class="invalid-feedback"><?= e($errors['last_name']) ?></div><?php endif; ?>
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="email">Email</label>
                                <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                                       id="email" name="email" value="<?= e($old['email']) ?>" required maxlength="190">
                                <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="password">Password</label>
                                <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                                       id="password" name="password" required minlength="<?= (int)PASSWORD_MIN_LENGTH ?>">
                                <div class="form-text">At least <?= (int)PASSWORD_MIN_LENGTH ?> characters, with a letter and a number.</div>
                                <?php if (isset($errors['password'])): ?><div class="invalid-feedback d-block"><?= e($errors['password']) ?></div><?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="confirm_password">Confirm Password</label>
                                <input type="password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                                       id="confirm_password" name="confirm_password" required>
                                <?php if (isset($errors['confirm_password'])): ?><div class="invalid-feedback"><?= e($errors['confirm_password']) ?></div><?php endif; ?>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="school_name">School Name</label>
                                <input type="text" class="form-control <?= isset($errors['school_name']) ? 'is-invalid' : '' ?>"
                                       id="school_name" name="school_name" value="<?= e($old['school_name']) ?>" required maxlength="150">
                                <?php if (isset($errors['school_name'])): ?><div class="invalid-feedback"><?= e($errors['school_name']) ?></div><?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="country">Country</label>
                                <input type="text" class="form-control <?= isset($errors['country']) ? 'is-invalid' : '' ?>"
                                       id="country" name="country" value="<?= e($old['country']) ?>" required maxlength="100">
                                <?php if (isset($errors['country'])): ?><div class="invalid-feedback"><?= e($errors['country']) ?></div><?php endif; ?>
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="phone">Phone Number <span class="text-secondary">(optional)</span></label>
                                <input type="text" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                                       id="phone" name="phone" value="<?= e($old['phone']) ?>" maxlength="30">
                                <?php if (isset($errors['phone'])): ?><div class="invalid-feedback"><?= e($errors['phone']) ?></div><?php endif; ?>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 mt-4 py-2">Create Account</button>
                    </form>

                    <p class="text-center text-secondary mt-4 mb-0">
                        Already have an account? <a href="<?= e(base_url('login.php' . ($redirectPath !== '' ? '?redirect=' . urlencode('/' . $redirectPath) : ''))) ?>">Log in</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
