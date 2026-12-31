<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Vevey\Shared\Actions\PublishToOutbox;
use Vevey\Shared\Actions\RelayOutboxMessages;
use Vevey\Shared\Events\OutboxStalled;
use Vevey\Shared\Models\OutboxMessage;
use Vevey\Shared\Support\CurrentOutboxMessage;
use Vevey\Shared\Support\OutboxEventRegistry;
use Vevey\Shared\Tests\Support\SomethingHappened;

use function Pest\Laravel\travel;

beforeEach(function (): void {
    resolve(OutboxEventRegistry::class)->register(SomethingHappened::class);
});

/**
 * Publishes an event and holds the relay that would run after the commit, so the test runs it itself.
 */
function publishAndHold(string $what = 'paid'): OutboxMessage
{
    Queue::fake();
    DB::transaction(fn () => resolve(PublishToOutbox::class)->handle(new SomethingHappened($what)));

    return OutboxMessage::query()->latest('id')->firstOrFail();
}

function relay(): int
{
    return resolve(RelayOutboxMessages::class)->handle();
}

test('a committed event reaches every listener by itself, once, with the id of its message', function (): void {
    $heard = [];
    Event::listen(SomethingHappened::class, function (SomethingHappened $event) use (&$heard): void {
        $heard[] = ['first', $event->what, CurrentOutboxMessage::id()];
    });
    Event::listen(SomethingHappened::class, function (SomethingHappened $event) use (&$heard): void {
        $heard[] = ['second', $event->what, CurrentOutboxMessage::id()];
    });

    DB::transaction(fn () => resolve(PublishToOutbox::class)->handle(new SomethingHappened('paid')));

    $message = OutboxMessage::query()->sole();
    expect($heard)->toBe([['first', 'paid', $message->id], ['second', 'paid', $message->id]])
        ->and($message->published_at)->not->toBeNull()
        ->and(CurrentOutboxMessage::id())->toBeNull()
        ->and(relay())->toBe(0);
});

test('a listener that fails does not stop nor undo the others, and all run again later', function (): void {
    $runs = 0;
    $isBroken = true;
    Event::listen(SomethingHappened::class, function () use (&$isBroken): void {
        User::factory()->create(['email' => 'half-done@example.com']);
        throw_if($isBroken, RuntimeException::class, 'out of order');
    });
    Event::listen(SomethingHappened::class, function () use (&$runs): void {
        ++$runs;
        User::factory()->create(['email' => "done-{$runs}@example.com"]);
    });
    $message = publishAndHold();

    expect(relay())->toBe(0)
        ->and($runs)->toBe(1)
        ->and(User::query()->where('email', 'half-done@example.com')->exists())->toBeFalse()
        ->and(User::query()->where('email', 'done-1@example.com')->exists())->toBeTrue();
    $message->refresh();
    expect($message->published_at)->toBeNull()
        ->and($message->attempts)->toBe(1)
        ->and($message->last_error)->toBe('RuntimeException (code 0)');

    $isBroken = false;
    expect(relay())->toBe(0);

    travel(61)->seconds();
    expect(relay())->toBe(1)
        ->and($runs)->toBe(2)
        ->and(User::query()->where('email', 'half-done@example.com')->exists())->toBeTrue();
    $message->refresh();
    expect($message->published_at)->not->toBeNull()
        ->and($message->last_error)->toBeNull();
});

test('a query that fails in a listener is recorded without its values, which stay in the log', function (): void {
    $exceptions = Exceptions::fake();
    Event::listen(SomethingHappened::class, fn () => DB::select('select * from a_table_that_does_not_exist where email = ?', ['ana@example.com']));
    $message = publishAndHold();

    expect(relay())->toBe(0);

    $message->refresh();
    expect($message->attempts)->toBe(1)
        ->and($message->last_error)->toStartWith(QueryException::class . ' (code ')
        ->and($message->last_error)->not->toContain('ana@example.com');
    expect($exceptions->reported())->toHaveCount(1)
        ->and($exceptions->reported()[0]->getMessage())->toContain('ana@example.com');
});

test('an error that Postgres cannot store as text does not stop the relay', function (Throwable $error): void {
    Event::listen(SomethingHappened::class, function (SomethingHappened $event) use ($error): void {
        throw_if($event->what === 'broken', $error);
    });
    $broken = publishAndHold('broken');
    $broken->update(['next_attempt_at' => now()->subMinute()]);

    $good = publishAndHold('good');

    expect(relay())->toBe(1)
        ->and($good->refresh()->published_at)->not->toBeNull()
        ->and($broken->refresh()->attempts)->toBe(1)
        ->and($broken->last_error)->not->toBeNull();
})->with([
    'message in Latin-1' => [fn (): Throwable => new RuntimeException("Cart\xE3o recusado")],
    'class name with a null byte' => [fn (): Throwable => new class('anonymous') extends RuntimeException {}],
    'code in Latin-1' => [fn (): Throwable => new class('recusado') extends PDOException
    {
        /** @var string */
        protected $code = "n\xE3o";
    }],
]);

