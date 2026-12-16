<?php

/**
 * Log in once and store a bearer token, so no password is kept on disk.
 *
 * Prompts for username, password (and TOTP if MFA is on), then writes the
 * JWT to config 'tokenFile' (mode 0600) and prints its lifetime.
 * Verifalia has no refresh tokens: run this again when the token expires.
 *
 * Usage: php -f bin/get-token.php
 */

declare(strict_types=1);

use Saloon\Exceptions\Request\Statuses\UnauthorizedException;

require __DIR__ . '/bootstrap.php';

try {
    $token = login($config);
} catch (UnauthorizedException) {
    fwrite(STDERR, "Login failed: wrong username, password or TOTP code.\n");
    exit(1);
}

savePrivateFile($config['tokenFile'], $token->token);

echo "\nBearer token saved to {$config['tokenFile']}\n";
describeToken($token);
echo "\nSet 'auth' => 'bearer' in config/config.php to use it.\n";
