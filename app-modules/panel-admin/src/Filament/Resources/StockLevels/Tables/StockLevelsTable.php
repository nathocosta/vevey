<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\StockLevels\Tables;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Vevey\Inventory\Actions\SetReorderPoint;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Support\StockAvailability;
use Vevey\PanelAdmin\Filament\Resources\StockMovements\StockMovementResource;

/**
 * Reserved and available come from StockAvailability, the same answer the site and the reservations get (ADR 2).
 * Balances only show: the reorder point is the one value people set here, and only with update permission (Admin).
 */
final class StockLevelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query, StockAvailability $availability): Builder => $availability->withAvailable($query->with('product')))
            ->columns([
                TextColumn::make('product.sku')
                    ->label(__('panel-admin::inventory.fields.sku'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('product.name')
                    ->label(__('panel-admin::inventory.fields.product'))
                    ->weight(FontWeight::Medium)
                    ->searchable(),
                TextColumn::make('on_hand')
                    ->label(__('panel-admin::inventory.fields.on_hand'))
                    ->numeric()
                    ->sortable()
                    ->color(fn (StockLevel $record): ?string => $record->isNegative() ? 'danger' : null),
                TextColumn::make('reserved')
                    ->label(__('panel-admin::inventory.fields.reserved'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('available')
                    ->label(__('panel-admin::inventory.fields.available'))
                    ->numeric()
                    ->sortable()
                    ->weight(FontWeight::Bold),
                TextColumn::make('reorder_point')
                    ->label(__('panel-admin::inventory.fields.reorder_point'))
                    ->numeric()
                    ->placeholder('—')
                    ->sortable()
                    ->badge()
                    ->color(fn (StockLevel $record): string => $record->isBelowReorderPoint() ? 'warning' : 'gray')
                    ->icon(fn (StockLevel $record): ?Heroicon => $record->isBelowReorderPoint() ? Heroicon::ExclamationTriangle : null),
                TextColumn::make('updated_at')
                    ->label(__('panel-admin::inventory.fields.updated_at'))
                    ->since()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('available')
            ->filters([
                Filter::make('below_reorder_point')
                    ->label(__('panel-admin::inventory.filters.below_reorder_point'))
                    ->query(self::belowReorderPoint(...)),
                Filter::make('negative')
                    ->label(__('panel-admin::inventory.filters.negative'))
                    ->query(self::negative(...)),
            ])
            ->recordActions([
                Action::make('movements')
                    ->label(__('panel-admin::inventory.movements.plural_label'))
                    ->icon(Heroicon::OutlinedListBullet)
                    ->iconButton()
                    ->tooltip(__('panel-admin::inventory.movements.plural_label'))
                    ->color('gray')
                    ->url(fn (StockLevel $record): string => StockMovementResource::getUrl(parameters: ['filters' => ['product' => ['value' => $record->product_id]]])),
                Action::make('reorderPoint')
                    ->label(__('panel-admin::inventory.fields.reorder_point'))
                    ->icon(Heroicon::OutlinedBellAlert)
                    ->iconButton()
                    ->tooltip(__('panel-admin::inventory.fields.reorder_point'))
                    ->modalHeading(__('panel-admin::inventory.fields.reorder_point'))
                    ->authorize('update')
                    ->fillForm(fn (StockLevel $record): array => ['reorder_point' => $record->reorder_point])
                    ->schema([
                        TextInput::make('reorder_point')
                            ->label(__('panel-admin::inventory.fields.reorder_point'))
                            ->helperText(__('panel-admin::inventory.reorder_point_help'))
                            ->integer()
                            ->minValue(0),
                    ])
                    ->action(fn (array $data, StockLevel $record, SetReorderPoint $setReorderPoint) => $setReorderPoint->handle(
                        $record->product_id,
                        filled($data['reorder_point']) ? (int) $data['reorder_point'] : null,
                    ))
                    ->successNotificationTitle(__('panel-admin::inventory.reorder_point_saved')),
            ]);
    }

    /**
     * @param  Builder<StockLevel>  $query
     * @return Builder<StockLevel>
     */
    private static function belowReorderPoint(Builder $query): Builder
    {
        return $query->belowReorderPoint();
    }

    /**
     * @param  Builder<StockLevel>  $query
     * @return Builder<StockLevel>
     */
    private static function negative(Builder $query): Builder
    {
        return $query->negative();
    }
}
