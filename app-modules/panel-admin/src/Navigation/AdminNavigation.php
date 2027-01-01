<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Navigation;

use App\Data\Navigation\NavigationGroupData;
use App\Data\Navigation\NavigationItemData;
use App\Models\User;
use Illuminate\Http\Request;
use Vevey\Catalog\Models\Attribute;
use Vevey\Catalog\Models\Category;
use Vevey\Catalog\Models\Product;
use Vevey\Customers\Models\Customer;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Orders\Models\Order;
use Vevey\Permissions\Models\Role;

/**
 * The menu of the panel. Each person sees only what the policies let them list.
 */
final readonly class AdminNavigation
{
    /**
     * @return list<NavigationGroupData>
     */
    public function for(User $user, Request $request): array
    {
        $groups = [
            [null, [
                ['Início', 'home', 'admin.home', null, 'admin.home'],
            ]],
            ['Vendas', [
                ['Balcão', 'counter', 'admin.point-of-sale.create', ['create', Order::class], 'admin.point-of-sale.*'],
                ['Pedidos', 'orders', 'admin.orders.index', ['viewAny', Order::class], 'admin.orders.*'],
            ]],
            ['Catálogo', [
                ['Produtos', 'products', 'admin.products.index', ['viewAny', Product::class], 'admin.products.*'],
                ['Categorias', 'categories', 'admin.categories.index', ['viewAny', Category::class], 'admin.categories.*'],
                ['Atributos', 'attributes', 'admin.attributes.index', ['viewAny', Attribute::class], 'admin.attributes.*'],
            ]],
            ['Clientes', [
                ['Clientes', 'customers', 'admin.customers.index', ['viewAny', Customer::class], 'admin.customers.*'],
            ]],
            ['Estoque', [
                ['Saldos', 'stock', 'admin.stock-levels.index', ['viewAny', StockLevel::class], 'admin.stock-levels.*'],
                ['Movimentações', 'movements', 'admin.stock-movements.index', ['viewAny', StockMovement::class], 'admin.stock-movements.*'],
            ]],
            ['Equipe', [
                ['Papéis e permissões', 'roles', 'admin.roles.index', ['viewAny', Role::class], 'admin.roles.*'],
            ]],
        ];

        $menu = [];
        foreach ($groups as [$label, $entries]) {
            $items = [];
            foreach ($entries as [$name, $icon, $route, $ability, $pattern]) {
                if ($ability === null || $user->can(...$ability)) {
                    $items[] = new NavigationItemData($name, $icon, route($route, absolute: false), $request->routeIs($pattern));
                }
            }

            if ($items !== []) {
                $menu[] = new NavigationGroupData($label, $items);
            }
        }

        return $menu;
    }
}
