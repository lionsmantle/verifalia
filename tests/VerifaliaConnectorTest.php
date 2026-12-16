<?php

use LionsMantle\Verifalia\Auth\ClientCertificate;
use LionsMantle\Verifalia\Requests\EmailValidations\GetEmailValidationRequest;
use LionsMantle\Verifalia\Requests\EmailValidations\ListEmailValidationEntriesRequest;
use LionsMantle\Verifalia\Requests\Credits\GetCreditsBalanceRequest;
use LionsMantle\Verifalia\VerifaliaConnector;
use Saloon\Exceptions\Request\Statuses\PaymentRequiredException;
use Saloon\Exceptions\Request\Statuses\UnauthorizedException;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

/**
 * Write a throwaway combined PEM and return its path.
 */
function tempCertificateFile(): string
{
    $path = tempnam(sys_get_temp_dir(), 'verifalia-test-cert');
    file_put_contents($path, ClientCertificate::generate('test', 1)->combinedPem());

    return $path;
}

it('sends basic auth to the standard endpoint', function () {
    $pending = VerifaliaConnector::fromBasicAuth('user', 'pass')->createPendingRequest(new GetCreditsBalanceRequest());

    expect($pending->getUrl())->toBe('https://api.verifalia.com/v2.7/credits/balance')
        ->and($pending->headers()->get('Authorization'))->toBe('Basic ' . base64_encode('user:pass'));
});

it('sends a bearer token to the standard endpoint', function () {
    $pending = VerifaliaConnector::fromBearerToken('abc.def.ghi')->createPendingRequest(new GetCreditsBalanceRequest());

    expect($pending->getUrl())->toStartWith(VerifaliaConnector::BASE_URL)
        ->and($pending->headers()->get('Authorization'))->toBe('Bearer abc.def.ghi');
});

it('uses the cca endpoint and a client certificate for mTLS', function () {
    $path = tempCertificateFile();
    $pending = VerifaliaConnector::fromCertificate($path, 'secret')->createPendingRequest(new GetCreditsBalanceRequest());
    unlink($path);

    expect($pending->getUrl())->toBe('https://api-cca.verifalia.com/v2.7/credits/balance')
        ->and($pending->config()->get('cert'))->toBe([$path, 'secret'])
        ->and($pending->headers()->get('Authorization'))->toBeNull();
});

it('refuses a missing certificate file', function () {
    VerifaliaConnector::fromCertificate('/nonexistent/cert.pem');
})->throws(InvalidArgumentException::class);

it('sends no credentials when unauthenticated', function () {
    $pending = (new VerifaliaConnector())->createPendingRequest(new GetCreditsBalanceRequest());

    expect($pending->headers()->get('Authorization'))->toBeNull();
});

it('throws typed exceptions for API errors', function (int $status, string $exception) {
    $api = VerifaliaConnector::fromBearerToken('t')->withMockClient(new MockClient([
        MockResponse::make(['title' => 'error'], $status),
    ]));

    expect(fn () => $api->send(new GetCreditsBalanceRequest()))->toThrow($exception);
})->with([
    'bad credentials' => [401, UnauthorizedException::class],
    'out of credits' => [402, PaymentRequiredException::class],
]);

it('waits out a 429 and retries the request', function () {
    $mock = new MockClient([
        MockResponse::make(['title' => 'Too many requests'], 429, ['Retry-After' => '1']),
        MockResponse::make(['creditPacks' => 5]),
    ]);

    $balance = VerifaliaConnector::fromBearerToken('t')->withMockClient($mock)->send(new GetCreditsBalanceRequest())->dto();

    expect($balance->creditPacks)->toBe(5.0);
    $mock->assertSentCount(2);
});

it('limits requests to 18 per second', function () {
    $limits = (new VerifaliaConnector())->getLimits();

    expect($limits[0]->getAllow())->toBe(18)
        ->and($limits[0]->getShouldSleep())->toBeTrue();
});

it('waits longer than the maximum API waitTime', function () {
    $pending = VerifaliaConnector::fromBearerToken('t')->createPendingRequest(new GetEmailValidationRequest('job-1', waitTime: 30000));

    expect($pending->config()->get('timeout'))->toBeGreaterThan(30);
});

it('collects every entry by following the cursor', function () {
    $entry = fn (int $i) => ['index' => $i, 'inputData' => "u{$i}@example.com", 'classification' => 'Deliverable', 'status' => 'Success'];
    $mock = new MockClient([
        MockResponse::make(['overview' => ['id' => 'job-1', 'status' => 'Completed', 'noOfEntries' => 5], 'entries' => [
            'meta' => ['isTruncated' => true, 'cursor' => 'c1'], 'data' => [$entry(0), $entry(1)],
        ]]),
        MockResponse::make(['meta' => ['isTruncated' => true, 'cursor' => 'c2'], 'data' => [$entry(2), $entry(3)]]),
        MockResponse::make(['meta' => ['isTruncated' => false], 'data' => [$entry(4)]]),
    ]);
    $api = VerifaliaConnector::fromBearerToken('t')->withMockClient($mock);

    $job = $api->send(new GetEmailValidationRequest('job-1'))->dto();
    $entries = $api->allEntries($job);

    expect($job->entriesTruncated)->toBeTrue()
        ->and(array_map(fn ($e) => $e->index, $entries))->toBe([0, 1, 2, 3, 4]);
    $mock->assertSent(fn ($request) => $request instanceof ListEmailValidationEntriesRequest && $request->query()->get('cursor') === 'c2');
    $mock->assertSentCount(3);
});

it('makes no extra calls when the snapshot holds every entry', function () {
    // Live API: a complete 801-entry snapshot carried a cursor but no isTruncated key.
    $mock = new MockClient([MockResponse::make(['overview' => ['id' => 'job-1', 'status' => 'Completed'], 'entries' => [
        'meta' => ['cursor' => 'ZfDI4D2XY61XqUSY12Q7Fw=='],
        'data' => [['index' => 0, 'inputData' => 'a@example.com', 'classification' => 'Deliverable', 'status' => 'Success']],
    ]])]);
    $api = VerifaliaConnector::fromBearerToken('t')->withMockClient($mock);

    expect($api->allEntries($api->send(new GetEmailValidationRequest('job-1'))->dto()))->toHaveCount(1);
    $mock->assertSentCount(1);
});
