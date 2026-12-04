<?php $this->layout('layouts/account', ['title' => 'Notifications']) ?>
<?php if ($notifications->isEmpty()): ?>
    <div class="ie-empty">
        <h2 class="ie-h4">No notifications yet</h2>
        <p>Updates about your appointment requests and orders will appear here.</p>
    </div>
<?php else: ?>
    <ul class="ie-notes">
        <?php foreach ($notifications as $n): ?>
            <li class="<?= $n->read_at ? '' : 'is-unread' ?>">
                <span class="ie-notes__dot" aria-hidden="true"></span>
                <div>
                    <div class="ie-notes__head">
                        <h2 class="ie-h4"><?= e($n->title ?: 'Update') ?><?php if (! $n->read_at): ?> <span class="ie-chip ie-chip--ok" style="margin-left:6px;height:22px;vertical-align:2px">New</span><?php endif ?></h2>
                        <time class="ie-num" datetime="<?= e($n->created_at->format('c')) ?>"><?= e($n->created_at->format('j M Y, H:i')) ?></time>
                    </div>
                    <p><?= e($n->body ?? '') ?></p>
                    <?php if (! empty($n->url)): ?><a href="<?= e($n->url) ?>" class="ie-link ie-small" style="margin-top:10px"><span>View details</span> <svg class="ie-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a><?php endif ?>
                </div>
            </li>
        <?php endforeach ?>
    </ul>
<?php endif ?>
<?= $notifications->links() ?>
