<?php $this->layout('layouts/account', ['title' => 'My enquiries']); $router = App\Core\App::router(); ?>
<?php if ($enquiries->isEmpty()): ?>
    <div class="ie-empty">
        <h2 class="ie-h4">No enquiries yet</h2>
        <p>Enquiries you send while signed in will appear here.<?= $router->has('contact') ? ' <a href="'.e(route('contact')).'">Contact us</a>.' : '' ?></p>
    </div>
<?php endif ?>
<?php foreach ($enquiries as $enq): ?>
    <article class="ie-panel">
        <div class="ie-row" style="justify-content:space-between;align-items:flex-start">
            <div>
                <h2 class="ie-h4"><?= e($enq->subject) ?></h2>
                <p class="ie-num" style="margin-top:4px">Sent <?= e($enq->created_at->format('j M Y, H:i')) ?></p>
            </div>
            <?= component('components/status-chip', ['status' => $enq->status]) ?>
        </div>
        <p class="ie-small" style="margin-top:16px;white-space:pre-line;color:var(--ie-ink-2)"><?= e($enq->message) ?></p>
    </article>
<?php endforeach ?>
<?= $enquiries->links() ?>
