<?php

declare(strict_types=1);

namespace Vevey\Shared\Support;

use Closure;
use Illuminate\Support\Facades\Context;

/**
 * The id of the message being delivered. It travels with the jobs queued meanwhile (Laravel's Context), so a queued
 * listener reads it as the key that keeps it from sending the same thing twice (ADR 10).
 */
final class CurrentOutboxMessage
{
    private const string KEY = 'outbox_message_id';

    /**
     * Null when the listener was not called by the relay.
     */
    public static function id(): ?string
    {
        $id = Context::get(self::KEY);

        return is_string($id) ? $id : null;
    }

    /**
     * @param  Closure(): void  $deliver
     */
    public static function during(string $messageId, Closure $deliver): void
    {
        $previous = self::id();
        Context::add(self::KEY, $messageId);

        try {
            $deliver();
        } finally {
            $previous === null ? Context::forget(self::KEY) : Context::add(self::KEY, $previous);
        }
    }
}
