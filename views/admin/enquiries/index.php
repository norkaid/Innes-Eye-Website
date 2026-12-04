<?php $this->layout('layouts/admin', ['title' => 'Enquiries']) ?>
<?php ob_start() ?>
        <div class="lg:col-span-2"><label for="q" class="form-label">Search</label><input id="q" name="q" type="search" value="<?= e($filters['q'] ?? '') ?>" placeholder="Name, email or subject" class="form-input"></div>
        <?= component('components/form/select', ['name' => 'status', 'label' => 'Status', 'options' => App\Enums\EnquiryStatus::options(), 'value' => $filters['status'] ?? '', 'placeholder' => 'Any status']) ?>
        <?= component('components/form/select', ['name' => 'assigned', 'label' => 'Assigned', 'options' => ['me' => 'Assigned to me', 'none' => 'Unassigned'], 'value' => $filters['assigned'] ?? '', 'placeholder' => 'Anyone']) ?>
<?php $fields = ob_get_clean() ?>
    <?= component('components/admin/filter-bar', ['action' => route('admin.enquiries.index'), 'slot' => $fields]) ?>
    <?php if ($enquiries->isEmpty()): ?>
        <?= component('components/empty-state', ['title' => 'No enquiries match', 'icon' => 'inbox']) ?>
    <?php else: ?>
        <div class="card overflow-x-auto">
            <table class="table-admin">
                <caption class="sr-only">Enquiries</caption>
                <thead><tr><th scope="col">Subject</th><th scope="col">From</th><th scope="col">Received</th><th scope="col">Assigned to</th><th scope="col">Status</th></tr></thead>
                <tbody class="divide-y divide-navy/10 bg-white">
                    <?php foreach ($enquiries as $enq): ?>
                        <tr>
                            <td><a href="<?= e(route('admin.enquiries.show', $enq->id)) ?>" class="font-semibold"><?= e($enq->subject) ?></a><?php if ($enq->product): ?><span class="block text-xs">Product: <?= e($enq->product->name) ?></span><?php endif ?></td>
                            <td><?= e($enq->name) ?><span class="block text-xs"><?= e($enq->email) ?></span></td>
                            <td><?= e($enq->created_at?->format('j M Y, H:i')) ?></td>
                            <td><?= e($enq->assignee?->name ?? '—') ?></td>
                            <td><?= component('components/status-badge', ['status' => $enq->status, 'size' => 'sm']) ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?= $enquiries->links() ?>
    <?php endif ?>
