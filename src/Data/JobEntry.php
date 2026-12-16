<?php

declare(strict_types=1);

namespace LionsMantle\Verifalia\Data;

/**
 * One verified email address within a job.
 *
 * To map results back to your own rows, send a `custom` value (e.g. your row ID)
 * with each entry, or match on `inputData`, which echoes the submitted string.
 * Do not rely on `index`: live responses have returned 0 for every entry.
 */
final class JobEntry
{
    /**
     * @param int                  $index          As returned by the API; documented as the position in the job, but observed as 0 for every entry
     * @param string               $inputData      Submitted input
     * @param string               $classification Deliverable, Undeliverable, Risky or Unknown
     * @param string               $status         Detailed status code, e.g. Success, MailboxDoesNotExist
     * @param ?string              $emailAddress   Normalized address, when recognized
     * @param ?string              $custom         Custom data echoed back from submission (max 50 chars); the reliable way to map results to your rows
     * @param array<string, mixed> $raw            Full entry JSON (disposable/role/free flags, suggestions, ...)
     */
    public function __construct(
        public readonly int $index,
        public readonly string $inputData,
        public readonly string $classification,
        public readonly string $status,
        public readonly ?string $emailAddress = null,
        public readonly ?string $custom = null,
        public readonly array $raw = [],
    ) {
    }

    /**
     * Build from the API JSON.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (int) $data['index'],
            (string) $data['inputData'],
            (string) $data['classification'],
            (string) $data['status'],
            $data['emailAddress'] ?? null,
            $data['custom'] ?? null,
            $data,
        );
    }
}
