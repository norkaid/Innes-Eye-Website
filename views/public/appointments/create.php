<?php
/**
 * Appointment request, one decision per screen (Bailey Nelson style): branch → service → date & time → details.
 * Posts the same fields as before to appointments.store. Needs JavaScript for the steps and live times.
 *
 * @var list<App\Models\Branch> $branches @var list<App\Models\Service> $services
 */
$this->layout('layouts/focus', ['title' => 'Book an appointment', 'description' => 'Request an eye-care appointment online at '.$site->get('business_name').'. Our team will contact you to confirm.']);
$js = fn ($v) => e(json_encode($v, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$router = App\Core\App::router();
$contactUrl = $router->has('contact') ? route('contact') : null;

$branchData = [];
foreach ($branches as $b) {
    $closed = [];
    foreach (App\Models\Branch::DAYS as $day => $_) {
        $h = $b->hoursFor($day);
        if (! $h || ! $h->isOpen()) {
            $closed[] = $day;
        }
    }
    $pic = picture($b->image_path, $b->name, 'store', $b->id);
    $branchData[] = [
        'id' => $b->id,
        'name' => $b->name,
        'place' => trim(implode(', ', array_filter([$b->address, $b->city])), ', '),
        'image' => $pic['url'],
        'serviceIds' => $branchServices[$b->id] ?? [],
        'closed' => $closed,
    ];
}
$serviceData = [];
foreach ($services as $s) {
    $serviceData[] = ['id' => $s->id, 'name' => $s->name, 'desc' => $s->short_description, 'charges' => $charges[$s->id] ?? $charges['default']];
}

// After a failed submission, reopen the first step that has a problem.
$step = 1;
if (has_old_input()) {
    $step = 4;
    foreach (['branch_id' => 1, 'service_id' => 2, 'requested_date' => 3, 'requested_time' => 3] as $field => $n) {
        if (error($field)) {
            $step = min($step, $n);
        }
    }
} elseif ($preBranch && $preService) {
    $step = 3;
} elseif ($preBranch) {
    $step = 2;
}
$config = [
    'endpoint' => route('appointments.availability'),
    'branches' => $branchData,
    'services' => $serviceData,
    'branch' => (string) old('branch_id', $preBranch?->id),
    'service' => (string) old('service_id', $preService?->id),
    'date' => old('requested_date'),
    'time' => old('requested_time'),
    'minDate' => $minDate,
    'maxDate' => $maxDate,
    'step' => $step,
];
$chev = '<svg class="ie-choice__chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>';
$backIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>';
$fieldErrors = errors();
?>
<?php $this->start('top') ?>
<header class="ie-focus-head" id="booking-top">
    <div class="ie-container ie-focus-head__in">
        <span class="ie-num">Book an appointment</span>
        <a href="<?= e(route('home')) ?>" class="ie-header__logo" aria-label="<?= e($site->get('business_name')) ?> – home"><?= component('components/brand') ?></a>
        <a href="<?= e(route('home')) ?>" class="ie-icon-btn" style="color:var(--ie-ink)"><?= icon('x', 'h-5 w-5') ?><span class="ie-small">Exit</span><span class="ie-sr"> booking and return to the home page</span></a>
    </div>
</header>
<?php $this->stop() ?>

<noscript><div class="ie-container" style="padding-top:40px"><div class="ie-note">Online booking needs JavaScript to show available times.<?php if ($contactUrl): ?> Please <a href="<?= e($contactUrl) ?>">contact us</a> to book instead.<?php endif ?></div></div></noscript>
<div x-data="bookingSteps(<?= $js($config) ?>)" x-cloak>
    <div class="ie-progress" aria-hidden="true"><span :style="'width:' + progress"></span></div>

    <form method="POST" action="<?= e(route('appointments.store')) ?>" novalidate class="ie-container ie-book" data-once data-once-label="<?= $depositsOn ? 'Opening payment page…' : 'Sending your request…' ?>">
        <?= csrf_field() ?>
        <?= component('components/form/honeypot') ?>
        <input type="hidden" name="branch_id" :value="branch" value="<?= e($config['branch']) ?>">
        <input type="hidden" name="service_id" :value="service" value="<?= e($config['service']) ?>">
        <input type="hidden" name="requested_date" :value="date" value="<?= e((string) $config['date']) ?>">
        <input type="hidden" name="requested_time" :value="time" value="<?= e((string) $config['time']) ?>">

        <div>
            <h1 class="ie-sr">Request an appointment</h1>
            <p class="ie-num" aria-live="polite"><span x-text="'Step ' + step + ' of 4'">Step 1 of 4</span></p>

            <?php if ($branches === [] || $services === []): ?>
                <div class="ie-note" style="margin-top:20px">
                    <strong>Online booking is not available yet.</strong>
                    <?= $contactUrl ? 'Please <a href="'.e($contactUrl).'">contact us</a> to arrange an appointment.' : 'Please contact us to arrange an appointment.' ?>
                </div>
            <?php else: ?>

            <?php /* ------------------------------------------------ 1. branch */ ?>
            <section x-show="step === 1" class="ie-book__step" aria-labelledby="s1">
                <h2 id="s1" class="ie-book__title" tabindex="-1" data-step-title="1" style="margin-top:12px;outline:none">Where would you like to be seen?</h2>
                <p class="ie-book__hint">Choose a branch. You will only see times that branch can offer.</p>
                <?php if ($e = error('branch_id')): ?><p class="form-error" role="alert"><?= e($e) ?></p><?php endif ?>
                <div class="ie-choices">
                    <?php foreach ($branchData as $b): ?>
                        <button type="button" class="ie-choice" @click="chooseBranch(<?= (int) $b['id'] ?>)" :aria-pressed="(branch === '<?= (int) $b['id'] ?>').toString()">
                            <img src="<?= e($b['image']) ?>" alt="" class="ie-choice__img" loading="lazy">
                            <span><h3><?= e($b['name']) ?></h3><?php if ($b['place']): ?><p><?= e($b['place']) ?></p><?php endif ?></span>
                            <?= $chev ?>
                        </button>
                    <?php endforeach ?>
                </div>
            </section>

            <?php /* ------------------------------------------------ 2. service */ ?>
            <section x-show="step === 2" class="ie-book__step" aria-labelledby="s2">
                <button type="button" class="ie-book__back" @click="back()"><?= $backIcon ?> Back</button>
                <h2 id="s2" class="ie-book__title" tabindex="-1" data-step-title="2" style="outline:none">What would you like to book?</h2>
                <p class="ie-book__hint">At <strong x-text="branchObj ? branchObj.name : ''"></strong>.</p>
                <?php if ($e = error('service_id')): ?><p class="form-error" role="alert"><?= e($e) ?></p><?php endif ?>
                <div class="ie-choices">
                    <?php foreach ($serviceData as $s): ?>
                        <button type="button" class="ie-choice ie-choice--text" x-show="offered(<?= (int) $s['id'] ?>)" @click="chooseService(<?= (int) $s['id'] ?>)" :aria-pressed="(service === '<?= (int) $s['id'] ?>').toString()">
                            <span>
                                <h3><?= e($s['name']) ?></h3>
                                <?php if ($s['desc']): ?><p><?= e($s['desc']) ?></p><?php endif ?>
                                <?php if ($depositsOn): ?><p style="margin-top:6px">Fee <?= e($s['charges']['fee']) ?> · <?= e($s['charges']['deposit']) ?> deposit online</p><?php endif ?>
                            </span>
                            <?= $chev ?>
                        </button>
                    <?php endforeach ?>
                </div>
            </section>

            <?php /* ------------------------------------------------ 3. date & time */ ?>
            <section x-show="step === 3" class="ie-book__step" aria-labelledby="s3">
                <button type="button" class="ie-book__back" @click="back()"><?= $backIcon ?> Back</button>
                <h2 id="s3" class="ie-book__title" tabindex="-1" data-step-title="3" style="outline:none">Choose a day and time</h2>
                <p class="ie-book__hint">Requests can be made up to <?= (int) $windowDays ?> days ahead. Only free times are shown.</p>
                <?php foreach (['requested_date', 'requested_time'] as $f): ?><?php if ($e = error($f)): ?><p class="form-error" role="alert"><?= e($e) ?></p><?php endif ?><?php endforeach ?>

                <div class="ie-week">
                    <div class="ie-week__head">
                        <strong x-text="monthLabel"></strong>
                        <div class="ie-week__nav">
                            <button type="button" @click="shiftWeek(-1)" :disabled="!canPrev">Previous</button>
                            <button type="button" @click="shiftWeek(1)" :disabled="!canNext">Next</button>
                        </div>
                    </div>
                    <div class="ie-week__days" role="group" aria-label="Days">
                        <template x-for="d in days" :key="d.iso">
                            <button type="button" class="ie-day" :disabled="d.disabled" @click="chooseDate(d.iso)" :aria-pressed="(date === d.iso).toString()" :aria-label="d.label + ' ' + d.num">
                                <small x-text="d.label"></small><span x-text="d.num"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <p class="ie-book__hint" x-show="!date" style="margin-top:24px">Choose a day to see available times.</p>
                <p class="ie-book__hint" x-show="loading" role="status" style="margin-top:24px">Loading available times…</p>
                <p class="ie-book__hint" x-show="!loading && message" x-text="message" role="status" style="margin-top:24px"></p>
                <div x-show="!loading && slots.length" role="radiogroup" aria-label="Available times">
                    <template x-for="g in groups" :key="g.label">
                        <div class="ie-slots__group">
                            <h3 x-text="g.label"></h3>
                            <div class="ie-slots">
                                <template x-for="t in g.items" :key="t">
                                    <button type="button" class="ie-slot" role="radio" :aria-checked="(time === t).toString()" @click="chooseTime(t)" x-text="label12(t)"></button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
                <?php if ($contactUrl): ?><p class="ie-small ie-muted" style="margin-top:28px">Don't see a time that suits you? <a href="<?= e($contactUrl) ?>" class="ie-underline">Contact us</a> or try another branch.</p><?php endif ?>
            </section>

            <?php /* ------------------------------------------------ 4. details */ ?>
            <section x-show="step === 4" class="ie-book__step" aria-labelledby="s4">
                <button type="button" class="ie-book__back" @click="back()"><?= $backIcon ?> Back</button>
                <h2 id="s4" class="ie-book__title" tabindex="-1" data-step-title="4" style="outline:none">Your details</h2>
                <p class="ie-book__hint">We use these only to handle your request.</p>
                <?php if (array_intersect_key($fieldErrors, ['form' => 1]) || session()->getFlash('error')): ?>
                    <div style="margin-top:20px"><?= component('components/flash') ?></div>
                <?php endif ?>

                <div class="ie-form" style="margin-top:28px">
                    <?= component('components/form/input', ['name' => 'customer_name', 'label' => 'Full name', 'required' => true, 'attrs' => 'autocomplete="name"', 'value' => $user?->name]) ?>
                    <div class="ie-form-2">
                        <?= component('components/form/input', ['name' => 'customer_email', 'type' => 'email', 'label' => 'Email address', 'required' => true, 'attrs' => 'autocomplete="email"', 'value' => $user?->email]) ?>
                        <?= component('components/form/input', ['name' => 'customer_phone', 'type' => 'tel', 'label' => 'Mobile number', 'required' => true, 'attrs' => 'autocomplete="tel"', 'value' => $user?->phone, 'hint' => 'We may call to confirm your appointment.']) ?>
                    </div>
                    <?= component('components/form/textarea', ['name' => 'customer_note', 'label' => 'Anything we should know?', 'rows' => 3, 'attrs' => 'maxlength="500"',
                        'hint' => 'Maximum 500 characters. Please do not include medical details such as diagnoses, medication or medical history – your optometrist will discuss these with you in person.']) ?>

                    <fieldset style="border:0;padding:0;margin:0" class="ie-stack">
                        <legend class="form-label">How should we contact you?</legend>
                        <?= component('components/form/checkbox', ['name' => 'notify_email', 'label' => 'Email', 'checked' => $user ? (bool) $user->notify_email : true]) ?>
                        <?= component('components/form/checkbox', ['name' => 'notify_sms', 'label' => 'SMS (text message) to my mobile number', 'checked' => $user ? (bool) $user->notify_sms : true]) ?>
                    </fieldset>

                    <?php if ($depositsOn): ?>
                        <div class="ie-note ie-note--accent">
                            <strong>Deposit.</strong>
                            Consultation fee <strong x-text="serviceObj ? serviceObj.charges.fee : '<?= e($charges['default']['fee']) ?>'"><?= e($charges['default']['fee']) ?></strong>.
                            To book, pay a <?= e($charges['default']['percent']) ?>% deposit of <strong x-text="serviceObj ? serviceObj.charges.deposit : '<?= e($charges['default']['deposit']) ?>'"><?= e($charges['default']['deposit']) ?></strong> now by card or mobile money (Paystack).
                            The balance of <span x-text="serviceObj ? serviceObj.charges.balance : '<?= e($charges['default']['balance']) ?>'"><?= e($charges['default']['balance']) ?></span> is paid at the clinic. If we cannot offer you an appointment, the deposit is refunded.
                        </div>
                    <?php endif ?>

                    <div>
                        <?= component('components/form/checkbox', ['name' => 'privacy_consent', 'label' => 'I agree to the centre using these details to handle my request.']) ?>
                        <?php if ($router->has('privacy')): ?><p class="ie-small ie-muted" style="padding-left:28px;margin-top:4px">Read our <a href="<?= e(route('privacy')) ?>" class="ie-underline">privacy notice</a>.</p><?php endif ?>
                    </div>

                    <button type="submit" class="ie-btn ie-btn--accent ie-btn--lg ie-btn--block"><?= $depositsOn ? 'Continue to pay deposit' : 'Send appointment request' ?></button>
                    <p class="ie-small ie-muted">Sending this form does <strong>not</strong> confirm an appointment. Our team reviews every request and confirms the time with you<?= $smsAvailable ? ' by SMS and/or email' : ' by email' ?>.</p>
                </div>
            </section>
            <?php endif ?>

        </div>

        <?php /* ------------------------------------------------ summary */ ?>
        <aside class="ie-summary" aria-label="Your booking so far">
            <h2>Your appointment</h2>
            <dl>
                <dt>Branch</dt>
                <dd><span x-text="branchObj ? branchObj.name : 'Not chosen yet'"></span> <button type="button" class="ie-underline" x-show="branchObj && step > 1" @click="go(1)">Change</button></dd>
                <dt>Service</dt>
                <dd><span x-text="serviceObj ? serviceObj.name : 'Not chosen yet'"></span> <button type="button" class="ie-underline" x-show="serviceObj && step > 2" @click="go(2)">Change</button></dd>
                <dt>Date &amp; time</dt>
                <dd><span x-text="date && time ? dateLabel + ', ' + label12(time) : 'Not chosen yet'"></span> <button type="button" class="ie-underline" x-show="time && step > 3" @click="go(3)">Change</button></dd>
            </dl>
            <div class="ie-note" style="margin-top:8px">Urgent eye problem? Online requests are not monitored around the clock. For sudden vision loss, eye injury or severe pain, seek urgent medical care.</div>
            <?php if (config('innes.features.customer_accounts') && ! auth_user()): ?>
                <p class="ie-small ie-muted" style="margin-top:16px"><a href="<?= e(route('login')) ?>" class="ie-underline">Sign in</a> or <a href="<?= e(route('register')) ?>" class="ie-underline">create an account</a> to track your requests (optional).</p>
            <?php endif ?>
        </aside>
    </form>
</div>
