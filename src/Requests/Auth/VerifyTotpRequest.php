<?php

declare(strict_types=1);

namespace LionsMantle\Verifalia\Requests\Auth;

use LionsMantle\Verifalia\Auth\BearerToken;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * POST /auth/totp/verifications - complete MFA with a TOTP pass code.
 *
 * Send through a connector authenticated with the partial (MFA-pending)
 * bearer token; the response carries the final bearer token.
 */
class VerifyTotpRequest extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param string $passCode Current 6-digit code from the authenticator app
     */
    public function __construct(
        protected readonly string $passCode,
    ) {
    }

    /**
     * Endpoint path.
     */
    public function resolveEndpoint(): string
    {
        return '/auth/totp/verifications';
    }

    /**
     * Pass code payload.
     *
     * @return array<string, string>
     */
    protected function defaultBody(): array
    {
        return ['passCode' => $this->passCode];
    }

    /**
     * Parse the returned JWT.
     */
    public function createDtoFromResponse(Response $response): BearerToken
    {
        return BearerToken::fromString((string) $response->json('accessToken'));
    }
}
