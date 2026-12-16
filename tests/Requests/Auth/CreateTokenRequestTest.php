<?php

use LionsMantle\Verifalia\Requests\Auth\CreateTokenRequest;
use LionsMantle\Verifalia\VerifaliaConnector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('exchanges credentials for a bearer token', function () {
    $jwt = makeJwt(['sub' => 'user-1', 'exp' => time() + 3600]);
    $mock = new MockClient([MockResponse::make(['accessToken' => $jwt])]);

    $token = (new VerifaliaConnector())->withMockClient($mock)
        ->send(new CreateTokenRequest('alice', 's3cret'))
        ->dto();

    expect($token->token)->toBe($jwt)->and($token->userId)->toBe('user-1');

    $mock->assertSent(fn (CreateTokenRequest $request) => $request->resolveEndpoint() === '/auth/tokens'
        && $request->body()->all() === ['username' => 'alice', 'password' => 's3cret']);
});
