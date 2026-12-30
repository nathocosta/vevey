<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Gate;
use Vevey\Orders\Models\Order;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Models\PaymentEvent;
use Vevey\Payments\Models\PaymentRefund;
use Vevey\Permissions\Enums\Roles;

/**
 * @return array<string, bool>
 */
function paymentAbilities(Roles $role, object $record): array
{
    $gate = Gate::forUser(staffWithRole($role));

    return [
        'viewAny' => $gate->allows('viewAny', $record::class),
        'view' => $gate->allows('view', $record),
        'create' => $gate->allows('create', $record::class),
        'update' => $gate->allows('update', $record),
        'delete' => $gate->allows('delete', $record),
        'forceDelete' => $gate->allows('forceDelete', $record),
        'replicate' => $gate->allows('replicate', $record),
    ];
}

function aPayment(): Payment
{
    return Payment::factory()->forOrder(Order::factory()->create()->id)->paid()->create();
}

$readOnly = ['viewAny' => true, 'view' => true, 'create' => false, 'update' => false, 'delete' => false, 'forceDelete' => false, 'replicate' => false];
$nothing = array_map(fn (): bool => false, $readOnly);

test('only the owner may refund, and staff reads refunds', function (Roles $role, bool $mayRefund) use ($readOnly): void {
    $refund = PaymentRefund::factory()->for(aPayment())->create();

    expect(paymentAbilities($role, $refund))->toBe([...$readOnly, 'create' => $mayRefund]);
})->with([
    'owner' => [Roles::Admin, true],
    'attendant' => [Roles::Attendant, false],
    'logistics' => [Roles::Logistics, false],
]);

test('staff reads payments and nobody writes one by hand, not even the super admin', function (Roles $role) use ($readOnly): void {
    expect(paymentAbilities($role, aPayment()))->toBe($readOnly);
})->with([Roles::SuperAdmin, Roles::Admin, Roles::Attendant, Roles::Logistics]);

test('webhook notices are read only by the super admin', function (Roles $role, bool $reads) use ($readOnly, $nothing): void {
    expect(paymentAbilities($role, PaymentEvent::factory()->create()))->toBe($reads ? $readOnly : $nothing);
})->with([
    'super admin' => [Roles::SuperAdmin, true],
    'owner' => [Roles::Admin, false],
    'attendant' => [Roles::Attendant, false],
]);
