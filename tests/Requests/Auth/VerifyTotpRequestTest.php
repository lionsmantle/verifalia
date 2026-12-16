<?php

use LionsMantle\Verifalia\Requests\Auth\VerifyTotpRequest;
use LionsMantle\Verifalia\VerifaliaConnector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;

it('completes MFA using the pending token', function () {
    $final = makeJwt(['sub' => 'user-1', 'exp' => time() + 3600]);
    $mock = new MockClient([MockResponse::make(['accessToken' => $final])]);

    $token = VerifaliaConnector::fromBearerToken('pending-token')->withMockClient($mock)
        ->send(new VerifyTotpRequest('123456'))
        ->dto();

    expect($token->token)->toBe($final)->and($token->requiresMfa())->toBeFalse();

    $mock->assertSent(fn (VerifyTotpRequest $request, $response) => $request->body()->all() === ['passCode' => '123456']
        && $response->getPendingRequest()->headers()->get('Authorization') === 'Bearer pending-token'
        && $response->getPendingRequest()->getUrl() === VerifaliaConnector::BASE_URL . '/auth/totp/verifications');
});
