<?php
use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;

$this->layout('layouts/account', ['title' => 'Request '.$appointment->reference_code]);
$js = fn ($v) => e(json_encode($v, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE));
$canPayOnline = $appointment->canBePaid() && App\Core\App::router()->has('appointments.pay');
?>
<div class="ie-panel">
    <div class="ie-row" style="justify-content:space-between">
        <h2 class="ie-h3"><?= e($appointment->service?->name) ?></h2>
        <div class="ie-row" style="gap:6px"><?= component('components/status-chip', ['status' => $appointment->status]) ?><?php if ($appointment->payment_status !== PaymentStatus::NotRequired): ?><?= component('components/status-chip', ['status' => $appointment->payment_status]) ?><?php endif ?></div>
    </div>
    <?php if ($canPayOnline): ?>
        <div class="ie-note ie-note--accent ie-row" style="justify-content:space-between;margin-top:20px">
            <p>Deposit due: <strong style="color:var(--ie-ink)"><?= e(App\Services\ShopService::money($appointment->amount_due)) ?></strong></p>
            <a href="<?= e($appointment->paymentUrl()) ?>" class="ie-btn ie-btn--accent ie-btn--sm"><?= icon('card', 'h-4 w-4') ?> Pay now</a>
        </div>
    <?php endif ?>
    <table class="ie-rows" style="margin-top:16px">
        <caption class="ie-sr">Request details</caption>
        <tbody>
            <tr><th scope="row">Branch</th><td><?= e($appointment->branch?->name) ?></td></tr>
            <tr><th scope="row">Requested time</th><td><?= e($appointment->requestedStart()->format('l j F Y, H:i')) ?></td></tr>
            <?php if ($appointment->confirmed_start_at): ?>
                <tr class="is-today"><th scope="row">Confirmed time</th><td style="color:var(--ie-accent-2)"><?= e($appointment->confirmed_start_at->format('l j F Y, H:i')) ?></td></tr>
            <?php endif ?>
            <?php if ($appointment->proposed_start_at): ?>
                <tr><th scope="row">Time proposed by the clinic</th><td><?= e($appointment->proposed_start_at->format('l j F Y, H:i')) ?> – please contact the branch to accept or arrange another time.</td></tr>
            <?php endif ?>
            <?php if ($appointment->customer_note): ?><tr><th scope="row">Your note</th><td><?= e($appointment->customer_note) ?></td></tr><?php endif ?>
        </tbody>
    </table>
    <?php if ($appointment->status === AppointmentStatus::Pending): ?>
        <div class="ie-note" role="status" style="margin-top:24px"><strong style="display:block;color:var(--ie-ink);font-weight:600">Awaiting review</strong>This request is not yet confirmed. The clinic will contact you.</div>
    <?php endif ?>
</div>

<?php if ($appointment->status->isOpen()): ?>
    <?php if ($beforeCutoff): ?>
        <div class="ie-grid ie-grid-2" style="align-items:start">
            <?php if ($appointment->status->customerCanRequestReschedule()): ?>
                <form method="POST" action="<?= e(route('account.appointments.reschedule', $appointment->reference_code)) ?>" class="ie-panel ie-form" novalidate
                      x-data="bookingForm({ endpoint: <?= $js(route('appointments.availability')) ?>, branch: <?= $js((string) $appointment->branch_id) ?>, date: <?= $js(old('requested_date')) ?>, time: <?= $js(old('requested_time')) ?> })">
                    <?= csrf_field() ?>
                    <h2 class="ie-h4">Request a different time</h2>
                    <?= component('components/form/input', ['name' => 'requested_date', 'type' => 'date', 'label' => 'New preferred date', 'required' => true, 'attrs' => 'min="'.e($minDate).'" max="'.e($maxDate).'" x-model="date" x-on:change="loadSlots()"']) ?>
                    <div>
                        <span class="form-label" id="rs-time">New preferred time</span>
                        <input type="hidden" name="requested_time" :value="time">
                        <p class="ie-small ie-muted" x-show="loading" x-cloak role="status">Loading times…</p>
                        <p class="ie-small ie-muted" x-show="!loading && message" x-text="message" x-cloak role="status"></p>
                        <div role="radiogroup" aria-labelledby="rs-time" class="ie-slots" style="grid-template-columns:repeat(3,minmax(0,1fr))" x-show="slots.length" x-cloak>
                            <template x-for="slot in slots" :key="slot">
                                <button type="button" role="radio" class="ie-slot" :aria-checked="(time === slot).toString()" @click="time = slot"><span x-text="slot"></span></button>
                            </template>
                        </div>
                        <?php if ($msg = error('requested_time')): ?><p class="form-error"><?= e($msg) ?></p><?php endif ?>
                    </div>
                    <div><button class="ie-btn ie-btn--accent" type="submit">Send reschedule request</button></div>
                </form>
            <?php endif ?>
            <form method="POST" action="<?= e(route('account.appointments.cancel', $appointment->reference_code)) ?>" class="ie-panel ie-form" x-data @submit="if (!confirm('Cancel this appointment request?')) $event.preventDefault()">
                <?= csrf_field() ?>
                <h2 class="ie-h4">Cancel this request</h2>
                <p class="ie-small ie-muted">If you no longer need this appointment, please let us know so the time can be offered to someone else.</p>
                <div><button class="ie-btn ie-btn--danger" type="submit">Cancel request</button></div>
            </form>
        </div>
    <?php else: ?>
        <div class="ie-note" role="alert"><strong style="display:block;color:var(--ie-ink);font-weight:600">Changes need a phone call</strong>This appointment is within <?= e($site->int('cancellation_cutoff_hours')) ?> hours. Please contact <?= e($appointment->branch?->name) ?> directly to make changes.</div>
    <?php endif ?>
<?php endif ?>
<div><a href="<?= e(route('account.appointments.index')) ?>" class="ie-link ie-small"><?= icon('chevron-left', 'h-4 w-4') ?> <span>All requests</span></a></div>
