<?php

declare(strict_types=1);

namespace Vevey\Inventory\Policies;

use App\Models\User;
use Override;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Permissions\Policies\ModelPolicy;

/**
 * One balance per product, created and moved only by the inventory Actions. `update` is "may set the reorder point"
 * (decided 2026-12-20); `on_hand` is never typed in (ADR 2 and 5). No permission creates or deletes a balance.
 */
final class StockLevelPolicy extends ModelPolicy
{
    #[Override]
    public function create(User $user): bool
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
        return StockLevel::class;
    }
}
