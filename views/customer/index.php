<?php $this->layout('layouts/account', ['title' => 'Welcome, '.$user->first_name]) ?>
<div class="ie-grid ie-grid-2">
    <div class="ie-panel">
        <h2 class="ie-h4">Need an appointment?</h2>
        <p class="ie-small ie-muted" style="margin-top:8px">Requests made while signed in appear in your account.</p>
        <a href="<?= e(route('appointments.create')) ?>" class="ie-btn ie-btn--accent" style="margin-top:20px">Book Appointment</a>
    </div>
    <div class="ie-panel">
        <h2 class="ie-h4">Your details</h2>
        <p class="ie-small ie-muted" style="margin-top:8px"><?= e($user->email) ?><br><?= e($user->phone ?: 'No phone number saved') ?></p>
        <a href="<?= e(route('account.profile')) ?>" class="ie-btn ie-btn--ghost" style="margin-top:20px">Update details</a>
    </div>
</div>
<div class="ie-panel">
    <h2 class="ie-h4">Open requests</h2>
    <?php if ($upcoming === []): ?>
        <p class="ie-small ie-muted" style="margin-top:8px">You have no open appointment requests.</p>
    <?php else: ?>
        <table class="ie-rows" style="margin-top:12px">
            <caption class="ie-sr">Open appointment requests</caption>
            <tbody>
                <?php foreach ($upcoming as $a): ?>
                    <tr>
                        <th scope="row" style="width:auto;color:var(--ie-ink)">
                            <a href="<?= e(route('account.appointments.show', $a->reference_code)) ?>" style="font-weight:500"><?= e($a->service?->name) ?></a>
                            <span class="ie-small ie-muted" style="display:block"><?= e($a->branch?->name) ?> · <?= e(($a->confirmed_start_at ?? $a->requestedStart())->format('D j M Y, H:i')) ?></span>
                        </th>
                        <td class="ie-right"><?= component('components/status-chip', ['status' => $a->status]) ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php endif ?>
</div>
