<?php

declare(strict_types=1);

namespace Vevey\Orders\Policies;

use App\Models\User;
use Override;
use Vevey\Orders\Models\OrderStatusHistory;
use Vevey\Orders\Policies\Concerns\RefusesChangesByHand;
use Vevey\Permissions\Policies\ModelPolicy;

/**
 * The history is written with each change of status: people only read them.
 */
final class OrderStatusHistoryPolicy extends ModelPolicy
{
    use RefusesChangesByHand;

    #[Override]
    public function create(User $user): bool
    {
        return false;
    }

    protected function model(): string
    {
        return OrderStatusHistory::class;
    }
}
