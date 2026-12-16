<?php

use LionsMantle\Verifalia\Requests\Credits\GetCreditsBalanceRequest;
use LionsMantle\Verifalia\VerifaliaConnector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('maps the balance', function () {
    $api = VerifaliaConnector::fromBearerToken('t')->withMockClient(new MockClient([
        MockResponse::make(['creditPacks' => 956.332, 'freeCredits' => 128.66, 'freeCreditsResetIn' => '09:08:23']),
    ]));

    $balance = $api->send(new GetCreditsBalanceRequest())->dto();

    expect($balance->creditPacks)->toBe(956.332)
        ->and($balance->freeCredits)->toBe(128.66)
        ->and($balance->freeCreditsResetIn)->toBe('09:08:23');
});

it('allows plans without free credits', function () {
    $api = VerifaliaConnector::fromBearerToken('t')->withMockClient(new MockClient([
        MockResponse::make(['creditPacks' => 10]),
    ]));

    expect($api->send(new GetCreditsBalanceRequest())->dto()->freeCredits)->toBeNull();
});
