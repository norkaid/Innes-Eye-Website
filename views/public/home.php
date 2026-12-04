<?php
/**
 * Home page. Boafo-style: sticky video hero covered by the next section, square cards, a word-by-word statement,
 * booking steps, a pinned picture with a text panel, products, a branch carousel, articles and a stats band.
 *
 * @var list<App\Models\Service> $services @var list<App\Models\Product> $products @var list<App\Models\Branch> $branches
 * @var list<App\Models\HealthArticle> $articles
 */
$this->layout('layouts/public', ['overHero' => true]);
$name = $site->get('business_name');
$video = config('media.enabled') ? config('media.hero_video') : null;
$heroPath = $site->get('hero_image_path');
$heroMedia = filled($heroPath) ? App\Models\Media::query()->where('path', $heroPath)->first() : null;
$heroUpload = $heroMedia ? $heroMedia->url() : null;
$aboutPic = picture($site->get('about_image_path'), 'Inside one of our branches', 'store', 1);
$arrow = '<svg class="ie-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$serviceIcons = ['eye', 'search', 'glasses', 'calendar', 'users', 'info'];
?>

<?php /* ---------------------------------------------------------------- hero */ ?>
<section class="ie-hero" aria-labelledby="hero-title">
    <div class="ie-hero__media"<?= $heroUpload ? '' : ' aria-hidden="true"' ?>>
        <?php if ($heroUpload): ?>
            <img src="<?= e($heroUpload) ?>" alt="<?= e($heroMedia->alt_text ?? '') ?>" fetchpriority="high">
        <?php elseif ($video): ?>
            <video id="hero-video" autoplay muted loop playsinline preload="metadata" poster="<?= e($video['poster']) ?>">
                <source src="<?= e($video['mp4_small']) ?>" type="video/mp4" media="(max-width: 760px)">
                <source src="<?= e($video['mp4']) ?>" type="video/mp4">
            </video>
        <?php else: ?>
            <img src="<?= e(asset('images/hero-illustration.svg')) ?>" alt="">
        <?php endif ?>
    </div>
    <div class="ie-container ie-hero__in">
        <h1 id="hero-title" class="ie-display">
            <span class="ie-line-in"><span style="--d:.15s">Clear sight,</span></span>
            <span class="ie-line-in"><span style="--d:.3s">cared for.</span></span>
        </h1>
        <div class="ie-hero__side ie-fade-in" style="--d:.6s">
            <p><?= e($name) ?> looks after your eyes from the first test to the frames you leave with. Request an appointment online and our team will confirm a time with you.</p>
            <div class="ie-row">
                <a href="<?= e(route('appointments.create')) ?>" class="ie-btn ie-btn--accent ie-btn--lg">Book Appointment <?= $arrow ?></a>
                <a href="<?= e(route('products.index')) ?>" class="ie-btn ie-btn--glass ie-btn--lg">Explore frames</a>
            </div>
        </div>
    </div>
    <?php if (! $heroUpload && $video): ?>
        <button type="button" class="ie-icon-btn ie-hero__pause" data-video-toggle="hero-video" style="color:#fff;border:1px solid rgba(255,255,255,.35)">
            <svg data-pause viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="5" width="4" height="14"/><rect x="14" y="5" width="4" height="14"/></svg>
            <svg data-play viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" style="display:none"><path d="M7 5l12 7-12 7z"/></svg>
        </button>
    <?php endif ?>
</section>

