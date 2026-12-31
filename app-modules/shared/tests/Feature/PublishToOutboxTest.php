<?php

declare(strict_types=1);

use App\Models\User;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Vevey\Inventory\Events\StockBelowReorderPoint;
use Vevey\Inventory\Events\StockWentNegative;
use Vevey\Payments\Enums\PaymentMethod;
use Vevey\Payments\Events\PaymentCancelled;
use Vevey\Payments\Events\PaymentConfirmed;
use Vevey\Payments\Events\PaymentExpired;
use Vevey\Payments\Events\PaymentFailed;
use Vevey\Payments\Events\PaymentRefunded;
use Vevey\Shared\Actions\PublishToOutbox;
use Vevey\Shared\Contracts\OutboxEvent;
use Vevey\Shared\Jobs\RelayOutboxJob;
use Vevey\Shared\Models\OutboxMessage;
use Vevey\Shared\Support\OutboxEventRegistry;
use Vevey\Shared\Tests\Support\SomethingHappened;

use function Pest\Laravel\assertDatabaseCount;

beforeEach(function (): void {
    resolve(OutboxEventRegistry::class)->register(SomethingHappened::class);
});

test('an event is stored with the change it announces and the relay is queued after the commit', function (): void {
    Queue::fake();

    DB::transaction(function (): void {
        resolve(PublishToOutbox::class)->handle(new SomethingHappened('paid'));
        Queue::assertNothingPushed();
    });

    $message = OutboxMessage::query()->sole();
    expect($message->name)->toBe('shared.something_happened')
        ->and($message->version)->toBe(1)
        ->and($message->payload)->toBe(['what' => 'paid'])
        ->and($message->published_at)->toBeNull()
        ->and($message->attempts)->toBe(0);
    Queue::assertPushed(RelayOutboxJob::class, 1);
});

test('a change rolled back leaves no event', function (): void {
    Queue::fake();

    expect(fn () => DB::transaction(function (): void {
        resolve(PublishToOutbox::class)->handle(new SomethingHappened('paid'));

        throw new RuntimeException('the change failed');
    }))->toThrow(RuntimeException::class);

    assertDatabaseCount('outbox_messages', 0);
    Queue::assertNothingPushed();
});

test('publishing outside a transaction is refused', function (): void {
    DB::rollBack();

    try {
        expect(DB::transactionLevel())->toBe(0)
            ->and(fn () => resolve(PublishToOutbox::class)->handle(new SomethingHappened('paid')))->toThrow(LogicException::class, 'inside the transaction');
    } finally {
        DB::beginTransaction();
    }

    assertDatabaseCount('outbox_messages', 0);
});

test('an event no module registered is refused, instead of waiting forever', function (): void {
    app()->forgetInstance(OutboxEventRegistry::class);
    app()->singleton(OutboxEventRegistry::class, fn (): OutboxEventRegistry => new OutboxEventRegistry);

    expect(fn () => DB::transaction(fn () => resolve(PublishToOutbox::class)->handle(new SomethingHappened('paid'))))->toThrow(LogicException::class, 'not registered');
});

test('a queue that is down does not undo the change nor reach who made it', function (): void {
    config(['queue.default' => 'missing']);

    $user = DB::transaction(function (): User {
        resolve(PublishToOutbox::class)->handle(new SomethingHappened('paid'));

        return User::factory()->create();
    });

    expect($user->exists)->toBeTrue()
        ->and(OutboxMessage::query()->pending()->count())->toBe(1);
});

test('every event of the modules survives the trip through the table', function (OutboxEvent $event): void {
    Queue::fake();

    DB::transaction(fn () => resolve(PublishToOutbox::class)->handle($event));

    expect(resolve(OutboxEventRegistry::class)->restore(OutboxMessage::query()->sole()))->toEqual($event)
        ->and($event)->not->toBeInstanceOf(ShouldDispatchAfterCommit::class);
})->with([
    'payment confirmed' => fn (): OutboxEvent => new PaymentConfirmed('pay-1', 'ord-1', Money::ofMinor(6890, 'BRL'), PaymentMethod::Pix, CarbonImmutable::parse('2026-12-30 19:20:00')),
    'payment failed' => fn (): OutboxEvent => new PaymentFailed('pay-1', 'ord-1'),
    'payment expired' => fn (): OutboxEvent => new PaymentExpired('pay-1', 'ord-1'),
    'payment cancelled' => fn (): OutboxEvent => new PaymentCancelled('pay-1', 'ord-1'),
    'payment refunded' => fn (): OutboxEvent => new PaymentRefunded('pay-1', 'ord-1', 'ref-1', Money::ofMinor(3000, 'BRL'), Money::ofMinor(5000, 'BRL'), false),
    'stock below reorder point' => fn (): OutboxEvent => new StockBelowReorderPoint('prod-1', 8, 10),
    'stock went negative' => fn (): OutboxEvent => new StockWentNegative('prod-1', -3),
]);
