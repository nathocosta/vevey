<?php

declare(strict_types=1);

namespace Vevey\Payments\Policies;

use Vevey\Payments\Models\PaymentRefund;
use Vevey\Payments\Policies\Concerns\RefusesChangesByHand;
use Vevey\Permissions\Policies\ModelPolicy;

/**
 * Creating a refund is refunding a payment (`create_payment_refunds`, decided 2026-12-20). The RefundPayment Action
 * does not check it: the screen that calls it does. Once made, a refund is only changed by the provider's answers.
 */
final class PaymentRefundPolicy extends ModelPolicy
{
    use RefusesChangesByHand;

    protected function model(): string
    {
        return PaymentRefund::class;
    }
}
