<?php

namespace App\Exceptions;

/** Paystack could not be reached or refused the request. The message is safe to show. */
class PaymentGatewayException extends \RuntimeException {}
