<?php

declare(strict_types=1);

namespace Vevey\Customers\Policies;

use App\Models\User;
use Override;
use Vevey\Customers\Models\Customer;
use Vevey\Permissions\Policies\ModelPolicy;

/**
 * Staff access through RBAC (config/rbac.php). The customer's own access, on the customers guard, is decided when the
 * store's account area exists (panel-site). Nobody deletes a customer for good, the super admin included: their
 * contacts are kept as history and block it (restrictOnDelete). Deleting sends to the trash, restoring brings back.
 */
final class CustomerPolicy extends ModelPolicy
{
    #[Override]
    public function forceDelete(User $user): bool
    {
        return false;
    }

    #[Override]
    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    protected function model(): string
    {
        return Customer::class;
    }
}
