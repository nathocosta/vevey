<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Customers\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Override;
use Vevey\Customers\Actions\DeleteAddress;
use Vevey\Customers\Actions\SaveAddress;
use Vevey\Customers\Actions\SetDefaultAddress;
use Vevey\Customers\DTOs\SaveAddressData;
use Vevey\Customers\Enums\BrazilianState;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;

/**
 * The customer's saved addresses. Orders keep their own snapshot, so addresses are edited and deleted freely, always
 * through the customers module's actions (which keep one default address). Nothing changes on a deleted customer.
 */
final class AddressesRelationManager extends RelationManager
{
    protected static string $relationship = 'addresses';

    #[Override]
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('panel-admin::customers.addresses.plural_label');
    }

    #[Override]
    public function isReadOnly(): bool
    {
        $owner = $this->getOwnerRecord();

        return parent::isReadOnly() || ($owner instanceof Customer && $owner->trashed());
    }

    #[Override]
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('label')
                    ->label(__('panel-admin::customers.fields.label'))
                    ->maxLength(255),
                TextInput::make('zip_code')
                    ->label(__('panel-admin::customers.fields.zip_code'))
                    ->mask('99999-999')
                    ->required()
                    ->regex('/^\d{5}-?\d{3}$/'),
                TextInput::make('street')
                    ->label(__('panel-admin::customers.fields.street'))
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                TextInput::make('number')
                    ->label(__('panel-admin::customers.fields.number'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('complement')
                    ->label(__('panel-admin::customers.fields.complement'))
                    ->maxLength(255),
                TextInput::make('district')
                    ->label(__('panel-admin::customers.fields.district'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('city')
                    ->label(__('panel-admin::customers.fields.city'))
                    ->required()
                    ->maxLength(255),
                Select::make('state')
                    ->label(__('panel-admin::customers.fields.state'))
                    ->options(BrazilianState::class)
                    ->searchable()
                    ->required(),
                Toggle::make('is_default')
                    ->label(__('panel-admin::customers.fields.is_default')),
            ])
            ->columns(2);
    }

    #[Override]
    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('panel-admin::customers.addresses.label'))
            ->pluralModelLabel(__('panel-admin::customers.addresses.plural_label'))
            ->recordTitleAttribute('street')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->orderByDesc('is_default')->latest())
            ->columns([
                TextColumn::make('label')
                    ->label(__('panel-admin::customers.fields.label'))
                    ->placeholder('—'),
                TextColumn::make('street')
                    ->label(__('panel-admin::customers.fields.street'))
                    ->state(fn (CustomerAddress $record): string => trim("{$record->street}, {$record->number} {$record->complement}"))
                    ->description(fn (CustomerAddress $record): string => "{$record->district}, {$record->city}/{$record->state->value}"),
                TextColumn::make('zip_code')
                    ->label(__('panel-admin::customers.fields.zip_code')),
                IconColumn::make('is_default')
                    ->label(__('panel-admin::customers.fields.is_default'))
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->using(fn (array $data): Model => $this->save($data)),
            ])
            ->recordActions([
                Action::make('setDefaultAddress')
                    ->label(__('panel-admin::customers.addresses.set_default'))
                    ->icon(Heroicon::OutlinedStar)
                    ->authorize('update')
                    ->hidden(fn (CustomerAddress $record): bool => $this->isReadOnly() || $record->is_default)
                    ->action(function (CustomerAddress $record): void {
                        resolve(SetDefaultAddress::class)->handle($record->id);
                    }),
                EditAction::make()
                    ->using(fn (CustomerAddress $record, array $data): Model => $this->save($data, $record)),
                DeleteAction::make()
                    ->using(function (CustomerAddress $record): bool {
                        resolve(DeleteAddress::class)->handle($record->id);

                        return true;
                    }),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function save(array $data, ?CustomerAddress $address = null): CustomerAddress
    {
        $saved = resolve(SaveAddress::class)->handle(new SaveAddressData(
            customerId: (string) $this->getOwnerRecord()->getKey(),
            zipCode: (string) $data['zip_code'],
            street: (string) $data['street'],
            number: (string) $data['number'],
            district: (string) $data['district'],
            city: (string) $data['city'],
            state: $data['state'] instanceof BrazilianState ? $data['state'] : (string) $data['state'],
            complement: filled($data['complement'] ?? null) ? (string) $data['complement'] : null,
            label: filled($data['label'] ?? null) ? (string) $data['label'] : null,
            makeDefault: (bool) ($data['is_default'] ?? false),
            addressId: $address?->id,
        ));

        return CustomerAddress::query()->findOrFail($saved->id);
    }
}
