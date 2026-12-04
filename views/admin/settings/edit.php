<?php $this->layout('layouts/admin', ['title' => 'Settings']) ?>
<?php
$bool = fn ($key) => filter_var($values[$key] ?? false, FILTER_VALIDATE_BOOL);
$user = auth_user();
?>
<div class="space-y-8">
    <?php if (can('settings.general')): ?>
        <form method="POST" action="<?= e(route('admin.settings.update')) ?>" class="card space-y-5 p-6" novalidate>
            <?= csrf_field() ?><?= method_field('PUT') ?>
            <input type="hidden" name="section" value="general">
            <h2 class="text-lg font-semibold">Business details &amp; About page</h2>
            <p class="text-sm">Shown publicly. Enter only verified, business-approved information.</p>
            <div class="grid gap-5 sm:grid-cols-2">
                <?= component('components/form/input', ['name' => 'business_name', 'label' => 'Public business name', 'required' => true, 'value' => $values['business_name'] ?? null]) ?>
                <?= component('components/form/input', ['name' => 'tagline', 'label' => 'Tagline', 'value' => $values['tagline'] ?? null]) ?>
                <?= component('components/form/input', ['name' => 'contact_phone', 'type' => 'tel', 'label' => 'General phone', 'value' => $values['contact_phone'] ?? null]) ?>
                <?= component('components/form/input', ['name' => 'contact_email', 'type' => 'email', 'label' => 'General email', 'value' => $values['contact_email'] ?? null]) ?>
                <?= component('components/form/input', ['name' => 'facebook_url', 'type' => 'url', 'label' => 'Facebook page URL', 'value' => $values['facebook_url'] ?? null]) ?>
                <?= component('components/form/input', ['name' => 'instagram_url', 'type' => 'url', 'label' => 'Instagram URL', 'value' => $values['instagram_url'] ?? null]) ?>
                <?= component('components/form/input', ['name' => 'whatsapp', 'label' => 'WhatsApp number', 'value' => $values['whatsapp'] ?? null]) ?>
                <?= component('components/form/input', ['name' => 'response_time_note', 'label' => 'Response-time note (contact page)', 'value' => $values['response_time_note'] ?? null]) ?>
            </div>
            <?= component('components/form/textarea', ['name' => 'about_intro', 'label' => 'Company background (About page & home intro)', 'rows' => 5, 'value' => $values['about_intro'] ?? null]) ?>
            <div class="grid gap-5 md:grid-cols-3">
                <?= component('components/form/textarea', ['name' => 'mission', 'label' => 'Mission', 'rows' => 3, 'value' => $values['mission'] ?? null]) ?>
                <?= component('components/form/textarea', ['name' => 'vision', 'label' => 'Vision', 'rows' => 3, 'value' => $values['vision'] ?? null]) ?>
                <?= component('components/form/textarea', ['name' => 'values', 'label' => 'Values', 'rows' => 3, 'value' => $values['values'] ?? null]) ?>
            </div>
            <button class="btn-primary" type="submit">Save business details</button>
        </form>

        <?php $logos = App\Models\Media::query()->where('folder', 'logo')->latest()->orderByDesc('id')->limit(30)->get(); ?>
        <form method="POST" action="<?= e(route('admin.settings.update')) ?>" enctype="multipart/form-data" class="card space-y-5 p-6" novalidate>
            <?= csrf_field() ?><?= method_field('PUT') ?>
            <input type="hidden" name="section" value="logo">
            <h2 class="text-lg font-semibold">Logo</h2>
            <p class="text-sm">Shown in the website header and footer and in the admin sidebar. A PNG with a transparent background, about 400 px wide, works best.</p>
            <div class="flex flex-wrap items-center gap-6">
                <div class="rounded-lg border border-navy/10 bg-white p-4"><?= component('components/logo') ?></div>
                <div class="rounded-lg bg-navy p-4"><?= component('components/logo', ['light' => true]) ?></div>
            </div>
            <div>
                <label for="f-logo" class="form-label">Upload a new logo</label>
                <input id="f-logo" type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    class="block w-full text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-navy file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-navy-700">
                <p class="form-hint">JPG, PNG or WebP. It is saved in the “Logo &amp; branding” folder of the media library.</p>
                <?php if ($err = error('logo')): ?><p class="form-error"><?= icon('alert', 'mt-0.5 h-4 w-4 shrink-0') ?> <?= e($err) ?></p><?php endif ?>
            </div>
            <?php if ($logos !== []): ?>
                <fieldset>
                    <legend class="form-label">Or choose one from the “Logo &amp; branding” folder</legend>
                    <div class="grid grid-cols-3 gap-2 sm:grid-cols-6">
                        <?php foreach ($logos as $m): ?>
                            <label class="cursor-pointer overflow-hidden rounded-lg border border-navy/15 p-2 has-[:checked]:border-teal has-[:checked]:ring-2 has-[:checked]:ring-teal" title="<?= e($m->original_name) ?>">
                                <input type="radio" name="logo_media_id" value="<?= e($m->id) ?>" class="sr-only"<?= ($values['logo_path'] ?? null) === $m->path ? ' checked' : '' ?>>
                                <img src="<?= e($m->url()) ?>" alt="<?= e($m->alt_text ?: $m->original_name) ?>" class="aspect-[3/2] w-full object-contain">
                            </label>
                        <?php endforeach ?>
                    </div>
                </fieldset>
            <?php endif ?>
            <?php if ($values['logo_path'] ?? null): ?>
                <?= component('components/form/checkbox', ['name' => 'remove_logo', 'label' => 'Stop using the uploaded logo (show the standard text logo)']) ?>
            <?php endif ?>
            <button class="btn-primary" type="submit">Save logo</button>
        </form>

        <?php $library = App\Models\Media::query()->latest()->orderByDesc('id')->limit(60)->get(); ?>
        <form method="POST" action="<?= e(route('admin.settings.update')) ?>" class="card space-y-5 p-6" novalidate>
            <?= csrf_field() ?><?= method_field('PUT') ?>
            <input type="hidden" name="section" value="images">
            <h2 class="text-lg font-semibold">Website images</h2>
            <p class="text-sm">Choose pictures from the <?php if (App\Core\App::router()->has('admin.media.index') && can('media.manage')): ?><a href="<?= e(route('admin.media.index')) ?>">media library</a><?php else: ?>media library<?php endif ?> (upload them there first). The description (alt text) saved with each picture is used for screen readers.</p>
            <?php if ($library === []): ?>
                <p class="text-sm italic">The media library is empty. Upload pictures there first.</p>
            <?php else: ?>
                <?= component('components/admin/media-picker', ['name' => 'hero_image', 'label' => 'Home page main picture', 'current' => $values['hero_image_path'] ?? null, 'items' => $library, 'hint' => 'Shown next to the headline at the top of the home page. A landscape photo works best.']) ?>
                <?= component('components/admin/media-picker', ['name' => 'about_image', 'label' => 'About page picture', 'current' => $values['about_image_path'] ?? null, 'items' => $library, 'hint' => 'Shown beside the company background, e.g. a photo of the clinic.']) ?>
                <button class="btn-primary" type="submit">Save website images</button>
            <?php endif ?>
        </form>

        <?php $paystack = app(App\Services\PaystackClient::class); ?>
        <form method="POST" action="<?= e(route('admin.settings.update')) ?>" class="card space-y-5 p-6" novalidate>
            <?= csrf_field() ?><?= method_field('PUT') ?>
            <input type="hidden" name="section" value="shop">
            <h2 class="text-lg font-semibold">Shop &amp; online payments</h2>
            <?php if (! $paystack->configured()): ?>
                <?= component('components/alert', ['type' => 'warning', 'title' => 'Paystack is not set up', 'slot' => 'The shop and booking-fee payments stay hidden until <code>PAYSTACK_SECRET_KEY</code> is added to the <code>.env</code> file.']) ?>
            <?php else: ?>
                <p class="text-sm">Online payments are handled by Paystack (<?= $paystack->isTestMode() ? 'test mode – no real money' : 'live mode' ?>). Products are sold online when "Sell online" is ticked on the product; appointment fees are set on each service.</p>
            <?php endif ?>
            <div class="grid gap-5 sm:grid-cols-2">
                <?= component('components/form/checkbox', ['name' => 'shop_pickup_enabled', 'label' => 'Customers can collect orders from a branch', 'checked' => $bool('shop_pickup_enabled')]) ?>
                <?= component('components/form/checkbox', ['name' => 'shop_delivery_enabled', 'label' => 'Offer delivery', 'checked' => $bool('shop_delivery_enabled')]) ?>
                <?= component('components/form/input', ['name' => 'shop_delivery_fee', 'type' => 'number', 'attrs' => 'step="0.01" min="0"', 'label' => 'Delivery fee (GH₵)', 'value' => $values['shop_delivery_fee'] ?? null]) ?>
                <?= component('components/form/input', ['name' => 'shop_delivery_note', 'label' => 'Delivery note shown at checkout', 'value' => $values['shop_delivery_note'] ?? null, 'hint' => 'e.g. areas covered and delivery times.']) ?>
            </div>
            <button class="btn-primary" type="submit">Save shop settings</button>
        </form>
    <?php endif ?>

    <?php if (can('settings.system')): ?>
        <?php $mailDriver = (string) config('mail.mailer'); $smsDriver = (string) config('services.sms.driver'); ?>
        <form method="POST" action="<?= e(route('admin.settings.update')) ?>" class="card space-y-5 p-6" novalidate>
            <?= csrf_field() ?><?= method_field('PUT') ?>
            <input type="hidden" name="section" value="system">
            <h2 class="text-lg font-semibold">Appointment rules &amp; notifications</h2>
            <p class="text-sm">These rules control which times are offered online and how confirmations are checked. Agree them with the clinic before changing.</p>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <?= component('components/form/input', ['name' => 'booking_lead_time_hours', 'type' => 'number', 'attrs' => 'min="0"', 'label' => 'Minimum notice (hours)', 'required' => true, 'value' => $values['booking_lead_time_hours'] ?? null, 'hint' => 'Earliest a request can be for.']) ?>
                <?= component('components/form/input', ['name' => 'booking_window_days', 'type' => 'number', 'attrs' => 'min="1"', 'label' => 'Booking window (days ahead)', 'required' => true, 'value' => $values['booking_window_days'] ?? null]) ?>
                <?= component('components/form/select', ['name' => 'slot_duration_minutes', 'label' => 'Appointment slot length', 'required' => true, 'options' => array_combine([10, 15, 20, 30, 45, 60, 90, 120], array_map(fn ($m) => $m.' minutes', [10, 15, 20, 30, 45, 60, 90, 120])), 'value' => $values['slot_duration_minutes'] ?? null]) ?>
                <?= component('components/form/input', ['name' => 'slot_capacity', 'type' => 'number', 'attrs' => 'min="1"', 'label' => 'Confirmed appointments per slot (per branch)', 'required' => true, 'value' => $values['slot_capacity'] ?? null, 'hint' => 'How many people staff may confirm at the same time (e.g. examination rooms). Online, a time is never offered again once it is confirmed for someone.']) ?>
                <?= component('components/form/input', ['name' => 'cancellation_cutoff_hours', 'type' => 'number', 'attrs' => 'min="0"', 'label' => 'Online change cut-off (hours before)', 'required' => true, 'value' => $values['cancellation_cutoff_hours'] ?? null]) ?>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <?= component('components/form/checkbox', ['name' => 'notify_customer_emails', 'label' => 'Send customer acknowledgement and status emails', 'checked' => $bool('notify_customer_emails'), 'hint' => 'Requires a working mail configuration (MAIL_* settings).']) ?>
                <?= component('components/form/input', ['name' => 'notify_staff_email', 'type' => 'email', 'label' => 'Staff alert email', 'value' => $values['notify_staff_email'] ?? null, 'hint' => 'Receives an alert (without personal details) for new requests and enquiries.']) ?>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <?= component('components/form/input', ['name' => 'consultation_fee', 'type' => 'number', 'attrs' => 'step="0.01" min="0"', 'label' => 'Standard consultation fee (GH₵)', 'required' => true, 'value' => $values['consultation_fee'] ?? null, 'hint' => 'Used for services without their own fee.']) ?>
                <?= component('components/form/input', ['name' => 'deposit_percent', 'type' => 'number', 'attrs' => 'min="0" max="100"', 'label' => 'Deposit paid online when booking (%)', 'required' => true, 'value' => $values['deposit_percent'] ?? null, 'hint' => 'e.g. 30 = 30% of the fee. 0 switches deposits off.']) ?>
                <?= component('components/form/checkbox', ['name' => 'notify_customer_sms', 'label' => 'Send customers SMS updates (when they choose SMS)', 'checked' => $bool('notify_customer_sms'), 'hint' => 'Needs an SMS provider in .env (SMS_DRIVER).']) ?>
            </div>
            <p class="text-sm">Email: <strong class="text-navy"><?= e($mailDriver ?: 'off') ?></strong><?php if ($mailDriver === 'log'): ?> (messages are written to the log file, not delivered)<?php endif ?> ·
                SMS: <strong class="text-navy"><?= e($smsDriver ?: 'off') ?></strong><?php if ($smsDriver === 'log'): ?> (texts are written to the log file, not delivered)<?php endif ?></p>
            <button class="btn-primary" type="submit">Save rules</button>
        </form>

        <form method="POST" action="<?= e(route('admin.settings.test')) ?>" class="card space-y-5 p-6" novalidate>
            <?= csrf_field() ?>
            <h2 class="text-lg font-semibold">Check customer notifications</h2>
            <p class="text-sm">Send a test message to yourself to make sure customers will receive their confirmations.</p>
            <div class="grid gap-5 sm:grid-cols-2">
                <?= component('components/form/input', ['name' => 'test_email', 'type' => 'email', 'label' => 'Send a test email to', 'value' => str_ends_with((string) $user?->email, '.test') ? '' : $user?->email, 'hint' => 'Use a real address you can check. Demo accounts (…@innes.test) cannot receive email.']) ?>
                <?= component('components/form/input', ['name' => 'test_phone', 'type' => 'tel', 'label' => 'Send a test SMS to', 'value' => $user?->phone, 'hint' => 'Your own mobile number, e.g. 024 123 4567']) ?>
            </div>
            <button class="btn-secondary" type="submit">Send test</button>
        </form>
    <?php endif ?>
</div>
