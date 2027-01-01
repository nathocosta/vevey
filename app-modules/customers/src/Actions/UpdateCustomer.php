<?php

declare(strict_types=1);

namespace Vevey\Customers\Actions;

use App\Exceptions\TextIsBlank;
use App\Exceptions\TextIsTooLong;
use App\Support\DomainText;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Vevey\Customers\DTOs\CustomerData;
use Vevey\Customers\DTOs\UpdateCustomerData;
use Vevey\Customers\Exceptions\CustomerAlreadyRegistered;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Exceptions\InvalidCpf;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Support\ContactNormalizer;

/**
 * Changes a customer's name and CPF. The CPF stays unique among all customers, deleted ones included; when another
 * write takes the same CPF at the same moment, the database unique index decides and the loser still gets
 * CustomerAlreadyRegistered.
 */
final class UpdateCustomer
{
    /**
     * @throws CustomerAlreadyRegistered when the CPF belongs to another customer, deleted ones included
     * @throws CustomerIsDeleted|InvalidCpf
     * @throws TextIsBlank|TextIsTooLong
     */
    public function handle(UpdateCustomerData $data): CustomerData
    {
        $cpf = filled($data->cpf) ? ContactNormalizer::cpf($data->cpf) : null;

        try {
            return DB::transaction(function () use ($data, $cpf): CustomerData {
                $customer = Customer::lockForChange($data->customerId);

                $this->ensureCpfAvailable($customer, $cpf);

                $customer->update(['name' => DomainText::required('name', $data->name), 'cpf' => $cpf]);

                return CustomerData::fromModel($customer->loadMissing('identities'));
            });
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            $this->ensureCpfAvailable(Customer::withTrashed()->findOrFail($data->customerId), $cpf);

            throw $uniqueConstraintViolationException;
        }
    }

    private function ensureCpfAvailable(Customer $customer, ?string $cpf): void
    {
        if ($cpf === null) {
            return;
        }

        $existing = Customer::withTrashed()->where('cpf', $cpf)->whereKeyNot($customer->getKey())->first();

        if ($existing instanceof Customer) {
            throw new CustomerAlreadyRegistered('cpf', $existing->id, $existing->trashed());
        }
    }
}
