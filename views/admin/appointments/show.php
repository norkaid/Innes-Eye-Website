<?php
use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Services\ShopService;

$this->layout('layouts/admin', ['title' => 'Request '.$appointment->reference_code]);
$router = App\Core\App::router();
$js = fn ($v) => e(json_encode($v, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE));
$ref = $appointment->reference_code;
$canManage = can('appointments.manage');
$hasPayRoute = $router->has('appointments.pay');
?>
<?php $this->start('breadcrumb') ?><a href="<?= e(route('admin.appointments.index')) ?>">Appointments</a> / <?= e($ref) ?><?php $this->stop() ?>
<div class="grid gap-6 xl:grid-cols-3">
    <div class="space-y-6 xl:col-span-2">
        <section class="card p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-semibold">Request details</h2>
                <?= component('components/status-badge', ['status' => $appointment->status]) ?>
            </div>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="font-semibold text-navy">Customer</dt><dd><?= e($appointment->customer_name) ?><?php if ($appointment->user): ?> <span class="text-xs">(registered account) <?php if (can('customers.view') && $router->has('admin.customers.show')): ?><a href="<?= e(route('admin.customers.show', $appointment->user->id)) ?>">view</a><?php endif ?></span><?php endif ?></dd></div>
                <div><dt class="font-semibold text-navy">Contact</dt><dd><a href="tel:<?= e(preg_replace('/[^+\d]/', '', (string) $appointment->customer_phone)) ?>"><?= e($appointment->customer_phone) ?></a><br><a href="mailto:<?= e($appointment->customer_email) ?>"><?= e($appointment->customer_email) ?></a></dd></div>
                <div><dt class="font-semibold text-navy">Service</dt><dd><?= e($appointment->service?->name) ?></dd></div>
                <div><dt class="font-semibold text-navy">Branch</dt><dd><?= e($appointment->branch?->name) ?></dd></div>
                <div><dt class="font-semibold text-navy">Requested time</dt><dd><?= e($appointment->requestedStart()->format('l j F Y, H:i')) ?></dd></div>
                <div><dt class="font-semibold text-navy">Confirmed time</dt><dd><?= e($appointment->confirmed_start_at ? $appointment->confirmed_start_at->format('l j F Y, H:i').' – '.$appointment->confirmed_end_at?->format('H:i') : 'Not confirmed') ?></dd></div>
                <?php if ($appointment->proposed_start_at): ?><div><dt class="font-semibold text-navy">Proposed time</dt><dd><?= e($appointment->proposed_start_at->format('l j F Y, H:i')) ?></dd></div><?php endif ?>
                <div><dt class="font-semibold text-navy">Submitted</dt><dd><?= e($appointment->created_at?->format('j M Y, H:i')) ?></dd></div>
                <div class="sm:col-span-2"><dt class="font-semibold text-navy">Customer note</dt><dd class="whitespace-pre-line"><?= e($appointment->customer_note ?: '—') ?></dd></div>
            </dl>
        </section>

        <?php if ($appointment->payment_status !== PaymentStatus::NotRequired): ?>
            <section class="card p-6" aria-labelledby="pay-h">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="pay-h" class="text-lg font-semibold">Deposit</h2>
                    <?= component('components/status-badge', ['status' => $appointment->payment_status]) ?>
                </div>
                <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
                    <?php if ($appointment->consultation_fee): ?><div><dt class="font-semibold text-navy">Consultation fee</dt><dd><?= e(ShopService::money($appointment->consultation_fee)) ?></dd></div><?php endif ?>
                    <div><dt class="font-semibold text-navy">Deposit<?= $appointment->deposit_percent ? ' ('.(int) $appointment->deposit_percent.'%)' : '' ?></dt><dd><?= e(ShopService::money($appointment->amount_due)) ?><?php if ($appointment->paid_at): ?> · paid <?= e($appointment->paid_at->format('j M Y, H:i')) ?><?php endif ?></dd></div>
                    <?php if ($appointment->balanceDue() !== null): ?><div><dt class="font-semibold text-navy">Balance at clinic</dt><dd><?= e(ShopService::money($appointment->balanceDue())) ?></dd></div><?php endif ?>
                </dl>
                <?php if ($appointment->canBePaid()): ?>
                    <?php $payLink = $hasPayRoute ? ' Payment link for the customer: <a href="'.e($appointment->paymentUrl()).'" class="break-all">'.e($appointment->paymentUrl()).'</a>' : ''; ?>
                    <?= component('components/alert', ['type' => 'warning', 'class' => 'mt-4', 'slot' => 'The deposit has not been paid, so this request cannot be confirmed yet.'.$payLink]) ?>
                    <?php if ($canManage): ?>
                        <?= component('components/admin/delete-button', ['action' => route('admin.appointments.deposit', $ref), 'method' => 'POST', 'label' => 'Record deposit paid at branch', 'confirm' => 'Record that the customer paid the deposit in person (cash or mobile money at the branch)?', 'class' => 'btn-secondary btn-sm mt-3']) ?>
                    <?php endif ?>
                <?php endif ?>
                <?php if ($appointment->payment_status === PaymentStatus::Paid && ! $appointment->status->isOpen() && $appointment->status !== AppointmentStatus::Completed && $canManage): ?>
                    <div class="mt-4 rounded-lg bg-amber-50 p-4 text-sm">
                        <p>This request was <?= e(strtolower($appointment->status->label())) ?> after the deposit was paid. Refund it in the Paystack dashboard if appropriate, then record it here.</p>
                        <?= component('components/admin/delete-button', ['action' => route('admin.appointments.refund', $ref), 'method' => 'POST', 'label' => 'Record refund', 'confirm' => 'Have you refunded this payment in Paystack?', 'class' => 'btn-secondary btn-sm mt-3']) ?>
                    </div>
                <?php endif ?>
                <?php $attempts = $appointment->payments()->get(); ?>
                <?php if ($attempts !== []): ?>
                    <ul class="mt-4 space-y-1 text-xs">
                        <?php foreach ($attempts as $p): ?><li><span class="font-mono"><?= e($p->reference) ?></span> – <?= e($p->statusLabel()) ?><?php if ($p->channelLabel()): ?> (<?= e($p->channelLabel()) ?>)<?php endif ?>, <?= e($p->created_at?->format('j M Y, H:i')) ?></li><?php endforeach ?>
                    </ul>
                <?php endif ?>
                <p class="mt-3 text-xs">Customer is notified by: <?= e(implode(' and ', array_filter([$appointment->notify_email ? 'email' : null, $appointment->notify_sms ? 'SMS' : null]))) ?></p>
            </section>
        <?php endif ?>

        <?php if ($canManage): ?>
            <?php if ($transitions): ?>
                <section class="card p-6" x-data="{ status: <?= $js(old('status', '')) ?> }" aria-labelledby="action-h">
                    <h2 id="action-h" class="text-lg font-semibold">Update status</h2>
                    <form method="GET" action="<?= e(route('admin.appointments.show', $ref)) ?>" class="mt-4 flex flex-wrap items-end gap-3 rounded-lg bg-sky/50 p-4">
                        <div><label for="slot-date" class="form-label">Check availability on</label><input id="slot-date" type="date" name="date" value="<?= e($slotDate) ?>" class="form-input"></div>
                        <button class="btn-secondary btn-sm" type="submit">Show free times</button>
                        <p class="w-full text-sm">Free times at <?= e($appointment->branch?->name) ?> on <?= e(App\Core\Date::parse($slotDate)->format('D j M Y')) ?>:
                            <?php if ($slots): ?> <strong class="text-navy"><?= e(implode(', ', $slots)) ?></strong> <?php else: ?> <strong>none (closed, fully booked or outside the booking window)</strong> <?php endif ?>
                        </p>
                    </form>
                    <form method="POST" action="<?= e(route('admin.appointments.update', $ref)) ?>" class="mt-5 space-y-4">
                        <?= csrf_field() ?><?= method_field('PATCH') ?>
                        <fieldset>
                            <legend class="form-label">New status</legend>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <?php foreach ($transitions as $t): ?>
                                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-navy/20 px-3 py-2 text-sm font-semibold has-[:checked]:border-teal has-[:checked]:bg-teal-50">
                                        <input type="radio" name="status" value="<?= e($t->value) ?>" x-model="status" class="text-teal focus:ring-teal" required> <?= e($t === AppointmentStatus::RescheduleProposed ? 'Propose a new time' : $t->label()) ?>
                                    </label>
                                <?php endforeach ?>
                            </div>
                            <?php if ($msg = error('status')): ?><p class="form-error"><?= e($msg) ?></p><?php endif ?>
                        </fieldset>
                        <div class="grid gap-4 sm:grid-cols-2" x-show="status === 'confirmed' || status === 'reschedule_proposed'" x-cloak>
                            <?= component('components/form/input', ['name' => 'start_date', 'type' => 'date', 'label' => 'Date', 'value' => $slotDate]) ?>
                            <?= component('components/form/input', ['name' => 'start_time', 'type' => 'time', 'label' => 'Start time', 'value' => $appointment->requested_time ? substr((string) $appointment->requested_time, 0, 5) : '', 'attrs' => 'step="300"', 'hint' => 'Confirmations are checked against opening hours and branch capacity.']) ?>
                        </div>
                        <?= component('components/form/textarea', ['name' => 'note', 'label' => 'Internal note for the history (staff only)', 'rows' => 2]) ?>
                        <?= component('components/form/checkbox', ['name' => 'notify', 'label' => 'Notify the customer about this change (by SMS and/or email, as they chose)', 'checked' => true]) ?>
                        <button type="submit" class="btn-primary">Save status</button>
                    </form>
                </section>
            <?php else: ?>
                <?= component('components/alert', ['type' => 'info', 'title' => 'Closed request', 'slot' => 'This request is '.e(strtolower($appointment->status->label())).' and cannot be changed further.']) ?>
            <?php endif ?>
        <?php endif ?>
    </div>

    <div class="space-y-6">
        <section class="card p-6" aria-labelledby="note-h">
            <h2 id="note-h" class="text-lg font-semibold">Internal notes</h2>
            <p class="text-xs">Private to staff. Never shown to the customer. Do not record clinical information.</p>
            <?php if ($canManage): ?>
                <form method="POST" action="<?= e(route('admin.appointments.note', $ref)) ?>" class="mt-3 space-y-3">
                    <?= csrf_field() ?><?= method_field('PATCH') ?>
                    <label for="staff_note" class="sr-only">Internal note</label>
                    <textarea id="staff_note" name="staff_note" rows="5" class="form-input"><?= e(old('staff_note', $appointment->staff_note)) ?></textarea>
                    <button class="btn-navy btn-sm" type="submit">Save note</button>
                </form>
            <?php else: ?>
                <p class="mt-3 whitespace-pre-line text-sm"><?= e($appointment->staff_note ?: 'No notes.') ?></p>
            <?php endif ?>
        </section>
        <section class="card p-6" aria-labelledby="hist-h">
            <h2 id="hist-h" class="text-lg font-semibold">Status history</h2>
            <ol class="mt-4 space-y-4 border-l-2 border-sky pl-4">
                <?php foreach ($appointment->histories as $h): ?>
                    <li class="text-sm">
                        <p class="font-semibold text-navy"><?= e($h->old_status ? $h->old_status->label().' → ' : '') ?><?= e($h->new_status->label()) ?></p>
                        <p class="text-xs"><?= e($h->created_at?->format('j M Y, H:i')) ?> · <?= e($h->changer?->name ?? 'Customer / system') ?></p>
                        <?php if ($h->internal_note): ?><p class="mt-1 whitespace-pre-line"><?= e($h->internal_note) ?></p><?php endif ?>
                    </li>
                <?php endforeach ?>
            </ol>
            <?php if ($appointment->handler): ?><p class="mt-4 text-xs">Last handled by <?= e($appointment->handler->name) ?></p><?php endif ?>
        </section>
    </div>
</div>
