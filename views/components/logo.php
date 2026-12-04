<?php
/** Site logo (admin and emails): the uploaded logo from Settings, or the built-in mark. Data: $light (bool, for dark backgrounds). */
$light ??= false;
$logoPath = settings()->get('logo_path');
?>
<?php if ($logoPath): ?>
    <span class="inline-flex items-center">
        <img src="<?= e(App\Services\ImageUploader::url($logoPath)) ?>" alt="<?= e(settings()->get('business_name')) ?>"
             class="h-11 w-auto max-w-[13rem] object-contain <?= $light ? 'rounded-lg bg-white px-2 py-1' : '' ?>">
    </span>
<?php else: ?>
<span class="inline-flex items-center gap-2.5">
    <svg class="h-9 w-9 shrink-0" viewBox="0 0 64 64" aria-hidden="true"><rect width="64" height="64" rx="14" fill="<?= $light ? '#ffffff' : '#123047' ?>"/><path d="M8 32C18 16 46 16 56 32C46 48 18 48 8 32Z" fill="<?= $light ? '#123047' : '#ffffff' ?>"/><circle cx="32" cy="32" r="10" fill="#168C8C"/><circle cx="32" cy="32" r="4" fill="<?= $light ? '#ffffff' : '#123047' ?>"/></svg>
    <span class="leading-tight">
        <span class="block font-display text-lg font-bold <?= $light ? 'text-white' : 'text-navy' ?>">Innes Eye</span>
        <span class="block text-xs font-semibold uppercase tracking-wider <?= $light ? 'text-sky' : 'text-teal-700' ?>">&amp; Visioncare Centre</span>
    </span>
</span>
<?php endif ?>
