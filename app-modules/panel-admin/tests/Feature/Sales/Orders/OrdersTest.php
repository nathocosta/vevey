<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Tests\Support\Orders;
use Vevey\Payments\Models\PaymentRefund;
use Vevey\Payments\Tests\Support\Charges;
use Vevey\Permissions\Enums\Roles;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\artisan;
use function Pest\Laravel\get;
use function Pest\Laravel\patch;
use function Pest\Laravel\post;
use function Pest\Laravel\travel;

function paidLate(): Order
{
    $placed = Orders::site();
    travel(41)->minutes();
    Orders::pay($placed->charge);

    return Orders::find($placed->order->id);
}

/**
 * @param  array<string, string>  $filters
 * @return list<string>
 */
function listedOrders(array $filters = [], ?string $sort = null): array
{
    return array_column(get(route('admin.orders.index', ['filter' => $filters, 'sort' => $sort]))->assertOk()->inertiaProps('page.rows'), 'id');
}

/**
 * @return array<string, mixed>
 */
function orderPage(Order $order): array
{
    return get(route('admin.orders.show', $order))->assertOk()->inertiaProps('order');
}

test('staff find an order by number or customer and filter the ones paid without stock', function (): void {
    $late = paidLate();
    $other = Order::factory()->create(['customer_name' => 'João Lima']);
    actingAs(staffWithRole(Roles::Logistics));

    expect(listedOrders())->toEqualCanonicalizing([$late->id, $other->id])
        ->and(listedOrders(['search' => $late->number]))->toBe([$late->id])
        ->and(listedOrders(['search' => 'joão']))->toBe([$other->id])
        ->and(listedOrders(['search' => '100%']))->toBe([])
        ->and(listedOrders(['waiting_for_stock_decision' => '1']))->toBe([$late->id])
        ->and(listedOrders(['payment_status' => 'paid']))->toBe([$late->id]);
});

test('the list sorts, turns pages and ignores what it does not know', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $cheap = Order::factory()->create(['total_cents' => brl(100), 'subtotal_cents' => brl(100)]);
    $dear = Order::factory()->create(['total_cents' => brl(900), 'subtotal_cents' => brl(900)]);

    expect(listedOrders(sort: 'total'))->toBe([$cheap->id, $dear->id])
        ->and(listedOrders(sort: '-total'))->toBe([$dear->id, $cheap->id])
        ->and(listedOrders(['customer_email' => 'x'], 'customer_email'))->toHaveCount(2);

    get('/admin/orders?page=abc&per_page=9999&filter=x')->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('page.currentPage', 1)->where('page.perPage', 25));
});

test('a user without a role cannot open the orders', function (): void {
    actingAs(User::factory()->create());

    get(route('admin.orders.index'))->assertForbidden();
});

test('the page of an order shows its items, address, payment and history', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $order = Orders::paid();

    $shown = orderPage($order);

    expect($shown['number'])->toBe($order->number)
        ->and($shown['items'][0]['name'])->toBe($order->items->firstOrFail()->name)
        ->and($shown['totalCents'])->toBe(2000)
        ->and($shown['payments'][0]['method']['label'])->toBe('Pix')
        ->and($shown['fulfillmentStatus']['label'])->toBe('Aguardando separação')
        ->and($shown['history'][0]['by'])->toBe('Cliente ou sistema')
        ->and(orderPage(Order::factory()->delivery()->create())['address'])->toContain('Santo André/SP');
});

test('logistics walks the order step by step, and gets neither the refund nor the stock decision', function (): void {
    $joana = staffWithRole(Roles::Logistics);
    actingAs($joana);
    $order = Orders::paid();

    foreach (['preparing', 'ready'] as $step) {
        $shown = orderPage($order);
        expect($shown['nextStep']['value'])->toBe($step)
            ->and($shown['canRefund'])->toBeFalse()
            ->and($shown['canTakeStock'])->toBeFalse();
        patch(route('admin.orders.fulfillment.update', $order), ['to' => $step])->assertRedirect()->assertInertiaFlash('toast.tone', 'success');
    }

    expect($order->refresh()->fulfillment_status)->toBe(FulfillmentStatus::Ready)
        ->and($order->statusHistories()->where('to_status', 'ready')->sole()->user_id)->toBe($joana->id);
    post(route('admin.orders.refunds.store', $order), ['payment_id' => $shown['payments'][0]['id'], 'amount_cents' => 100, 'reason' => 'x']);
    expect(PaymentRefund::query()->exists())->toBeFalse();
});

test('a step pressed on an old page is refused, and none is skipped', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $order = Orders::paid();

    patch(route('admin.orders.fulfillment.update', $order), ['to' => 'ready'])->assertRedirect()->assertInertiaFlash('toast.title', __('panel-admin::orders.refused.title'));

    expect($order->refresh()->fulfillment_status)->toBe(FulfillmentStatus::Pending);
});

