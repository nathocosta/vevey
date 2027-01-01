<?php

declare(strict_types=1);

use App\Enums\Tone;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Vevey\Orders\Tests\Support\Orders;
use Vevey\PanelAdmin\Notifications\PanelNotification;
use Vevey\Permissions\Enums\Roles;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\patch;
use function Pest\Laravel\post;

test('a user without a role cannot enter the admin panel', function (): void {
    actingAs(User::factory()->create());

    get(route('admin.home'))->assertForbidden();
});

test('the menu shows each person only what they can open', function (Roles $role, array $missing): void {
    actingAs(staffWithRole($role));

    /** @var list<array{items: list<array{icon: string}>}> $navigation */
    $navigation = get(route('admin.home'))->assertOk()->inertiaProps('navigation');
    $icons = collect($navigation)->flatMap(fn (array $group): array => array_column($group['items'], 'icon'))->all();

    expect(array_values(array_diff(['home', 'counter', 'orders', 'products', 'categories', 'attributes', 'customers', 'stock', 'movements', 'roles'], $icons)))->toBe($missing);
})->with([
    'super admin' => [Roles::SuperAdmin, []],
    'owner' => [Roles::Admin, ['roles']],
    'attendant' => [Roles::Attendant, ['roles']],
    'logistics' => [Roles::Logistics, ['counter', 'roles']],
]);

test('an address that does not exist is a page inside the panel for staff', function (string $path): void {
    actingAs(staffWithRole(Roles::Attendant));

    get($path)->assertNotFound()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('errors/show')
        ->where('status', 404)
        ->has('navigation.0'));
})->with(['/admin/orders/nao-existe', '/admin/nada/aqui', '/admin/orders/0198a000-0000-7000-8000-000000000000']);

test('a visitor of an address that does not exist is asked to sign in', function (): void {
    get('/admin/nada')->assertRedirect(route('admin.login'));
});

test('a forbidden page explains itself, and a forbidden write goes back with a message', function (): void {
    actingAs(staffWithRole(Roles::Logistics));

    get(route('admin.point-of-sale.create'))->assertForbidden()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('errors/show')->where('status', 403));
    post(route('admin.point-of-sale.store'))->assertRedirect()->assertInertiaFlash('toast.title', __('panel-admin::errors.403.title'));
});

test('the home counts what waits for someone, and links to it', function (): void {
    $order = Orders::paid();
    actingAs(staffWithRole(Roles::Admin));

    $cards = get(route('admin.home'))->assertOk()->inertiaProps('cards');

    expect($cards)->toHaveCount(4)
        ->and($cards[0]['count'])->toBe(1);
    get($cards[0]['href'])->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('page.rows.0.id', $order->id)->where('page.total', 1));
});

test('the bell shows the messages of who is signed in, with its tone and link', function (): void {
    $owner = staffWithRole(Roles::Admin);
    staffWithRole(Roles::Admin)->notify(new PanelNotification('De outra pessoa', '', Tone::Info));
    $owner->notify(new PanelNotification('Estoque baixo', 'Restam 2', Tone::Warning, 'https://vevey.test/x', 'Ver'));
    actingAs($owner);

    get(route('admin.home'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('bell.unread', 1)
        ->has('bell.latest', 1)
        ->where('bell.latest.0.title', 'Estoque baixo')
        ->where('bell.latest.0.tone', 'warning')
        ->where('bell.latest.0.href', 'https://vevey.test/x'));
});

test('a message is read by its owner only, one by one or all at once', function (): void {
    $owner = staffWithRole(Roles::Admin);
    foreach (['Um', 'Dois', 'Três'] as $title) {
        $owner->notify(new PanelNotification($title, '', Tone::Info));
    }
    $first = $owner->notifications()->firstOrFail();

    actingAs(staffWithRole(Roles::Admin));
    patch(route('admin.notifications.read', $first->id));
    patch(route('admin.notifications.read-all'));
    expect($owner->unreadNotifications()->count())->toBe(3);

    actingAs($owner);
    patch(route('admin.notifications.read', $first->id))->assertRedirect();
    expect($owner->unreadNotifications()->count())->toBe(2);
    patch(route('admin.notifications.read-all'))->assertRedirect();
    expect($owner->unreadNotifications()->count())->toBe(0);
});
