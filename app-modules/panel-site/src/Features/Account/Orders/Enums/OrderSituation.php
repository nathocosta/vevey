<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Orders\Enums;

use App\Contracts\Enums\HasDescription;
use App\Contracts\Enums\HasLabel;
use App\Contracts\Enums\HasTone;
use App\Enums\Tone;
use Vevey\Orders\Actions\PlaceOrder;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Models\Order;

/**
 * Where an order stands for who bought it: the payment and the delivery of ADR 4 as one sentence, never stored.
 */
enum OrderSituation: string implements HasDescription, HasLabel, HasTone
{
    case AwaitingPayment = 'awaiting_payment';
    case PaymentLate = 'payment_late';
    case PaymentRefused = 'payment_refused';
    case UnderReview = 'under_review';
    case Received = 'received';
    case Preparing = 'preparing';
    case ReadyForPickup = 'ready_for_pickup';
    case ReadyToShip = 'ready_to_ship';
    case Shipped = 'shipped';
    case PickedUp = 'picked_up';
    case Delivered = 'delivered';
    case Refunded = 'refunded';
    case Cancelled = 'cancelled';

    public static function of(Order $order): self
    {
        $isPickup = $order->delivery_method->isPickup();

        return match (true) {
            $order->isPaidAfterCancelled(), $order->isWaitingForStockDecision() => self::UnderReview,
            $order->payment_status->isRefunded() => self::Refunded,
            $order->cancelled_at !== null, $order->fulfillment_status->isCancelled() => self::Cancelled,
            $order->payment_status->isFailed() => self::PaymentRefused,
            $order->payment_status->isExpired() => self::PaymentLate,
            $order->payment_status->isPending() => $order->created_at?->addMinutes(PlaceOrder::MINUTES_TO_PAY)->isPast() === true
                ? self::PaymentLate
                : self::AwaitingPayment,
            default => match ($order->fulfillment_status) {
                FulfillmentStatus::Pending => self::Received,
                FulfillmentStatus::Preparing => self::Preparing,
                FulfillmentStatus::Ready => $isPickup ? self::ReadyForPickup : self::ReadyToShip,
                FulfillmentStatus::Shipped => self::Shipped,
                FulfillmentStatus::Delivered => $isPickup ? self::PickedUp : self::Delivered,
                FulfillmentStatus::Cancelled => self::Cancelled,
            },
        };
    }

    public function isAwaitingPayment(): bool
    {
        return $this === self::AwaitingPayment;
    }

    public function isPaymentLate(): bool
    {
        return $this === self::PaymentLate;
    }

    public function isPaymentRefused(): bool
    {
        return $this === self::PaymentRefused;
    }

    public function isUnderReview(): bool
    {
        return $this === self::UnderReview;
    }

    public function isReceived(): bool
    {
        return $this === self::Received;
    }

    public function isPreparing(): bool
    {
        return $this === self::Preparing;
    }

    public function isReadyForPickup(): bool
    {
        return $this === self::ReadyForPickup;
    }

    public function isReadyToShip(): bool
    {
        return $this === self::ReadyToShip;
    }

    public function isShipped(): bool
    {
        return $this === self::Shipped;
    }

    public function isPickedUp(): bool
    {
        return $this === self::PickedUp;
    }

    public function isDelivered(): bool
    {
        return $this === self::Delivered;
    }

    public function isRefunded(): bool
    {
        return $this === self::Refunded;
    }

    public function isCancelled(): bool
    {
        return $this === self::Cancelled;
    }

    /**
     * The order is on its way from paid to the customer's hands, so its steps are worth showing.
     */
    public function isUnderWay(): bool
    {
        return match ($this) {
            self::Received, self::Preparing, self::ReadyForPickup, self::ReadyToShip, self::Shipped, self::PickedUp, self::Delivered => true,
            self::AwaitingPayment, self::PaymentLate, self::PaymentRefused, self::UnderReview, self::Refunded, self::Cancelled => false,
        };
    }

    /**
     * Paid and not handed over yet: giving up now means a refund.
     */
    public function isPaidAndAtTheShop(): bool
    {
        return in_array($this, [self::Received, self::Preparing, self::ReadyForPickup, self::ReadyToShip], true);
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'Falta pagar',
            self::PaymentLate => 'O Pix venceu',
            self::PaymentRefused => 'Pagamento recusado',
            self::UnderReview => 'A loja está conferindo',
            self::Received => 'Pagamento confirmado',
            self::Preparing => 'Estamos separando',
            self::ReadyForPickup => 'Pronto para retirar',
            self::ReadyToShip => 'Pronto para envio',
            self::Shipped => 'Saiu para entrega',
            self::PickedUp => 'Retirado',
            self::Delivered => 'Entregue',
            self::Refunded => 'Dinheiro devolvido',
            self::Cancelled => 'Pedido cancelado',
        };
    }

    public function getTone(): Tone
    {
        return match ($this) {
            self::AwaitingPayment => Tone::Warning,
            self::PaymentLate, self::PaymentRefused, self::Cancelled => Tone::Danger,
            self::UnderReview => Tone::Primary,
            self::Received, self::Preparing, self::ReadyForPickup, self::ReadyToShip, self::Shipped => Tone::Info,
            self::PickedUp, self::Delivered => Tone::Success,
            self::Refunded => Tone::Neutral,
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'Pague o Pix para a loja começar a separar.',
            self::PaymentLate => 'O prazo para pagar acabou. Se você já pagou, a confirmação aparece aqui. Se não, faça um pedido novo.',
            self::PaymentRefused => 'Nada foi cobrado. Faça um pedido novo para tentar de novo.',
            self::UnderReview => 'Seu pagamento chegou com o pedido já cancelado ou fora do prazo. A loja vai resolver com você.',
            self::Received => 'A loja já recebeu o pedido e vai separar.',
            self::Preparing => 'A loja está separando o que você comprou.',
            self::ReadyForPickup => 'Diga o número do pedido no balcão.',
            self::ReadyToShip => 'Está embalado e sai para entrega em seguida.',
            self::Shipped => 'Está a caminho do seu endereço.',
            self::PickedUp => 'Você já retirou este pedido na loja.',
            self::Delivered => 'O pedido foi entregue no seu endereço.',
            self::Refunded => 'O valor pago voltou para você.',
            self::Cancelled => 'Nada será cobrado nem separado.',
        };
    }
}
