<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Vevey\Permissions\Enums\Roles;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

test('the login form comes filled with the seeded super admin locally', function (): void {
    app()->instance('env', 'local');

    get(route('admin.login'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('auth/login')
        ->where('filled', ['email' => 'admin@vevey.com', 'password' => 'password']));
});

test('the login form starts empty outside local', function (string $environment): void {
    app()->instance('env', $environment);

    get(route('admin.login'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('filled', ['email' => '', 'password' => '']));
})->with(['production', 'staging', 'testing']);

test('staff sign in and go to the page they had asked for', function (): void {
    $ana = staffWithRole(Roles::Attendant);

    get(route('admin.orders.index'))->assertRedirect(route('admin.login'));
    post(route('admin.login.store'), ['email' => $ana->email, 'password' => 'password'])->assertRedirect(route('admin.orders.index'));

    assertAuthenticatedAs($ana);
    get(route('admin.login'))->assertRedirect(route('admin.home'));
});

test('a wrong password and someone without a role get the same answer', function (): void {
    $ana = staffWithRole(Roles::Attendant);
    $customer = User::factory()->create();

    post(route('admin.login.store'), ['email' => $ana->email, 'password' => 'wrong'])->assertSessionHasErrors(['email' => __('auth.failed')]);
    post(route('admin.login.store'), ['email' => $customer->email, 'password' => 'password'])->assertSessionHasErrors(['email' => __('auth.failed')]);

    assertGuest();
});

test('too many wrong passwords lock the login for a while', function (): void {
    $ana = staffWithRole(Roles::Attendant);

    foreach (range(1, 5) as $attempt) {
        post(route('admin.login.store'), ['email' => $ana->email, 'password' => 'wrong']);
    }

    post(route('admin.login.store'), ['email' => $ana->email, 'password' => 'password'])->assertSessionHasErrors('email');
    assertGuest();
});

test('signing out ends the session', function (): void {
    actingAs(staffWithRole(Roles::Attendant));

    delete(route('admin.login.destroy'))->assertRedirect(route('admin.login'));

    assertGuest();
});
