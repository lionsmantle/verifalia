<?php

declare(strict_types=1);

namespace LionsMantle\Verifalia\Requests\EmailValidations;

use LionsMantle\Verifalia\Data\Job;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * GET /email-validations/{id} - job snapshot (202 while still in progress).
 */
class GetEmailValidationRequest extends Request
{
    protected Method $method = Method::GET;

    /**
     * @param string $id       Job ID
     * @param int    $waitTime Milliseconds the API may wait for completion (0-30000)
     */
    public function __construct(
        protected readonly string $id,
        protected readonly int $waitTime = 0,
    ) {
    }

    /**
     * Endpoint path.
     */
    public function resolveEndpoint(): string
    {
        return '/email-validations/' . rawurlencode($this->id);
    }

    /**
     * Wait time query parameter.
     *
     * @return array<string, int>
     */
    protected function defaultQuery(): array
    {
        return $this->waitTime > 0 ? ['waitTime' => min($this->waitTime, 30000)] : [];
    }

    /**
     * Map the job snapshot.
     */
    public function createDtoFromResponse(Response $response): Job
    {
        return Job::fromArray($response->json());
    }
}
