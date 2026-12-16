<?php

declare(strict_types=1);

namespace LionsMantle\Verifalia\Requests\Users;

use LionsMantle\Verifalia\Data\Certificate;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * GET /users/{user-id}/certificates - client certificates bound to a user.
 *
 * ponytail: first page only; add cursor paging if a user ever has more certs than one page.
 */
class ListCertificatesRequest extends Request
{
    protected Method $method = Method::GET;

    /**
     * @param string $userId Verifalia user ID (BearerToken::$userId for yourself)
     */
    public function __construct(
        protected readonly string $userId,
    ) {
    }

    /**
     * Endpoint path.
     */
    public function resolveEndpoint(): string
    {
        return '/users/' . rawurlencode($this->userId) . '/certificates';
    }

    /**
     * Map the certificate list.
     *
     * @return list<Certificate>
     */
    public function createDtoFromResponse(Response $response): array
    {
        return array_map(Certificate::fromArray(...), $response->json('data') ?? []);
    }
}
