<?php

use LionsMantle\Verifalia\Auth\ClientCertificate;
use LionsMantle\Verifalia\Requests\Users\UploadCertificateRequest;
use LionsMantle\Verifalia\VerifaliaConnector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('uploads the public certificate as multipart and maps the result', function () {
    $certificate = ClientCertificate::generate('upload-test', 1);
    $mock = new MockClient([MockResponse::make([
        'id' => 'cert-1',
        'subject' => 'CN=upload-test',
        'thumbprint' => 'ABC',
        'notBefore' => '2026-01-01T00:00:00Z',
        'notAfter' => '2027-01-01T00:00:00Z',
    ])]);

    $bound = VerifaliaConnector::fromBearerToken('t')->withMockClient($mock)
        ->send(new UploadCertificateRequest('user-1', $certificate->certificatePem))
        ->dto();

    expect($bound->id)->toBe('cert-1')
        ->and($bound->notAfter->format('Y-m-d'))->toBe('2027-01-01');

    $mock->assertSent(function (UploadCertificateRequest $request) use ($certificate) {
        $part = $request->body()->get('certificate');

        return $request->resolveEndpoint() === '/users/user-1/certificates'
            && $part->value === $certificate->certificatePem;
    });
});

it('refuses to upload a private key', function () {
    new UploadCertificateRequest('user-1', ClientCertificate::generate('x', 1)->combinedPem());
})->throws(InvalidArgumentException::class);
