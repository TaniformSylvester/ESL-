<?php
/**
 * Thin "help keep TeachLuma free" bar across the top of every public page
 * (free mode + fundraising on). Not shown on the support page itself.
 * Visitors can close it; it stays hidden for them for 7 days.
 */
if (!site_is_free() || !fundraising_enabled() || basename($_SERVER['SCRIPT_NAME'] ?? '') === 'support.php') {
    return;
}
$topbarProgress = fundraising_progress();
$topbarPublic = $topbarProgress['public'];
$topbarReached = $topbarPublic && $topbarProgress['raised'] >= $topbarProgress['goal'];
?>
<div class="support-topbar" id="supportTopbar" role="region" aria-label="Support TeachLuma">
    <div class="container d-flex align-items-center justify-content-center gap-2 gap-md-3 flex-nowrap">
        <span class="support-topbar-text">
            <i class="fa-solid fa-mug-hot me-1" aria-hidden="true"></i>
            <?php if ($topbarReached): ?>
                <strong>We reached our goal, thank you!</strong> <span class="d-none d-md-inline">Every gift still helps keep TeachLuma free.</span>
            <?php else: ?>
                <strong><span class="d-none d-sm-inline">TeachLuma is free</span><span class="d-sm-none">Free</span> for every teacher.</strong>
                <?php if ($topbarPublic): ?>
                    <span class="d-none d-md-inline">Help us raise <?= e(format_baht($topbarProgress['goal'])) ?> to keep it growing.</span>
                <?php else: ?>
                    <span class="d-none d-md-inline">A small gift helps us make the next resource.</span>
                <?php endif; ?>
            <?php endif; ?>
        </span>
        <?php if ($topbarPublic): ?>
        <span class="support-topbar-meter d-none d-sm-inline-flex align-items-center gap-2">
            <span class="progress support-progress" role="progressbar" aria-label="Fundraising goal"
                  aria-valuenow="<?= (int)$topbarProgress['percent'] ?>" aria-valuemin="0" aria-valuemax="100">
                <span class="progress-bar" style="width: <?= max(3, (int)$topbarProgress['percent']) ?>%"></span>
            </span>
            <span class="small"><?= e(format_baht($topbarProgress['raised'])) ?> raised</span>
        </span>
        <?php endif; ?>
        <a href="<?= e(base_url('support.php')) ?>" class="btn btn-sm btn-dark support-topbar-btn"
           data-ga-event="support_click" data-ga-params="<?= e(json_encode(['location' => 'topbar'])) ?>">Buy us a coffee</a>
    </div>
    <button type="button" class="support-topbar-close" aria-label="Hide this message" data-support-topbar-close>&times;</button>
</div>
<script>
(function () {
    var bar = document.getElementById('supportTopbar');
    try {
        var until = parseInt(localStorage.getItem('tlSupportBarHiddenUntil') || '0', 10);
        if (until > Date.now()) { bar.hidden = true; }
    } catch (e) {}
    bar.querySelector('[data-support-topbar-close]').addEventListener('click', function () {
        bar.hidden = true;
        try { localStorage.setItem('tlSupportBarHiddenUntil', String(Date.now() + 7 * 86400000)); } catch (e) {}
    });
})();
</script>
