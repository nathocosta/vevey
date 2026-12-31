<?php

declare(strict_types=1);

namespace Vevey\Shared\Support;

use InvalidArgumentException;
use UnexpectedValueException;
use Vevey\Shared\Contracts\OutboxEvent;
use Vevey\Shared\Models\OutboxMessage;

/**
 * Which class each message name stands for. Every module registers its own events in its ServiceProvider, so the
 * shared module knows none of them.
 */
final class OutboxEventRegistry
{
    /** @var array<string, class-string<OutboxEvent>> */
    private array $events = [];

    /**
     * @param  class-string<OutboxEvent>  ...$events
     *
     * @throws InvalidArgumentException when two events claim the same name
     */
    public function register(string ...$events): void
    {
        foreach ($events as $event) {
            $name = $event::outboxName();

            throw_if(($this->events[$name] ?? $event) !== $event, InvalidArgumentException::class, "Two events use the outbox name [{$name}].");

            $this->events[$name] = $event;
        }
    }

    /**
     * @param  class-string<OutboxEvent>  $event
     */
    public function knows(string $event): bool
    {
        return ($this->events[$event::outboxName()] ?? null) === $event;
    }

    /**
     * @throws UnexpectedValueException when the name is unknown or the payload is newer than the code
     */
    public function restore(OutboxMessage $message): OutboxEvent
    {
        $event = $this->events[$message->name] ?? null;

        throw_if($event === null, UnexpectedValueException::class, "Unknown outbox event [{$message->name}].");
        throw_if($message->version > $event::outboxVersion(), UnexpectedValueException::class, "Unknown version {$message->version} of the outbox event [{$message->name}].");

        return $event::fromOutbox($message->payload, $message->version);
    }
}
