<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Notifications;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Vevey\Catalog\Models\Product;
use Vevey\PanelAdmin\Filament\Resources\StockMovements\StockMovementResource;
use Vevey\Permissions\Enums\Roles;

/**
 * A stock alert in the bell of the admin panel, with a link to the product's movements. Provisional until issue #9
 * decides who gets stock alerts and through which channel: for now, everyone who runs the stock (Admin and
 * Logistics). Counter staff only sell, so they are not told.
 */
final class StockAlert
{
    public const array RECIPIENT_ROLES = [Roles::Admin, Roles::Logistics];

    /**
     * @param  'warning'|'danger'  $status
     * @param  array<string, int|string>  $replace  placeholders of the body, besides the product
     * @param  string|null  $onceKey  the same key never gives the same alert to the same person twice
     */
    public static function send(string $productId, string $key, string $status, array $replace = [], ?string $onceKey = null): void
    {
        $recipients = User::query()->role(array_map(fn (Roles $role): string => $role->value, self::RECIPIENT_ROLES))->get();

        if ($recipients->isEmpty()) {
            return;
        }

        $product = Product::withTrashed()->find($productId);
        $name = $product === null ? $productId : "{$product->sku} — {$product->name}";

        $notification = Notification::make()
            ->title(__("panel-admin::inventory.alerts.{$key}.title", ['product' => $name]))
            ->body(__("panel-admin::inventory.alerts.{$key}.body", $replace))
            ->status($status)
            ->actions([
                Action::make('movements')
                    ->label(__('panel-admin::inventory.alerts.see_movements'))
                    ->url(StockMovementResource::getUrl(parameters: ['filters' => ['product' => ['value' => $productId]]], panel: 'admin'))
                    ->markAsRead(),
            ]);

        BellNotifier::send($notification, $recipients, "stock.{$key}", $onceKey);
    }
}
