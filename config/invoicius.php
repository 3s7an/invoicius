<?php

declare(strict_types=1);

return [
    // Path to a list of trusted certificates for the company registers, if the one built into PHP is outdated.
    'company_register_ca_bundle' => env('COMPANY_REGISTER_CA_BUNDLE'),
];
