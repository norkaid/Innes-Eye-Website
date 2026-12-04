<?php

return [


    /*
    | Paystack (card and mobile money payments). Test keys start with pk_test_ / sk_test_.
    | The secret key is only ever used on the server; never commit it.
    */
    'paystack' => [
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        // PAYSTACK_PRIVATE_KEY is accepted too, as Paystack's dashboard calls it the "secret" key.
        'secret_key' => env('PAYSTACK_SECRET_KEY', env('PAYSTACK_PRIVATE_KEY')),
        'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
        'currency' => env('PAYSTACK_CURRENCY', 'GHS'),
    ],

    /*
    | SMS to customers. SMS_DRIVER: log (PC: writes to the log), arkesel, hubtel, twilio, or empty (off).
    | SMS_SENDER_ID must be registered/approved with the provider (max 11 characters).
    */
    'sms' => [
        'driver' => env('SMS_DRIVER'),
        'sender_id' => env('SMS_SENDER_ID', 'InnesEye'),
        'country_code' => env('SMS_COUNTRY_CODE', '233'),
        'arkesel_key' => env('ARKESEL_API_KEY'),
        'hubtel_client_id' => env('HUBTEL_CLIENT_ID'),
        'hubtel_client_secret' => env('HUBTEL_CLIENT_SECRET'),
        'twilio_sid' => env('TWILIO_SID'),
        'twilio_token' => env('TWILIO_TOKEN'),
        'twilio_from' => env('TWILIO_FROM'),
    ],
];
