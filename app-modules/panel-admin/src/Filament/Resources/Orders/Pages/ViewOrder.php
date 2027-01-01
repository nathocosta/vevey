<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Orders\Pages;

use Filament\Resources\Pages\ViewRecord;
use Override;
use Vevey\PanelAdmin\Filament\Resources\Orders\Actions\AdvanceOrderAction;
use Vevey\PanelAdmin\Filament\Resources\Orders\Actions\RefundOrderAction;
use Vevey\PanelAdmin\Filament\Resources\Orders\Actions\TakeStockAction;
use Vevey\PanelAdmin\Filament\Resources\Orders\OrderResource;

final class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            AdvanceOrderAction::make(),
            TakeStockAction::make(),
            RefundOrderAction::make(),
        ];
    }
}
