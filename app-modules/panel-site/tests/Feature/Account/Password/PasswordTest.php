<?php

declare(strict_types=1);

use Vevey\Customers\Models\Customer;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\delete;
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
