<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Vevey\Customers\Actions\ChangePassword;
use Vevey\Customers\DTOs\ChangePasswordData;
use Vevey\Customers\Models\Customer;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

test('a customer changes the password, stays signed in and enters with the new one', function (): void {
    $maria = Customer::factory()->create(['email' => 'maria@example.com', 'password' => 'segredo-da-maria']);
    actingAs($maria, 'customers');

    put(route('site.password.update'), ['current_password' => 'segredo-da-maria', 'password' => 'senha-nova-1'])->assertSessionHasNoErrors()->assertRedirect(route('site.profile.edit'));
    assertAuthenticatedAs($maria, 'customers');

    delete(route('site.login.destroy'));
    post(route('site.login.store'), ['email' => 'maria@example.com', 'password' => 'senha-nova-1'])->assertSessionHasNoErrors();
    assertAuthenticatedAs($maria, 'customers');
});

test('the wrong current password and a short new one are refused', function (): void {
    actingAs(Customer::factory()->create(['password' => 'segredo-da-maria']), 'customers');

    put(route('site.password.update'), ['current_password' => 'errada', 'password' => 'senha-nova-1'])->assertSessionHasErrors(['current_password' => 'Esta não é a sua senha atual.']);
    put(route('site.password.update'), ['current_password' => 'segredo-da-maria', 'password' => 'curta'])->assertSessionHasErrors('password');
});

test('changing the password signs the other devices out, and only the customer', function (): void {
    $staff = User::factory()->create();
    $maria = Customer::factory()->create(['email' => 'maria@example.com', 'password' => 'segredo-da-maria']);
    $newRequest = function (): void {
        Auth::forgetGuards();
        Auth::shouldUse('web');
    };
    actingAs($staff, 'web');
    post(route('site.login.store'), ['email' => 'maria@example.com', 'password' => 'segredo-da-maria']);
    $newRequest();
    get(route('site.profile.edit'))->assertOk();

    resolve(ChangePassword::class)->handle(new ChangePasswordData($maria->id, 'segredo-da-maria', 'senha-nova-1'));

    $newRequest();
    get(route('site.profile.edit'))->assertRedirect(route('site.login.create'));
    assertGuest('customers');

    $newRequest();
    post(route('site.login.store'), ['email' => 'maria@example.com', 'password' => 'senha-nova-1'])->assertSessionHasNoErrors();
    $newRequest();
    get(route('site.profile.edit'))->assertOk();
});

test('the tries to change the password are counted by customer', function (): void {
    actingAs(Customer::factory()->create(), 'customers');
    foreach (range(1, 10) as $ignored) {
        put(route('site.password.update'), ['current_password' => 'errada', 'password' => 'senha-nova-1'])->assertSessionHasErrors();
    }
    put(route('site.password.update'), ['current_password' => 'errada', 'password' => 'senha-nova-1'])->assertSessionHasNoErrors()->assertStatus(303);

    actingAs(Customer::factory()->create(), 'customers');
    put(route('site.password.update'), ['current_password' => 'errada', 'password' => 'senha-nova-1'])->assertSessionHasErrors('current_password');
});
