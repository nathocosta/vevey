<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Customers\Tables;

use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;
use Vevey\Customers\Support\ContactNormalizer;

/**
 * The search box goes through Customer::search(): name, CPF, or a phone, email or Instagram typed in any format,
 * retired contacts included, so the attendant finds the customer by the number on the screen (RF013); a customer
 * found by an old number shows it under the primary contact.
 * Customers are never deleted for good (orders reference them): delete sends to the trash, restore brings back.
 */
final class CustomersTable
{
    /**
     * Which primary contact the list shows, in order of preference.
     */
    private const array PRIMARY_CONTACT_ORDER = [ContactType::Whatsapp, ContactType::Phone, ContactType::Email, ContactType::Instagram];

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['identities' => fn (Relation $identities): Relation => $identities->whereNull('retired_at')->where('is_primary', true)]))
            ->columns([
                TextColumn::make('name')
                    ->label(__('panel-admin::customers.fields.name'))
                    ->weight(FontWeight::Medium)
                    ->sortable(),
                TextColumn::make('primary_contact')
                    ->label(__('panel-admin::customers.fields.primary_contact'))
                    ->state(self::primaryContact(...))
                    ->description(self::retiredMatch(...))
                    ->placeholder('—')
                    ->copyable(),
                TextColumn::make('cpf')
                    ->label(__('panel-admin::customers.fields.cpf'))
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('email')
                    ->label(__('panel-admin::customers.fields.email'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('has_account')
                    ->label(__('panel-admin::customers.fields.has_account'))
                    ->state(fn (Customer $record): bool => $record->hasAccount())
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label(__('panel-admin::customers.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->searchable()
            ->searchUsing(self::search(...))
            ->filters([
                TernaryFilter::make('has_account')
                    ->label(__('panel-admin::customers.fields.has_account'))
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('email')->whereNotNull('password'),
                        false: fn (Builder $query): Builder => $query->where(fn (Builder $query): Builder => $query->whereNull('email')->orWhereNull('password')),
                    ),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ActionGroup::make([
                    DeleteAction::make(),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    private static function primaryContact(Customer $record): ?string
    {
        foreach (self::PRIMARY_CONTACT_ORDER as $type) {
            $identity = $record->identities->first(fn (CustomerIdentity $identity): bool => $identity->type === $type && $identity->is_primary && ! $identity->isRetired());

            if ($identity instanceof CustomerIdentity) {
                return $identity->value;
            }
        }

        return null;
    }

    /**
     * When the customer was found by a contact they no longer use, the list says so (ADR 7: the old number is
     * recognized, flagged as old).
     */
    private static function retiredMatch(Customer $record): ?string
    {
        $value = $record->getAttribute('retired_match');
        $activeMatch = (bool) $record->getAttribute('active_match');

        if (! is_string($value) || $activeMatch) {
            return null;
        }

        return __('panel-admin::customers.customers.retired_match', ['value' => $value]);
    }

    /**
     * Customer::search() finds the customer; the two subqueries tell the list whether the contact typed is one the
     * customer still uses or an old one.
     *
     * @param  Builder<Customer>  $query
     * @return Builder<Customer>
     */
    private static function search(Builder $query, string $search): Builder
    {
        $candidates = ContactNormalizer::candidates($search);

        if ($candidates === []) {
            return $query->search($search);
        }

        $matching = fn (bool $retired): Builder => CustomerIdentity::query()
            ->whereColumn('customer_identities.customer_id', 'customers.id')
            ->when($retired, fn (Builder $identities): Builder => $identities->whereNotNull('retired_at'), fn (Builder $identities): Builder => $identities->whereNull('retired_at'))
            ->where(function (Builder $identities) use ($candidates): void {
                foreach ($candidates as $candidate) {
                    $identities->orWhere(fn (Builder $match): Builder => $match->where('type', $candidate['type'])->where('value', $candidate['value']));
                }
            });

        return $query->search($search)->addSelect([
            'retired_match' => $matching(true)->select('value')->latest('retired_at')->limit(1),
            'active_match' => $matching(false)->selectRaw('1')->limit(1),
        ]);
    }
}
