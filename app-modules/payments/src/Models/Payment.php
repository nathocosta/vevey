<?php

declare(strict_types=1);

namespace Vevey\Payments\Models;

use App\Casts\MoneyCast;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Vevey\Payments\Database\Factories\PaymentFactory;
use Vevey\Payments\Enums\PaymentMethod;
use Vevey\Payments\Enums\PaymentProvider;
use Vevey\Payments\Enums\PaymentRefundStatus;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Policies\PaymentPolicy;

/**
 * A charge of an order (ADR 1, one order has many). `order_id` is a plain id: orders belong to a module above this one.
 * The status changes only through the Actions, from what the provider answers to a query; a manual payment at the
 * counter is born paid.
 *
 * @property string $id
 * @property string $order_id
 * @property Money $amount_cents
 * @property PaymentMethod $method
 * @property PaymentProvider $provider
 * @property string|null $provider_id
 * @property PaymentStatus $status
 * @property string|null $pix_code
 * @property Carbon|null $expires_at
 * @property Carbon|null $paid_at
 * @property Carbon|null $cancel_requested_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, PaymentEvent> $events
 * @property-read Collection<int, PaymentRefund> $refunds
 */
#[UseFactory(PaymentFactory::class)]
#[UsePolicy(PaymentPolicy::class)]
#[Fillable(['order_id', 'amount_cents', 'method', 'provider', 'provider_id', 'status', 'pix_code', 'expires_at', 'paid_at', 'cancel_requested_at'])]
#[Table(name: 'payments')]
final class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * @return HasMany<PaymentEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(PaymentEvent::class);
    }

    /**
     * @return HasMany<PaymentRefund, $this>
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(PaymentRefund::class);
    }

    /**
     * What has gone back to the customer: the refunds the provider (or the counter) concluded.
     */
    public function refundedAmount(): Money
    {
        return $this->refunds
            ->filter(fn (PaymentRefund $refund): bool => $refund->status->isSucceeded())
            ->reduce(fn (Money $total, PaymentRefund $refund): Money => $total->plus($refund->amount_cents), Money::zero(MoneyCast::CURRENCY));
    }

    /**
     * What can still be refunded: the amount less every refund that succeeded or is still running.
     */
    public function refundableAmount(): Money
    {
        $committed = $this->refunds
            ->reject(fn (PaymentRefund $refund): bool => $refund->status->isFailed())
            ->reduce(fn (Money $total, PaymentRefund $refund): Money => $total->plus($refund->amount_cents), Money::zero(MoneyCast::CURRENCY));

        return $this->amount_cents->minus($committed);
    }

    /**
     * Pending charges the provider should have answered by now: past their expiry (a Pix), or with no expiry and created
     * long enough ago (a card waiting on the bank, whose notice may have been lost). Only those due since `$dueSince`:
     * a charge the provider keeps open longer is left alone.
     *
     * @param  Builder<Payment>  $query
     */
    #[Scope]
    protected function overdue(Builder $query, Carbon $expiredBefore, Carbon $createdBefore, Carbon $dueSince): void
    {
        $query->where('status', PaymentStatus::Pending)->whereNotNull('provider_id')->where(function (Builder $query) use ($expiredBefore, $createdBefore, $dueSince): void {
            $query->where(fn (Builder $query): Builder => $query->where('expires_at', '<', $expiredBefore)->where('expires_at', '>=', $dueSince))
                ->orWhere(fn (Builder $query): Builder => $query->whereNull('expires_at')->where('created_at', '<', $createdBefore)->where('created_at', '>=', $dueSince));
        });
    }

    /**
     * Money came in once, even if all of it went back since.
     *
     * @param  Builder<Payment>  $query
     */
    #[Scope]
    protected function everPaid(Builder $query): void
    {
        $query->whereIn('status', [PaymentStatus::Paid, PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded]);
    }

    /**
     * Provider payments with a refund still pending, asked for between the two given times: its notice may never come.
     *
     * @param  Builder<Payment>  $query
     */
    #[Scope]
    protected function refundingSince(Builder $query, Carbon $requestedBefore, Carbon $requestedSince): void
    {
        $query->where('provider', '!=', PaymentProvider::Manual)->whereHas('refunds', function (Builder $query) use ($requestedBefore, $requestedSince): void {
            $query->where('status', PaymentRefundStatus::Pending)
                ->where('created_at', '<', $requestedBefore)
                ->where('created_at', '>=', $requestedSince);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_cents' => MoneyCast::class,
            'method' => PaymentMethod::class,
            'provider' => PaymentProvider::class,
            'status' => PaymentStatus::class,
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancel_requested_at' => 'datetime',
        ];
    }
}
