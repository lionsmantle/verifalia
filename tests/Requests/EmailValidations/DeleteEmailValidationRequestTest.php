<?php

use LionsMantle\Verifalia\Requests\EmailValidations\DeleteEmailValidationRequest;
use LionsMantle\Verifalia\VerifaliaConnector;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('deletes a job', function () {
    $mock = new MockClient([MockResponse::make([], 200)]);

    $response = VerifaliaConnector::fromBearerToken('t')->withMockClient($mock)->send(new DeleteEmailValidationRequest('job-1'));

    expect($response->successful())->toBeTrue();
    $mock->assertSent(fn (DeleteEmailValidationRequest $request) => $request->getMethod() === Method::DELETE
        && $request->resolveEndpoint() === '/email-validations/job-1');
});
