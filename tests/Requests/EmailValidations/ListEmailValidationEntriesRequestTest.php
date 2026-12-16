<?php

use LionsMantle\Verifalia\Requests\EmailValidations\ListEmailValidationEntriesRequest;

it('requests the next page by cursor', function () {
    $request = new ListEmailValidationEntriesRequest('job-1', 'abc', 500);

    expect($request->resolveEndpoint())->toBe('/email-validations/job-1/entries')
        ->and($request->query()->all())->toBe(['cursor' => 'abc', 'limit' => 500]);
});

it('omits empty query parameters', function () {
    expect((new ListEmailValidationEntriesRequest('job-1'))->query()->all())->toBe([]);
});
