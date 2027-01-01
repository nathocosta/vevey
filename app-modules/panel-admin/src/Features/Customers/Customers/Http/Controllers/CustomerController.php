<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\Customers\Http\Controllers;

use App\Data\Support\OptionData;
use App\Data\Support\PageData;
use App\Http\Controllers\Concerns\FlashesToast;
use App\Models\User;
use DomainException;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Vevey\Customers\Actions\RegisterCustomer;
use Vevey\Customers\Actions\UpdateCustomer;
use Vevey\Customers\Enums\BrazilianState;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Models\Customer;
use Vevey\PanelAdmin\Features\Customers\Customers\Data\CustomerDetailData;
use Vevey\PanelAdmin\Features\Customers\Customers\Http\Requests\CreateCustomerRequest;
use Vevey\PanelAdmin\Features\Customers\Customers\Http\Requests\ListCustomersRequest;
use Vevey\PanelAdmin\Features\Customers\Customers\Http\Requests\NewCustomerRequest;
use Vevey\PanelAdmin\Features\Customers\Customers\Http\Requests\ShowCustomerRequest;
use Vevey\PanelAdmin\Features\Customers\Customers\Http\Requests\UpdateCustomerRequest;
use Vevey\PanelAdmin\Features\Customers\Customers\Queries\CustomerDetailQuery;
use Vevey\PanelAdmin\Features\Customers\Customers\Queries\CustomerListQuery;
use Vevey\PanelAdmin\Features\Customers\Customers\Support\CustomerRefusal;

final readonly class CustomerController
{
    use FlashesToast;

    public function index(ListCustomersRequest $request, CustomerListQuery $customers, #[CurrentUser] User $user): Response
    {
        return Inertia::render('customers/index', [
            'page' => fn (): PageData => $customers->page($request),
            'can' => fn (): array => [
                'create' => $user->can('create', Customer::class),
                'delete' => $user->can('delete', Customer::class),
                'deleteMany' => $user->can('deleteAny', Customer::class),
                'restore' => $user->can('restore', Customer::class),
                'restoreMany' => $user->can('restoreAny', Customer::class),
            ],
        ]);
    }

    public function create(NewCustomerRequest $request): Response
    {
        return Inertia::render('customers/create', [
            'contactTypes' => OptionData::allOf(ContactType::class),
            'contactSources' => OptionData::allOf(ContactSource::class),
        ]);
    }

    public function store(CreateCustomerRequest $request, RegisterCustomer $register): RedirectResponse
    {
        $data = $request->toDto();

        try {
            $customer = $register->handle($data);
        } catch (DomainException|InvalidArgumentException $refusal) {
            return back()->withErrors(CustomerRefusal::errors($refusal, $data->email));
        }

        $this->toast(__('panel-admin::customers.customers.created'));

        return to_route('admin.customers.show', $customer->id);
    }

    public function show(ShowCustomerRequest $request, Customer $customer, CustomerDetailQuery $detail, #[CurrentUser] User $user): Response
    {
        return Inertia::render('customers/show', [
            'customer' => fn (): CustomerDetailData => $detail->for($customer, $user),
            'contactTypes' => fn (): array => OptionData::allOf(ContactType::class),
            'contactSources' => fn (): array => OptionData::allOf(ContactSource::class),
            'states' => fn (): array => OptionData::allOf(BrazilianState::class),
        ]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer, UpdateCustomer $update): RedirectResponse
    {
        try {
            $update->handle($request->toDto($customer));
        } catch (DomainException|InvalidArgumentException $refusal) {
            return back()->withErrors(CustomerRefusal::errors($refusal));
        }

        return $this->back(__('panel-admin::customers.customers.saved'));
    }
}
