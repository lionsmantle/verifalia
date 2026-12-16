<?php

use LionsMantle\Verifalia\Data\EntriesPage;

$entry = ['index' => 0, 'inputData' => 'a@example.com', 'classification' => 'Deliverable', 'status' => 'Success'];

it('reads a documented entries page', function () use ($entry) {
    $page = EntriesPage::fromArray(['meta' => ['isTruncated' => true, 'cursor' => 'abc'], 'data' => [$entry]]);

    expect($page->entries)->toHaveCount(1)
        ->and($page->isTruncated)->toBeTrue()
        ->and($page->cursor)->toBe('abc');
});

it('unwraps a page nested under data', function () use ($entry) {
    $page = EntriesPage::fromArray(['data' => ['meta' => ['isTruncated' => false], 'data' => [$entry, $entry]]]);

    expect($page->entries)->toHaveCount(2)->and($page->isTruncated)->toBeFalse();
});

it('treats a page without meta as complete', function () use ($entry) {
    expect(EntriesPage::fromArray(['data' => [$entry]])->isTruncated)->toBeFalse()
        ->and(EntriesPage::fromArray([])->entries)->toBe([]);
});
