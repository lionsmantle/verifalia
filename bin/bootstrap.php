<?php

/**
 * Shared setup for the bin/ demo scripts: autoloader, config and small CLI helpers.
 */

declare(strict_types=1);

use LionsMantle\Verifalia\Auth\BearerToken;
use LionsMantle\Verifalia\Requests\Auth\CreateTokenRequest;
use LionsMantle\Verifalia\Requests\Auth\VerifyTotpRequest;
use LionsMantle\Verifalia\VerifaliaConnector;

require dirname(__DIR__) . '/vendor/autoload.php';

$configFile = dirname(__DIR__) . '/config/config.php';

if (!is_file($configFile)) {
    fwrite(STDERR, "Missing config/config.php - copy config/config.php.sample.php and edit it.\n");
    exit(1);
}

$config = require $configFile;

// Print failures as one readable line instead of a stack trace.
set_exception_handler(function (Throwable $e): void {
    $message = $e->getMessage();

    if ($e instanceof Saloon\Exceptions\Request\RequestException) {
        $problem = json_decode($e->getResponse()->body(), true);
        $message = 'HTTP ' . $e->getResponse()->status() . ': ' . ($problem['detail'] ?? $problem['title'] ?? $e->getResponse()->body());
    }

    fwrite(STDERR, 'Error: ' . $message . "\n");
    exit(1);
});

/**
 * Build a connector for the auth method selected in config ('basic', 'bearer' or 'certificate').
 *
 * @param array<string, mixed> $config
 */
function connectorFromConfig(array $config, ?string $method = null): VerifaliaConnector
{
    $method ??= $config['auth'];

    return match ($method) {
        'basic' => VerifaliaConnector::fromBasicAuth(
            $config['username'] ?: prompt('Username'),
            $config['password'] ?: prompt('Password', hidden: true),
        ),
        'bearer' => VerifaliaConnector::fromBearerToken(loadToken($config)->token),
        'certificate' => VerifaliaConnector::fromCertificate(
            $config['certificateFile'],
            $config['certificatePassphrase'] ?? null,
        ),
        default => throw new InvalidArgumentException("Unknown auth method '{$method}'"),
    };
}

/**
 * Read the stored bearer token, failing with a hint when it is missing or expired.
 *
 * @param array<string, mixed> $config
 */
function loadToken(array $config): BearerToken
{
    if (!is_readable($config['tokenFile'])) {
        throw new RuntimeException('No bearer token stored. Run: php -f bin/get-token.php');
    }

    $token = BearerToken::fromString((string) file_get_contents($config['tokenFile']));

    if ($token->isExpired()) {
        throw new RuntimeException('Stored bearer token expired at ' . $token->expiresAt->format(DATE_RFC2822) . '. Run: php -f bin/get-token.php');
    }

    return $token;
}

/**
 * Interactive login: username + password, then TOTP if the account has MFA.
 * Credentials are only held in memory for this call.
 *
 * @param array<string, mixed> $config
 */
function login(array $config): BearerToken
{
    $username = prompt('Verifalia username', default: (string) ($config['username'] ?? ''));
    $password = ($config['password'] ?? '') ?: prompt('Password', hidden: true);

    $token = (new VerifaliaConnector())->send(new CreateTokenRequest($username, $password))->dto();

    if ($token->requiresMfa()) {
        if (!in_array('totp', $token->mfaFactors, true)) {
            throw new RuntimeException('Unsupported MFA factors: ' . implode(', ', $token->mfaFactors));
        }

        $passCode = prompt('TOTP code from your authenticator app');
        $token = VerifaliaConnector::fromBearerToken($token->token)
            ->send(new VerifyTotpRequest($passCode))
            ->dto();
    }

    return $token;
}

/**
 * Prompt on the terminal; hidden input disables echo (for passwords).
 */
function prompt(string $label, bool $hidden = false, string $default = ''): string
{
    echo $label . ($default !== '' ? " [{$default}]" : '') . ': ';

    $tty = stream_isatty(STDIN);

    if ($hidden && $tty) {
        shell_exec('stty -echo');
    }

    $value = trim((string) fgets(STDIN));

    if ($hidden && $tty) {
        shell_exec('stty echo');
        echo "\n";
    }

    return $value !== '' ? $value : $default;
}

/**
 * Write a secret file readable only by the current user.
 */
function savePrivateFile(string $path, string $contents): void
{
    $old = umask(0077);
    file_put_contents($path, $contents);
    umask($old);
    chmod($path, 0600);
}

/**
 * Human-readable duration, e.g. "1d 2h 3m 4s".
 */
function formatDuration(int $seconds): string
{
    $sign = $seconds < 0 ? '-' : '';
    $seconds = abs($seconds);
    $parts = [];

    foreach (['d' => 86400, 'h' => 3600, 'm' => 60, 's' => 1] as $unit => $size) {
        if ($seconds >= $size || ($unit === 's' && $parts === [])) {
            $parts[] = intdiv($seconds, $size) . $unit;
            $seconds %= $size;
        }
    }

    return $sign . implode(' ', $parts);
}

/**
 * Print a bearer token's identity and lifetime.
 */
function describeToken(BearerToken $token): void
{
    echo "  User ID:    {$token->userId}\n";
    echo '  User type:  ' . ($token->userType ?? 'n/a') . "\n";
    echo '  Issued:     ' . ($token->issuedAt?->format(DATE_RFC2822) ?? 'n/a (no iat claim)') . "\n";
    echo '  Expires:    ' . $token->expiresAt->format(DATE_RFC2822) . "\n";
    echo '  Lifetime:   ' . ($token->lifetimeSeconds() !== null ? formatDuration($token->lifetimeSeconds()) : 'n/a') . "\n";
    echo '  Remaining:  ' . formatDuration($token->secondsRemaining()) . "\n";
    echo '  Permissions: ' . ($token->permissions === [] ? 'n/a' : implode(', ', $token->permissions)) . "\n";
}
