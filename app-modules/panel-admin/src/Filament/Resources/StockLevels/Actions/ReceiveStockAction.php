<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\StockLevels\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Vevey\Inventory\Actions\ReceiveStock;
use Vevey\Inventory\DTOs\ReceiveStockData;
use Vevey\Inventory\DTOs\StockItemData;
use Vevey\Inventory\Models\StockOperation;

/**
 * "Entrada": goods that arrived (supplier invoice or kitchen production). The operation id is generated when the
 * modal opens, so submitting the same form twice is recorded once (decided 2026-12-20).
 */
final class ReceiveStockAction
{
    public static function make(): Action
    {
        return Action::make('receive')
            ->label(__('panel-admin::inventory.receive.label'))
            ->modalHeading(__('panel-admin::inventory.receive.heading'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->authorize(static fn (): bool => Gate::allows('create', StockOperation::class))
            ->schema([
                Hidden::make('operation_id')
                    ->default(fn (): string => (string) Str::uuid7())
                    ->required()
                    ->uuid(),
                TextInput::make('document')
                    ->label(__('panel-admin::inventory.fields.document'))
                    ->placeholder('NF 4512')
                    ->maxLength(255),
                TextInput::make('note')
                    ->label(__('panel-admin::inventory.fields.note'))
                    ->maxLength(255),
                Repeater::make('items')
                    ->label(__('panel-admin::inventory.fields.items'))
                    ->schema([
                        ProductSelect::make()
                            ->columnSpan(3),
                        TextInput::make('quantity')
                            ->label(__('panel-admin::inventory.fields.quantity'))
                            ->integer()
                            ->minValue(1)
                            ->required(),
                    ])
                    ->columns(4)
                    ->minItems(1)
                    ->defaultItems(1)
                    ->addActionLabel(__('panel-admin::inventory.add_item')),
            ])
            ->action(function (array $data, ReceiveStock $receiveStock): void {
                try {
                    $receiveStock->handle(new ReceiveStockData(
                        operationId: $data['operation_id'],
                        userId: Auth::user()?->id,
                        items: array_values(array_map(
                            static fn (array $item): StockItemData => new StockItemData($item['product_id'], (int) $item['quantity']),
                            $data['items'],
                        )),
                        document: $data['document'] ?: null,
                        note: $data['note'] ?: null,
                    ));
                } catch (InvalidArgumentException) {
                    Notification::make()
                        ->danger()
                        ->title(__('panel-admin::inventory.refused'))
                        ->body(__('panel-admin::inventory.refused_body'))
                        ->persistent()
                        ->send();

                    return;
                }

                Notification::make()
                    ->success()
                    ->title(__('panel-admin::inventory.receive.done'))
                    ->send();
            });
    }
}
