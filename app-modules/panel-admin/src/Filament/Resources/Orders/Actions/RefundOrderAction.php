<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Orders\Actions;

use Brick\Money\Money;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Filament\Resources\Products\Schemas\MoneyInput;
use Vevey\PanelAdmin\Support\Reais;
use Vevey\Payments\Actions\RefundPayment;
use Vevey\Payments\DTOs\RefundPaymentData;
use Vevey\Payments\Enums\PaymentRefundStatus;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Models\PaymentRefund;

/**
 * Gives back all or part of a payment of the order (only the owner may). The provider may take a while or refuse, and neither
 * is an error, so the message says how the refund stands. The stock does not come back by itself.
 */
final class RefundOrderAction
{
    public static function make(): Action
    {
        return Action::make('refund')
            ->label(__('panel-admin::orders.refund.label'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('danger')
            ->authorize(static fn (): bool => Gate::allows('create', PaymentRefund::class))
            ->visible(fn (Order $record): bool => self::refundable($record)->isNotEmpty())
            ->modalDescription(__('panel-admin::orders.refund.description'))
            ->fillForm(function (Order $record): array {
                $payment = self::refundable($record)->first();

                return ['payment_id' => $payment?->id, 'amount' => $payment?->refundableAmount()->getMinorAmount()->toInt()];
            })
            ->schema(fn (Order $record): array => [
                Select::make('payment_id')
                    ->label(__('panel-admin::orders.fields.payment'))
                    ->options(self::refundable($record)->mapWithKeys(fn (Payment $payment): array => [
                        $payment->id => $payment->method->getLabel() . ' — ' . Reais::format($payment->refundableAmount()),
                    ])->all())
                    ->selectablePlaceholder(false)
                    ->live()
                    ->afterStateUpdated(fn (Set $set, ?string $state): mixed => $set('amount', (string) self::refundable($record)->find($state)?->refundableAmount()->getAmount()))
                    ->required(),
                MoneyInput::make('amount')
                    ->label(__('panel-admin::orders.fields.amount'))
                    ->required(),
                TextInput::make('reason')
                    ->label(__('panel-admin::orders.fields.reason'))
                    ->maxLength(255)
                    ->required(),
            ])
            ->action(function (array $data, Order $record, RefundPayment $refundPayment): void {
                /** @var Money $amount */
                $amount = $data['amount'];

                try {
                    $status = $refundPayment->handle(new RefundPaymentData($data['payment_id'], $amount, $data['reason'], Auth::user()?->id))->status;
                } catch (DomainException|InvalidArgumentException) {
                    Notification::make()->danger()->title(__('panel-admin::orders.refused.title'))->body(__('panel-admin::orders.refund.not_refundable'))->persistent()->send();

                    return;
                } finally {
                    $record->refresh();
                }

                $notification = Notification::make()->title(__("panel-admin::orders.refund.{$status->value}"));
                match ($status) {
                    PaymentRefundStatus::Succeeded => $notification->success()->send(),
                    PaymentRefundStatus::Pending => $notification->warning()->send(),
                    PaymentRefundStatus::Failed => $notification->danger()->persistent()->send(),
                };
            });
    }

    /**
     * @return Collection<int, Payment>
     */
    private static function refundable(Order $order): Collection
    {
        return Payment::query()
            ->with('refunds')
            ->where('order_id', $order->id)
            ->oldest()
            ->get()
            ->filter(fn (Payment $payment): bool => $payment->status->isRefundable() && $payment->refundableAmount()->isPositive())
            ->values();
    }
}
