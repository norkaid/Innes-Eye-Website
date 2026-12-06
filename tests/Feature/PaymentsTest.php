<?php

namespace Tests\Feature;

use App\Core\Config;
use App\Core\DB;
use App\Core\Http;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Services\CartService;
use App\Services\Settings;
use Tests\Support\Factory;
use Tests\TestCase;
use Tests\TestResponse;

class PaymentsTest extends TestCase
{
    private const SECRET = 'sk_test_fake_secret_for_tests';

    public function setUp(): void
    {
        parent::setUp();
        Config::set('services.paystack.secret_key', self::SECRET);
        Config::set('services.paystack.base_url', 'https://api.paystack.test');
    }

    private function fakePaystack(string $status = 'success', ?int $amount = null, string $currency = 'GHS'): void
    {
        Http::fake([
            'api.paystack.test/transaction/initialize' => fn (array $r) => Http::response(['status' => true, 'message' => 'ok', 'data' => [
                'authorization_url' => 'https://checkout.paystack.test/'.$r['data']['reference'], 'access_code' => 'ac', 'reference' => $r['data']['reference'],
            ]]),
            'api.paystack.test/transaction/verify/*' => function (array $r) use ($status, $amount, $currency) {
                $reference = basename((string) parse_url($r['url'], PHP_URL_PATH));
                $payment = Payment::query()->where('reference', $reference)->first();

                return Http::response(['status' => true, 'data' => [
                    'id' => 12345, 'status' => $status, 'reference' => $reference, 'currency' => $currency,
                    'amount' => $amount ?? $payment?->amount_minor, 'channel' => 'mobile_money', 'gateway_response' => 'Approved',
                ]]);
            },
        ]);
    }

    private function product(array $attrs = []): Product
    {
        $cat = Factory::category(['is_active' => true]);

        return Factory::product(array_merge([
            'product_category_id' => $cat->id, 'name' => 'Aviator Frame', 'slug' => 'aviator-frame',
            'price' => 250, 'is_published' => true, 'is_purchasable' => true, 'stock_quantity' => 3, 'availability_status' => 'available',
        ], $attrs));
    }

    private function checkout(array $overrides = []): TestResponse
    {
        $branch = Factory::branch(['is_active' => true]);

        return $this->post('/checkout', array_merge([
            'customer_name' => 'Ama Mensah', 'customer_email' => 'ama@example.com', 'customer_phone' => '+233 24 123 4567',
            'fulfilment' => 'pickup', 'pickup_branch_id' => $branch->id, 'accept_terms' => '1',
        ], $this->spamFields(), $overrides));
    }

    private function soleOrder(): Order
    {
        $this->assertSame(1, Order::query()->count(), 'Expected exactly one order.');

        return Order::query()->first();
    }

    private function solePayment(): Payment
    {
        $this->assertSame(1, Payment::query()->count(), 'Expected exactly one payment.');

        return Payment::query()->first();
    }

    private function fresh(Product|Payment|Order|Appointment $model): Product|Payment|Order|Appointment
    {
        return $model->refresh();
    }

    /** Laravel's Notification::assertSentOnDemand(): an email of this type was sent (array mailer). */
    private function assertMailSent(string $type): void
    {
        $this->assertTrue(DB::table('notification_deliveries')->where(['notification_type' => $type, 'channel' => 'mail', 'status' => 'sent'])->exists(), "Expected a {$type} email.");
    }

    public function test_shop_is_hidden_until_paystack_is_configured(): void
    {
        Config::set('services.paystack.secret_key', null);
        $this->product();
        $this->get('/cart')->assertNotFound();
        $this->get('/products/aviator-frame')->assertOk()->assertDontSee('Add to cart');
    }

