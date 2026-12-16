<?php

declare(strict_types=1);

namespace LionsMantle\Verifalia\Data;

/**
 * Snapshot of an email verification job: its overview plus entries once completed.
 */
final class Job
{
    public const STATUS_IN_PROGRESS = 'InProgress';
    public const STATUS_COMPLETED = 'Completed';

    /**
     * @param string               $id          Job ID
     * @param string               $status      InProgress, Completed, Deleted or Expired
     * @param int                  $noOfEntries Number of submitted addresses
     * @param ?float               $progress    0..1 while in progress, when available
     * @param list<JobEntry>       $entries          Results; empty until completed, and possibly only the first page
     * @param array<string, mixed> $overview         Full overview JSON
     * @param bool                 $entriesTruncated Whether more entries must be fetched (see VerifaliaConnector::allEntries())
     * @param ?string              $entriesCursor    Cursor to the next page of entries
     */
    public function __construct(
        public readonly string $id,
        public readonly string $status,
        public readonly int $noOfEntries,
        public readonly ?float $progress = null,
        public readonly array $entries = [],
        public readonly array $overview = [],
        public readonly bool $entriesTruncated = false,
        public readonly ?string $entriesCursor = null,
    ) {
    }

    /**
     * Build from a job snapshot ({overview, entries?}).
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $overview = $data['overview'] ?? $data;
        $page = EntriesPage::fromArray($data['entries'] ?? []);

        return new self(
            (string) $overview['id'],
            (string) $overview['status'],
            (int) ($overview['noOfEntries'] ?? 0),
            isset($overview['progress']['percentage']) ? (float) $overview['progress']['percentage'] : null,
            $page->entries,
            $overview,
            $page->isTruncated,
            $page->cursor,
        );
    }

    /**
     * Whether results are ready.
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }
}