test('the tracking code is asked for when the order is sent', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $order = Order::factory()->paid()->delivery()->create(['stock_taken_at' => now(), 'fulfillment_status' => FulfillmentStatus::Ready]);

    expect(orderPage($order)['nextStepTakesTrackingCode'])->toBeTrue();
    patch(route('admin.orders.fulfillment.update', $order), ['to' => 'shipped', 'tracking_code' => 'BR123'])->assertSessionHasNoErrors();

    expect($order->refresh()->tracking_code)->toBe('BR123')
        ->and($order->fulfillment_status->isShipped())->toBeTrue();
});

test('nobody can advance or refund an order that was not paid', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $order = Orders::find(Orders::site()->order->id);

    $shown = orderPage($order);

    expect($shown['nextStep'])->toBeNull()
        ->and($shown['canRefund'])->toBeFalse();
});

test('only the owner is told of an order paid without stock, and can deliver it anyway', function (): void {
    $owner = staffWithRole(Roles::Admin);
    $attendant = staffWithRole(Roles::Attendant);
    $order = paidLate();

    $alert = $owner->notifications()->sole()->data;
    expect($alert['title'])->toContain($order->number)
        ->and($alert['href'])->toContain($order->id)
        ->and($attendant->notifications()->count())->toBe(0);

    actingAs($attendant);
    expect(orderPage($order)['canTakeStock'])->toBeFalse();
    post(route('admin.orders.stock.store', $order));
    expect($order->refresh()->stock_taken_at)->toBeNull();

    actingAs($owner);
    expect(orderPage($order)['canTakeStock'])->toBeTrue()
        ->and(orderPage($order)['nextStep'])->toBeNull();
    post(route('admin.orders.stock.store', $order))->assertInertiaFlash('toast.tone', 'success');

    expect(orderPage($order)['nextStep'])->not->toBeNull()
        ->and(Orders::onHand($order))->toBe(8);
});

test('the owner refunds an order, never more than is left', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $order = Orders::paid();
    $payment = orderPage($order)['payments'][0];
    $refund = fn (int $cents): TestResponse => post(route('admin.orders.refunds.store', $order), ['payment_id' => $payment['id'], 'amount_cents' => $cents, 'reason' => 'Desistiu']);

    expect($payment['refundableCents'])->toBe(2000);
    $refund(2001)->assertSessionHasErrors(['amount_cents' => __('panel-admin::orders.refund.not_refundable')]);
    $refund(500)->assertSessionHasNoErrors()->assertInertiaFlash('toast.tone', 'success');

    expect(orderPage($order)['payments'][0]['refundableCents'])->toBe(1500);
});

test('a payment of another order is not refunded from this one', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $order = Orders::paid();
    $other = Order::factory()->create();

    post(route('admin.orders.refunds.store', $other), ['payment_id' => orderPage($order)['payments'][0]['id'], 'amount_cents' => 100, 'reason' => 'x'])->assertSessionHasErrors('payment_id');
});

test('an order paid after it was cancelled can only be refunded', function (): void {
    $owner = staffWithRole(Roles::Admin);
    $placed = Orders::site();
    travel(40)->minutes();
    artisan('orders:cancel-unpaid');
    Orders::pay($placed->charge);
    $order = Orders::find($placed->order->id);
    actingAs($owner);

    expect($owner->notifications()->sole()->data['body'])->toBe(__('panel-admin::orders.alerts.paid_without_stock.body_cancelled'))
        ->and(listedOrders(['waiting_for_stock_decision' => '1']))->toBe([$order->id]);
    $shown = orderPage($order);
    expect($shown['notices'])->toBe([__('panel-admin::orders.take_stock.paid_after_cancelled')])
        ->and($shown['canTakeStock'])->toBeFalse()
        ->and($shown['nextStep'])->toBeNull();
    post(route('admin.orders.refunds.store', $order), ['payment_id' => $shown['payments'][0]['id'], 'amount_cents' => 2000, 'reason' => 'Pedido cancelado'])->assertSessionHasNoErrors();

    expect(Orders::find($order->id)->payment_status->isRefunded())->toBeTrue();
});

test('an order paid twice tells the owner once, until one of the payments is refunded', function (): void {
    $owner = staffWithRole(Roles::Admin);
    $placed = Orders::site();
    Charges::gateway()->markAsPaid(Charges::providerId($placed->charge));
    $cash = Charges::atTheCounter($placed->order->id, brl(2000));
    $order = Orders::find($placed->order->id);
    actingAs($owner);

    expect($owner->notifications()->sole()->data['title'])->toBe(__('panel-admin::orders.alerts.paid_twice.title', ['number' => $placed->order->number]))
        ->and(Orders::onHand($order))->toBe(8)
        ->and(orderPage($order)['notices'])->toBe([__('panel-admin::orders.paid_twice')]);
    post(route('admin.orders.refunds.store', $order), ['payment_id' => $cash->paymentId, 'amount_cents' => 2000, 'reason' => 'Pago em dobro'])->assertSessionHasNoErrors();

    expect(orderPage($order)['notices'])->toBe([])
        ->and(Orders::find($order->id)->payment_status->isPaid())->toBeTrue();
});
