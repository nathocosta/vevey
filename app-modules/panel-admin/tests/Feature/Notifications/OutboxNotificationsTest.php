<?php

declare(strict_types=1);

use App\Enums\Tone;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Events\StockBelowReorderPoint;
use Vevey\Inventory\Events\StockWentNegative;
use Vevey\PanelAdmin\Notifications\StockAlert;
use Vevey\Permissions\Enums\Roles;
use Vevey\Shared\Actions\PublishToOutbox;
use Vevey\Shared\Contracts\OutboxEvent;
use Vevey\Shared\Models\OutboxMessage;

use function Pest\Laravel\travel;

/**
 * The worker runs inside the test process, which the whole suite takes past the default limit of 128 MB.
 */
function workQueue(): int
{
    return Artisan::call('queue:work', ['--stop-when-empty' => true, '--memory' => 2048]);
}

test('a stock alert delivered twice by the outbox rings the bell once', function (): void {
    config(['queue.default' => 'database']);
    $owner = staffWithRole(Roles::Admin);
    $product = Product::factory()->create()->id;
    DB::transaction(fn () => resolve(PublishToOutbox::class)->handle(new StockWentNegative($product, -3)));

    expect(Artisan::call('outbox:relay'))->toBe(0);
    OutboxMessage::query()->update(['published_at' => null, 'next_attempt_at' => now()]);
    expect(Artisan::call('outbox:relay'))->toBe(0);

    expect(DB::table('jobs')->where('payload', 'like', '%NotifyStockWentNegative%')->count())->toBe(2)
        ->and($owner->notifications()->count())->toBe(0);

    expect(workQueue())->toBe(0);

    expect(DB::table('failed_jobs')->count())->toBe(0)
        ->and($owner->notifications()->count())->toBe(1);
});

test('a stock alert that fails in the queue is tried again', function (Closure $about): void {
    config(['queue.default' => 'database']);
    $owner = staffWithRole(Roles::Admin);
    $isBroken = true;
    Event::listen(NotificationSending::class, function () use (&$isBroken): void {
        throw_if($isBroken, RuntimeException::class, 'out of order');
    });
    DB::transaction(fn () => resolve(PublishToOutbox::class)->handle($about(Product::factory()->create()->id)));

    expect(Artisan::call('outbox:relay'))->toBe(0)
        ->and(workQueue())->toBe(0)
        ->and($owner->notifications()->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0);

    $isBroken = false;
    travel(61)->seconds();

    expect(workQueue())->toBe(0)
        ->and($owner->notifications()->count())->toBe(1);
})->with([
    'negative' => [fn (string $product): OutboxEvent => new StockWentNegative($product, -3)],
    'below reorder point' => [fn (string $product): OutboxEvent => new StockBelowReorderPoint($product, 2, 5)],
]);

test('two alerts about the same product are two notifications', function (): void {
    $owner = staffWithRole(Roles::Admin);
    $product = Product::factory()->create()->id;

    foreach ([-1, -2] as $onHand) {
        DB::transaction(fn () => resolve(PublishToOutbox::class)->handle(new StockWentNegative($product, $onHand)));
    }

    expect($owner->notifications()->count())->toBe(2);
});

test('only the owner is told that the outbox is stuck, without the queue', function (): void {
    config(['queue.default' => 'database']);
    $owner = staffWithRole(Roles::Admin);
    $others = [staffWithRole(Roles::Logistics), staffWithRole(Roles::Attendant)];
    OutboxMessage::factory()->create(['occurred_at' => now()->subMinutes(11)]);

    expect(Artisan::call('outbox:relay'))->toBe(0);

    expect($owner->notifications()->sole()->data['title'])->toBe(__('panel-admin::outbox.stalled.title'))
        ->and($others[0]->notifications()->count())->toBe(0)
        ->and($others[1]->notifications()->count())->toBe(0);
});

test('two kinds of alert from the same message both ring, each once', function (): void {
    $owner = staffWithRole(Roles::Admin);
    $product = Product::factory()->create()->id;
    $message = (string) Str::uuid7();

    foreach ([1, 2] as $delivery) {
        StockAlert::send($product, 'negative', Tone::Danger, ['on_hand' => -1], $message);
        StockAlert::send($product, 'below_reorder_point', Tone::Warning, ['on_hand' => -1, 'reorder_point' => 5], $message);
    }

    expect($owner->notifications()->count())->toBe(2);
});

test('a warning about the outbox that fails for one owner is given to none, so trying again repeats nothing', function (): void {
    $owners = [staffWithRole(Roles::Admin), staffWithRole(Roles::Admin)];
    $sent = 0;
    Event::listen(NotificationSending::class, function () use (&$sent): void {
        ++$sent;
        throw_if($sent === 2, RuntimeException::class, 'out of order');
    });
    OutboxMessage::factory()->create(['occurred_at' => now()->subMinutes(11)]);

    expect(fn (): int => Artisan::call('outbox:relay'))->toThrow(RuntimeException::class, 'out of order')
        ->and($owners[0]->notifications()->count() + $owners[1]->notifications()->count())->toBe(0);

    expect(Artisan::call('outbox:relay'))->toBe(0)
        ->and($owners[0]->notifications()->count())->toBe(1)
        ->and($owners[1]->notifications()->count())->toBe(1);
});
