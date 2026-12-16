<?php

declare(strict_types=1);

namespace LionsMantle\Verifalia\Requests\Users;

use LionsMantle\Verifalia\Data\Certificate;
use Saloon\Contracts\Body\HasBody;
use Saloon\Data\MultipartValue;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasMultipartBody;

/**
 * POST /users/{user-id}/certificates - bind a client certificate to a user.
 *
 * Upload the public certificate only, never the private key.
 */
class UploadCertificateRequest extends Request implements HasBody
{
    use HasMultipartBody;

    protected Method $method = Method::POST;

    /**
     * @param string $userId         Verifalia user ID
     * @param string $certificatePem Public certificate (PEM)
     */
    public function __construct(
        protected readonly string $userId,
        protected readonly string $certificatePem,
    ) {
        if (str_contains($certificatePem, 'PRIVATE KEY')) {
            throw new \InvalidArgumentException('Refusing to upload a private key; pass the public certificate only.');
        }
    }

    /**
     * Endpoint path.
     */
    public function resolveEndpoint(): string
    {
        return '/users/' . rawurlencode($this->userId) . '/certificates';
    }

    /**
     * Certificate file part.
     *
     * @return list<MultipartValue>
     */
    protected function defaultBody(): array
    {
        return [
            new MultipartValue('certificate', $this->certificatePem, 'certificate.pem', ['Content-Type' => 'application/x-pem-file']),
        ];
    }

    /**
     * Map the bound certificate.
     */
    public function createDtoFromResponse(Response $response): Certificate
    {
        return Certificate::fromArray($response->json());
    }
}
