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

it('maps a live-shaped completed snapshot (empty meta, every index 0)', function () {
    $entry = fn (string $email, string $custom) => [
        'index' => 0, 'inputData' => $email, 'custom' => $custom, 'emailAddress' => $email,
        'classification' => 'Deliverable', 'status' => 'Success', 'completedOn' => '2026-12-17T10:00:00Z',
    ];
    $api = VerifaliaConnector::fromBearerToken('t')->withMockClient(new MockClient([MockResponse::make([
        'overview' => ['id' => 'job-1', 'status' => 'Completed', 'noOfEntries' => 3, 'quality' => 'High'],
        'entries' => ['meta' => [], 'data' => [$entry('a@x.com', 'row-1'), $entry('b@x.com', 'row-2'), $entry('c@x.com', 'row-3')]],
    ])]));

    $job = $api->send(new GetEmailValidationRequest('job-1'))->dto();
    $byCustom = array_column(array_map(fn ($e) => ['custom' => $e->custom, 'email' => $e->inputData], $job->entries), 'email', 'custom');

    expect($job->entriesTruncated)->toBeFalse()
        ->and($api->allEntries($job))->toHaveCount(3)
        ->and($byCustom)->toBe(['row-1' => 'a@x.com', 'row-2' => 'b@x.com', 'row-3' => 'c@x.com']);
});
