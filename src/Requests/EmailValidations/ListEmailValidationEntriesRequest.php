<?php

declare(strict_types=1);

namespace LionsMantle\Verifalia\Requests\EmailValidations;

use LionsMantle\Verifalia\Data\EntriesPage;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * GET /email-validations/{id}/entries - one page of a job's entries.
 *
 * Pass the cursor from a previous page (Job::$entriesCursor or
 * EntriesPage::$cursor) to get the next one. To collect everything,
 * use VerifaliaConnector::allEntries().
 */
class ListEmailValidationEntriesRequest extends Request
{
    protected Method $method = Method::GET;

    /**
     * @param string  $id     Job ID
     * @param ?string $cursor Cursor from the previous page; null for the first page
     * @param ?int    $limit  Maximum entries per page
     */
    public function __construct(
        protected readonly string $id,
        protected readonly ?string $cursor = null,
        protected readonly ?int $limit = null,
    ) {
    }

    /**
     * Endpoint path.
     */
    public function resolveEndpoint(): string
    {
        return '/email-validations/' . rawurlencode($this->id) . '/entries';
    }

    /**
     * Cursor and page size.
     *
     * @return array<string, string|int>
     */
    protected function defaultQuery(): array
    {
        return array_filter(['cursor' => $this->cursor, 'limit' => $this->limit], fn ($value) => $value !== null);
    }

    /**
     * Map the page.
     */
    public function createDtoFromResponse(Response $response): EntriesPage
    {
        return EntriesPage::fromArray($response->json());
    }
}
