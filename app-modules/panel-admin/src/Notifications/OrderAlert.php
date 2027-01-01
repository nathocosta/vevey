<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Notifications;

use App\Enums\Tone;
use App\Models\User;
use Vevey\Orders\Models\Order;
use Vevey\Permissions\Enums\Roles;

/**
 * An alert about one order in the bell of the owner, who opens the order and settles it.
 */
final class OrderAlert
{
    /**
     * @param  string  $key  of the texts in the orders file, also the kind of alert
     */
    public static function send(Order $order, string $key, ?string $onceKey, string $body = 'body'): void
    {
        $notification = new PanelNotification(
            title: __("panel-admin::orders.alerts.{$key}.title", ['number' => $order->number]),
            body: __("panel-admin::orders.alerts.{$key}.{$body}"),
            tone: Tone::Danger,
            href: route('admin.orders.show', $order, absolute: false),
            linkLabel: __('panel-admin::orders.see_order'),
        );

        BellNotifier::send($notification, User::query()->role(Roles::Admin->value)->get(), "orders.{$key}", $onceKey);
    }
}