<div class="ie-cover">

    <?php /* ---------------------------------------------------------------- services */ ?>
    <section class="ie-section" aria-labelledby="services-heading">
        <div class="ie-container">
            <div class="ie-head" data-reveal>
                <div>
                    <p class="ie-eyebrow">Our eye-care services</p>
                    <h2 id="services-heading" class="ie-h2">Everything your eyes need,<br>under one roof.</h2>
                </div>
                <a href="<?= e(route('services.index')) ?>" class="ie-btn ie-btn--ghost">All services <?= $arrow ?></a>
            </div>
            <?php if ($services): ?>
                <div class="ie-grid ie-grid-3">
                    <?php foreach (array_slice($services, 0, 6) as $i => $service): ?>
                        <article class="ie-card ie-card--tall" data-reveal style="--d:<?= ($i % 3) * 0.08 ?>s">
                            <?= icon($serviceIcons[$i % count($serviceIcons)], 'ie-card__icon') ?>
                            <div class="ie-card__body">
                                <h3 class="ie-h3"><a href="<?= e(route('services.show', $service->slug)) ?>" class="ie-stretch" style="text-decoration:none"><?= e($service->name) ?></a></h3>
                                <?php if ($service->short_description): ?><p><?= e($service->short_description) ?></p><?php endif ?>
                            </div>
                        </article>
                    <?php endforeach ?>
                </div>
            <?php else: ?>
                <p class="ie-lead">Service information will be published once confirmed by the centre.</p>
            <?php endif ?>
        </div>
    </section>

    <?php /* ---------------------------------------------------------------- statement */ ?>
    <section class="ie-statement ie-on-dark ie-grain" aria-label="Our approach">
        <div class="ie-container">
            <p data-words>We take the time to understand how you see, explain what we find in plain words, and help you choose lenses and frames that suit the way you live.</p>
        </div>
    </section>

    <?php /* ---------------------------------------------------------------- booking steps */ ?>
    <section class="ie-section" aria-labelledby="how-heading">
        <div class="ie-container">
            <div class="ie-head" data-reveal>
                <div>
                    <p class="ie-eyebrow">Booking</p>
                    <h2 id="how-heading" class="ie-h2">Four steps to your<br>next eye test.</h2>
                </div>
                <a href="<?= e(route('appointments.create')) ?>" class="ie-btn ie-btn--accent">Start booking <?= $arrow ?></a>
            </div>
            <?php $steps = [
                ['map-pin', 'Choose a branch', 'Pick the branch that is easiest for you to reach.'],
                ['eye', 'Choose a service', 'From a full eye examination to contact lens fitting.'],
                ['calendar', 'Pick a time', 'Only genuinely free times are shown.'],
                ['check', 'We confirm', $depositsOn ? 'Pay the deposit online; we confirm by SMS or email.' : 'Our team confirms by SMS or email.'],
            ] ?>
            <ol class="ie-steps" style="list-style:none;margin:0;padding:0">
                <?php foreach ($steps as $i => [$ic, $t, $d]): ?>
                    <li class="ie-step" data-reveal style="--d:<?= $i * 0.08 ?>s">
                        <span class="ie-step__n">0<?= $i + 1 ?></span>
                        <span class="ie-step__visual"><?= icon($ic, '') ?></span>
                        <div><h3 class="ie-h4"><?= e($t) ?></h3><p><?= e($d) ?></p></div>
                    </li>
                <?php endforeach ?>
            </ol>
        </div>
    </section>

    <?php /* ---------------------------------------------------------------- pinned picture + about */ ?>
    <section class="ie-pin" aria-labelledby="about-heading">
        <div class="ie-pin__img"><?= img_tag($aboutPic, '', '100vw') ?></div>
        <div class="ie-container" style="position:relative">
            <div class="ie-pin__panel" data-reveal>
                <p class="ie-eyebrow ie-eyebrow--light" style="margin-bottom:22px">About <?= e($name) ?></p>
                <h2 id="about-heading" class="ie-h3">Good eyesight changes how you learn, work and move through the day.</h2>
                <p class="ie-h3" style="color:#fff">We are here to protect it.</p>
                <p style="margin-top:22px"><?= e($site->get('about_intro') ?: 'Our optometrists and opticians combine careful examinations with honest advice, and a choice of frames and lenses to match.') ?></p>
                <a href="<?= e(route('about')) ?>" class="ie-link" style="margin-top:26px"><span>Learn more about us</span> <?= $arrow ?></a>
                <?php if ($branchCount || ($site->int('slot_duration_minutes') > 0)): ?>
                    <div class="ie-pin__facts">
                        <div><?= (int) $branchCount ?><small><?= $branchCount === 1 ? 'Branch' : 'Branches' ?></small></div>
                        <div><?= $site->int('slot_duration_minutes') ?> min<small>Appointments</small></div>
                    </div>
                <?php endif ?>
            </div>
        </div>
    </section>

    <?php /* ---------------------------------------------------------------- frames */ ?>
    <section class="ie-section" aria-labelledby="products-heading">
        <div class="ie-container">
            <div class="ie-head" data-reveal>
                <div>
                    <p class="ie-eyebrow">Frames &amp; lenses</p>
                    <h2 id="products-heading" class="ie-h2">Frames, sunglasses &amp; lenses</h2>
                </div>
                <a href="<?= e(route('products.index')) ?>" class="ie-btn ie-btn--ghost">Shop all frames <?= $arrow ?></a>
            </div>
            <?php if ($products): ?>
                <div class="ie-pgrid" style="grid-template-columns:repeat(auto-fill,minmax(250px,1fr))">
                    <?php foreach ($products as $i => $product): ?>
                        <div data-reveal style="--d:<?= $i * 0.08 ?>s"><?= component('components/product-card', ['product' => $product]) ?></div>
                    <?php endforeach ?>
                </div>
            <?php else: ?>
                <p class="ie-lead">Our catalogue is coming soon.</p>
            <?php endif ?>
        </div>
    </section>

    <?php /* ---------------------------------------------------------------- branches carousel */ ?>
    <section class="ie-section ie-bg-chalk" aria-labelledby="branches-heading">
        <div class="ie-container">
            <?php if ($branches): ?>
                <div class="ie-carousel" data-carousel>
                    <div class="ie-carousel__ctrl" data-reveal>
                        <div>
                            <p class="ie-eyebrow">Branches</p>
                            <h2 id="branches-heading" class="ie-h2" style="margin-top:18px">Find a branch<br>near you.</h2>
                            <a href="<?= e(route('branches.index')) ?>" class="ie-link" style="margin-top:24px"><span>All branches</span> <?= $arrow ?></a>
                        </div>
                        <div>
                            <div class="ie-dots" data-dots></div>
                            <div class="ie-arrows" style="margin-top:20px">
                                <button type="button" data-prev aria-label="Previous branch"><?= icon('chevron-left', '') ?></button>
                                <button type="button" data-next aria-label="Next branch"><?= icon('chevron-right', '') ?></button>
                            </div>
                        </div>
                    </div>
                    <div class="ie-carousel__track" data-track tabindex="0" aria-label="Branches">
                        <?php foreach ($branches as $b): $pic = picture($b->image_path, $b->name, 'store', $b->id); ?>
                            <a href="<?= e(route('branches.show', $b->slug)) ?>" class="ie-photo">
                                <?= img_tag($pic, '', '(min-width: 860px) 40vw, 84vw') ?>
                                <span class="ie-photo__cap"><span class="ie-h3" style="display:block"><?= e($b->name) ?></span><p><?= e(trim(($b->city ?? '').($b->region ? ', '.$b->region : ''), ', ')) ?: 'Opening hours, directions and services' ?></p></span>
                            </a>
                        <?php endforeach ?>
                    </div>
                </div>
            <?php else: ?>
                <h2 id="branches-heading" class="ie-h2">Branches</h2>
                <p class="ie-lead" style="margin-top:16px">Branch details coming soon.</p>
            <?php endif ?>
        </div>
    </section>

    <?php /* ---------------------------------------------------------------- articles */ ?>
    <?php if ($articles): ?>
        <section class="ie-section" aria-labelledby="articles-heading">
            <div class="ie-container">
                <div class="ie-head" data-reveal>
                    <div>
                        <p class="ie-eyebrow">Eye health</p>
                        <h2 id="articles-heading" class="ie-h2">Helpful eye-health advice</h2>
                    </div>
                    <a href="<?= e(route('articles.index')) ?>" class="ie-btn ie-btn--ghost">All articles <?= $arrow ?></a>
                </div>
                <div class="ie-grid ie-grid-3" style="gap:40px 20px">
                    <?php foreach ($articles as $i => $article): $pic = picture($article->featured_image_path, $article->title, 'exam', $article->id + 2); ?>
                        <a href="<?= e(route('articles.show', $article->slug)) ?>" class="ie-tile" data-reveal style="--d:<?= $i * 0.08 ?>s">
                            <div class="ie-tile__img">
                                <span class="ie-tile__tags"><span class="ie-tag"><?= e($article->category?->name ?? 'Article') ?></span><span class="ie-tag ie-tag--dark"><?= $article->readingMinutes() ?> min</span></span>
                                <?= img_tag($pic, '', '(min-width: 1024px) 33vw, 100vw') ?>
                            </div>
                            <h3 class="ie-h3 ie-tile__title"><?= e($article->title) ?></h3>
                            <?php if ($article->excerpt): ?><p class="ie-tile__text"><?= e(App\Core\Str::limit($article->excerpt, 140)) ?></p><?php endif ?>
                        </a>
                    <?php endforeach ?>
                </div>
            </div>
        </section>
    <?php endif ?>

    <?php /* ---------------------------------------------------------------- stats + CTA */ ?>
    <section class="ie-section ie-mesh ie-grain" aria-labelledby="cta-heading">
        <div class="ie-container">
            <div class="ie-head" style="margin-bottom:0">
                <div>
                    <h2 id="cta-heading" class="ie-h1">Ready when you are.</h2>
                    <p class="ie-lead" style="color:rgba(255,255,255,.85);margin-top:20px;max-width:560px">Request an appointment in a few minutes. We review every request and confirm the time with you.</p>
                </div>
                <div class="ie-row">
                    <a href="<?= e(route('appointments.create')) ?>" class="ie-btn ie-btn--light ie-btn--lg">Book Appointment <?= $arrow ?></a>
                    <a href="<?= e(route('contact')) ?>" class="ie-btn ie-btn--glass ie-btn--lg">Contact us</a>
                </div>
            </div>
            <div class="ie-stats">
                <div class="ie-stat" data-reveal><strong><?= $site->int('slot_duration_minutes') ?> min</strong><span>for a standard appointment slot</span></div>
                <div class="ie-stat" data-reveal style="--d:.1s"><strong><?= (int) $branchCount ?></strong><span><?= $branchCount === 1 ? 'branch' : 'branches' ?> you can book online</span></div>
                <?php if ($depositsOn && $charges['deposit'] > 0): ?>
                    <div class="ie-stat" data-reveal style="--d:.2s"><strong><?= e(App\Services\ShopService::money($charges['deposit'])) ?></strong><span>deposit to secure a standard consultation; the rest is paid at the clinic</span></div>
                <?php else: ?>
                    <div class="ie-stat" data-reveal style="--d:.2s"><strong><?= $site->int('booking_window_days') ?> days</strong><span>ahead you can request an appointment</span></div>
                <?php endif ?>
            </div>
        </div>
    </section>
</div>
