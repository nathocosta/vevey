<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Livewire\Livewire;
use Vevey\Orders\Enums\DeliveryMethod;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\OrderChannel;
use Vevey\Orders\Enums\PaymentStatus;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Filament\Resources\Orders\Pages\ViewOrder;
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
