<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\StockLevels\Pages;

use Filament\Resources\Pages\ListRecords;
use Override;
use Vevey\PanelAdmin\Filament\Resources\StockLevels\Actions\CountStockAction;
use Vevey\PanelAdmin\Filament\Resources\StockLevels\Actions\ReceiveStockAction;
use Vevey\PanelAdmin\Filament\Resources\StockLevels\StockLevelResource;

final class ListStockLevels extends ListRecords
{
    protected static string $resource = StockLevelResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            ReceiveStockAction::make(),
            CountStockAction::make(),
        ];
    }
}
