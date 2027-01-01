<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Orders\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Vevey\Orders\Actions\TakeStockOfPaidOrder;
use Vevey\Orders\Exceptions\StockDecisionRefused;
use Vevey\Orders\Models\Order;
use Vevey\Payments\Models\PaymentRefund;

/**
 * "Entregar mesmo assim": the order was paid after its reservation expired, and the owner checked the shelf (ADR 2). The
 * alternative is refunding, so whoever may refund decides.
 */
final class TakeStockAction
{
    public static function make(): Action
    {
        return Action::make('takeStock')
            ->label(__('panel-admin::orders.take_stock.label'))
            ->icon(Heroicon::OutlinedArchiveBoxArrowDown)
            ->color('warning')
            ->authorize(static fn (): bool => Gate::allows('create', PaymentRefund::class))
            ->visible(fn (Order $record): bool => $record->isWaitingForStockDecision())
            ->requiresConfirmation()
            ->modalDescription(__('panel-admin::orders.take_stock.description'))
            ->action(function (Order $record, TakeStockOfPaidOrder $takeStock): void {
                try {
                    $takeStock->handle($record->id, Auth::user()?->id);
                } catch (StockDecisionRefused) {
                    Notification::make()->danger()->title(__('panel-admin::orders.refused.title'))->body(__('panel-admin::orders.refused.changed'))->send();

                    return;
                } finally {
                    $record->refresh();
                }

                Notification::make()->success()->title(__('panel-admin::orders.take_stock.done'))->send();
            });
    }
}
