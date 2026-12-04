<?php
/** Shared by form components: works out the field key, id and error. Expects $name, optional $id, $hint. */
use App\Core\Str;

$key = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
$id ??= 'f-'.Str::slug($key);
$fieldError = error($key);
$describedBy = trim(implode(' ', array_filter([! empty($hint) ? $id.'-hint' : null, $fieldError ? $id.'-error' : null])));
