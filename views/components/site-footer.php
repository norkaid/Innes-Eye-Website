<?php
$footerBranches = App\Models\Branch::query()->active()->ordered()->limit(5)->get();
$phone = settings()->get('contact_phone');
$email = settings()->get('contact_email');
?>
<footer class="ie-footer">
    <div class="ie-container">
        <div class="ie-footer__top">
            <div>
                <a href="<?= e(route('home')) ?>" class="ie-header__logo"><?= component('components/brand', ['light' => true]) ?></a>
                <p class="ie-footer__note"><?= e(settings()->get('tagline')) ?>. Information on this website is general guidance and not a substitute for a professional eye examination.</p>
            </div>
            <div>
                <h2>Explore</h2>
                <ul>
                    <li><a href="<?= e(route('services.index')) ?>">Eye-care services</a></li>
                    <li><a href="<?= e(route('products.index')) ?>">Frames &amp; lenses</a></li>
                    <li><a href="<?= e(route('articles.index')) ?>">Eye-health resources</a></li>
                    <li><a href="<?= e(route('about')) ?>">About us</a></li>
                    <li><a href="<?= e(route('appointments.create')) ?>">Book an appointment</a></li>
                </ul>
            </div>
            <div>
                <h2>Branches</h2>
                <ul>
                    <?php foreach ($footerBranches as $b): ?>
                        <li><a href="<?= e(route('branches.show', $b->slug)) ?>"><?= e($b->name) ?></a></li>
                    <?php endforeach ?>
                    <?php if (! $footerBranches): ?><li class="ie-muted">Branch details coming soon.</li><?php endif ?>
                </ul>
            </div>
            <div>
                <h2>Get in touch</h2>
                <ul>
                    <?php if ($phone): ?><li><a href="tel:<?= e(preg_replace('/[^+\d]/', '', $phone)) ?>"><?= e($phone) ?></a></li><?php endif ?>
                    <?php if ($email): ?><li><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li><?php endif ?>
                    <li><a href="<?= e(route('contact')) ?>">Send us a message</a></li>
                    <?php /* Same tab on purpose: the browser's Back button then returns visitors to the site. */ ?>
                    <?php if ($fb = settings()->get('facebook_url')): ?><li><a href="<?= e($fb) ?>" rel="noopener">Facebook</a></li><?php endif ?>
                    <?php if ($ig = settings()->get('instagram_url')): ?><li><a href="<?= e($ig) ?>" rel="noopener">Instagram</a></li><?php endif ?>
                </ul>
            </div>
        </div>
        <div class="ie-footer__giant" aria-hidden="true">Innes Eye</div>
        <div class="ie-footer__bottom">
            <span>&copy; <?= date('Y') ?> <?= e(settings()->get('business_name')) ?>, Ghana</span>
            <span class="ie-row" style="gap:24px"><a href="<?= e(route('privacy')) ?>">Privacy notice</a><?php if (config('media.enabled')): ?><span>Stock photography: Pexels</span><?php endif ?></span>
        </div>
    </div>
</footer>
