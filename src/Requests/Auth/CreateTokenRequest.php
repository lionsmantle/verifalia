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
 * POST /auth/tokens - exchange a username and password for a bearer token.
 *
 * Send through an unauthenticated connector. If the returned token
 * requiresMfa(), complete it with VerifyTotpRequest.
 */
class CreateTokenRequest extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param string $username Verifalia username
     * @param string $password Verifalia password
     */
    public function __construct(
        protected readonly string $username,
        #[\SensitiveParameter] protected readonly string $password,
    ) {
    }

    /**
     * Endpoint path.
     */
    public function resolveEndpoint(): string
    {
        return '/auth/tokens';
    }

    /**
     * Credentials payload.
     *
     * @return array<string, string>
     */
    protected function defaultBody(): array
    {
        return ['username' => $this->username, 'password' => $this->password];
    }

    /**
     * Parse the returned JWT.
     */
    public function createDtoFromResponse(Response $response): BearerToken
    {
        return BearerToken::fromString((string) $response->json('accessToken'));
    }
}
