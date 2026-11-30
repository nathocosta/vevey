<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Livewire\Livewire;
use Vevey\Catalog\Models\Attribute;
use Vevey\Catalog\Models\Category;
use Vevey\Catalog\Models\Product;
use Vevey\Customers\Models\Customer;
use Vevey\Orders\Enums\DeliveryMethod;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\OrderChannel;
use Vevey\Orders\Enums\PaymentStatus;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Filament\Pages\PosSale;
use Vevey\PanelAdmin\Filament\Resources\Orders\Pages\ViewOrder;
use Vevey\PanelAdmin\Filament\Widgets\SalesByChannelChart;
use Vevey\PanelAdmin\Filament\Widgets\SalesOverviewStats;
use Vevey\PanelAdmin\Filament\Widgets\TopSellingProductsWidget;
use Vevey\Permissions\Enums\Roles;

it('updates fulfillment status and confirms payment from ViewOrder admin page', function (): void {
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole(Roles::SuperAdmin);

    $order = Order::query()->create([
        'number' => 'VV-2026-800001',
        'channel' => OrderChannel::Web,
        'payment_status' => PaymentStatus::Pending,
        'fulfillment_status' => FulfillmentStatus::Pending,
        'delivery_method' => DeliveryMethod::Pickup,
        'customer_name' => 'Cliente Admin Teste',
        'customer_email' => 'cliente.admin@example.com',
        'customer_phone' => '11999990000',
        'subtotal_cents' => brl(4000),
        'discount_cents' => brl(0),
        'shipping_cents' => brl(0),
        'total_cents' => brl(4000),
    ]);

    $this->actingAs($admin);

    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->callAction('updateFulfillment', data: [
            'fulfillment_status' => FulfillmentStatus::Preparing->value,
            'note' => 'Separando itens no estoque',
        ])
        ->assertHasNoActionErrors();

    expect($order->fresh()->fulfillment_status)->toBe(FulfillmentStatus::Preparing);

    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->callAction('confirmPayment')
        ->assertHasNoActionErrors();

    expect($order->fresh()->payment_status)->toBe(PaymentStatus::Paid);
});

it('restricts financial widgets, PDV, and payment confirmation by role', function (): void {
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole(Roles::Admin);

    $attendant = User::factory()->create();
    $attendant->assignRole(Roles::Attendant);

    $logistics = User::factory()->create();
    $logistics->assignRole(Roles::Logistics);

    // Admin sees everything
    $this->actingAs($admin);
    expect(SalesByChannelChart::canView())->toBeTrue();
    expect(TopSellingProductsWidget::canView())->toBeTrue();
    expect(PosSale::canAccess())->toBeTrue();
    Livewire::test(SalesOverviewStats::class)
        ->assertSee('Faturamento (pedidos pagos)')
        ->assertSee('Ticket médio')
        ->assertSee('Pedidos em aberto');

    // Attendant can use PDV, but cannot see financial revenue widgets
    $this->actingAs($attendant);
    expect(SalesByChannelChart::canView())->toBeFalse();
    expect(TopSellingProductsWidget::canView())->toBeFalse();
    expect(PosSale::canAccess())->toBeTrue();
    Livewire::test(SalesOverviewStats::class)
        ->assertDontSee('Faturamento (pedidos pagos)')
        ->assertDontSee('Ticket médio')
        ->assertSee('Pedidos em aberto');

    // Logistics cannot see financial widgets, cannot access PDV, cannot browse customers, and cannot confirm payment
    $this->actingAs($logistics);
    expect(SalesByChannelChart::canView())->toBeFalse();
    expect(TopSellingProductsWidget::canView())->toBeFalse();
    expect(PosSale::canAccess())->toBeFalse();
    expect($logistics->can('viewAny', Customer::class))->toBeFalse();
    expect($logistics->can('viewAny', Category::class))->toBeFalse();
    expect($logistics->can('viewAny', Attribute::class))->toBeFalse();
    expect($logistics->can('viewAny', Product::class))->toBeTrue();
    expect($attendant->can('viewAny', Customer::class))->toBeTrue();
    Livewire::test(SalesOverviewStats::class)
        ->assertDontSee('Faturamento (pedidos pagos)')
        ->assertDontSee('Ticket médio')
        ->assertSee('Pedidos em aberto')
        ->assertSee('Alertas de estoque');

    $order = Order::query()->create([
        'number' => 'VV-2026-800002',
        'channel' => OrderChannel::Web,
        'payment_status' => PaymentStatus::Pending,
        'fulfillment_status' => FulfillmentStatus::Pending,
        'delivery_method' => DeliveryMethod::Pickup,
        'customer_name' => 'Cliente Logistica',
        'customer_email' => 'log@example.com',
        'customer_phone' => '11999991111',
        'subtotal_cents' => brl(2000),
        'discount_cents' => brl(0),
        'shipping_cents' => brl(0),
        'total_cents' => brl(2000),
    ]);

    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->assertActionHidden('confirmPayment')
        ->assertActionVisible('updateFulfillment')
        ->assertDontSee('Totais (snapshot histórico)')
        ->assertDontSee('Ajustes e descontos')
        ->assertSee('Itens do pedido');
});

