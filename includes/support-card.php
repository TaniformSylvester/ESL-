<?php
/**
 * A "support us" card that sits in a resource grid (row-cols layout) like
 * any other card. Shown on resources.php in free mode.
 */
$cardProgress = fundraising_progress();
?>
<div class="col">
    <div class="card h-100 border-0 support-card">
        <div class="card-body d-flex flex-column p-4">
            <span class="support-reason-icon mb-3" aria-hidden="true"><i class="fa-solid fa-mug-hot"></i></span>
            <h2 class="h5 fw-bold mb-2">Enjoying these for free?</h2>
            <p class="small mb-3">Everything here is free to download. A coffee from you pays for hosting and helps us make new resources every week.</p>
            <div class="mt-auto">
                <div class="progress support-progress mb-2" role="progressbar" aria-label="Fundraising goal"
                     aria-valuenow="<?= (int)$cardProgress['percent'] ?>" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" style="width: <?= max(3, (int)$cardProgress['percent']) ?>%"></div>
                </div>
                <p class="small text-secondary mb-3"><?= e(format_baht($cardProgress['raised'])) ?> of <?= e(format_baht($cardProgress['goal'])) ?> raised</p>
                <a href="<?= e(base_url('support.php')) ?>" class="btn btn-warning w-100"
                   data-ga-event="support_click" data-ga-params="<?= e(json_encode(['location' => 'resources_grid'])) ?>">
                    <i class="fa-solid fa-mug-hot me-1" aria-hidden="true"></i>Buy us a coffee
                </a>
            </div>
        </div>
    </div>
</div>
