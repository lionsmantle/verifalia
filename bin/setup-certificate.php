<?php

/**
 * Create an X.509 client certificate and bind it to a Verifalia user for mTLS.
 *
 * 1. Authenticates (stored bearer token if still valid, otherwise interactive login).
 * 2. Generates a private key + self-signed certificate with the clientAuth EKU.
 * 3. Uploads the public certificate to /users/{id}/certificates.
 * 4. Stores certificate + key in config 'certificateFile' (mode 0600).
 * 5. Tests an mTLS request against the cca endpoint.
 *
 * Usage: php -f bin/setup-certificate.php -- [--days=365] [--cn=NAME] [--user-id=ID] [--force]
 *   --user-id  bind to another user (needs an administrator login); default is yourself
 *   --force    replace an existing certificate file
 */

declare(strict_types=1);

use LionsMantle\Verifalia\Auth\ClientCertificate;
use LionsMantle\Verifalia\Requests\Credits\GetCreditsBalanceRequest;
use LionsMantle\Verifalia\Requests\Users\UploadCertificateRequest;
use LionsMantle\Verifalia\VerifaliaConnector;
use Saloon\Exceptions\Request\Statuses\ForbiddenException;

require __DIR__ . '/bootstrap.php';

$options = getopt('', ['days:', 'cn:', 'user-id:', 'force']);
$days = (int) ($options['days'] ?? 365);
$commonName = $options['cn'] ?? 'verifalia-api-' . gethostname();
$pemFile = $config['certificateFile'];

if (is_file($pemFile) && !isset($options['force'])) {
    fwrite(STDERR, "{$pemFile} already exists. Use --force to replace it.\n");
    exit(1);
}

// 1. Authenticate.
try {
    $token = loadToken($config);
    echo "Using stored bearer token for user {$token->userId}\n";
} catch (RuntimeException) {
    $token = login($config);
}

$userId = $options['user-id'] ?? $token->userId;
$api = VerifaliaConnector::fromBearerToken($token->token);

// 2. Generate.
echo "Generating certificate CN={$commonName}, valid {$days} days...\n";
$certificate = ClientCertificate::generate($commonName, $days);

// 3. Upload public certificate only.
try {
    $bound = $api->send(new UploadCertificateRequest($userId, $certificate->certificatePem))->dto();
} catch (ForbiddenException) {
    fwrite(STDERR, "Upload refused (403). The user needs the users:write-auth-methods:own permission,\n"
        . "or log in as an administrator and pass --user-id. Nothing was saved.\n");
    exit(1);
}

// 4. Store certificate + key.
savePrivateFile($pemFile, $certificate->combinedPem());

echo "\nCertificate bound to user {$userId}\n";
echo "  Verifalia ID: {$bound->id}\n";
echo "  Thumbprint:   {$certificate->thumbprint()}\n";
echo '  Valid until:  ' . $bound->notAfter->format(DATE_RFC2822) . "\n";
echo '  Lifetime:     ' . formatDuration($bound->notAfter->getTimestamp() - $bound->notBefore->getTimestamp()) . "\n";
echo "  Saved to:     {$pemFile}\n";

// 5. Test mTLS.
echo "\nTesting mTLS against " . VerifaliaConnector::CERTIFICATE_BASE_URL . "...\n";

try {
    $balance = VerifaliaConnector::fromCertificate($pemFile)->send(new GetCreditsBalanceRequest())->dto();
    echo "  OK - credit packs: {$balance->creditPacks}\n";
} catch (ForbiddenException) {
    echo "  OK - authenticated (user lacks credits:read-balance, so balance not shown)\n";
}

echo "\nSet 'auth' => 'certificate' in config/config.php to use it.\n";
