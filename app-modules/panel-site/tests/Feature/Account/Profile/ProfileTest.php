<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Models\Customer;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

test('a customer sees and changes their name and phone', function (): void {
    $maria = Customer::factory()->create(['name' => 'Maria', 'email' => 'maria@example.com']);
    actingAs($maria, 'customers');

    get(route('site.profile.edit'))->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('profile/edit')
        ->where('profile', ['name' => 'Maria', 'email' => 'maria@example.com', 'phone' => '']));

    put(route('site.profile.update'), ['name' => 'Maria Souza', 'phone' => '(11) 91234-5678'])->assertSessionHasNoErrors()->assertRedirect();

    expect($maria->fresh()?->name)->toBe('Maria Souza')
        ->and($maria->mainPhone()?->value)->toBe('+5511912345678');
});

test('a phone that is not valid or belongs to someone else is explained under the field', function (string $phone, string $message): void {
    Customer::factory()->create()->addContact(ContactType::Phone, '11955555555', ContactSource::Web);
    actingAs(Customer::factory()->create(), 'customers');

    put(route('site.profile.update'), ['name' => 'Maria', 'phone' => $phone])->assertSessionHasErrors(['phone' => $message]);
})->with([
    'invalid' => ['123', 'Digite o telefone com DDD, como (11) 91234-5678.'],
    'taken' => ['11955555555', 'Este telefone já está em outro cadastro da loja. Use outro número.'],
]);

test('a visitor signs in first, and a form sent after the session ended comes back to its page', function (): void {
    Customer::factory()->create(['email' => 'maria@example.com', 'password' => 'segredo-da-maria']);

    get(route('site.profile.edit'))->assertRedirect(route('site.login.create'));
    put(route('site.password.update'), ['current_password' => 'a', 'password' => 'b'])->assertStatus(303)->assertRedirect(route('site.login.create'));

    post(route('site.login.store'), ['email' => 'maria@example.com', 'password' => 'segredo-da-maria'])->assertRedirect(route('site.password.edit'));
    get(route('site.password.edit'))->assertOk();
});

test('a form without the phone is refused instead of taking the number away', function (): void {
    $maria = Customer::factory()->create();
    $maria->addContact(ContactType::Phone, '11911111111', ContactSource::Web);
    actingAs($maria, 'customers');

    put(route('site.profile.update'), ['name' => 'Maria'])->assertSessionHasErrors('phone');
    expect($maria->mainPhone()?->value)->toBe('+5511911111111');

    put(route('site.profile.update'), ['name' => 'Maria', 'phone' => ''])->assertSessionHasNoErrors();
    expect($maria->mainPhone())->toBeNull();
});
