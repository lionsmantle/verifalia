<?php

declare(strict_types=1);

namespace LionsMantle\Verifalia\Requests\Credits;

use LionsMantle\Verifalia\Data\CreditsBalance;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * GET /credits/balance - requires the credits:read-balance permission.
 */
class GetCreditsBalanceRequest extends Request
{
    protected Method $method = Method::GET;

    /**
     * Endpoint path.
     */
    public function resolveEndpoint(): string
    {
        return '/credits/balance';
    }

    /**
     * Map the balance.
     */
    public function createDtoFromResponse(Response $response): CreditsBalance
    {
        return CreditsBalance::fromArray($response->json());
    }
}
