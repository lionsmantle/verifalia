<?php

declare(strict_types=1);

namespace LionsMantle\Verifalia\Requests\EmailValidations;

use LionsMantle\Verifalia\Data\Job;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * POST /email-validations - submit a verification job.
 *
 * Returns 200 with results when the job finishes quickly, otherwise 202
 * with an in-progress snapshot; poll GetEmailValidationRequest until completed.
 */
class CreateEmailValidationRequest extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param list<string|array{inputData: string, custom?: string}> $entries Addresses, or entry hashes with custom data
     * @param array<string, mixed> $options  Extra job fields: quality, priority, deduplication, name, retention, callback, captcha
     * @param int                  $waitTime Milliseconds the API may wait for completion (0-30000)
     */
    public function __construct(
        protected readonly array $entries,
        protected readonly array $options = [],
        protected readonly int $waitTime = 0,
    ) {
        if ($entries === []) {
            throw new \InvalidArgumentException('At least one entry is required.');
        }
    }

    /**
     * Endpoint path.
     */
    public function resolveEndpoint(): string
    {
        return '/email-validations';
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
     * Job payload.
     *
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        $entries = array_map(
            fn (string|array $entry): array => is_string($entry) ? ['inputData' => $entry] : $entry,
            $this->entries,
        );

        return ['entries' => $entries] + $this->options;
    }

    /**
     * Map the job snapshot.
     */
    public function createDtoFromResponse(Response $response): Job
    {
        return Job::fromArray($response->json());
    }
}
