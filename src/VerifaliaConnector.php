<?php

declare(strict_types=1);

namespace LionsMantle\Verifalia;

use LionsMantle\Verifalia\Data\Job;
use LionsMantle\Verifalia\Data\JobEntry;
use LionsMantle\Verifalia\Requests\EmailValidations\ListEmailValidationEntriesRequest;
use Saloon\Contracts\Authenticator;
use Saloon\Http\Auth\BasicAuthenticator;
use Saloon\Http\Auth\CertificateAuthenticator;
use Saloon\Http\Auth\TokenAuthenticator;
use Saloon\Http\Connector;
use Saloon\Http\Response;
use Saloon\RateLimitPlugin\Contracts\RateLimitStore;
use Saloon\RateLimitPlugin\Helpers\RetryAfterHelper;
use Saloon\RateLimitPlugin\Limit;
use Saloon\RateLimitPlugin\Stores\MemoryStore;
use Saloon\RateLimitPlugin\Traits\HasRateLimits;
use Saloon\Traits\Plugins\AlwaysThrowOnErrors;
use Saloon\Traits\Plugins\HasTimeout;

/**
 * Connector for the Verifalia REST API (v2.7).
 *
 * Supports the three authentication methods Verifalia offers:
 * HTTP Basic Auth, bearer tokens (JWT) and TLS mutual authentication
 * with an X.509 client certificate. Pass no authenticator to call the
 * unauthenticated endpoints (e.g. requesting a bearer token).
 *
 * Errors throw Saloon's typed exceptions (AlwaysThrowOnErrors):
 * 401 UnauthorizedException, 402 PaymentRequiredException (out of credits),
 * 403 ForbiddenException (missing permission), 429 TooManyRequestsException.
 */
class VerifaliaConnector extends Connector
{
    use AlwaysThrowOnErrors;
    use HasRateLimits;
    use HasTimeout;

    /** Base URL for username/password and bearer authentication. */
    public const BASE_URL = 'https://api.verifalia.com/v2.7';

    /** Base URL required for TLS mutual (client certificate) authentication. */
    public const CERTIFICATE_BASE_URL = 'https://api-cca.verifalia.com/v2.7';

    /**
     * Seconds to wait for a response. Must exceed the API's maximum waitTime (30s),
     * or a long-polling request times out client-side before Verifalia answers.
     */
    protected int $requestTimeout = 45;

    /**
     * @param Authenticator|null $authenticator Saloon authenticator, or null for unauthenticated calls
     */
    public function __construct(?Authenticator $authenticator = null)
    {
        if ($authenticator !== null) {
            $this->authenticate($authenticator);
        }
    }

    /**
     * Authenticate every request with a Verifalia username and password.
     */
    public static function fromBasicAuth(string $username, string $password): self
    {
        return new self(new BasicAuthenticator($username, $password));
    }

    /**
     * Authenticate with a bearer token obtained from CreateTokenRequest.
     */
    public static function fromBearerToken(string $token): self
    {
        return new self(new TokenAuthenticator($token));
    }

    /**
     * Authenticate with an X.509 client certificate (TLS mutual authentication).
     *
     * @param string      $pemPath    PEM file containing both the certificate and its private key
     * @param string|null $passphrase Passphrase of the private key, if encrypted
     */
    public static function fromCertificate(string $pemPath, ?string $passphrase = null): self
    {
        if (!is_readable($pemPath)) {
            throw new \InvalidArgumentException("Client certificate not readable: {$pemPath}");
        }

        return new self(new CertificateAuthenticator($pemPath, $passphrase));
    }

    /**
     * mTLS clients must use the dedicated "cca" endpoint.
     */
    public function resolveBaseUrl(): string
    {
        return $this->getAuthenticator() instanceof CertificateAuthenticator
            ? self::CERTIFICATE_BASE_URL
            : self::BASE_URL;
    }

    /**
     * Default headers for every request.
     *
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        return ['Accept' => 'application/json'];
    }

    /**
     * Verifalia allows 18 requests/second per IP (burst 45); stay under the sustained rate.
     *
     * @return array<Limit>
     */
    protected function resolveLimits(): array
    {
        return [Limit::allow(18)->everySeconds(1)->sleep()];
    }

    /**
     * ponytail: in-process store, swap for a shared store if several processes share one IP.
     */
    protected function resolveRateLimitStore(): RateLimitStore
    {
        return new MemoryStore();
    }

    /**
     * Wait (rather than fail) after a 429 and resend, so callers never see transient throttling.
     *
     * ponytail: retries are unbounded; add a retry cap if another process can saturate the IP's quota.
     */
    protected function getTooManyAttemptsLimiter(): ?Limit
    {
        return Limit::custom($this->handleTooManyAttempts(...))->sleep();
    }

    /**
     * Release after Retry-After, or 1s since the API limit is per second.
     * Out-of-credits is a 402, so a 429 is always a transient rate limit here.
     */
    protected function handleTooManyAttempts(Response $response, Limit $limit): void
    {
        if ($response->status() !== 429) {
            return;
        }

        $limit->exceeded(
            releaseInSeconds: RetryAfterHelper::parse($response->header('Retry-After')) ?? 1,
        );
    }

    /**
     * Every entry of a completed job, following the entries cursor past the first page.
     *
     * @return list<JobEntry>
     */
    public function allEntries(Job $job): array
    {
        $entries = $job->entries;
        $truncated = $job->entriesTruncated;
        $cursor = $job->entriesCursor;

        while ($truncated && $cursor !== null) {
            $page = $this->send(new ListEmailValidationEntriesRequest($job->id, $cursor))->dto();
            array_push($entries, ...$page->entries);
            $truncated = $page->isTruncated;
            $cursor = $page->cursor;
        }

        return $entries;
    }
}
