<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Orders\Schemas;

use Brick\Money\Money;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\OrderPaymentStatus;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Models\OrderStatusHistory;
use Vevey\PanelAdmin\Filament\Resources\Orders\OrderResource;
use Vevey\PanelAdmin\Support\Reais;

/**
 * Everything about one order: where it stands, what was bought, where it goes, how it was paid and who did what.
 */
final class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            self::summary(),
            self::items(),
            self::shipping(),
            self::payments(),
            self::history(),
        ])->columns(1);
    }

    private static function summary(): Section
    {
        return Section::make(__('panel-admin::orders.sections.summary'))
            ->schema([
                TextEntry::make('stock_notice')
                    ->hiddenLabel()
                    ->state(fn (Order $record): string => __('panel-admin::orders.take_stock.' . ($record->isPaidAfterCancelled() ? 'paid_after_cancelled' : 'waiting')))
                    ->color('danger')
                    ->visible(fn (Order $record): bool => $record->isWaitingForStockDecision() || $record->isPaidAfterCancelled())
                    ->columnSpanFull(),
                TextEntry::make('paid_twice_notice')
                    ->hiddenLabel()
                    ->state(__('panel-admin::orders.paid_twice'))
                    ->color('danger')
                    ->visible(OrderResource::isPaidTwice(...))
                    ->columnSpanFull(),
                self::entry('payment_status')->badge(),
                self::entry('fulfillment_status')->badge(),
                self::entry('channel')->badge(),
                self::entry('created_at')->dateTime('d/m/Y H:i'),
                self::entry('customer_name'),
                self::entry('customer_phone')->placeholder('—'),
                self::entry('customer_email')->placeholder('—'),
                TextEntry::make('seller.name')->label(__('panel-admin::orders.fields.seller'))->placeholder('—'),
            ])
            ->columns(4);
    }

    private static function items(): Section
    {
        return Section::make(__('panel-admin::orders.sections.items'))
            ->schema([
                RepeatableEntry::make('items')
                    ->hiddenLabel()
                    ->table([
                        TableColumn::make(__('panel-admin::orders.fields.sku')),
                        TableColumn::make(__('panel-admin::orders.fields.product')),
                        TableColumn::make(__('panel-admin::orders.fields.quantity')),
                        TableColumn::make(__('panel-admin::orders.fields.unit_price')),
                        TableColumn::make(__('panel-admin::orders.fields.total')),
                    ])
                    ->schema([
                        TextEntry::make('sku'),
                        TextEntry::make('name'),
                        TextEntry::make('quantity'),
                        self::money('unit_price_cents'),
                        self::money('total_cents'),
                    ]),
                Section::make()
                    ->schema([
                        self::money('subtotal_cents')->label(__('panel-admin::orders.fields.subtotal')),
                        self::money('discount_cents')->label(__('panel-admin::orders.fields.discount')),
                        self::money('shipping_cents')->label(__('panel-admin::orders.fields.shipping')),
                        self::money('total_cents')->label(__('panel-admin::orders.fields.total')),
                    ])
                    ->columns(4),
            ]);
    }

    private static function shipping(): Section
    {
        return Section::make(__('panel-admin::orders.sections.shipping'))
            ->schema([
                self::entry('delivery_method')->badge(),
                TextEntry::make('address')
                    ->label(__('panel-admin::orders.fields.address'))
                    ->state(fn (Order $record): string => self::address($record))
                    ->visible(fn (Order $record): bool => $record->delivery_method->isDelivery())
                    ->columnSpan(2),
                self::entry('shipping_method')->placeholder('—')->visible(fn (Order $record): bool => $record->delivery_method->isDelivery()),
                self::entry('tracking_code')->placeholder('—')->copyable()->visible(fn (Order $record): bool => $record->delivery_method->isDelivery()),
            ])
            ->columns(4);
    }

    private static function payments(): Section
    {
        return Section::make(__('panel-admin::orders.sections.payments'))
            ->schema([
                RepeatableEntry::make('payments')
                    ->hiddenLabel()
                    ->placeholder(__('panel-admin::orders.no_payments'))
                    ->table([
                        TableColumn::make(__('panel-admin::orders.fields.payment')),
                        TableColumn::make(__('panel-admin::orders.fields.amount')),
                        TableColumn::make(__('panel-admin::orders.fields.payment_status')),
                        TableColumn::make(__('panel-admin::orders.fields.paid_at')),
                    ])
                    ->schema([
                        TextEntry::make('method')->badge(),
                        self::money('amount_cents'),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('paid_at')->dateTime('d/m/Y H:i')->placeholder('—'),
                    ]),
            ]);
    }

    private static function history(): Section
    {
        return Section::make(__('panel-admin::orders.sections.history'))
            ->schema([
                RepeatableEntry::make('statusHistories')
                    ->hiddenLabel()
                    ->table([
                        TableColumn::make(__('panel-admin::orders.fields.created_at')),
                        TableColumn::make(__('panel-admin::orders.fields.kind')),
                        TableColumn::make(__('panel-admin::orders.fields.status')),
                        TableColumn::make(__('panel-admin::orders.fields.user')),
                    ])
                    ->schema([
                        TextEntry::make('created_at')->dateTime('d/m/Y H:i'),
                        TextEntry::make('kind')->badge(),
                        TextEntry::make('to_status')->formatStateUsing(fn (OrderStatusHistory $record): string => $record->kind->isPayment()
                            ? OrderPaymentStatus::from($record->to_status)->getLabel()
                            : FulfillmentStatus::from($record->to_status)->getLabel()),
                        TextEntry::make('user.name')->placeholder(__('panel-admin::orders.by_the_system')),
                    ]),
            ])
            ->collapsible();
    }

    private static function entry(string $name): TextEntry
    {
        return TextEntry::make($name)->label(__("panel-admin::orders.fields.{$name}"));
    }

    private static function money(string $name): TextEntry
    {
        return TextEntry::make($name)->formatStateUsing(fn (Money $state): string => Reais::format($state));
    }

    private static function address(Order $order): string
    {
        $street = implode(', ', array_filter([$order->shipping_street, $order->shipping_number, $order->shipping_complement]));
        $city = implode('/', array_filter([$order->shipping_city, $order->shipping_state]));

        return implode(' — ', array_filter([$street, $order->shipping_district, $city, $order->shipping_zip_code]));
    }
}
