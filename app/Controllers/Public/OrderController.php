<?php

namespace App\Controllers\Public;

use App\Core\Request;
use App\Core\Response;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Services\PaymentService;

/** Order status page and "pay again" for one order, reached through a signed link. */
class OrderController
{
    public function show(Request $request, string $order): string
    {
        return view('public/shop/order', ['order' => $this->find($order)]);
    }

    public function pay(Request $request, string $order): Response
    {
        $order = $this->find($order);
        if (! $order->isAwaitingPayment()) {
            return redirect($order->publicUrl());
        }

        try {
            return redirect(app(PaymentService::class)->start($order));
        } catch (PaymentGatewayException $e) {
            return redirect($order->publicUrl())->with('error', $e->getMessage());
        }
    }

    private function find(string $reference): Order
    {
        return Order::query()->where('reference', $reference)->firstOrFail();
    }
}
