<?php
/** Error page. Data: $status, $message. */
$this->layout('layouts/public', ['title' => $message, 'noindex' => true]);
?>
<section class="ie-pagehead" style="padding-bottom:clamp(96px,14vw,180px)">
    <div class="ie-container">
        <p class="ie-eyebrow">Error <?= (int) $status ?></p>
        <h1 class="ie-h1"><?= e($message) ?></h1>
        <div class="ie-lead ie-stack" style="max-width:680px">
            <?php if ($status === 404): ?>
                <p>The page you were looking for could not be found. It may have moved or no longer exists.</p>
            <?php elseif ($status === 403): ?>
                <p>Your account does not have permission to open this page. If you think this is a mistake, please contact an administrator.</p>
            <?php elseif ($status === 413): ?>
                <p>The pictures you sent add up to more than the server accepts in one go (currently <strong><?= e(ini_get('post_max_size')) ?></strong> in total). Nothing was saved.</p>
                <p>Go back and upload fewer pictures at a time, or smaller ones. An administrator can raise <code>post_max_size</code> and <code>upload_max_filesize</code> in PHP's settings (see the warning in <em>Admin → Media library</em>).</p>
            <?php elseif ($status === 419): ?>
                <p>For your security, forms expire after a while. Please go back, refresh the page and try again.</p>
            <?php elseif ($status === 429): ?>
                <p>Please wait a minute before trying again.</p>
            <?php elseif ($status >= 500): ?>
                <p>Sorry, something went wrong on our side. Please try again in a few minutes. If it keeps happening, please contact the centre.</p>
            <?php endif ?>
        </div>
        <div class="ie-row" style="margin-top:40px">
            <a href="<?= e(url('/')) ?>" class="ie-btn ie-btn--accent ie-btn--lg">Home page</a>
            <a href="javascript:history.back()" class="ie-btn ie-btn--ghost ie-btn--lg">Go back</a>
        </div>
    </div>
</section>
