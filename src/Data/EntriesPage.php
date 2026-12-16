<?php

declare(strict_types=1);

namespace LionsMantle\Verifalia\Data;

/**
 * One page of job entries plus the cursor to the next page.
 */
final class EntriesPage
{
    /**
     * @param list<JobEntry> $entries     Entries on this page
     * @param bool           $isTruncated Whether more entries follow (the API may send a cursor even when false)
     * @param ?string        $cursor      Cursor for the next page (ListEmailValidationEntriesRequest)
     */
    public function __construct(
        public readonly array $entries = [],
        public readonly bool $isTruncated = false,
        public readonly ?string $cursor = null,
    ) {
    }

    /**
     * Build from an entries structure: {data: [...], meta: {isTruncated, cursor}}.
     *
     * Also accepts that structure wrapped in another "data" key, which the
     * official SDK assumes for GET /email-validations/{id}/entries.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (isset($data['data']) && is_array($data['data']) && !array_is_list($data['data'])) {
            $data = $data['data'];
        }

        return new self(
            array_map(JobEntry::fromArray(...), $data['data'] ?? []),
            (bool) ($data['meta']['isTruncated'] ?? false),
            $data['meta']['cursor'] ?? null,
        );
    }
}
