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
use Vevey\Inventory\Actions\CountStock;
use Vevey\Inventory\DTOs\CountedStockItemData;
use Vevey\Inventory\DTOs\CountStockData;
use Vevey\Inventory\Models\StockOperation;

/**
 * "Contagem": people type what they counted on the shelf, never the new balance (ADR 5); the difference becomes an
 * adjustment. The operation id is generated when the modal opens, so the same submit twice adjusts once.
 */
final class CountStockAction
{
    public static function make(): Action
    {
        return Action::make('count')
            ->label(__('panel-admin::inventory.count.label'))
            ->modalHeading(__('panel-admin::inventory.count.heading'))
            ->modalDescription(__('panel-admin::inventory.count.description'))
            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
            ->color('gray')
            ->authorize(static fn (): bool => Gate::allows('create', StockOperation::class))
            ->schema([
                Hidden::make('operation_id')
                    ->default(fn (): string => (string) Str::uuid7())
                    ->required()
                    ->uuid(),
                TextInput::make('note')
                    ->label(__('panel-admin::inventory.fields.note'))
                    ->placeholder(__('panel-admin::inventory.count.note_placeholder'))
                    ->maxLength(255),
                Repeater::make('items')
                    ->label(__('panel-admin::inventory.fields.items'))
                    ->schema([
                        ProductSelect::make()
                            ->columnSpan(2),
                        TextInput::make('counted_quantity')
                            ->label(__('panel-admin::inventory.fields.counted_quantity'))
                            ->integer()
                            ->minValue(0)
                            ->required(),
                        TextInput::make('note')
                            ->label(__('panel-admin::inventory.fields.reason'))
                            ->placeholder(__('panel-admin::inventory.count.reason_placeholder'))
                            ->maxLength(255),
                    ])
                    ->columns(4)
                    ->minItems(1)
                    ->defaultItems(1)
                    ->addActionLabel(__('panel-admin::inventory.add_item')),
            ])
            ->action(function (array $data, CountStock $countStock): void {
                try {
                    $countStock->handle(new CountStockData(
                        operationId: $data['operation_id'],
                        userId: Auth::user()?->id,
                        items: array_values(array_map(
                            static fn (array $item): CountedStockItemData => new CountedStockItemData($item['product_id'], (int) $item['counted_quantity'], ($item['note'] ?? null) ?: null),
                            $data['items'],
                        )),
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
                    ->title(__('panel-admin::inventory.count.done'))
                    ->send();
            });
    }
}
