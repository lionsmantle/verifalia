<h1 align="center">Verifalia for PHP</h1>

<p align="center">
  <a href="https://packagist.org/packages/lionsmantle/verifalia"><img src="https://img.shields.io/packagist/v/lionsmantle/verifalia?style=flat-square" alt="Packagist version"></a>
  <a href="https://packagist.org/packages/lionsmantle/verifalia"><img src="https://img.shields.io/packagist/dependency-v/lionsmantle/verifalia/php?style=flat-square" alt="PHP version"></a>
  <a href="LICENSE"><img src="https://img.shields.io/github/license/lionsmantle/verifalia?style=flat-square" alt="License"></a>
</p>

<p align="center"><strong>A small <a href="https://docs.saloon.dev">Saloon</a> client for the <a href="https://verifalia.com/developers">Verifalia</a> email verification API, with first-class support for credentials you don't have to keep lying around.</strong></p>

---

## Features

- **Three auth methods** — HTTP Basic, bearer tokens (JWT, with TOTP MFA) and TLS mutual auth with an X.509 client certificate
- **No password at runtime** — log in once, store a 24-hour bearer token or a client certificate, and keep the password out of your app
- **Built-in rate limiting** — stays under Verifalia's 18 requests/second and transparently waits out `429` responses
- **Long-polling safe** — the client timeout (45s) sits above Verifalia's maximum `waitTime` (30s)
- **Typed errors** — `401`, `402` (out of credits), `403` (missing permission) and friends throw Saloon's typed exceptions
- **Typed results** — jobs, entries, credit balances, tokens and certificates map to small readonly objects
- **Never reads env or files itself** — credentials are passed in; where you store them is up to you

## Installation

```bash
composer require lionsmantle/verifalia
```

Requires PHP 8.2+ with the `openssl` extension.

## Quick Start

```php
use LionsMantle\Verifalia\VerifaliaConnector;
use LionsMantle\Verifalia\Requests\EmailValidations\CreateEmailValidationRequest;
use LionsMantle\Verifalia\Requests\EmailValidations\GetEmailValidationRequest;

$verifalia = VerifaliaConnector::fromBearerToken($token);

// Submit, letting the API wait up to 30s for completion.
$job = $verifalia->send(new CreateEmailValidationRequest(['someone@example.com'], waitTime: 30000))->dto();

while (! $job->isCompleted()) {
    $job = $verifalia->send(new GetEmailValidationRequest($job->id, waitTime: 30000))->dto();
}

// allEntries() follows the entries cursor, so large jobs come back complete.
foreach ($verifalia->allEntries($job) as $entry) {
    echo "{$entry->inputData}: {$entry->classification} ({$entry->status})\n";
}
```

## Authentication

| Method | Create with | What your app stores | Lifetime |
|--------|-------------|----------------------|----------|
| HTTP Basic | `VerifaliaConnector::fromBasicAuth($user, $pass)` | Username + password | Until the password changes |
| Bearer token | `VerifaliaConnector::fromBearerToken($jwt)` | A JWT | 24 hours, no refresh token |
| Client certificate | `VerifaliaConnector::fromCertificate($pemPath, $passphrase)` | Certificate + private key PEM | Your choice (the certificate's validity) |

> [!NOTE]
> Client certificate (mTLS) auth requires a paid Verifalia plan. On the free plan, uploading a certificate returns `402`.

Use a dedicated **standard user** with only the permissions you need, not your root account. Certificate connectors automatically use the `api-cca.verifalia.com` endpoint that mTLS requires.

### Getting a bearer token

```php
use LionsMantle\Verifalia\Requests\Auth\CreateTokenRequest;
use LionsMantle\Verifalia\Requests\Auth\VerifyTotpRequest;

$token = (new VerifaliaConnector())->send(new CreateTokenRequest($username, $password))->dto();

if ($token->requiresMfa()) {
    $token = VerifaliaConnector::fromBearerToken($token->token)
        ->send(new VerifyTotpRequest($totpCode))
        ->dto();
}

$token->token;      // the JWT to store
$token->expiresAt;  // DateTimeImmutable
$token->isExpired(leewaySeconds: 300);
```

### Setting up a client certificate

```php
use LionsMantle\Verifalia\Auth\ClientCertificate;
use LionsMantle\Verifalia\Requests\Users\UploadCertificateRequest;

$certificate = ClientCertificate::generate('my-app', days: 365); // includes the required clientAuth usage

VerifaliaConnector::fromBearerToken($token->token)
    ->send(new UploadCertificateRequest($token->userId, $certificate->certificatePem)); // public part only

file_put_contents('/secure/path/verifalia.pem', $certificate->combinedPem());
$verifalia = VerifaliaConnector::fromCertificate('/secure/path/verifalia.pem');
```

## Requests

| Request | Endpoint | Returns (`->dto()`) |
|---------|----------|---------------------|
| `CreateTokenRequest` | `POST /auth/tokens` | `BearerToken` |
| `VerifyTotpRequest` | `POST /auth/totp/verifications` | `BearerToken` |
| `GetCreditsBalanceRequest` | `GET /credits/balance` | `CreditsBalance` |
| `CreateEmailValidationRequest` | `POST /email-validations` | `Job` |
| `GetEmailValidationRequest` | `GET /email-validations/{id}` | `Job` |
| `ListEmailValidationEntriesRequest` | `GET /email-validations/{id}/entries` | `EntriesPage` |
| `DeleteEmailValidationRequest` | `DELETE /email-validations/{id}` | — |
| `UploadCertificateRequest` | `POST /users/{id}/certificates` | `Certificate` |
| `ListCertificatesRequest` | `GET /users/{id}/certificates` | `list<Certificate>` |
| `DeleteCertificateRequest` | `DELETE /users/{id}/certificates/{certId}` | — |

> [!IMPORTANT]
> Map results back to your records with `custom` (or `inputData`), not `index`. Verifalia has been observed returning `index: 0` for every entry.

`CreateEmailValidationRequest` accepts plain addresses or entry arrays (`['inputData' => ..., 'custom' => 'your-row-id']`), plus any job options from the [Verifalia docs](https://verifalia.com/developers/email-verifications/creating-jobs) (`quality`, `deduplication`, `retention`, `callback`, ...).

## Error Handling

```php
use Saloon\Exceptions\Request\Statuses\PaymentRequiredException;
use Saloon\Exceptions\Request\Statuses\UnauthorizedException;

try {
    $job = $verifalia->send($request)->dto();
} catch (UnauthorizedException) {
    // bad or expired credentials
} catch (PaymentRequiredException) {
    // out of credits, or feature not on your plan
}
```

## Demo Scripts

The `bin/` folder (repository only, not installed by Composer) has runnable examples. Copy `config/config.php.sample.php` to `config/config.php`, then:

```bash
php -f bin/get-token.php                          # log in, store a bearer token
php -f bin/setup-certificate.php -- --days=365    # generate, upload and test a client certificate
php -f bin/check-auth.php                         # test each auth method and show remaining lifetime
php -f bin/verify.php -- someone@example.com      # verify addresses
```

## Testing

```bash
composer install
composer test
```

## License

[MIT](LICENSE) © LionsMantle
