<?php
/** Success / error messages and validation errors from the previous request. Data: $class (optional). */
$class ??= '';
$errorList = errors();
?>
<?php if ($msg = session()->getFlash('success')): ?>
    <?= component('components/alert', ['type' => 'success', 'class' => $class, 'slot' => e($msg)]) ?>
<?php endif ?>
<?php if ($msg = session()->getFlash('error')): ?>
    <?= component('components/alert', ['type' => 'error', 'class' => $class, 'slot' => e($msg)]) ?>
<?php endif ?>
<?php if ($errorList): ?>
    <?php
    $items = '';
    foreach ($errorList as $messages) {
        foreach ($messages as $m) {
            $items .= '<li>'.e($m).'</li>';
        }
    }
    ?>
    <?= component('components/alert', ['type' => 'error', 'title' => 'Please check the form', 'class' => $class, 'slot' => '<ul class="list-disc pl-5">'.$items.'</ul>']) ?>
<?php endif ?>
