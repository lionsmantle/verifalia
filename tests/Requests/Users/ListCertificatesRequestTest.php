<?php

use LionsMantle\Verifalia\Requests\Users\ListCertificatesRequest;
use LionsMantle\Verifalia\VerifaliaConnector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('lists certificates for a user', function () {
    $api = VerifaliaConnector::fromBearerToken('t')->withMockClient(new MockClient([MockResponse::make([
        'meta' => ['isTruncated' => false],
        'data' => [[
            'id' => 'cert-1',
            'subject' => 'CN=a',
            'thumbprint' => 'ABC',
            'notBefore' => '2026-01-01T00:00:00Z',
            'notAfter' => '2027-01-01T00:00:00Z',
        ]],
    ])]));

    $certificates = $api->send(new ListCertificatesRequest('user-1'))->dto();

    expect($certificates)->toHaveCount(1)->and($certificates[0]->thumbprint)->toBe('ABC');
});
