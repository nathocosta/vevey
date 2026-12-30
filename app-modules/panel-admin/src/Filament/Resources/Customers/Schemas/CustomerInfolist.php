<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Customers\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Vevey\Customers\Models\Customer;

/**
 * The customer's data on the view page; contacts and addresses come below, in the relation managers.
 */
final class CustomerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('panel-admin::customers.customers.sections.details'))
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('panel-admin::customers.fields.name')),
                        TextEntry::make('cpf')
                            ->label(__('panel-admin::customers.fields.cpf'))
                            ->placeholder('—'),
                        TextEntry::make('email')
                            ->label(__('panel-admin::customers.fields.email'))
                            ->placeholder('—'),
                        IconEntry::make('has_account')
                            ->label(__('panel-admin::customers.fields.has_account'))
                            ->state(fn (Customer $record): bool => $record->hasAccount())
                            ->boolean(),
                        TextEntry::make('created_at')
                            ->label(__('panel-admin::customers.fields.created_at'))
                            ->dateTime(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
