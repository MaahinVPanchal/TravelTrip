<?php

return [
    'dsn' => 'mysql:host=127.0.0.1;port=3306;dbname=roamwell;charset=utf8mb4',
    'username' => 'root',
    'password' => '',
    'braintree' => [
        'merchant_id' => '',
        'public_key' => '',
        'private_key' => '',
        'merchant_account_id' => '',
        'currency' => 'INR',
        'amount' => '',
        'tour_usd_inr_per_dollar' => 100,
        'paypal' => false,
    ],
];
