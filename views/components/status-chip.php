<?php
/** Status chip for public/account pages. Data: $status (an enum with label() and tone()). */
$tone = ['teal' => ' ie-chip--ok', 'amber' => ' ie-chip--warn'][$status->tone()] ?? '';
?>
<span class="ie-chip<?= $tone ?>"><?= e($status->label()) ?></span>
