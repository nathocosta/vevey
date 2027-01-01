<?php

declare(strict_types=1);

namespace Vevey\Customers\Actions;

use App\Exceptions\TextIsBlank;
use App\Exceptions\TextIsTooLong;
use App\Support\DomainText;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Vevey\Customers\DTOs\ContactItemData;
use Vevey\Customers\DTOs\CustomerData;
use Vevey\Customers\DTOs\RegisterCustomerData;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Events\CustomerRegistered;
use Vevey\Customers\Exceptions\ContactAlreadyInUse;
use Vevey\Customers\Exceptions\CustomerAlreadyRegistered;
use Vevey\Customers\Exceptions\InvalidContact;
use Vevey\Customers\Exceptions\InvalidCpf;
use Vevey\Customers\Exceptions\LoginNeedsEmail;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Support\ContactNormalizer;
use Vevey\Shared\Actions\PublishToOutbox;

/**
 * Registers a customer with their contacts in one transaction, with or without store login (ADR 7). The login email
 * also becomes an email contact; the first contact of each type is the primary one. Repeated contacts are added once.
 * When another registration takes the same CPF or email at the same moment, the database unique index decides and the
 * loser still gets CustomerAlreadyRegistered.
 */
final readonly class RegisterCustomer
{
    public function __construct(private PublishToOutbox $outbox) {}

    /**
     * @throws CustomerAlreadyRegistered when the CPF or the email belongs to a customer, deleted ones included
     * @throws ContactAlreadyInUse when a contact is active for another customer
     * @throws InvalidContact|InvalidCpf
     * @throws LoginNeedsEmail when a password comes without an email
     * @throws TextIsBlank|TextIsTooLong
     */
    public function handle(RegisterCustomerData $data): CustomerData
    {
        $cpf = filled($data->cpf) ? ContactNormalizer::cpf($data->cpf) : null;
        $email = filled($data->email) ? ContactNormalizer::email($data->email) : null;

        throw_if($data->password !== null && $email === null, LoginNeedsEmail::class);
        $contacts = $this->uniqueContacts($data->contacts, $email);

        try {
            return DB::transaction(function () use ($data, $cpf, $email, $contacts): CustomerData {
                $this->ensureNotRegistered('cpf', $cpf);
                $this->ensureNotRegistered('email', $email);

                $customer = Customer::query()->create([
                    'name' => DomainText::required('name', $data->name),
                    'cpf' => $cpf,
                    'email' => $email,
                    'password' => $data->password,
                ]);

                foreach ($contacts as $contact) {
                    $customer->addContact($contact['type'], $contact['value'], $data->source);
                }

                $this->outbox->handle(new CustomerRegistered($customer->id));

                return CustomerData::fromModel($customer->load('identities'));
            });
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            $this->ensureNotRegistered('cpf', $cpf);
            $this->ensureNotRegistered('email', $email);

            throw $uniqueConstraintViolationException;
        }
    }

    /**
     * @param  list<ContactItemData>  $contacts
     * @return array<string, array{type: ContactType, value: string}> keyed by type and normalized value
     */
    private function uniqueContacts(array $contacts, ?string $email): array
    {
        $unique = [];

        foreach ($contacts as $contact) {
            $value = $contact->type->normalize($contact->value);
            $unique[$contact->type->value . ':' . $value] = ['type' => $contact->type, 'value' => $value];
        }

        if ($email !== null) {
            $unique += [ContactType::Email->value . ':' . $email => ['type' => ContactType::Email, 'value' => $email]];
        }

        return $unique;
    }

    /**
     * @param  'cpf'|'email'  $field
     */
    private function ensureNotRegistered(string $field, ?string $value): void
    {
        if ($value === null) {
            return;
        }

        $existing = Customer::withTrashed()->where($field, $value)->first();

        if ($existing instanceof Customer) {
            throw new CustomerAlreadyRegistered($field, $existing->id, $existing->trashed());
        }
    }
}
