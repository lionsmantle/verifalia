<?php

declare(strict_types=1);

namespace LionsMantle\Verifalia\Data;

/**
 * Account credit balance.
 */
final class CreditsBalance
{
    /**
     * @param float   $creditPacks        Non-expiring credits
     * @param ?float  $freeCredits        Free daily credits, where the plan has them
     * @param ?string $freeCreditsResetIn Time until daily credits reset (hh:mm:ss)
     */
    public function __construct(
        public readonly float $creditPacks,
        public readonly ?float $freeCredits = null,
        public readonly ?string $freeCreditsResetIn = null,
    ) {
    }

    /**
     * Build from the API JSON.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (float) ($data['creditPacks'] ?? 0),
            isset($data['freeCredits']) ? (float) $data['freeCredits'] : null,
            $data['freeCreditsResetIn'] ?? null,
        );
    }
}
