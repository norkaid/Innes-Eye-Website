<?php /** Data: $published (bool), $archived (bool). */ ?>
<?php if (! empty($archived)): ?>
    <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700 ring-1 ring-gray-300"><?= icon('x', 'h-3.5 w-3.5') ?> Archived</span>
<?php elseif (! empty($published)): ?>
    <span class="inline-flex items-center gap-1 rounded-full bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-700 ring-1 ring-teal/40"><?= icon('check', 'h-3.5 w-3.5') ?> Published</span>
<?php else: ?>
    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-ink ring-1 ring-amber-300"><?= icon('clock', 'h-3.5 w-3.5') ?> Draft</span>
<?php endif ?>
