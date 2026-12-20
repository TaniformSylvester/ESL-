<?php
/**
 * Small "keep TeachLuma free" note with the goal bar, shown under the
 * download button and on the dashboard in free mode. Needs
 * donation-functions.php (loaded by download-functions.php).
 */
$supportProgress = fundraising_progress();
?>
<div class="support-note mt-3 p-3 rounded-3">
    <p class="small mb-2">
        <i class="fa-solid fa-mug-hot me-1" aria-hidden="true"></i>
        <strong>Every resource on <?= e(SITE_NAME) ?> is free.</strong>
        If this one saved you time, a coffee helps us make the next one.
    </p>
    <div class="progress support-progress mb-2" role="progressbar" aria-label="Fundraising goal"
         aria-valuenow="<?= (int)$supportProgress['percent'] ?>" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-bar" style="width: <?= max(2, (int)$supportProgress['percent']) ?>%"></div>
    </div>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="small text-secondary">
            <?= e(format_baht($supportProgress['raised'])) ?> of <?= e(format_baht($supportProgress['goal'])) ?> raised
        </span>
        <a href="<?= e(base_url('support.php')) ?>" class="btn btn-sm btn-warning"
           data-ga-event="support_click" data-ga-params="<?= e(json_encode(['location' => basename($_SERVER['SCRIPT_NAME'] ?? '')])) ?>">
            <i class="fa-solid fa-mug-hot me-1" aria-hidden="true"></i>Buy us a coffee
        </a>
    </div>
</div>
