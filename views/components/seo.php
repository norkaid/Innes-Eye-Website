<?php
/** <title> and meta tags. Data: $title, $description, $image, $noindex, $canonical (all optional). */
use App\Core\Str;

$siteName = settings()->get('business_name');
$fullTitle = ! empty($title) ? $title.' | '.$siteName : $siteName.' – '.settings()->get('tagline');
$description = ! empty($description) ? $description : 'Eye examinations, optical frames and eye-care services from '.$siteName.', Ghana. Request an appointment online.';
$canonical = ! empty($canonical) ? $canonical : request()->url();
$image = ! empty($image) ? $image : asset('images/hero-illustration.svg');
?>
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e(Str::limit(strip_tags($description), 160)) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<?php if (! empty($noindex)): ?>
    <meta name="robots" content="noindex, nofollow">
<?php endif ?>
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:title" content="<?= e($fullTitle) ?>">
<meta property="og:description" content="<?= e(Str::limit(strip_tags($description), 200)) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($image) ?>">
<meta name="twitter:card" content="summary_large_image">
