<?php

declare(strict_types=1);

use App\Models\User;
use Livewire\Livewire;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Tests\Support\Orders;
use Vevey\PanelAdmin\Filament\Resources\Orders\OrderResource;
use Vevey\PanelAdmin\Filament\Resources\Orders\Pages\ListOrders;
use Vevey\PanelAdmin\Filament\Resources\Orders\Pages\ViewOrder;
use Vevey\Payments\Tests\Support\Charges;
use Vevey\Permissions\Enums\Roles;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\artisan;
use function Pest\Laravel\get;
use function Pest\Laravel\travel;

function paidLate(): Order
{
    $placed = Orders::site();
    travel(41)->minutes();
    Orders::pay($placed->charge);

    return Orders::find($placed->order->id);
}

test('staff find an order by number or customer and filter the ones paid without stock', function (): void {
    $late = paidLate();
    $other = Order::factory()->create(['customer_name' => 'João Lima']);
    actingAs(staffWithRole(Roles::Logistics));

    Livewire::test(ListOrders::class)
        ->assertCanSeeTableRecords([$late, $other])
        ->searchTable($late->number)
        ->assertCanSeeTableRecords([$late])
        ->assertCanNotSeeTableRecords([$other])
        ->searchTable('João')
        ->assertCanSeeTableRecords([$other])
        ->searchTable()
        ->filterTable('waiting_for_stock_decision')
        ->assertCanSeeTableRecords([$late])
        ->assertCanNotSeeTableRecords([$other]);
});

test('a user without a role cannot open the orders', function (): void {
    actingAs(User::factory()->create());

    get(OrderResource::getUrl())->assertForbidden();
});

test('the page of an order shows its items, address, payment and history', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $order = Orders::paid();

    get(OrderResource::getUrl('view', ['record' => $order]))
        ->assertOk()
        ->assertSee($order->number)
        ->assertSee($order->items->firstOrFail()->name)
        ->assertSee("R\$\u{A0}20,00")
        ->assertSee('Pix')
        ->assertSee('Aguardando separação')
        ->assertSee('Cliente ou sistema');
    get(OrderResource::getUrl('view', ['record' => Order::factory()->delivery()->create()]))->assertOk()->assertSee('Santo André/SP');
});

test('logistics walks the order step by step, and sees neither the refund nor the stock decision', function (): void {
    $joana = staffWithRole(Roles::Logistics);
    actingAs($joana);
    $order = Orders::paid();

    Livewire::test(ViewOrder::class, ['record' => $order->id])
        ->assertActionHidden('refund')
        ->assertActionHidden('takeStock')
        ->callAction('advance')
        ->assertNotified()
        ->callAction('advance')
        ->assertNotified();

    expect($order->refresh()->fulfillment_status)->toBe(FulfillmentStatus::Ready)
        ->and($order->statusHistories()->where('to_status', 'ready')->sole()->user_id)->toBe($joana->id);
});

test('the tracking code is asked for when the order is sent', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $order = Order::factory()->paid()->delivery()->create(['stock_taken_at' => now(), 'fulfillment_status' => FulfillmentStatus::Ready]);

    Livewire::test(ViewOrder::class, ['record' => $order->id])
        ->callAction('advance', ['tracking_code' => 'BR123'])
        ->assertHasNoActionErrors();

    expect($order->refresh()->tracking_code)->toBe('BR123')
        ->and($order->fulfillment_status->isShipped())->toBeTrue();
});

test('nobody can advance an order that was not paid', function (): void {
    actingAs(staffWithRole(Roles::Admin));

    Livewire::test(ViewOrder::class, ['record' => Orders::site()->order->id])
        ->assertActionHidden('advance')
        ->assertActionHidden('refund');
});

test('only the owner is told of an order paid without stock, and can deliver it anyway', function (): void {
    $owner = staffWithRole(Roles::Admin);
    $attendant = staffWithRole(Roles::Attendant);
    $order = paidLate();

    $bell = $owner->notifications()->get();
    expect($bell)->toHaveCount(1)
        ->and($bell->firstOrFail()->data['title'])->toContain($order->number)
        ->and($bell->firstOrFail()->data['actions'][0]['url'])->toContain($order->id)
        ->and($attendant->notifications()->count())->toBe(0);

    actingAs($attendant);
    Livewire::test(ViewOrder::class, ['record' => $order->id])->assertActionHidden('takeStock');
    actingAs($owner);
    Livewire::test(ViewOrder::class, ['record' => $order->id])
        ->assertActionHidden('advance')
        ->callAction('takeStock')
        ->assertActionVisible('advance');

    expect(Orders::onHand($order))->toBe(8);
});

test('the owner refunds an order, never more than is left', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $order = Orders::paid();

    Livewire::test(ViewOrder::class, ['record' => $order->id])
        ->callAction('refund', ['amount' => '20.01', 'reason' => 'Desistiu'])
        ->assertNotified(__('panel-admin::orders.refused.title'))
        ->callAction('refund', ['amount' => '5.00', 'reason' => 'Desistiu'])
        ->assertHasNoActionErrors()
        ->mountAction('refund')
        ->assertActionDataSet(['amount' => '15.00']);
});

test('an order paid after it was cancelled can only be refunded', function (): void {
    $owner = staffWithRole(Roles::Admin);
    $placed = Orders::site();
    travel(40)->minutes();
    artisan('orders:cancel-unpaid');
    Orders::pay($placed->charge);
    actingAs($owner);

    expect($owner->notifications()->sole()->data['body'])->toBe(__('panel-admin::orders.alerts.paid_without_stock.body_cancelled'));
    Livewire::test(ListOrders::class)
        ->filterTable('waiting_for_stock_decision')
        ->assertCanSeeTableRecords([Orders::find($placed->order->id)]);
    Livewire::test(ViewOrder::class, ['record' => $placed->order->id])
        ->assertSee(__('panel-admin::orders.take_stock.paid_after_cancelled'))
        ->assertActionHidden('takeStock')
        ->assertActionHidden('advance')
        ->callAction('refund', ['amount' => '20.00', 'reason' => 'Pedido cancelado'])
        ->assertHasNoActionErrors();

    expect(Orders::find($placed->order->id)->payment_status->isRefunded())->toBeTrue();
});

test('an order paid twice tells the owner once, until one of the payments is refunded', function (): void {
    $owner = staffWithRole(Roles::Admin);
    $placed = Orders::site();
    Charges::gateway()->markAsPaid(Charges::providerId($placed->charge));
    $cash = Charges::atTheCounter($placed->order->id, brl(2000));
    actingAs($owner);

    expect($owner->notifications()->sole()->data['title'])->toBe(__('panel-admin::orders.alerts.paid_twice.title', ['number' => $placed->order->number]))
        ->and(Orders::onHand(Orders::find($placed->order->id)))->toBe(8);
    Livewire::test(ViewOrder::class, ['record' => $placed->order->id])
        ->assertSee(__('panel-admin::orders.paid_twice'))
        ->callAction('refund', ['payment_id' => $cash->paymentId, 'amount' => '20.00', 'reason' => 'Pago em dobro'])
        ->assertHasNoActionErrors()
        ->assertDontSee(__('panel-admin::orders.paid_twice'));

    expect(Orders::find($placed->order->id)->payment_status->isPaid())->toBeTrue();
});
