<?php

use Saloon\RateLimitPlugin\Stores\MemoryStore;

/*
 * MemoryStore keeps limiter state in a static array; reset it so one test's
 * 429 cannot throttle the next.
 */
uses()->beforeEach(fn () => MemoryStore::clear())->in(__DIR__);

/**
 * Build an unsigned JWT with the given claims (signature is never checked client-side).
 *
 * @param array<string, mixed> $claims
 */
function makeJwt(array $claims): string
{
    $encode = fn (array $part): string => rtrim(strtr(base64_encode(json_encode($part)), '+/', '-_'), '=');

    return $encode(['alg' => 'HS256', 'typ' => 'JWT']) . '.' . $encode($claims) . '.signature';
}
