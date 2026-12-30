<?php

declare(strict_types=1);

namespace Vevey\Payments\Policies;

use App\Models\User;
use Override;
use Vevey\Payments\Models\PaymentEvent;
use Vevey\Payments\Policies\Concerns\RefusesChangesByHand;
use Vevey\Permissions\Policies\ModelPolicy;

/**
 * Webhook notices are stored by the webhook route and kept as they came: only the super admin reads them.
 */
final class PaymentEventPolicy extends ModelPolicy
{
    use RefusesChangesByHand;

    #[Override]
    public function create(User $user): bool
    {
        return false;
    }

    protected function model(): string
    {
        return PaymentEvent::class;
    }
}
