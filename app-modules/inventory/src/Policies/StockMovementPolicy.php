<?php

declare(strict_types=1);

namespace Vevey\Inventory\Policies;

use App\Models\User;
use Override;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Permissions\Policies\ModelPolicy;

/**
 * The ledger is append-only and written only by the inventory Actions (ADR 2): people read it, and no permission
 * creates, changes or deletes a line by hand, not even the super admin's.
 */
final class StockMovementPolicy extends ModelPolicy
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
        return StockMovement::class;
    }
}
