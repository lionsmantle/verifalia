<?php

use LionsMantle\Verifalia\Auth\BearerToken;

it('reads the documented claims', function () {
    $token = BearerToken::fromString(makeJwt([
        'sub' => 'user-1',
        'iat' => 1_700_000_000,
        'exp' => 1_700_003_600,
        'verifalia:permissions' => ['email-verifications:*:own'],
        'verifalia:user-type' => 'Standard',
    ]));

    expect($token->userId)->toBe('user-1')
        ->and($token->expiresAt->getTimestamp())->toBe(1_700_003_600)
        ->and($token->lifetimeSeconds())->toBe(3600)
        ->and($token->permissions)->toBe(['email-verifications:*:own'])
        ->and($token->userType)->toBe('Standard')
        ->and($token->requiresMfa())->toBeFalse();
});

it('flags tokens that still need a second factor', function () {
    $token = BearerToken::fromString(makeJwt(['sub' => 'u', 'exp' => time() + 60, 'verifalia:mfa' => ['totp']]));

    expect($token->requiresMfa())->toBeTrue()
        ->and($token->mfaFactors)->toBe(['totp']);
});

it('reports expiry with leeway', function () {
    $now = new DateTimeImmutable('@1000');
    $token = BearerToken::fromString(makeJwt(['sub' => 'u', 'exp' => 1100]));

    expect($token->isExpired(now: $now))->toBeFalse()
        ->and($token->isExpired(leewaySeconds: 100, now: $now))->toBeTrue()
        ->and($token->secondsRemaining($now))->toBe(100);
});

it('has no lifetime without an iat claim', function () {
    expect(BearerToken::fromString(makeJwt(['sub' => 'u', 'exp' => 1]))->lifetimeSeconds())->toBeNull();
});

it('rejects strings that are not usable JWTs', function (string $input) {
    BearerToken::fromString($input);
})->throws(InvalidArgumentException::class)->with([
    'not a jwt' => 'abc',
    'missing exp' => makeJwt(['sub' => 'u']),
]);
