<?php
/**
 * Portrait tile for a practitioner profile. Use only for profiles that the business has supplied and approved.
 * Data: $name, $role, $qualifications, $bio, $image (URL), $delay (seconds) – all but $name optional.
 */
$role ??= null;
$qualifications ??= null;
$bio ??= null;
$image ??= null;
$initials = implode('', array_map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)), array_slice(array_values(array_filter(explode(' ', preg_replace('/^(Dr|Mr|Mrs|Ms|Miss)\.?\s+/i', '', (string) $name)))), 0, 2)));
?>
<article class="ie-tile ie-tile--portrait" data-reveal style="--d:<?= e((string) ($delay ?? 0)) ?>s">
    <div class="ie-tile__img">
        <?php if ($image): ?>
            <img src="<?= e($image) ?>" alt="Portrait of <?= e($name) ?>" loading="lazy" decoding="async">
        <?php else: ?>
            <span class="ie-initials" aria-hidden="true"><?= e($initials) ?></span>
        <?php endif ?>
    </div>
    <h3 class="ie-h4 ie-tile__title"><?= e($name) ?></h3>
    <?php if ($role): ?><p class="ie-small" style="color:var(--ie-accent-2);margin-top:4px"><?= e($role) ?></p><?php endif ?>
    <?php if ($qualifications): ?><p class="ie-num" style="margin-top:6px"><?= e($qualifications) ?></p><?php endif ?>
    <?php if ($bio): ?><p class="ie-tile__text ie-small"><?= e($bio) ?></p><?php endif ?>
</article>
