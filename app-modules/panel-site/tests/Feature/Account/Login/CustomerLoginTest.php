<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Vevey\Customers\Models\Customer;
use Vevey\PanelSite\Shared\Support\Cart;
use Vevey\PanelSite\Tests\Support\Shelf;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

test('a customer signs in with the e-mail in any case and lands on their orders', function (): void {
    $maria = Customer::factory()->create(['email' => 'maria@example.com', 'password' => 'segredo-da-maria']);

    get(route('site.login.create'))->assertOk();
    post(route('site.login.store'), ['email' => 'Maria@Example.com', 'password' => 'segredo-da-maria'])->assertRedirect(route('site.orders.index'));

    assertAuthenticatedAs($maria, 'customers');
    assertGuest('web');
    get(route('site.login.create'))->assertRedirect(route('site.orders.index'));
});

test('who was buying goes back to the cart after signing in', function (): void {
    Customer::factory()->create(['email' => 'maria@example.com', 'password' => 'segredo-da-maria']);
    resolve(Cart::class)->put(Shelf::product('Balão')->id, 1);

    post(route('site.login.store'), ['email' => 'maria@example.com', 'password' => 'segredo-da-maria'])->assertRedirect(route('site.cart.show'));

    expect(resolve(Cart::class)->count())->toBe(1);
});

test('everyone who cannot enter gets the same answer', function (Closure $arrange): void {
    $arrange();

    post(route('site.login.store'), ['email' => 'maria@example.com', 'password' => 'segredo-da-maria'])->assertSessionHasErrors(['email' => __('auth.failed')]);

    assertGuest('customers');
})->with([
    'unknown' => [fn (): null => null],
    'wrong password' => [fn () => Customer::factory()->create(['email' => 'maria@example.com', 'password' => 'outra-senha'])],
    'without an account' => [fn () => Customer::factory()->create(['email' => 'maria@example.com', 'password' => null])],
    'deleted' => [fn () => Customer::factory()->create(['email' => 'maria@example.com', 'password' => 'segredo-da-maria'])->delete()],
    'staff' => [fn () => User::factory()->create(['email' => 'maria@example.com', 'password' => 'segredo-da-maria'])],
]);

test('the sixth wrong password in a row waits', function (): void {
    foreach (range(1, 5) as $ignored) {
        post(route('site.login.store'), ['email' => 'maria@example.com', 'password' => 'errada']);
    }
    Customer::factory()->create(['email' => 'maria@example.com', 'password' => 'segredo-da-maria']);

    post(route('site.login.store'), ['email' => 'maria@example.com', 'password' => 'segredo-da-maria'])->assertSessionHasErrors('email');

    assertGuest('customers');
});

test('signing out takes the cart away but not a staff login in the same browser', function (): void {
    $staff = User::factory()->create();
    actingAs($staff, 'web');
    actingAs(Customer::factory()->create(), 'customers');
    Auth::shouldUse('web');
    resolve(Cart::class)->put(Shelf::product('Bolo')->id, 1);

    delete(route('site.login.destroy'))->assertRedirect(route('site.home'));

    assertGuest('customers');
    assertAuthenticatedAs($staff, 'web');
    expect(resolve(Cart::class)->count())->toBe(0);
    get(route('site.orders.index'))->assertRedirect(route('site.login.create'));
});

test('a visitor creates an account and is signed in', function (): void {
    get(route('site.registration.create'))->assertOk();
    post(route('site.registration.store'), ['name' => 'Maria', 'email' => 'maria@example.com', 'password' => 'segredo-da-maria'])->assertRedirect(route('site.orders.index'));

    $maria = Customer::query()->sole();
    assertAuthenticatedAs($maria, 'customers');
    expect($maria->hasAccount())->toBeTrue();
});

test('an e-mail the shop already knows opens no account', function (): void {
    Customer::factory()->create(['email' => 'maria@example.com', 'password' => null]);

    post(route('site.registration.store'), ['name' => 'Outra', 'email' => 'MARIA@example.com', 'password' => 'segredo-da-maria'])
        ->assertSessionHasErrors(['email' => 'Este e-mail já tem cadastro na loja. Entre com ele ou receba um link para criar a senha.']);

    assertGuest('customers');
    assertDatabaseCount('customers', 1);
});

test('a password has at least 8 characters', function (): void {
    post(route('site.registration.store'), ['name' => 'Maria', 'email' => 'maria@example.com', 'password' => 'curta'])->assertSessionHasErrors('password');

    assertDatabaseCount('customers', 0);
});
