<?php
/**
 * Read-only status check used by assets/js/downloads.js to refresh a
 * resource page's download count and review box after a successful
 * download, without a full page reload. This endpoint never writes to
 * the database — it cannot increment a download count or fabricate
 * review eligibility, it only reports current, already-recorded state
 * (the exact same functions resource.php itself uses on a normal load).
 */
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/membership.php';
require_once __DIR__ . '/../includes/bundle-functions.php';
require_once __DIR__ . '/../includes/resource-functions.php';
require_once __DIR__ . '/../includes/download-functions.php';
require_once __DIR__ . '/../includes/review-functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
    exit;
}

// No login check here: this endpoint only reports already-recorded state,
// so an anonymous poll is harmless (downloads themselves need an account;
// see includes/download-functions.php). The CSRF token is session-based
// regardless of login state, so it still protects this endpoint.
if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid request.']);
    exit;
}

$resourceId = (int)($_POST['resource_id'] ?? 0);
$resource = $resourceId > 0 ? get_resource_by_id($resourceId) : null;

// Same visibility rule as the public resource page — never confirm the
// existence of, or leak any data about, an archived/unpublished resource.
if (!$resource || !$resource['is_published'] || $resource['status'] !== 'active') {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Resource not found.']);
    exit;
}

$isLoggedIn = is_logged_in();
$myReview = $isLoggedIn ? get_user_review((int)$_SESSION['user_id'], $resourceId) : null;
$canWriteReview = $isLoggedIn && can_review_resource((int)$_SESSION['user_id'], $resourceId);
$reviewErrors = [];

// Free Pro Preview state, so the page can update its credit badge after a
// download that spent a credit (null when it doesn't apply).
$proTrial = null;
if ($isLoggedIn && !is_admin() && !isMemberActive() && !resource_is_free($resource)) {
    $credits = get_pro_trial_credits((int)$_SESSION['user_id']);
    $proTrial = [
        'credits'  => $credits,
        'label'    => pro_trial_credits_label($credits),
        'unlocked' => has_pro_trial_unlock((int)$_SESSION['user_id'], $resourceId),
    ];
}

// Free-plan monthly limit state, so the page can refresh its "x of y free
// downloads used" note after a download (null when the limit doesn't apply).
$freeQuota = $isLoggedIn ? free_download_quota_state($resource) : null;

ob_start();
require __DIR__ . '/../includes/review-box.php';
$reviewBoxHtml = ob_get_clean();

echo json_encode([
    'success'         => true,
    'download_count'  => (int)$resource['download_count'],
    'can_review'      => $canWriteReview,
    'review_box_html' => $reviewBoxHtml,
    'pro_trial'       => $proTrial,
    'free_quota'      => $freeQuota === null ? null : [
        'used'      => $freeQuota['used'],
        'limit'     => $freeQuota['limit'],
        'remaining' => $freeQuota['remaining'],
        'message'   => $freeQuota['message'],
    ],
]);
