<?php

declare(strict_types=1);

namespace Vevey\Shared\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Vevey\Shared\Actions\RelayOutboxMessages;

/**
 * Runs the relay right after a commit. One waiting job is enough for any number of messages; the lock goes when it
 * starts, so a message committed while it runs queues another. Not retried: the scheduled relay is the guarantee.
 */
final class RelayOutboxJob implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $uniqueFor = 60;

    public function handle(RelayOutboxMessages $relay): void
    {
        $relay->handle();
    }
}
