<?php

declare(strict_types=1);

namespace Vevey\Inventory\Policies;

use App\Models\User;
use Override;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Permissions\Policies\ModelPolicy;

/**
 * Reservations are created and resolved only by the inventory Actions, called by orders: people read them, and no
 * permission edits one by hand, not even the super admin's.
 */
final class StockReservationPolicy extends ModelPolicy
{
    #[Override]
    public function create(User $user): bool
    {
        return false;
    }

    #[Override]
    public function update(User $user): bool
    {
        return false;
    }

    #[Override]
    public function delete(User $user): bool
    {
        return false;
    }

    #[Override]
    public function restore(User $user): bool
    {
        return false;
    }

    #[Override]
    public function forceDelete(User $user): bool
    {
        return false;
    }

    #[Override]
    public function deleteAny(User $user): bool
    {
        return false;
    }

    #[Override]
    public function restoreAny(User $user): bool
    {
        return false;
    }

    #[Override]
    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    #[Override]
    public function replicate(User $user): bool
    {
        return false;
    }

    #[Override]
    public function reorder(User $user): bool
    {
        return false;
    }

    protected function model(): string
    {
        return StockReservation::class;
    }
}
