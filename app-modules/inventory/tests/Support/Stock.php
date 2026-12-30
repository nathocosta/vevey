<?php

declare(strict_types=1);

namespace Vevey\Inventory\Tests\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Vevey\Inventory\Actions\ReceiveStock;
use Vevey\Inventory\Actions\ReserveStock;
use Vevey\Inventory\Actions\SellWithoutReservation;
use Vevey\Inventory\DTOs\ReceiveStockData;
use Vevey\Inventory\DTOs\ReserveStockData;
use Vevey\Inventory\DTOs\SellStockData;
use Vevey\Inventory\DTOs\StockAvailabilityData;
use Vevey\Inventory\DTOs\StockItemData;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Support\StockAvailability;

/**
 * Arranges stock through the module's own Actions, so the ledger and the cached on hand always agree in the setup of
 * a test. Tests that need them to disagree build the rows with the factories instead.
 */
final class Stock
{
    public static function receive(string $productId, int $quantity): void
    {
        resolve(ReceiveStock::class)->handle(new ReceiveStockData(
            operationId: (string) Str::uuid7(),
            userId: null,
            items: [new StockItemData(productId: $productId, quantity: $quantity)],
        ));
    }

    public static function reserve(string $orderId, string $productId, int $quantity, ?CarbonImmutable $expiresAt = null): void
    {
        resolve(ReserveStock::class)->handle(new ReserveStockData(
            orderId: $orderId,
            items: [new StockItemData(productId: $productId, quantity: $quantity)],
            expiresAt: $expiresAt ?? CarbonImmutable::now()->addMinutes(30),
        ));
    }

    public static function sellAtTheCounter(string $orderId, string $productId, int $quantity): void
    {
        resolve(SellWithoutReservation::class)->handle(new SellStockData(
            orderId: $orderId,
            items: [new StockItemData(productId: $productId, quantity: $quantity)],
            userId: null,
        ));
    }

    /**
     * What the module answers to everyone else (panel, site, orders) about this product right now.
     */
    public static function availability(string $productId): StockAvailabilityData
    {
        return resolve(StockAvailability::class)->forProducts([$productId])[$productId];
    }

    public static function level(string $productId): StockLevel
    {
        return StockLevel::query()->findOrFail($productId);
    }
}
