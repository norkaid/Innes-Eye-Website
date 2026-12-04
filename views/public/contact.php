<?php
/**
 * Contact: details and branches on the left, the enquiry form in a panel on the right.
 *
 * @var list<App\Models\Branch> $branches @var ?App\Models\Product $product @var ?App\Models\User $user
 */
$this->layout('layouts/public', ['title' => 'Contact us', 'description' => 'Contact '.$site->get('business_name').' – branch phone numbers, email and an online enquiry form.']);
$sent = session()->getFlash('enquiry_sent');
$tel = fn ($n) => preg_replace('/[^+\d]/', '', (string) $n);
$arrow = '<svg class="ie-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
?>
<?= component('components/page-header', [
    'title' => 'Contact us',
    'eyebrow' => 'Get in touch',
    'intro' => $site->get('response_time_note') ?: 'Send us a message and a member of our team will respond as soon as possible.',
    'breadcrumbs' => ['Contact' => null],
]) ?>

<section style="padding-bottom:clamp(72px,10vw,140px)">
    <div class="ie-container ie-split">
        <div data-reveal>
            <?php if ($site->get('contact_phone') || $site->get('contact_email')): ?>
                <h2 class="ie-h3">General enquiries</h2>
                <table class="ie-rows" style="margin-top:20px">
                    <tbody>
                        <?php if ($site->get('contact_phone')): ?><tr><th scope="row">Phone</th><td><a href="tel:<?= e($tel($site->get('contact_phone'))) ?>"><?= e($site->get('contact_phone')) ?></a></td></tr><?php endif ?>
                        <?php if ($site->get('contact_email')): ?><tr><th scope="row">Email</th><td><a href="mailto:<?= e($site->get('contact_email')) ?>"><?= e($site->get('contact_email')) ?></a></td></tr><?php endif ?>
                    </tbody>
                </table>
            <?php endif ?>

            <?php if ($branches): ?>
                <h2 class="ie-h3" style="margin-top:56px">Branches</h2>
                <div style="margin-top:8px">
                    <?php foreach ($branches as $b): ?>
                        <div style="padding:22px 0;border-bottom:1px solid var(--ie-line)">
                            <h3 class="ie-h4"><a href="<?= e(route('branches.show', $b->slug)) ?>" class="ie-link"><span><?= e($b->name) ?></span> <?= $arrow ?></a></h3>
                            <div class="ie-small ie-muted" style="margin-top:6px">
                                <?php if ($b->address): ?><p><?= e($b->address) ?></p><?php endif ?>
                                <?php if ($b->phone || $b->email): ?>
                                    <p style="margin-top:4px">
                                        <?php if ($b->phone): ?><a href="tel:<?= e($tel($b->phone)) ?>"><?= e($b->phone) ?></a><?php endif ?>
                                        <?php if ($b->phone && $b->email): ?> · <?php endif ?>
                                        <?php if ($b->email): ?><a href="mailto:<?= e($b->email) ?>"><?= e($b->email) ?></a><?php endif ?>
                                    </p>
                                <?php endif ?>
                            </div>
                        </div>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>

        <div data-reveal style="--d:.1s">
            <?php if ($sent): ?>
                <div class="ie-panel" role="status">
                    <p class="ie-eyebrow">Thank you</p>
                    <h2 class="ie-h3" style="margin-top:18px">Message sent</h2>
                    <p class="ie-muted" style="margin-top:12px">Thank you – your enquiry has been received and our team will respond.<?= session()->getFlash('enquiry_acknowledged') ? ' A confirmation has been sent to your email address.' : '' ?></p>
                    <a href="<?= e(route('contact')) ?>" class="ie-btn ie-btn--ghost" style="margin-top:28px">Send another message</a>
                </div>
            <?php else: ?>
                <form method="POST" action="<?= e(route('contact.store')) ?>" novalidate class="ie-panel ie-form" style="position:relative">
                    <?= csrf_field() ?>
                    <?= component('components/form/honeypot') ?>
                    <h2 class="ie-h3">Send an enquiry</h2>
                    <?= component('components/flash') ?>
                    <?php if ($product): ?>
                        <input type="hidden" name="product" value="<?= e($product->slug) ?>">
                        <p class="ie-note ie-note--accent">You are asking about <strong><?= e($product->name) ?></strong>.</p>
                    <?php endif ?>
                    <div class="ie-form-2">
                        <?= component('components/form/input', ['name' => 'name', 'label' => 'Your name', 'required' => true, 'attrs' => 'autocomplete="name"', 'value' => $user?->name]) ?>
                        <?= component('components/form/input', ['name' => 'email', 'type' => 'email', 'label' => 'Email address', 'required' => true, 'attrs' => 'autocomplete="email"', 'value' => $user?->email]) ?>
                    </div>
                    <div class="ie-form-2">
                        <?= component('components/form/input', ['name' => 'phone', 'type' => 'tel', 'label' => 'Phone number', 'attrs' => 'autocomplete="tel"', 'value' => $user?->phone]) ?>
                        <?= component('components/form/input', ['name' => 'subject', 'label' => 'Subject', 'required' => true, 'value' => $product ? 'Product enquiry: '.$product->name : null]) ?>
                    </div>
                    <?= component('components/form/textarea', ['name' => 'message', 'label' => 'Message', 'required' => true, 'rows' => 6, 'attrs' => 'maxlength="3000"', 'hint' => 'Please do not include detailed medical information.']) ?>
                    <div>
                        <?= component('components/form/checkbox', ['name' => 'privacy_consent', 'label' => 'I agree to the centre using these details to respond to my enquiry.']) ?>
                        <p class="ie-small ie-muted" style="padding-left:28px;margin-top:4px">Read our <a href="<?= e(route('privacy')) ?>" class="ie-underline">privacy notice</a>.</p>
                    </div>
                    <div><button type="submit" class="ie-btn ie-btn--accent ie-btn--lg">Send message <?= $arrow ?></button></div>
                </form>
            <?php endif ?>
        </div>
    </div>
</section>
