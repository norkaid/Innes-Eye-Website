<?php

namespace App\Controllers\Public;

use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\AuditLogger;
use App\Services\CartService;
use App\Services\PaymentService;
use App\Services\ShopService;
use App\Services\SpamCheck;

class ShopController
{
    public function __construct(private CartService $cart, private ShopService $shop) {}

    public function cart(Request $request): string
    {
        $lines = $this->cart->lines();

        return view('public/shop/cart', ['lines' => $lines, 'subtotal' => $this->cart->subtotal($lines)]);
    }

    public function add(Request $request): Response
    {
        $data = validate($request, [
            'product_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);
        $product = Product::query()->published()->find((int) $data['product_id']);
        if (! $product || ! $product->canBeBought()) {
            return back()->with('error', 'Sorry, this product cannot be bought online at the moment.');
        }
        $quantity = $this->cart->add($product, (int) ($data['quantity'] ?? 1));

        return redirect_route('shop.cart')->with('success', "Added {$product->name} to your cart (quantity {$quantity}).");
    }

    public function update(Request $request): Response
    {
        $data = validate($request, ['quantities' => ['array'], 'quantities.*' => ['integer', 'min:0', 'max:10']]);
        foreach ($data['quantities'] ?? [] as $id => $quantity) {
            $product = Product::find((int) $id);
            if ($product) {
                $this->cart->set($product, (int) $quantity);
            }
        }

        return redirect_route('shop.cart')->with('success', 'Cart updated.');
    }

    public function remove(Request $request, string $product): Response
    {
        $this->cart->remove((int) $product);

        return redirect_route('shop.cart')->with('success', 'Item removed.');
    }

    public function checkout(Request $request): string|Response
    {
        $lines = $this->cart->lines();
        if ($lines === []) {
            return redirect_route('shop.cart');
        }
        $user = auth_user();

        return view('public/shop/checkout', [
            'lines' => $lines,
            'subtotal' => $this->cart->subtotal($lines),
            'options' => $this->shop->fulfilmentOptions(),
            'deliveryFee' => $this->shop->deliveryFee(),
            'branches' => Branch::query()->active()->orderBy('display_order')->orderBy('name')->get(),
            'prefill' => $user && $user->isCustomer() ? ['customer_name' => $user->name, 'customer_email' => $user->email, 'customer_phone' => $user->phone] : [],
        ]);
    }

    public function placeOrder(Request $request): Response
    {
        $data = $this->validateCheckout($request);
        $payments = app(PaymentService::class);
        $user = auth_user();

        $order = DB::transaction(function () use ($data, $user) {
            $lines = $this->cart->lines();
            if ($lines === []) {
                throw ValidationException::withMessages(['form' => 'Your cart is empty or the items are no longer available.']);
            }

            // Re-check stock with the rows locked, and use database prices only.
            $subtotal = 0;
            $items = [];
            foreach ($lines as $line) {
                $product = Product::query()->where('id', $line['product']->id)->lockForUpdate()->first();
                if (! $product || ! $product->canBeBought() || ($product->stock_quantity !== null && $product->stock_quantity < $line['quantity'])) {
                    throw ValidationException::withMessages(['form' => "Sorry, {$line['product']->name} is no longer available in that quantity. Please update your cart."]);
                }
                $lineTotal = round((float) $product->price * $line['quantity'], 2);
                $subtotal += $lineTotal;
                $items[] = ['product_id' => $product->id, 'product_name' => $product->name, 'unit_price' => $product->getRaw('price'), 'quantity' => $line['quantity'], 'line_total' => $lineTotal];
            }
            $deliveryFee = $data['fulfilment'] === 'delivery' ? $this->shop->deliveryFee() : 0;

            $order = new Order([
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'],
                'fulfilment' => $data['fulfilment'],
                'pickup_branch_id' => $data['fulfilment'] === 'pickup' ? $data['pickup_branch_id'] : null,
                'delivery_address' => $data['fulfilment'] === 'delivery' ? $data['delivery_address'] : null,
                'customer_note' => $data['customer_note'] ?? null,
            ]);
            $order->reference = Order::newReference();
            $order->subtotal = round($subtotal, 2);
            $order->delivery_fee = $deliveryFee;
            $order->total = round($subtotal + $deliveryFee, 2);
            $order->currency = config('services.paystack.currency', 'GHS');
            $order->status = OrderStatus::PendingPayment;
            $order->payment_status = PaymentStatus::Unpaid;
            if ($user?->isCustomer()) {
                $order->user_id = $user->id;
            }
            $order->save();
            foreach ($items as $item) {
                OrderItem::create(['order_id' => $order->id] + $item);
            }

            return $order;
        });

        $this->cart->clear();
        app(AuditLogger::class)->log('order.placed', $order, ['reference' => $order->reference, 'total' => number_format((float) $order->total, 2, '.', '')]);

        try {
            return redirect($payments->start($order));
        } catch (PaymentGatewayException $e) {
            return redirect($order->publicUrl())->with('error', 'Your order was saved, but we could not open the payment page: '.$e->getMessage().' Please try again below.');
        }
    }

    /** Port of App\Http\Requests\Shop\CheckoutRequest (with its spam check). */
    private function validateCheckout(Request $request): array
    {
        $options = array_keys($this->shop->fulfilmentOptions());
        $data = validate($request, [
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9\s\-()]{7,20}$/'],
            'fulfilment' => ['required', 'in:'.implode(',', $options)],
            'pickup_branch_id' => ['nullable', 'required_if:fulfilment,pickup', 'integer',
                fn ($value, $fail) => Branch::query()->active()->where('id', (int) $value)->exists() || $fail('The selected pickup branch is invalid.')],
            'delivery_address' => ['nullable', 'required_if:fulfilment,delivery', 'string', 'max:500'],
            'customer_note' => ['nullable', 'string', 'max:500'],
            // The checkbox sends a hidden "0" when unticked, so only real "yes" values count.
            'accept_terms' => ['accepted', fn ($value, $fail) => in_array((string) $value, ['1', 'on', 'yes', 'true'], true) || $fail('Please confirm that your order details are correct.')],
        ], [
            'customer_phone.regex' => 'Enter a valid phone number, e.g. +233 24 123 4567.',
            'accept_terms.accepted' => 'Please confirm that your order details are correct.',
            'pickup_branch_id.required' => 'Choose the branch where you will collect your order.',
            'delivery_address.required' => 'Enter the delivery address.',
        ], [
            'customer_name' => 'name',
            'customer_email' => 'email address',
            'customer_phone' => 'phone number',
            'fulfilment' => 'collection or delivery',
            'pickup_branch_id' => 'pickup branch',
            'delivery_address' => 'delivery address',
            'customer_note' => 'note',
        ]);
        SpamCheck::verify($request);

        return $data;
    }
}
