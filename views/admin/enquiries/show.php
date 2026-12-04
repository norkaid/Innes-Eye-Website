<?php
$this->layout('layouts/admin', ['title' => $enquiry->subject]);
$canManage = can('enquiries.manage');
$mailto = 'mailto:'.$enquiry->email.'?subject='.rawurlencode('Re: '.$enquiry->subject);
?>
<?php $this->start('breadcrumb') ?><a href="<?= e(route('admin.enquiries.index')) ?>">Enquiries</a> / #<?= (int) $enquiry->id ?><?php $this->stop() ?>
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <section class="card p-6">
                <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="text-lg font-semibold">Message</h2><?= component('components/status-badge', ['status' => $enquiry->status]) ?></div>
                <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-3">
                    <div><dt class="font-semibold text-navy">From</dt><dd><?= e($enquiry->name) ?></dd></div>
                    <div><dt class="font-semibold text-navy">Email</dt><dd><a href="<?= e($mailto) ?>"><?= e($enquiry->email) ?></a></dd></div>
                    <div><dt class="font-semibold text-navy">Phone</dt><dd><?= e($enquiry->phone ?: '—') ?></dd></div>
                    <div><dt class="font-semibold text-navy">Received</dt><dd><?= e($enquiry->created_at?->format('j M Y, H:i')) ?></dd></div>
                    <?php if ($enquiry->product): ?><div><dt class="font-semibold text-navy">Product</dt><dd><?= e($enquiry->product->name) ?></dd></div><?php endif ?>
                </dl>
                <div class="mt-6 whitespace-pre-line rounded-lg bg-navy-50 p-4 text-sm text-navy"><?= e($enquiry->message) ?></div>
                <a href="<?= e($mailto) ?>" class="btn-secondary btn-sm mt-4"><?= icon('mail', 'h-4 w-4') ?> Reply by email</a>
            </section>
            <section class="card p-6" aria-labelledby="notes-h">
                <h2 id="notes-h" class="text-lg font-semibold">Internal notes</h2>
                <p class="text-xs">Private to staff – never shown to the customer.</p>
                <?php if ($canManage): ?>
                    <form method="POST" action="<?= e(route('admin.enquiries.notes.store', $enquiry->id)) ?>" class="mt-4 space-y-3">
                        <?= csrf_field() ?>
                        <?= component('components/form/textarea', ['name' => 'note', 'label' => 'Add a note', 'rows' => 3, 'required' => true]) ?>
                        <button class="btn-navy btn-sm" type="submit">Add note</button>
                    </form>
                <?php endif ?>
                <ul class="mt-6 space-y-4">
                    <?php foreach ($enquiry->notes as $n): ?>
                        <li class="rounded-lg border border-navy/10 p-4 text-sm"><p class="whitespace-pre-line"><?= e($n->note) ?></p><p class="mt-2 text-xs"><?= e($n->author?->name ?? 'Former staff') ?> · <?= e($n->created_at?->format('j M Y, H:i')) ?></p></li>
                    <?php endforeach ?>
                    <?php if (! $enquiry->notes): ?>
                        <li class="text-sm">No notes yet.</li>
                    <?php endif ?>
                </ul>
            </section>
        </div>
        <?php if ($canManage): ?>
            <section class="card h-fit p-6" aria-labelledby="manage-h">
                <h2 id="manage-h" class="text-lg font-semibold">Manage</h2>
                <form method="POST" action="<?= e(route('admin.enquiries.update', $enquiry->id)) ?>" class="mt-4 space-y-4">
                    <?= csrf_field() ?> <?= method_field('PATCH') ?>
                    <?= component('components/form/select', ['name' => 'status', 'label' => 'Status', 'options' => App\Enums\EnquiryStatus::options(), 'value' => $enquiry->status, 'required' => true]) ?>
                    <?= component('components/form/select', ['name' => 'assigned_to', 'label' => 'Assigned to', 'options' => $staff, 'value' => $enquiry->assigned_to, 'placeholder' => 'Unassigned']) ?>
                    <button class="btn-primary w-full" type="submit">Save</button>
                </form>
            </section>
        <?php endif ?>
    </div>
