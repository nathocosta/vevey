<?php

declare(strict_types=1);

namespace Vevey\Inventory\Policies;

use App\Models\User;
use Override;
use Vevey\Inventory\Models\StockOperation;
use Vevey\Permissions\Policies\ModelPolicy;

/**
 * `create` is "may post a receipt or a count" (decided 2026-12-20). Operations are append-only: no permission
 * changes, deletes or copies one, not even the super admin's.
 */
final class StockOperationPolicy extends ModelPolicy
{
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
        return StockOperation::class;
    }
}
