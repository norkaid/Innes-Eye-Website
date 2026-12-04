<?php
/** Public-site brand (header/footer): the uploaded logo from Settings, or the built-in mark and wordmark. Data: $light (bool), $class. */
$light ??= false;
$logoPath = settings()->get('logo_path');
?>
<?php if ($logoPath): ?>
    <img src="<?= e(App\Services\ImageUploader::url($logoPath)) ?>" alt="<?= e(settings()->get('business_name')) ?>" class="h-9 w-auto max-w-[12rem] object-contain <?= $light ? 'rounded bg-white px-2 py-1' : '' ?> <?= e($class ?? '') ?>">
<?php else: ?>
    <svg class="ie-header__mark" viewBox="0 0 64 64" aria-hidden="true"><rect width="64" height="64" rx="14" fill="currentColor"/><path d="M8 32C18 16 46 16 56 32C46 48 18 48 8 32Z" fill="<?= $light ? '#111417' : '#fff' ?>" style="fill:var(--ie-logo-cut,#fff)"/><circle cx="32" cy="32" r="10" fill="#0f7a79"/><circle cx="32" cy="32" r="4" fill="currentColor"/></svg>
    <span class="ie-header__word">Innes Eye<small>Visioncare Centre</small></span>
<?php endif ?>
