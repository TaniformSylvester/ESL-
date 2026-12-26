<?php
/**
 * The small "a gift helps" message under the Download button. Rendered
 * hidden; assets/js/donation-ask.js reveals it only AFTER a download link
 * has been clicked, and never touches the click itself, so the file
 * downloads exactly as before.
 *
 * Not shown again for 7 days after "Maybe later" or closing it, or for
 * 90 days after a gift (set on support.php when a payment starts or comes
 * back paid). Both are stored in this browser only.
 *
 * Expects in scope: $resource. Needs donation-functions.php.
 */
$askCsrf = generate_csrf_token();
?>
<p class="visually-hidden js-donation-ask-live" role="status" aria-live="polite"></p>
<section class="donation-ask mt-3 p-3 rounded-3 js-donation-ask" aria-labelledby="donation-ask-title" hidden
         data-csrf="<?= e($askCsrf) ?>" data-endpoint="<?= e(base_url('api/donation-event.php')) ?>">
    <button type="button" class="btn-close donation-ask-close js-donation-ask-later" aria-label="Close this message"></button>
    <h2 class="h6 fw-bold mb-1" id="donation-ask-title">
        <i class="fa-solid fa-circle-check text-success me-1" aria-hidden="true"></i>Your download has started.
    </h2>
    <p class="small mb-3">This resource is free. If it saved you time, a small gift helps us make the next one.</p>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <?php foreach (DONATION_PRESETS as [$baht]): ?>
            <a class="btn btn-sm btn-warning fw-bold donation-ask-amount js-donation-ask-amount" data-amount="<?= (int)$baht ?>"
               href="<?= e(base_url('support.php?amount=' . (int)$baht . '&from=download#give')) ?>"
               data-ga-event="donation_ask_amount" data-ga-params="<?= e(json_encode(['amount' => (int)$baht, 'resource_id' => (int)$resource['id']])) ?>"><?= e(format_baht($baht)) ?></a>
        <?php endforeach; ?>
        <a class="btn btn-sm btn-outline-dark js-donation-ask-amount" data-amount="other"
           href="<?= e(base_url('support.php?amount=other&from=download#give')) ?>"
           data-ga-event="donation_ask_amount" data-ga-params="<?= e(json_encode(['amount' => 'other', 'resource_id' => (int)$resource['id']])) ?>">Other amount</a>
        <button type="button" class="btn btn-sm btn-link text-secondary js-donation-ask-later">Maybe later</button>
    </div>
</section>
