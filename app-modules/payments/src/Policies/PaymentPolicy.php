<?php

declare(strict_types=1);

namespace Vevey\Payments\Policies;

use App\Models\User;
use Override;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Policies\Concerns\RefusesChangesByHand;
use Vevey\Permissions\Policies\ModelPolicy;

/**
 * A charge is opened by CreateCharge or RecordManualPayment and changed only from the provider's answers: people read it.
 */
final class PaymentPolicy extends ModelPolicy
{
    use RefusesChangesByHand;

    #[Override]
    public function create(User $user): bool
    {
        return false;
    }

    protected function model(): string
    {
        return Payment::class;
    }
}
