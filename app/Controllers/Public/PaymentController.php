<?php

namespace App\Controllers\Public;

use App\Core\Log;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\PaymentGatewayException;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\PaystackClient;

class PaymentController
{
    public function __construct(private PaymentService $payments, private PaystackClient $paystack) {}

    /** Paystack sends the customer back here after paying (or giving up). */
    public function callback(Request $request): Response
    {
        $reference = $request->query('reference', $request->query('trxref', ''));
        $reference = is_string($reference) ? $reference : '';
        $payment = $reference === '' ? null : Payment::query()->where('reference', $reference)->first();
        if (! $payment || ! $payment->payable) {
            return redirect_route('home')->with('error', 'We could not find that payment. If money was taken, please contact us with the payment reference.');
        }

        try {
            $payment = $this->payments->confirm($reference);
        } catch (PaymentGatewayException $e) {
            return redirect($payment->payable->paymentReturnUrl())
                ->with('error', 'We could not check your payment just now. If it went through, this page will update shortly – please refresh in a minute.');
        }

        $back = redirect($payment->payable->paymentReturnUrl());

        return $payment->status === Payment::SUCCESS
            ? $back->with('success', 'Payment received – thank you!')
            : $back->with('error', 'The payment was not completed. You have not been charged; you can try again.');
    }

    /** Paystack's server-to-server notification. Signature-checked; always re-verified with the API. */
    public function webhook(Request $request): Response
    {
        $payload = (string) $request->body;
        if (! $this->paystack->validWebhookSignature($payload, $request->header('x-paystack-signature'))) {
            return new Response('Invalid signature', 401, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $event = json_decode($payload, true);
        $reference = is_array($event) ? data_get($event, 'data.reference', '') : '';
        $reference = is_string($reference) ? $reference : '';
        if (is_array($event) && data_get($event, 'event') === 'charge.success' && $reference !== '') {
            try {
                $this->payments->confirm($reference);
            } catch (PaymentGatewayException $e) {
                Log::warning('Paystack webhook could not verify payment', ['reference' => $reference]);

                return new Response('Retry later', 503, ['Content-Type' => 'text/plain; charset=UTF-8']);
            }
        }

        return new Response('OK', 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
