<?php

/**
 * Test every configured auth method and report how long each credential lasts.
 *
 * - basic:       only if username + password are set in config
 * - bearer:      the stored token from bin/get-token.php
 * - certificate: the stored PEM from bin/setup-certificate.php
 *
 * Usage: php -f bin/check-auth.php
 */

declare(strict_types=1);

use LionsMantle\Verifalia\Auth\BearerToken;
use LionsMantle\Verifalia\Auth\ClientCertificate;
use LionsMantle\Verifalia\Requests\Credits\GetCreditsBalanceRequest;
use LionsMantle\Verifalia\VerifaliaConnector;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Exceptions\Request\Statuses\ForbiddenException;

require __DIR__ . '/bootstrap.php';

/**
 * Send one cheap request and print the outcome.
 */
function probe(VerifaliaConnector $api): void
{
    try {
        $balance = $api->send(new GetCreditsBalanceRequest())->dto();
        echo "  Result:     OK (credit packs: {$balance->creditPacks})\n";
    } catch (ForbiddenException) {
        echo "  Result:     OK - authenticated, but lacks credits:read-balance\n";
    } catch (RequestException $e) {
        echo '  Result:     FAILED - HTTP ' . $e->getResponse()->status() . "\n";
    } catch (Throwable $e) {
        echo '  Result:     FAILED - ' . $e->getMessage() . "\n";
    }
}

echo "Basic auth\n";
if (($config['username'] ?? '') !== '' && ($config['password'] ?? '') !== '') {
    echo "  Lifetime:   until the password is changed\n";
    probe(VerifaliaConnector::fromBasicAuth($config['username'], $config['password']));
} else {
    echo "  Skipped (no username/password in config)\n";
}

echo "\nBearer token ({$config['tokenFile']})\n";
if (is_readable($config['tokenFile'])) {
    $token = BearerToken::fromString((string) file_get_contents($config['tokenFile']));
    describeToken($token);
    $token->isExpired()
        ? print("  Result:     EXPIRED - run php -f bin/get-token.php\n")
        : probe(VerifaliaConnector::fromBearerToken($token->token));
} else {
    echo "  Skipped (run php -f bin/get-token.php)\n";
}

echo "\nClient certificate ({$config['certificateFile']})\n";
if (is_readable($config['certificateFile'])) {
    $certificate = ClientCertificate::fromCombinedPem((string) file_get_contents($config['certificateFile']));
    $remaining = $certificate->expiresAt()->getTimestamp() - time();
    echo "  Thumbprint: {$certificate->thumbprint()}\n";
    echo '  Expires:    ' . $certificate->expiresAt()->format(DATE_RFC2822) . "\n";
    echo '  Remaining:  ' . formatDuration($remaining) . "\n";
    probe(VerifaliaConnector::fromCertificate($config['certificateFile'], $config['certificatePassphrase'] ?? null));
} else {
    echo "  Skipped (run php -f bin/setup-certificate.php)\n";
}
