<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Notifications;

use App\Enums\Tone;
use App\Models\User;
use Vevey\Catalog\Models\Product;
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
     * @param  array<string, int|string>  $replace  placeholders of the body, besides the product
     * @param  string|null  $onceKey  the same key never gives the same alert to the same person twice
     */
    public static function send(string $productId, string $key, Tone $tone, array $replace = [], ?string $onceKey = null): void
    {
        $recipients = User::query()->role(array_map(fn (Roles $role): string => $role->value, self::RECIPIENT_ROLES))->get();

        if ($recipients->isEmpty()) {
            return;
        }

        $product = Product::withTrashed()->find($productId);

        $notification = new PanelNotification(
            title: __("panel-admin::inventory.alerts.{$key}.title", ['product' => $product === null ? $productId : "{$product->sku} — {$product->name}"]),
            body: __("panel-admin::inventory.alerts.{$key}.body", $replace),
            tone: $tone,
            href: route('admin.stock-movements.index', ['filter' => ['product' => $productId]], absolute: false),
            linkLabel: __('panel-admin::inventory.alerts.see_movements'),
        );

        BellNotifier::send($notification, $recipients, "stock.{$key}", $onceKey);
    }
}
