<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Orders\Pages;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Override;
use Vevey\Orders\Actions\UpdateOrderStatus;
use Vevey\Orders\Enums\DeliveryMethod;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\PaymentStatus;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Filament\Resources\Orders\OrderResource;
use Vevey\Permissions\Enums\Roles;

final class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            Action::make('confirmPayment')
                ->label('Confirmar pagamento')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->visible(function (): bool {
                    /** @var User|null $user */
                    $user = Auth::user();

                    return $this->getOrder()->payment_status === PaymentStatus::Pending
                        && $user instanceof User
                        && $user->hasAnyRole([Roles::SuperAdmin->value, Roles::Admin->value, Roles::Attendant->value]);
                })
                ->requiresConfirmation()
                ->action(function (UpdateOrderStatus $updater): void {
                    $order = $this->getOrder();
                    $updater->handle(
                        order: $order,
                        paymentStatus: PaymentStatus::Paid,
                        fulfillmentStatus: $order->fulfillment_status === FulfillmentStatus::Pending
                            ? FulfillmentStatus::Preparing
                            : null,
                        userId: Auth::id() ? (string) Auth::id() : null,
                        note: 'Pagamento confirmado pelo painel administrativo.',
                    );

                    Notification::make()
                        ->title('Pagamento confirmado')
                        ->success()
                        ->send();

                    $this->refreshFormData(['payment_status', 'fulfillment_status', 'paid_at']);
                }),

            Action::make('updateFulfillment')
                ->label('Atualizar entrega')
                ->icon(Heroicon::OutlinedTruck)
                ->color('info')
                ->visible(fn (): bool => ! in_array($this->getOrder()->fulfillment_status, [FulfillmentStatus::Delivered, FulfillmentStatus::Cancelled], true))
                ->schema([
                    Select::make('fulfillment_status')
                        ->label('Novo status de entrega')
                        ->options(fn (): array => $this->allowedFulfillmentOptions())
                        ->default(fn (): string => $this->getOrder()->fulfillment_status->value)
                        ->required(),
                    Textarea::make('note')
                        ->label('Observação (histórico)')
                        ->rows(2),
                ])
                ->action(function (array $data, UpdateOrderStatus $updater): void {
                    $status = $data['fulfillment_status'] instanceof FulfillmentStatus
                        ? $data['fulfillment_status']
                        : FulfillmentStatus::from((string) $data['fulfillment_status']);

                    $updater->handle(
                        order: $this->getOrder(),
                        fulfillmentStatus: $status,
                        userId: Auth::id() ? (string) Auth::id() : null,
                        note: isset($data['note']) && $data['note'] !== '' ? (string) $data['note'] : null,
                    );

                    Notification::make()
                        ->title('Status de entrega atualizado')
                        ->success()
                        ->send();

                    $this->refreshFormData(['fulfillment_status', 'shipped_at', 'delivered_at', 'cancelled_at']);
                }),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function allowedFulfillmentOptions(): array
    {
        $order = $this->getOrder();
        $excluded = $order->delivery_method === DeliveryMethod::Pickup
            ? FulfillmentStatus::Shipped
            : FulfillmentStatus::Ready;

        $options = [];
        foreach (FulfillmentStatus::cases() as $status) {
            if ($status === $excluded && $order->fulfillment_status !== $status) {
                continue;
            }
            $options[$status->value] = $status->getLabel();
        }

        return $options;
    }

    private function getOrder(): Order
    {
        /** @var Order $record */
        $record = $this->getRecord();

        return $record;
    }
}
