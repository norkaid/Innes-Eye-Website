<?php

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Exceptions\PaymentGatewayException;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\PaystackClient;

class PaymentController
{
    public function index(Request $request): string
    {
        $filters = validate($request->query, [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:'.implode(',', [Payment::PENDING, Payment::SUCCESS, Payment::FAILED, Payment::ABANDONED])],
            'type' => ['nullable', 'in:order,appointment'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $build = fn () => Payment::query()
            ->when($filters['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->whereLike('reference', "%{$t}%")->orWhereLike('customer_email', "%{$t}%")))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['type'] ?? null, fn ($q, $t) => $q->where('payable_type', $t === 'order' ? 'Order' : 'Appointment'))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d));

        $received = $build()->where('status', Payment::SUCCESS)->sum('amount_minor') / 100;
        $paystack = app(PaystackClient::class);

        return view('admin/payments/index', [
            'payments' => $build()->latest()->paginate(30),
            'filters' => $filters,
            'received' => $received,
            'configured' => $paystack->configured(),
            'testMode' => $paystack->isTestMode(),
        ]);
    }

    /** Asks Paystack again for the outcome of a payment that is still "started". */
    public function recheck(Request $request, string $payment): Response
    {
        $payment = Payment::findOrFail((int) $payment);
        try {
            $payment = app(PaymentService::class)->confirm((string) $payment->reference);
        } catch (PaymentGatewayException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Payment {$payment->reference}: {$payment->statusLabel()}.");
    }
}
