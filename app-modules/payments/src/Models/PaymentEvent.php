<?php

declare(strict_types=1);

namespace Vevey\Payments\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Vevey\Payments\Database\Factories\PaymentEventFactory;
use Vevey\Payments\Enums\PaymentProvider;
use Vevey\Payments\Policies\PaymentEventPolicy;

/**
 * A webhook as the provider sent it (ADR 1), kept for audit. It only triggers a query to the provider: nothing in the
 * payload ever sets a status. `(provider, event_id)` is unique, so a repeated notice is stored once.
 *
 * @property string $id
 * @property string|null $payment_id
 * @property PaymentProvider $provider
 * @property string $event_id
 * @property string $provider_charge_id
 * @property string $type
 * @property array<string, mixed> $payload
 * @property string $raw_body
 * @property array<string, list<string|null>> $headers
 * @property Carbon|null $processed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Payment|null $payment
 */
#[UseFactory(PaymentEventFactory::class)]
#[UsePolicy(PaymentEventPolicy::class)]
#[Fillable(['payment_id', 'provider', 'event_id', 'provider_charge_id', 'type', 'payload', 'raw_body', 'headers', 'processed_at'])]
#[Table(name: 'payment_events')]
final class PaymentEvent extends Model
{
    /** @use HasFactory<PaymentEventFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * Notices still waiting to be processed, stored between the two given times.
     *
     * @param  Builder<PaymentEvent>  $query
     */
    #[Scope]
    protected function stuck(Builder $query, Carbon $storedBefore, Carbon $storedAfter): void
    {
        $query->whereNull('processed_at')->where('created_at', '<', $storedBefore)->where('created_at', '>=', $storedAfter);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider' => PaymentProvider::class,
            'payload' => 'array',
            'headers' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
