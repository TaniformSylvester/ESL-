<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/membership.php';
require_once __DIR__ . '/includes/resource-functions.php';
require_once __DIR__ . '/includes/favorites-functions.php';
require_once __DIR__ . '/includes/download-functions.php';

require_login();
$user = current_user();
$membership = get_membership($user['id']) ?? ['status' => 'inactive', 'expiry_date' => null];
$isActive = isMemberActive($user['id']);
$proTrialCredits = $isActive ? 0 : get_pro_trial_credits((int)$user['id']);

$totalResources = get_published_resource_count();
$recentResources = get_featured_resources(4);
$categoriesGrouped = get_categories_grouped();

// "Continue Where You Left Off" — built entirely from this teacher's own
// real activity. Left out for a brand-new account with neither yet,
// rather than showing an empty section.
$recentFavorites = get_user_favorites($user['id'], 1, 4)['items'];
$recentDownloads = get_recent_active_downloads($user['id'], 5);
$hasContinueSection = !empty($recentFavorites) || !empty($recentDownloads);

$pageTitle = 'Dashboard';
$pageRobots = 'noindex, follow';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container py-5">
    <h1 class="h3 fw-bold mb-1">Welcome, <?= e($user['first_name']) ?>!</h1>
    <p class="text-secondary mb-4">Here's what's happening with your <?= e(SITE_NAME) ?> account.</p>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-secondary small mb-1 text-uppercase">Membership</p>
                    <?php if ($isActive): ?>
                        <span class="badge bg-success mb-2">⭐ Teacher Pro</span>
                        <p class="small mb-0">Unlimited downloads. Expires <?= e(format_date($membership['expiry_date'])) ?></p>
                    <?php elseif (site_is_free()): ?>
                        <span class="badge bg-secondary mb-2">Free Account</span>
                        <p class="small mb-2">Every resource is free to download with your account.</p>
                        <?php if (fundraising_enabled()): ?>
                            <p class="small mb-0"><a href="<?= e(base_url('support.php')) ?>"><i class="fa-solid fa-mug-hot me-1" aria-hidden="true"></i>Help keep it free: buy us a coffee &rarr;</a></p>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="badge bg-secondary mb-2">Free Plan</span>
                        <?php if (free_download_limit_enabled()): ?>
                            <?php $freeUsage = get_free_download_usage((int)$_SESSION['user_id']); ?>
                            <p class="small mb-1">Free downloads this month: <strong><?= (int)$freeUsage['used'] ?> of <?= (int)$freeUsage['limit'] ?></strong> used.</p>
                        <?php else: ?>
                            <p class="small mb-1">Unlimited downloads of every free resource.</p>
                        <?php endif; ?>
                        <p class="mb-1">
                            <span class="badge rounded-pill bg-warning text-dark"><i class="fa-solid fa-gift me-1"></i><?= e(pro_trial_credits_label($proTrialCredits)) ?></span>
                        </p>
                        <p class="small mb-1">
                            <?php if ($proTrialCredits > 0): ?>
                                Download any members-only resource free: 1 credit per resource. <a href="<?= e(base_url('resources.php?access=members')) ?>">Browse Pro resources &rarr;</a>
                            <?php else: ?>
                                You've used all your Free Pro Previews.
                            <?php endif; ?>
                        </p>
                        <p class="small mb-0"><a href="<?= e(base_url('member/subscription.php')) ?>">Upgrade to Pro for members-only resources &rarr;</a></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-secondary small mb-1 text-uppercase">Resources Available</p>
                    <p class="h3 fw-bold mb-0"><?= (int)$totalResources ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-secondary small mb-1 text-uppercase">Quick Links</p>
                    <div class="d-flex flex-column small">
                        <a href="<?= e(base_url('resources.php')) ?>">Browse Resources</a>
                        <a href="<?= e(base_url('member/favorites.php')) ?>">My Favorites</a>
                        <a href="<?= e(base_url('member/downloads.php')) ?>">My Downloads</a>
                        <a href="<?= e(base_url('member/bundles.php')) ?>">My Bundles</a>
                        <a href="<?= e(base_url('member/reviews.php')) ?>">My Reviews</a>
                        <a href="<?= e(base_url('member/profile.php')) ?>">Edit Profile</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($hasContinueSection): ?>
    <div class="mb-4">
        <h2 class="h5 fw-bold mb-3">Continue Where You Left Off</h2>

        <?php if (!empty($recentFavorites)): ?>
            <p class="small fw-bold text-secondary text-uppercase mb-2">Your Favorites</p>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 mb-4">
                <?php foreach ($recentFavorites as $resource): ?>
                    <?php include __DIR__ . '/includes/resource-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($recentDownloads)): ?>
            <p class="small fw-bold text-secondary text-uppercase mb-2">Recently Downloaded</p>
            <div class="list-group">
                <?php foreach ($recentDownloads as $download): ?>
                    <a href="<?= e(base_url('resource.php?slug=' . urlencode($download['slug']))) ?>" class="list-group-item list-group-item-action d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span>
                            <?= e($download['title']) ?>
                            <span class="text-secondary small ms-2"><?= e($download['resource_type']) ?><?= !empty($download['grade_level']) ? ' &middot; ' . e($download['grade_level']) : '' ?></span>
                        </span>
                        <span class="text-secondary small text-nowrap">Downloaded <?= e(format_date($download['downloaded_at'])) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="get" action="<?= e(base_url('resources.php')) ?>" class="d-flex gap-2">
                <input type="text" name="search" class="form-control" placeholder="Search resources by title, topic, subject&hellip;">
                <button type="submit" class="btn btn-primary px-4"><i class="fa-solid fa-magnifying-glass me-1"></i> Search</button>
            </form>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold mb-0">Recently Added Resources</h2>
                <a href="<?= e(base_url('resources.php')) ?>" class="small">View All &rarr;</a>
            </div>
            <?php if (empty($recentResources)): ?>
                <p class="text-secondary">No resources published yet &mdash; check back soon.</p>
            <?php else: ?>
                <div class="row row-cols-1 row-cols-sm-2 g-4">
                    <?php foreach ($recentResources as $resource): ?>
                        <?php include __DIR__ . '/includes/resource-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <h2 class="h5 fw-bold mb-3">Categories</h2>
            <?php foreach ($categoriesGrouped as $groupName => $categories): ?>
                <p class="small fw-bold text-secondary text-uppercase mb-2"><?= e($groupName) ?></p>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <?php foreach ($categories as $category): ?>
                        <a href="<?= e(base_url('resources.php?category_id=' . $category['id'])) ?>" class="btn btn-sm btn-outline-secondary">
                            <?= e($category['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
