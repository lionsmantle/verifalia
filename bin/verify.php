<?php

/**
 * Verify one or more email addresses using the auth method set in config.
 *
 * Submits one job, waits for completion (long-polling up to 30s per call)
 * and prints each address with its classification and status.
 *
 * Usage: php -f bin/verify.php -- someone@example.com other@example.org
 */

declare(strict_types=1);

use LionsMantle\Verifalia\Requests\EmailValidations\CreateEmailValidationRequest;
use LionsMantle\Verifalia\Requests\EmailValidations\GetEmailValidationRequest;
use Saloon\Exceptions\Request\Statuses\PaymentRequiredException;

require __DIR__ . '/bootstrap.php';

$emails = array_values(array_filter(array_slice($argv, 1), fn (string $arg): bool => $arg !== '--'));

if ($emails === []) {
    fwrite(STDERR, "Usage: php -f bin/verify.php -- email [email...]\n");
    exit(1);
}

$api = connectorFromConfig($config);

try {
    $job = $api->send(new CreateEmailValidationRequest($emails, waitTime: 30000))->dto();
} catch (PaymentRequiredException) {
    fwrite(STDERR, "Not enough Verifalia credits.\n");
    exit(1);
}

echo "Job {$job->id} submitted\n";

while (!$job->isCompleted()) {
    if ($job->progress !== null) {
        printf("  %d%% done\n", $job->progress * 100);
    }

    $job = $api->send(new GetEmailValidationRequest($job->id, waitTime: 30000))->dto();
}

// Large jobs return entries in pages; allEntries() follows the cursor.
foreach ($api->allEntries($job) as $entry) {
    printf("%-40s %-14s %s\n", $entry->inputData, $entry->classification, $entry->status);
}
