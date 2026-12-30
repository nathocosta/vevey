<?php

declare(strict_types=1);

namespace Vevey\Payments\Models;

use App\Casts\MoneyCast;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Vevey\Payments\Database\Factories\PaymentRefundFactory;
use Vevey\Payments\Enums\PaymentRefundStatus;
use Vevey\Payments\Policies\PaymentRefundPolicy;

/**
 * One refund of a payment, partial or full (decided 2026-12-20). `user_id` is who asked for it, null when it was made
 * at the provider outside the system. Creating one is the refund permission (`create_payment_refunds`). A refund sent
 * with no answer stays pending, keeping its amount, until the provider says (decided 2026-12-30).
 *
 * @property string $id
 * @property string $payment_id
 * @property Money $amount_cents
 * @property PaymentRefundStatus $status
 * @property string|null $provider_refund_id
 * @property string|null $reason
 * @property string|null $user_id
 * @property Carbon|null $refunded_at
 * @property int $attempts
 * @property Carbon|null $next_attempt_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Payment $payment
 */
#[UseFactory(PaymentRefundFactory::class)]
#[UsePolicy(PaymentRefundPolicy::class)]
#[Fillable(['payment_id', 'amount_cents', 'status', 'provider_refund_id', 'reason', 'user_id', 'refunded_at', 'attempts', 'next_attempt_at'])]
#[Table(name: 'payment_refunds')]
final class PaymentRefund extends Model
{
    /** @use HasFactory<PaymentRefundFactory> */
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_cents' => MoneyCast::class,
            'status' => PaymentRefundStatus::class,
            'refunded_at' => 'datetime',
            'attempts' => 'integer',
            'next_attempt_at' => 'datetime',
        ];
    }
}
