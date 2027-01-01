<?php

declare(strict_types=1);

use Vevey\Customers\Actions\ChangePassword;
use Vevey\Customers\Actions\CreatePasswordToken;
use Vevey\Customers\Actions\RegisterCustomer;
use Vevey\Customers\Actions\SetPassword;
use Vevey\Customers\DTOs\ChangePasswordData;
use Vevey\Customers\DTOs\RegisterCustomerData;
use Vevey\Customers\DTOs\SetPasswordData;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Events\CustomerRegistered;
use Vevey\Customers\Exceptions\PasswordLinkExpired;
use Vevey\Customers\Models\Customer;
use Vevey\Shared\Tests\Support\Outbox;

test('a token of one customer does not set the password of another', function (): void {
    Customer::factory()->create(['email' => 'maria@example.com', 'password' => null]);
    $ana = Customer::factory()->create(['email' => 'ana@example.com', 'password' => null]);
    $token = (string) resolve(CreatePasswordToken::class)->handle('maria@example.com')?->token;

    expect(fn () => resolve(SetPassword::class)->handle(new SetPasswordData('ana@example.com', $token, 'senha-nova-1')))->toThrow(PasswordLinkExpired::class)
        ->and($ana->refresh()->password)->toBeNull();
});

test('a customer deleted after the link was sent does not open an account', function (): void {
    $maria = Customer::factory()->create(['email' => 'maria@example.com', 'password' => null]);
    $token = (string) resolve(CreatePasswordToken::class)->handle('maria@example.com')?->token;
    $maria->delete();

    expect(fn () => resolve(SetPassword::class)->handle(new SetPasswordData('maria@example.com', $token, 'senha-nova-1')))->toThrow(PasswordLinkExpired::class);
});

test('registering a customer is announced', function (): void {
    $maria = resolve(RegisterCustomer::class)->handle(new RegisterCustomerData('Maria', ContactSource::Pos));

    Outbox::assertPublished(CustomerRegistered::class, fn (CustomerRegistered $event): bool => $event->customerId === $maria->id);
});

test('changing the password cancels a link sent before', function (): void {
    $maria = Customer::factory()->create(['email' => 'maria@example.com', 'password' => 'senha-antiga']);
    $token = (string) resolve(CreatePasswordToken::class)->handle('maria@example.com')?->token;

    resolve(ChangePassword::class)->handle(new ChangePasswordData($maria->id, 'senha-antiga', 'senha-nova-1'));

    expect(fn () => resolve(SetPassword::class)->handle(new SetPasswordData('maria@example.com', $token, 'senha-do-link')))->toThrow(PasswordLinkExpired::class);
});
