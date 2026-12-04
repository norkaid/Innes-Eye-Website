<?php
$this->layout('layouts/admin', ['title' => 'Reports']);
$asRows = fn (array $counts) => array_map(fn ($label, $total) => (object) ['label' => $label, 'total' => $total], array_keys($counts), array_values($counts));
$sections = [
    ['Appointment outcomes (by current status)', $asRows($byStatus)],
    ['Requests by branch', $byBranch],
    ['Requests by service', $byService],
    ['Enquiries by status', $asRows($enquiriesByStatus)],
    ['Catalogue activity: product enquiries', $productEnquiries],
];
?>
<form method="GET" action="<?= e(route('admin.reports.index')) ?>" class="card mb-6 flex flex-wrap items-end gap-3 p-4">
    <div><label for="from" class="form-label">From</label><input id="from" type="date" name="from" value="<?= e($from->toDateString()) ?>" class="form-input"></div>
    <div><label for="to" class="form-label">To</label><input id="to" type="date" name="to" value="<?= e($to->toDateString()) ?>" class="form-input"></div>
    <button class="btn-primary" type="submit">Update</button>
    <?php if (can('reports.export')): ?>
        <a href="<?= e(route('admin.reports.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()])) ?>" class="btn-secondary">Export summary (CSV)</a>
    <?php endif ?>
</form>
<p class="mb-6 text-sm">Figures are counted from records created between <?= e($from->format('j M Y')) ?> and <?= e($to->format('j M Y')) ?>. Exports contain totals only – no personal details.</p>
<div class="grid gap-4 sm:grid-cols-2">
    <?= component('components/admin/stat-card', ['label' => 'Appointment requests', 'value' => $totalAppointments, 'icon' => 'calendar']) ?>
    <?= component('components/admin/stat-card', ['label' => 'Enquiries', 'value' => $totalEnquiries, 'icon' => 'inbox']) ?>
</div>
<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <?php foreach ($sections as [$heading, $rows]): ?>
        <?php
        $totals = array_map(fn ($r) => (int) $r->total, $rows);
        $max = max(1, $totals ? max($totals) : 0);
        ?>
        <section class="card p-6">
            <h2 class="font-semibold"><?= e($heading) ?></h2>
            <?php if (array_sum($totals) === 0): ?>
                <p class="mt-3 text-sm">No records in this period.</p>
            <?php else: ?>
                <table class="mt-3 w-full text-sm">
                    <thead class="sr-only"><tr><th>Item</th><th>Count</th></tr></thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <th scope="row" class="w-2/5 py-1.5 pr-3 text-left font-medium"><?= e($row->label) ?></th>
                                <td class="py-1.5"><div class="flex items-center gap-2"><span class="block h-3 rounded bg-teal" style="width: <?= e(round($row->total / $max * 100)) ?>%" aria-hidden="true"></span><span class="font-semibold text-navy"><?= e($row->total) ?></span></div></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            <?php endif ?>
        </section>
    <?php endforeach ?>
</div>
