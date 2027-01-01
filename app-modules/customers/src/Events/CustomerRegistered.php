<?php

declare(strict_types=1);

namespace Vevey\Customers\Events;

use Vevey\Shared\Contracts\OutboxEvent;

/**
 * A customer was registered, by the staff or by themselves in the store.
 */
final readonly class CustomerRegistered implements OutboxEvent
{
    public function __construct(public string $customerId) {}

    public static function outboxName(): string
    {
        return 'customers.customer_registered';
    }

    public static function outboxVersion(): int
    {
        return 1;
    }

    /**
     * @param  array{customer_id: string}  $payload
     */
    public static function fromOutbox(array $payload, int $version): static
    {
        return new self($payload['customer_id']);
    }

    /**
     * @return array{customer_id: string}
     */
    public function toOutbox(): array
    {
        return ['customer_id' => $this->customerId];
    }
}
