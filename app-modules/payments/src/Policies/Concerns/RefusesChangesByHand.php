<?php

declare(strict_types=1);

namespace Vevey\Payments\Policies\Concerns;

use App\Models\User;
use Override;

/**
 * Payments are financial records written only by the module's Actions: no permission edits, deletes, restores,
 * copies or reorders one by hand, not even the super admin's.
 */
trait RefusesChangesByHand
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
}
