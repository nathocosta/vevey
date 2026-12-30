<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Customers\Pages;

use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;
use Override;
use Vevey\PanelAdmin\Filament\Resources\Customers\CustomerResource;

/**
 * The customer read-only, with their contacts and addresses: what logistics sees (they read but do not edit), and
 * where the global search leads whoever cannot edit.
 */
final class ViewCustomer extends ViewRecord
{
    protected static string $resource = CustomerResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            RestoreAction::make(),
        ];
    }
}
