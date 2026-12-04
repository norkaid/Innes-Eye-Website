<?= '<'.'?xml version="1.0" encoding="UTF-8"?>' ?>

<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $u): ?>
    <url>
        <loc><?= e($u['loc']) ?></loc>
<?php if ($u['lastmod']): ?>
        <lastmod><?= e($u['lastmod']->format(DATE_ATOM)) ?></lastmod>
<?php endif ?>
    </url>
<?php endforeach ?>
</urlset>
