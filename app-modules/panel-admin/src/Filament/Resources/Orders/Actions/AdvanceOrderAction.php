<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Orders\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Vevey\Orders\Actions\MoveOrderFulfillment;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Exceptions\FulfillmentStepRefused;
use Vevey\Orders\Models\Order;

/**
 * One button that takes the order to its next step of separation and delivery. The step is fixed when the modal opens, so
 * two people on the same order, or a double click, never skip one.
 */
final class AdvanceOrderAction
{
    public static function make(): Action
    {
        return Action::make('advance')
            ->label(fn (Order $record): string => __('panel-admin::orders.advance.' . ($record->nextFulfillmentStatus()->value ?? 'none')))
            ->icon(Heroicon::OutlinedArrowRight)
            ->authorize('update')
            ->visible(fn (Order $record): bool => $record->nextFulfillmentStatus() instanceof FulfillmentStatus)
            ->requiresConfirmation()
            ->fillForm(fn (Order $record): array => ['to' => $record->nextFulfillmentStatus()?->value])
            ->schema(fn (Order $record): array => [
                Hidden::make('to')
                    ->required()
                    ->in(array_column(FulfillmentStatus::cases(), 'value')),
                TextInput::make('tracking_code')
                    ->label(__('panel-admin::orders.fields.tracking_code'))
                    ->maxLength(255)
                    ->visible($record->nextFulfillmentStatus()?->isShipped() === true),
            ])
            ->action(function (array $data, Order $record, MoveOrderFulfillment $move): void {
                try {
                    $order = $move->handle($record->id, FulfillmentStatus::from($data['to']), Auth::user()?->id, ($data['tracking_code'] ?? null) ?: null);
                } catch (FulfillmentStepRefused) {
                    Notification::make()->danger()->title(__('panel-admin::orders.refused.title'))->body(__('panel-admin::orders.refused.changed'))->send();

                    return;
                } finally {
                    $record->refresh();
                }

                Notification::make()->success()->title(__('panel-admin::orders.advance.done', ['status' => $order->fulfillmentStatus->getLabel()]))->send();
            });
    }
}
