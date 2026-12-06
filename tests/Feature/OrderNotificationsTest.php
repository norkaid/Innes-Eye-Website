<?php

namespace Tests\Feature;

use App\Core\Config;
use App\Core\DB;
use App\Core\Http;
use App\Enums\OrderStatus;
use App\Models\AccountNotification;
use App\Models\Order;
use App\Models\OrderItem;
use Tests\Support\Factory;
use Tests\TestCase;

/** Order-related part of the original tests/Feature/AccountNotificationsTest.php. */
class OrderNotificationsTest extends TestCase
{
    public function test_order_ready_for_pickup_notifies_customer_everywhere(): void
    {
        Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
        Config::set('services.sms.driver', 'arkesel');
        Config::set('services.sms.arkesel_key', 'k');
        $customer = Factory::user();
        $cat = Factory::category();
        $product = Factory::product(['product_category_id' => $cat->id]);
        $order = new Order(['customer_name' => 'Ama', 'customer_email' => 'ama@example.com', 'customer_phone' => '0241234567', 'fulfilment' => 'pickup']);
        $order->forceFill(['reference' => Order::newReference(), 'subtotal' => 100, 'total' => 100, 'status' => OrderStatus::Paid, 'payment_status' => 'paid', 'user_id' => $customer->id])->save();
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'product_name' => 'Frame', 'unit_price' => 100, 'quantity' => 1, 'line_total' => 100]);

        $this->actingAs($this->staff('receptionist'))->patch("/admin/orders/{$order->reference}", ['status' => 'ready_for_pickup', 'notify' => '1'])->assertSessionHasNoErrors();

        // Email (Laravel: Notification::assertSentOnDemand(OrderStatusChanged::class)).
        $this->assertTrue((bool) array_filter($this->sentMail(), fn ($m) => $m['to'] === 'ama@example.com' && str_contains($m['subject'], 'Ready for pickup')), 'Expected the OrderStatusChanged email.');
        $this->assertDatabaseHas('notification_deliveries', ['notification_type' => 'OrderStatusChanged', 'channel' => 'mail', 'status' => 'sent']);
        // SMS.
        $this->assertTrue(Http::assertSent(fn (array $r) => str_contains((string) ($r['data']['message'] ?? ''), 'ready to collect')), 'Expected an SMS.');
        // Account message.
        $this->assertTrue(AccountNotification::query()->where('user_id', $customer->id)->whereLike('body', '%ready to collect%')->exists(), 'Expected an account notification.');
    }

    public function test_being_prepared_sends_an_sms_through_arkesel(): void
    {
        Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
        Config::set('services.sms.driver', 'arkesel');
        Config::set('services.sms.arkesel_key', 'k');
        $order = new Order(['customer_name' => 'Ama', 'customer_email' => 'ama@example.com', 'customer_phone' => '0241234567', 'fulfilment' => 'pickup']);
        $order->forceFill(['reference' => Order::newReference(), 'subtotal' => 100, 'total' => 100, 'status' => OrderStatus::Paid, 'payment_status' => 'paid'])->save();

        $this->actingAs($this->staff('receptionist'))->patch("/admin/orders/{$order->reference}", ['status' => 'processing', 'notify' => '1'])->assertSessionHasNoErrors();

        $this->assertTrue(Http::assertSent(fn (array $r) => str_contains((string) ($r['data']['message'] ?? ''), 'preparing your order '.$order->reference)
            && ($r['data']['recipients'] ?? null) === ['233241234567']), 'Expected a "being prepared" SMS to the customer.');
        $this->assertDatabaseHas('notification_deliveries', ['notification_type' => 'OrderStatusSms', 'channel' => 'sms', 'status' => 'sent']);
    }

    public function test_customer_preferences_turn_off_order_email_and_sms(): void
    {
        Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
        Config::set('services.sms.driver', 'arkesel');
        Config::set('services.sms.arkesel_key', 'k');
        $customer = Factory::user();
        $customer->forceFill(['notify_email' => false, 'notify_sms' => false])->save();
        $order = new Order(['customer_name' => 'Ama', 'customer_email' => 'ama@example.com', 'customer_phone' => '0241234567', 'fulfilment' => 'pickup']);
        $order->forceFill(['reference' => Order::newReference(), 'subtotal' => 100, 'total' => 100, 'status' => OrderStatus::Paid, 'payment_status' => 'paid', 'user_id' => $customer->id])->save();

        $this->actingAs($this->staff('receptionist'))->patch("/admin/orders/{$order->reference}", ['status' => 'ready_for_pickup', 'notify' => '1'])->assertSessionHasNoErrors();

        $this->assertSame([], $this->sentMail());
        $this->assertSame([], Http::recorded());
        $this->assertSame(1, (int) DB::table('account_notifications')->where('user_id', $customer->id)->count());
    }
}
