<?php

declare(strict_types=1);

namespace Vevey\Customers\Policies;

use Vevey\Customers\Models\CustomerIdentity;
use Vevey\Permissions\Policies\ModelPolicy;

/**
 * Staff access through RBAC (config/rbac.php). The customer's own access, on the customers guard, is decided when the
 * store's account area exists (panel-site).
 */
final class CustomerIdentityPolicy extends ModelPolicy
{
    protected function model(): string
    {
        return CustomerIdentity::class;
    }
}
