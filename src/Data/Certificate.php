<?php

declare(strict_types=1);

namespace LionsMantle\Verifalia\Data;

use DateTimeImmutable;

/**
 * An X.509 client certificate bound to a Verifalia user.
 */
final class Certificate
{
    /**
     * @param string            $id         Verifalia certificate ID
     * @param string            $subject    Certificate subject
     * @param string            $thumbprint Certificate hash
     * @param DateTimeImmutable $notBefore  Start of validity
     * @param DateTimeImmutable $notAfter   Expiry
     */
    public function __construct(
        public readonly string $id,
        public readonly string $subject,
        public readonly string $thumbprint,
        public readonly DateTimeImmutable $notBefore,
        public readonly DateTimeImmutable $notAfter,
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
            (string) $data['id'],
            (string) ($data['subject'] ?? ''),
            (string) ($data['thumbprint'] ?? ''),
            new DateTimeImmutable((string) $data['notBefore']),
            new DateTimeImmutable((string) $data['notAfter']),
        );
    }
}
