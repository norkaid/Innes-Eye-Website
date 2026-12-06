<?php
use App\Enums\PaymentStatus;
use App\Services\ShopService;

/**
 * Appointment request status and deposit payment (focus style). Reached from the signed link in the
 * acknowledgement email and from the Paystack callback.
 * @var App\Models\Appointment $appointment
 */
$this->layout('layouts/focus', ['title' => 'Your appointment request', 'noindex' => true]);
$chip = function ($status): string {
    $tone = ['teal' => ' ie-chip--ok', 'amber' => ' ie-chip--warn'][$status->tone()] ?? '';

    return '<span class="ie-chip'.$tone.'">'.icon($status->icon(), 'h-3.5 w-3.5').' '.e($status->label()).'</span>';
};
?>
<?php $this->start('top') ?>
<header class="ie-focus-head">
    <div class="ie-container ie-focus-head__in">
        <span class="ie-num">Appointment request</span>
        <a href="<?= e(route('home')) ?>" class="ie-header__logo" aria-label="<?= e($site->get('business_name')) ?> – home"><?= component('components/brand') ?></a>
        <a href="<?= e(route('home')) ?>" class="ie-icon-btn" style="color:var(--ie-ink)"><?= icon('x', 'h-5 w-5') ?><span class="ie-small">Close</span><span class="ie-sr"> and return to the home page</span></a>
    </div>
</header>
<?php $this->stop() ?>

<section class="ie-container ie-done ie-done--left">
    <?= component('components/flash', ['class' => 'ie-flash']) ?>
    <div class="ie-ref ie-ref--left">
        <p class="ie-eyebrow">Appointment request</p>
        <h1 class="ie-ref__code"><?= e($appointment->reference_code) ?></h1>
        <p class="ie-small ie-muted">Keep this reference if you contact us about your request.</p>
    </div>

    <table class="ie-rows ie-done__block">
        <caption class="ie-sr">Request details</caption>
        <tr><th scope="row">Service</th><td><?= e($appointment->service?->name) ?></td></tr>
        <tr><th scope="row">Branch</th><td><?= e($appointment->branch?->name) ?></td></tr>
        <tr><th scope="row">Requested time</th><td><?= e($appointment->requestedStart()->format('l j F Y, H:i')) ?></td></tr>
        <tr><th scope="row">Status</th><td><?= $chip($appointment->status) ?></td></tr>
        <?php if ($appointment->confirmed_start_at): ?><tr class="is-today"><th scope="row">Confirmed time</th><td><?= e($appointment->confirmed_start_at->format('l j F Y, H:i')) ?></td></tr><?php endif ?>
        <?php if ($appointment->consultation_fee): ?><tr><th scope="row">Consultation fee</th><td><?= e(ShopService::money($appointment->consultation_fee)) ?></td></tr><?php endif ?>
        <?php if ($appointment->payment_status !== PaymentStatus::NotRequired): ?><tr><th scope="row">Deposit</th><td><?= e(ShopService::money($appointment->amount_due)) ?> <?= $chip($appointment->payment_status) ?></td></tr><?php endif ?>
    </table>

    <?php if ($appointment->canBePaid()): ?>
        <div class="ie-panel ie-done__block">
            <h2 class="ie-h4">Pay your deposit: <?= e(ShopService::money($appointment->amount_due)) ?></h2>
            <p class="ie-small ie-muted" style="margin-top:6px">Pay securely by card or mobile money on Paystack's page. Our team reviews requests once the deposit is paid.</p>
            <form method="POST" action="<?= e(signed_route('appointments.pay.start', $appointment->reference_code)) ?>" style="margin-top:18px" data-once data-once-label="Opening payment page…"><?= csrf_field() ?><button class="ie-btn ie-btn--accent ie-btn--block ie-btn--lg" type="submit"><?= icon('card', 'h-4 w-4') ?> Pay deposit with Paystack</button></form>
        </div>
    <?php elseif ($appointment->payment_status === PaymentStatus::Paid): ?>
        <div class="ie-note ie-note--accent ie-done__block" role="status">
            <strong>Deposit paid.</strong>
            We received <?= e(ShopService::money($appointment->amount_due)) ?> on <?= e($appointment->paid_at?->format('j M Y, H:i')) ?>.<?php if ($appointment->balanceDue()): ?> The balance of <?= e(ShopService::money($appointment->balanceDue())) ?> is paid at the clinic.<?php endif ?>
        </div>
    <?php endif ?>

    <?php if ($appointment->status->isOpen() && ! $appointment->confirmed_start_at): ?>
        <?php $channels = implode(' and ', array_filter([$appointment->notify_sms ? 'SMS' : null, $appointment->notify_email ? 'email' : null])) ?: 'email'; ?>
        <div class="ie-note ie-done__block" role="status">
            <strong>Your appointment is not yet confirmed.</strong>
            Our team will confirm your time and let you know by <?= e($channels) ?>.
        </div>
    <?php endif ?>

    <div class="ie-row ie-done__actions">
        <a href="<?= e(route('home')) ?>" class="ie-btn ie-btn--ghost">Back to home</a>
    </div>
</section>
