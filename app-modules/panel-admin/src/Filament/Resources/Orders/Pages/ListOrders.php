<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Orders\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Override;
use Vevey\PanelAdmin\Filament\Pages\PointOfSale;
use Vevey\PanelAdmin\Filament\Resources\Orders\OrderResource;

final class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            Action::make('pointOfSale')
                ->label(__('panel-admin::orders.pos.label'))
                ->icon(Heroicon::OutlinedCalculator)
                ->visible(PointOfSale::canAccess(...))
                ->url(fn (): string => PointOfSale::getUrl()),
        ];
    }
}
