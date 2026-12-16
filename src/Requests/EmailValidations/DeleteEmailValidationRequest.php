<?php

declare(strict_types=1);

namespace LionsMantle\Verifalia\Requests\EmailValidations;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * DELETE /email-validations/{id} - delete a completed job and its data.
 */
class DeleteEmailValidationRequest extends Request
{
    protected Method $method = Method::DELETE;

    /**
     * @param string $id Job ID
     */
    public function __construct(
        protected readonly string $id,
    ) {
    }

    /**
     * Endpoint path.
     */
    public function resolveEndpoint(): string
    {
        return '/email-validations/' . rawurlencode($this->id);
    }
}
