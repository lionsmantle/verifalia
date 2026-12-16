<?php

use LionsMantle\Verifalia\Requests\EmailValidations\GetEmailValidationRequest;
use LionsMantle\Verifalia\VerifaliaConnector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('polls a job by id with a wait time', function () {
    $mock = new MockClient([MockResponse::make(['overview' => ['id' => 'job-1', 'status' => 'InProgress']], 202)]);

    $job = VerifaliaConnector::fromBearerToken('t')->withMockClient($mock)
        ->send(new GetEmailValidationRequest('job-1', waitTime: 5000))
        ->dto();

    expect($job->id)->toBe('job-1')->and($job->isCompleted())->toBeFalse();

    $mock->assertSent(fn (GetEmailValidationRequest $request) => $request->resolveEndpoint() === '/email-validations/job-1'
        && $request->query()->all() === ['waitTime' => 5000]);
});

it('encodes the id into the path', function () {
    expect((new GetEmailValidationRequest('../users'))->resolveEndpoint())->toBe('/email-validations/..%2Fusers');
});
