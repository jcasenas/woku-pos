<?php

return [
    'name' => env('RECEIPT_NAME', 'Woku Asian Food'),
    'address' => env('RECEIPT_ADDRESS'),
    'contact' => env('RECEIPT_CONTACT'),
    'footer' => env('RECEIPT_FOOTER', 'Thank you! Please come again.'),
    'width' => (int) env('RECEIPT_WIDTH', 80),
];
