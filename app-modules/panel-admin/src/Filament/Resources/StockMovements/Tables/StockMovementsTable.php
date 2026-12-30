<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\StockMovements\Tables;

use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Vevey\Inventory\Enums\StockMovementDirection;
use Vevey\Inventory\Enums\StockMovementReason;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Inventory\Models\StockOperation;
use Vevey\Orders\Models\Order;

/**
 * Newest first. The origin column names the invoice of a receipt, the count, or the order number of a sale.
 */
final class StockMovementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['product', 'user', 'reference']))
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('panel-admin::inventory.fields.created_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('product.sku')
                    ->label(__('panel-admin::inventory.fields.sku'))
                    ->searchable(),
                TextColumn::make('product.name')
                    ->label(__('panel-admin::inventory.fields.product'))
                    ->weight(FontWeight::Medium)
                    ->searchable(),
                TextColumn::make('reason')
                    ->label(__('panel-admin::inventory.fields.reason_type'))
                    ->badge(),
                TextColumn::make('qty')
                    ->label(__('panel-admin::inventory.fields.quantity'))
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? "+{$state}" : (string) $state)
                    ->color(fn (StockMovement $record): string => $record->direction->isIn() ? 'success' : 'danger')
                    ->weight(FontWeight::Bold),
                TextColumn::make('balance_after')
                    ->label(__('panel-admin::inventory.fields.balance_after'))
                    ->numeric(),
                TextColumn::make('origin')
                    ->label(__('panel-admin::inventory.fields.origin'))
                    ->state(fn (StockMovement $record): string => self::origin($record)),
                TextColumn::make('user.name')
                    ->label(__('panel-admin::inventory.fields.user'))
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('note')
                    ->label(__('panel-admin::inventory.fields.note'))
                    ->placeholder('—')
                    ->limit(40)
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('product')
                    ->label(__('panel-admin::inventory.fields.product'))
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('reason')
                    ->label(__('panel-admin::inventory.fields.reason_type'))
                    ->options(StockMovementReason::class),
                SelectFilter::make('direction')
                    ->label(__('panel-admin::inventory.fields.direction'))
                    ->options(StockMovementDirection::class),
            ]);
    }

    private static function origin(StockMovement $movement): string
    {
        $reference = $movement->getRelationValue('reference');

        return match (true) {
            $reference instanceof Order => __('panel-admin::inventory.origin.order', ['number' => $reference->number]),
            $reference instanceof StockOperation && $reference->type->isCount() => __('panel-admin::inventory.origin.count'),
            $reference instanceof StockOperation => $reference->document ?? __('panel-admin::inventory.origin.receipt'),
            default => $movement->reference_type,
        };
    }
}
