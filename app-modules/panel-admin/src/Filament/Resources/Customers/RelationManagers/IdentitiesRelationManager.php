<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Customers\RelationManagers;

use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Override;
use Throwable;
use Vevey\Customers\Actions\AddContact;
use Vevey\Customers\Actions\ReplaceContact;
use Vevey\Customers\Actions\RetireContact;
use Vevey\Customers\Actions\SetPrimaryContact;
use Vevey\Customers\DTOs\AddContactData;
use Vevey\Customers\DTOs\ContactData;
use Vevey\Customers\DTOs\ReplaceContactData;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Exceptions\ContactAlreadyInUse;
use Vevey\Customers\Exceptions\ContactAlreadyRetired;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;
use Vevey\PanelAdmin\Filament\Resources\Customers\Schemas\CustomerRules;

/**
 * The customer's contacts (ADR 7), retired ones included and shown after the active ones. Contacts are never edited
 * nor deleted: the staff adds, replaces (retire the old, add the new), retires or makes primary, each through the
 * customers module's action. Nothing changes on a deleted customer until it is restored.
 */
final class IdentitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'identities';

    #[Override]
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('panel-admin::customers.identities.plural_label');
    }

    #[Override]
    public function isReadOnly(): bool
    {
        $owner = $this->getOwnerRecord();

        return parent::isReadOnly() || ($owner instanceof Customer && $owner->trashed());
    }

    #[Override]
    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('panel-admin::customers.identities.label'))
            ->pluralModelLabel(__('panel-admin::customers.identities.plural_label'))
            ->recordTitleAttribute('value')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->orderByRaw('retired_at is not null')->orderBy('type')->orderByDesc('is_primary'))
            ->columns([
                TextColumn::make('type')
                    ->label(__('panel-admin::customers.fields.type'))
                    ->badge(),
                TextColumn::make('value')
                    ->label(__('panel-admin::customers.fields.value'))
                    ->copyable()
                    ->color(fn (CustomerIdentity $record): ?string => $record->isRetired() ? 'gray' : null),
                IconColumn::make('is_primary')
                    ->label(__('panel-admin::customers.fields.is_primary'))
                    ->boolean(),
                TextColumn::make('source')
                    ->label(__('panel-admin::customers.fields.source'))
                    ->badge(),
                TextColumn::make('retired_at')
                    ->label(__('panel-admin::customers.fields.retired_at'))
                    ->dateTime()
                    ->placeholder(__('panel-admin::customers.identities.active')),
            ])
            ->headerActions([
                $this->addAction(),
            ])
            ->recordActions([
                $this->setPrimaryAction(),
                $this->replaceAction(),
                $this->retireAction(),
            ]);
    }

    private function addAction(): Action
    {
        return Action::make('addContact')
            ->label(__('panel-admin::customers.identities.add'))
            ->icon(Heroicon::OutlinedPlus)
            ->authorize('create', CustomerIdentity::class)
            ->hidden(fn (): bool => $this->isReadOnly())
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
                Select::make('source')
                    ->label(__('panel-admin::customers.fields.source'))
                    ->options(ContactSource::class)
                    ->default(ContactSource::Whatsapp)
                    ->required(),
                Toggle::make('make_primary')
                    ->label(__('panel-admin::customers.fields.make_primary')),
            ])
            ->action(function (array $data, Action $action): void {
                $this->run($action, fn (): ContactData => resolve(AddContact::class)->handle(new AddContactData(
                    customerId: (string) $this->getOwnerRecord()->getKey(),
                    type: ContactType::from($this->enumValue($data['type'])),
                    value: $data['value'],
                    source: ContactSource::from($this->enumValue($data['source'])),
                    makePrimary: (bool) ($data['make_primary'] ?? false),
                )));
            });
    }

    private function replaceAction(): Action
    {
        return Action::make('replaceContact')
            ->label(__('panel-admin::customers.identities.replace'))
            ->modalHeading(__('panel-admin::customers.identities.replace_heading'))
            ->modalDescription(__('panel-admin::customers.identities.replace_help'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->authorize('update')
            ->hidden(fn (CustomerIdentity $record): bool => $this->isReadOnly() || $record->isRetired())
            ->schema(fn (CustomerIdentity $record): array => [
                TextInput::make('value')
                    ->label(__('panel-admin::customers.fields.new_value'))
                    ->required()
                    ->rule(fn (): Closure => CustomerRules::contact(fn (): ContactType => $record->type)),
                Select::make('source')
                    ->label(__('panel-admin::customers.fields.source'))
                    ->options(ContactSource::class)
                    ->default($record->source)
                    ->required(),
            ])
            ->action(function (array $data, CustomerIdentity $record, Action $action): void {
                $this->run($action, fn (): ContactData => resolve(ReplaceContact::class)->handle(new ReplaceContactData(
                    identityId: $record->id,
                    value: $data['value'],
                    source: ContactSource::from($this->enumValue($data['source'])),
                )));
            });
    }

    private function retireAction(): Action
    {
        return Action::make('retireContact')
            ->label(__('panel-admin::customers.identities.retire'))
            ->modalHeading(__('panel-admin::customers.identities.retire_heading'))
            ->modalDescription(__('panel-admin::customers.identities.retire_help'))
            ->icon(Heroicon::OutlinedArchiveBox)
            ->color('danger')
            ->requiresConfirmation()
            ->authorize('update')
            ->hidden(fn (CustomerIdentity $record): bool => $this->isReadOnly() || $record->isRetired())
            ->action(function (CustomerIdentity $record, Action $action): void {
                $this->run($action, function () use ($record): void {
                    resolve(RetireContact::class)->handle($record->id);
                });
            });
    }

    private function setPrimaryAction(): Action
    {
        return Action::make('setPrimaryContact')
            ->label(__('panel-admin::customers.identities.set_primary'))
            ->icon(Heroicon::OutlinedStar)
            ->authorize('update')
            ->hidden(fn (CustomerIdentity $record): bool => $this->isReadOnly() || $record->isRetired() || $record->is_primary)
            ->action(function (CustomerIdentity $record, Action $action): void {
                $this->run($action, function () use ($record): void {
                    resolve(SetPrimaryContact::class)->handle($record->id);
                });
            });
    }

    /**
     * Runs a customers action and turns its domain exceptions into a notification that keeps the modal open.
     *
     * @param  callable(): mixed  $callback
     */
    private function run(Action $action, callable $callback): void
    {
        try {
            $callback();
        } catch (ContactAlreadyInUse|ContactAlreadyRetired|CustomerIsDeleted $exception) {
            Notification::make()
                ->danger()
                ->title($this->message($exception))
                ->send();

            $action->halt();
        }

        $action->success();
    }

    private function message(Throwable $exception): string
    {
        return match (true) {
            $exception instanceof ContactAlreadyInUse => CustomerRules::contactInUseMessage($exception, (string) $this->getOwnerRecord()->getKey()),
            $exception instanceof CustomerIsDeleted => __('panel-admin::customers.errors.customer_deleted'),
            default => __('panel-admin::customers.errors.contact_retired'),
        };
    }

    private function enumValue(mixed $state): string
    {
        return $state instanceof BackedEnum ? (string) $state->value : (string) $state;
    }
}
