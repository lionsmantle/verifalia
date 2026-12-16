<?php

use LionsMantle\Verifalia\Requests\EmailValidations\CreateEmailValidationRequest;
use LionsMantle\Verifalia\VerifaliaConnector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('submits entries and options and maps a completed job', function () {
    $mock = new MockClient([MockResponse::make([
        'overview' => ['id' => 'job-1', 'status' => 'Completed', 'noOfEntries' => 2],
        'entries' => ['data' => [
            ['index' => 0, 'inputData' => 'a@example.com', 'classification' => 'Deliverable', 'status' => 'Success', 'emailAddress' => 'a@example.com'],
            ['index' => 1, 'inputData' => 'b@example.com', 'classification' => 'Undeliverable', 'status' => 'MailboxDoesNotExist', 'custom' => 'crm-2'],
        ]],
    ])]);

    $job = VerifaliaConnector::fromBearerToken('t')->withMockClient($mock)->send(new CreateEmailValidationRequest(
        ['a@example.com', ['inputData' => 'b@example.com', 'custom' => 'crm-2']],
        ['quality' => 'High'],
        waitTime: 30000,
    ))->dto();

    expect($job->isCompleted())->toBeTrue()
        ->and($job->entries)->toHaveCount(2)
        ->and($job->entries[1]->status)->toBe('MailboxDoesNotExist')
        ->and($job->entries[1]->custom)->toBe('crm-2');

    $mock->assertSent(fn (CreateEmailValidationRequest $request) => $request->query()->all() === ['waitTime' => 30000]
        && $request->body()->all() === [
            'entries' => [['inputData' => 'a@example.com'], ['inputData' => 'b@example.com', 'custom' => 'crm-2']],
            'quality' => 'High',
        ]);
});

it('maps an accepted (in progress) job without entries', function () {
    $api = VerifaliaConnector::fromBearerToken('t')->withMockClient(new MockClient([
        MockResponse::make(['overview' => ['id' => 'job-1', 'status' => 'InProgress', 'noOfEntries' => 5000, 'progress' => ['percentage' => 0.4]]], 202),
    ]));

    $job = $api->send(new CreateEmailValidationRequest(['a@example.com']))->dto();

    expect($job->isCompleted())->toBeFalse()
        ->and($job->progress)->toBe(0.4)
        ->and($job->entries)->toBe([]);
});

it('caps waitTime at 30 seconds and omits it by default', function () {
    expect((new CreateEmailValidationRequest(['a@example.com'], waitTime: 99999))->query()->all())->toBe(['waitTime' => 30000])
        ->and((new CreateEmailValidationRequest(['a@example.com']))->query()->all())->toBe([]);
});

it('requires at least one entry', function () {
    new CreateEmailValidationRequest([]);
})->throws(InvalidArgumentException::class);
