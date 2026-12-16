<?php

declare(strict_types=1);

namespace LionsMantle\Verifalia\Requests\Users;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * DELETE /users/{user-id}/certificates/{certificate-id} - revoke a client certificate.
 */
class DeleteCertificateRequest extends Request
{
    protected Method $method = Method::DELETE;

    /**
     * @param string $userId        Verifalia user ID
     * @param string $certificateId Verifalia certificate ID
     */
    public function __construct(
        protected readonly string $userId,
        protected readonly string $certificateId,
    ) {
    }

    /**
     * Endpoint path.
     */
    public function resolveEndpoint(): string
    {
        return '/users/' . rawurlencode($this->userId) . '/certificates/' . rawurlencode($this->certificateId);
    }
}
