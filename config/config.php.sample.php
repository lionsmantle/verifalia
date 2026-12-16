<?php

/**
 * Local settings for the bin/ scripts. Copy to config/config.php (gitignored).
 */
return [
    // Method the bin scripts use: 'basic', 'bearer' or 'certificate'.
    'auth' => 'bearer',

    // Username is the default when prompting for a login.
    // Password is only used for 'basic' auth; leave it empty to be prompted instead.
    'username' => '',
    'password' => '',

    // Written by bin/get-token.php (raw JWT).
    'tokenFile' => __DIR__ . '/bearer-token.jwt',

    // Written by bin/setup-certificate.php (certificate + private key, one PEM).
    'certificateFile' => __DIR__ . '/client-certificate.pem',
    'certificatePassphrase' => null,
];
