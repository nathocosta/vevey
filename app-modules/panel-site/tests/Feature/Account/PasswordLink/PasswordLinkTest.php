<?php

declare(strict_types=1);

use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\HttpFoundation\Response;
use Vevey\Customers\Actions\RegisterCustomer;
use Vevey\Customers\DTOs\RegisterCustomerData;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Events\CustomerRegistered;
use Vevey\Customers\Models\Customer;
use Vevey\PanelSite\Features\Account\PasswordLink\Jobs\SendPasswordLinkJob;
use Vevey\PanelSite\Features\Account\PasswordLink\Notifications\PasswordLink;
use Vevey\PanelSite\Listeners\InviteCustomerToSetPassword;
use Vevey\PanelSite\Shared\Support\Cart;
use Vevey\PanelSite\Tests\Support\Shelf;
use Vevey\Shared\Actions\RelayOutboxMessages;
use Vevey\Shared\Support\CurrentOutboxMessage;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\travel;

beforeEach(function (): void {
    Notification::fake();
});

/**
 * The address in the last e-mail sent to this person.
 */
function linkSentTo(string $email): string
{
    $sent = Notification::sent(new AnonymousNotifiable, PasswordLink::class, static fn (PasswordLink $link, array $channels, AnonymousNotifiable $to): bool => $to->routes['mail'] === $email);

    return $sent->last()?->toMail()->actionUrl ?? throw new RuntimeException("Nothing was sent to {$email}.");
}

function askLink(string $email): void
{
    post(route('site.password-link.store'), ['email' => $email])->assertRedirect(route('site.password-link.create'));
}

/**
 * The page's own address receives the form.
 *
 * @return TestResponse<Response>
 */
function choosePassword(string $link, string $email, string $password = 'senha-da-maria'): TestResponse
{
    return post(strtok($link, '?') ?: '', ['email' => $email, 'password' => $password]);
}

test('who the counter registered with an e-mail gets a link, creates the password and goes on buying', function (): void {
    $id = resolve(RegisterCustomer::class)->handle(new RegisterCustomerData('Maria', ContactSource::Pos, email: 'maria@example.com'))->id;
    expect(Customer::query()->findOrFail($id)->password)->toBeNull();

    resolve(RelayOutboxMessages::class)->handle();

    $link = linkSentTo('maria@example.com');
    resolve(Cart::class)->put(Shelf::product('Balão')->id, 1);
    get($link)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('new-password/create')->where('isValid', true)->where('email', 'maria@example.com'));
    choosePassword($link, 'maria@example.com')->assertRedirect(route('site.cart.show'));

    $maria = Customer::query()->findOrFail($id);
    assertAuthenticatedAs($maria, 'customers');
    expect($maria->hasAccount())->toBeTrue()->and($maria->email_verified_at)->not->toBeNull();
});

test('the invitation goes once, and only to who has an e-mail and no password', function (): void {
    $invite = static fn (Customer $customer) => resolve(InviteCustomerToSetPassword::class)->handle(new CustomerRegistered($customer->id));
    $invited = Customer::factory()->create(['email' => 'maria@example.com', 'password' => null]);

    $invite($invited);
    $invite($invited);
    $invite(Customer::factory()->create(['email' => null, 'password' => null]));
    $invite(Customer::factory()->create(['email' => 'ana@example.com', 'password' => 'segredo-da-ana']));

    Notification::assertCount(1);
});

test('a forgotten password is replaced, and the link does not work again', function (): void {
    $maria = Customer::factory()->create(['email' => 'maria@example.com', 'password' => 'senha-antiga']);

    askLink('Maria@Example.com');
    $link = linkSentTo('maria@example.com');
    choosePassword($link, 'maria@example.com')->assertRedirect(route('site.orders.index'));
    Auth::guard('customers')->logout();

    get($link)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('isValid', false));
    choosePassword($link, 'maria@example.com', 'outra-senha')->assertRedirect($link);

    assertGuest('customers');
    expect(Hash::check('senha-da-maria', (string) $maria->refresh()->password))->toBeTrue();
});

test('an e-mail kept only as a contact becomes the login when its owner opens the link', function (): void {
    $maria = Customer::factory()->create(['email' => null, 'password' => null]);
    $maria->addContact(ContactType::Email, 'maria@example.com', ContactSource::Whatsapp);

    askLink('maria@example.com');
    expect($maria->refresh()->email)->toBeNull();
    choosePassword(linkSentTo('maria@example.com'), 'maria@example.com');

    expect($maria->refresh()->email)->toBe('maria@example.com')->and($maria->hasAccount())->toBeTrue();
});

