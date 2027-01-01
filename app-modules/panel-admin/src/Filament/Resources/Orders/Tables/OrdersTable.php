<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Orders\Tables;

use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Vevey\Orders\Enums\DeliveryMethod;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\OrderChannel;
use Vevey\Orders\Enums\OrderPaymentStatus;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Filament\Resources\Products\Tables\MoneyColumn;

/**
 * Newest first, with the two statuses side by side (ADR 4).
 */
final class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')
                    ->label(__('panel-admin::orders.fields.number'))
                    ->weight(FontWeight::Medium)
                    ->searchable()
                    ->copyable(),
                TextColumn::make('created_at')
                    ->label(__('panel-admin::orders.fields.created_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('customer_name')
                    ->label(__('panel-admin::orders.fields.customer_name'))
                    ->searchable(['customer_name', 'customer_email', 'customer_phone']),
                MoneyColumn::make('total_cents')
                    ->label(__('panel-admin::orders.fields.total'))
                    ->sortable(),
                TextColumn::make('channel')
                    ->label(__('panel-admin::orders.fields.channel'))
                    ->badge(),
                TextColumn::make('payment_status')
                    ->label(__('panel-admin::orders.fields.payment_status'))
                    ->badge(),
                TextColumn::make('fulfillment_status')
                    ->label(__('panel-admin::orders.fields.fulfillment_status'))
                    ->badge(),
                TextColumn::make('delivery_method')
                    ->label(__('panel-admin::orders.fields.delivery_method'))
                    ->badge()
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('payment_status')
                    ->label(__('panel-admin::orders.fields.payment_status'))
                    ->options(OrderPaymentStatus::class),
                SelectFilter::make('fulfillment_status')
                    ->label(__('panel-admin::orders.fields.fulfillment_status'))
                    ->options(FulfillmentStatus::class),
                SelectFilter::make('channel')
                    ->label(__('panel-admin::orders.fields.channel'))
                    ->options(OrderChannel::class),
                SelectFilter::make('delivery_method')
                    ->label(__('panel-admin::orders.fields.delivery_method'))
                    ->options(DeliveryMethod::class),
                Filter::make('waiting_for_stock_decision')
                    ->label(__('panel-admin::orders.filters.waiting_for_stock_decision'))
                    ->query(self::waitingForStockDecision(...)),
            ]);
    }

    /**
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    private static function waitingForStockDecision(Builder $query): Builder
    {
        return $query->waitingForStockDecision();
    }
}