    public function test_full_purchase_from_cart_to_paid_order(): void
    {
        $this->fakePaystack();
        $product = $this->product();

        $this->get('/products/aviator-frame')->assertOk()->assertSee('Add to cart');
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 2])->assertRedirect('/cart');
        $this->get('/cart')->assertOk()->assertSee('Aviator Frame')->assertSee('GH₵ 500.00');

        $response = $this->checkout();
        $order = $this->soleOrder();
        $payment = $this->solePayment();
        $response->assertRedirect('https://checkout.paystack.test/'.$payment->reference);

        $this->assertSame('500.00', $order->getRaw('total'));
        $this->assertSame(50000, $payment->amount_minor);
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame(0, app(CartService::class)->count());
        $this->assertTrue(Http::assertSent(fn (array $r) => str_ends_with($r['url'], '/transaction/initialize')
            && $r['data']['amount'] === 50000 && $r['data']['currency'] === 'GHS' && ($r['headers']['Authorization'] ?? null) === 'Bearer '.self::SECRET));

        // Customer returns from Paystack.
        $this->get('/payments/callback?reference='.$payment->reference)->assertRedirect($order->publicUrl());
        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame('mobile_money', $this->fresh($payment)->channel);
        $this->assertSame(1, $this->fresh($product)->stock_quantity);
        $this->assertTrue((bool) array_filter($this->sentMail(), fn ($m) => $m['to'] === 'ama@example.com' && str_contains($m['subject'], 'payment received')), 'Expected the OrderPaid email.');
        $this->assertMailSent('OrderPaid');

        $this->get($order->publicUrl())->assertOk()->assertSee('Payment received')->assertSee($order->reference);

        // Repeating the callback (or a webhook) does not take stock twice.
        $this->get('/payments/callback?reference='.$payment->reference);
        $this->assertSame(1, $this->fresh($product)->stock_quantity);
    }

    public function test_prices_come_from_the_database_not_the_browser(): void
    {
        $this->fakePaystack();
        $product = $this->product(['price' => 300]);
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 1, 'price' => 1]);
        $this->checkout(['total' => 1, 'subtotal' => 1]);
        $this->assertSame('300.00', $this->soleOrder()->getRaw('total'));
        $this->assertSame(30000, $this->solePayment()->amount_minor);
    }

    public function test_tampered_amount_is_not_accepted_as_paid(): void
    {
        $this->fakePaystack('success', amount: 100);
        $product = $this->product();
        $this->post('/cart', ['product_id' => $product->id]);
        $this->checkout();
        $payment = $this->solePayment();

        $this->get('/payments/callback?reference='.$payment->reference);
        $this->assertSame(Payment::FAILED, $this->fresh($payment)->status);
        $this->assertSame(OrderStatus::PendingPayment, $this->soleOrder()->status);
        $this->assertSame(3, $this->fresh($product)->stock_quantity);
    }

    public function test_failed_or_abandoned_payment_leaves_order_unpaid(): void
    {
        $this->fakePaystack('abandoned');
        $product = $this->product();
        $this->post('/cart', ['product_id' => $product->id]);
        $this->checkout();
        $payment = $this->solePayment();

        $this->get('/payments/callback?reference='.$payment->reference)->assertSessionHas('error');
        $this->assertSame(Payment::ABANDONED, $this->fresh($payment)->status);
        $order = $this->soleOrder();
        $this->assertTrue($order->isAwaitingPayment());
        $this->get($order->publicUrl())->assertSee('Pay with Paystack');
    }

    public function test_cannot_buy_more_than_in_stock_or_unpublished_products(): void
    {
        $this->fakePaystack();
        $product = $this->product(['stock_quantity' => 1]);
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 5]);
        $this->assertSame([$product->id => 1], app(CartService::class)->raw());

        $hidden = $this->product(['slug' => 'hidden', 'is_published' => false]);
        $this->post('/cart', ['product_id' => $hidden->id])->assertSessionHas('error');

        $notForSale = $this->product(['slug' => 'enquire-only', 'is_purchasable' => false]);
        $this->post('/cart', ['product_id' => $notForSale->id])->assertSessionHas('error');
    }

    public function test_checkout_validates_details(): void
    {
        $this->fakePaystack();
        $product = $this->product();
        $this->post('/cart', ['product_id' => $product->id]);
        $this->checkout(['customer_email' => 'not-an-email', 'pickup_branch_id' => null, 'accept_terms' => null])
            ->assertSessionHasErrors(['customer_email', 'pickup_branch_id', 'accept_terms']);
        // An unticked checkbox sends a hidden "0": that is not acceptance.
        $this->checkout(['accept_terms' => '0'])->assertSessionHasErrors(['accept_terms']);
        $this->checkout(['fulfilment' => 'delivery'])->assertSessionHasErrors('fulfilment'); // delivery is off by default
        $this->assertDatabaseCount('innes_orders', 0);
    }

    public function test_delivery_fee_is_added_when_delivery_is_enabled(): void
    {
        $this->fakePaystack();
        app(Settings::class)->put(['shop_delivery_enabled' => true, 'shop_delivery_fee' => 25]);
        $product = $this->product();
        $this->post('/cart', ['product_id' => $product->id]);
        $this->checkout(['fulfilment' => 'delivery', 'delivery_address' => '1 Ring Road, Accra'])->assertSessionHasNoErrors();
        $order = $this->soleOrder();
        $this->assertSame('275.00', $order->getRaw('total'));
        $this->assertNull($order->pickup_branch_id);
    }

    public function test_order_page_requires_a_valid_signed_link(): void
    {
        $this->fakePaystack();
        $product = $this->product();
        $this->post('/cart', ['product_id' => $product->id]);
        $this->checkout();
        $order = $this->soleOrder();

        $this->get('/orders/'.$order->reference)->assertForbidden();
        $this->get($order->publicUrl())->assertOk();
    }

    public function test_webhook_requires_valid_signature_and_confirms_payment(): void
    {
        $this->fakePaystack();
        $product = $this->product();
        $this->post('/cart', ['product_id' => $product->id]);
        $this->checkout();
        $payment = $this->solePayment();
        $body = (string) json_encode(['event' => 'charge.success', 'data' => ['reference' => $payment->reference]]);

        $this->call('POST', '/paystack/webhook', [], ['CONTENT_TYPE' => 'application/json', 'X-Paystack-Signature' => 'wrong'], $body)->assertStatus(401);
        $this->assertSame(Payment::PENDING, $this->fresh($payment)->status);

        $this->call('POST', '/paystack/webhook', [], ['CONTENT_TYPE' => 'application/json', 'X-Paystack-Signature' => hash_hmac('sha512', $body, self::SECRET)], $body)->assertOk();
        $this->assertSame(Payment::SUCCESS, $this->fresh($payment)->status);
        $this->assertSame(OrderStatus::Paid, $this->soleOrder()->status);
    }

    public function test_appointment_deposit_is_30_percent_of_consultation_fee_and_paid_at_booking(): void
    {
        $this->fakePaystack();
        $this->freezeMonday();
        [$branch, $service] = Factory::branchWithService();

        $this->get('/appointments/book')->assertSee('GH₵ 500.00')->assertSee('GH₵ 150.00')->assertSee('Continue to pay deposit');

        // Submitting the request goes straight to Paystack for the deposit.
        $response = $this->post('/appointments', $this->bookingPayload($branch, $service));
        $this->assertSame(1, Appointment::query()->count());
        $appointment = Appointment::query()->first();
        $payment = $this->solePayment();
        $response->assertRedirect('https://checkout.paystack.test/'.$payment->reference);
        $this->assertSame(15000, $payment->amount_minor);
        $this->assertSame('500.00', $appointment->getRaw('consultation_fee'));
        $this->assertSame(30, $appointment->deposit_percent);
        $this->assertSame(PaymentStatus::Unpaid, $appointment->payment_status);

        // Staff cannot confirm before the deposit is paid.
        $staff = $this->staff('receptionist');
        $confirm = ['status' => 'confirmed', 'start_date' => $appointment->requested_date->toDateString(), 'start_time' => substr((string) $appointment->requested_time, 0, 5), 'notify' => '1'];
        $this->actingAs($staff)->get("/admin/appointments/{$appointment->reference_code}")->assertOk()->assertSee('Record deposit paid at branch')->assertSee('GH₵ 150.00');
        $this->actingAs($staff)->patch("/admin/appointments/{$appointment->reference_code}", $confirm)->assertSessionHasErrors('status');

        \App\Core\Auth::logout();
        $this->get('/appointments/'.$appointment->reference_code.'/pay')->assertForbidden();
        $this->get('/payments/callback?reference='.$payment->reference)->assertRedirect($appointment->paymentUrl());
        $appointment->refresh();
        $this->assertSame(PaymentStatus::Paid, $appointment->payment_status);
        $this->assertSame('pending', $appointment->status->value); // paying never confirms
        $this->assertSame(350.0, $appointment->balanceDue());
        $this->get($appointment->paymentUrl())->assertSee('Deposit paid')->assertSee('GH₵ 350.00')->assertSee('not yet confirmed');

        $this->actingAs($staff)->get("/admin/appointments/{$appointment->reference_code}")->assertOk()->assertSee('GH₵ 350.00');
        $this->actingAs($staff)->patch("/admin/appointments/{$appointment->reference_code}", $confirm)->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $this->fresh($appointment)->status->value);
        $this->actingAs($staff)->get("/admin/appointments/{$appointment->reference_code}")->assertOk();
    }

    public function test_service_fee_overrides_standard_fee_and_deposit_can_be_recorded_at_branch(): void
    {
        $this->fakePaystack();
        $this->freezeMonday();
        [$branch, $service] = Factory::branchWithService();
        $service->forceFill(['booking_fee' => 200])->save();
        $this->post('/appointments', $this->bookingPayload($branch, $service));
        $this->assertSame(1, Appointment::query()->count());
        $appointment = Appointment::query()->first();
        $this->assertSame('60.00', $appointment->getRaw('amount_due'));

        $this->actingAs($this->staff('receptionist'))->post("/admin/appointments/{$appointment->reference_code}/deposit")->assertRedirect();
        $this->assertSame(PaymentStatus::Paid, $this->fresh($appointment)->payment_status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'appointment.deposit_recorded']);
    }

    public function test_no_fee_when_payments_not_configured(): void
    {
        Config::set('services.paystack.secret_key', null);
        $this->freezeMonday();
        [$branch, $service] = Factory::branchWithService();
        $this->post('/appointments', $this->bookingPayload($branch, $service))->assertRedirect('/appointments/received');
        $this->assertSame(1, Appointment::query()->count());
        $this->assertSame(PaymentStatus::NotRequired, Appointment::query()->first()->payment_status);
    }

    /** Not in the original: the deposit flow on its own, without the booking form (appointment made by the factory). */
    public function test_appointment_deposit_page_and_payment_flow(): void
    {
        $this->fakePaystack();
        $appointment = Factory::appointment(['payment_status' => PaymentStatus::Unpaid, 'amount_due' => 150, 'consultation_fee' => 500, 'deposit_percent' => 30]);

        $this->get('/appointments/'.$appointment->reference_code.'/pay')->assertForbidden();
        $this->get($appointment->paymentUrl())->assertOk()->assertSee('Pay your deposit: GH₵ 150.00')->assertSee('Pay deposit with Paystack');

        $response = $this->post(signed_route('appointments.pay.start', $appointment->reference_code));
        $payment = $this->solePayment();
        $response->assertRedirect('https://checkout.paystack.test/'.$payment->reference);
        $this->assertSame('Appointment', $payment->payable_type);
        $this->assertSame(15000, $payment->amount_minor);

        $this->get('/payments/callback?reference='.$payment->reference)->assertRedirect($appointment->paymentUrl())->assertSessionHas('success');
        $appointment->refresh();
        $this->assertSame(PaymentStatus::Paid, $appointment->payment_status);
        $this->assertSame('pending', $appointment->status->value);
        $this->get($appointment->paymentUrl())->assertOk()->assertSee('Deposit paid')->assertSee('GH₵ 350.00')->assertSee('not yet confirmed');

        // Once paid, "pay" goes back to the page without a new payment attempt.
        $this->post(signed_route('appointments.pay.start', $appointment->reference_code))->assertRedirect($appointment->paymentUrl());
        $this->assertSame(1, Payment::query()->count());
    }

    public function test_staff_manage_orders_and_roles_are_enforced(): void
    {
        $this->fakePaystack();
        $product = $this->product();
        $this->post('/cart', ['product_id' => $product->id, 'quantity' => 2]);
        $this->checkout();
        $this->get('/payments/callback?reference='.$this->solePayment()->reference);
        $order = $this->soleOrder();
        $this->assertSame(1, $this->fresh($product)->stock_quantity);

        $reception = $this->staff('receptionist');
        $this->actingAs($reception)->get('/admin/orders')->assertOk()->assertSee($order->reference);
        $this->actingAs($reception)->get("/admin/orders/{$order->reference}")->assertOk()->assertSee('Payment attempts')->assertSee('Mobile Money');
        $this->actingAs($reception)->patch("/admin/orders/{$order->reference}", ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->actingAs($reception)->patch("/admin/orders/{$order->reference}", ['status' => 'ready_for_pickup'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::ReadyForPickup, $this->fresh($order)->status);
        $this->actingAs($reception)->get('/admin/payments')->assertForbidden();

        $admin = $this->staff('administrator');
        $this->actingAs($admin)->get('/admin/payments')->assertOk()->assertSee('GH₵ 500.00');
        $this->actingAs($admin)->patch("/admin/orders/{$order->reference}", ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->assertSame(3, $this->fresh($product)->stock_quantity); // returned to stock
        $this->actingAs($admin)->get("/admin/orders/{$order->reference}")->assertOk()->assertSee('Record refund');
        $this->actingAs($admin)->post("/admin/orders/{$order->reference}/refund")->assertRedirect();
        $this->assertSame(PaymentStatus::Refunded, $this->fresh($order)->payment_status);

        $this->actingAs($this->staff('content-manager'))->get('/admin/orders')->assertForbidden();
    }

    public function test_paystack_errors_keep_the_order_and_offer_retry(): void
    {
        Http::fake(['api.paystack.test/*' => Http::response(['status' => false, 'message' => 'Invalid key'], 401)]);
        $product = $this->product();
        $this->post('/cart', ['product_id' => $product->id]);
        $this->checkout()->assertRedirect();
        $order = $this->soleOrder();
        $this->assertTrue($order->isAwaitingPayment());
        $this->assertSame(Payment::FAILED, $this->solePayment()->status);
    }

    public function test_customer_sees_own_orders(): void
    {
        $this->fakePaystack();
        $customer = Factory::user();
        $product = $this->product();
        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id]);
        $this->actingAs($customer)->checkout();
        $reference = $this->soleOrder()->reference;
        $this->actingAs($customer)->get('/account/orders')->assertOk()->assertSee($reference);
        $this->actingAs(Factory::user())->get('/account/orders')->assertDontSee($reference);
    }

    /** Port of the original TestCase::bookingPayload() (used with the appointments module's booking form). */
    private function bookingPayload($branch, $service, array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Ama Mensah',
            'customer_email' => 'ama@example.com',
            'customer_phone' => '+233 24 123 4567',
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'requested_date' => '2026-03-04', // Wednesday
            'requested_time' => '10:00',
            'customer_note' => 'First visit.',
            'privacy_consent' => '1',
        ], $this->spamFields(), $overrides);
    }
}
