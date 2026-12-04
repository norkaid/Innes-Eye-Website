<?php $this->layout('layouts/account', ['title' => 'Appointment requests']) ?>
<?php if ($appointments->isEmpty()): ?>
    <div class="ie-empty">
        <h2 class="ie-h4">No appointment requests yet</h2>
        <p>Requests you make while signed in will appear here. <a href="<?= e(route('appointments.create')) ?>">Book an appointment</a>.</p>
    </div>
<?php else: ?>
    <div class="ie-scroll">
        <table class="ie-rows ie-rows--table">
            <caption class="ie-sr">Your appointment requests</caption>
            <thead><tr><th scope="col">Reference</th><th scope="col">Service</th><th scope="col">Branch</th><th scope="col">Date &amp; time</th><th scope="col">Status</th></tr></thead>
            <tbody>
                <?php foreach ($appointments as $a): ?>
                    <tr>
                        <td><a href="<?= e(route('account.appointments.show', $a->reference_code)) ?>" style="font-family:var(--ie-mono);font-size:14px;font-weight:500"><?= e($a->reference_code) ?></a></td>
                        <td><?= e($a->service?->name) ?></td>
                        <td><?= e($a->branch?->name) ?></td>
                        <td><?= e(($a->confirmed_start_at ?? $a->requestedStart())->format('D j M Y, H:i')) ?><?php if (! $a->confirmed_start_at): ?> <span class="ie-xs ie-muted" style="display:block">(requested)</span><?php endif ?></td>
                        <td><?= component('components/status-chip', ['status' => $a->status]) ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?= $appointments->links() ?>
<?php endif ?>
