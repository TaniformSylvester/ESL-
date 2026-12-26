<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/bundle-functions.php';
require_once __DIR__ . '/includes/video-functions.php';
require_once __DIR__ . '/includes/games-functions.php';
require_once __DIR__ . '/includes/donation-functions.php';

header('Content-Type: application/xml; charset=UTF-8');

$staticPages = [
    ['loc' => base_url(), 'priority' => '1.0'],
    ['loc' => base_url('resources.php'), 'priority' => '0.9'],
    ['loc' => base_url('teacher-hub.php'), 'priority' => '0.8'],
    ['loc' => base_url('teacher-tools.php'), 'priority' => '0.6'],
    ['loc' => base_url('bundles.php'), 'priority' => '0.6'],
    ['loc' => base_url('request-resource.php'), 'priority' => '0.5'],
    ['loc' => base_url('games.php'), 'priority' => '0.8'],
    site_is_free()
        ? ['loc' => base_url('support.php'), 'priority' => '0.6']
        : ['loc' => base_url('pricing.php'), 'priority' => '0.8'],
    ['loc' => base_url('about.php'), 'priority' => '0.5'],
    ['loc' => base_url('contact.php'), 'priority' => '0.5'],
    ['loc' => base_url('terms.php'), 'priority' => '0.3'],
    ['loc' => base_url('privacy.php'), 'priority' => '0.3'],
];

// Note: getDB() itself halts the request with a friendly error if the
// database is unreachable (see includes/db.php), the same as every
// other page, so no extra error handling is needed here.
$stmt = getDB()->query("SELECT slug, updated_at FROM resources WHERE is_published = 1 AND status = 'active' ORDER BY updated_at DESC");
$resources = $stmt->fetchAll();

$stmt = getDB()->query('SELECT slug, updated_at FROM guides WHERE is_published = 1 ORDER BY updated_at DESC');
$guides = $stmt->fetchAll();

$bundlePages = get_published_bundles();
$videoPages = get_all_published_videos();

// Subject and category listing pages (resources.php?subject_id=/?category_id=)
// are real, uniquely-titled landing pages (see generate_resources_listing_seo())
// — but only worth indexing when they actually have published resources behind
// them, matching that same function's own noindex-when-empty rule so the
// sitemap never points Google at a page it would tell it not to index.
$stmt = getDB()->query(
    "SELECT s.id, MAX(r.updated_at) AS last_updated
     FROM subjects s
     INNER JOIN resources r ON r.subject_id = s.id AND r.is_published = 1 AND r.status = 'active'
     GROUP BY s.id"
);
$subjectPages = $stmt->fetchAll();

$stmt = getDB()->query(
    "SELECT c.id, MAX(r.updated_at) AS last_updated
     FROM categories c
     INNER JOIN resources r ON r.category_id = c.id AND r.is_published = 1 AND r.status = 'active'
     GROUP BY c.id"
);
$categoryPages = $stmt->fetchAll();

// Resource-type pages ("Worksheets", "Lesson Plans"...) and the free-resources
// page are landing pages teachers search for, so list the ones with content.
$typePages = getDB()->query(
    "SELECT resource_type, MAX(updated_at) AS last_updated
     FROM resources WHERE is_published = 1 AND status = 'active'
     GROUP BY resource_type"
)->fetchAll();
$freeLastUpdated = getDB()->query(
    "SELECT MAX(updated_at) FROM resources WHERE is_published = 1 AND status = 'active' AND is_free = 1"
)->fetchColumn();

// videos.php is noindexed while it has no videos (generate_videos_listing_seo()),
// so only list it once it does — never point Google at a noindex page.
if (!empty($videoPages)) {
    $staticPages[] = ['loc' => base_url('videos.php'), 'priority' => '0.6'];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($staticPages as $page): ?>
    <url>
        <loc><?= e($page['loc']) ?></loc>
        <priority><?= e($page['priority']) ?></priority>
    </url>
<?php endforeach; ?>
<?php if ($freeLastUpdated): ?>
    <url>
        <loc><?= e(base_url('resources.php?access=free')) ?></loc>
        <lastmod><?= e(date('Y-m-d', strtotime($freeLastUpdated))) ?></lastmod>
        <priority>0.8</priority>
    </url>
<?php endif; ?>
<?php foreach ($typePages as $typePage): ?>
    <url>
        <loc><?= e(base_url('resources.php?resource_type=' . urlencode($typePage['resource_type']))) ?></loc>
        <lastmod><?= e(date('Y-m-d', strtotime($typePage['last_updated']))) ?></lastmod>
        <priority>0.7</priority>
    </url>
<?php endforeach; ?>
<?php foreach ($subjectPages as $subjectPage): ?>
    <url>
        <loc><?= e(base_url('resources.php?subject_id=' . (int)$subjectPage['id'])) ?></loc>
        <lastmod><?= e(date('Y-m-d', strtotime($subjectPage['last_updated']))) ?></lastmod>
        <priority>0.7</priority>
    </url>
<?php endforeach; ?>
<?php foreach ($categoryPages as $categoryPage): ?>
    <url>
        <loc><?= e(base_url('resources.php?category_id=' . (int)$categoryPage['id'])) ?></loc>
        <lastmod><?= e(date('Y-m-d', strtotime($categoryPage['last_updated']))) ?></lastmod>
        <priority>0.6</priority>
    </url>
<?php endforeach; ?>
<?php foreach ($resources as $resource): ?>
    <url>
        <loc><?= e(base_url('resource.php?slug=' . urlencode($resource['slug']))) ?></loc>
        <lastmod><?= e(date('Y-m-d', strtotime($resource['updated_at']))) ?></lastmod>
        <priority>0.6</priority>
    </url>
<?php endforeach; ?>
<?php foreach ($guides as $guide): ?>
    <url>
        <loc><?= e(base_url('teacher-hub-guide.php?slug=' . urlencode($guide['slug']))) ?></loc>
        <lastmod><?= e(date('Y-m-d', strtotime($guide['updated_at']))) ?></lastmod>
        <priority>0.6</priority>
    </url>
<?php endforeach; ?>
<?php foreach ($bundlePages as $bundlePage): ?>
    <url>
        <loc><?= e(base_url('bundle.php?slug=' . urlencode($bundlePage['slug']))) ?></loc>
        <lastmod><?= e(date('Y-m-d', strtotime($bundlePage['updated_at']))) ?></lastmod>
        <priority>0.5</priority>
    </url>
<?php endforeach; ?>
<?php foreach ($videoPages as $videoPage): ?>
    <url>
        <loc><?= e(base_url('video.php?slug=' . urlencode($videoPage['slug']))) ?></loc>
        <lastmod><?= e(date('Y-m-d', strtotime($videoPage['updated_at']))) ?></lastmod>
        <priority>0.5</priority>
    </url>
<?php endforeach; ?>
<?php foreach (get_all_games() as $gamePage): ?>
    <url>
        <loc><?= e(base_url('game.php?slug=' . urlencode($gamePage['slug']))) ?></loc>
        <priority>0.7</priority>
    </url>
<?php endforeach; ?>
</urlset>
