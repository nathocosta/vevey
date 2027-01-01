<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\Customers\Queries;

use App\Data\Support\PageData;
use App\Support\TableQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;
use Vevey\Customers\Support\ContactNormalizer;
use Vevey\PanelAdmin\Features\Customers\Customers\Data\CustomerRowData;

/**
 * The search box goes through Customer::search(): name, CPF, or a phone, email or Instagram typed in any format, retired
 * contacts included, so the attendant finds the customer by the number on the screen (RF013).
 */
final readonly class CustomerListQuery
{
    public function page(Request $request): PageData
    {
        $base = Customer::query()
            ->select('customers.*')
            ->with(['identities' => static fn (HasMany $identities) => $identities->whereNull('retired_at')->where('is_primary', true)]);

        $customers = QueryBuilder::for($base, $request)
            ->allowedFilters(
                AllowedFilter::callback('search', $this->search(...)),
                AllowedFilter::callback('has_account', static fn (Builder $query, mixed $value) => $value
                    ? $query->whereNotNull('email')->whereNotNull('password')
                    : $query->where(static fn (Builder $query) => $query->whereNull('email')->orWhereNull('password'))),
                AllowedFilter::trashed(),
            )
            ->allowedSorts('name', 'created_at')
            ->defaultSort('name')
            ->orderBy('id')
            ->paginate(TableQuery::perPage($request->query()), page: TableQuery::page($request->query()));

        return PageData::of($customers, CustomerRowData::fromModel(...));
    }

    /**
     * The two subqueries tell the list whether the contact typed is one the customer still uses or an old one (ADR 7).
     *
     * @param  Builder<Customer>  $query
     */
    private function search(Builder $query, mixed $value): void
    {
        $search = TableQuery::text($value);
        $query->search($search);

        $candidates = ContactNormalizer::candidates($search);
        if ($candidates === []) {
            return;
        }

        $matching = static fn (): Builder => CustomerIdentity::query()
            ->whereColumn('customer_identities.customer_id', 'customers.id')
            ->where(static function (Builder $identities) use ($candidates): void {
                foreach ($candidates as $candidate) {
                    $identities->orWhere(static fn (Builder $match) => $match->where('type', $candidate['type'])->where('value', $candidate['value']));
                }
            });

        $query->addSelect([
            'retired_match' => $matching()->whereNotNull('retired_at')->select('value')->latest('retired_at')->limit(1),
            'active_match' => $matching()->whereNull('retired_at')->selectRaw('1')->limit(1),
        ]);
    }
}
