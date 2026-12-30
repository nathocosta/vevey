<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Customers\Schemas;

use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Models\Customer;

/**
 * On creation the staff also gives where the customer came from and their first contacts; afterwards contacts are
 * managed in the contacts relation manager. The login email is set on creation only: afterwards it is the customer's.
 * A deleted customer's form is read-only until restored, like its contacts and addresses.
 */
final class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('panel-admin::customers.customers.sections.details'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('panel-admin::customers.fields.name'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('cpf')
                            ->label(__('panel-admin::customers.fields.cpf'))
                            ->mask('999.999.999-99')
                            ->rule(fn (): Closure => CustomerRules::cpf()),
                        TextInput::make('email')
                            ->label(__('panel-admin::customers.fields.email'))
                            ->rule(fn (): Closure => CustomerRules::contact(fn (): ContactType => ContactType::Email))
                            ->maxLength(255)
                            ->helperText(fn (string $operation): string => $operation === 'create'
                                ? __('panel-admin::customers.customers.email_help')
                                : __('panel-admin::customers.customers.email_locked_help'))
                            ->disabled(fn (string $operation): bool => $operation !== 'create')
                            ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                        Select::make('source')
                            ->label(__('panel-admin::customers.fields.source'))
                            ->options(ContactSource::class)
                            ->default(ContactSource::Whatsapp)
                            ->required()
                            ->visibleOn('create'),
                    ])
                    ->columns(2)
                    ->disabled(fn (?Customer $record): bool => $record?->trashed() ?? false)
                    ->columnSpanFull(),

                Section::make(__('panel-admin::customers.customers.sections.contacts'))
                    ->schema([
                        Repeater::make('contacts')
                            ->hiddenLabel()
                            ->schema([
                                Select::make('type')
                                    ->label(__('panel-admin::customers.fields.type'))
                                    ->options(ContactType::class)
                                    ->default(ContactType::Whatsapp)
                                    ->required()
                                    ->live(),
                                TextInput::make('value')
                                    ->label(__('panel-admin::customers.fields.value'))
                                    ->required()
                                    ->rule(fn (Get $get): Closure => CustomerRules::contact(fn (): mixed => $get('type'))),
                            ])
                            ->columns(2)
                            ->defaultItems(1)
                            ->addActionLabel(__('panel-admin::customers.identities.add')),
                    ])
                    ->visibleOn('create')
                    ->columnSpanFull(),
            ]);
    }
}
