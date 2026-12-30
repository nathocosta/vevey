<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\StockLevels;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;
use Vevey\Inventory\Models\StockLevel;
use Vevey\PanelAdmin\Filament\Resources\StockLevels\Pages\ListStockLevels;
use Vevey\PanelAdmin\Filament\Resources\StockLevels\Tables\StockLevelsTable;

/**
 * The balance of every product, read only: on hand changes only through a receipt, a count or a sale (ADR 2 and 5),
 * so there is no create or edit page. Access is decided by Vevey\Inventory\Policies\StockLevelPolicy.
 */
final class StockLevelResource extends Resource
{
    protected static ?string $model = StockLevel::class;

    protected static ?string $slug = 'stock-levels';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?int $navigationSort = 20;

    #[Override]
    public static function getModelLabel(): string
    {
        return __('panel-admin::inventory.levels.label');
    }

    #[Override]
    public static function getPluralModelLabel(): string
    {
        return __('panel-admin::inventory.levels.plural_label');
    }

    #[Override]
    public static function getNavigationGroup(): string
    {
        return __('panel-admin::inventory.navigation_group');
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return StockLevelsTable::configure($table);
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListStockLevels::route('/'),
        ];
    }
}
