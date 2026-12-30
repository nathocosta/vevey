<?php

declare(strict_types=1);

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Notifications\DatabaseNotification;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Actions\SetReorderPoint;
use Vevey\Inventory\Jobs\ReconcileStockLevels;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;
use Vevey\Permissions\Enums\Roles;

/*
 * Provisional until issue #9 decides who gets stock alerts and through which channel: the panel bell of everyone who
 * runs the stock (Admin and Logistics). Counter staff only sell, so they are not told.
 */

/**
 * @return array{owner: User, logistics: User, counter: User}
 */
function stockStaff(): array
{
    return [
        'owner' => staffWithRole(Roles::Admin),
        'logistics' => staffWithRole(Roles::Logistics),
        'counter' => staffWithRole(Roles::Attendant),
    ];
}

/**
 * @return list<array<string, mixed>>
 */
function panelNotificationsOf(User $user): array
{
    return array_values(array_map(
        fn (DatabaseNotification $notification): array => $notification->data,
        $user->notifications()->get()->all(),
    ));
}

test('the admin panel keeps notifications in its bell', function (): void {
    expect(Filament::getPanel('admin')->hasDatabaseNotifications())->toBeTrue();
});

test('the owner and logistics are told when a product falls below its reorder point', function (): void {
    $staff = stockStaff();
    $brigadeiro = Product::factory()->create(['name' => 'Brigadeiro tradicional', 'sku' => 'BRIG-TRAD'])->id;
    Stock::receive($brigadeiro, 20);
    resolve(SetReorderPoint::class)->handle($brigadeiro, 10);

    Stock::sellAtTheCounter(Order::factory()->create()->id, $brigadeiro, 12);

    foreach ([$staff['owner'], $staff['logistics']] as $user) {
        $notifications = panelNotificationsOf($user);
        expect($notifications)->toHaveCount(1)
            ->and($notifications[0]['title'])->toContain('Brigadeiro tradicional')
            ->and($notifications[0]['body'])->toContain('8')->toContain('10')
            ->and($notifications[0]['status'])->toBe('warning');
    }

    expect(panelNotificationsOf($staff['counter']))->toBe([]);
});

test('the owner and logistics are told when a counter sale leaves a product negative', function (): void {
    $staff = stockStaff();
    $vela = Product::factory()->create(['name' => 'Vela de aniversário', 'sku' => 'VELA-01'])->id;
    Stock::receive($vela, 2);

    Stock::sellAtTheCounter(Order::factory()->create()->id, $vela, 5);

    foreach ([$staff['owner'], $staff['logistics']] as $user) {
        $notifications = panelNotificationsOf($user);
        expect($notifications)->toHaveCount(1)
            ->and($notifications[0]['title'])->toContain('Vela de aniversário')
            ->and($notifications[0]['body'])->toContain('-3')
            ->and($notifications[0]['status'])->toBe('danger');
    }

    expect(panelNotificationsOf($staff['counter']))->toBe([]);
});

test('the owner and logistics are told when the daily reconciliation finds a balance that disagrees with the ledger', function (): void {
    $staff = stockStaff();
    $bolo = Product::factory()->create(['name' => 'Bolo de chocolate', 'sku' => 'BOLO-CHOC'])->id;
    Stock::receive($bolo, 14);
    StockLevel::query()->whereKey($bolo)->update(['on_hand' => 15]);

    resolve(ReconcileStockLevels::class)->handle();

    foreach ([$staff['owner'], $staff['logistics']] as $user) {
        $notifications = panelNotificationsOf($user);
        expect($notifications)->toHaveCount(1)
            ->and($notifications[0]['title'])->toContain('Bolo de chocolate')
            ->and($notifications[0]['body'])->toContain('15')->toContain('14')->toContain('stock:rebuild')
            ->and($notifications[0]['status'])->toBe('danger');
    }

    expect(panelNotificationsOf($staff['counter']))->toBe([]);
});

test('a stock alert points to the movements of the product', function (): void {
    $staff = stockStaff();
    $vela = Product::factory()->create()->id;
    Stock::receive($vela, 1);

    Stock::sellAtTheCounter(Order::factory()->create()->id, $vela, 2);

    $actions = panelNotificationsOf($staff['owner'])[0]['actions'];
    expect($actions)->toHaveCount(1)
        ->and($actions[0]['url'])->toContain('stock-movements')->toContain($vela);
});