test('the answer is the same for an e-mail the store cannot help, and nothing is sent', function (Closure $arrange): void {
    $arrange();

    askLink('maria@example.com');

    get(route('site.password-link.create'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('password-link/create')->where('isSent', true));
    Notification::assertNothingSent();
})->with([
    'unknown' => [fn (): null => null],
    'deleted' => [fn () => Customer::factory()->create(['email' => 'maria@example.com'])->delete()],
    'a contact of who signs in with another' => [fn () => Customer::factory()->create(['email' => 'outro@example.com'])->addContact(ContactType::Email, 'maria@example.com', ContactSource::Web)],
]);

test('a link is refused after a day, after a newer one and for another e-mail', function (): void {
    Customer::factory()->create(['email' => 'maria@example.com', 'password' => null]);
    Customer::factory()->create(['email' => 'ana@example.com', 'password' => null]);
    $isValid = static fn (string $link): mixed => get($link)->assertOk()->inertiaProps('isValid');

    askLink('maria@example.com');
    $first = linkSentTo('maria@example.com');
    expect($isValid($first))->toBeTrue()
        ->and($isValid(str_replace('maria', 'ana', $first)))->toBeFalse()
        ->and($isValid(strtok($first, '?') ?: ''))->toBeFalse();

    askLink('maria@example.com');
    $second = linkSentTo('maria@example.com');
    expect($isValid($first))->toBeFalse()->and($isValid($second))->toBeTrue();

    travel(25)->hours();
    expect($isValid($second))->toBeFalse();
    choosePassword($second, 'maria@example.com')->assertRedirect($second);
    assertGuest('customers');
});

test('the fourth request for the same e-mail waits, whether the store knows it or not', function (): void {
    Queue::fake();
    foreach (range(1, 3) as $ignored) {
        askLink('maria@example.com');
    }

    post(route('site.password-link.store'), ['email' => 'MARIA@example.com'])->assertStatus(303);

    Queue::assertPushedTimes(SendPasswordLinkJob::class, 3);
    askLink('ana@example.com');
});

test('the e-mail is all in Portuguese', function (): void {
    Customer::factory()->create(['name' => 'Maria', 'email' => 'maria@example.com', 'password' => null]);
    askLink('maria@example.com');

    $mail = Notification::sent(new AnonymousNotifiable, PasswordLink::class)->sole()->toMail();

    expect((string) $mail->render())->toContain('Olá!', 'Criar senha', 'vale por 24 horas', 'Se o botão', 'Todos os direitos reservados.');
});

test('an e-mail sent as a list is refused, not an error', function (): void {
    post('/conta/recuperar-senha', ['email' => ['a']])->assertSessionHasErrors('email');
});

test('a password is measured in bytes, as bcrypt reads it', function (string $password, bool $isAccepted): void {
    $response = post(route('site.registration.store'), ['name' => 'Maria', 'email' => 'maria@example.com', 'password' => $password]);

    $isAccepted ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('password');
})->with([
    '72 bytes' => [str_repeat('a', 72), true],
    '73 bytes' => [str_repeat('a', 73), false],
    '36 letters with accent' => [str_repeat('ã', 36), true],
    '37 letters with accent' => [str_repeat('ã', 37), false],
]);

test('the same message invites once, and another message invites again', function (): void {
    Notification::fake();
    $maria = Customer::factory()->create(['email' => 'maria@example.com', 'password' => null]);
    $deliver = static fn (string $messageId) => CurrentOutboxMessage::during($messageId, static fn () => resolve(InviteCustomerToSetPassword::class)->handle(new CustomerRegistered($maria->id)));

    $deliver('first');
    $deliver('first');
    Notification::assertSentTimes(PasswordLink::class, 1);

    $deliver('second');
    Notification::assertSentTimes(PasswordLink::class, 2);
});

test('nothing typed by who registered goes in the e-mail, which may belong to someone else', function (): void {
    Customer::factory()->create(['name' => '[Seu prêmio](https://golpe.example) ![x](https://golpe.example/x.png)', 'email' => 'vitima@example.com']);
    askLink('vitima@example.com');

    $mail = Notification::sent(new AnonymousNotifiable, PasswordLink::class)->sole()->toMail();

    $html = (string) $mail->render();

    expect($html)->not->toContain('golpe.example')
        ->and($html)->not->toContain('prêmio');
});

test('the screens that ask for a new password say its least length', function (): void {
    $hint = 'Pelo menos ' . Customer::PASSWORD_MIN_LENGTH . ' caracteres.';
    $says = static fn (AssertableInertia $page): AssertableInertia => $page->where('passwordHint', $hint);

    get(route('site.registration.create'))->assertInertia($says);
    get(route('site.new-password.create', ['token' => 'x', 'email' => 'maria@example.com']))->assertInertia($says);
    actingAs(Customer::factory()->create(), 'customers');
    get(route('site.password.edit'))->assertInertia($says);
});
