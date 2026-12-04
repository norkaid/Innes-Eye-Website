<?php
/**
 * About page: plain heading, our story, a word-by-word statement, mission/vision/values, team portraits and a pinned picture.
 *
 * @var list<App\Models\TeamMember> $team
 */
$businessName = $site->get('business_name');
$this->layout('layouts/public', ['title' => 'About us', 'description' => 'Learn about '.$businessName.', an eye-care and optical services provider in Ghana.']);
$aboutPath = $site->get('about_image_path');
$aboutImage = filled($aboutPath) ? App\Models\Media::query()->where('path', $aboutPath)->first() : null;
$aboutPic = $aboutImage
    ? ['url' => $aboutImage->url(), 'alt' => (string) ($aboutImage->alt_text ?? ''), 'srcset' => null, 'stock' => false]
    : picture(null, 'Inside one of our branches', 'store', 1);
$arrow = '<svg class="ie-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$statement = $site->get('mission') ?: 'We take the time to understand how you see, explain what we find in plain words, and help you choose lenses and frames that suit the way you live.';
?>
<?= component('components/page-header', [
    'title' => 'About '.$businessName,
    'eyebrow' => 'About us',
    'intro' => $site->get('tagline') ? $site->get('tagline').'.' : null,
    'breadcrumbs' => ['About' => null],
]) ?>

<?php /* ---------------------------------------------------------------- story */ ?>
<section class="ie-section--tight" style="padding-top:0" aria-labelledby="story-heading">
    <div class="ie-container ie-split">
        <div data-reveal>
            <p class="ie-eyebrow">Our story</p>
            <h2 id="story-heading" class="ie-h2" style="margin-top:18px">Eye care that takes<br>the time to explain.</h2>
        </div>
        <div data-reveal style="--d:.1s">
            <?php if ($site->get('about_intro')): ?>
                <div class="ie-prose"><p><?= nl2br(e($site->get('about_intro'))) ?></p></div>
            <?php else: ?>
                <div class="ie-note" role="note">
                    <strong style="display:block;color:var(--ie-ink);font-weight:600">Content requires business confirmation</strong>
                    The centre's verified background (history, establishment date, branches and team) will appear here once supplied and approved.
                    Staff can add it in <em>Admin → Settings → About page</em>.
                </div>
            <?php endif ?>
        </div>
    </div>
</section>

<?php /* ---------------------------------------------------------------- statement */ ?>
<section class="ie-statement ie-on-dark ie-grain" aria-label="What we stand for">
    <div class="ie-container">
        <p data-words><?= e($statement) ?></p>
    </div>
</section>

<?php /* ---------------------------------------------------------------- mission, vision, values */ ?>
<section class="ie-section" aria-labelledby="values-heading">
    <div class="ie-container">
        <div class="ie-head" data-reveal>
            <div>
                <p class="ie-eyebrow">What guides us</p>
                <h2 id="values-heading" class="ie-h2" style="margin-top:18px">Mission, vision &amp; values</h2>
            </div>
        </div>
        <div class="ie-grid ie-grid-3" style="gap:40px 20px">
            <?php $i = 0; foreach (['mission' => 'Mission', 'vision' => 'Vision', 'values' => 'Values'] as $key => $label): ?>
                <article class="ie-card ie-card--line" data-reveal style="--d:<?= ($i++) * 0.08 ?>s">
                    <span class="ie-num">0<?= $i ?></span>
                    <h3 class="ie-h3" style="margin-top:28px">Our <?= e(strtolower($label)) ?></h3>
                    <?php if ($site->get($key)): ?>
                        <p class="ie-muted" style="margin-top:12px"><?= nl2br(e($site->get($key))) ?></p>
                    <?php else: ?>
                        <p class="ie-muted" style="margin-top:12px;font-style:italic">To be confirmed by the centre.</p>
                    <?php endif ?>
                </article>
            <?php endforeach ?>
        </div>
    </div>
</section>

<?php /* ---------------------------------------------------------------- team */ ?>
<section class="ie-section ie-bg-chalk" aria-labelledby="team-heading">
    <div class="ie-container">
        <div class="ie-head" data-reveal>
            <div>
                <p class="ie-eyebrow">People</p>
                <h2 id="team-heading" class="ie-h2" style="margin-top:18px">Our team</h2>
            </div>
        </div>
        <?php if ($team): ?>
            <div class="ie-grid ie-grid-4" style="gap:48px 20px">
                <?php foreach ($team as $i => $member): ?>
                    <?= component('components/practitioner-card', ['name' => $member->name, 'role' => $member->job_title, 'qualifications' => $member->qualifications, 'bio' => $member->bio, 'image' => App\Services\ImageUploader::url($member->image_path), 'delay' => ($i % 4) * 0.08]) ?>
                <?php endforeach ?>
            </div>
        <?php else: ?>
            <p class="ie-lead" style="max-width:640px">Practitioner and team profiles will be published here only with each person's approval and verified qualifications.</p>
        <?php endif ?>
    </div>
</section>

<?php /* ---------------------------------------------------------------- pinned picture */ ?>
<section class="ie-pin" aria-labelledby="visit-heading">
    <div class="ie-pin__img"><?= img_tag($aboutPic, '', '100vw') ?></div>
    <div class="ie-container" style="position:relative">
        <div class="ie-pin__panel" data-reveal>
            <p class="ie-eyebrow ie-eyebrow--light" style="margin-bottom:22px">Visit us</p>
            <h2 id="visit-heading" class="ie-h3">Find opening hours, directions and services for each branch.</h2>
            <p style="margin-top:18px">Walk in, call ahead or request an appointment online; our team will confirm a time with you.</p>
            <div class="ie-row" style="margin-top:28px">
                <a href="<?= e(route('branches.index')) ?>" class="ie-btn ie-btn--light">Find a branch <?= $arrow ?></a>
                <a href="<?= e(route('appointments.create')) ?>" class="ie-btn ie-btn--glass">Book Appointment</a>
            </div>
        </div>
    </div>
</section>
