<?php

declare(strict_types=1);

use Illuminate\Support\Facades\RateLimiter;
use Vevey\Customers\Models\Customer;

it('returns custom Portuguese validation errors on customer registration', function (): void {
    $response = $this->from('/cadastro')->post('/cadastro', [
        'name' => 'Jo',
        'email' => 'email-invalido',
        'phone' => '1199',
        'password' => '12345',
        'password_confirmation' => 'diferente',
    ]);

    $response->assertRedirect('/cadastro')
        ->assertSessionHasErrors([
            'name' => 'O nome completo deve ter pelo menos 3 caracteres.',
            'email' => 'Informe um endereço de e-mail válido (ex.: nome@dominio.com).',
            'phone' => 'Informe um telefone válido com DDD (ex.: (11) 99999-9999).',
            'password' => 'A senha deve ter pelo menos 8 caracteres.',
        ]);

    $this->from('/cadastro')->post('/cadastro', [
        'name' => 'João Silva',
        'email' => 'joao@example.com',
        'phone' => '(11) 99999-8888',
        'password' => 'senha1234',
        'password_confirmation' => 'outrasenha',
    ])->assertSessionHasErrors([
        'password' => 'As senhas informadas não coincidem. Verifique a confirmação de senha.',
    ]);
});

it('rejects duplicate CPF on registration with a custom error instead of crashing', function (): void {
    Customer::query()->create([
        'name' => 'Cliente Existente',
        'email' => 'existente@example.com',
        'cpf' => '529.982.247-25',
        'password' => 'senha1234',
        'email_verified_at' => now(),
    ]);

    $this->from('/cadastro')->post('/cadastro', [
        'name' => 'Novo Cliente',
        'email' => 'novo@example.com',
        'phone' => '(11) 98888-7777',
        'cpf' => '529.982.247-25',
        'password' => 'senha1234',
        'password_confirmation' => 'senha1234',
    ])->assertRedirect('/cadastro')
        ->assertSessionHasErrors([
            'cpf' => 'Já existe uma conta cadastrada com este CPF.',
        ]);
});

it('completes the full registration and 2-step verification flow', function (): void {
    $register = $this->post('/cadastro', [
        'name' => 'Maria Oliveira',
        'email' => 'maria.2fa@example.com',
        'phone' => '(11) 97777-6666',
        'password' => 'senha1234',
        'password_confirmation' => 'senha1234',
    ]);

    $register->assertRedirect('/verificar-conta');

    $customer = Customer::query()->where('email', 'maria.2fa@example.com')->firstOrFail();
    expect($customer->email_verified_at)->toBeNull();
    expect($customer->verification_code)->toMatch('/^\d{6}$/');

    // Verify page renders with demo code in array/log mailer mode
    $this->get('/verificar-conta')
        ->assertOk()
        ->assertSee('Verificação em 2 etapas')
        ->assertSee($customer->verification_code);

    // Invalid code format returns custom Portuguese error (not validation.digits)
    $this->from('/verificar-conta')
        ->post('/verificar-conta', ['code' => '123'])
        ->assertRedirect('/verificar-conta')
        ->assertSessionHasErrors([
            'code' => 'O código de verificação deve conter exatamente 6 números.',
        ]);

    // Valid code with accidental spaces is sanitized and activates the account
    $this->post('/verificar-conta', [
        'code' => ' ' . substr($customer->verification_code, 0, 3) . ' ' . substr($customer->verification_code, 3, 3) . ' ',
    ])->assertRedirect('/conta');

    $customer->refresh();
    expect($customer->email_verified_at)->not->toBeNull();
    expect($customer->verification_code)->toBeNull();
    $this->assertAuthenticatedAs($customer, 'customers');
});

it('clears OTP rate limit when resending a new verification code', function (): void {
    $this->post('/cadastro', [
        'name' => 'Carlos Souza',
        'email' => 'carlos.otp@example.com',
        'phone' => '(11) 96666-5555',
        'password' => 'senha1234',
        'password_confirmation' => 'senha1234',
    ])->assertRedirect('/verificar-conta');

    $customer = Customer::query()->where('email', 'carlos.otp@example.com')->firstOrFail();

    // Simulate 5 failed attempts hitting the OTP rate limiter
    $otpKey = 'customer-otp:' . $customer->id;
    for ($i = 0; $i < 5; $i++) {
        RateLimiter::hit($otpKey, 900);
    }

    $this->from('/verificar-conta')
        ->post('/verificar-conta', ['code' => '000000'])
        ->assertRedirect('/verificar-conta')
        ->assertSessionHasErrors([
            'code' => 'Muitas tentativas incorretas. O código foi invalidado — solicite um novo código abaixo.',
        ]);

    expect($customer->fresh()->verification_code)->toBeNull();

    // Resend must generate a new code AND clear the OTP lockout so the new code works
    $this->post('/verificar-conta/reenviar')->assertRedirect('/verificar-conta');

    $customer->refresh();
    expect($customer->verification_code)->toMatch('/^\d{6}$/');

    $this->post('/verificar-conta', ['code' => $customer->verification_code])
        ->assertRedirect('/conta');

    expect($customer->fresh()->email_verified_at)->not->toBeNull();
});

it('configures PostgreSQL session timezone to match APP_TIMEZONE so timestampTz OTP codes do not expire immediately', function (): void {
    expect(config('database.connections.pgsql.timezone'))->toBe(config('app.timezone'));
});
