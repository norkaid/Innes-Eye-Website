<?php
namespace Tests\Feature;

use App\Core\Config;
use App\Core\Http;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Services\Settings;
use Tests\Support\Factory;
use Tests\TestCase;

class ShopPagesTest extends TestCase
{
    public function test_every_shop_and_payment_page_renders(): void
    {
        Config::set('services.paystack.secret_key', 'sk_test_x');
        Config::set('services.paystack.base_url', 'https://api.paystack.test');
        Http::fake(['api.paystack.test/*' => ['status' => true, 'data' => ['status' => 'abandoned']]]);
        // An old "delivery on" setting is ignored: online orders are pickup only.
        app(Settings::class)->put(['shop_delivery_enabled' => true, 'shop_delivery_fee' => 25, 'shop_delivery_note' => 'Accra only']);
        $this->get('/cart')->assertOk()->assertSee('Your cart is empty');
        $this->get('/checkout')->assertRedirect('/cart');
        $p = Factory::product(['price' => 99, 'stock_quantity' => 4, 'availability_status' => 'available']);
        $this->post('/cart', ['product_id' => $p->id, 'quantity' => 2]);
        $this->get('/cart')->assertOk()->assertSee('GH₵ 198.00');
        $this->patch('/cart', ['quantities' => [$p->id => 3]])->assertRedirect('/cart');
        $this->get('/checkout')->assertOk()->assertSee('GH₵ 297.00')->assertSee('Collect from')->assertDontSee('Accra only')->assertDontSee('GH₵ 322.00')->assertDontSee('Delivery address');
        $this->delete('/cart/'.$p->id)->assertRedirect('/cart');
        $this->get('/cart')->assertOk()->assertSee('Your cart is empty');

        $customer = Factory::user();
        $order = new Order(['customer_name' => 'Kofi', 'customer_email' => 'k@example.com', 'customer_phone' => '0241234567', 'fulfilment' => 'delivery', 'delivery_address' => "1 Road\nAccra", 'customer_note' => 'Hi']);
        $order->forceFill(['reference' => Order::newReference(), 'subtotal' => 99, 'delivery_fee' => 25, 'total' => 124, 'status' => OrderStatus::PendingPayment, 'payment_status' => PaymentStatus::Unpaid, 'user_id' => $customer->id, 'stock_issue' => true])->save();
        OrderItem::create(['order_id' => $order->id, 'product_id' => $p->id, 'product_name' => 'Frame', 'unit_price' => 99, 'quantity' => 1, 'line_total' => 99]);
        $this->get($order->publicUrl())->assertOk()->assertSee('Payment needed')->assertSee('Delivery');
        $admin = $this->staff('administrator');
        $this->actingAs($admin)->get('/admin/orders/'.$order->reference)->assertOk()->assertSee('No payment attempts yet')->assertSee('Stock issue')->assertSee('registered account');
        $this->actingAs($admin)->get('/admin/orders?q=Kofi&status=pending_payment&payment=unpaid')->assertOk()->assertSee($order->reference);
        $this->actingAs($admin)->get('/admin/orders?status=bogus')->assertRedirect();
        $this->actingAs($admin)->patch('/admin/orders/'.$order->reference.'/note', ['staff_note' => 'Called'])->assertRedirect();
        $this->assertSame('Called', $order->refresh()->staff_note);

        $a = Factory::appointment(['payment_status' => PaymentStatus::Unpaid, 'amount_due' => 150]);
        $pay = new Payment();
        $pay->forceFill(['reference' => 'IEVX-1', 'payable_type' => 'Appointment', 'payable_id' => $a->id, 'amount_minor' => 15000, 'currency' => 'GHS', 'status' => 'pending', 'customer_email' => 'a@example.com'])->save();
        $this->actingAs($admin)->get('/admin/payments')->assertOk()->assertSee('Check again')->assertSee('Appointment '.$a->reference_code)->assertSee('Test mode');
        $this->actingAs($admin)->get('/admin/payments?type=appointment&status=pending&from=2020-01-01&to=2030-01-01&q=IEVX')->assertOk()->assertSee('IEVX-1');
        $this->actingAs($admin)->post('/admin/payments/'.$pay->id.'/recheck')->assertRedirect()->assertSessionHas('success');
        $this->assertSame('abandoned', $pay->refresh()->status);
        Config::set('services.paystack.secret_key', null);
        $this->actingAs($admin)->get('/admin/payments?type=order')->assertOk()->assertSee('Paystack is not set up')->assertSee('No payments yet');
        $this->get('/payments/callback?reference=nope')->assertRedirect('/');
    }
}
