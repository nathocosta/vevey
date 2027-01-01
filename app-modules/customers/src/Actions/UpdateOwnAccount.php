<?php

declare(strict_types=1);

namespace Vevey\Customers\Actions;

use App\Exceptions\TextIsBlank;
use App\Exceptions\TextIsTooLong;
use App\Support\DomainText;
use Illuminate\Support\Facades\DB;
use Vevey\Customers\DTOs\ReplaceContactData;
use Vevey\Customers\DTOs\UpdateOwnAccountData;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Exceptions\ContactAlreadyInUse;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Exceptions\InvalidContact;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;

/**
 * A customer changes their own name and phone in the store, both or neither. The phone is the one of Customer::mainPhone();
 * the old number is retired, never erased (ADR 7). The CPF and the login email stay as they are.
 */
final readonly class UpdateOwnAccount
{
    public function __construct(
        private ReplaceContact $replaceContact,
        private SetPrimaryContact $setPrimaryContact,
        private RetireContact $retireContact,
    ) {}

    /**
     * @throws ContactAlreadyInUse when the phone is active for another customer
     * @throws CustomerIsDeleted|InvalidContact
     * @throws TextIsBlank|TextIsTooLong
     */
    public function handle(UpdateOwnAccountData $data): void
    {
        DB::transaction(function () use ($data): void {
            $customer = Customer::lockForChange($data->customerId);
            $customer->update(['name' => DomainText::required('name', $data->name)]);

            $this->changePhone($customer, filled($data->phone) ? $data->phone : null);
        });
    }

    private function changePhone(Customer $customer, ?string $phone): void
    {
        $current = $customer->mainPhone();

        if ($phone === null) {
            if ($current instanceof CustomerIdentity) {
                $this->retireContact->handle($current->id);
            }

            return;
        }

        if (! $current instanceof CustomerIdentity) {
            $customer->addContact(ContactType::Phone, $phone, ContactSource::Web);

            return;
        }

        // Another number they already have: it only becomes the main one.
        $known = $customer->identities()->active()->where('type', $current->type)->where('value', $current->type->normalize($phone))->first();

        if ($known instanceof CustomerIdentity) {
            $this->setPrimaryContact->handle($known->id);

            return;
        }

        $this->replaceContact->handle(new ReplaceContactData($current->id, $phone, ContactSource::Web));
    }
}
