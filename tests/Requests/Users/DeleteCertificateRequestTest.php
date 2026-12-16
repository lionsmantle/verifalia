<?php

use LionsMantle\Verifalia\Requests\Users\DeleteCertificateRequest;

it('targets the user certificate', function () {
    expect((new DeleteCertificateRequest('user-1', 'cert-1'))->resolveEndpoint())->toBe('/users/user-1/certificates/cert-1');
});
