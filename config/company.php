<?php

/*
|--------------------------------------------------------------------------
| Bedrijfsgegevens
|--------------------------------------------------------------------------
|
| Getoond in de footer. Het KvK-nummer staat in de env (COMPANY_KVK); zolang
| die leeg is, wordt de KvK-regel niet getoond.
|
*/

return [
    'name' => 'Sustainable Recruitment Marketing B.V.',
    'kvk' => env('COMPANY_KVK'),
    'email' => env('COMPANY_EMAIL', 'team@sustainablejobs.com'),
    // Internationaal genoteerd: vanuit België moet +31 ervoor.
    'phone_international' => '+31 85 239 2040',
    'phone_href' => '+31852392040',
    'address' => [
        'street' => 'Brinklande 10',
        'postal_code' => '2641 RE',
        'city' => 'Pijnacker',
    ],
];