test('the wait between attempts grows to an hour and the relay never gives up', function (int $attempts, int $minutes): void {
    $message = OutboxMessage::factory()->create(['attempts' => $attempts]);

    relay();

    $message->refresh();
    expect($message->attempts)->toBe($attempts + 1)
        ->and((int) round(now()->diffInMinutes($message->next_attempt_at)))->toBe($minutes)
        ->and($message->published_at)->toBeNull();
})->with([[0, 1], [1, 2], [4, 30], [5, 60], [200, 60]]);

test('an event the code does not know waits with its error and does not hold back the others', function (array $unknown, string $error): void {
    $exceptions = Exceptions::fake();
    $stuck = OutboxMessage::factory()->create([...$unknown, 'next_attempt_at' => now()->subMinute()]);
    $message = publishAndHold();

    expect(relay())->toBe(1)
        ->and($message->refresh()->published_at)->not->toBeNull()
        ->and($stuck->refresh()->published_at)->toBeNull()
        ->and($stuck->last_error)->toBe('UnexpectedValueException (code 0)');
    expect($exceptions->reported())->toHaveCount(1)
        ->and($exceptions->reported()[0]->getMessage())->toContain($error);
})->with([
    'unknown name' => [['name' => 'shared.unknown_event'], 'Unknown outbox event'],
    'newer version' => [['name' => 'shared.something_happened', 'version' => 2], 'Unknown version 2'],
]);

test('the scheduled relay delivers what the queue did not and runs every minute', function (): void {
    $message = publishAndHold();

    expect(Artisan::call('outbox:relay'))->toBe(0);

    expect($message->refresh()->published_at)->not->toBeNull();

    $scheduled = collect(resolve(Schedule::class)->events())->first(fn (ScheduledEvent $event): bool => str_contains((string) $event->command, 'outbox:relay'));
    expect($scheduled?->expression)->toBe('* * * * *');
});

test('an event late for more than ten minutes is warned about, at most once an hour', function (): void {
    Event::fake([OutboxStalled::class]);
    $log = Log::spy();
    OutboxMessage::factory()->published()->create(['occurred_at' => now()->subDay()]);
    $message = OutboxMessage::factory()->create();

    travel(9)->minutes();
    expect(Artisan::call('outbox:relay'))->toBe(0);
    Event::assertNotDispatched(OutboxStalled::class);

    travel(2)->minutes();
    expect(Artisan::call('outbox:relay'))->toBe(0);
    expect(Artisan::call('outbox:relay'))->toBe(0);
    Event::assertDispatchedTimes(OutboxStalled::class, 1);
    Event::assertDispatched(OutboxStalled::class, fn (OutboxStalled $event): bool => $event->pending === 1 && $event->oldestOccurredAt->equalTo($message->occurred_at));
    $log->shouldHaveReceived('error')->withArgs(fn (string $text): bool => $text === 'Domain events are stuck in the outbox.')->once();

    travel(61)->minutes();
    expect(Artisan::call('outbox:relay'))->toBe(0);
    Event::assertDispatchedTimes(OutboxStalled::class, 2);
});

test('a warning that could not be given is tried again in the next minute, not in the next hour', function (): void {
    $warnings = [];
    $fixedAt = now()->addSeconds(30);
    Event::listen(OutboxStalled::class, function (OutboxStalled $event) use (&$warnings, $fixedAt): void {
        throw_if(now()->isBefore($fixedAt), RuntimeException::class, 'the bell is broken');
        $warnings[] = $event->pending;
    });
    OutboxMessage::factory()->create(['occurred_at' => now()->subMinutes(11)]);
    $message = publishAndHold();

    expect(fn (): int => Artisan::call('outbox:relay'))->toThrow(RuntimeException::class, 'the bell is broken')
        ->and($message->refresh()->published_at)->not->toBeNull();

    travel(1)->minutes();
    expect(Artisan::call('outbox:relay'))->toBe(0)
        ->and(Artisan::call('outbox:relay'))->toBe(0)
        ->and($warnings)->toBe([1]);
});

test('a delivery that dies midway leaves the message counted and out of the way', function (): void {
    Event::listen(SomethingHappened::class, fn () => User::factory()->create(['email' => 'half-done@example.com']));
    $message = publishAndHold();
    OutboxMessage::updating(function (OutboxMessage $saved): void {
        throw_if($saved->isDirty('published_at'), RuntimeException::class, 'the transaction is lost');
    });

    expect(relay())->toBe(0)
        ->and(User::query()->where('email', 'half-done@example.com')->exists())->toBeFalse();

    $message->refresh();
    expect($message->published_at)->toBeNull()
        ->and($message->attempts)->toBe(1)
        ->and($message->next_attempt_at->isFuture())->toBeTrue()
        ->and($message->last_error)->toBe('RuntimeException (code 0)');
});

