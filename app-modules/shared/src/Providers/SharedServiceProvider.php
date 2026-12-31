<?php

declare(strict_types=1);

namespace Vevey\Shared\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Vevey\Shared\Console\Commands\RelayOutboxCommand;
use Vevey\Shared\Models\OutboxMessage;
use Vevey\Shared\Support\OutboxEventRegistry;

final class SharedServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Relation::morphMap([
            'outbox_messages' => OutboxMessage::class,
        ]);

        $this->app->singleton(OutboxEventRegistry::class);
    }

    public function boot(): void
    {
        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(RelayOutboxCommand::class)->everyMinute()->withoutOverlapping(10)->onOneServer();
        });
    }
}
