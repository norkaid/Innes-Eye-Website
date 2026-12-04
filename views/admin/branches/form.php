<?php $this->layout('layouts/admin', ['title' => $branch->exists ? 'Edit branch' : 'New branch']) ?>
<?php $this->start('breadcrumb') ?><a href="<?= e(route('admin.branches.index')) ?>">Branches</a><?php $this->stop() ?>
<form method="POST" action="<?= e($branch->exists ? route('admin.branches.update', $branch->id) : route('admin.branches.store')) ?>" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-3" novalidate>
    <?= csrf_field() ?>
    <?php if ($branch->exists): ?><?= method_field('PUT') ?><?php endif ?>
    <div class="space-y-6 xl:col-span-2">
        <div class="card space-y-5 p-6">
            <h2 class="font-semibold">Details</h2>
            <?= component('components/alert', ['type' => 'warning', 'title' => 'Verified information only', 'slot' => 'Publish only addresses, phone numbers and hours confirmed by the centre.']) ?>
            <?= component('components/form/input', ['name' => 'name', 'label' => 'Branch name', 'required' => true, 'value' => $branch->name]) ?>
            <?= component('components/form/input', ['name' => 'slug', 'label' => 'URL slug', 'value' => $branch->slug, 'hint' => 'Leave blank to generate from the name.']) ?>
            <?= component('components/form/input', ['name' => 'address', 'label' => 'Street address', 'value' => $branch->address]) ?>
            <div class="grid gap-5 sm:grid-cols-2">
                <?= component('components/form/input', ['name' => 'city', 'label' => 'City / town', 'value' => $branch->city]) ?>
                <?= component('components/form/input', ['name' => 'region', 'label' => 'Region', 'value' => $branch->region]) ?>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <?= component('components/form/input', ['name' => 'phone', 'type' => 'tel', 'label' => 'Phone', 'value' => $branch->phone]) ?>
                <?= component('components/form/input', ['name' => 'email', 'type' => 'email', 'label' => 'Email', 'value' => $branch->email]) ?>
            </div>
            <?= component('components/form/input', ['name' => 'map_url', 'type' => 'url', 'label' => 'Map / directions link', 'value' => $branch->map_url, 'hint' => 'e.g. a Google Maps share link (https://…).']) ?>
            <?= component('components/form/textarea', ['name' => 'description', 'label' => 'Description', 'rows' => 3, 'value' => $branch->description]) ?>
            <?= component('components/admin/image-field', ['current' => $branch->image_path, 'label' => 'Branch photo', 'folder' => 'branches']) ?>
        </div>
        <fieldset class="card p-6">
            <legend class="sr-only">Opening hours</legend>
            <h2 class="font-semibold" aria-hidden="true">Opening hours</h2>
            <p class="text-sm">Online booking times are generated from these hours.</p>
            <div class="mt-4 divide-y divide-navy/10">
                <?php foreach (App\Models\Branch::DAYS as $day => $dayName): ?>
                    <?php
                    $h = $hours[$day] ?? null;
                    $closed = has_old_input() ? (bool) old("hours.$day.is_closed") : ($h ? (bool) $h->is_closed : ($day === 7));
                    $opens = old("hours.$day.opens_at", $h && $h->opens_at ? substr((string) $h->opens_at, 0, 5) : '08:30');
                    $closes = old("hours.$day.closes_at", $h && $h->closes_at ? substr((string) $h->closes_at, 0, 5) : '17:00');
                    ?>
                    <div class="grid items-center gap-3 py-3 sm:grid-cols-[120px_1fr_1fr_auto]" x-data="{ closed: <?= $closed ? 'true' : 'false' ?> }">
                        <span class="font-semibold text-navy"><?= e($dayName) ?></span>
                        <div><label for="h-<?= $day ?>-o" class="sr-only"><?= e($dayName) ?> opens</label><input id="h-<?= $day ?>-o" type="time" name="hours[<?= $day ?>][opens_at]" value="<?= e($opens) ?>" class="form-input" :disabled="closed"></div>
                        <div><label for="h-<?= $day ?>-c" class="sr-only"><?= e($dayName) ?> closes</label><input id="h-<?= $day ?>-c" type="time" name="hours[<?= $day ?>][closes_at]" value="<?= e($closes) ?>" class="form-input" :disabled="closed"></div>
                        <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="hours[<?= $day ?>][is_closed]" value="1" x-model="closed"<?= $closed ? ' checked' : '' ?> class="rounded text-teal focus:ring-teal"> Closed</label>
                        <?php if ($err = error("hours.$day.closes_at")): ?><p class="form-error sm:col-span-4"><?= e($err) ?></p><?php endif ?>
                    </div>
                <?php endforeach ?>
            </div>
        </fieldset>
    </div>
    <div class="space-y-6">
        <div class="card space-y-4 p-6">
            <h2 class="font-semibold">Visibility</h2>
            <?= component('components/form/checkbox', ['name' => 'is_active', 'label' => 'Active (shown on website and booking form)', 'checked' => (bool) $branch->is_active]) ?>
            <?= component('components/form/input', ['name' => 'display_order', 'type' => 'number', 'attrs' => 'min="0"', 'label' => 'Display order', 'value' => $branch->display_order ?? 0]) ?>
        </div>
        <fieldset class="card space-y-3 p-6">
            <legend class="sr-only">Services at this branch</legend>
            <h2 class="font-semibold" aria-hidden="true">Services offered</h2>
            <?php if ($services === []): ?>
                <p class="text-sm">No services yet.</p>
            <?php endif ?>
            <?php foreach ($services as $s): ?>
                <?= component('components/form/checkbox', ['name' => 'services[]', 'value' => (string) $s->id, 'label' => $s->name.($s->is_published ? '' : ' (draft)'), 'checked' => in_array((int) $s->id, $selected, true)]) ?>
            <?php endforeach ?>
        </fieldset>
        <div class="flex gap-3"><button class="btn-primary" type="submit">Save branch</button><a href="<?= e(route('admin.branches.index')) ?>" class="btn-secondary">Cancel</a></div>
    </div>
</form>