test('the attempt is saved before the listeners run', function (): void {
    $seen = null;
    Event::listen(SomethingHappened::class, function () use (&$seen): void {
        $seen = OutboxMessage::query()->sole()->only(['attempts', 'published_at']);
    });
    publishAndHold();

    expect(relay())->toBe(1)
        ->and($seen)->toBe(['attempts' => 1, 'published_at' => null]);
});

test('a failed query that a listener hides does not undo the work of the others', function (): void {
    User::factory()->create(['email' => 'taken@example.com']);
    Event::listen(SomethingHappened::class, fn () => User::factory()->create(['email' => 'before@example.com']));
    Event::listen(SomethingHappened::class, function (): void {
        try {
            User::factory()->create(['email' => 'taken@example.com']);
        } catch (UniqueConstraintViolationException) {
        }
    });
    Event::listen(SomethingHappened::class, fn () => User::factory()->create(['email' => 'after@example.com']));
    $message = publishAndHold();

    expect(relay())->toBe(0)
        ->and(User::query()->whereIn('email', ['before@example.com', 'after@example.com'])->count())->toBe(2)
        ->and($message->refresh()->last_error)->toBe(QueryException::class . ' (code 25P02)');
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('a message held by another relay is skipped, not waited for', function (): void {
    config(['database.connections.other_relay' => config('database.connections.' . DB::getDefaultConnection())]);
    $other = DB::connection('other_relay');
    $held = OutboxMessage::factory()->make(['name' => 'shared.something_happened', 'payload' => ['what' => 'held']]);
    $held->setConnection('other_relay')->save();

    try {
        $other->beginTransaction();
        $other->table('outbox_messages')->where('id', $held->id)->lockForUpdate()->first();
        DB::statement("set local lock_timeout = '1s'");
        $free = publishAndHold('free');

        expect(relay())->toBe(1)
            ->and($free->refresh()->published_at)->not->toBeNull()
            ->and(OutboxMessage::query()->findOrFail($held->id)->attempts)->toBe(0);
    } finally {
        $other->rollBack();
        $other->statement("set lock_timeout = '1s'");
        $other->table('outbox_messages')->where('id', $held->id)->delete();
        DB::purge('other_relay');
    }
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('a new delay is warned about even within the hour of one already solved', function (): void {
    Event::fake([OutboxStalled::class]);
    $first = OutboxMessage::factory()->create(['occurred_at' => now()->subMinutes(11)]);
    expect(Artisan::call('outbox:relay'))->toBe(0);

    $first->update(['published_at' => now()]);
    expect(Artisan::call('outbox:relay'))->toBe(0);

    OutboxMessage::factory()->create(['occurred_at' => now()->subMinutes(11)]);
    expect(Artisan::call('outbox:relay'))->toBe(0);

    Event::assertDispatchedTimes(OutboxStalled::class, 2);
});

test('the warning goes out before the delivery, which may kill the process', function (): void {
    $order = [];
    Event::listen(OutboxStalled::class, function () use (&$order): void {
        $order[] = 'warning';
    });
    Event::listen(SomethingHappened::class, function () use (&$order): void {
        $order[] = 'delivery';
    });
    publishAndHold()->update(['occurred_at' => now()->subMinutes(11)]);

    expect(Artisan::call('outbox:relay'))->toBe(0)
        ->and($order)->toBe(['warning', 'delivery']);
});

test('a message stays locked while it is delivered, so a slow delivery is not repeated by another relay', function (): void {
    $default = DB::getDefaultConnection();
    config(['database.connections.relay' => config("database.connections.{$default}"), 'database.connections.other_relay' => config("database.connections.{$default}")]);
    $free = null;
    Event::listen(SomethingHappened::class, function () use (&$free): void {
        $free = DB::connection('other_relay')->table('outbox_messages')->lock('for update skip locked')->pluck('id')->all();
    });

    // Outside the transaction of the test: the claim has to be really committed, which releases its own lock.
    DB::setDefaultConnection('relay');

    try {
        OutboxMessage::factory()->create(['name' => 'shared.something_happened', 'payload' => ['what' => 'slow']]);

        expect(relay())->toBe(1)
            ->and($free)->toBe([]);
    } finally {
        OutboxMessage::query()->delete();
        DB::setDefaultConnection($default);
        DB::purge('relay');
        DB::purge('other_relay');
    }
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');
