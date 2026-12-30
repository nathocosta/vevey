<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Customers\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Override;
use Vevey\Customers\Actions\RegisterCustomer;
use Vevey\Customers\DTOs\ContactItemData;
use Vevey\Customers\DTOs\RegisterCustomerData;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Exceptions\ContactAlreadyInUse;
use Vevey\Customers\Exceptions\CustomerAlreadyRegistered;
use Vevey\Customers\Exceptions\InvalidContact;
use Vevey\Customers\Exceptions\InvalidCpf;
use Vevey\Customers\Models\Customer;
use Vevey\PanelAdmin\Filament\Resources\Customers\CustomerResource;
use Vevey\PanelAdmin\Filament\Resources\Customers\Schemas\CustomerRules;

/**
 * The staff registers a customer without password (ADR 7): the customer activates the store login later.
 * Registration goes through the customers module's RegisterCustomer, which also adds the contacts.
 */
final class CreateCustomer extends CreateRecord
{
    protected static string $resource = CustomerResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    #[Override]
    protected function handleRecordCreation(array $data): Model
    {
        /** @var list<array{type: ContactType|string, value: string}> $contacts */
        $contacts = array_values($data['contacts'] ?? []);

        try {
            $customer = resolve(RegisterCustomer::class)->handle(new RegisterCustomerData(
                name: $data['name'],
                source: $data['source'] instanceof ContactSource ? $data['source'] : ContactSource::from($data['source']),
                cpf: $data['cpf'] ?? null,
                email: $data['email'] ?? null,
                contacts: array_map(static fn (array $contact): ContactItemData => new ContactItemData(
                    type: $contact['type'] instanceof ContactType ? $contact['type'] : ContactType::from($contact['type']),
                    value: $contact['value'],
                ), $contacts),
            ));
        } catch (CustomerAlreadyRegistered $exception) {
            throw ValidationException::withMessages(['data.' . $exception->field => CustomerRules::alreadyRegisteredMessage($exception)]);
        } catch (ContactAlreadyInUse $exception) {
            throw ValidationException::withMessages([$this->contactField($exception->type, $exception->value, $data) => CustomerRules::contactInUseMessage($exception)]);
        } catch (InvalidContact $exception) {
            throw ValidationException::withMessages([$this->contactField($exception->type, $exception->value, $data) => CustomerRules::invalidContactMessage($exception->type)]);
        } catch (InvalidCpf) {
            throw ValidationException::withMessages(['data.cpf' => __('panel-admin::customers.errors.invalid_cpf')]);
        }

        return Customer::query()->findOrFail($customer->id);
    }

    /**
     * The login email is also an email contact: a problem with it belongs on the email field, not on the contacts.
     *
     * @param  array<string, mixed>  $data
     */
    private function contactField(ContactType $type, string $value, array $data): string
    {
        $email = is_string($data['email'] ?? null) ? mb_strtolower(mb_trim($data['email'])) : null;

        return $type->isEmail() && $email !== null && $email === mb_strtolower(mb_trim($value)) ? 'data.email' : 'data.contacts';
    }
}
