<?php

declare(strict_types=1);

namespace Vevey\Shared\Tests\Support;

use Closure;
use PHPUnit\Framework\Assert;
use Vevey\Shared\Contracts\OutboxEvent;
use Vevey\Shared\Models\OutboxMessage;
use Vevey\Shared\Support\OutboxEventRegistry;

/**
 * Assertions on the events stored in the outbox, rebuilt from their payloads as the relay does.
 */
final class Outbox
{
    /**
     * @template T of OutboxEvent
     *
     * @param  class-string<T>  $event
     * @return list<T>
     */
    public static function published(string $event): array
    {
        $registry = resolve(OutboxEventRegistry::class);
        $messages = OutboxMessage::query()->where('name', $event::outboxName())->orderBy('id')->get();

        /** @var list<T> */
        return array_values($messages->map(fn (OutboxMessage $message): OutboxEvent => $registry->restore($message))->all());
    }

    /**
     * @param  class-string<OutboxEvent>  $event
     */
    public static function assertPublished(string $event, ?Closure $matching = null): void
    {
        $published = self::published($event);

        Assert::assertNotSame([], array_filter($published, $matching ?? fn (): bool => true), "No matching [{$event}] was published to the outbox.");
    }

    /**
     * @param  class-string<OutboxEvent>  $event
     */
    public static function assertPublishedTimes(string $event, int $times): void
    {
        Assert::assertCount($times, self::published($event), "[{$event}] was not published {$times} time(s).");
    }

    /**
     * @param  class-string<OutboxEvent>  $event
     */
    public static function assertNotPublished(string $event): void
    {
        self::assertPublishedTimes($event, 0);
    }
}
