<?php

declare(strict_types=1);

namespace Vevey\Orders\Policies;

use App\Models\User;
use Override;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Policies\Concerns\RefusesChangesByHand;
use Vevey\Permissions\Policies\ModelPolicy;

/**
 * CRUD is reused, like the stock and the refunds: `create` is placing an order for a customer, at the counter; `update` is
 * walking it along separation and delivery. Nobody edits an order by hand: the panel has no edit page.
 */
final class OrderPolicy extends ModelPolicy
{
    use RefusesChangesByHand;

    /**
     * The one change allowed, so it answers by the permission instead of the trait's refusal.
     */
    #[Override]
    public function update(User $user): bool
    {
        return parent::update($user);
    }

    protected function model(): string
    {
        return Order::class;
    }
}
