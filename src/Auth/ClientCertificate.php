<?php

declare(strict_types=1);

namespace LionsMantle\Verifalia\Auth;

use DateTimeImmutable;

/**
 * A self-signed X.509 client certificate for Verifalia TLS mutual authentication.
 *
 * Verifalia only accepts certificates carrying the Extended Key Usage
 * `clientAuth` (OID 1.3.6.1.5.5.7.3.2); generate() always adds it.
 */
final class ClientCertificate
{
    /**
     * @param string $certificatePem Public certificate (PEM). This is what gets uploaded to Verifalia.
     * @param string $privateKeyPem  Private key (PEM). Never leaves this machine.
     */
    public function __construct(
        public readonly string $certificatePem,
        public readonly string $privateKeyPem,
    ) {
    }

    /**
     * Generate a new RSA key and a self-signed client certificate.
     *
     * @param string $commonName Subject CN, e.g. "verifalia-api@myhost"
     * @param int    $days       Validity in days
     *
     * @throws \RuntimeException When OpenSSL fails
     */
    public static function generate(string $commonName, int $days = 365): self
    {
        $configFile = tempnam(sys_get_temp_dir(), 'verifalia-openssl');
        file_put_contents($configFile, <<<CNF
            [req]
            distinguished_name = dn
            [dn]
            [client_ext]
            basicConstraints = critical, CA:FALSE
            keyUsage = critical, digitalSignature, keyEncipherment
            extendedKeyUsage = clientAuth
            CNF);

        try {
            $options = [
                'config' => $configFile,
                'private_key_type' => OPENSSL_KEYTYPE_RSA,
                'private_key_bits' => 2048,
                'digest_alg' => 'sha256',
                'x509_extensions' => 'client_ext',
            ];

            $key = openssl_pkey_new($options);
            $csr = $key === false ? false : openssl_csr_new(['commonName' => $commonName], $key, $options);
            $cert = $csr === false ? false : openssl_csr_sign($csr, null, $key, $days, $options, random_int(1, PHP_INT_MAX));

            if ($cert === false || !openssl_x509_export($cert, $certificatePem) || !openssl_pkey_export($key, $privateKeyPem, null, $options)) {
                throw new \RuntimeException('OpenSSL failed: ' . (openssl_error_string() ?: 'unknown error'));
            }
        } finally {
            unlink($configFile);
        }

        return new self($certificatePem, $privateKeyPem);
    }

    /**
     * Load from a combined PEM file (certificate + private key).
     *
     * @throws \InvalidArgumentException When the file lacks a certificate or key
     */
    public static function fromCombinedPem(string $pem): self
    {
        if (
            !preg_match('/-----BEGIN CERTIFICATE-----.+?-----END CERTIFICATE-----/s', $pem, $cert)
            || !preg_match('/-----BEGIN (?:RSA |EC |ENCRYPTED )?PRIVATE KEY-----.+?-----END (?:RSA |EC |ENCRYPTED )?PRIVATE KEY-----/s', $pem, $key)
        ) {
            throw new \InvalidArgumentException('PEM must contain both a certificate and a private key.');
        }

        return new self($cert[0] . "\n", $key[0] . "\n");
    }

    /**
     * Certificate and key in one PEM, the format VerifaliaConnector::fromCertificate() expects.
     */
    public function combinedPem(): string
    {
        return $this->certificatePem . $this->privateKeyPem;
    }

    /**
     * Certificate expiry (notAfter).
     */
    public function expiresAt(): DateTimeImmutable
    {
        $info = openssl_x509_parse($this->certificatePem);

        return new DateTimeImmutable('@' . $info['validTo_time_t']);
    }

    /**
     * SHA-1 thumbprint, as Verifalia displays it.
     */
    public function thumbprint(): string
    {
        return strtoupper((string) openssl_x509_fingerprint($this->certificatePem, 'sha1'));
    }
}
