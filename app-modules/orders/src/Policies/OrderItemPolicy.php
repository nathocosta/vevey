<?php

declare(strict_types=1);

namespace Vevey\Orders\Policies;

use App\Models\User;
use Override;
use Vevey\Orders\Models\OrderItem;
use Vevey\Orders\Policies\Concerns\RefusesChangesByHand;
use Vevey\Permissions\Policies\ModelPolicy;

/**
 * The lines are written with their order: people only read them.
 */
final class OrderItemPolicy extends ModelPolicy
{
    use RefusesChangesByHand;

    #[Override]
    public function create(User $user): bool
    {
        return false;
    }

    protected function model(): string
    {
        return OrderItem::class;
    }
}
