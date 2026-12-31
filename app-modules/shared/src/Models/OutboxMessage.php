<?php

declare(strict_types=1);

namespace Vevey\Shared\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Vevey\Shared\Database\Factories\OutboxMessageFactory;

/**
 * A domain event waiting to be delivered, or already delivered (ADR 10). Written by PublishToOutbox in the transaction
 * of the change it announces, and updated only by the relay. Kept forever as the trace of what was announced.
 *
 * @property string $id
 * @property string $name
 * @property int $version
 * @property array<string, mixed> $payload
 * @property Carbon $occurred_at
 * @property Carbon|null $published_at
 * @property int $attempts
 * @property Carbon $next_attempt_at
 * @property string|null $last_error
 */
#[UseFactory(OutboxMessageFactory::class)]
#[Fillable(['name', 'version', 'payload', 'occurred_at', 'published_at', 'attempts', 'next_attempt_at', 'last_error'])]
#[Table(name: 'outbox_messages')]
final class OutboxMessage extends Model
{
    /** @use HasFactory<OutboxMessageFactory> */
    use HasFactory;

    use HasUuids;

    public $timestamps = false;

    /**
     * @param  Builder<OutboxMessage>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('published_at');
    }

    /**
     * Pending and not waiting for a later attempt.
     *
     * @param  Builder<OutboxMessage>  $query
     */
    #[Scope]
    protected function due(Builder $query): void
    {
        $query->whereNull('published_at')->where('next_attempt_at', '<=', now());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'payload' => 'array',
            'occurred_at' => 'datetime',
            'published_at' => 'datetime',
            'attempts' => 'integer',
            'next_attempt_at' => 'datetime',
        ];
    }
}
