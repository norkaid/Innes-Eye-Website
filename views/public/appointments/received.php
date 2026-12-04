<?php
/**
 * Confirmation after an appointment request (focus style: logo and an exit link only).
 * @var ?string $reference @var ?array{amount: float, url: string} $payment @var bool $acknowledged
 */
$this->layout('layouts/focus', ['title' => 'Appointment request received', 'noindex' => true]);
$router = App\Core\App::router();
$arrow = '<svg class="ie-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
?>
<?php $this->start('top') ?>
<header class="ie-focus-head">
    <div class="ie-container ie-focus-head__in">
        <span class="ie-num">Appointment request</span>
        <a href="<?= e(route('home')) ?>" class="ie-header__logo" aria-label="<?= e($site->get('business_name')) ?> – home"><?= component('components/brand') ?></a>
        <a href="<?= e(route('home')) ?>" class="ie-icon-btn" style="color:var(--ie-ink)"><?= icon('x', 'h-5 w-5') ?><span class="ie-small">Close</span><span class="ie-sr"> and return to the home page</span></a>
    </div>
    <div class="ie-progress" aria-hidden="true"><span style="width:100%"></span></div>
</header>
<?php $this->stop() ?>

<section class="ie-container ie-done">
    <span class="ie-done__icon"><?= icon('check', 'h-7 w-7') ?></span>
    <h1 class="ie-book__title ie-done__title">Thank you – we have received your request</h1>

    <?php if ($reference): ?>
        <div class="ie-ref">
            <p class="ie-eyebrow ie-eyebrow--plain">Your reference</p>
            <p class="ie-ref__code"><?= e($reference) ?></p>
            <p class="ie-small ie-muted">Please keep this reference if you contact us about your request.</p>
        </div>
    <?php endif ?>

    <?php if ($payment): ?>
        <div class="ie-panel ie-done__block">
            <h2 class="ie-h4">Deposit to pay: <?= e(App\Services\ShopService::money($payment['amount'])) ?></h2>
            <p class="ie-small ie-muted" style="margin-top:6px">Pay securely now by card or mobile money with Paystack.<?php if ($acknowledged): ?> You can also pay later using the link in your email.<?php endif ?></p>
            <a href="<?= e($payment['url']) ?>" class="ie-btn ie-btn--accent ie-btn--block ie-btn--lg" style="margin-top:18px"><?= icon('check', 'h-4 w-4') ?> Pay deposit</a>
        </div>
    <?php endif ?>

    <div class="ie-note ie-done__block" role="status">
        <strong>Your appointment is not yet confirmed.</strong>
        Our team will review your request and contact you to confirm a time or suggest an alternative.
    </div>

    <p class="ie-done__ack ie-muted">
        <?php if ($acknowledged): ?>
            An acknowledgement has been sent to the contact details you provided.
        <?php else: ?>
            We have not sent an acknowledgement message, so please note your reference above.
        <?php endif ?>
    </p>

    <div class="ie-row ie-done__actions">
        <?php if (auth_user()): ?>
            <?php if (auth_user()->isCustomer()): ?><a href="<?= e(route('account.appointments.index')) ?>" class="ie-btn">View my requests <?= $arrow ?></a><?php endif ?>
        <?php elseif ($router->has('products.index')): ?>
            <a href="<?= e(route('products.index')) ?>" class="ie-btn">Browse frames <?= $arrow ?></a>
        <?php endif ?>
        <a href="<?= e(route('home')) ?>" class="ie-btn ie-btn--ghost">Back to home</a>
    </div>
</section>
