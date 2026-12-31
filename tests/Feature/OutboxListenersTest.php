<?php

declare(strict_types=1);

use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Vevey\PanelAdmin\Listeners\NotifyStockWentNegative;
use Vevey\Shared\Contracts\OutboxEvent;

/**
 * The listener classes of every outbox event, from every module.
 *
 * @return list<class-string>
 */
function outboxListeners(): array
{
    return collect(Event::getRawListeners())
        ->filter(fn (array $listeners, string $event): bool => is_subclass_of($event, OutboxEvent::class))
        ->flatten()
        ->filter(fn (mixed $listener): bool => is_string($listener))
        ->map(fn (string $listener): string => Str::before($listener, '@'))
        ->filter(fn (string $listener): bool => class_exists($listener))
        ->unique()
        ->values()
        ->all();
}

test('no listener of an outbox event waits for the commit, which would hide its failure from the relay', function (): void {
    $listeners = outboxListeners();
    expect($listeners)->toContain(NotifyStockWentNegative::class);

    $waiting = array_filter($listeners, fn (string $listener): bool => is_subclass_of($listener, ShouldHandleEventsAfterCommit::class)
        || is_subclass_of($listener, ShouldQueueAfterCommit::class)
        || property_exists($listener, 'afterCommit'));

    expect($waiting)->toBe([]);
});

test('every queued listener of an outbox event says how it is retried', function (): void {
    $once = array_filter(outboxListeners(), fn (string $listener): bool => is_subclass_of($listener, ShouldQueue::class)
        && ! property_exists($listener, 'tries')
        && ! method_exists($listener, 'tries')
        && ! method_exists($listener, 'retryUntil'));

    expect($once)->toBe([]);
});

test('no queue connection waits for the commit, which would do the same to every queued listener', function (): void {
    /** @var array<string, array<string, mixed>> $connections */
    $connections = config('queue.connections');

    expect(array_filter($connections, fn (array $connection): bool => (bool) ($connection['after_commit'] ?? false)))->toBe([]);
});
