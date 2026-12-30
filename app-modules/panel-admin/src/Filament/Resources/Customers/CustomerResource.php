<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Customers;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Override;
use Vevey\Customers\Models\Customer;
use Vevey\PanelAdmin\Filament\Resources\Customers\Pages\CreateCustomer;
use Vevey\PanelAdmin\Filament\Resources\Customers\Pages\EditCustomer;
use Vevey\PanelAdmin\Filament\Resources\Customers\Pages\ListCustomers;
use Vevey\PanelAdmin\Filament\Resources\Customers\Pages\ViewCustomer;
use Vevey\PanelAdmin\Filament\Resources\Customers\RelationManagers\AddressesRelationManager;
use Vevey\PanelAdmin\Filament\Resources\Customers\RelationManagers\IdentitiesRelationManager;
use Vevey\PanelAdmin\Filament\Resources\Customers\Schemas\CustomerForm;
use Vevey\PanelAdmin\Filament\Resources\Customers\Schemas\CustomerInfolist;
use Vevey\PanelAdmin\Filament\Resources\Customers\Tables\CustomersTable;

/**
 * Access is decided by Vevey\Customers\Policies\CustomerPolicy (permissions from the customers' rbac.php).
 * Contacts and addresses change only through the customers module's actions (see the relation managers).
 */
final class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static ?string $slug = 'customers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    #[Override]
    public static function getModelLabel(): string
    {
        return __('panel-admin::customers.customers.label');
    }

    #[Override]
    public static function getPluralModelLabel(): string
    {
        return __('panel-admin::customers.customers.plural_label');
    }

    #[Override]
    public static function getNavigationGroup(): string
    {
        return __('panel-admin::customers.navigation_group');
    }

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return CustomerForm::configure($schema);
    }

    #[Override]
    public static function infolist(Schema $schema): Schema
    {
        return CustomerInfolist::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return CustomersTable::configure($table);
    }

    #[Override]
    public static function getRelations(): array
    {
        return [
            IdentitiesRelationManager::class,
            AddressesRelationManager::class,
        ];
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'create' => CreateCustomer::route('/create'),
            'view' => ViewCustomer::route('/{record}'),
            'edit' => EditCustomer::route('/{record}/edit'),
        ];
    }

    /**
     * Deleted customers stay reachable so they can be seen and restored from their pages.
     *
     * @return Builder<Model>
     */
    #[Override]
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    /**
     * @return list<string>
     */
    #[Override]
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'cpf'];
    }

    /**
     * Global search uses Customer::search(): name, CPF and any contact typed in any format, retired ones included.
     *
     * @param  Builder<Customer>  $query
     */
    #[Override]
    protected static function applyGlobalSearchAttributeConstraints(Builder $query, string $search): void
    {
        $query->search($search);
    }
}