it('filters fulfillment status options by delivery method (pickup vs delivery)', function (): void {
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole(Roles::Admin);
    $this->actingAs($admin);

    $pickupOrder = Order::query()->create([
        'number' => 'VV-2026-800003',
        'channel' => OrderChannel::Web,
        'payment_status' => PaymentStatus::Paid,
        'fulfillment_status' => FulfillmentStatus::Preparing,
        'delivery_method' => DeliveryMethod::Pickup,
        'customer_name' => 'Cliente Retirada',
        'customer_email' => 'retirada@example.com',
        'customer_phone' => '11999992222',
        'subtotal_cents' => brl(2000),
        'discount_cents' => brl(0),
        'shipping_cents' => brl(0),
        'total_cents' => brl(2000),
    ]);

    Livewire::test(ViewOrder::class, ['record' => $pickupOrder->getRouteKey()])
        ->callAction('updateFulfillment', data: ['fulfillment_status' => FulfillmentStatus::Shipped->value])
        ->assertHasActionErrors(['fulfillment_status']);

    Livewire::test(ViewOrder::class, ['record' => $pickupOrder->getRouteKey()])
        ->callAction('updateFulfillment', data: ['fulfillment_status' => FulfillmentStatus::Ready->value])
        ->assertHasNoActionErrors();

    expect($pickupOrder->fresh()->fulfillment_status)->toBe(FulfillmentStatus::Ready);

    $deliveryOrder = Order::query()->create([
        'number' => 'VV-2026-800004',
        'channel' => OrderChannel::Web,
        'payment_status' => PaymentStatus::Paid,
        'fulfillment_status' => FulfillmentStatus::Preparing,
        'delivery_method' => DeliveryMethod::Delivery,
        'customer_name' => 'Cliente Entrega',
        'customer_email' => 'entrega@example.com',
        'customer_phone' => '11999993333',
        'subtotal_cents' => brl(2000),
        'discount_cents' => brl(0),
        'shipping_cents' => brl(1500),
        'total_cents' => brl(3500),
    ]);

    Livewire::test(ViewOrder::class, ['record' => $deliveryOrder->getRouteKey()])
        ->callAction('updateFulfillment', data: ['fulfillment_status' => FulfillmentStatus::Ready->value])
        ->assertHasActionErrors(['fulfillment_status']);

    Livewire::test(ViewOrder::class, ['record' => $deliveryOrder->getRouteKey()])
        ->callAction('updateFulfillment', data: ['fulfillment_status' => FulfillmentStatus::Shipped->value])
        ->assertHasNoActionErrors();

    expect($deliveryOrder->fresh()->fulfillment_status)->toBe(FulfillmentStatus::Shipped);
});
