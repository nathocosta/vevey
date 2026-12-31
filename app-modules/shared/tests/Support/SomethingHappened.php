<?php

declare(strict_types=1);

namespace Vevey\Shared\Tests\Support;

use Vevey\Shared\Contracts\OutboxEvent;

final readonly class SomethingHappened implements OutboxEvent
{
    public function __construct(public string $what) {}

    public static function outboxName(): string
    {
        return 'shared.something_happened';
    }

    public static function outboxVersion(): int
    {
        return 1;
    }

    /**
     * @param  array{what: string}  $payload
     */
    public static function fromOutbox(array $payload, int $version): static
    {
        return new self($payload['what']);
    }

    /**
     * @return array{what: string}
     */
    public function toOutbox(): array
    {
        return ['what' => $this->what];
    }
}
