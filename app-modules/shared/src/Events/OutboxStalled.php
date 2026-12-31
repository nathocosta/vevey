<?php

declare(strict_types=1);

namespace Vevey\Shared\Events;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Domain events are waiting for too long to be delivered (ADR 10). An ordinary event on purpose: the outbox is what
 * is stuck, so this one does not go through it. `pending` counts every undelivered message.
 */
final readonly class OutboxStalled
{
    use Dispatchable;

    public function __construct(
        public int $pending,
        public CarbonImmutable $oldestOccurredAt,
    ) {}
}
