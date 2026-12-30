<?php

declare(strict_types=1);

namespace Vevey\Customers\Database\Seeders;

use Illuminate\Database\Seeder;
use Vevey\Customers\Actions\RegisterCustomer;
use Vevey\Customers\Actions\ReplaceContact;
use Vevey\Customers\Actions\SaveAddress;
use Vevey\Customers\DTOs\ContactData;
use Vevey\Customers\DTOs\ContactItemData;
use Vevey\Customers\DTOs\RegisterCustomerData;
use Vevey\Customers\DTOs\ReplaceContactData;
use Vevey\Customers\DTOs\SaveAddressData;
use Vevey\Customers\Enums\BrazilianState;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;

/**
 * Sample customers for local manual testing, registered through the module's actions: a WhatsApp customer who changed
 * number (search the old one, (11) 98765-4321), a store customer with login (ana@example.com / password) and a counter
 * customer.
 */
final class CustomersSeeder extends Seeder
{
    public function run(RegisterCustomer $register, ReplaceContact $replace, SaveAddress $saveAddress): void
    {
        $carla = $register->handle(new RegisterCustomerData(
            name: 'Carla Souza',
            source: ContactSource::Whatsapp,
            contacts: [
                new ContactItemData(ContactType::Whatsapp, '(11) 98765-4321'),
                new ContactItemData(ContactType::Instagram, '@carla.festas'),
            ],
        ));

        $whatsapp = array_find($carla->contacts, fn (ContactData $contact): bool => $contact->type->isWhatsapp());

        if ($whatsapp instanceof ContactData) {
            $replace->handle(new ReplaceContactData($whatsapp->id, '(11) 91111-2222', ContactSource::Whatsapp));
        }

        $saveAddress->handle(new SaveAddressData(
            customerId: $carla->id,
            zipCode: '09015-000',
            street: 'Rua das Figueiras',
            number: '100',
            district: 'Jardim',
            city: 'Santo André',
            state: BrazilianState::SaoPaulo,
            label: 'Casa',
        ));

        $register->handle(new RegisterCustomerData(
            name: 'Ana Lima',
            source: ContactSource::Web,
            cpf: '529.982.247-25',
            email: 'ana@example.com',
            password: 'password',
            contacts: [new ContactItemData(ContactType::Phone, '(11) 4421-1234')],
        ));

        $register->handle(new RegisterCustomerData(
            name: 'Bruno Oliveira',
            source: ContactSource::Pos,
            contacts: [new ContactItemData(ContactType::Whatsapp, '(11) 93333-4444')],
        ));
    }
}
