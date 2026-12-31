<?php

declare(strict_types=1);

namespace Vevey\Shared\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Vevey\Shared\Models\OutboxMessage;

/**
 * A pending message that no module knows, due now.
 *
 * @extends Factory<OutboxMessage>
 */
final class OutboxMessageFactory extends Factory
{
    protected $model = OutboxMessage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'shared.unknown_event',
            'version' => 1,
            'payload' => [],
            'occurred_at' => now(),
            'published_at' => null,
            'attempts' => 0,
            'next_attempt_at' => now(),
            'last_error' => null,
        ];
    }

    public function published(): self
    {
        return $this->state(['published_at' => now()]);
    }
}
