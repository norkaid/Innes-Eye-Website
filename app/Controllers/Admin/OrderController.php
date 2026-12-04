<?php

namespace App\Controllers\Admin;

use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Services\AuditLogger;
use App\Services\OrderNotifier;

class OrderController
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): string
    {
        $filters = validate($request->query, [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'enum:'.OrderStatus::class],
            'payment' => ['nullable', 'enum:'.PaymentStatus::class],
        ]);

        $orders = Order::query()
            ->search($filters['q'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['payment'] ?? null, fn ($q, $s) => $q->where('payment_status', $s))
            ->latest()->paginate(25);

        return view('admin/orders/index', ['orders' => $orders, 'filters' => $filters]);
    }

    public function show(Request $request, string $order): string
    {
        return view('admin/orders/show', ['order' => $this->find($order)]);
    }

    public function update(Request $request, string $order): Response
    {
        $order = $this->find($order);
        $allowed = array_map(fn ($s) => $s->value, $order->status->staffTransitions((string) $order->fulfilment));
        $data = validate($request, [
            'status' => ['required', 'in:'.implode(',', $allowed)],
            'staff_note' => ['nullable', 'string', 'max:3000'],
        ], ['status.in' => 'That change is not allowed for this order.']);

        $old = $order->status;
        $userId = auth_user()->id;
        DB::transaction(function () use ($order, $data, $request, $userId) {
            $order = Order::query()->where('id', $order->id)->lockForUpdate()->first();
            $new = OrderStatus::from($data['status']);
            // Cancelling a paid order puts the items back into stock.
            if ($new === OrderStatus::Cancelled && $order->payment_status === PaymentStatus::Paid) {
                foreach ($order->items()->get() as $item) {
                    $product = $item->product_id ? Product::query()->withTrashed()->lockForUpdate()->find($item->product_id) : null;
                    if ($product && $product->stock_quantity !== null) {
                        Product::query()->withTrashed()->where('id', $product->id)->increment('stock_quantity', $item->quantity);
                    }
                }
            }
            $order->status = $new;
            $order->handled_by = $userId;
            if (array_key_exists('staff_note', $request->all())) {
                $order->staff_note = $data['staff_note'] ?? null;
            }
            $order->save();
        });
        $order->refresh();
        $this->audit->log('order.status_changed', $order, ['from' => $old->value, 'to' => $order->status->value]);
        if (! array_key_exists('notify', $request->all()) || $request->boolean('notify')) {
            app(OrderNotifier::class)->statusChanged($order);
        }

        $message = 'Order updated.';
        if ($order->status === OrderStatus::Cancelled && $order->payment_status === PaymentStatus::Paid) {
            $message .= ' This order was paid: refund the customer in the Paystack dashboard, then click "Record refund".';
        }

        return back()->with('success', $message);
    }

    public function note(Request $request, string $order): Response
    {
        $order = $this->find($order);
        $data = validate($request, ['staff_note' => ['nullable', 'string', 'max:3000']]);
        $order->staff_note = $data['staff_note'] ?? null;
        $order->save();

        return back()->with('success', 'Internal note saved.');
    }

    /** Records that the money was returned (the refund itself is made in the Paystack dashboard). */
    public function refund(Request $request, string $order): Response
    {
        $order = $this->find($order);
        abort_unless($order->payment_status === PaymentStatus::Paid, 422);
        $order->payment_status = PaymentStatus::Refunded;
        $order->save();
        $this->audit->log('order.refund_recorded', $order, ['reference' => $order->reference]);

        return back()->with('success', 'Refund recorded.');
    }

    private function find(string $reference): Order
    {
        return Order::query()->where('reference', $reference)->firstOrFail();
    }
}
