<?php

return [
    'fee_amount' => 500.00,
    'currency' => 'PHP',
    'payment_method' => [
        'name' => 'GCash',
        'account_name' => env('ADOPTION_GCASH_ACCOUNT_NAME', 'Animal Shelter'),
        'account_number' => env('ADOPTION_GCASH_MOBILE_NUMBER', '09091114456'),
    ],
    'payment_instructions' => [
        'Open GCash and choose Send Money.',
        'Enter the GCash number shown above and confirm the recipient name before sending.',
        'Send the exact adoption fee shown above. Include the application reference in the message or notes if available.',
        'Save the GCash transaction confirmation, then upload a clear screenshot or PDF of the receipt below.',
    ],
];
