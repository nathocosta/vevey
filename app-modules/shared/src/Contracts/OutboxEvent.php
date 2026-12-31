<?php

declare(strict_types=1);

namespace Vevey\Shared\Contracts;

/**
 * A domain event that crosses modules through the outbox (ADR 10). The message outlives the class: it is stored under
 * a stable name with plain values, never personal data, because messages are never deleted. ShouldDispatchAfterCommit
 * has no use here: the relay calls the listeners itself, and it is the listener that must not wait for the commit.
 */
interface OutboxEvent
{
    /**
     * The name in the table, with the module it comes from: `payments.payment_confirmed`. Never changes.
     */
    public static function outboxName(): string;

    /**
     * The version of the payload that toOutbox() writes. Goes up when its format changes.
     */
    public static function outboxVersion(): int;

    /**
     * Rebuilds the event from a payload of the given version, the current one or an older one still pending.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function fromOutbox(array $payload, int $version): static;

    /**
     * IDs and values: money in cents, enums by value, dates in ISO 8601.
     *
     * @return array<string, scalar|null>
     */
    public function toOutbox(): array;
}
