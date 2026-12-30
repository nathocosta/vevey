<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Customers\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Override;
use Vevey\Customers\Actions\UpdateCustomer;
use Vevey\Customers\DTOs\UpdateCustomerData;
use Vevey\Customers\Exceptions\CustomerAlreadyRegistered;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Exceptions\InvalidCpf;
use Vevey\Customers\Models\Customer;
use Vevey\PanelAdmin\Filament\Resources\Customers\CustomerResource;
use Vevey\PanelAdmin\Filament\Resources\Customers\Schemas\CustomerRules;

/**
 * Name and CPF are changed through the customers module's UpdateCustomer; the login email belongs to the customer.
 * Contacts and addresses are managed in the relation managers below the form. Nothing changes on a deleted customer
 * until it is restored: the form is disabled and the module refuses the change.
 */
final class EditCustomer extends EditRecord
{
    protected static string $resource = CustomerResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    #[Override]
    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->hidden(fn (): bool => $this->isTrashed());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[Override]
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            resolve(UpdateCustomer::class)->handle(new UpdateCustomerData(
                customerId: (string) $record->getKey(),
                name: (string) ($data['name'] ?? $record->getAttribute('name')),
                cpf: filled($data['cpf'] ?? null) ? (string) $data['cpf'] : null,
            ));
        } catch (CustomerAlreadyRegistered $exception) {
            throw ValidationException::withMessages(['data.cpf' => CustomerRules::alreadyRegisteredMessage($exception)]);
        } catch (InvalidCpf) {
            throw ValidationException::withMessages(['data.cpf' => __('panel-admin::customers.errors.invalid_cpf')]);
        } catch (CustomerIsDeleted) {
            throw ValidationException::withMessages(['data.name' => __('panel-admin::customers.errors.customer_deleted')]);
        }

        return $record->refresh();
    }

    private function isTrashed(): bool
    {
        $record = $this->getRecord();

        return $record instanceof Customer && $record->trashed();
    }
}
