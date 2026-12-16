<?php

declare(strict_types=1);

namespace LionsMantle\Verifalia\Auth;

use DateTimeImmutable;

/**
 * A Verifalia bearer token (JWT) and the claims the API documents.
 *
 * The signature is not verified: the token is only read by its own holder
 * to learn its expiry, user and MFA state. Verifalia verifies it server-side.
 */
final class BearerToken
{
    /**
     * @param string             $token       Raw JWT, sent as "Authorization: Bearer <token>"
     * @param string             $userId      Verifalia user ID (`sub` claim)
     * @param DateTimeImmutable  $expiresAt   Expiry (`exp` claim)
     * @param ?DateTimeImmutable $issuedAt    Issue time (`iat` claim), when present
     * @param list<string>       $mfaFactors  Second factors still required (`verifalia:mfa`), e.g. ["totp"]
     * @param list<string>       $permissions Effective permissions (`verifalia:permissions`)
     * @param ?string            $userType    Administrator, Standard or BrowserApp (`verifalia:user-type`)
     */
    public function __construct(
        public readonly string $token,
        public readonly string $userId,
        public readonly DateTimeImmutable $expiresAt,
        public readonly ?DateTimeImmutable $issuedAt = null,
        public readonly array $mfaFactors = [],
        public readonly array $permissions = [],
        public readonly ?string $userType = null,
    ) {
    }

    /**
     * Parse a raw JWT string.
     *
     * @throws \InvalidArgumentException When the string is not a JWT with `sub` and `exp`
     */
    public static function fromString(string $token): self
    {
        $token = trim($token);
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            throw new \InvalidArgumentException('Bearer token is not a JWT.');
        }

        $payload = json_decode(
            (string) base64_decode(strtr($parts[1], '-_', '+/'), true),
            true,
        );

        if (!is_array($payload) || !isset($payload['sub'], $payload['exp'])) {
            throw new \InvalidArgumentException('Bearer token is missing the sub/exp claims.');
        }

        return new self(
            token: $token,
            userId: (string) $payload['sub'],
            expiresAt: new DateTimeImmutable('@' . (int) $payload['exp']),
            issuedAt: isset($payload['iat']) ? new DateTimeImmutable('@' . (int) $payload['iat']) : null,
            mfaFactors: array_values((array) ($payload['verifalia:mfa'] ?? [])),
            permissions: array_values((array) ($payload['verifalia:permissions'] ?? [])),
            userType: $payload['verifalia:user-type'] ?? null,
        );
    }

    /**
     * Whether a second factor must be completed before the token is usable.
     */
    public function requiresMfa(): bool
    {
        return $this->mfaFactors !== [];
    }

    /**
     * Whether the token is expired (or will be within $leewaySeconds).
     */
    public function isExpired(int $leewaySeconds = 0, ?DateTimeImmutable $now = null): bool
    {
        $now ??= new DateTimeImmutable();

        return $this->expiresAt->getTimestamp() - $leewaySeconds <= $now->getTimestamp();
    }

    /**
     * Seconds until expiry (negative once expired).
     */
    public function secondsRemaining(?DateTimeImmutable $now = null): int
    {
        $now ??= new DateTimeImmutable();

        return $this->expiresAt->getTimestamp() - $now->getTimestamp();
    }

    /**
     * Total lifetime granted by Verifalia (exp - iat), when the token carries `iat`.
     */
    public function lifetimeSeconds(): ?int
    {
        return $this->issuedAt === null
            ? null
            : $this->expiresAt->getTimestamp() - $this->issuedAt->getTimestamp();
    }
}
