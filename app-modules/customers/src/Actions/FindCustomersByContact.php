<?php

declare(strict_types=1);

namespace Vevey\Customers\Actions;

use Illuminate\Database\Eloquent\Builder;
use Vevey\Customers\DTOs\ContactData;
use Vevey\Customers\DTOs\CustomerData;
use Vevey\Customers\DTOs\CustomerMatchData;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Models\CustomerIdentity;
use Vevey\Customers\Support\ContactNormalizer;

/**
 * Finds customers by a contact typed in any format ("(11) 98765-4321", "Maria@Mail.com", "@maria"), retired contacts
 * and deleted customers included, so the staff recognizes an old number (ADR 7). One match per customer, with the most
 * relevant contact: a customer holding the number as both phone and WhatsApp shows once. Active matches come first,
 * then retired ones from the most recently retired. A value that is no valid contact finds nothing.
 */
final class FindCustomersByContact
{
    /**
     * @return list<CustomerMatchData>
     */
    public function handle(string $value, ?ContactType $type = null): array
    {
        $candidates = ContactNormalizer::candidates($value, $type);

        if ($candidates === []) {
            return [];
        }

        return array_values(CustomerIdentity::query()
            ->where(function (Builder $query) use ($candidates): void {
                foreach ($candidates as $candidate) {
                    $query->orWhere(fn (Builder $match): Builder => $match->where('type', $candidate['type'])->where('value', $candidate['value']));
                }
            })
            ->with('customer.identities')
            ->orderByRaw('retired_at is not null')
            ->latest('retired_at')
            ->orderByDesc('is_primary')
            ->get()
            ->unique('customer_id')
            ->map(fn (CustomerIdentity $identity): CustomerMatchData => new CustomerMatchData(
                customer: CustomerData::fromModel($identity->customer),
                contact: ContactData::fromModel($identity),
                isRetired: $identity->isRetired(),
            ))
            ->all());
    }
}
