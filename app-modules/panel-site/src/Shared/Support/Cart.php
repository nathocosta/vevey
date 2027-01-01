<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Support;

use Illuminate\Contracts\Session\Session;

/**
 * The cart, kept in the server session and in no table (ADR 8): what was chosen and how many. Prices, names and stock are
 * read again each time it is shown, so nothing here goes stale.
 */
final readonly class Cart
{
    /** Of different products: far above any party, so a longer cart is a script. */
    public const int MAX_LINES = 200;

    private const string KEY = 'site.cart';

    public function __construct(private Session $session) {}

    /**
     * @return array<string, int> quantity by product id, in the order they were added
     */
    public function quantities(): array
    {
        /** @var array<string, int> $quantities */
        $quantities = $this->session->get(self::KEY, []);

        return $quantities;
    }

    public function quantity(string $productId): int
    {
        return $this->quantities()[$productId] ?? 0;
    }

    public function has(string $productId): bool
    {
        return array_key_exists($productId, $this->quantities());
    }

    public function isFull(): bool
    {
        return count($this->quantities()) >= self::MAX_LINES;
    }

    /**
     * How many things are in it, for the number in the header.
     */
    public function count(): int
    {
        return array_sum($this->quantities());
    }

    public function put(string $productId, int $quantity): void
    {
        $this->session->put(self::KEY, [...$this->quantities(), $productId => $quantity]);
    }

    public function remove(string $productId): void
    {
        $this->session->put(self::KEY, array_diff_key($this->quantities(), [$productId => true]));
    }

    public function clear(): void
    {
        $this->session->forget(self::KEY);
    }
}
