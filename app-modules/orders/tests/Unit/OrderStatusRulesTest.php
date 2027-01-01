<?php

declare(strict_types=1);

use Vevey\Orders\Enums\DeliveryMethod;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\OrderPaymentStatus;
use Vevey\Payments\Enums\PaymentStatus;

/*
 * ADR 4: the first rule that fits wins, whatever order the charges came in.
 */
test('the payment status of an order comes from its charges', /** @param list<PaymentStatus> $charges */ function (array $charges, OrderPaymentStatus $expected): void {
    expect(OrderPaymentStatus::fromCharges(array_values($charges)))->toBe($expected);
})->with([
    'no charge' => [[], OrderPaymentStatus::Pending],
    'open' => [[PaymentStatus::Pending], OrderPaymentStatus::Pending],
    'paid after a declined card' => [[PaymentStatus::Failed, PaymentStatus::Paid], OrderPaymentStatus::Paid],
    'paid twice, one refunded' => [[PaymentStatus::Paid, PaymentStatus::Refunded], OrderPaymentStatus::Paid],
    'part refunded' => [[PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded], OrderPaymentStatus::PartiallyRefunded],
    'refunded with another still open' => [[PaymentStatus::Refunded, PaymentStatus::Pending], OrderPaymentStatus::Refunded],
    'declined with another still open' => [[PaymentStatus::Pending, PaymentStatus::Failed], OrderPaymentStatus::Pending],
    'the last one expired' => [[PaymentStatus::Failed, PaymentStatus::Expired], OrderPaymentStatus::Expired],
    'the last one failed' => [[PaymentStatus::Expired, PaymentStatus::Failed], OrderPaymentStatus::Failed],
    'the last one cancelled does not count' => [[PaymentStatus::Expired, PaymentStatus::Cancelled], OrderPaymentStatus::Expired],
    'only cancelled' => [[PaymentStatus::Cancelled], OrderPaymentStatus::Pending],
]);

test('separation and delivery walk one path to the end', function (DeliveryMethod $method, array $path): void {
    $walked = [];
    for ($status = FulfillmentStatus::Pending; $status instanceof FulfillmentStatus; $status = $status->next($method)) {
        $walked[] = $status->value;
    }

    expect($walked)->toBe($path)
        ->and(FulfillmentStatus::Cancelled->next($method))->toBeNull();
})->with([
    'sent' => [DeliveryMethod::Delivery, ['pending', 'preparing', 'ready', 'shipped', 'delivered']],
    'picked up' => [DeliveryMethod::Pickup, ['pending', 'preparing', 'ready', 'delivered']],
]);
