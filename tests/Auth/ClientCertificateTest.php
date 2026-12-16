<?php

use LionsMantle\Verifalia\Auth\ClientCertificate;

it('generates a client-auth certificate matching its key', function () {
    $certificate = ClientCertificate::generate('test-client', 30);
    $info = openssl_x509_parse($certificate->certificatePem);

    expect($info['subject']['CN'])->toBe('test-client')
        ->and($info['extensions']['extendedKeyUsage'])->toContain('TLS Web Client Authentication')
        ->and(openssl_x509_check_private_key($certificate->certificatePem, $certificate->privateKeyPem))->toBeTrue()
        ->and($certificate->expiresAt()->getTimestamp())->toBeGreaterThan(time() + 29 * 86400);
});

it('round-trips through a combined PEM', function () {
    $certificate = ClientCertificate::generate('round-trip', 1);

    expect(ClientCertificate::fromCombinedPem($certificate->combinedPem()))->toEqual($certificate);
});

it('rejects a PEM without a private key', function () {
    ClientCertificate::fromCombinedPem(ClientCertificate::generate('x', 1)->certificatePem);
})->throws(InvalidArgumentException::class);

it('formats the thumbprint as uppercase SHA-1 hex', function () {
    expect(ClientCertificate::generate('x', 1)->thumbprint())->toMatch('/^[0-9A-F]{40}$/');
});
