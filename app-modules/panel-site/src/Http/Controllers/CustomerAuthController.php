<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\BrasilApiService;
use App\Services\TransactionalMailer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Vevey\Catalog\Models\Category;
use Vevey\Customers\Actions\FindOrCreateCustomerByContact;
use Vevey\Customers\Enums\IdentitySource;
use Vevey\Customers\Models\Customer;

final class CustomerAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('customers')->check()) {
            return redirect()->route('store.account');
        }

        return view('store.auth.login', [
            'navCategories' => $this->navCategories(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Informe seu e-mail para entrar.',
            'email.email' => 'Informe um endereço de e-mail válido.',
            'password.required' => 'Informe sua senha para entrar.',
        ]);

        // RNF007: rate limit de 5 tentativas por e-mail + IP
        $throttleKey = 'customer-login:' . Str::lower((string) $credentials['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Muitas tentativas de login. Tente novamente em {$seconds} segundos.",
            ]);
        }

        $email = mb_strtolower(mb_trim((string) $credentials['email']));

        if (! Auth::guard('customers')->attempt(['email' => $email, 'password' => $credentials['password']], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 300);

            throw ValidationException::withMessages([
                'email' => 'E-mail ou senha inválidos.',
            ]);
        }

        /** @var Customer $customer */
        $customer = Auth::guard('customers')->user();

        // Se a conta ainda não concluiu a verificação em 2 etapas, redireciona para confirmar o código
        if ($customer->email_verified_at === null) {
            Auth::guard('customers')->logout();
            $this->issueVerificationCode($customer, $request);

            return redirect()->route('store.verify')
                ->with('status', 'Sua conta ainda não foi verificada. Enviamos um novo código de 6 dígitos.');
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended(route('store.account'));
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::guard('customers')->check()) {
            return redirect()->route('store.account');
        }

        return view('store.auth.register', [
            'navCategories' => $this->navCategories(),
        ]);
    }

    public function register(Request $request, FindOrCreateCustomerByContact $findOrCreate): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:120'],
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'cpf' => ['nullable', 'string', 'max:14'],
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ], [
            'name.required' => 'Informe seu nome completo.',
            'name.min' => 'O nome completo deve ter pelo menos 3 caracteres.',
            'name.max' => 'O nome completo pode ter no máximo 120 caracteres.',
            'email.required' => 'Informe seu endereço de e-mail.',
            'email.email' => 'Informe um endereço de e-mail válido (ex.: nome@dominio.com).',
            'email.max' => 'O e-mail informado é muito longo.',
            'phone.required' => 'Informe seu WhatsApp ou telefone com DDD.',
            'phone.min' => 'Informe um telefone válido com DDD (ex.: (11) 99999-9999).',
            'phone.max' => 'O telefone informado é inválido.',
            'cpf.max' => 'CPF inválido. Use o formato 000.000.000-00.',
            'password.required' => 'Crie uma senha para sua conta.',
            'password.min' => 'A senha deve ter pelo menos 8 caracteres.',
            'password.max' => 'A senha pode ter no máximo 128 caracteres.',
            'password.confirmed' => 'As senhas informadas não coincidem. Verifique a confirmação de senha.',
        ]);

        $phoneDigits = preg_replace('/\D+/', '', (string) $validated['phone']) ?? '';
        if (strlen($phoneDigits) < 10 || strlen($phoneDigits) > 11) {
            throw ValidationException::withMessages([
                'phone' => 'Informe um WhatsApp ou telefone válido com DDD (10 ou 11 dígitos).',
            ]);
        }

        $formattedCpf = null;
        if (! empty($validated['cpf'])) {
            if (! BrasilApiService::isValidCpf((string) $validated['cpf'])) {
                throw ValidationException::withMessages([
                    'cpf' => 'CPF inválido. Verifique os dígitos informados.',
                ]);
            }
            $formattedCpf = BrasilApiService::formatCpf((string) $validated['cpf']);
        }

        $email = mb_strtolower(mb_trim((string) $validated['email']));

        $existingVerified = Customer::query()
            ->whereRaw('lower(email) = ?', [$email])
            ->whereNotNull('password')
            ->whereNotNull('email_verified_at')
            ->exists();

        if ($existingVerified) {
            throw ValidationException::withMessages([
                'email' => 'Já existe uma conta cadastrada com este e-mail. Faça login para continuar.',
            ]);
        }

        if ($formattedCpf !== null) {
            $cpfOwnedByAnother = Customer::query()
                ->where('cpf', $formattedCpf)
                ->where(static function ($query) use ($email): void {
                    $query->whereNull('email')
                        ->orWhereRaw('lower(email) <> ?', [$email]);
                })
                ->exists();

            if ($cpfOwnedByAnother) {
                throw ValidationException::withMessages([
                    'cpf' => 'Já existe uma conta cadastrada com este CPF.',
                ]);
            }
        }

        // ADR 7: ativa conta de cliente já existente (visitante/WhatsApp) ou cria novo
        $customerData = $findOrCreate->handle(
            name: (string) $validated['name'],
            email: $email,
            phone: (string) $validated['phone'],
            source: IdentitySource::Web,
        );

        /** @var Customer $customer */
        $customer = Customer::query()->findOrFail($customerData->id);

        // Protege contas já verificadas caso o telefone informado pertença a outro cliente
        if (
            $customer->email_verified_at !== null
            && $customer->password !== null
            && mb_strtolower((string) $customer->email) !== $email
        ) {
            throw ValidationException::withMessages([
                'phone' => 'Este WhatsApp / telefone já está vinculado a outra conta ativa.',
            ]);
        }

        $customer->update([
            'name' => mb_trim((string) $validated['name']),
            'email' => $email,
            'cpf' => $formattedCpf ?? $customer->cpf,
            'password' => (string) $validated['password'],
        ]);

        $this->issueVerificationCode($customer, $request);

        return redirect()->route('store.verify')
            ->with('status', 'Enviamos um código de 6 dígitos para confirmar sua conta.');
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $customerId = $request->session()->get('pending_verification_customer_id');
        if (! is_string($customerId)) {
            return redirect()->route('store.login');
        }

        $customer = Customer::query()->find($customerId);
        if (! $customer instanceof Customer) {
            $request->session()->forget(['pending_verification_customer_id', 'verification_mail_fallback']);

            return redirect()->route('store.login');
        }

        if ($customer->email_verified_at !== null) {
            $request->session()->forget(['pending_verification_customer_id', 'verification_mail_fallback']);

            return redirect()->route(Auth::guard('customers')->check() ? 'store.account' : 'store.login')
                ->with('status', 'Sua conta já está verificada.');
        }

        // Se o código estiver ausente ou expirado (e não bloqueado por excesso de tentativas), gera um novo automaticamente
        if (
            ! RateLimiter::tooManyAttempts('customer-otp:' . $customer->id, 5)
            && (
                $customer->verification_code === null
                || $customer->verification_expires_at === null
                || now()->gt($customer->verification_expires_at)
            )
        ) {
            $this->issueVerificationCode($customer, $request);
            $customer->refresh();
        }

        $showDemoCode = in_array(config('mail.default'), ['log', 'array'], true)
            || app()->isLocal()
            || (bool) $request->session()->get('verification_mail_fallback', false);

        return view('store.auth.verify', [
            'navCategories' => $this->navCategories(),
            'email' => $customer->email,
            'demoCode' => $showDemoCode ? $customer->verification_code : null,
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $sanitizedCode = preg_replace('/\D+/', '', (string) $request->input('code', '')) ?? '';
        $request->merge(['code' => $sanitizedCode]);

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Informe o código de verificação de 6 dígitos.',
            'code.digits' => 'O código de verificação deve conter exatamente 6 números.',
        ]);

        $customerId = $request->session()->get('pending_verification_customer_id');
        if (! is_string($customerId)) {
            return redirect()->route('store.login')
                ->withErrors(['email' => 'Sua sessão de verificação expirou. Faça login novamente para receber um novo código.']);
        }

        $customer = Customer::query()->find($customerId);
        if (! $customer instanceof Customer) {
            $request->session()->forget(['pending_verification_customer_id', 'verification_mail_fallback']);

            return redirect()->route('store.login');
        }

        if ($customer->email_verified_at !== null) {
            $request->session()->forget(['pending_verification_customer_id', 'verification_mail_fallback']);
            Auth::guard('customers')->login($customer);
            $request->session()->regenerate();

            return redirect()->route('store.account');
        }

        $otpThrottleKey = 'customer-otp:' . $customer->id;

        if (RateLimiter::tooManyAttempts($otpThrottleKey, 5)) {
            $customer->update([
                'verification_code' => null,
                'verification_expires_at' => null,
            ]);

            throw ValidationException::withMessages([
                'code' => 'Muitas tentativas incorretas. O código foi invalidado — solicite um novo código abaixo.',
            ]);
        }

        if (
            $customer->verification_code === null
            || $customer->verification_expires_at === null
            || now()->gt($customer->verification_expires_at)
            || ! hash_equals((string) $customer->verification_code, (string) $validated['code'])
        ) {
            RateLimiter::hit($otpThrottleKey, 900);

            throw ValidationException::withMessages([
                'code' => 'Código inválido ou expirado. Confira os 6 dígitos ou solicite um novo código abaixo.',
            ]);
        }

        RateLimiter::clear($otpThrottleKey);

        $customer->update([
            'email_verified_at' => now(),
            'verification_code' => null,
            'verification_expires_at' => null,
        ]);

        $request->session()->forget(['pending_verification_customer_id', 'verification_mail_fallback']);
        Auth::guard('customers')->login($customer);
        $request->session()->regenerate();

        return redirect()->route('store.account')
            ->with('status', 'Conta verificada com sucesso! Bem-vindo(a) à Vevey Doces.');
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        $customerId = $request->session()->get('pending_verification_customer_id');
        if (! is_string($customerId)) {
            return redirect()->route('store.login')
                ->withErrors(['email' => 'Sua sessão de verificação expirou. Faça login novamente para receber um novo código.']);
        }

        $customer = Customer::query()->find($customerId);
        if ($customer instanceof Customer) {
            $this->issueVerificationCode($customer, $request);
        }

        return redirect()->route('store.verify')
            ->with('status', 'Novo código de verificação gerado.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('customers')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('store.home');
    }

    private function issueVerificationCode(Customer $customer, Request $request): void
    {
        $code = (string) random_int(100000, 999999);

        // Limpa bloqueio anterior de tentativas ao emitir um código novo
        RateLimiter::clear('customer-otp:' . $customer->id);

        $customer->update([
            'verification_code' => $code,
            'verification_expires_at' => now()->addMinutes(15),
        ]);

        $request->session()->put('pending_verification_customer_id', $customer->id);
        $request->session()->forget('verification_mail_fallback');

        if ($customer->email !== null) {
            $sentExternally = app(TransactionalMailer::class)->sendVerificationCode(
                toEmail: (string) $customer->email,
                customerName: $customer->name,
                code: $code,
            );

            if (! $sentExternally) {
                $request->session()->put('verification_mail_fallback', true);
            }
        }
    }

    /**
     * @return \Illuminate\Support\Collection<int, Category>
     */
    private function navCategories(): \Illuminate\Support\Collection
    {
        return Category::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('position')])
            ->orderBy('position')
            ->get();
    }
}
